<?php

defined('ABSPATH') || exit;

/**
 * Data variables: the table.
 *
 * One row per variable. `value` holds what readers see, before formatting. For
 * a calculated variable that is the stored result, so a page never calculates
 * anything. It is empty while the formula has no result (division by zero).
 *
 * `uid` is what post content and formulas point at. It is the same on every
 * site a variable is imported into, unlike `id`.
 */
// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
function clouansp_variables_create_tables(): void {
	global $wpdb;

	$charset_collate = $wpdb->get_charset_collate();

	require_once ABSPATH . 'wp-admin/includes/upgrade.php';

	dbDelta("CREATE TABLE {$wpdb->prefix}clouansp_variables (
		id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
		uid CHAR(36) NOT NULL,
		var_key VARCHAR(64) NOT NULL,
		label VARCHAR(200) NOT NULL DEFAULT '',
		type VARCHAR(20) NOT NULL DEFAULT 'text',
		value TEXT NOT NULL,
		formula TEXT NOT NULL,
		decimals TINYINT UNSIGNED NULL DEFAULT NULL,
		thousands TINYINT(1) NOT NULL DEFAULT 0,
		category VARCHAR(100) NOT NULL DEFAULT '',
		description TEXT NOT NULL,
		updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
		PRIMARY KEY  (id),
		UNIQUE KEY idx_uid (uid),
		UNIQUE KEY idx_var_key (var_key),
		KEY idx_category (category)
	) $charset_collate;");
}
