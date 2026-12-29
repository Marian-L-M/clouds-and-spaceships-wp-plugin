<?php

defined('ABSPATH') || exit;

/**
 * Primitive capabilities the plugin adds, and the roles that get them on
 * activation. Other roles can be granted them with a role management plugin
 * (e.g. Members).
 */
const CLOUANSP_CAPABILITIES = ['clouansp_manage_maps', 'clouansp_manage_stories', 'clouansp_manage_variables'];

const CLOUANSP_ROLE_CAPABILITIES = [
	'administrator' => CLOUANSP_CAPABILITIES,
	'editor'        => ['clouansp_manage_variables'],
];

function clouansp_add_capabilities(): void {
	foreach (CLOUANSP_ROLE_CAPABILITIES as $role_name => $caps) {
		$role = get_role($role_name);
		foreach ($role ? $caps : [] as $cap) {
			$role->add_cap($cap);
		}
	}
}

/**
 * Removes the suite's capabilities from every role.
 *
 * Called from uninstall.php only. Deactivation deliberately leaves them in
 * place, because it is reversible and stripping capabilities would lock an
 * administrator out of the plugin's screens on re-activation.
 */
function clouansp_remove_capabilities(): void {
	foreach (array_keys(wp_roles()->roles) as $role_name) {
		$role = get_role($role_name);
		if (! $role) {
			continue;
		}
		foreach (CLOUANSP_CAPABILITIES as $cap) {
			if ($role->has_cap($cap)) {
				$role->remove_cap($cap);
			}
		}
	}
}
