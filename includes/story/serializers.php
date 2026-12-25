<?php

defined('ABSPATH') || exit;

/**
 * Row serializers shared by the REST API (admin editor) and the frontend
 * story block. One source of truth; `$public` controls what the anonymous
 * frontend may see (no edit URLs, unpublished substories gated by read_post).
 */

function clouansp_story_suite_resolve_icon_url(int $icon_id): string {
	if (! $icon_id) return '';
	// Map icons are regular WP attachments (tagged with _clouansp_map_icon meta),
	// so the attachment URL is the canonical source.
	return (string) (wp_get_attachment_url($icon_id) ?: '');
}

/**
 * The node a story starts with, or null if none is set. Also null for a node
 * that is gone: stories from before deletion reset the setting still name it.
 *
 * @param array[] $rows The story's node rows.
 */
function clouansp_story_suite_start_node_id(int $story_id, array $rows): ?int {
	$node_id = (int) get_post_meta($story_id, '_clouansp_story_start_node_id', true);
	return in_array($node_id, array_map('intval', array_column($rows, 'id')), true) ? $node_id : null;
}

function clouansp_story_suite_serialize_node(array $row, bool $public = false): array {
	$node = ['id' => (int) $row['id']];

	if (! $public) {
		$node['storyId'] = (int) $row['story_id'];
	}

	$node += [
		'pathId'           => !empty($row['path_id']) ? (int) $row['path_id'] : null,
		'substoryId'       => $row['substory_id'] ? (int) $row['substory_id'] : null,
		'titleOverride'    => clouansp_map_suite_editable_text($row['title_override']),
		'excerptOverride'  => clouansp_map_suite_editable_text($row['excerpt_override']),
		'x'                => (float) $row['x'],
		'y'                => (float) $row['y'],
		'iconType'         => $row['icon_type'],
		'iconId'           => $row['icon_id'] ? (int) $row['icon_id'] : null,
		'iconUrl'          => $row['icon_id'] ? clouansp_story_suite_resolve_icon_url((int) $row['icon_id']) : null,
		'iconColor'        => $row['icon_color'],
		'iconSize'         => (float) $row['icon_size'],
		'iconBorderColor'  => $row['icon_border_color'] ?? '#000000',
		'iconBorderWidth'  => (float) ($row['icon_border_width'] ?? 2.0),
		'iconBgColor'      => $row['icon_bg_color'] ?? '#ffffff',
		'iconBgShape'      => $row['icon_bg_shape'] ?? 'none',
		'markerType'       => $row['marker_type'] ?? 'inherit',
		'markerIconId'     => !empty($row['marker_icon_id']) ? (int) $row['marker_icon_id'] : null,
		'markerIconUrl'    => !empty($row['marker_icon_id']) ? clouansp_story_suite_resolve_icon_url((int) $row['marker_icon_id']) : null,
		'markerColor'      => isset($row['marker_color'])        ? ($row['marker_color'] ?: null) : null,
		'markerSize'       => isset($row['marker_size'])         ? ($row['marker_size'] !== null ? (float) $row['marker_size'] : null) : null,
		'markerIconOffsetX' => isset($row['marker_icon_offset_x']) ? ($row['marker_icon_offset_x'] !== null ? (float) $row['marker_icon_offset_x'] : null) : null,
		'markerIconOffsetY' => isset($row['marker_icon_offset_y']) ? ($row['marker_icon_offset_y'] !== null ? (float) $row['marker_icon_offset_y'] : null) : null,
	];

	if (! $public) {
		$node['createdAt'] = $row['created_at'];
	}

	$node += [
		'substoryTitle'        => null,
		'substoryExcerpt'      => null,
		'substoryThumbnailUrl' => null,
		'substoryUrl'          => null,
	];
	if (! $public) {
		$node['substoryEditUrl'] = null;
	}

	if ($row['substory_id']) {
		$sub = get_post((int) $row['substory_id']);
		// Unpublished substories are only surfaced to users allowed to read
		// them; the admin editor ($public = false) always sees them.
		$sub_visible = $sub
			&& $sub->post_type === 'clouansp_substory'
			&& (! $public || $sub->post_status === 'publish' || current_user_can('read_post', $sub->ID));
		if ($sub_visible) {
			$node['substoryTitle'] = clouansp_map_suite_plain_text($sub->post_title);
			// Behind a password only the title and the link are public.
			if (! $public || ! post_password_required($sub)) {
				$node['substoryExcerpt'] = clouansp_map_suite_plain_text($sub->post_excerpt ?: wp_trim_excerpt('', $sub));
				$thumb_id = (int) get_post_thumbnail_id($sub->ID);
				$node['substoryThumbnailUrl'] = $thumb_id
					? (wp_get_attachment_image_url($thumb_id, 'medium') ?: null)
					: null;
			}
			// Permalinks only for statuses that resolve to a viewable page.
			$node['substoryUrl'] = in_array($sub->post_status, ['publish', 'private'], true)
				? (get_permalink($sub->ID) ?: null)
				: null;
			if (! $public) {
				$node['substoryEditUrl'] = get_edit_post_link($sub->ID, 'raw');
			}
		}
	}

	return $node;
}

function clouansp_story_suite_serialize_path(array $row, bool $public = false): array {
	$icon_url = !empty($row['marker_icon_id'])
		? (wp_get_attachment_url((int) $row['marker_icon_id']) ?: '')
		: '';

	$path = [
		'id'    => (int) $row['id'],
		// The label is shown in the frontend story window, so both shapes carry it.
		'label' => clouansp_map_suite_editable_text($row['label']),
	];
	if (! $public) {
		$path += [
			'storyId'   => (int) $row['story_id'],
			'sortOrder' => (int) $row['sort_order'],
		];
	}
	$path += [
		'markerColor' => $row['marker_color'],
		'markerSize'  => (float) $row['marker_size'],
		'markerType'  => $row['marker_type'],
	];
	if (! $public) {
		$path['markerIconId'] = !empty($row['marker_icon_id']) ? (int) $row['marker_icon_id'] : null;
	}
	$path += [
		'markerIconUrl'     => $icon_url,
		'markerIconOffsetX' => (float) ($row['marker_icon_offset_x'] ?? 0.0),
		'markerIconOffsetY' => (float) ($row['marker_icon_offset_y'] ?? -30.0),
	];

	return $path;
}

/**
 * Warms the post caches for every post a set of node rows references
 * (substories, icons, marker icons) so serialization doesn't query per row.
 */
function clouansp_story_suite_prime_node_caches(array $rows): void {
	$ids = [];
	foreach ($rows as $row) {
		foreach (['substory_id', 'icon_id', 'marker_icon_id'] as $key) {
			if (! empty($row[$key])) {
				$ids[] = (int) $row[$key];
			}
		}
	}
	if ($ids) {
		_prime_post_caches(array_unique($ids), false, true);
	}
}
