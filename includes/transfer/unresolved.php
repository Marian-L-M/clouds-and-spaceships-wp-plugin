<?php

defined('ABSPATH') || exit;

/**
 * Unresolved references — links an import left disconnected, kept so they can
 * be reconnected from the Import / Export tab after the import.
 *
 * Entries live in the clouansp_transfer_unresolved option. Each names the post
 * the reference belongs to and where in it the reference sits:
 *
 *   story_map  a story's map
 *   parent     a post's parent
 *   row        a column of a map or story table row
 *   hierarchy  a map region whose child map is missing; the region itself is
 *              only created on reconnect, as the endpoint needs a child map
 *   content    a block or glossary link in post content. The import removes
 *              these, so they are listed with an edit link but cannot be
 *              reconnected from here.
 */

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

const CLOUANSP_TRANSFER_UNRESOLVED_OPTION = 'clouansp_transfer_unresolved';

/**
 * Table columns a row entry may update, with the cache group to flush. Entries
 * come from this plugin's own option, but are checked against this list
 * before any write all the same.
 */
const CLOUANSP_TRANSFER_RECONNECT_COLUMNS = [
	'map_objects' => ['column' => 'linked_post_id', 'group' => 'map'],
	'map_areas'   => ['column' => 'linked_post_id', 'group' => 'map'],
	'map_labels'  => ['column' => 'linked_post_id', 'group' => 'map'],
	'story_nodes' => ['column' => 'substory_id', 'group' => 'story'],
];

function clouansp_transfer_get_unresolved(): array {
	return array_filter((array) get_option(CLOUANSP_TRANSFER_UNRESOLVED_OPTION, []), 'is_array');
}

function clouansp_transfer_save_unresolved(array $entries): void {
	update_option(CLOUANSP_TRANSFER_UNRESOLVED_OPTION, $entries, false);
}

/** Stores new entries, each under a fresh ID. */
function clouansp_transfer_add_unresolved(array $entries): void {
	if (! $entries) {
		return;
	}
	$stored = clouansp_transfer_get_unresolved();
	foreach ($entries as $entry) {
		$stored[wp_generate_uuid4()] = $entry + ['created' => time()];
	}
	clouansp_transfer_save_unresolved($stored);
}

/** Drops the entries of posts an import is about to rewrite. */
function clouansp_transfer_forget_unresolved(array $post_ids): void {
	$post_ids = array_flip(array_map('intval', $post_ids));
	$stored   = clouansp_transfer_get_unresolved();
	$kept     = array_filter($stored, static fn(array $entry): bool => ! isset($post_ids[(int) ($entry['post_id'] ?? 0)]));
	if (count($kept) !== count($stored)) {
		clouansp_transfer_save_unresolved($kept);
	}
}

/**
 * Connects an entry's reference to a post on this site.
 */
function clouansp_transfer_reconnect(array $entry, int $target): true|WP_Error {
	global $wpdb;

	$expects = isset($entry['expects']) && is_string($entry['expects']) ? $entry['expects'] : null;
	if (! clouansp_transfer_valid_target($target, $expects)) {
		return new WP_Error('invalid_target', __('That post cannot be used here.', 'clouds-and-spaceships'), ['status' => 400]);
	}

	$post_id = (int) ($entry['post_id'] ?? 0);

	switch ($entry['location'] ?? '') {
		case 'story_map':
			if (get_post_type($post_id) !== 'clouansp_story') {
				break;
			}
			update_post_meta($post_id, '_clouansp_story_map_id', $target);
			return true;

		case 'parent':
			if ($target === $post_id) {
				break;
			}
			$result = wp_update_post(['ID' => $post_id, 'post_parent' => $target], true);
			return is_wp_error($result) ? $result : true;

		case 'row':
			$table   = (string) ($entry['row']['table'] ?? '');
			$allowed = CLOUANSP_TRANSFER_RECONNECT_COLUMNS[$table] ?? null;
			if (! $allowed || ($entry['row']['column'] ?? '') !== $allowed['column']) {
				break;
			}
			$updated = $wpdb->update(
				"{$wpdb->prefix}clouansp_{$table}",
				[$allowed['column'] => $target],
				['id' => (int) ($entry['row']['id'] ?? 0)],
				['%d'],
				['%d']
			);
			if (! $updated) {
				return new WP_Error('row_missing', __('The item this link belonged to no longer exists.', 'clouds-and-spaceships'), ['status' => 410]);
			}
			clouansp_cache_flush($allowed['group']);
			return true;

		case 'hierarchy':
			if (get_post_type($post_id) !== 'clouansp_map') {
				break;
			}
			$created = clouansp_transfer_rest(
				'POST',
				"/clouansp-map-suite/v1/maps/{$post_id}/hierarchy",
				['child_map_id' => $target] + clouansp_transfer_scalars($entry['params'] ?? [])
			);
			return is_wp_error($created) ? $created : true;
	}

	return new WP_Error('not_reconnectable', __('This link cannot be reconnected here. Edit the item instead.', 'clouds-and-spaceships'), ['status' => 400]);
}

/** Where to edit the post an entry belongs to. */
function clouansp_transfer_edit_url(int $post_id): string {
	$post_type = get_post_type($post_id);
	if ($post_type === 'clouansp_map') {
		return add_query_arg(['page' => CLOUANSP_MAP_PAGE_EDITOR, 'map_id' => $post_id], admin_url('admin.php'));
	}
	if ($post_type === 'clouansp_story') {
		return add_query_arg(['page' => CLOUANSP_STORY_PAGE_EDITOR, 'story_id' => $post_id], admin_url('admin.php'));
	}
	return (string) get_edit_post_link($post_id, 'raw');
}

// ── REST ──────────────────────────────────────────────────────────────────────

function clouansp_transfer_register_unresolved_routes(): void {
	$can = static fn(): bool => current_user_can('manage_options');

	register_rest_route('clouansp-transfer/v1', '/unresolved', [
		'methods'             => 'GET',
		'callback'            => 'clouansp_transfer_rest_list_unresolved',
		'permission_callback' => $can,
	]);
	register_rest_route('clouansp-transfer/v1', '/unresolved/(?P<id>[0-9a-f-]{36})', [
		[
			'methods'             => 'POST',
			'callback'            => 'clouansp_transfer_rest_reconnect',
			'permission_callback' => $can,
			'args'                => [
				'target' => ['type' => 'integer', 'required' => true, 'sanitize_callback' => 'absint'],
			],
		],
		[
			'methods'             => 'DELETE',
			'callback'            => 'clouansp_transfer_rest_dismiss',
			'permission_callback' => $can,
		],
	]);
}
add_action('rest_api_init', 'clouansp_transfer_register_unresolved_routes');

/**
 * Lists the stored entries, dropping any whose post has since been deleted.
 */
function clouansp_transfer_rest_list_unresolved(): WP_REST_Response {
	$stored = clouansp_transfer_get_unresolved();
	$kept   = array_filter($stored, static fn(array $entry): bool => (bool) get_post((int) ($entry['post_id'] ?? 0)));
	if (count($kept) !== count($stored)) {
		clouansp_transfer_save_unresolved($kept);
	}

	$list = [];
	foreach ($kept as $id => $entry) {
		$post_id = (int) $entry['post_id'];
		$list[]  = [
			'id'            => (string) $id,
			'postTitle'     => get_the_title($post_id) ?: __('(no title)', 'clouds-and-spaceships'),
			'postTypeLabel' => clouansp_transfer_type_label((string) get_post_type($post_id)),
			'editUrl'       => clouansp_transfer_edit_url($post_id),
			'field'         => (string) ($entry['field'] ?? ''),
			'expects'       => $entry['expects'] ?? null,
			'source'        => [
				'title'     => (string) ($entry['source']['title'] ?? ''),
				'typeLabel' => clouansp_transfer_type_label((string) ($entry['source']['post_type'] ?? '')),
				'missing'   => ! empty($entry['source']['missing']),
			],
			'reconnectable' => ($entry['location'] ?? '') !== 'content',
		];
	}

	return new WP_REST_Response($list, 200);
}

function clouansp_transfer_rest_reconnect(WP_REST_Request $request): WP_REST_Response|WP_Error {
	$stored = clouansp_transfer_get_unresolved();
	$id     = (string) $request->get_param('id');
	if (! isset($stored[$id])) {
		return new WP_Error('not_found', __('This link is no longer listed.', 'clouds-and-spaceships'), ['status' => 404]);
	}

	$result = clouansp_transfer_reconnect($stored[$id], (int) $request->get_param('target'));
	if (is_wp_error($result)) {
		return $result;
	}

	unset($stored[$id]);
	clouansp_transfer_save_unresolved($stored);
	return new WP_REST_Response(['reconnected' => true], 200);
}

function clouansp_transfer_rest_dismiss(WP_REST_Request $request): WP_REST_Response {
	$stored = clouansp_transfer_get_unresolved();
	unset($stored[(string) $request->get_param('id')]);
	clouansp_transfer_save_unresolved($stored);
	return new WP_REST_Response(['dismissed' => true], 200);
}
