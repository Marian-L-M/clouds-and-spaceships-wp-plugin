<?php
defined('ABSPATH') || exit;

/**
 * Settings view of the Maps tab, included by overview.php.
 *
 * The handler in includes/map/admin/actions.php reads a missing checkbox as
 * "off", so all fields it saves have to stay in this one form.
 */

$clouansp_show_maps_menu    = (bool) get_option('clouansp_map_suite_show_maps_menu', false);
$clouansp_zoom_main_color   = (string) get_option('clouansp_map_suite_zoom_main_color', '');
$clouansp_zoom_accent_color = (string) get_option('clouansp_map_suite_zoom_accent_color', '');
?>
<form method="post" class="clouansp-settings-form" autocomplete="off">
	<?php wp_nonce_field('clouansp_map_save_settings'); ?>
	<input type="hidden" name="clouansp_map_action" value="save_settings" />

	<!-- ── Admin menu ───────────────────────────────────────────── -->
	<div class="clouansp-settings-card">
		<h2><?php esc_html_e('Admin menu', 'clouds-and-spaceships'); ?></h2>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><?php esc_html_e('Sidebar entry', 'clouds-and-spaceships'); ?></th>
				<td>
					<?php
					clouansp_admin_render_checkbox([
						'id'      => 'clouansp_map_show_maps_menu',
						'name'    => 'show_maps_menu',
						'checked' => $clouansp_show_maps_menu,
						'label'   => __('Show Maps in the WordPress sidebar', 'clouds-and-spaceships'),
						'help'    => __('Adds the standard WordPress list screen. The CNS editor stays the main place to manage maps.', 'clouds-and-spaceships'),
					]);
					?>
				</td>
			</tr>
		</table>
	</div>

	<!-- ── Map controls ─────────────────────────────────────────── -->
	<div class="clouansp-settings-card">
		<h2><?php esc_html_e('Map controls', 'clouds-and-spaceships'); ?></h2>
		<p class="description">
			<?php esc_html_e('Default colors of the zoom and fullscreen buttons. Each map can override them.', 'clouds-and-spaceships'); ?>
		</p>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row">
					<?php esc_html_e('Colors', 'clouds-and-spaceships'); ?>
					<p class="description"><?php esc_html_e('White buttons with dark icons if left on default', 'clouds-and-spaceships'); ?></p>
				</th>
				<td>
					<div class="clouansp-field-row">
						<div>
							<label for="clouansp_map_zoom_main"><?php esc_html_e('Button', 'clouds-and-spaceships'); ?></label>
							<?php
							clouansp_admin_render_color_field([
								'id'            => 'clouansp_map_zoom_main',
								'name'          => 'zoom_main_color',
								'value'         => $clouansp_zoom_main_color,
								'fallback'      => '#ffffff',
								'default_label' => __('Use default', 'clouds-and-spaceships'),
								'preview'       => '--clouansp-map-zoom-main',
							]);
							?>
						</div>
						<div>
							<label for="clouansp_map_zoom_accent"><?php esc_html_e('Icon', 'clouds-and-spaceships'); ?></label>
							<?php
							clouansp_admin_render_color_field([
								'id'            => 'clouansp_map_zoom_accent',
								'name'          => 'zoom_accent_color',
								'value'         => $clouansp_zoom_accent_color,
								'fallback'      => '#1e1e1e',
								'default_label' => __('Use default', 'clouds-and-spaceships'),
								'preview'       => '--clouansp-map-zoom-accent',
							]);
							?>
						</div>
						<div aria-hidden="true">
							<span class="clouansp-preview-label"><?php esc_html_e('Preview', 'clouds-and-spaceships'); ?></span>
							<div
								class="clouansp-preview clouansp-preview--zoom"
								style="<?php
									echo esc_attr(clouansp_admin_preview_style([
										'--clouansp-map-zoom-main'   => $clouansp_zoom_main_color,
										'--clouansp-map-zoom-accent' => $clouansp_zoom_accent_color,
									]));
								?>"
							>
								<span class="dashicons dashicons-fullscreen-alt"></span>
								<span class="dashicons dashicons-plus-alt2"></span>
								<span class="dashicons dashicons-minus"></span>
							</div>
						</div>
					</div>
				</td>
			</tr>
		</table>
	</div>

	<!-- ── Danger zone ──────────────────────────────────────────── -->
	<div class="clouansp-danger-zone">
		<h2><?php esc_html_e('Danger zone', 'clouds-and-spaceships'); ?></h2>
		<p><strong><?php esc_html_e('Deleting the plugin permanently deletes every map.', 'clouds-and-spaceships'); ?></strong></p>
		<p class="description">
			<?php esc_html_e('Maps live in custom database tables that are removed on uninstall. Export them first if you want to keep them. Deactivating the plugin deletes nothing.', 'clouds-and-spaceships'); ?>
		</p>
		<?php
		// The export tab needs manage_options, this one only the maps capability.
		if (current_user_can('manage_options')) {
			clouansp_admin_render_button(
				admin_url('admin.php?page=' . clouansp_admin_page_slug('transfer')),
				__('Go to export', 'clouds-and-spaceships'),
				['icon' => 'dashicons-download']
			);
		}
		?>
	</div>

	<?php clouansp_admin_render_save_bar(); ?>
</form>
