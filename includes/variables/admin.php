<?php

defined('ABSPATH') || exit;

/**
 * The CNS → Variables tab: a list whose values can be edited in place, a form
 * for a single variable, and a page that asks before one is deleted.
 *
 * All of it works without JavaScript. The forms post back to the address they
 * are shown at, so the handler below knows the current list, and a rejected
 * form is shown again with what was entered.
 */

add_filter('clouansp_admin_tabs', function (array $tabs): array {
	$tabs['variables'] = [
		'menu_title' => __('Data variables', 'clouds-and-spaceships'),
		'title'      => __('Variables', 'clouds-and-spaceships'),
		'capability' => 'clouansp_manage_variables',
		'callback'   => 'clouansp_variables_render_tab',
		'priority'   => 22,
		'icon'       => 'dashicons-database',
	];
	return $tabs;
});

function clouansp_variables_render_tab(): void {
	$views = ['edit' => 'edit.php', 'delete' => 'delete.php'];
	$view  = clouansp_admin_current_view(array_keys($views));
	include CLOUANSP_DIR . 'includes/variables/views/' . ($views[$view] ?? 'list.php');
}

// ── List ──────────────────────────────────────────────────────────────────────

/**
 * Filter value of a category. Names can hold anything, filter values cannot, so
 * the address has a short hash in place of the name.
 */
function clouansp_variables_category_token(string $category): string {
	return $category === '' ? 'none' : 'c' . substr(md5($category), 0, 12);
}

/** The filter menus of the list, see clouansp_admin_list_render_filter_header(). */
function clouansp_variables_list_columns(): array {
	$types   = clouansp_variables_count_by('type');
	$total   = array_sum($types);
	$columns = [
		'type'     => [
			'label'   => __('Type', 'clouds-and-spaceships'),
			'options' => ['' => ['label' => __('All types', 'clouds-and-spaceships'), 'count' => $total]],
		],
		'category' => [
			'label'   => __('Category', 'clouds-and-spaceships'),
			'options' => ['' => ['label' => __('All categories', 'clouds-and-spaceships'), 'count' => $total]],
		],
	];

	foreach (clouansp_variables_type_labels() as $type => $label) {
		$columns['type']['options'][$type] = ['label' => $label, 'count' => $types[$type] ?? 0];
	}
	foreach (clouansp_variables_count_by('category') as $category => $count) {
		$category = (string) $category;
		$columns['category']['options'][clouansp_variables_category_token($category)] = [
			'label' => $category !== '' ? $category : __('No category', 'clouds-and-spaceships'),
			'count' => $count,
			'name'  => $category,
		];
	}

	return $columns;
}

/** Search, sorting, filters and page of the list, from the request. */
function clouansp_variables_read_list(array $columns): array {
	return clouansp_admin_list_read_request(CLOUANSP_VARIABLES_PAGE, array_map(
		static fn(array $column): array => array_map('strval', array_keys(array_diff_key($column['options'], ['' => true]))),
		$columns
	));
}

/** The filters of a list as column values. */
function clouansp_variables_list_filters(array $list, array $columns): array {
	$filters = $list['filters'];
	if (isset($filters['category'])) {
		$filters['category'] = $columns['category']['options'][$filters['category']]['name'];
	}
	return $filters;
}

/** Address of the edit or delete page of a variable, which leads back to this list. */
function clouansp_variables_view_url(array $list, string $view, int $id = 0): string {
	return clouansp_admin_list_url($list, [
		'paged'    => $list['paged'] > 1 ? $list['paged'] : null,
		'view'     => $view,
		'variable' => $id ?: null,
	]);
}

/** The variable the edit or delete page is about, or null. */
function clouansp_variables_requested(): ?array {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only: selects what to display.
	$id = absint(wp_unslash($_GET['variable'] ?? 0));
	return $id ? clouansp_variables_get($id) : null;
}

// ── Actions ───────────────────────────────────────────────────────────────────

/**
 * What a rejected form reported and contained, for the page that shows it again.
 *
 * @param array|null $rejected errors (messages) and input. Null only reads.
 */
function clouansp_variables_rejected(?array $rejected = null): array {
	static $current = ['errors' => [], 'input' => []];
	return $current = $rejected ?? $current;
}

function clouansp_variables_render_errors(): void {
	foreach (clouansp_variables_rejected()['errors'] as $message) {
		?>
		<div class="notice notice-error"><p><?php echo esc_html($message); ?></p></div>
		<?php
	}
}

/** Runs before anything is printed, so that it can redirect. */
function clouansp_variables_handle_post(): void {
	$action = sanitize_key(wp_unslash($_POST['clouansp_variables_action'] ?? ''));
	if (! in_array($action, ['save', 'save_values', 'delete'], true)) {
		return;
	}

	check_admin_referer('clouansp_variables_' . $action);
	if (! current_user_can('clouansp_manage_variables')) {
		wp_die(esc_html__('You do not have permission to change data variables.', 'clouds-and-spaceships'), '', ['response' => 403]);
	}

	$input = [];
	$flag  = 'settings-saved';
	if ($action === 'save_values') {
		// Both are cleaned or only compared in clouansp_variables_save_values().
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$input  = (array) wp_unslash($_POST['values'] ?? []);
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$errors = clouansp_variables_save_values($input, (array) wp_unslash($_POST['loaded'] ?? []));
	} elseif ($action === 'save') {
		// Every field is cleaned in clouansp_variables_write().
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$input  = (array) wp_unslash($_POST['variable'] ?? []);
		$saved  = clouansp_variables_save($input, absint(wp_unslash($_POST['id'] ?? 0)));
		$errors = is_wp_error($saved) ? [$saved->get_error_message()] : [];
	} else {
		$flag    = 'deleted';
		$deleted = clouansp_variables_delete(absint(wp_unslash($_POST['id'] ?? 0)));
		$errors  = is_wp_error($deleted) ? [$deleted->get_error_message()] : [];
	}

	if ($errors) {
		clouansp_variables_rejected(['errors' => $errors, 'input' => $input]);
		return;
	}

	wp_safe_redirect(clouansp_admin_list_return_url(clouansp_variables_read_list(clouansp_variables_list_columns()), $flag));
	exit;
}
add_action('admin_init', 'clouansp_variables_handle_post');

/**
 * Saves the values edited in the list. Values that were not touched are left
 * alone, so nobody undoes what someone else changed in the meantime.
 *
 * @param array $values Entered values by row ID.
 * @param array $loaded The values the form was opened with, by row ID.
 * @return string[] Messages about values that were not accepted.
 */
function clouansp_variables_save_values(array $values, array $loaded): array {
	$errors = [];
	foreach ($values as $id => $value) {
		$variable = $value !== ($loaded[$id] ?? null) ? clouansp_variables_get((int) $id) : null;
		if (! $variable || $variable['type'] === 'calculated') {
			continue;
		}
		$saved = clouansp_variables_write(['value' => $value, 'key' => $variable['var_key']] + $variable, (int) $id);
		if (is_wp_error($saved)) {
			$errors[] = $saved->get_error_message();
		}
	}
	clouansp_variables_recalculate();
	return $errors;
}
