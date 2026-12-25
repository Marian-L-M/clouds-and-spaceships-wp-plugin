<?php
defined('ABSPATH') || exit;

/**
 * Settings view of the Stories tab, included by overview.php.
 *
 * The handler in includes/story/admin/menu.php reads a missing checkbox as
 * "off", so all fields it saves have to stay in this one form.
 */

$clouansp_delete_substories    = (bool) get_option('clouansp_story_suite_delete_substories_on_uninstall', false);
$clouansp_show_stories_menu    = (bool) get_option('clouansp_story_suite_show_stories_menu', false);
$clouansp_show_substories_menu = (bool) get_option('clouansp_story_suite_show_substories_menu', false);
$clouansp_archive_enabled      = clouansp_archive_enabled('clouansp_story');
$clouansp_archive_slug         = clouansp_archive_slug('clouansp_story');
$clouansp_placeholder_id       = absint(get_option('clouansp_story_suite_placeholder_thumb_id', 0));
?>
<form method="post" class="clouansp-settings-form" autocomplete="off">
	<?php wp_nonce_field('clouansp_story_save_settings'); ?>
	<input type="hidden" name="clouansp_story_action" value="save_settings" />

	<!-- ── Admin menu ───────────────────────────────────────────── -->
	<div class="clouansp-settings-card">
		<h2><?php esc_html_e('Admin menu', 'clouds-and-spaceships'); ?></h2>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row">
					<?php esc_html_e('Sidebar entries', 'clouds-and-spaceships'); ?>
					<p class="description"><?php esc_html_e('Adds the standard WordPress list screens. The CNS editor stays the main place to manage stories.', 'clouds-and-spaceships'); ?></p>
				</th>
				<td>
					<?php
					clouansp_admin_render_checkbox([
						'id'      => 'clouansp_story_show_stories_menu',
						'name'    => 'show_stories_menu',
						'checked' => $clouansp_show_stories_menu,
						'label'   => __('Show Stories in the WordPress sidebar', 'clouds-and-spaceships'),
					]);
					clouansp_admin_render_checkbox([
						'id'      => 'clouansp_story_show_substories_menu',
						'name'    => 'show_substories_menu',
						'checked' => $clouansp_show_substories_menu,
						'label'   => __('Show Substories in the WordPress sidebar', 'clouds-and-spaceships'),
					]);
					?>
				</td>
			</tr>
		</table>
	</div>

	<!-- ── Archive ──────────────────────────────────────────────── -->
	<div class="clouansp-settings-card">
		<h2><?php esc_html_e('Archive', 'clouds-and-spaceships'); ?></h2>
		<p class="description">
			<?php esc_html_e('Public list of all stories.', 'clouds-and-spaceships'); ?>
		</p>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><?php esc_html_e('Public archive', 'clouds-and-spaceships'); ?></th>
				<td>
					<?php
					clouansp_admin_render_checkbox([
						'id'      => 'clouansp_story_archive_enabled',
						'name'    => 'archive_enabled',
						'checked' => $clouansp_archive_enabled,
						'label'   => __('Publish a public listing of all stories', 'clouds-and-spaceships'),
						'help'    => __('Off by default.', 'clouds-and-spaceships'),
					]);
					?>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="clouansp_story_archive_slug"><?php esc_html_e('URL slug', 'clouds-and-spaceships'); ?></label>
					<p class="description"><?php esc_html_e('Archive and story URLs', 'clouds-and-spaceships'); ?></p>
				</th>
				<td>
					<input
						type="text"
						id="clouansp_story_archive_slug"
						name="archive_slug"
						value="<?php echo esc_attr($clouansp_archive_slug); ?>"
						class="large-text"
						pattern="[a-z0-9\-]+"
						placeholder="stories"
					/>
					<p class="description">
						<?php esc_html_e('Lowercase letters, numbers and hyphens only.', 'clouds-and-spaceships'); ?>
					</p>
					<?php clouansp_admin_render_warning(__('Changing the slug breaks existing links to stories.', 'clouds-and-spaceships')); ?>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<?php esc_html_e('Default thumbnail', 'clouds-and-spaceships'); ?>
					<p class="description"><?php esc_html_e('Used for stories without a featured image. Leave empty to show none.', 'clouds-and-spaceships'); ?></p>
				</th>
				<td>
					<?php
					clouansp_admin_render_media_field([
						'id'            => 'clouansp_story_placeholder',
						'name'          => 'placeholder_thumb_id',
						'attachment_id' => $clouansp_placeholder_id,
						'title'         => __('Select default story thumbnail', 'clouds-and-spaceships'),
					]);
					?>
				</td>
			</tr>
		</table>
	</div>

	<!-- ── Danger zone ──────────────────────────────────────────── -->
	<div class="clouansp-danger-zone">
		<h2><?php esc_html_e('Danger zone', 'clouds-and-spaceships'); ?></h2>
		<p><strong><?php esc_html_e('Deleting the plugin permanently deletes every story.', 'clouds-and-spaceships'); ?></strong></p>
		<p class="description">
			<?php esc_html_e('Story nodes live in custom database tables that are removed on uninstall. Deactivating the plugin deletes nothing.', 'clouds-and-spaceships'); ?>
		</p>
		<?php
		clouansp_admin_render_checkbox([
			'id'      => 'clouansp_story_delete_substories',
			'name'    => 'delete_substories_on_uninstall',
			'checked' => $clouansp_delete_substories,
			'label'   => __('Also delete substory articles', 'clouds-and-spaceships'),
			'help'    => __('Off by default: substories are posts of their own and are kept. They have no archive page, so listing them without the plugin takes a migration or an archive of your own.', 'clouds-and-spaceships'),
			'toggle'  => false,
		]);
		?>
	</div>

	<?php clouansp_admin_render_save_bar(); ?>
</form>
