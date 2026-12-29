<?php
/**
 * PHPUnit bootstrap for the WordPress test suite.
 *
 * Runs inside wp-env's tests-cli container, which provides the WordPress test
 * library at WP_TESTS_DIR. See README.md → Tests.
 */

// WordPress has not loaded yet. Only the command-line test runner may start it.
if (PHP_SAPI !== 'cli') {
	exit;
}

$clouansp_tests_dir = getenv('WP_TESTS_DIR') ?: rtrim(sys_get_temp_dir(), '/\\') . '/wordpress-tests-lib';

if (! file_exists("{$clouansp_tests_dir}/includes/functions.php")) {
	echo "Could not find the WordPress test library in {$clouansp_tests_dir}. Run the suite through `npm run test:php`.\n";
	exit(1);
}

define('WP_TESTS_PHPUNIT_POLYFILLS_PATH', dirname(__DIR__) . '/vendor/yoast/phpunit-polyfills');

require_once "{$clouansp_tests_dir}/includes/functions.php";

tests_add_filter('muplugins_loaded', static function (): void {
	require dirname(__DIR__) . '/clouds-and-spaceships.php';
});

// The glossary is off by default; the tests need its post type and taxonomy.
tests_add_filter('default_option_clouansp_wiki_settings', static fn(): array => ['glossary_enabled' => true]);

require "{$clouansp_tests_dir}/includes/bootstrap.php";

// Tables, capabilities and post types, as on a real activation.
clouansp_activate();

// WordPress is reinstalled on every run, the plugin's tables are not. Rows left
// by an aborted run or by hand would belong to the wrong posts now.
foreach ($GLOBALS['wpdb']->get_col("SHOW TABLES LIKE '{$GLOBALS['wpdb']->prefix}clouansp\\_%'") as $clouansp_table) {
	$GLOBALS['wpdb']->query($GLOBALS['wpdb']->prepare('TRUNCATE TABLE %i', $clouansp_table));
}

require __DIR__ . '/class-transfer-testcase.php';
