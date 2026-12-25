<?php

defined('ABSPATH') || exit;

// This screen only reads $_GET to decide what to display — which page, which
// filters, which page of results. Nothing here changes state, so there is no
// action to protect and no nonce to verify; WordPress's own list tables read
// their filters the same way. Every write path in this plugin verifies a nonce
// or goes through the REST API's permission callbacks.
// phpcs:disable WordPress.Security.NonceVerification.Recommended

$clouansp_delete_icons_on_uninstall = (bool) get_option('clouansp_map_suite_delete_icons_on_uninstall', false);
?>
<div class="clouansp-settings-page">

	<div class="clouansp-settings-page__header">
		<div>
			<h1><?php esc_html_e('Icon library', 'clouds-and-spaceships'); ?></h1>
			<p class="clouansp-settings-page__intro">
				<?php esc_html_e('SVG icons for map objects and story nodes. Uploads are sanitized and also appear in the Media Library.', 'clouds-and-spaceships'); ?>
			</p>
		</div>
		<!-- "Add icon", rendered by the icon library app. -->
		<div class="clouansp-settings-page__actions" id="clouansp-icons-actions"></div>
	</div>
	<hr class="wp-header-end">

	<?php
	if (isset($_GET['settings-saved'])) {
		clouansp_admin_render_success_notice(__('Settings saved.', 'clouds-and-spaceships'));
	}
	?>

	<div id="clouansp-icons-root"></div>

	<form method="post" class="clouansp-settings-form" autocomplete="off">
		<?php wp_nonce_field('clouansp_map_save_icon_settings'); ?>
		<input type="hidden" name="clouansp_map_action" value="save_icon_settings" />

		<!-- ── Danger zone ──────────────────────────────────────────── -->
		<div class="clouansp-danger-zone">
			<h2><?php esc_html_e('Danger zone', 'clouds-and-spaceships'); ?></h2>
			<?php
			clouansp_admin_render_checkbox([
				'id'      => 'clouansp_delete_icons_on_uninstall',
				'name'    => 'delete_icons_on_uninstall',
				'checked' => $clouansp_delete_icons_on_uninstall,
				'label'   => __('Delete all icons from the Media Library when the plugin is deleted', 'clouds-and-spaceships'),
				'help'    => __('Also removes icons that are used elsewhere on the site.', 'clouds-and-spaceships'),
				'toggle'  => false,
			]);
			?>
		</div>

		<?php clouansp_admin_render_save_bar(); ?>
	</form>

</div>
