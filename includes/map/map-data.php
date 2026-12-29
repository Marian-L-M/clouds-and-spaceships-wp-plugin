<?php

defined('ABSPATH') || exit;

/**
 * Direct database access notice.
 *
 * Reads the plugin's own custom tables, which have no WordPress API
 * equivalent, with every value passed through $wpdb->prepare(). These reads
 * *are* cached: raw rows go through clouansp_cache_get()/clouansp_cache_set() in
 * includes/cache.php, which stores them in transients (so a persistent object
 * cache is used when one is installed) and invalidates them by generation bump
 * on any write. The sniff cannot see through that wrapper.
 */
// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

/**
 * Public map-data API.
 *
 * The story block, other plugins and themes should read map data through
 * these functions instead of querying the clouansp_map_* tables or _clouansp_map_* meta
 * directly — the table/meta layout is considered private and may change.
 *
 * Callers must apply the visibility rules to the map and the maps it links to
 * (clouansp_map_suite_is_map_visible() with 'status', 'child_map_status' and
 * the 'status' of a parent map); these functions return data for any existing
 * map. Only the posts connected to infoboxes are checked here.
 */

// ── Visibility ────────────────────────────────────────────────────────────────

/**
 * Whether the current visitor may see a map with this post status. The blocks
 * ask this for the map itself and for every map it links to: a draft or private
 * map must not leak its title, image and URL through a public one.
 */
function clouansp_map_suite_is_map_visible(string $status): bool {
	if ($status === 'publish') {
		return true;
	}
	if ($status === 'private') {
		return current_user_can('read_private_posts');
	}
	return $status !== '' && current_user_can('clouansp_manage_maps');
}

/**
 * Whether the post connected to an infobox may be shown. Its status is
 * independent of the map's: a post can go back to draft, become private or land
 * in the trash while the map stays public.
 *
 * @param bool $as_visitor Answer for a logged-out visitor, not the current user.
 */
function clouansp_map_suite_is_linked_post_visible(WP_Post $post, bool $as_visitor = false): bool {
	if ($post->post_status === 'trash') {
		return false;
	}
	return is_post_status_viewable((string) get_post_status($post))
		|| (! $as_visitor && current_user_can('read_post', $post->ID));
}

// ── Texts ─────────────────────────────────────────────────────────────────────

/**
 * A stored or generated text without its HTML entities. The scripts escape
 * texts themselves, so a "&#8217;" or "&lt;3" would show up as such.
 */
function clouansp_map_suite_plain_text(string $text): string {
	return html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

/**
 * The same for a text that can be edited: sanitizing stores "I <3 maps" as
 * "I &lt;3 maps". A text that would not survive the next save as plain text, like
 * a literal "&lt;b&gt;", stays as it is stored.
 */
function clouansp_map_suite_editable_text(?string $text): ?string {
	if ($text === null || ! str_contains($text, '&')) {
		return $text;
	}
	$plain = clouansp_map_suite_plain_text($text);
	return clouansp_map_suite_plain_text(sanitize_textarea_field($plain)) === $plain ? $plain : $text;
}

// ── Infobox helpers ───────────────────────────────────────────────────────────

/**
 * Renders every Infobox block found in a post's content.
 *
 * Returns an array of rendered HTML strings (one per top-level infobox), or an
 * empty array when the post has none. Nested infoboxes (e.g. inside columns)
 * are picked up recursively; render_block renders the whole infobox subtree, so
 * groups/rows come along for free.
 */
function clouansp_map_suite_extract_infoboxes(WP_Post $post): array {
	$found = [];
	$walk  = static function (array $blocks) use (&$walk, &$found): void {
		foreach ($blocks as $block) {
			if (($block['blockName'] ?? '') === 'clouansp-wiki-suite/infobox') {
				$html = clouansp_variables_render(render_block($block));
				if (trim(wp_strip_all_tags($html)) !== '') {
					$found[] = $html;
				}
				continue; // don't descend into an infobox we've already rendered whole
			}
			if (! empty($block['innerBlocks'])) {
				$walk($block['innerBlocks']);
			}
		}
	};
	$walk(parse_blocks($post->post_content));

	return $found;
}

/**
 * Resolves the infobox for an object/area/label row into a display-ready array.
 *
 * The connected post (linked_post_id) is independent of the content source:
 * whenever one is set, post_url carries its permalink so the frontend can show
 * a "Read more" link, and its wiki Infobox blocks are pulled in when the
 * display_infobox flag is on. infobox_source picks where title/excerpt/image
 * come from — 'post' from the connected post (each gated by a show_* flag),
 * 'manual' from the stored infobox_data. `infobox_data` may be a raw JSON string
 * or an already-decoded array (normalized row), and also carries the flags.
 *
 * 'title' and 'excerpt' are plain text; 'content' and 'infoboxes' are HTML.
 *
 * A connected post the visitor may not see counts as empty. One with a password
 * keeps its title and link, as everywhere in WordPress, and hides the rest.
 *
 * @param bool $as_visitor Resolve for a logged-out visitor, not the current user.
 * @return array{title:string,excerpt:string,content:string,image_url:string,post_url:string,infoboxes:string[]}
 */
function clouansp_map_suite_resolve_infobox(array $item, bool $as_visitor = false): array {
	$linked    = ! empty($item['linked_post_id']) ? get_post((int) $item['linked_post_id']) : null;
	$visible   = $linked && clouansp_map_suite_is_linked_post_visible($linked, $as_visitor);
	$protected = $visible && post_password_required($linked);
	$post_url  = $visible ? (get_permalink($linked) ?: '') : '';

	$ib = $item['infobox_data'] ?? null;
	if (is_string($ib)) {
		$ib = json_decode($ib, true);
	}
	if (! is_array($ib)) {
		$ib = [];
	}

	// Display flags default on when absent.
	$flag = static function (string $key) use ($ib): bool {
		return ! array_key_exists($key, $ib) || ! empty($ib[$key]);
	};

	// Wiki infoboxes come from the connected post regardless of content source,
	// so a manually-written description can sit alongside the pulled infoboxes.
	$infoboxes = ($visible && ! $protected && $flag('display_infobox'))
		? clouansp_map_suite_extract_infoboxes($linked)
		: [];

	if (($item['infobox_source'] ?? '') === 'post' && $linked) {
		// Post source shows the excerpt (manual or generated by get_the_excerpt),
		// never the raw content — so hiding the excerpt reveals nothing else.
		// A hidden post ends up here too: manual texts from before the author
		// switched to the post must not come back in its place.
		$open = $visible && ! $protected;
		return [
			'title'     => $visible && $flag('show_title') ? clouansp_map_suite_plain_text($linked->post_title) : '',
			'excerpt'   => $open && $flag('show_excerpt') ? clouansp_map_suite_plain_text(get_the_excerpt($linked)) : '',
			'content'   => '',
			'image_url' => $open && $flag('show_thumbnail') ? (get_the_post_thumbnail_url($linked->ID, 'medium') ?: '') : '',
			'post_url'  => $post_url,
			'infoboxes' => $infoboxes,
		];
	}

	return [
		'title'     => (string) clouansp_map_suite_editable_text($ib['title'] ?? ''),
		'excerpt'   => '',
		'content'   => $ib['description'] ?? '',
		'image_url' => ! empty($ib['image_id']) ? (wp_get_attachment_image_url((int) $ib['image_id'], 'medium') ?: '') : '',
		'post_url'  => $post_url,
		'infoboxes' => $infoboxes,
	];
}

/**
 * Returns the full render data for a map, or null if the ID is not a map.
 *
 * Options:
 *  - objects            bool   include object rows (default true)
 *  - areas              bool   include area rows (default true)
 *  - hierarchy          bool   include child hierarchy regions (default false)
 *  - parents            bool   include parent map references (default false)
 *  - resolve_infoboxes  bool   attach 'infobox_resolved' to objects/areas/labels (default false)
 *  - as_visitor         bool   resolve infoboxes for a logged-out visitor (default false)
 *  - image_size         string attachment size for map/bg image URLs (default 'full')
 *
 * Object/area rows use the same normalized shape as the REST API
 * (see clouansp_map_suite_normalize_object_row / clouansp_map_suite_normalize_area_row).
 */
function clouansp_map_suite_get_map_data(int $map_id, array $opts = []): ?array {
	$opts = array_merge([
		'objects'           => true,
		'areas'             => true,
		'labels'            => true,
		'hierarchy'         => false,
		'parents'           => false,
		'resolve_infoboxes' => false,
		'as_visitor'        => false,
		'image_size'        => 'full',
	], $opts);

	$map = get_post($map_id);
	if (! $map || $map->post_type !== 'clouansp_map') {
		return null;
	}

	global $wpdb;

	$width       = (int) (get_post_meta($map_id, '_clouansp_map_width', true) ?: 1000);
	$ratio       = (float) (get_post_meta($map_id, '_clouansp_map_aspect_ratio', true) ?: 1.0);
	$bg_image_id = (int) get_post_meta($map_id, '_clouansp_map_bg_image_id', true);
	$image_id    = (int) get_post_meta($map_id, '_clouansp_map_image_id', true);

	$data = [
		'id'           => $map_id,
		'title'        => clouansp_map_suite_plain_text($map->post_title),
		'status'       => $map->post_status,
		'width'        => $width,
		'aspect_ratio' => $ratio,
		'height'       => $ratio > 0 ? (int) round($width / $ratio) : $width,
		'bg_type'      => get_post_meta($map_id, '_clouansp_map_bg_type', true) ?: 'color',
		'bg_color'     => get_post_meta($map_id, '_clouansp_map_bg_color', true) ?: '#1a1a2e',
		'bg_image_id'  => $bg_image_id,
		'bg_image_url' => $bg_image_id ? (wp_get_attachment_image_url($bg_image_id, $opts['image_size']) ?: '') : '',
		'image_id'     => $image_id,
		'image_url'    => $image_id ? (wp_get_attachment_image_url($image_id, $opts['image_size']) ?: '') : '',
		'image_x'      => (float) get_post_meta($map_id, '_clouansp_map_image_x', true),
		'image_y'      => (float) get_post_meta($map_id, '_clouansp_map_image_y', true),
		'image_w'      => (float) (get_post_meta($map_id, '_clouansp_map_image_width', true) ?: 1.0),
		'is_master'    => (bool) get_post_meta($map_id, '_clouansp_map_is_master', true),
		'objects'           => [],
		'areas'             => [],
		'labels'            => [],
		'hierarchy_regions' => [],
		'parent_maps'       => [],
	];

	$attach_infobox = static function (array $row) use ($opts): array {
		if ($opts['resolve_infoboxes']) {
			$row['infobox_resolved'] = clouansp_map_suite_resolve_infobox($row, $opts['as_visitor']);
		}
		return $row;
	};

	// Warm the post/meta caches for every post the rows reference, so the
	// per-row get_post()/get_post_meta() calls below don't each hit the DB.
	$prime_rows = static function (array $rows, array $keys): void {
		$ids = [];
		foreach ($rows as $row) {
			foreach ($keys as $key) {
				if (! empty($row[$key])) {
					$ids[] = (int) $row[$key];
				}
			}
		}
		if ($ids) {
			_prime_post_caches(array_unique($ids), false, true);
		}
	};

	// Raw table rows come from the render cache (includes/cache.php); everything
	// derived from posts/meta below stays live so cached rows never carry
	// user- or status-dependent data.
	$row_cache   = clouansp_cache_get('map', $map_id);
	$cache_dirty = false;
	$cached_rows = static function (string $kind, callable $query) use (&$row_cache, &$cache_dirty): array {
		if (! array_key_exists($kind, $row_cache)) {
			$row_cache[$kind] = $query();
			$cache_dirty      = true;
		}
		return $row_cache[$kind];
	};

	if ($opts['objects']) {
		$rows = $cached_rows('objects', static fn(): array => $wpdb->get_results(
			$wpdb->prepare("SELECT * FROM {$wpdb->prefix}clouansp_map_objects WHERE map_id = %d ORDER BY id ASC", $map_id),
			ARRAY_A
		) ?: []);
		$prime_rows($rows, $opts['resolve_infoboxes'] ? ['linked_post_id', 'icon_image_id'] : ['icon_image_id']);
		$data['objects'] = array_map(
			fn($row) => $attach_infobox(clouansp_map_suite_normalize_object_row($row)),
			$rows
		);
	}

	if ($opts['areas']) {
		$rows = $cached_rows('areas', static fn(): array => $wpdb->get_results(
			$wpdb->prepare("SELECT * FROM {$wpdb->prefix}clouansp_map_areas WHERE map_id = %d ORDER BY id ASC", $map_id),
			ARRAY_A
		) ?: []);
		if ($opts['resolve_infoboxes']) {
			$prime_rows($rows, ['linked_post_id']);
		}
		$data['areas'] = array_map(
			fn($row) => $attach_infobox(clouansp_map_suite_normalize_area_row($row)),
			$rows
		);
	}

	if ($opts['labels']) {
		$rows = $cached_rows('labels', static fn(): array => $wpdb->get_results(
			$wpdb->prepare("SELECT * FROM {$wpdb->prefix}clouansp_map_labels WHERE map_id = %d ORDER BY id ASC", $map_id),
			ARRAY_A
		) ?: []);
		if ($opts['resolve_infoboxes']) {
			$prime_rows($rows, ['linked_post_id']);
		}
		$data['labels'] = array_map(
			fn($row) => $attach_infobox(clouansp_map_suite_normalize_label_row($row)),
			$rows
		);
	}

	if ($opts['hierarchy']) {
		$rows = $cached_rows('hierarchy', static fn(): array => $wpdb->get_results(
			$wpdb->prepare("SELECT * FROM {$wpdb->prefix}clouansp_map_hierarchy WHERE parent_map_id = %d ORDER BY id ASC", $map_id),
			ARRAY_A
		) ?: []);
		$prime_rows($rows, ['child_map_id']);
		$data['hierarchy_regions'] = array_map(function ($row) {
			$row['nodes']         = $row['nodes']         ? json_decode($row['nodes'], true) : [];
			$row['canvas_styles'] = $row['canvas_styles'] ? json_decode($row['canvas_styles'], true) : (object) [];
			$row['shape_type']    = (string) (($row['shape_type'] ?? '') ?: 'POLYGON');
			foreach (['id', 'parent_map_id', 'child_map_id'] as $k) {
				$row[$k] = (int) ($row[$k] ?? 0);
			}
			foreach (['title_override', 'description_override'] as $k) {
				$row[$k] = clouansp_map_suite_editable_text($row[$k] ?? null);
			}

			$child    = get_post((int) $row['child_map_id']);
			$image_id = $child ? (int) get_post_meta($child->ID, '_clouansp_map_image_id', true) : 0;
			$row['child_map_title']     = $child ? clouansp_map_suite_plain_text($child->post_title) : '';
			$row['child_map_status']    = $child ? $child->post_status : '';
			// Raw excerpt only — get_the_excerpt() would fall back to trimming
			// post_content, which holds the map description. The description
			// must not surface where a map is merely used as a base.
			$row['child_map_excerpt']   = $child ? clouansp_map_suite_plain_text($child->post_excerpt) : '';
			$row['child_map_thumbnail'] = $image_id ? (wp_get_attachment_image_url($image_id, 'medium') ?: '') : '';
			$row['child_map_url']       = $child ? (get_permalink($child) ?: '') : '';

			return $row;
		}, $rows ?: []);
	}

	if ($opts['parents']) {
		$rows = $cached_rows('parents', static fn(): array => $wpdb->get_results(
			$wpdb->prepare("SELECT parent_map_id FROM {$wpdb->prefix}clouansp_map_hierarchy WHERE child_map_id = %d", $map_id),
			ARRAY_A
		) ?: []);
		$data['parent_maps'] = array_values(array_filter(array_map(function ($row) {
			$parent = get_post((int) $row['parent_map_id']);
			if (! $parent || $parent->post_type !== 'clouansp_map') return null;
			$image_id = (int) get_post_meta($parent->ID, '_clouansp_map_image_id', true);
			return [
				'map_id'    => $parent->ID,
				'title'     => clouansp_map_suite_plain_text($parent->post_title),
				'status'    => $parent->post_status,
				'thumbnail' => $image_id ? (wp_get_attachment_image_url($image_id, 'thumbnail') ?: '') : '',
				'url'       => get_permalink($parent) ?: '',
			];
		}, $rows ?: [])));
	}

	if ($cache_dirty) {
		clouansp_cache_set('map', $map_id, $row_cache);
	}

	return $data;
}
