<?php
/**
 * Clouds and Spaceships — Info admin tab content.
 */
defined('ABSPATH') || exit;

$clouansp_glossary_enabled = clouansp_wiki_glossary_enabled();

// Number tiles: post type, label, icon, color.
$clouansp_stats = [
	['clouansp_wiki', __('Wikis', 'clouds-and-spaceships'), 'dashicons-media-text', 'green'],
	['clouansp_map', __('Maps', 'clouds-and-spaceships'), 'dashicons-location', 'blue'],
	['clouansp_story', __('Stories', 'clouds-and-spaceships'), 'dashicons-randomize', 'rose'],
];

if ($clouansp_glossary_enabled) {
	$clouansp_stats[] = ['clouansp_glossary', __('Glossary entries', 'clouds-and-spaceships'), 'dashicons-tag', 'orange'];
}

// Buttons for what this user can create here: URL, label, icon.
$clouansp_create = [];
if (current_user_can('clouansp_manage_maps')) {
	$clouansp_create[] = [clouansp_map_suite_editor_url(), __('New map', 'clouds-and-spaceships'), 'dashicons-location'];
}
if (current_user_can('clouansp_manage_stories')) {
	$clouansp_create[] = [add_query_arg('page', CLOUANSP_STORY_PAGE_EDITOR, admin_url('admin.php')), __('New story', 'clouds-and-spaceships'), 'dashicons-randomize'];
}
if (clouansp_wiki_enabled() && current_user_can('edit_posts')) {
	$clouansp_create[] = [admin_url('post-new.php?post_type=clouansp_wiki'), __('New wiki', 'clouds-and-spaceships'), 'dashicons-media-text'];
}
if ($clouansp_glossary_enabled && current_user_can('edit_posts')) {
	$clouansp_create[] = [admin_url('post-new.php?post_type=clouansp_glossary'), __('New term', 'clouds-and-spaceships'), 'dashicons-tag'];
}
?>
<div class="clouansp-settings-page">

	<div class="clouansp-settings-page__header">
		<div>
			<h1><?php esc_html_e('Overview', 'clouds-and-spaceships'); ?></h1>
			<p class="clouansp-settings-page__intro">
				<?php esc_html_e('Connect your posts through interactive maps, wiki articles, glossaries and story paths.', 'clouds-and-spaceships'); ?>
			</p>
		</div>
	</div>
	<hr class="wp-header-end">

	<ul class="clouansp-stats">
		<?php
		foreach ($clouansp_stats as [$clouansp_type, $clouansp_label, $clouansp_icon, $clouansp_tone]) {
			clouansp_admin_render_stat((int) (wp_count_posts($clouansp_type)->publish ?? 0), $clouansp_label, $clouansp_icon, $clouansp_tone);
		}
		?>
	</ul>

	<div class="clouansp-columns clouansp-columns--narrow-side">
		<div class="clouansp-columns__main">
			<?php if ($clouansp_create) : ?>
				<div class="clouansp-settings-card">
					<h2><?php esc_html_e('Start something new', 'clouds-and-spaceships'); ?></h2>
					<div class="clouansp-button-row">
						<?php
						foreach ($clouansp_create as [$clouansp_url, $clouansp_label, $clouansp_icon]) {
							clouansp_admin_render_button($clouansp_url, $clouansp_label, ['icon' => $clouansp_icon]);
						}
						?>
					</div>
				</div>
			<?php endif; ?>
			<div class="clouansp-settings-card">
				<h2><?php esc_html_e('About CNS', 'clouds-and-spaceships'); ?></h2>
				<p>
					<?php esc_html_e('The Clouds and Spaceships project aims to help worldbuilders and storytellers give their vision a form they can share with their community.', 'clouds-and-spaceships'); ?>
				</p>
				<p>
					<?php esc_html_e('A core principle I believe in is that authors should always keep full ownership of their work, and stay free to take it wherever they want. Free plans on proprietary hosting or writing services carry the risk that, sooner or later, your world can be held hostage. Clouds and Spaceships aims to provide a platform that is truly yours, wherever you want to take it.', 'clouds-and-spaceships'); ?>
				</p>
				<?php
				clouansp_admin_render_button(
					CLOUANSP_PROJECT_URL,
					__('Visit cloudsandspaceships.com', 'clouds-and-spaceships'),
					['icon' => 'dashicons-external', 'external' => true]
				);
				?>
			</div>
		</div>

		<div class="clouansp-columns__side">
			<div class="clouansp-settings-card">
				<h2><?php esc_html_e('This installation', 'clouds-and-spaceships'); ?></h2>
				<dl class="clouansp-facts">
					<div>
						<dt><?php esc_html_e('Version', 'clouds-and-spaceships'); ?></dt>
						<dd><?php echo esc_html(CLOUANSP_VERSION); ?></dd>
					</div>
					<div>
						<dt><?php esc_html_e('Database schema', 'clouds-and-spaceships'); ?></dt>
						<dd><?php echo esc_html(CLOUANSP_DB_VERSION); ?></dd>
					</div>
					<div>
						<dt><?php esc_html_e('Glossary', 'clouds-and-spaceships'); ?></dt>
						<dd>
							<?php if ($clouansp_glossary_enabled) : ?>
								<span class="clouansp-badge clouansp-badge--publish"><?php esc_html_e('Enabled', 'clouds-and-spaceships'); ?></span>
							<?php else : ?>
								<span class="clouansp-badge clouansp-badge--draft"><?php esc_html_e('Disabled', 'clouds-and-spaceships'); ?></span>
							<?php endif; ?>
						</dd>
					</div>
					<div>
						<dt><?php esc_html_e('License', 'clouds-and-spaceships'); ?></dt>
						<dd>GPL-2.0-or-later</dd>
					</div>
				</dl>
			</div>
		</div>
	</div>

</div>
