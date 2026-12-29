<?php

defined('ABSPATH') || exit;

/**
 * Data variables in a transfer package.
 *
 *   variable.json          the exported variables
 *   index.json, variables  names of the ones that content or formulas in the
 *                          package use, but that are not in it
 *
 * Content and formulas point at variables by UUID, which stays the same on
 * every site. So an import has nothing to map or to reconnect: as soon as the
 * variable exists, everything that uses it shows its value. Until then, content
 * shows the value it was last saved with.
 */

/** Records the variables in post content, block attributes included. */
function clouansp_transfer_ref_variables(string $content, array &$refs): void {
	// Attributes are JSON inside a comment, where quotes are written as \u0022.
	if (preg_match_all('/data-clouansp-variable=(?:"|\\\\u0022)([0-9a-f-]{36})/', $content, $matches)) {
		foreach ($matches[1] as $uid) {
			$refs['variables'][$uid] = true;
		}
	}
}

/** The UUIDs in a stored formula. */
function clouansp_transfer_formula_uids(string $formula): array {
	preg_match_all('/\{([0-9a-f-]{36})\}/', $formula, $matches);
	return array_values(array_unique($matches[1]));
}

// ── Export ────────────────────────────────────────────────────────────────────

/**
 * The selected variables as the package holds them.
 *
 * @param array $uids UUIDs from the request.
 */
function clouansp_transfer_export_variables(array $uids): array {
	$items = [];
	foreach (array_unique(array_filter($uids, 'is_string')) as $uid) {
		$variable = clouansp_variables_get($uid);
		if ($variable) {
			$items[] = [
				'uid'         => $variable['uid'],
				'key'         => $variable['var_key'],
				'label'       => $variable['label'],
				'type'        => $variable['type'],
				'value'       => $variable['value'],
				'formula'     => $variable['formula'],
				'decimals'    => $variable['decimals'],
				'thousands'   => $variable['thousands'],
				'category'    => $variable['category'],
				'description' => $variable['description'],
			];
		}
	}
	return $items;
}

/**
 * Names of the variables the package needs but does not have.
 *
 * @param array $uids  UUIDs that post content uses.
 * @param array $items From clouansp_transfer_export_variables().
 * @return array<string, string> By UUID. '' if the variable was deleted.
 */
function clouansp_transfer_variable_index(array $uids, array $items): array {
	foreach ($items as $item) {
		$uids = array_merge($uids, clouansp_transfer_formula_uids($item['formula']));
	}

	$index = [];
	foreach (array_diff(array_unique($uids), array_column($items, 'uid')) as $uid) {
		$index[$uid] = clouansp_variables_get($uid)['label'] ?? '';
	}
	return $index;
}

/**
 * The variables for the export screen, with the numbers a formula needs as
 * dependencies. Their IDs there are UUIDs, so they cannot be confused with post
 * IDs.
 */
function clouansp_transfer_variable_choices(): array {
	return array_map(static fn(array $variable): array => [
		'id'     => $variable['uid'],
		'title'  => $variable['label'],
		'status' => 'publish',
		'deps'   => clouansp_transfer_formula_uids($variable['formula']),
	], clouansp_variables_find('', [], 'label', 'ASC', PHP_INT_MAX, 0));
}

// ── Import ────────────────────────────────────────────────────────────────────

/** The usable entries of variable.json, numbers first: formulas need them. */
function clouansp_transfer_valid_variables(array $items): array {
	$items = array_values(array_filter($items, static fn($item): bool => is_array($item)
		&& is_string($item['uid'] ?? null)
		&& wp_is_uuid($item['uid'], 4)
		&& in_array($item['type'] ?? '', CLOUANSP_VARIABLES_TYPES, true)));

	usort($items, static fn(array $a, array $b): int => ($a['type'] === 'calculated') <=> ($b['type'] === 'calculated'));
	return $items;
}

/** The part of the analysis that is about variables: one entry for each. */
function clouansp_transfer_analyse_variables(array $package): array {
	return array_map(static fn(array $item): array => [
		'type'   => __('Data variable', 'clouds-and-spaceships'),
		'title'  => clouansp_transfer_str($item, 'label'),
		'action' => clouansp_variables_get($item['uid']) ? 'update' : 'create',
	], $package['variables']);
}

/** Warns about variables that are neither in the package nor on this site. */
function clouansp_transfer_variable_warnings(array $package): array {
	$names = [];
	foreach ($package['variable_index'] as $uid => $name) {
		if (! clouansp_variables_get((string) $uid)) {
			$names[] = is_string($name) && $name !== '' ? $name : __('(deleted)', 'clouds-and-spaceships');
		}
	}

	return $names ? [sprintf(
		/* translators: %s: comma-separated names of variables. */
		__('Some data variables are neither in this file nor on this site: %s. Texts keep showing the last value they were saved with. Calculated variables that need one of them cannot be imported.', 'clouds-and-spaceships'),
		implode(', ', array_unique($names))
	)] : [];
}

/** Creates the variables, or updates those with the same UUID. */
function clouansp_transfer_import_variables(array &$ctx): void {
	foreach ($ctx['package']['variables'] as $item) {
		$existing = clouansp_variables_get($item['uid']);
		$saved    = clouansp_variables_write($item, $existing['id'] ?? 0, true);
		if (is_wp_error($saved)) {
			clouansp_transfer_fail($ctx, ['title' => clouansp_transfer_str($item, 'label')], $saved->get_error_message());
			continue;
		}
		$ctx[$existing ? 'updated' : 'created']++;
	}
	clouansp_variables_recalculate();
}
