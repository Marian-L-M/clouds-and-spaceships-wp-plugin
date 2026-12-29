<?php

defined('ABSPATH') || exit;

/**
 * Stable content identifiers.
 *
 * Every CNS post carries a UUID in _clouansp_uid. Numeric post IDs differ from
 * site to site, so the import/export tool matches content by this UUID instead:
 * an imported item with a known UUID updates that post in place, an unknown one
 * is created. Attachments get a UUID the first time they are exported.
 *
 * The meta is deliberately kept on uninstall for the post types that survive it
 * (see uninstall.php), so reinstalling and re-importing updates those posts
 * rather than duplicating them.
 */

const CLOUANSP_UID_META_KEY = '_clouansp_uid';

/** Post types that receive a UUID when they are saved. */
const CLOUANSP_UID_POST_TYPES = ['clouansp_wiki', 'clouansp_glossary', 'clouansp_map', 'clouansp_story', 'clouansp_substory'];

/** Posts given a UUID per admin request while backfilling an existing site. */
const CLOUANSP_UID_BACKFILL_BATCH = 500;

/**
 * Returns a post's UUID, assigning one first if it has none.
 */
function clouansp_get_uid(int $post_id): string {
	$uid = (string) get_post_meta($post_id, CLOUANSP_UID_META_KEY, true);
	if ($uid !== '') {
		return $uid;
	}

	$uid = wp_generate_uuid4();
	add_post_meta($post_id, CLOUANSP_UID_META_KEY, $uid, true);

	return $uid;
}

/**
 * Finds the post carrying a UUID, or 0 when none does.
 */
function clouansp_find_post_by_uid(string $uid, string $post_type): int {
	$ids = get_posts([
		'post_type'      => $post_type,
		'post_status'    => ['any', 'trash'],
		'posts_per_page' => 1,
		'fields'         => 'ids',
		// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
		'meta_query'     => [['key' => CLOUANSP_UID_META_KEY, 'value' => $uid]],
		'no_found_rows'          => true,
		'update_post_meta_cache' => false,
		'update_post_term_cache' => false,
	]);

	return $ids ? (int) $ids[0] : 0;
}

add_action('wp_insert_post', function (int $post_id, WP_Post $post): void {
	if (in_array($post->post_type, CLOUANSP_UID_POST_TYPES, true) && $post->post_status !== 'auto-draft') {
		clouansp_get_uid($post_id);
	}
}, 10, 2);

/**
 * Gives existing posts a UUID after updating from a version without them.
 *
 * Works through one batch per admin request so a large site never runs into
 * the request time limit, and records completion once a batch comes up short.
 */
function clouansp_uid_backfill(): void {
	if (get_option('clouansp_uid_backfilled')) {
		return;
	}

	// Runs only until every existing post has a UUID. The meta query is the
	// only way to find the posts that still lack one.
	$ids = get_posts([
		'post_type'      => CLOUANSP_UID_POST_TYPES,
		'post_status'    => ['any', 'trash'],
		'posts_per_page' => CLOUANSP_UID_BACKFILL_BATCH,
		'fields'         => 'ids',
		// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
		'meta_query'     => [['key' => CLOUANSP_UID_META_KEY, 'compare' => 'NOT EXISTS']],
		'no_found_rows'          => true,
		'update_post_term_cache' => false,
	]);

	foreach ($ids as $id) {
		clouansp_get_uid((int) $id);
	}

	if (count($ids) < CLOUANSP_UID_BACKFILL_BATCH) {
		update_option('clouansp_uid_backfilled', 1, false);
	}
}
add_action('admin_init', 'clouansp_uid_backfill');
