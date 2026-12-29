<?php

defined('ABSPATH') || exit;

/**
 * Data variables in post content.
 *
 * The editor format saves
 *
 *   <span class="clouansp-variable" data-clouansp-variable="UUID">1342</span>
 *
 * Only the UUID counts. The text is the value from when the variable was
 * inserted. It is replaced on every page view, and it is what readers see if
 * the variable or the plugin is gone.
 */

/** Puts the current values into HTML that is about to be shown. */
function clouansp_variables_render(string $html): string {
	if (! preg_match_all('/data-clouansp-variable="([0-9a-f-]{36})"/', $html, $matches)) {
		return $html;
	}

	$texts     = clouansp_variables_get_texts($matches[1]);
	$processor = new WP_HTML_Tag_Processor($html);

	while ($processor->next_tag(['tag_name' => 'span', 'class_name' => 'clouansp-variable'])) {
		$text = $texts[(string) $processor->get_attribute('data-clouansp-variable')] ?? null;
		if ($text !== null && $processor->next_token() && $processor->get_token_type() === '#text') {
			// Escapes the text.
			$processor->set_modifiable_text($text);
		}
	}

	return $processor->get_updated_html();
}
// Infoboxes on maps and stories do not pass this filter, see
// clouansp_map_suite_extract_infoboxes().
add_filter('the_content', 'clouansp_variables_render', 20);

// ── Editor ────────────────────────────────────────────────────────────────────

/** The toolbar button that inserts a variable. */
function clouansp_variables_enqueue_format(): void {
	$asset = clouansp_asset('formats/variable');

	wp_enqueue_script('clouansp-variable-format', CLOUANSP_URL . 'build/formats/variable.js', $asset['dependencies'], $asset['version'], true);
	wp_set_script_translations('clouansp-variable-format', 'clouds-and-spaceships');
}
add_action('enqueue_block_editor_assets', 'clouansp_variables_enqueue_format');

/** Marks variables in the editor canvas. Readers see plain text. */
function clouansp_variables_enqueue_editor_style(): void {
	if (is_admin()) {
		wp_enqueue_style('clouansp-variable-editor', CLOUANSP_URL . 'assets/css/variable-editor.css', [], CLOUANSP_VERSION);
	}
}
add_action('enqueue_block_assets', 'clouansp_variables_enqueue_editor_style');

/**
 * What the toolbar button searches. Everyone who writes posts may read and
 * insert variables. Changing them is only possible on the CNS → Variables tab.
 */
function clouansp_variables_register_routes(): void {
	register_rest_route('clouansp-variables/v1', '/variables', [
		'methods'             => 'GET',
		'callback'            => 'clouansp_variables_rest_search',
		'permission_callback' => static fn(): bool => current_user_can('edit_posts'),
		'args'                => [
			'search' => ['type' => 'string', 'default' => '', 'sanitize_callback' => 'sanitize_text_field'],
			'uid'    => ['type' => 'string', 'default' => '', 'sanitize_callback' => 'sanitize_text_field'],
		],
	]);
}
add_action('rest_api_init', 'clouansp_variables_register_routes');

/** Up to 20 variables that fit the search, or the one with the UUID. */
function clouansp_variables_rest_search(WP_REST_Request $request): WP_REST_Response {
	$uid = (string) $request->get_param('uid');
	if ($uid !== '') {
		$rows = array_filter([clouansp_variables_get($uid)]);
	} else {
		$rows = clouansp_variables_find(clouansp_map_suite_plain_text((string) $request->get_param('search')), [], 'label', 'ASC', 20, 0);
	}

	return new WP_REST_Response(array_map(static fn(array $row): array => [
		'uid'         => $row['uid'],
		'key'         => $row['var_key'],
		'label'       => $row['label'],
		'text'        => clouansp_variables_text($row),
		'category'    => $row['category'],
		'description' => $row['description'],
	], $rows), 200);
}
