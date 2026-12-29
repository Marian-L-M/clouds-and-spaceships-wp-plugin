<?php

defined('ABSPATH') || exit;

/**
 * Import — reads a transfer package (see export.php), works out what it would
 * change, and applies it.
 *
 * Flow: upload → analyse → the user reconnects references this site cannot
 * match → run. Between the steps the package waits in the system temp
 * directory, outside the web root, under a random token tied to the uploading
 * user. It is deleted after the run, on cancel, or by a cron event a day later.
 *
 * Everything is written through the paths the editors use: posts through
 * wp_insert_post() (so kses applies to users without unfiltered_html), images
 * through media_handle_sideload() (which runs the SVG sanitizer), and map and
 * story settings and rows through their REST endpoints, dispatched internally.
 * The only values this file writes directly are IDs it has mapped itself.
 *
 * References the import cannot resolve are stored as zero and recorded in the
 * clouansp_transfer_unresolved option, from which the tab offers to reconnect
 * them later (see unresolved.php).
 */

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

/** File extensions accepted from a package's media/ folder. */
const CLOUANSP_TRANSFER_MEDIA_EXTENSIONS = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'avif', 'svg'];

/** Largest JSON document read from a package. */
const CLOUANSP_TRANSFER_MAX_JSON_BYTES = 64 * MB_IN_BYTES;

/** Statuses the map and story save endpoints accept. */
const CLOUANSP_TRANSFER_REST_STATUSES = ['publish', 'draft', 'private'];

// ── Reading a package ─────────────────────────────────────────────────────────

/**
 * Reads and validates a package. Malformed items are dropped; a file that is
 * not a package, or comes from a newer format, is an error.
 *
 * @return array{path: string, manifest: array, posts: array<int, array>, media: array<int, array>, items: array<string, array[]>, icons: int[], variables: array[], variable_index: array}|WP_Error
 */
function clouansp_transfer_read_package(string $path): array|WP_Error {
	if (! class_exists('ZipArchive')) {
		return new WP_Error('no_zip', __('Importing needs the PHP zip extension, which this server does not have.', 'clouds-and-spaceships'));
	}

	$zip = new ZipArchive();
	if ($zip->open($path, ZipArchive::RDONLY) !== true) {
		return new WP_Error('invalid_package', __('This file is not a valid zip archive.', 'clouds-and-spaceships'), ['status' => 400]);
	}

	$read = static function (string $name) use ($zip): ?array {
		$stat = $zip->statName($name);
		if (! $stat || $stat['size'] > CLOUANSP_TRANSFER_MAX_JSON_BYTES) {
			return null;
		}
		$data = json_decode((string) $zip->getFromName($name), true);
		return is_array($data) ? $data : null;
	};

	$manifest = $read('manifest.json');
	$index    = $read('index.json');

	$items = [];
	foreach (CLOUANSP_TRANSFER_POST_TYPES as $type => $post_type) {
		$items[$type] = array_values(array_filter(
			$read("{$type}.json") ?? [],
			static fn($item): bool => clouansp_transfer_valid_item($item, $post_type)
		));
	}
	$icons = array_values(array_filter(array_map('absint', array_filter($read('icon.json') ?? [], 'is_scalar'))));
	// Files from before there were data variables do not have it.
	$variables = clouansp_transfer_valid_variables($read('variable.json') ?? []);

	$zip->close();

	if (! $manifest || ! isset($manifest['format']) || ! $index) {
		return new WP_Error('invalid_package', __('This file is not a Clouds and Spaceships export.', 'clouds-and-spaceships'), ['status' => 400]);
	}
	if ((int) $manifest['format'] > CLOUANSP_TRANSFER_FORMAT) {
		return new WP_Error(
			'newer_format',
			__('This export was made by a newer version of Clouds and Spaceships. Update the plugin on this site, then import it again.', 'clouds-and-spaceships'),
			['status' => 400]
		);
	}

	return [
		'path'     => $path,
		'manifest' => $manifest,
		'posts'    => clouansp_transfer_int_keyed($index['posts'] ?? []),
		'media'    => clouansp_transfer_int_keyed($index['media'] ?? []),
		'items'    => $items,
		'icons'    => $icons,
		'variables'      => $variables,
		'variable_index' => (array) ($index['variables'] ?? []),
	];
}

function clouansp_transfer_valid_item($item, string $post_type): bool {
	return is_array($item)
		&& (int) ($item['id'] ?? 0) > 0
		&& is_string($item['uid'] ?? null)
		&& wp_is_uuid($item['uid'], 4)
		&& ($item['post_type'] ?? '') === $post_type;
}

/** Index entries keyed by positive integer ID; anything else is dropped. */
function clouansp_transfer_int_keyed($entries): array {
	$out = [];
	foreach ((array) $entries as $id => $entry) {
		if ((int) $id > 0 && is_array($entry)) {
			$out[(int) $id] = $entry;
		}
	}
	return $out;
}

/** A scalar field of package data as a string; anything else reads as ''. */
function clouansp_transfer_str(array $data, string $key): string {
	return is_scalar($data[$key] ?? null) ? (string) $data[$key] : '';
}

/** The scalar fields of package data, for use as REST parameters. */
function clouansp_transfer_scalars($data): array {
	return array_filter((array) $data, 'is_scalar');
}

/** The rows under a key of package data, keeping only arrays. */
function clouansp_transfer_rows(array $data, string $key): array {
	return array_values(array_filter((array) ($data[$key] ?? []), 'is_array'));
}

// ── Analysis ──────────────────────────────────────────────────────────────────

/**
 * What an import of this package would do: warnings, which items it
 * creates or updates, how each reference to content outside the package
 * resolves, and what happens to its images.
 */
function clouansp_transfer_analyse(array $package): array {
	$items     = [];
	$needed_by = [];
	$included  = clouansp_transfer_included_ids($package);

	foreach (CLOUANSP_TRANSFER_POST_TYPES as $type => $post_type) {
		foreach ($package['items'][$type] as $item) {
			$title   = clouansp_transfer_str($item, 'title') ?: __('(no title)', 'clouds-and-spaceships');
			$items[] = [
				'type'   => clouansp_transfer_type_label($post_type),
				'title'  => $title,
				'action' => clouansp_find_post_by_uid($item['uid'], $post_type) ? 'update' : 'create',
			];
			foreach ((array) ($item['refs']['posts'] ?? []) as $ref) {
				if (! isset($included[(int) $ref])) {
					$needed_by[(int) $ref][] = $title;
				}
			}
		}
	}

	$items = array_merge($items, clouansp_transfer_analyse_variables($package));

	$references = [];
	foreach ($needed_by as $source_id => $titles) {
		$entry  = $package['posts'][$source_id] ?? ['missing' => true];
		$target = clouansp_transfer_match_post($entry);

		$references[] = [
			'id'        => $source_id,
			'title'     => clouansp_transfer_str($entry, 'title'),
			'typeLabel' => clouansp_transfer_type_label(clouansp_transfer_str($entry, 'post_type')),
			'expects'   => clouansp_transfer_expected_type($entry),
			'missing'   => ! empty($entry['missing']),
			'match'     => $target ? ['id' => $target, 'title' => get_the_title($target)] : null,
			'neededBy'  => array_values(array_unique($titles)),
		];
	}

	$media = ['import' => 0, 'reuse' => 0, 'missing' => 0];
	foreach ($package['media'] as $entry) {
		if (! empty($entry['missing']) || ! wp_is_uuid(clouansp_transfer_str($entry, 'uid'))) {
			$media['missing']++;
		} elseif (clouansp_find_post_by_uid($entry['uid'], 'attachment')) {
			$media['reuse']++;
		} else {
			$media['import']++;
		}
	}

	return [
		'manifest'   => [
			'pluginVersion' => clouansp_transfer_str($package['manifest'], 'plugin_version'),
			'sourceUrl'     => clouansp_transfer_str($package['manifest'], 'source_url'),
			'exportedAt'    => clouansp_transfer_str($package['manifest'], 'exported_at'),
		],
		'warnings'   => array_merge(clouansp_transfer_version_warnings($package['manifest']), clouansp_transfer_feature_warnings($package), clouansp_transfer_variable_warnings($package)),
		'items'      => $items,
		'icons'      => count($package['icons']),
		'references' => $references,
		'media'      => $media,
	];
}

/** Source IDs of the items the package itself carries. */
function clouansp_transfer_included_ids(array $package): array {
	$ids = [];
	foreach ($package['items'] as $items) {
		foreach ($items as $item) {
			$ids[(int) $item['id']] = true;
		}
	}
	return $ids;
}

/** Version mismatches between the exporting site and this one. */
function clouansp_transfer_version_warnings(array $manifest): array {
	$warnings       = [];
	$plugin_version = clouansp_transfer_str($manifest, 'plugin_version');
	$db_version     = clouansp_transfer_str($manifest, 'db_version');

	if ($plugin_version !== '' && version_compare($plugin_version, CLOUANSP_VERSION, '>')) {
		$warnings[] = sprintf(
			/* translators: 1: version that made the export, 2: version on this site */
			__('This export was made with Clouds and Spaceships %1$s, but this site runs %2$s. Settings added in the newer version will be lost. Update the plugin before importing if you can.', 'clouds-and-spaceships'),
			$plugin_version,
			CLOUANSP_VERSION
		);
	} elseif ($plugin_version !== '' && version_compare($plugin_version, CLOUANSP_VERSION, '<')) {
		$warnings[] = sprintf(
			/* translators: 1: version that made the export, 2: version on this site */
			__('This export was made with the older Clouds and Spaceships %1$s; this site runs %2$s. Settings the older version did not have will use their defaults.', 'clouds-and-spaceships'),
			$plugin_version,
			CLOUANSP_VERSION
		);
	}

	if ($db_version !== '' && $db_version !== CLOUANSP_DB_VERSION) {
		$warnings[] = sprintf(
			/* translators: 1: database version of the export, 2: database version on this site */
			__('The export uses database version %1$s and this site uses %2$s. Map and story data may not import completely.', 'clouds-and-spaceships'),
			$db_version,
			CLOUANSP_DB_VERSION
		);
	}

	return $warnings;
}

/**
 * Warns about items of a feature that is switched off on this site. Without
 * its post type registered they would arrive, but nobody could see them, and
 * their terms would be dropped.
 */
function clouansp_transfer_feature_warnings(array $package): array {
	$warnings = [];
	if ($package['items']['wiki'] && ! post_type_exists('clouansp_wiki')) {
		$warnings[] = __('Wikis are switched off on this site. Turn them on in the Wiki tab before you import. Otherwise the wikis stay hidden and lose their categories and tags.', 'clouds-and-spaceships');
	}
	if ($package['items']['glossary'] && ! post_type_exists('clouansp_glossary')) {
		$warnings[] = __('The glossary is switched off on this site. Turn it on in the Glossary tab before you import. Otherwise the terms stay hidden and lose their categories.', 'clouds-and-spaceships');
	}
	return $warnings;
}

function clouansp_transfer_type_label(string $post_type): string {
	$object = $post_type !== '' ? get_post_type_object($post_type) : null;
	return $object ? (string) $object->labels->singular_name : $post_type;
}

/**
 * The post type a reference must point at on this site: its own type when
 * this site has it, or null (any type) for a type this site lacks.
 */
function clouansp_transfer_expected_type(array $entry): ?string {
	$post_type = clouansp_transfer_str($entry, 'post_type');
	return $post_type !== '' && post_type_exists($post_type) ? $post_type : null;
}

/**
 * Finds this site's copy of a referenced post: by UUID first, then by type and
 * slug. Returns 0 when there is none.
 */
function clouansp_transfer_match_post(array $entry): int {
	if (! empty($entry['missing'])) {
		return 0;
	}

	$post_type = clouansp_transfer_expected_type($entry);
	if (! $post_type) {
		return 0;
	}

	$uid = clouansp_transfer_str($entry, 'uid');
	if ($uid !== '' && in_array($post_type, CLOUANSP_UID_POST_TYPES, true)) {
		$found = clouansp_find_post_by_uid($uid, $post_type);
		if ($found) {
			return $found;
		}
	}

	$slug = clouansp_transfer_str($entry, 'slug');
	if ($slug === '') {
		return 0;
	}
	$ids = get_posts([
		'post_type'      => $post_type,
		'name'           => $slug,
		'post_status'    => CLOUANSP_TRANSFER_STATUSES,
		'posts_per_page' => 1,
		'fields'         => 'ids',
	]);
	return $ids ? (int) $ids[0] : 0;
}

/**
 * Whether a post on this site may stand in for a reference: it exists, is not
 * trashed or an attachment, and is of the expected type when there is one.
 */
function clouansp_transfer_valid_target(int $post_id, ?string $expects): bool {
	$post = $post_id > 0 ? get_post($post_id) : null;
	return $post
		&& $post->post_type !== 'attachment'
		&& in_array($post->post_status, CLOUANSP_TRANSFER_STATUSES, true)
		&& ($expects === null || $post->post_type === $expects);
}

// ── Run ───────────────────────────────────────────────────────────────────────

/**
 * Applies a package.
 *
 * @param array<int, int> $resolutions Source post ID => post ID on this site
 *                                     chosen by the user; 0 leaves it disconnected.
 */
function clouansp_transfer_run(array $package, array $resolutions): array {
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';

	wp_raise_memory_limit('admin');

	$included = clouansp_transfer_included_ids($package);
	$ctx      = [
		'package'    => $package,
		'posts'      => [],
		'media'      => [],
		'unresolved' => [],
		'failures'   => [],
		'created'    => 0,
		'updated'    => 0,
		'media_new'  => 0,
	];

	// References to content outside the package: the user's choice, or the
	// automatic match the analysis showed.
	foreach ($package['posts'] as $source_id => $entry) {
		if (isset($included[$source_id])) {
			continue;
		}
		if (array_key_exists($source_id, $resolutions)) {
			$target = (int) $resolutions[$source_id];
			$ctx['posts'][$source_id] = clouansp_transfer_valid_target($target, clouansp_transfer_expected_type($entry)) ? $target : 0;
		} else {
			$ctx['posts'][$source_id] = clouansp_transfer_match_post($entry);
		}
	}

	foreach ($package['media'] as $source_id => $entry) {
		$ctx['media'][$source_id] = clouansp_transfer_import_media($entry, $ctx);
	}

	clouansp_transfer_import_variables($ctx);

	// Pass 1 creates or updates every post, so that pass 2 can map any
	// reference between items regardless of their order in the package.
	$imported = [];
	foreach (CLOUANSP_TRANSFER_POST_TYPES as $type => $post_type) {
		foreach ($package['items'][$type] as $item) {
			$post_id = clouansp_transfer_import_post($item, $post_type, $ctx);
			if (is_wp_error($post_id)) {
				clouansp_transfer_fail($ctx, $item, $post_id->get_error_message());
				continue;
			}
			$ctx['posts'][(int) $item['id']] = $post_id;
			$imported[] = [$item, $post_type, $post_id];
		}
	}

	// Earlier unresolved entries for these posts describe rows and content
	// this run replaces.
	clouansp_transfer_forget_unresolved(array_column($imported, 2));

	foreach ($imported as [$item, $post_type, $post_id]) {
		if ($post_type === 'clouansp_map') {
			clouansp_transfer_import_map($item, $post_id, $ctx);
		} elseif ($post_type === 'clouansp_story') {
			clouansp_transfer_import_story($item, $post_id, $ctx);
		}
		clouansp_transfer_link_post($item, $post_type, $post_id, $ctx);
	}

	clouansp_transfer_add_unresolved($ctx['unresolved']);

	$media_missing = count(array_filter($ctx['media'], static fn(int $id): bool => $id === 0));

	return [
		'created'       => $ctx['created'],
		'updated'       => $ctx['updated'],
		'mediaImported' => $ctx['media_new'],
		'mediaMissing'  => $media_missing,
		'unresolved'    => count($ctx['unresolved']),
		'failures'      => $ctx['failures'],
	];
}

function clouansp_transfer_fail(array &$ctx, array $item, string $message): void {
	$ctx['failures'][] = [
		'title'   => clouansp_transfer_str($item, 'title') ?: __('(no title)', 'clouds-and-spaceships'),
		'message' => $message,
	];
}

/** A referenced post's ID on this site, or 0 when it is not connected. */
function clouansp_transfer_map_post(int $source_id, array $ctx, ?string $expects = null): int {
	$target = (int) ($ctx['posts'][$source_id] ?? 0);
	if ($target && $expects !== null && get_post_type($target) !== $expects) {
		return 0;
	}
	return $target;
}

function clouansp_transfer_map_media(int $source_id, array $ctx): int {
	return (int) ($ctx['media'][$source_id] ?? 0);
}

/**
 * Records a reference that could not be connected.
 *
 * @param array $location location (story_map|parent|row|hierarchy|content),
 *                        field (label), and expects/row/params as the
 *                        location needs.
 */
function clouansp_transfer_note_unresolved(int $source_id, int $post_id, array $location, array &$ctx): void {
	$entry = $ctx['package']['posts'][$source_id] ?? ['missing' => true];

	$ctx['unresolved'][] = $location + [
		'post_id' => $post_id,
		'expects' => clouansp_transfer_expected_type($entry),
		'source'  => [
			'title'     => clouansp_transfer_str($entry, 'title'),
			'post_type' => clouansp_transfer_str($entry, 'post_type'),
			'missing'   => ! empty($entry['missing']),
		],
	];
}

/**
 * Dispatches a request to one of the plugin's REST endpoints, so the data gets
 * that endpoint's permission check, validation and sanitizing.
 */
function clouansp_transfer_rest(string $method, string $route, array $params): array|WP_Error {
	$request = new WP_REST_Request($method, $route);
	$request->set_body_params($params);

	$response = rest_do_request($request);
	if ($response->is_error()) {
		return $response->as_error();
	}
	return (array) $response->get_data();
}

// ── Media ─────────────────────────────────────────────────────────────────────

/**
 * This site's attachment for a package image: the one with the same UUID, or
 * a new one sideloaded from the package. Returns 0 when there is neither.
 */
function clouansp_transfer_import_media(array $entry, array &$ctx): int {
	$uid = clouansp_transfer_str($entry, 'uid');
	if (! empty($entry['missing']) || ! wp_is_uuid($uid)) {
		return 0;
	}

	$existing = clouansp_find_post_by_uid($uid, 'attachment');
	if ($existing) {
		return $existing;
	}

	// The zip entry name is checked against the shape the exporter writes, so
	// nothing outside media/ is ever read.
	$file = clouansp_transfer_str($entry, 'file');
	$ext  = strtolower(pathinfo($file, PATHINFO_EXTENSION));
	if ($file !== "media/{$uid}.{$ext}" || ! in_array($ext, CLOUANSP_TRANSFER_MEDIA_EXTENSIONS, true)) {
		return 0;
	}

	$name = sanitize_file_name(wp_basename(clouansp_transfer_str($entry, 'filename')));
	if (strtolower(pathinfo($name, PATHINFO_EXTENSION)) !== $ext) {
		$name = "{$uid}.{$ext}";
	}

	$tmp = wp_tempnam($name);
	if (! copy('zip://' . $ctx['package']['path'] . '#' . $file, $tmp)) {
		wp_delete_file($tmp);
		return 0;
	}

	// media_handle_sideload() checks the file type against the allowed upload
	// types and runs the sideload filters, including the SVG sanitizer.
	$attachment_id = media_handle_sideload(
		['name' => $name, 'tmp_name' => $tmp],
		0,
		sanitize_text_field(clouansp_transfer_str($entry, 'title')),
		['post_excerpt' => wp_kses_post(clouansp_transfer_str($entry, 'caption'))]
	);
	if (is_wp_error($attachment_id)) {
		wp_delete_file($tmp);
		$ctx['failures'][] = ['title' => $name, 'message' => $attachment_id->get_error_message()];
		return 0;
	}

	if (! str_starts_with((string) get_post_mime_type($attachment_id), 'image/')) {
		wp_delete_attachment($attachment_id, true);
		return 0;
	}

	update_post_meta($attachment_id, CLOUANSP_UID_META_KEY, $uid);
	$alt = sanitize_text_field(clouansp_transfer_str($entry, 'alt'));
	if ($alt !== '') {
		update_post_meta($attachment_id, '_wp_attachment_image_alt', $alt);
	}
	if (! empty($entry['is_icon'])) {
		update_post_meta($attachment_id, '_clouansp_map_icon', '1');
	}

	$ctx['media_new']++;
	return $attachment_id;
}

// ── Posts ─────────────────────────────────────────────────────────────────────

/**
 * Pass 1: creates the post, or updates the one with the same UUID. Content
 * still carries source IDs here; pass 2 maps them.
 */
function clouansp_transfer_import_post(array $item, string $post_type, array &$ctx): int|WP_Error {
	$existing = clouansp_find_post_by_uid($item['uid'], $post_type);
	$status   = clouansp_transfer_str($item, 'status');

	$postarr = [
		'post_type'      => $post_type,
		'post_title'     => clouansp_transfer_str($item, 'title'),
		'post_name'      => clouansp_transfer_str($item, 'slug'),
		'post_status'    => in_array($status, CLOUANSP_TRANSFER_STATUSES, true) ? $status : 'draft',
		'post_content'   => clouansp_transfer_str($item, 'content'),
		'post_excerpt'   => clouansp_transfer_str($item, 'excerpt'),
		'menu_order'     => (int) ($item['menu_order'] ?? 0),
		'comment_status' => clouansp_transfer_str($item, 'comment_status') === 'open' ? 'open' : 'closed',
		'post_author'    => clouansp_transfer_author(clouansp_transfer_str($item, 'author')),
		'meta_input'     => [CLOUANSP_UID_META_KEY => $item['uid']],
	];

	$date = clouansp_transfer_str($item, 'date_gmt');
	if (preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $date) && $date !== '0000-00-00 00:00:00') {
		$postarr['post_date_gmt'] = $date;
		$postarr['post_date']     = get_date_from_gmt($date);
	}

	if ($existing) {
		$postarr['ID'] = $existing;
	}

	// wp_insert_post() expects slashed data.
	$post_id = $existing
		? wp_update_post(wp_slash($postarr), true)
		: wp_insert_post(wp_slash($postarr), true);
	if (is_wp_error($post_id)) {
		return $post_id;
	}

	$ctx[$existing ? 'updated' : 'created']++;
	clouansp_transfer_set_terms((int) $post_id, $post_type, (array) ($item['terms'] ?? []));

	return (int) $post_id;
}

/**
 * The author for an imported post: the user with the exported login when that
 * user may write posts here, otherwise the importing user.
 */
function clouansp_transfer_author(string $login): int {
	$user = $login !== '' ? get_user_by('login', $login) : false;
	return $user && user_can($user, 'edit_posts') ? $user->ID : get_current_user_id();
}

/**
 * Assigns terms by slug, creating any this site lacks. Taxonomies the post
 * type has but the item lists no terms for are cleared, so an update mirrors
 * the exported post.
 */
function clouansp_transfer_set_terms(int $post_id, string $post_type, array $terms): void {
	foreach (get_object_taxonomies($post_type) as $taxonomy) {
		$ids = [];
		foreach ((array) ($terms[$taxonomy] ?? []) as $term) {
			$id = is_array($term) ? clouansp_transfer_term_id($taxonomy, $term) : 0;
			if ($id) {
				$ids[] = $id;
			}
		}
		wp_set_object_terms($post_id, $ids, $taxonomy);
	}
}

/**
 * This site's term with the exported slug. A missing one is created below its
 * parent, and so are missing parents. Existing terms stay as they are.
 */
function clouansp_transfer_term_id(string $taxonomy, array $term): int {
	$slug = sanitize_title(clouansp_transfer_str($term, 'slug'));
	if ($slug === '') {
		return 0;
	}

	$existing = get_term_by('slug', $slug, $taxonomy);
	if ($existing) {
		return (int) $existing->term_id;
	}

	// Files from before "ancestors" was added only have the slug of the parent,
	// so there it has to exist already.
	$parent_slug = sanitize_title(clouansp_transfer_str($term, 'parent'));
	$parent      = $parent_slug !== '' ? get_term_by('slug', $parent_slug, $taxonomy) : false;
	$parent_id   = $parent ? (int) $parent->term_id : 0;

	$ancestors = array_filter((array) ($term['ancestors'] ?? []), 'is_array');
	if (! $parent_id && $ancestors) {
		$direct    = array_pop($ancestors);
		$parent_id = clouansp_transfer_term_id($taxonomy, [
			'slug'      => clouansp_transfer_str($direct, 'slug'),
			'name'      => clouansp_transfer_str($direct, 'name'),
			'parent'    => clouansp_transfer_str(end($ancestors) ?: [], 'slug'),
			'ancestors' => $ancestors,
		]);
	}

	$created = wp_insert_term(
		sanitize_text_field(clouansp_transfer_str($term, 'name')) ?: $slug,
		$taxonomy,
		['slug' => $slug, 'parent' => $parent_id]
	);
	return is_wp_error($created) ? 0 : (int) $created['term_id'];
}

/**
 * Pass 2: points the post's parent, content and featured image at this site's
 * IDs.
 */
function clouansp_transfer_link_post(array $item, string $post_type, int $post_id, array &$ctx): void {
	$update = ['ID' => $post_id];

	if (is_post_type_hierarchical($post_type)) {
		$parent_source = (int) ($item['parent'] ?? 0);
		$parent        = clouansp_transfer_map_post($parent_source, $ctx, $post_type);
		if ($parent_source && ! $parent) {
			clouansp_transfer_note_unresolved($parent_source, $post_id, [
				'location' => 'parent',
				'field'    => __('Parent', 'clouds-and-spaceships'),
				'expects'  => $post_type,
			], $ctx);
		}
		$update['post_parent'] = $parent;
	}

	$content   = (string) get_post_field('post_content', $post_id, 'raw');
	$rewritten = clouansp_transfer_rewrite_content($content, $post_id, $ctx);
	if ($rewritten !== $content) {
		$update['post_content'] = $rewritten;
	}

	if (count($update) > 1) {
		wp_update_post(wp_slash($update));
	}

	$thumbnail = clouansp_transfer_map_media((int) ($item['thumbnail'] ?? 0), $ctx);
	if ($thumbnail) {
		set_post_thumbnail($post_id, $thumbnail);
	} else {
		delete_post_thumbnail($post_id);
	}
}

// ── Content ───────────────────────────────────────────────────────────────────

/**
 * Maps the source IDs in post content to this site's: CNS and core media block
 * attributes, the wp-image-N class, image URLs, and glossary term links.
 * References that cannot be connected are removed and recorded.
 */
function clouansp_transfer_rewrite_content(string $content, int $post_id, array &$ctx): string {
	if ($content === '') {
		return $content;
	}

	$changed = false;
	$walk    = static function (array $blocks) use (&$walk, &$ctx, &$changed, $post_id): array {
		foreach ($blocks as &$block) {
			foreach (CLOUANSP_TRANSFER_BLOCK_REFS[$block['blockName'] ?? ''] ?? [] as $kind => $attrs) {
				foreach ($attrs as $attr) {
					$source = (int) ($block['attrs'][$attr] ?? 0);
					if (! $source) {
						continue;
					}

					if ($kind === 'post') {
						$target = clouansp_transfer_map_post($source, $ctx);
						if (! $target) {
							clouansp_transfer_note_unresolved($source, $post_id, [
								'location' => 'content',
								'field'    => __('Block in the content', 'clouds-and-spaceships'),
							], $ctx);
						}
					} else {
						$target = clouansp_transfer_map_media($source, $ctx);
						// core/image repeats the ID in its class.
						$pattern = '/\bwp-image-' . $source . '\b/';
						$replace = $target ? 'wp-image-' . $target : '';
						$block['innerHTML'] = preg_replace($pattern, $replace, (string) $block['innerHTML']);
						foreach ($block['innerContent'] as &$chunk) {
							if (is_string($chunk)) {
								$chunk = preg_replace($pattern, $replace, $chunk);
							}
						}
						unset($chunk);
					}

					$changed = $changed || $target !== $source;
					if ($target) {
						$block['attrs'][$attr] = $target;
					} else {
						unset($block['attrs'][$attr]);
					}
				}
			}
			$block['innerBlocks'] = $walk($block['innerBlocks'] ?? []);
		}
		unset($block);
		return $blocks;
	};

	$blocks = $walk(parse_blocks($content));
	// Re-serializing reformats untouched blocks' comment JSON, so it only
	// happens when an ID actually changed.
	if ($changed) {
		$content = serialize_blocks($blocks);
	}

	$content = clouansp_transfer_rewrite_media_urls($content, $ctx);

	// The glossary ID is the authoritative part of a term link; the href and
	// tooltip are refreshed from it on render.
	return (string) preg_replace_callback('/data-glossary-id="(\d+)"/', static function (array $m) use (&$ctx, $post_id): string {
		$target = clouansp_transfer_map_post((int) $m[1], $ctx, 'clouansp_glossary');
		if (! $target) {
			clouansp_transfer_note_unresolved((int) $m[1], $post_id, [
				'location' => 'content',
				'field'    => __('Glossary link in the content', 'clouds-and-spaceships'),
			], $ctx);
		}
		return 'data-glossary-id="' . $target . '"';
	}, $content);
}

/**
 * Replaces the exporting site's image URLs with this site's, including the
 * resized copies (name-300x200.jpg), which go to the same size when the new
 * attachment has it and to the full image otherwise.
 */
function clouansp_transfer_rewrite_media_urls(string $content, array $ctx): string {
	$bases = [];
	foreach ($ctx['package']['media'] as $source_id => $entry) {
		$target = clouansp_transfer_map_media($source_id, $ctx);
		$url    = clouansp_transfer_str($entry, 'url');
		if (! $target || $url === '' || ! preg_match('#^https?:(//.+)\.([a-z0-9]+)$#i', $url, $m)) {
			continue;
		}
		// Big images are stored as name-scaled.jpg, but their sizes are
		// derived from the original name.
		$bases[] = ['full' => $m[1], 'sized' => preg_replace('/-scaled$/', '', $m[1]), 'ext' => $m[2], 'target' => $target];
	}
	if (! $bases) {
		return $content;
	}

	$alternatives = [];
	foreach ($bases as $base) {
		$ext            = preg_quote('.' . $base['ext'], '#');
		$alternatives[] = preg_quote($base['full'], '#') . $ext;
		$alternatives[] = preg_quote($base['sized'], '#') . '-\d+x\d+' . $ext;
	}

	return (string) preg_replace_callback(
		'#(?:https?:)?(?:' . implode('|', $alternatives) . ')#i',
		static function (array $m) use ($bases): string {
			$url = preg_replace('#^https?:#i', '', $m[0]);
			foreach ($bases as $base) {
				if (strcasecmp($url, $base['full'] . '.' . $base['ext']) === 0) {
					return (string) wp_get_attachment_url($base['target']);
				}
				if (preg_match('#^' . preg_quote($base['sized'], '#') . '-(\d+)x(\d+)\.' . preg_quote($base['ext'], '#') . '$#i', $url, $size)) {
					return clouansp_transfer_sized_url($base['target'], (int) $size[1], (int) $size[2]);
				}
			}
			return $m[0];
		},
		$content
	);
}

function clouansp_transfer_sized_url(int $attachment_id, int $width, int $height): string {
	$meta = wp_get_attachment_metadata($attachment_id);
	foreach ((array) ($meta['sizes'] ?? []) as $size => $data) {
		if ((int) ($data['width'] ?? 0) === $width && (int) ($data['height'] ?? 0) === $height) {
			$src = wp_get_attachment_image_src($attachment_id, $size);
			if ($src) {
				return $src[0];
			}
		}
	}
	return (string) wp_get_attachment_url($attachment_id);
}

// ── Maps ──────────────────────────────────────────────────────────────────────

/**
 * Saves a map's settings and replaces its rows, all through the map REST API.
 */
function clouansp_transfer_import_map(array $item, int $map_id, array &$ctx): void {
	global $wpdb;

	$settings                = clouansp_transfer_scalars($item['settings'] ?? []);
	$settings['image_id']    = clouansp_transfer_map_media((int) ($settings['image_id'] ?? 0), $ctx);
	$settings['bg_image_id'] = clouansp_transfer_map_media((int) ($settings['bg_image_id'] ?? 0), $ctx);

	$saved = clouansp_transfer_save_with_status($item, $map_id, '/clouansp-map-suite/v1/maps', $settings + [
		'map_id'       => $map_id,
		'title'        => clouansp_transfer_str($item, 'title'),
		'description'  => clouansp_transfer_str($item, 'content'),
		'thumbnail_id' => clouansp_transfer_map_media((int) ($item['thumbnail'] ?? 0), $ctx),
	]);
	if (is_wp_error($saved)) {
		clouansp_transfer_fail($ctx, $item, $saved->get_error_message());
		return;
	}

	// Rows the map owns. Hierarchy rows where it is the child belong to the
	// parent map and stay.
	foreach (['objects', 'areas', 'labels'] as $table) {
		$wpdb->delete("{$wpdb->prefix}clouansp_map_{$table}", ['map_id' => $map_id], ['%d']);
	}
	$wpdb->delete("{$wpdb->prefix}clouansp_map_hierarchy", ['parent_map_id' => $map_id], ['%d']);
	clouansp_cache_flush('map');

	$labels = [
		/* translators: %s: map object title */
		'objects' => __('Map object "%s"', 'clouds-and-spaceships'),
		/* translators: %s: map area title */
		'areas'   => __('Map area "%s"', 'clouds-and-spaceships'),
		/* translators: %s: map label text */
		'labels'  => __('Map label "%s"', 'clouds-and-spaceships'),
	];

	foreach ($labels as $table => $label) {
		foreach (clouansp_transfer_rows($item, $table) as $row) {
			$params = clouansp_transfer_scalars($row);
			$linked = (int) ($params['linked_post_id'] ?? 0);

			$params['linked_post_id']   = clouansp_transfer_map_post($linked, $ctx);
			$params['infobox_image_id'] = clouansp_transfer_map_media((int) ($params['infobox_image_id'] ?? 0), $ctx);
			if ($table === 'objects') {
				$params['icon_image_id'] = clouansp_transfer_map_media((int) ($params['icon_image_id'] ?? 0), $ctx);
			}

			$created = clouansp_transfer_rest('POST', "/clouansp-map-suite/v1/maps/{$map_id}/{$table}", $params);
			$name    = sprintf($label, clouansp_transfer_str($row, $table === 'labels' ? 'text' : 'title'));
			if (is_wp_error($created)) {
				clouansp_transfer_fail($ctx, $item, $name . ': ' . $created->get_error_message());
				continue;
			}
			if ($linked && ! $params['linked_post_id']) {
				clouansp_transfer_note_unresolved($linked, $map_id, [
					'location' => 'row',
					'field'    => $name,
					'row'      => ['table' => "map_{$table}", 'id' => (int) ($created['id'] ?? 0), 'column' => 'linked_post_id'],
				], $ctx);
			}
		}
	}

	foreach (clouansp_transfer_rows($item, 'hierarchy') as $row) {
		$params = clouansp_transfer_scalars($row);
		$child  = (int) ($params['child_map_id'] ?? 0);
		$params['child_map_id'] = clouansp_transfer_map_post($child, $ctx, 'clouansp_map');

		// The endpoint needs an existing child map, so an unresolved region
		// is kept in the unresolved list and created once it is reconnected.
		if (! $params['child_map_id']) {
			unset($params['child_map_id']);
			clouansp_transfer_note_unresolved($child, $map_id, [
				'location' => 'hierarchy',
				'field'    => __('Map region', 'clouds-and-spaceships'),
				'expects'  => 'clouansp_map',
				'params'   => $params,
			], $ctx);
			continue;
		}

		$created = clouansp_transfer_rest('POST', "/clouansp-map-suite/v1/maps/{$map_id}/hierarchy", $params);
		if (is_wp_error($created)) {
			clouansp_transfer_fail($ctx, $item, __('Map region', 'clouds-and-spaceships') . ': ' . $created->get_error_message());
		}
	}
}

/**
 * Saves a map or story through its save endpoint. Those accept only publish,
 * draft and private, so other statuses are saved as draft and restored after.
 */
function clouansp_transfer_save_with_status(array $item, int $post_id, string $route, array $params): array|WP_Error {
	$status = get_post_status($post_id);

	$params['status'] = in_array($status, CLOUANSP_TRANSFER_REST_STATUSES, true) ? $status : 'draft';
	$saved = clouansp_transfer_rest('POST', $route, $params);

	if (! is_wp_error($saved) && $params['status'] !== $status) {
		wp_update_post(['ID' => $post_id, 'post_status' => $status]);
	}
	return $saved;
}

// ── Stories ───────────────────────────────────────────────────────────────────

/**
 * Saves a story's settings and replaces its paths, nodes and edges, all
 * through the story REST API. Path and node IDs are mapped as rows are
 * created, so nodes, edges and the start node point at the new rows.
 */
function clouansp_transfer_import_story(array $item, int $story_id, array &$ctx): void {
	$settings   = clouansp_transfer_scalars($item['settings'] ?? []);
	$map_source = (int) ($settings['map_id'] ?? 0);
	$start_node = (int) ($settings['start_node_id'] ?? 0);
	unset($settings['start_node_id']);

	$settings['map_id']         = clouansp_transfer_map_post($map_source, $ctx, 'clouansp_map');
	$settings['marker_icon_id'] = clouansp_transfer_map_media((int) ($settings['marker_icon_id'] ?? 0), $ctx);

	$saved = clouansp_transfer_save_with_status($item, $story_id, '/clouansp-story-suite/v1/stories', $settings + [
		'story_id'     => $story_id,
		'title'        => clouansp_transfer_str($item, 'title'),
		'description'  => clouansp_transfer_str($item, 'excerpt'),
		'thumbnail_id' => clouansp_transfer_map_media((int) ($item['thumbnail'] ?? 0), $ctx),
	]);
	if (is_wp_error($saved)) {
		clouansp_transfer_fail($ctx, $item, $saved->get_error_message());
		return;
	}
	if ($map_source && ! $settings['map_id']) {
		clouansp_transfer_note_unresolved($map_source, $story_id, [
			'location' => 'story_map',
			'field'    => __('Story map', 'clouds-and-spaceships'),
			'expects'  => 'clouansp_map',
		], $ctx);
	}

	clouansp_story_suite_purge_story_rows($story_id);
	clouansp_cache_flush('story');

	$paths = [];
	foreach (clouansp_transfer_rows($item, 'paths') as $row) {
		// The row's own source ID would override the route's {id} (the story).
		$params = array_diff_key(clouansp_transfer_scalars($row), ['id' => true]);
		$params['marker_icon_id'] = clouansp_transfer_map_media((int) ($params['marker_icon_id'] ?? 0), $ctx);

		$created = clouansp_transfer_rest('POST', "/clouansp-story-suite/v1/stories/{$story_id}/paths", $params);
		if (is_wp_error($created)) {
			clouansp_transfer_fail($ctx, $item, __('Story path', 'clouds-and-spaceships') . ': ' . $created->get_error_message());
			continue;
		}
		$paths[(int) ($row['id'] ?? 0)] = (int) $created['id'];
	}

	$nodes = [];
	foreach (clouansp_transfer_rows($item, 'nodes') as $row) {
		$params   = array_diff_key(clouansp_transfer_scalars($row), ['id' => true]);
		$substory = (int) ($params['substory_id'] ?? 0);

		$params['path_id']        = $paths[(int) ($params['path_id'] ?? 0)] ?? 0;
		$params['substory_id']    = clouansp_transfer_map_post($substory, $ctx, 'clouansp_substory');
		$params['icon_id']        = clouansp_transfer_map_media((int) ($params['icon_id'] ?? 0), $ctx);
		$params['marker_icon_id'] = clouansp_transfer_map_media((int) ($params['marker_icon_id'] ?? 0), $ctx);

		$created = clouansp_transfer_rest('POST', "/clouansp-story-suite/v1/stories/{$story_id}/nodes", $params);
		if (is_wp_error($created)) {
			clouansp_transfer_fail($ctx, $item, __('Story node', 'clouds-and-spaceships') . ': ' . $created->get_error_message());
			continue;
		}
		$nodes[(int) ($row['id'] ?? 0)] = (int) $created['id'];

		if ($substory && ! $params['substory_id']) {
			$entry = $ctx['package']['posts'][$substory] ?? [];
			clouansp_transfer_note_unresolved($substory, $story_id, [
				'location' => 'row',
				'field'    => sprintf(
					/* translators: %s: node or substory title */
					__('Story node "%s"', 'clouds-and-spaceships'),
					clouansp_transfer_str($row, 'title_override') ?: clouansp_transfer_str($entry, 'title') ?: __('(no title)', 'clouds-and-spaceships')
				),
				'expects'  => 'clouansp_substory',
				'row'      => ['table' => 'story_nodes', 'id' => (int) $created['id'], 'column' => 'substory_id'],
			], $ctx);
		}
	}

	foreach (clouansp_transfer_rows($item, 'edges') as $row) {
		$from = $nodes[(int) ($row['from_node_id'] ?? 0)] ?? 0;
		$to   = $nodes[(int) ($row['to_node_id'] ?? 0)] ?? 0;
		if (! $from || ! $to) {
			continue;
		}

		$created = clouansp_transfer_rest('POST', '/clouansp-story-suite/v1/edges', [
			'story_id'     => $story_id,
			'from_node_id' => $from,
			'to_node_id'   => $to,
			'sort_order'   => (int) ($row['sort_order'] ?? 0),
		]);
		if (is_wp_error($created)) {
			clouansp_transfer_fail($ctx, $item, __('Story connection', 'clouds-and-spaceships') . ': ' . $created->get_error_message());
			continue;
		}

		// Creating an edge takes no line style; it is set with an update.
		$style = array_intersect_key(clouansp_transfer_scalars($row), array_flip(['line_color', 'line_width', 'line_style']));
		if ($style) {
			clouansp_transfer_rest('PATCH', '/clouansp-story-suite/v1/edges/' . (int) $created['id'], $style);
		}
	}

	update_post_meta($story_id, '_clouansp_story_start_node_id', $nodes[$start_node] ?? 0);
}

// ── REST ──────────────────────────────────────────────────────────────────────

function clouansp_transfer_register_import_routes(): void {
	$can = static fn(): bool => current_user_can('manage_options');

	register_rest_route('clouansp-transfer/v1', '/import/upload', [
		'methods'             => 'POST',
		'callback'            => 'clouansp_transfer_rest_upload',
		'permission_callback' => $can,
	]);
	register_rest_route('clouansp-transfer/v1', '/import/run', [
		'methods'             => 'POST',
		'callback'            => 'clouansp_transfer_rest_run',
		'permission_callback' => $can,
		'args'                => [
			'token'       => ['type' => 'string', 'required' => true, 'pattern' => '^[A-Za-z0-9]{32}$'],
			'resolutions' => ['type' => 'object', 'default' => []],
		],
	]);
	register_rest_route('clouansp-transfer/v1', '/import/cancel', [
		'methods'             => 'POST',
		'callback'            => 'clouansp_transfer_rest_cancel',
		'permission_callback' => $can,
		'args'                => [
			'token' => ['type' => 'string', 'required' => true, 'pattern' => '^[A-Za-z0-9]{32}$'],
		],
	]);
	register_rest_route('clouansp-transfer/v1', '/import/search', [
		'methods'             => 'GET',
		'callback'            => 'clouansp_transfer_rest_search',
		'permission_callback' => $can,
		'args'                => [
			'post_type' => ['type' => 'string', 'default' => '', 'sanitize_callback' => 'sanitize_key'],
			'search'    => ['type' => 'string', 'default' => '', 'sanitize_callback' => 'sanitize_text_field'],
		],
	]);
}
add_action('rest_api_init', 'clouansp_transfer_register_import_routes');

/**
 * Receives a package, keeps it for the run step, and returns its analysis.
 */
function clouansp_transfer_rest_upload(WP_REST_Request $request): WP_REST_Response|WP_Error {
	$files = $request->get_file_params();
	if (empty($files['package'])) {
		return new WP_Error('no_file', __('Choose an export file to import.', 'clouds-and-spaceships'), ['status' => 400]);
	}

	require_once ABSPATH . 'wp-admin/includes/file.php';

	// The package waits outside the uploads folder, so it is never reachable
	// over the web, under a name nobody can guess.
	$token      = wp_generate_password(32, false);
	$dir_filter = static fn(array $dirs): array => [
		'path'   => untrailingslashit(get_temp_dir()) . '/clouansp-import',
		'url'    => '',
		'subdir' => '',
	] + $dirs;

	add_filter('upload_dir', $dir_filter);
	$upload = wp_handle_upload($files['package'], [
		'test_form'                => false,
		'mimes'                    => ['zip' => 'application/zip'],
		'unique_filename_callback' => static fn(): string => $token . '.zip',
	]);
	remove_filter('upload_dir', $dir_filter);

	if (isset($upload['error'])) {
		return new WP_Error('upload_failed', $upload['error'], ['status' => 400]);
	}

	$package = clouansp_transfer_read_package($upload['file']);
	if (is_wp_error($package)) {
		wp_delete_file($upload['file']);
		return $package;
	}

	set_transient('clouansp_import_' . $token, ['path' => $upload['file'], 'user' => get_current_user_id()], DAY_IN_SECONDS);
	wp_schedule_single_event(time() + DAY_IN_SECONDS, 'clouansp_transfer_cleanup', [$token]);

	return new WP_REST_Response(['token' => $token] + clouansp_transfer_analyse($package), 200);
}

/** The stored upload for a token, if it belongs to the current user. */
function clouansp_transfer_pending_upload(string $token): ?array {
	$data = get_transient('clouansp_import_' . $token);
	return is_array($data) && (int) ($data['user'] ?? 0) === get_current_user_id() && file_exists((string) ($data['path'] ?? ''))
		? $data
		: null;
}

function clouansp_transfer_rest_run(WP_REST_Request $request): WP_REST_Response|WP_Error {
	$token = (string) $request->get_param('token');
	$data  = clouansp_transfer_pending_upload($token);
	if (! $data) {
		return new WP_Error('expired', __('The uploaded file is no longer available. Upload it again.', 'clouds-and-spaceships'), ['status' => 410]);
	}

	$package = clouansp_transfer_read_package($data['path']);
	if (is_wp_error($package)) {
		clouansp_transfer_discard($token);
		return $package;
	}

	$resolutions = [];
	foreach ((array) $request->get_param('resolutions') as $source_id => $target) {
		if (absint($source_id)) {
			$resolutions[absint($source_id)] = absint($target);
		}
	}

	$report = clouansp_transfer_run($package, $resolutions);
	clouansp_transfer_discard($token);

	return new WP_REST_Response($report, 200);
}

function clouansp_transfer_rest_cancel(WP_REST_Request $request): WP_REST_Response {
	$token = (string) $request->get_param('token');
	if (clouansp_transfer_pending_upload($token)) {
		clouansp_transfer_discard($token);
	}
	return new WP_REST_Response(['cancelled' => true], 200);
}

/** Deletes a stored upload. Also the cron callback for abandoned ones. */
function clouansp_transfer_discard(string $token): void {
	$data = get_transient('clouansp_import_' . $token);
	if (is_array($data) && ! empty($data['path']) && file_exists($data['path'])) {
		wp_delete_file($data['path']);
	}
	delete_transient('clouansp_import_' . $token);
}
add_action('clouansp_transfer_cleanup', 'clouansp_transfer_discard');

/**
 * Posts a reference can be reconnected to: of one post type, or of any type
 * with an admin UI when the reference's type does not exist here.
 */
function clouansp_transfer_rest_search(WP_REST_Request $request): WP_REST_Response {
	$post_type = (string) $request->get_param('post_type');
	$types     = $post_type !== '' && post_type_exists($post_type)
		? [$post_type]
		: array_values(array_diff(get_post_types(['show_ui' => true]), ['attachment', 'wp_block', 'wp_navigation', 'wp_template', 'wp_template_part']));

	$posts = get_posts([
		'post_type'      => $types,
		'post_status'    => CLOUANSP_TRANSFER_STATUSES,
		's'              => (string) $request->get_param('search'),
		'posts_per_page' => 20,
		'orderby'        => 'title',
		'order'          => 'ASC',
	]);

	return new WP_REST_Response(array_map(static fn(WP_Post $post): array => [
		'id'        => $post->ID,
		'title'     => $post->post_title ?: __('(no title)', 'clouds-and-spaceships'),
		'typeLabel' => clouansp_transfer_type_label($post->post_type),
		'status'    => $post->post_status,
	], $posts), 200);
}
