<?php

defined('ABSPATH') || exit;

/**
 * Export — turns a selection of CNS content into a transfer package.
 *
 * The package is a zip of JSON files plus the media they use:
 *
 *   manifest.json   format version, plugin/DB/WP versions, item counts
 *   index.json      identity of every post and attachment the package
 *                   mentions, keyed by its ID on the exporting site
 *   wiki.json … story.json, icon.json   one list of items per type
 *   variable.json   data variables, see variables.php
 *   media/<uid>.<ext>
 *
 * Inside the item lists every reference stays a source-site ID. index.json
 * says what each ID is (type, UUID, slug, title, and whether the item itself is
 * in the package), which is all an import needs to map it to an ID on its own
 * site or to ask the user to reconnect it.
 *
 * Map and story table rows are written in the parameter shape of the REST
 * endpoints that create them, so an import can replay them through those
 * endpoints and get exactly the validation the editors get.
 */

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

/**
 * Blocks whose attributes hold post or attachment IDs, by kind. Gallery images
 * are core/image inner blocks, so they are covered by core/image.
 */
const CLOUANSP_TRANSFER_BLOCK_REFS = [
	'clouansp-map-suite/map'        => ['post' => ['mapId']],
	'clouansp-story-suite/story'    => ['post' => ['storyId']],
	'clouansp-wiki-suite/wiki-card' => ['post' => ['postId']],
	'core/image'                    => ['media' => ['id']],
	'core/cover'                    => ['media' => ['id']],
	'core/media-text'               => ['media' => ['mediaId']],
];

/**
 * Builds the package contents for a selection.
 *
 * @param array<string, array> $selection Type key => post IDs, or UUIDs for
 *                                         "variable". Unknown types and IDs of
 *                                         the wrong type are ignored.
 * @return array{files: array<string, mixed>, media: array<string, string>}
 *               JSON documents by file name, and media zip paths => local file paths.
 */
function clouansp_transfer_build_package(array $selection): array {
	$refs  = ['posts' => [], 'media' => [], 'variables' => []];
	$files = [];
	$seen  = [];

	foreach (CLOUANSP_TRANSFER_POST_TYPES as $type => $post_type) {
		$items = [];
		foreach (clouansp_transfer_selected_posts($selection[$type] ?? [], $post_type) as $post) {
			clouansp_transfer_ensure_unique_uid($post->ID, $seen);

			// Each item lists what it references, so an import can say which
			// items a missing reference affects.
			$item_refs = ['posts' => [], 'media' => []];
			$item      = clouansp_transfer_export_item($post, $item_refs);
			unset($item_refs['posts'][$post->ID]);
			$item['refs'] = [
				'posts' => array_keys($item_refs['posts']),
				'media' => array_keys($item_refs['media']),
			];
			$items[] = $item;

			$refs['posts']     += $item_refs['posts'];
			$refs['media']     += $item_refs['media'];
			$refs['variables'] += $item_refs['variables'] ?? [];
		}
		$files["{$type}.json"] = $items;
	}

	$icons = array_values(array_filter(
		array_map('absint', (array) ($selection['icon'] ?? [])),
		'clouansp_transfer_is_icon'
	));
	foreach ($icons as $icon_id) {
		$refs['media'][$icon_id] = true;
	}
	$files['icon.json'] = $icons;

	$files['variable.json'] = clouansp_transfer_export_variables((array) ($selection['variable'] ?? []));

	$included = [];
	foreach (CLOUANSP_TRANSFER_POST_TYPES as $type => $post_type) {
		foreach ($files["{$type}.json"] as $item) {
			$included[$item['id']] = true;
		}
	}

	[$media_index, $media_files] = clouansp_transfer_media_index(array_keys($refs['media']));

	$files['index.json'] = [
		'posts' => clouansp_transfer_post_index(array_keys($refs['posts'] + $included), $included),
		'media' => $media_index,
		'variables' => clouansp_transfer_variable_index(array_keys($refs['variables']), $files['variable.json']),
	];

	$counts = ['icon' => count($icons), 'variable' => count($files['variable.json'])];
	foreach (CLOUANSP_TRANSFER_POST_TYPES as $type => $post_type) {
		$counts[$type] = count($files["{$type}.json"]);
	}

	$files['manifest.json'] = [
		'format'         => CLOUANSP_TRANSFER_FORMAT,
		'plugin_version' => CLOUANSP_VERSION,
		'db_version'     => CLOUANSP_DB_VERSION,
		'wp_version'     => get_bloginfo('version'),
		'source_url'     => home_url('/'),
		'exported_at'    => gmdate('c'),
		'counts'         => $counts,
	];

	return ['files' => $files, 'media' => $media_files];
}

/**
 * The selected posts of one type, oldest first, skipping anything trashed or
 * not of that type.
 *
 * @return WP_Post[]
 */
function clouansp_transfer_selected_posts(array $ids, string $post_type): array {
	$ids = array_filter(array_map('absint', $ids));
	if (! $ids) {
		return [];
	}

	return get_posts([
		'post_type'      => $post_type,
		'post__in'       => $ids,
		'post_status'    => CLOUANSP_TRANSFER_STATUSES,
		'posts_per_page' => -1,
		'orderby'        => 'ID',
		'order'          => 'ASC',
	]);
}

/**
 * Gives a post a fresh UUID when an earlier post in the same export already
 * carries its UUID — the trace of a duplicator plugin copying post meta.
 * Posts are exported oldest first, so the copy is the one that changes.
 */
function clouansp_transfer_ensure_unique_uid(int $post_id, array &$seen): void {
	$uid = clouansp_get_uid($post_id);
	if (isset($seen[$uid])) {
		$uid = wp_generate_uuid4();
		update_post_meta($post_id, CLOUANSP_UID_META_KEY, $uid);
	}
	$seen[$uid] = true;
}

function clouansp_transfer_is_icon(int $attachment_id): bool {
	return $attachment_id > 0
		&& get_post_type($attachment_id) === 'attachment'
		&& get_post_meta($attachment_id, '_clouansp_map_icon', true) === '1';
}

// ── Items ─────────────────────────────────────────────────────────────────────

/**
 * Serializes one post, recording every post and attachment it references.
 *
 * @param array{posts: array<int, true>, media: array<int, true>} $refs
 */
function clouansp_transfer_export_item(WP_Post $post, array &$refs): array {
	$item = clouansp_transfer_export_post_fields($post, $refs);

	if ($post->post_type === 'clouansp_map') {
		$item += clouansp_transfer_export_map($post->ID, $refs);
	} elseif ($post->post_type === 'clouansp_story') {
		$item += clouansp_transfer_export_story($post->ID, $refs);
	}

	return $item;
}

/** The core post fields shared by every type. */
function clouansp_transfer_export_post_fields(WP_Post $post, array &$refs): array {
	$author = get_userdata((int) $post->post_author);

	// Raw meta rather than get_post_thumbnail_id(): the wiki and story
	// placeholder filters would otherwise export the placeholder image as if
	// the post had chosen it.
	$thumbnail_id = (int) get_post_meta($post->ID, '_thumbnail_id', true);
	clouansp_transfer_ref_media($thumbnail_id, $refs);

	$parent_id = (int) $post->post_parent;
	clouansp_transfer_ref_post($parent_id, $refs);

	clouansp_transfer_collect_content_refs($post->post_content, $refs);

	$terms = [];
	foreach (get_object_taxonomies($post->post_type) as $taxonomy) {
		$object_terms = wp_get_object_terms($post->ID, $taxonomy);
		if (is_wp_error($object_terms) || ! $object_terms) {
			continue;
		}
		$terms[$taxonomy] = array_map(static function (WP_Term $term) use ($taxonomy): array {
			$ancestors = array_map(static function (int $id) use ($taxonomy): array {
				$ancestor = get_term($id, $taxonomy);
				return ['slug' => $ancestor->slug, 'name' => $ancestor->name];
			}, get_ancestors($term->term_id, $taxonomy, 'taxonomy'));
			return [
				'slug'      => $term->slug,
				'name'      => $term->name,
				'parent'    => $ancestors[0]['slug'] ?? '',
				// Topmost first, so an import can create what is missing.
				'ancestors' => array_reverse($ancestors),
			];
		}, $object_terms);
	}

	return [
		'id'             => $post->ID,
		'uid'            => clouansp_get_uid($post->ID),
		'post_type'      => $post->post_type,
		'title'          => $post->post_title,
		'slug'           => $post->post_name,
		'status'         => $post->post_status,
		'content'        => $post->post_content,
		'excerpt'        => $post->post_excerpt,
		'date_gmt'       => $post->post_date_gmt,
		'menu_order'     => (int) $post->menu_order,
		'parent'         => $parent_id,
		'author'         => $author ? $author->user_login : '',
		'comment_status' => $post->comment_status,
		'thumbnail'      => $thumbnail_id,
		'terms'          => $terms,
	];
}

/** Map settings and table rows, as the map REST endpoints take them. */
function clouansp_transfer_export_map(int $map_id, array &$refs): array {
	global $wpdb;

	$meta = static fn(string $key): string => (string) get_post_meta($map_id, '_clouansp_map_' . $key, true);

	$settings = [
		'width'             => (int) $meta('width'),
		'aspect_ratio'      => (float) $meta('aspect_ratio'),
		'time'              => (int) $meta('time'),
		'image_id'          => (int) $meta('image_id'),
		'image_x'           => (float) $meta('image_x'),
		'image_y'           => (float) $meta('image_y'),
		'image_width'       => (float) $meta('image_width'),
		'is_master'         => (bool) $meta('is_master'),
		'bg_type'           => $meta('bg_type'),
		'bg_color'          => $meta('bg_color'),
		'bg_image_id'       => (int) $meta('bg_image_id'),
		'zoom_main_color'   => $meta('zoom_main_color'),
		'zoom_accent_color' => $meta('zoom_accent_color'),
		// Unset reads as visible; only an explicit '0' hides a layer.
		'show_areas'        => $meta('show_areas') !== '0',
		'show_objects'      => $meta('show_objects') !== '0',
		'show_labels'       => $meta('show_labels') !== '0',
	];
	// Unset meta would fail the endpoint's minimums or enum; drop it so the
	// endpoint's defaults apply.
	foreach (['width', 'aspect_ratio', 'image_width', 'bg_type'] as $key) {
		if (! $settings[$key]) {
			unset($settings[$key]);
		}
	}
	clouansp_transfer_ref_media($settings['image_id'], $refs);
	clouansp_transfer_ref_media($settings['bg_image_id'], $refs);

	$rows = [
		'objects'   => $wpdb->get_results($wpdb->prepare("SELECT * FROM {$wpdb->prefix}clouansp_map_objects WHERE map_id = %d ORDER BY id ASC", $map_id), ARRAY_A) ?: [],
		'areas'     => $wpdb->get_results($wpdb->prepare("SELECT * FROM {$wpdb->prefix}clouansp_map_areas WHERE map_id = %d ORDER BY id ASC", $map_id), ARRAY_A) ?: [],
		'labels'    => $wpdb->get_results($wpdb->prepare("SELECT * FROM {$wpdb->prefix}clouansp_map_labels WHERE map_id = %d ORDER BY id ASC", $map_id), ARRAY_A) ?: [],
		'hierarchy' => $wpdb->get_results($wpdb->prepare("SELECT * FROM {$wpdb->prefix}clouansp_map_hierarchy WHERE parent_map_id = %d ORDER BY id ASC", $map_id), ARRAY_A) ?: [],
	];

	$objects = array_map(static function (array $row) use (&$refs): array {
		$styles = clouansp_transfer_json_column($row['canvas_styles']);
		clouansp_transfer_ref_media((int) $row['icon_image_id'], $refs);
		return clouansp_transfer_infobox_params($row, $refs) + [
			'type'          => $row['type'],
			'title'         => $row['title'],
			'x'             => (int) $row['x'],
			'y'             => (int) $row['y'],
			'object_time'   => (int) $row['object_time'],
			'icon_image_id' => (int) $row['icon_image_id'],
		] + clouansp_transfer_style_params($styles, [
			'displayMode'    => 'display_mode',
			'size'           => 'style_size',
			'fillStyle'      => 'style_fill',
			'strokeStyle'    => 'style_stroke',
			'bgColor'        => 'style_bg',
			'borderColor'    => 'style_border_color',
			'borderWidth'    => 'style_border_width',
			'textFontFamily' => 'style_font_family',
			'textFontSize'   => 'style_font_size',
			'textColor'      => 'style_text_color',
		]);
	}, $rows['objects']);

	$shape_styles = [
		'fill'            => 'style_fill',
		'stroke'          => 'style_stroke',
		'strokeWidth'     => 'style_stroke_width',
		'labelHidden'     => 'style_label_hidden',
		'labelFontFamily' => 'style_label_font_family',
		'labelFontSize'   => 'style_label_font_size',
		'labelColor'      => 'style_label_color',
	];

	$areas = array_map(static function (array $row) use (&$refs, $shape_styles): array {
		return clouansp_transfer_infobox_params($row, $refs) + [
			'type'        => $row['type'],
			'shape_type'  => $row['shape_type'],
			'title'       => $row['title'],
			'object_time' => (int) $row['object_time'],
			'nodes'       => (string) ($row['nodes'] ?: '[]'),
		] + clouansp_transfer_style_params(clouansp_transfer_json_column($row['canvas_styles']), $shape_styles);
	}, $rows['areas']);

	$labels = array_map(static function (array $row) use (&$refs): array {
		return clouansp_transfer_infobox_params($row, $refs) + [
			'text'        => $row['text'],
			'placement'   => $row['placement'],
			'x'           => (int) $row['x'],
			'y'           => (int) $row['y'],
			'offset_x'    => (int) $row['offset_x'],
			'offset_y'    => (int) $row['offset_y'],
			'object_time' => (int) $row['object_time'],
		] + clouansp_transfer_style_params(clouansp_transfer_json_column($row['canvas_styles']), [
			'bgColor'     => 'style_bg',
			'borderColor' => 'style_border',
			'textColor'   => 'style_text_color',
			'fontSize'    => 'style_font_size',
		]);
	}, $rows['labels']);

	$hierarchy = array_map(static function (array $row) use (&$refs, $shape_styles): array {
		clouansp_transfer_ref_post((int) $row['child_map_id'], $refs);
		return [
			'child_map_id'         => (int) $row['child_map_id'],
			'shape_type'           => $row['shape_type'],
			'nodes'                => (string) ($row['nodes'] ?: '[]'),
			'title_override'       => (string) $row['title_override'],
			'description_override' => (string) $row['description_override'],
		] + clouansp_transfer_style_params(clouansp_transfer_json_column($row['canvas_styles']), $shape_styles + [
			'tipBgColor'     => 'style_tip_bg',
			'tipBorderColor' => 'style_tip_border',
			'tipTextColor'   => 'style_tip_text',
		]);
	}, $rows['hierarchy']);

	return [
		'settings'  => $settings,
		'objects'   => $objects,
		'areas'     => $areas,
		'labels'    => $labels,
		'hierarchy' => $hierarchy,
	];
}

/**
 * Story settings and table rows. Path and node IDs are kept so edges, nodes
 * and the start node can point at them; an import maps them to the new rows.
 */
function clouansp_transfer_export_story(int $story_id, array &$refs): array {
	global $wpdb;

	$meta = static fn(string $key): string => (string) get_post_meta($story_id, '_clouansp_story_' . $key, true);

	$settings = [
		'map_id'               => (int) $meta('map_id'),
		'start_node_id'        => (int) $meta('start_node_id'),
		'line_color'           => $meta('line_color'),
		'line_width'           => (float) $meta('line_width'),
		'line_style'           => $meta('line_style'),
		'marker_color'         => $meta('marker_color'),
		'marker_size'          => (float) $meta('marker_size'),
		'marker_type'          => $meta('marker_type'),
		'marker_icon_id'       => (int) $meta('marker_icon_id'),
		'marker_icon_offset_x' => (float) $meta('marker_icon_offset_x'),
		'marker_icon_offset_y' => (float) $meta('marker_icon_offset_y'),
		'show_areas'           => $meta('show_areas') !== '0',
		'show_objects'         => $meta('show_objects') !== '0',
		'show_labels'          => $meta('show_labels') !== '0',
		'disable_map_click'    => $meta('disable_map_click') === '1',
		'hide_window'          => $meta('hide_window') === '1',
	];
	clouansp_transfer_ref_post($settings['map_id'], $refs);
	clouansp_transfer_ref_media($settings['marker_icon_id'], $refs);

	$rows = [
		'paths' => $wpdb->get_results($wpdb->prepare("SELECT * FROM {$wpdb->prefix}clouansp_story_paths WHERE story_id = %d ORDER BY id ASC", $story_id), ARRAY_A) ?: [],
		'nodes' => $wpdb->get_results($wpdb->prepare("SELECT * FROM {$wpdb->prefix}clouansp_story_nodes WHERE story_id = %d ORDER BY id ASC", $story_id), ARRAY_A) ?: [],
		'edges' => $wpdb->get_results($wpdb->prepare("SELECT * FROM {$wpdb->prefix}clouansp_story_edges WHERE story_id = %d ORDER BY id ASC", $story_id), ARRAY_A) ?: [],
	];

	$paths = array_map(static function (array $row) use (&$refs): array {
		clouansp_transfer_ref_media((int) $row['marker_icon_id'], $refs);
		return [
			'id'                   => (int) $row['id'],
			'label'                => $row['label'],
			'sort_order'           => (int) $row['sort_order'],
			'marker_color'         => $row['marker_color'],
			'marker_size'          => (float) $row['marker_size'],
			'marker_type'          => $row['marker_type'],
			'marker_icon_id'       => (int) $row['marker_icon_id'],
			'marker_icon_offset_x' => (float) $row['marker_icon_offset_x'],
			'marker_icon_offset_y' => (float) $row['marker_icon_offset_y'],
		];
	}, $rows['paths']);

	$float_or_null = static fn($v): ?float => $v === null ? null : (float) $v;

	$nodes = array_map(static function (array $row) use (&$refs, $float_or_null): array {
		clouansp_transfer_ref_post((int) $row['substory_id'], $refs);
		clouansp_transfer_ref_media((int) $row['icon_id'], $refs);
		clouansp_transfer_ref_media((int) $row['marker_icon_id'], $refs);
		return [
			'id'                   => (int) $row['id'],
			'path_id'              => (int) $row['path_id'],
			'substory_id'          => (int) $row['substory_id'],
			'title_override'       => $row['title_override'],
			'excerpt_override'     => $row['excerpt_override'],
			'x'                    => (float) $row['x'],
			'y'                    => (float) $row['y'],
			'icon_type'            => $row['icon_type'],
			'icon_id'              => (int) $row['icon_id'],
			'icon_color'           => $row['icon_color'],
			'icon_size'            => (float) $row['icon_size'],
			'icon_border_color'    => $row['icon_border_color'],
			'icon_border_width'    => (float) $row['icon_border_width'],
			'icon_bg_color'        => $row['icon_bg_color'],
			'icon_bg_shape'        => $row['icon_bg_shape'],
			'marker_type'          => $row['marker_type'],
			'marker_icon_id'       => (int) $row['marker_icon_id'],
			'marker_color'         => $row['marker_color'],
			'marker_size'          => $float_or_null($row['marker_size']),
			'marker_icon_offset_x' => $float_or_null($row['marker_icon_offset_x']),
			'marker_icon_offset_y' => $float_or_null($row['marker_icon_offset_y']),
		];
	}, $rows['nodes']);

	$edges = array_map(static function (array $row) use ($float_or_null): array {
		return [
			'from_node_id' => (int) $row['from_node_id'],
			'to_node_id'   => (int) $row['to_node_id'],
			'sort_order'   => (int) $row['sort_order'],
			'line_color'   => $row['line_color'],
			'line_width'   => $float_or_null($row['line_width']),
			'line_style'   => $row['line_style'],
		];
	}, $rows['edges']);

	return [
		'settings' => $settings,
		'paths'    => $paths,
		'nodes'    => $nodes,
		'edges'    => $edges,
	];
}

// ── Row helpers ───────────────────────────────────────────────────────────────

function clouansp_transfer_json_column(?string $value): array {
	$decoded = $value ? json_decode($value, true) : null;
	return is_array($decoded) ? $decoded : [];
}

/**
 * Renames a canvas_styles bag to its REST parameters. Keys the row lacks are
 * left out, so the endpoint's default applies just as it did when the row was
 * written.
 */
function clouansp_transfer_style_params(array $styles, array $map): array {
	$params = [];
	foreach ($map as $style_key => $param) {
		if (array_key_exists($style_key, $styles)) {
			$params[$param] = $styles[$style_key];
		}
	}
	return $params;
}

/** The infobox REST parameters of an object, area or label row. */
function clouansp_transfer_infobox_params(array $row, array &$refs): array {
	$ib = clouansp_transfer_json_column($row['infobox_data']);

	$linked_post_id = (int) $row['linked_post_id'];
	$image_id       = (int) ($ib['image_id'] ?? 0);
	clouansp_transfer_ref_post($linked_post_id, $refs);
	clouansp_transfer_ref_media($image_id, $refs);

	return [
		'infobox_source'      => $row['infobox_source'],
		'linked_post_id'      => $linked_post_id,
		'infobox_title'       => (string) ($ib['title'] ?? ''),
		'infobox_description' => (string) ($ib['description'] ?? ''),
		'infobox_image_id'    => $image_id,
	] + array_intersect_key($ib, array_flip(['display_infobox', 'show_title', 'show_excerpt', 'show_thumbnail']));
}

// ── References ────────────────────────────────────────────────────────────────

function clouansp_transfer_ref_post(int $post_id, array &$refs): void {
	if ($post_id > 0) {
		$refs['posts'][$post_id] = true;
	}
}

function clouansp_transfer_ref_media(int $attachment_id, array &$refs): void {
	if ($attachment_id > 0) {
		$refs['media'][$attachment_id] = true;
	}
}

/**
 * Records the posts and attachments that post content points at: the IDs in
 * CNS and core media block attributes, glossary term links, and data variables.
 */
function clouansp_transfer_collect_content_refs(string $content, array &$refs): void {
	if ($content === '') {
		return;
	}

	$walk = static function (array $blocks) use (&$walk, &$refs): void {
		foreach ($blocks as $block) {
			foreach (CLOUANSP_TRANSFER_BLOCK_REFS[$block['blockName'] ?? ''] ?? [] as $kind => $attrs) {
				foreach ($attrs as $attr) {
					$id = (int) ($block['attrs'][$attr] ?? 0);
					$kind === 'post' ? clouansp_transfer_ref_post($id, $refs) : clouansp_transfer_ref_media($id, $refs);
				}
			}
			$walk($block['innerBlocks'] ?? []);
		}
	};
	$walk(parse_blocks($content));

	clouansp_transfer_ref_variables($content, $refs);

	if (preg_match_all('/data-glossary-id="(\d+)"/', $content, $matches)) {
		foreach ($matches[1] as $id) {
			clouansp_transfer_ref_post((int) $id, $refs);
		}
	}
}

/**
 * Identity of every post the package mentions, keyed by source ID. A post the
 * exporting site no longer has is listed as missing, so an import can offer to
 * reconnect the reference instead of silently dropping it.
 */
function clouansp_transfer_post_index(array $post_ids, array $included): array {
	$index = [];
	foreach ($post_ids as $post_id) {
		$post = get_post($post_id);
		if (! $post || $post->post_type === 'attachment') {
			$index[$post_id] = ['missing' => true];
			continue;
		}
		$is_cns = in_array($post->post_type, CLOUANSP_UID_POST_TYPES, true);
		$index[$post_id] = [
			// Only CNS posts get a UUID; other post types are left untouched
			// and matched by type and slug instead.
			'uid'       => $is_cns ? clouansp_get_uid($post_id) : '',
			'post_type' => $post->post_type,
			'slug'      => $post->post_name,
			'title'     => $post->post_title,
			'included'  => isset($included[$post_id]),
		];
	}
	return $index;
}

/**
 * Identity of every referenced attachment, and the files to bundle. Only
 * images travel: an import accepts nothing else, so anything else is listed
 * without a file and comes up as a missing reference.
 *
 * @return array{0: array<int, array>, 1: array<string, string>}
 */
function clouansp_transfer_media_index(array $attachment_ids): array {
	$index = [];
	$files = [];
	foreach ($attachment_ids as $attachment_id) {
		$path = get_post_type($attachment_id) === 'attachment' ? get_attached_file($attachment_id) : false;
		$mime = (string) get_post_mime_type($attachment_id);
		if (! $path || ! file_exists($path) || ! str_starts_with($mime, 'image/')) {
			$index[$attachment_id] = ['missing' => true];
			continue;
		}

		$uid  = clouansp_get_uid($attachment_id);
		$ext  = strtolower(pathinfo($path, PATHINFO_EXTENSION));
		$file = "media/{$uid}.{$ext}";

		$index[$attachment_id] = [
			'uid'      => $uid,
			'file'     => $file,
			'filename' => wp_basename($path),
			'mime'     => $mime,
			'title'    => get_the_title($attachment_id),
			'alt'      => (string) get_post_meta($attachment_id, '_wp_attachment_image_alt', true),
			'caption'  => (string) wp_get_attachment_caption($attachment_id),
			'url'      => (string) wp_get_attachment_url($attachment_id),
			'is_icon'  => clouansp_transfer_is_icon($attachment_id),
		];
		$files[$file] = $path;
	}
	return [$index, $files];
}

// ── Zip ───────────────────────────────────────────────────────────────────────

/**
 * Writes a package to a temporary zip file and returns its path. The caller
 * deletes the file once it has been sent.
 */
function clouansp_transfer_write_zip(array $package): string|WP_Error {
	$path = wp_tempnam('clouansp-export');
	$zip  = new ZipArchive();
	if ($zip->open($path, ZipArchive::OVERWRITE) !== true) {
		return new WP_Error('zip_open', __('Could not create the export file.', 'clouds-and-spaceships'));
	}

	foreach ($package['files'] as $name => $data) {
		$zip->addFromString($name, (string) wp_json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
	}
	foreach ($package['media'] as $name => $source) {
		$zip->addFile($source, $name);
	}

	if (! $zip->close()) {
		wp_delete_file($path);
		return new WP_Error('zip_write', __('Could not write the export file.', 'clouds-and-spaceships'));
	}

	return $path;
}

/**
 * admin-post handler: builds the export for the submitted selection and sends
 * it as a download.
 */
function clouansp_transfer_handle_export(): void {
	if (! current_user_can('manage_options')) {
		wp_die(esc_html__('You do not have permission to export content.', 'clouds-and-spaceships'), '', ['response' => 403]);
	}
	check_admin_referer('clouansp_transfer_export');

	if (! class_exists('ZipArchive')) {
		wp_die(esc_html__('Exporting needs the PHP zip extension, which this server does not have.', 'clouds-and-spaceships'));
	}

	// JSON rather than form arrays, so large selections are not cut off by
	// max_input_vars. Every ID is absint()-ed and type-checked downstream.
	// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	$selection = json_decode(wp_unslash($_POST['selection'] ?? ''), true);
	if (! is_array($selection)) {
		wp_die(esc_html__('Nothing was selected for export.', 'clouds-and-spaceships'));
	}

	$path = clouansp_transfer_write_zip(clouansp_transfer_build_package($selection));
	if (is_wp_error($path)) {
		wp_die(esc_html($path->get_error_message()));
	}

	$filename = 'clouds-and-spaceships-export-' . gmdate('Y-m-d-His') . '.zip';

	// Anything already buffered (a notice from another plugin, say) would end
	// up in front of the zip data and corrupt the file.
	while (ob_get_level()) {
		ob_end_clean();
	}

	nocache_headers();
	header('Content-Type: application/zip');
	header('Content-Disposition: attachment; filename="' . $filename . '"');
	header('Content-Length: ' . filesize($path));

	// Streams the temporary file the request just wrote; WP_Filesystem has no
	// way to send a file to the client.
	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile
	readfile($path);
	wp_delete_file($path);
	exit;
}
add_action('admin_post_clouansp_transfer_export', 'clouansp_transfer_handle_export');
