<?php

defined('ABSPATH') || exit;

/**
 * Import / Export — the CNS → Import / Export tab.
 *
 * Moves CNS content between sites as a zip package (see export.php for the
 * format). Settings are never part of a package. Content is matched across
 * sites by its _clouansp_uid (includes/uid.php).
 *
 * Both directions create and overwrite content of every CNS type at once, so
 * the tab and its endpoints require manage_options rather than the per-suite
 * capabilities.
 */

/** Package format version. Bump when the format changes incompatibly. */
const CLOUANSP_TRANSFER_FORMAT = 1;

/** Exportable post types by type key, in the order an import must create them. */
const CLOUANSP_TRANSFER_POST_TYPES = [
	'wiki'     => 'clouansp_wiki',
	'glossary' => 'clouansp_glossary',
	'substory' => 'clouansp_substory',
	'map'      => 'clouansp_map',
	'story'    => 'clouansp_story',
];

/** Post statuses that are offered for export. Trash is left behind. */
const CLOUANSP_TRANSFER_STATUSES = ['publish', 'future', 'draft', 'pending', 'private'];

require_once CLOUANSP_DIR . 'includes/transfer/variables.php';
require_once CLOUANSP_DIR . 'includes/transfer/export.php';
require_once CLOUANSP_DIR . 'includes/transfer/import.php';
require_once CLOUANSP_DIR . 'includes/transfer/unresolved.php';

// ── Admin tab ─────────────────────────────────────────────────────────────────

add_filter('clouansp_admin_tabs', function (array $tabs): array {
	$tabs['transfer'] = [
		'menu_title' => __('Import / Export', 'clouds-and-spaceships'),
		'title'      => __('Import / Export', 'clouds-and-spaceships'),
		'capability' => 'manage_options',
		'callback'   => 'clouansp_transfer_render_tab',
		'priority'   => 50,
		'icon'       => 'dashicons-download',
	];
	return $tabs;
});

function clouansp_transfer_render_tab(): void {
	?>
	<div class="clouansp-settings-page">
		<div class="clouansp-settings-page__header">
			<div>
				<h1><?php esc_html_e('Import / Export', 'clouds-and-spaceships'); ?></h1>
				<p class="clouansp-settings-page__intro">
					<?php esc_html_e('Move wikis, glossary terms, data variables, maps, stories and icons between sites. Settings are never included.', 'clouds-and-spaceships'); ?>
				</p>
			</div>
		</div>
		<hr class="wp-header-end">

		<div id="clouansp-transfer-root"></div>
	</div>
	<?php
}

function clouansp_transfer_enqueue_assets(string $hook): void {
	if (! str_contains($hook, 'clouansp-settings') || clouansp_admin_active_tab() !== 'transfer') {
		return;
	}

	$asset = clouansp_asset('transfer-admin/index');

	wp_enqueue_style('wp-components');
	wp_enqueue_style(
		'clouansp-transfer-admin',
		CLOUANSP_URL . 'build/transfer-admin/index.css',
		['wp-components'],
		$asset['version']
	);
	wp_style_add_data('clouansp-transfer-admin', 'rtl', 'replace');
	wp_enqueue_script(
		'clouansp-transfer-admin',
		CLOUANSP_URL . 'build/transfer-admin/index.js',
		$asset['dependencies'],
		$asset['version'],
		true
	);
	wp_set_script_translations('clouansp-transfer-admin', 'clouds-and-spaceships');

	wp_localize_script('clouansp-transfer-admin', 'clouanspTransfer', [
		'exportUrl'     => admin_url('admin-post.php'),
		'exportNonce'   => wp_create_nonce('clouansp_transfer_export'),
		'maxUploadSize' => size_format(wp_max_upload_size()),
	]);
}
add_action('admin_enqueue_scripts', 'clouansp_transfer_enqueue_assets');

// ── REST ──────────────────────────────────────────────────────────────────────

function clouansp_transfer_register_routes(): void {
	register_rest_route('clouansp-transfer/v1', '/export/items', [
		'methods'             => 'GET',
		'callback'            => 'clouansp_transfer_rest_export_items',
		'permission_callback' => static fn(): bool => current_user_can('manage_options'),
	]);
}
add_action('rest_api_init', 'clouansp_transfer_register_routes');

/**
 * Everything that can be exported, with each item's dependencies: the posts
 * it references, so the export screen can flag the ones left unselected.
 */
function clouansp_transfer_rest_export_items(): WP_REST_Response {
	$types = [];
	$deps  = [];

	foreach (CLOUANSP_TRANSFER_POST_TYPES as $type => $post_type) {
		$posts = get_posts([
			'post_type'      => $post_type,
			'post_status'    => CLOUANSP_TRANSFER_STATUSES,
			'posts_per_page' => -1,
			'orderby'        => 'title',
			'order'          => 'ASC',
		]);

		$items = [];
		foreach ($posts as $post) {
			$refs = ['posts' => [], 'media' => []];
			clouansp_transfer_export_item($post, $refs);
			unset($refs['posts'][$post->ID]);

			$item_deps = array_merge(array_keys($refs['posts']), array_keys($refs['variables'] ?? []));
			$deps     += array_fill_keys($item_deps, true);
			$items[]   = [
				'id'     => $post->ID,
				'title'  => $post->post_title ?: __('(no title)', 'clouds-and-spaceships'),
				'status' => $post->post_status,
				'deps'   => $item_deps,
			];
		}

		$types[] = [
			'key'   => $type,
			'label' => get_post_type_object($post_type)->labels->name ?? $type,
			'items' => $items,
		];
	}

	$icons = get_posts([
		'post_type'      => 'attachment',
		'post_status'    => 'inherit',
		'posts_per_page' => -1,
		'orderby'        => 'title',
		'order'          => 'ASC',
		// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
		'meta_query'     => [['key' => '_clouansp_map_icon', 'value' => '1']],
	]);
	$types[] = [
		'key'   => 'icon',
		'label' => __('Icons', 'clouds-and-spaceships'),
		'items' => array_map(static fn(WP_Post $icon): array => [
			'id'     => $icon->ID,
			'title'  => $icon->post_title ?: wp_basename((string) get_attached_file($icon->ID)),
			'status' => 'inherit',
			'deps'   => [],
		], $icons),
	];

	$variables = clouansp_transfer_variable_choices();
	$types[]   = [
		'key'   => 'variable',
		'label' => __('Data variables', 'clouds-and-spaceships'),
		'items' => $variables,
	];
	$deps += array_fill_keys(array_merge(...array_column($variables, 'deps')), true);
	$names = array_column($variables, 'title', 'id');

	// What each dependency is, for the "also needed" list. Posts outside CNS
	// cannot be exported and are reported as external.
	$type_keys = array_flip(CLOUANSP_TRANSFER_POST_TYPES);
	$posts     = [];
	foreach (array_keys($deps) as $post_id) {
		if (isset($names[$post_id])) {
			$posts[$post_id] = [
				'title'     => $names[$post_id],
				'typeKey'   => 'variable',
				'typeLabel' => __('Data variable', 'clouds-and-spaceships'),
				'trashed'   => false,
			];
			continue;
		}
		// A UUID that is left belongs to a deleted variable.
		$post = is_int($post_id) ? get_post($post_id) : null;
		$posts[$post_id] = $post ? [
			'title'     => $post->post_title ?: __('(no title)', 'clouds-and-spaceships'),
			'typeKey'   => $type_keys[$post->post_type] ?? null,
			'typeLabel' => get_post_type_object($post->post_type)->labels->singular_name ?? $post->post_type,
			'trashed'   => $post->post_status === 'trash',
		] : [
			'title'     => '',
			'typeKey'   => null,
			'typeLabel' => '',
			'missing'   => true,
		];
	}

	return new WP_REST_Response(['types' => $types, 'posts' => (object) $posts], 200);
}
