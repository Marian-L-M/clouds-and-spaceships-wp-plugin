<?php

defined('ABSPATH') || exit;

function clouansp_story_suite_register_post_types(): void {
	// Optional native admin-menu entries (toggled in the plugin settings).
	// The custom CNS editor pages remain the primary management UI; these
	// expose the standard WP list tables in the sidebar for quick access.
	$show_stories_menu    = (bool) get_option('clouansp_story_suite_show_stories_menu', false);
	$show_substories_menu = (bool) get_option('clouansp_story_suite_show_substories_menu', false);

	// ── Story CPT ─────────────────────────────────────────────────────────────
	register_post_type('clouansp_story', [
		'labels' => [
			'name'               => __('Stories', 'clouds-and-spaceships'),
			'singular_name'      => __('Story', 'clouds-and-spaceships'),
			'add_new'            => __('Add New Story', 'clouds-and-spaceships'),
			'add_new_item'       => __('Add New Story', 'clouds-and-spaceships'),
			'edit_item'          => __('Edit Story', 'clouds-and-spaceships'),
			'new_item'           => __('New Story', 'clouds-and-spaceships'),
			'view_item'          => __('View Story', 'clouds-and-spaceships'),
			'search_items'       => __('Search Stories', 'clouds-and-spaceships'),
			'not_found'          => __('No stories found', 'clouds-and-spaceships'),
			'not_found_in_trash' => __('No stories found in trash', 'clouds-and-spaceships'),
		],
		'public'              => true,
		'publicly_queryable'  => true,
		'show_in_rest'        => true,
		'show_ui'             => true,
		'show_in_menu'        => $show_stories_menu,
		'menu_icon'           => 'dashicons-book',
		'menu_position'       => 58,
		'show_in_nav_menus'   => true,
		'exclude_from_search' => false,
		'has_archive'         => clouansp_archive_enabled('clouansp_story'),
		'rewrite'             => ['slug' => clouansp_archive_slug('clouansp_story')],
		// 'author' lets core/post-author render the byline on the single-story
		// template; without it the block deliberately outputs nothing.
		'supports'            => ['title', 'editor', 'author', 'excerpt', 'thumbnail', 'custom-fields'],
		'taxonomies'          => ['post_tag', 'category'],
		'capability_type'     => 'post',
	]);

	// ── Substory CPT ─────────────────────────────────────────────────────────
	register_post_type('clouansp_substory', [
		'labels' => [
			'name'               => __('Substories', 'clouds-and-spaceships'),
			'singular_name'      => __('Substory', 'clouds-and-spaceships'),
			'add_new'            => __('Add New Substory', 'clouds-and-spaceships'),
			'add_new_item'       => __('Add New Substory', 'clouds-and-spaceships'),
			'edit_item'          => __('Edit Substory', 'clouds-and-spaceships'),
			'new_item'           => __('New Substory', 'clouds-and-spaceships'),
			'view_item'          => __('View Substory', 'clouds-and-spaceships'),
			'search_items'       => __('Search Substories', 'clouds-and-spaceships'),
			'not_found'          => __('No substories found', 'clouds-and-spaceships'),
			'not_found_in_trash' => __('No substories found in trash', 'clouds-and-spaceships'),
		],
		'public'              => true,
		'publicly_queryable'  => true,
		'show_in_rest'        => true,
		'show_ui'             => true,
		'show_in_menu'        => $show_substories_menu,
		'menu_icon'           => 'dashicons-media-document',
		'menu_position'       => 58,
		'show_in_nav_menus'   => true,
		'exclude_from_search' => false,
		'has_archive'         => false,
		'rewrite'             => ['slug' => 'substories'],
		'supports'            => ['title', 'editor', 'excerpt', 'thumbnail', 'custom-fields'],
		'capability_type'     => 'post',
	]);
}
add_action('init', 'clouansp_story_suite_register_post_types');

/**
 * Falls back to the configured placeholder image when a story has no featured
 * image of its own, so an archive listing stays visually even.
 *
 * Front end only: the admin list screens render their own empty-thumbnail cell,
 * and showing the placeholder there would hide which stories still need an
 * image. Mirrors clouansp_wiki_placeholder_thumbnail_id().
 */
function clouansp_story_suite_placeholder_thumbnail_id($thumbnail_id, $post)
{
	if ($thumbnail_id || is_admin()) {
		return $thumbnail_id;
	}

	$post = get_post($post);
	if (! $post || 'clouansp_story' !== $post->post_type) {
		return $thumbnail_id;
	}

	$placeholder = absint(get_option('clouansp_story_suite_placeholder_thumb_id', 0));

	return $placeholder && wp_attachment_is_image($placeholder) ? $placeholder : $thumbnail_id;
}
add_filter('post_thumbnail_id', 'clouansp_story_suite_placeholder_thumbnail_id', 10, 2);

// ── Story meta fields ─────────────────────────────────────────────────────────

function clouansp_story_suite_register_post_meta(): void {
	$story_fields = [
		'_clouansp_story_map_id'        => 'integer',
		'_clouansp_story_line_color'    => 'string',
		'_clouansp_story_line_width'    => 'number',
		'_clouansp_story_line_style'    => 'string',
		'_clouansp_story_start_node_id' => 'integer',
		'_clouansp_story_marker_color'          => 'string',
		'_clouansp_story_marker_size'           => 'number',
		'_clouansp_story_marker_type'           => 'string',
		'_clouansp_story_marker_icon_id'        => 'integer',
		'_clouansp_story_marker_icon_offset_x'  => 'number',
		'_clouansp_story_marker_icon_offset_y'  => 'number',
		// Which layers of the linked map the story shows. Absent means "on".
		'_clouansp_story_show_areas'    => 'boolean',
		'_clouansp_story_show_objects'  => 'boolean',
		'_clouansp_story_show_labels'   => 'boolean',
		// Front-end behaviour. Both default off (absent means "no"), so
		// existing stories keep the clickable map and the story window.
		'_clouansp_story_disable_map_click' => 'boolean',
		'_clouansp_story_hide_window'       => 'boolean',
	];

	foreach ($story_fields as $key => $type) {
		register_post_meta('clouansp_story', $key, [
			'type'          => $type,
			'single'        => true,
			'show_in_rest'  => false,
			'auth_callback' => fn() => current_user_can('edit_posts'),
		]);
	}
}
add_action('init', 'clouansp_story_suite_register_post_meta');

// ── Disable block editor for story CPT (uses custom canvas editor) ────────────

function clouansp_story_suite_disable_gutenberg(bool $use_editor, string $post_type): bool {
	if ($post_type === 'clouansp_story') {
		return false;
	}
	return $use_editor;
}
add_filter('use_block_editor_for_post_type', 'clouansp_story_suite_disable_gutenberg', 10, 2);

// ── Standalone story page ─────────────────────────────────────────────────────
// Single stories render through the single-clouansp_story block template, which
// shares one layout file with maps — see includes/map-template.php.

// ── Helpers ───────────────────────────────────────────────────────────────────

/**
 * Shared query args for the admin story list.
 *
 * $search matches the title only. The overview lists stories by name, so a
 * full-text match would surface stories whose body happens to mention the term
 * while their title does not — confusing in a list that shows no body text.
 *
 * $list carries sorting and filters, see clouansp_admin_list_read_request().
 */
function clouansp_story_suite_story_query_args(bool $trash = false, string $search = '', array $list = []): array {
	$args = array_merge([
		'post_type'   => 'clouansp_story',
		'post_status' => $trash ? ['trash'] : ['publish', 'draft', 'private'],
	], clouansp_admin_list_query_args($list));

	$map = $list['filters']['story_map'] ?? '';
	if ($map !== '') {
		// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
		$args['meta_query'] = $map !== 'none'
			? [['key' => '_clouansp_story_map_id', 'value' => (int) $map]]
			: [
				'relation' => 'OR',
				['key' => '_clouansp_story_map_id', 'compare' => 'NOT EXISTS'],
				['key' => '_clouansp_story_map_id', 'value' => ['', '0'], 'compare' => 'IN'],
			];
	}

	if ($search !== '') {
		$args['s']              = $search;
		$args['search_columns'] = ['post_title'];
	}

	return $args;
}

function clouansp_story_suite_get_all_stories(int $take = -1, int $skip = 0, bool $trash = false, string $search = '', array $list = []): array {
	return get_posts(array_merge(clouansp_story_suite_story_query_args($trash, $search, $list), [
		'posts_per_page' => $take,
		'offset'         => $skip,
	]));
}

function clouansp_story_suite_count_stories(bool $trash = false, string $search = '', array $list = []): int {
	// The totals come from the cached per-status counts; only a search or a
	// filter needs a real query, and then found_posts is the cheapest answer.
	if ($search === '' && empty($list['filters'])) {
		$counts = wp_count_posts('clouansp_story');
		return $trash
			? (int) $counts->trash
			: (int) $counts->publish + (int) $counts->draft + (int) $counts->private;
	}

	$query = new WP_Query(array_merge(clouansp_story_suite_story_query_args($trash, $search, $list), [
		'posts_per_page'         => 1,
		'fields'                 => 'ids',
		'update_post_meta_cache' => false,
		'update_post_term_cache' => false,
	]));

	return (int) $query->found_posts;
}

/**
 * How many stories outside the trash use each map: map ID => stories. The key 0
 * stands for stories without a map.
 */
function clouansp_story_suite_count_stories_by_map(): array {
	global $wpdb;
	// One grouped query for the whole filter menu. The admin list has to show
	// current numbers, so the result is not cached.
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$rows = $wpdb->get_results(
		"SELECT CAST(COALESCE(m.meta_value, '0') AS UNSIGNED) AS map_id, COUNT(DISTINCT p.ID) AS stories
		FROM {$wpdb->posts} p
		LEFT JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = '_clouansp_story_map_id'
		WHERE p.post_type = 'clouansp_story' AND p.post_status IN ('publish', 'draft', 'private')
		GROUP BY map_id"
	);

	return array_map('intval', array_column($rows, 'stories', 'map_id'));
}

/**
 * The map of a story, or null when it was deleted or sits in the trash.
 */
function clouansp_story_suite_get_story_map(int $map_id): ?WP_Post {
	$map = $map_id ? get_post($map_id) : null;
	return $map && $map->post_type === 'clouansp_map' && $map->post_status !== 'trash' ? $map : null;
}

/** The Map filter of the story list: every map a story uses, by title. */
function clouansp_story_suite_map_column(): array {
	$counts = clouansp_story_suite_count_stories_by_map();
	$none   = $counts[0] ?? 0;
	unset($counts[0]);
	_prime_post_caches(array_keys($counts), false, false);

	$maps    = [];
	$missing = [];
	foreach ($counts as $map_id => $stories) {
		$map = clouansp_story_suite_get_story_map($map_id);
		if ($map) {
			$maps[$map_id] = ['label' => clouansp_admin_list_title($map), 'count' => $stories];
		} else {
			$missing[$map_id] = [
				/* translators: %d: ID of a map that was deleted. */
				'label' => sprintf(__('Missing map (ID %d)', 'clouds-and-spaceships'), $map_id),
				'count' => $stories,
			];
		}
	}
	uasort($maps, static fn(array $a, array $b): int => strnatcasecmp($a['label'], $b['label']));

	return [
		'label'   => __('Map', 'clouds-and-spaceships'),
		'options' => ['' => ['label' => __('All maps', 'clouds-and-spaceships'), 'count' => array_sum($counts) + $none]]
			+ $maps
			+ $missing
			+ ['none' => ['label' => __('No map', 'clouds-and-spaceships'), 'count' => $none]],
	];
}
