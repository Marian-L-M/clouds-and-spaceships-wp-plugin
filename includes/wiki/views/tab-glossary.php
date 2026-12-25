<?php
/**
 * Clouds and Spaceships — Glossary admin tab content.
 *
 * Shares the clouansp_wiki_settings option with the Wiki tab; the hidden _section
 * field below tells clouansp_sanitize_wiki_settings() which keys this form owns.
 */
defined('ABSPATH') || exit;

$clouansp_glossary_enabled   = (bool) clouansp_get_wiki_setting( 'glossary_enabled', false );
$clouansp_glossary_slug      = clouansp_get_wiki_setting( 'glossary_slug', 'glossary' );
$clouansp_glossary_color     = clouansp_get_wiki_setting( 'glossary_text_color', '' );
$clouansp_glossary_show_menu = (bool) clouansp_get_wiki_setting( 'glossary_show_menu', true );
$clouansp_glossary_delete_on_uninstall = (bool) clouansp_get_wiki_setting( 'glossary_delete_on_uninstall', false );
$clouansp_glossary_url       = $clouansp_glossary_enabled ? get_post_type_archive_link( 'clouansp_glossary' ) : false;

// Counts are only meaningful once the post type is registered.
$clouansp_published = 0;
$clouansp_draft     = 0;
$clouansp_cat_count = 0;

if ( $clouansp_glossary_enabled ) {
    $clouansp_counts    = wp_count_posts( 'clouansp_glossary' );
    $clouansp_published = (int) ( $clouansp_counts->publish ?? 0 );
    $clouansp_draft     = (int) ( $clouansp_counts->draft   ?? 0 );
    $clouansp_terms     = get_terms( [
        'taxonomy'   => 'clouansp_glossary_category',
        'hide_empty' => true,
        'fields'     => 'ids',
    ] );
    $clouansp_cat_count = is_wp_error( $clouansp_terms ) ? 0 : count( $clouansp_terms );
}
?>
<div class="clouansp-settings-page">

	<div class="clouansp-settings-page__header">
		<div>
			<h1><?php esc_html_e( 'Glossary', 'clouds-and-spaceships' ); ?></h1>
			<p class="clouansp-settings-page__intro">
				<?php esc_html_e( 'Mark text in a post as a glossary term to show its definition in a tooltip.', 'clouds-and-spaceships' ); ?>
			</p>
		</div>
		<?php if ( $clouansp_glossary_enabled ) : ?>
			<div class="clouansp-settings-page__actions">
				<?php
				if ( $clouansp_glossary_url ) {
					clouansp_admin_render_button( $clouansp_glossary_url, __( 'View archive', 'clouds-and-spaceships' ), [
						'icon'     => 'dashicons-external',
						'class'    => 'clouansp-button--quiet',
						'external' => true,
					] );
				}
				clouansp_admin_render_button( admin_url( 'edit.php?post_type=clouansp_glossary' ), __( 'All terms', 'clouds-and-spaceships' ) );
				clouansp_admin_render_button( admin_url( 'post-new.php?post_type=clouansp_glossary' ), __( 'New term', 'clouds-and-spaceships' ), [
					'icon'  => 'dashicons-plus-alt2',
					'class' => 'button-primary',
				] );
				?>
			</div>
		<?php endif; ?>
	</div>
	<hr class="wp-header-end">
	<?php
	// Core prints these by itself only below its own Settings menu.
	settings_errors();
	?>

	<?php if ( $clouansp_glossary_enabled ) : ?>
		<ul class="clouansp-stats">
			<?php
			clouansp_admin_render_stat( $clouansp_published, __( 'Published terms', 'clouds-and-spaceships' ), 'dashicons-tag', 'green' );
			clouansp_admin_render_stat( $clouansp_draft, __( 'Drafts', 'clouds-and-spaceships' ), 'dashicons-edit', 'blue' );
			clouansp_admin_render_stat( $clouansp_cat_count, __( 'Categories in use', 'clouds-and-spaceships' ), 'dashicons-category', 'rose' );
			?>
		</ul>
	<?php endif; ?>

	<form method="post" action="options.php" class="clouansp-settings-form" autocomplete="off">
		<?php settings_fields( 'clouansp_wiki_settings_group' ); ?>
		<input type="hidden" name="clouansp_wiki_settings[_section]" value="glossary" />

		<div class="clouansp-columns clouansp-columns--with-end">
			<div class="clouansp-columns__main">

				<div class="clouansp-settings-card">
					<h2><?php esc_html_e( 'Post type', 'clouds-and-spaceships' ); ?></h2>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><?php esc_html_e( 'Glossary', 'clouds-and-spaceships' ); ?></th>
							<td>
								<?php
								clouansp_admin_render_checkbox( [
									'id'      => 'clouansp_glossary_enabled',
									'name'    => 'clouansp_wiki_settings[glossary_enabled]',
									'checked' => $clouansp_glossary_enabled,
									'label'   => __( 'Enable glossary', 'clouds-and-spaceships' ),
									'help'    => __( 'Turning this off keeps existing terms in the database.', 'clouds-and-spaceships' ),
								] );
								?>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Admin menu', 'clouds-and-spaceships' ); ?></th>
							<td>
								<?php
								clouansp_admin_render_checkbox( [
									'id'      => 'clouansp_glossary_show_menu',
									'name'    => 'clouansp_wiki_settings[glossary_show_menu]',
									'checked' => $clouansp_glossary_show_menu,
									'label'   => __( 'Show Glossary in the WordPress sidebar', 'clouds-and-spaceships' ),
								] );
								?>
							</td>
						</tr>
					</table>
				</div>

				<!-- ── Archive ──────────────────────────────────────── -->
				<div class="clouansp-settings-card">
					<h2><?php esc_html_e( 'Archive', 'clouds-and-spaceships' ); ?></h2>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row">
								<label for="clouansp_glossary_slug"><?php esc_html_e( 'URL slug', 'clouds-and-spaceships' ); ?></label>
								<p class="description"><?php esc_html_e( 'Archive and term URLs', 'clouds-and-spaceships' ); ?></p>
							</th>
							<td>
								<input
									type="text"
									id="clouansp_glossary_slug"
									name="clouansp_wiki_settings[glossary_slug]"
									value="<?php echo esc_attr( $clouansp_glossary_slug ); ?>"
									class="large-text"
									pattern="[a-z0-9\-]+"
									placeholder="glossary"
								/>
								<p class="description">
									<?php esc_html_e( 'Lowercase letters, numbers and hyphens only.', 'clouds-and-spaceships' ); ?>
								</p>
								<?php clouansp_admin_render_warning( __( 'Changing the slug breaks existing links to glossary terms.', 'clouds-and-spaceships' ) ); ?>
							</td>
						</tr>
					</table>
				</div>
			</div>

			<!-- ── Term style ───────────────────────────────────────── -->
			<div class="clouansp-columns__side">
				<div class="clouansp-settings-card">
					<h2><?php esc_html_e( 'Term style', 'clouds-and-spaceships' ); ?></h2>
					<p class="description">
						<?php esc_html_e( 'How marked terms look inside your text.', 'clouds-and-spaceships' ); ?>
					</p>
					<div aria-hidden="true">
						<p class="clouansp-preview-label"><?php esc_html_e( 'Preview', 'clouds-and-spaceships' ); ?></p>
						<p class="clouansp-preview clouansp-preview--term" style="<?php echo esc_attr( clouansp_admin_preview_style( [ '--clouansp-glossary-color' => $clouansp_glossary_color ] ) ); ?>">
							<?php
							printf(
								/* translators: %s: the words "glossary term", styled like a marked term. */
								esc_html__( 'A sentence with a %s in it.', 'clouds-and-spaceships' ),
								sprintf(
									'<span class="clouansp-glossary-term" data-clouansp-tooltip="%s">%s</span>',
									esc_attr__( 'Its definition shows here.', 'clouds-and-spaceships' ),
									esc_html__( 'glossary term', 'clouds-and-spaceships' )
								)
							);
							?>
						</p>
					</div>
					<table class="form-table clouansp-color-table" role="presentation">
						<tr>
							<th scope="row">
								<label for="clouansp_glossary_color"><?php esc_html_e( 'Term color', 'clouds-and-spaceships' ); ?></label>
								<p class="description"><?php esc_html_e( 'Defaults to the surrounding text color.', 'clouds-and-spaceships' ); ?></p>
							</th>
							<td>
								<?php
								clouansp_admin_render_color_field( [
									'id'            => 'clouansp_glossary_color',
									'name'          => 'clouansp_wiki_settings[glossary_text_color]',
									'value'         => $clouansp_glossary_color,
									'fallback'      => '#ffffff',
									'default_label' => __( 'Inherit the text color', 'clouds-and-spaceships' ),
									'preview'       => '--clouansp-glossary-color',
								] );
								?>
							</td>
						</tr>
					</table>
				</div>
			</div>

			<!-- ── Danger zone ──────────────────────────────────────── -->
			<div class="clouansp-columns__end">
				<div class="clouansp-danger-zone">
					<h2><?php esc_html_e( 'Danger zone', 'clouds-and-spaceships' ); ?></h2>
					<?php
					clouansp_admin_render_checkbox( [
						'id'      => 'clouansp_glossary_delete_on_uninstall',
						'name'    => 'clouansp_wiki_settings[glossary_delete_on_uninstall]',
						'checked' => $clouansp_glossary_delete_on_uninstall,
						'label'   => __( 'Delete all glossary entries when the plugin is deleted', 'clouds-and-spaceships' ),
						'help'    => __( 'Off by default: entries are kept. Deactivating the plugin never deletes anything.', 'clouds-and-spaceships' ),
						'toggle'  => false,
					] );
					?>
				</div>
			</div>
		</div>

		<?php clouansp_admin_render_save_bar(); ?>
	</form>

</div>
