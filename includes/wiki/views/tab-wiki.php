<?php
/**
 * Clouds and Spaceships — Wiki admin tab content.
 *
 * Shares the clouansp_wiki_settings option with the Glossary tab; the hidden
 * _section field below tells clouansp_sanitize_wiki_settings() which keys this form
 * owns, so saving one tab never drops the other's values.
 */
defined( 'ABSPATH' ) || exit;

// ── Settings values ───────────────────────────────────────────────────────────
$clouansp_wiki_enabled      = (bool) clouansp_get_wiki_setting( 'wiki_enabled', true );
$clouansp_wiki_show_menu    = (bool) clouansp_get_wiki_setting( 'wiki_show_menu', true );
$clouansp_wiki_delete_on_uninstall = (bool) clouansp_get_wiki_setting( 'wiki_delete_on_uninstall', false );
$clouansp_infobox_width     = clouansp_get_wiki_setting( 'infobox_width', '' );
$clouansp_content_width     = clouansp_get_wiki_setting( 'content_width', '' );

$clouansp_archive_slug  = clouansp_get_wiki_setting( 'archive_slug',  'wiki' );
$clouansp_archive_url   = $clouansp_wiki_enabled ? get_post_type_archive_link( 'clouansp_wiki' ) : false;

$clouansp_grid_desktop  = (int) clouansp_get_wiki_setting( 'grid_columns_desktop', 3 );
$clouansp_grid_tablet   = (int) clouansp_get_wiki_setting( 'grid_columns_tablet',  2 );
$clouansp_grid_mobile   = (int) clouansp_get_wiki_setting( 'grid_columns_mobile',  1 );
$clouansp_grid_col_gap  = (int) clouansp_get_wiki_setting( 'grid_column_gap', 16 );
$clouansp_grid_row_gap  = (int) clouansp_get_wiki_setting( 'grid_row_gap',    16 );

// Infobox color rows: element ID, setting key, the custom property it sets on
// the infobox, label, help text, and the color the picker shows while the
// default applies.
$clouansp_infobox_colors = [
    [
        'id'       => 'clouansp_infobox_bg',
        'key'      => 'infobox_bg_color',
        'preview'  => '--clouansp-wiki-infobox-bg',
        'label'    => __( 'Background', 'clouds-and-spaceships' ),
        'help'     => __( 'Infobox wrapper. Defaults to #ffffff.', 'clouds-and-spaceships' ),
        'fallback' => '#ffffff',
    ],
    [
        'id'       => 'clouansp_infobox_text',
        'key'      => 'infobox_text_color',
        'preview'  => '--clouansp-wiki-infobox-text',
        'label'    => __( 'Text', 'clouds-and-spaceships' ),
        'help'     => __( 'Infoboxes and groups. Defaults to the theme text color.', 'clouds-and-spaceships' ),
        'fallback' => '#000000',
    ],
    [
        'id'       => 'clouansp_infobox_title',
        'key'      => 'infobox_title_color',
        'preview'  => '--clouansp-wiki-infobox-title-text',
        'label'    => __( 'Title text', 'clouds-and-spaceships' ),
        'help'     => __( 'Title bars. Defaults to the infobox text color.', 'clouds-and-spaceships' ),
        'fallback' => '#000000',
    ],
    [
        'id'       => 'clouansp_infobox_contrast',
        'key'      => 'infobox_contrast_color',
        'preview'  => '--clouansp-wiki-infobox-title-bg',
        'label'    => __( 'Title background', 'clouds-and-spaceships' ),
        'help'     => __( 'Title bars. Defaults to #e0e0e0.', 'clouds-and-spaceships' ),
        'fallback' => '#e0e0e0',
    ],
    [
        'id'       => 'clouansp_infobox_accent',
        'key'      => 'infobox_accent_color',
        'preview'  => '--clouansp-wiki-infobox-accent',
        'label'    => __( 'Group background', 'clouds-and-spaceships' ),
        'help'     => __( 'Inner groups. Defaults to #f2f2f2.', 'clouds-and-spaceships' ),
        'fallback' => '#f2f2f2',
    ],
];

$clouansp_placeholder_id = absint( clouansp_get_wiki_setting( 'placeholder_thumb_id', 0 ) );

// ── Stats ─────────────────────────────────────────────────────────────────────
// Only meaningful while the post type is registered.
$clouansp_published = 0;
$clouansp_draft     = 0;
// Categories and tags in use by published wikis, keyed by taxonomy.
$clouansp_term_counts = [ 'category' => 0, 'post_tag' => 0 ];

if ( $clouansp_wiki_enabled ) {
    $clouansp_counts    = wp_count_posts( 'clouansp_wiki' );
    $clouansp_published = (int) ( $clouansp_counts->publish ?? 0 );
    $clouansp_draft     = (int) ( $clouansp_counts->draft   ?? 0 );
    $clouansp_wiki_ids  = $clouansp_published > 0
        ? get_posts( [ 'post_type' => 'clouansp_wiki', 'posts_per_page' => -1, 'fields' => 'ids', 'post_status' => 'publish' ] )
        : [];

    foreach ( array_keys( $clouansp_term_counts ) as $clouansp_taxonomy ) {
        if ( empty( $clouansp_wiki_ids ) ) {
            continue;
        }
        $clouansp_terms  = get_terms( [
            'taxonomy'   => $clouansp_taxonomy,
            'object_ids' => $clouansp_wiki_ids,
            'hide_empty' => true,
            'fields'     => 'ids',
        ] );
        $clouansp_term_counts[ $clouansp_taxonomy ] = is_wp_error( $clouansp_terms ) ? 0 : count( $clouansp_terms );
    }
}
?>
<div class="clouansp-settings-page">

	<div class="clouansp-settings-page__header">
		<div>
			<h1><?php esc_html_e( 'Wiki', 'clouds-and-spaceships' ); ?></h1>
			<p class="clouansp-settings-page__intro">
				<?php esc_html_e( 'A hierarchical post type for wiki-like articles with infoboxes.', 'clouds-and-spaceships' ); ?>
			</p>
		</div>
		<?php if ( $clouansp_wiki_enabled ) : ?>
			<div class="clouansp-settings-page__actions">
				<?php
				if ( $clouansp_archive_url ) {
					clouansp_admin_render_button( $clouansp_archive_url, __( 'View archive', 'clouds-and-spaceships' ), [
						'icon'     => 'dashicons-external',
						'class'    => 'clouansp-button--quiet',
						'external' => true,
					] );
				}
				clouansp_admin_render_button( admin_url( 'edit.php?post_type=clouansp_wiki' ), __( 'All wikis', 'clouds-and-spaceships' ) );
				clouansp_admin_render_button( admin_url( 'post-new.php?post_type=clouansp_wiki' ), __( 'New wiki', 'clouds-and-spaceships' ), [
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

	<?php if ( $clouansp_wiki_enabled ) : ?>
		<ul class="clouansp-stats">
			<?php
			clouansp_admin_render_stat( $clouansp_published, __( 'Published wikis', 'clouds-and-spaceships' ), 'dashicons-media-text', 'green' );
			clouansp_admin_render_stat( $clouansp_draft, __( 'Drafts', 'clouds-and-spaceships' ), 'dashicons-edit', 'blue' );
			clouansp_admin_render_stat( $clouansp_term_counts['category'], __( 'Categories in use', 'clouds-and-spaceships' ), 'dashicons-category', 'rose' );
			clouansp_admin_render_stat( $clouansp_term_counts['post_tag'], __( 'Tags in use', 'clouds-and-spaceships' ), 'dashicons-tag', 'orange' );
			?>
		</ul>
	<?php endif; ?>

	<form method="post" action="options.php" class="clouansp-settings-form" autocomplete="off">
		<?php settings_fields( 'clouansp_wiki_settings_group' ); ?>
		<input type="hidden" name="clouansp_wiki_settings[_section]" value="wiki" />

		<div class="clouansp-columns clouansp-columns--with-end">
			<div class="clouansp-columns__main">

				<!-- ── Post type ────────────────────────────────────── -->
				<div class="clouansp-settings-card">
					<h2><?php esc_html_e( 'Post type', 'clouds-and-spaceships' ); ?></h2>
					<p class="description">
						<?php esc_html_e( 'Registers the wiki post type, its archive and the page templates.', 'clouds-and-spaceships' ); ?>
					</p>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><?php esc_html_e( 'Wiki', 'clouds-and-spaceships' ); ?></th>
							<td>
								<?php
								clouansp_admin_render_checkbox( [
									'id'      => 'clouansp_wiki_enabled',
									'name'    => 'clouansp_wiki_settings[wiki_enabled]',
									'checked' => $clouansp_wiki_enabled,
									'label'   => __( 'Enable wiki', 'clouds-and-spaceships' ),
									'help'    => __( 'On by default. Turn off to use your own template. Existing wiki posts stay in the database.', 'clouds-and-spaceships' ),
								] );
								?>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Admin menu', 'clouds-and-spaceships' ); ?></th>
							<td>
								<?php
								clouansp_admin_render_checkbox( [
									'id'      => 'clouansp_wiki_show_menu',
									'name'    => 'clouansp_wiki_settings[wiki_show_menu]',
									'checked' => $clouansp_wiki_show_menu,
									'label'   => __( 'Show Wikis in the WordPress sidebar', 'clouds-and-spaceships' ),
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
								<label for="clouansp_wiki_slug"><?php esc_html_e( 'URL slug', 'clouds-and-spaceships' ); ?></label>
								<p class="description"><?php esc_html_e( 'Archive and article URLs', 'clouds-and-spaceships' ); ?></p>
							</th>
							<td>
								<input
									type="text"
									id="clouansp_wiki_slug"
									name="clouansp_wiki_settings[archive_slug]"
									value="<?php echo esc_attr( $clouansp_archive_slug ); ?>"
									class="large-text"
									pattern="[a-z0-9\-]+"
									placeholder="wiki"
								/>
								<p class="description">
									<?php esc_html_e( 'Lowercase letters, numbers and hyphens only.', 'clouds-and-spaceships' ); ?>
								</p>
								<?php clouansp_admin_render_warning( __( 'Changing the slug breaks existing links to wiki articles.', 'clouds-and-spaceships' ) ); ?>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<?php esc_html_e( 'Placeholder image', 'clouds-and-spaceships' ); ?>
								<p class="description"><?php esc_html_e( 'Used on cards without a featured image. Leave empty to show none.', 'clouds-and-spaceships' ); ?></p>
							</th>
							<td>
								<?php
								clouansp_admin_render_media_field( [
									'id'            => 'clouansp_wiki_placeholder',
									'name'          => 'clouansp_wiki_settings[placeholder_thumb_id]',
									'attachment_id' => $clouansp_placeholder_id,
									'title'         => __( 'Select placeholder image', 'clouds-and-spaceships' ),
								] );
								?>
							</td>
						</tr>
					</table>
				</div>

				<!-- ── Template ─────────────────────────────────────── -->
				<div class="clouansp-settings-card">
					<h2><?php esc_html_e( 'Article layout', 'clouds-and-spaceships' ); ?></h2>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row">
								<label for="clouansp_wiki_infobox_width"><?php esc_html_e( 'Infobox width', 'clouds-and-spaceships' ); ?></label>
								<p class="description"><?php esc_html_e( 'Default 360 px, minimum 200 px', 'clouds-and-spaceships' ); ?></p>
							</th>
							<td>
								<input
									type="number"
									id="clouansp_wiki_infobox_width"
									name="clouansp_wiki_settings[infobox_width]"
									value="<?php echo esc_attr( $clouansp_infobox_width ); ?>"
									min="200" max="1280" step="1"
									class="small-text"
									placeholder="360"
								/>
								<span><?php esc_html_e( 'px', 'clouds-and-spaceships' ); ?></span>
								<p class="description">
									<?php esc_html_e( 'The article text takes the remaining width. Each Infobox block can override this.', 'clouds-and-spaceships' ); ?>
								</p>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<label for="clouansp_wiki_content_width"><?php esc_html_e( 'Content width', 'clouds-and-spaceships' ); ?></label>
								<p class="description"><?php esc_html_e( 'Infobox included, minimum 640 px', 'clouds-and-spaceships' ); ?></p>
							</th>
							<td>
								<input
									type="number"
									id="clouansp_wiki_content_width"
									name="clouansp_wiki_settings[content_width]"
									value="<?php echo esc_attr( $clouansp_content_width ); ?>"
									min="640" max="3200" step="1"
									class="small-text"
									placeholder="<?php esc_attr_e( 'full', 'clouds-and-spaceships' ); ?>"
									<?php disabled( '', $clouansp_content_width ); ?>
								/>
								<span><?php esc_html_e( 'px', 'clouds-and-spaceships' ); ?></span>
								<p>
									<label>
										<input
											type="checkbox"
											class="clouansp-field-clear"
											data-field="clouansp_wiki_content_width"
											<?php checked( '', $clouansp_content_width ); ?>
										/>
										<?php esc_html_e( 'Use full width', 'clouds-and-spaceships' ); ?>
									</label>
								</p>
							</td>
						</tr>
					</table>
				</div>

				<!-- ── Wiki Contents Grid block defaults ────────────── -->
				<div class="clouansp-settings-card">
					<h2><?php esc_html_e( 'Wiki contents grid', 'clouds-and-spaceships' ); ?></h2>
					<p class="description">
						<?php esc_html_e( 'Defaults for the Wiki Contents block.', 'clouds-and-spaceships' ); ?>
					</p>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><?php esc_html_e( 'Columns', 'clouds-and-spaceships' ); ?></th>
							<td>
								<fieldset class="clouansp-field-row">
									<legend class="screen-reader-text"><?php esc_html_e( 'Columns', 'clouds-and-spaceships' ); ?></legend>
									<label>
										<span><?php esc_html_e( 'Desktop', 'clouds-and-spaceships' ); ?></span>
										<input type="number" name="clouansp_wiki_settings[grid_columns_desktop]"
											value="<?php echo esc_attr( $clouansp_grid_desktop ); ?>" min="1" max="6" step="1" class="small-text" />
									</label>
									<label>
										<span><?php esc_html_e( 'Tablet', 'clouds-and-spaceships' ); ?></span>
										<input type="number" name="clouansp_wiki_settings[grid_columns_tablet]"
											value="<?php echo esc_attr( $clouansp_grid_tablet ); ?>" min="1" max="4" step="1" class="small-text" />
									</label>
									<label>
										<span><?php esc_html_e( 'Mobile', 'clouds-and-spaceships' ); ?></span>
										<input type="number" name="clouansp_wiki_settings[grid_columns_mobile]"
											value="<?php echo esc_attr( $clouansp_grid_mobile ); ?>" min="1" max="2" step="1" class="small-text" />
									</label>
								</fieldset>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Gap (px)', 'clouds-and-spaceships' ); ?></th>
							<td>
								<fieldset class="clouansp-field-row">
									<legend class="screen-reader-text"><?php esc_html_e( 'Gap (px)', 'clouds-and-spaceships' ); ?></legend>
									<label>
										<span><?php esc_html_e( 'Column', 'clouds-and-spaceships' ); ?></span>
										<input type="number" name="clouansp_wiki_settings[grid_column_gap]"
											value="<?php echo esc_attr( $clouansp_grid_col_gap ); ?>" min="0" max="64" step="1" class="small-text" />
									</label>
									<label>
										<span><?php esc_html_e( 'Row', 'clouds-and-spaceships' ); ?></span>
										<input type="number" name="clouansp_wiki_settings[grid_row_gap]"
											value="<?php echo esc_attr( $clouansp_grid_row_gap ); ?>" min="0" max="64" step="1" class="small-text" />
									</label>
								</fieldset>
							</td>
						</tr>
					</table>
				</div>
			</div>

			<!-- ── Infobox colors ───────────────────────────────────── -->
			<div class="clouansp-columns__side">
				<div class="clouansp-settings-card">
					<h2><?php esc_html_e( 'Infobox colors', 'clouds-and-spaceships' ); ?></h2>
					<p class="description">
						<?php esc_html_e( 'Defaults for all infoboxes. Single blocks can override them.', 'clouds-and-spaceships' ); ?>
					</p>
					<?php
					$clouansp_preview = [];
					foreach ( $clouansp_infobox_colors as $clouansp_color ) {
						$clouansp_preview[ $clouansp_color['preview'] ] = (string) clouansp_get_wiki_setting( $clouansp_color['key'], '' );
					}
					?>
					<div aria-hidden="true">
						<p class="clouansp-preview-label"><?php esc_html_e( 'Preview', 'clouds-and-spaceships' ); ?></p>
						<div class="clouansp-preview clouansp-preview--infobox" style="<?php echo esc_attr( clouansp_admin_preview_style( $clouansp_preview ) ); ?>">
							<p class="clouansp-preview__title"><?php esc_html_e( 'Infobox title', 'clouds-and-spaceships' ); ?></p>
							<p class="clouansp-preview__row">
								<strong><?php esc_html_e( 'Label', 'clouds-and-spaceships' ); ?></strong>
								<span><?php esc_html_e( 'Value', 'clouds-and-spaceships' ); ?></span>
							</p>
							<div class="clouansp-preview__group">
								<p class="clouansp-preview__title"><?php esc_html_e( 'Group title', 'clouds-and-spaceships' ); ?></p>
								<p class="clouansp-preview__row">
									<strong><?php esc_html_e( 'Label', 'clouds-and-spaceships' ); ?></strong>
									<span><?php esc_html_e( 'Value', 'clouds-and-spaceships' ); ?></span>
								</p>
							</div>
						</div>
					</div>
					<table class="form-table clouansp-color-table" role="presentation">
						<?php foreach ( $clouansp_infobox_colors as $clouansp_color ) : ?>
							<tr>
								<th scope="row">
									<label for="<?php echo esc_attr( $clouansp_color['id'] ); ?>"><?php echo esc_html( $clouansp_color['label'] ); ?></label>
									<p class="description"><?php echo esc_html( $clouansp_color['help'] ); ?></p>
								</th>
								<td>
									<?php
									clouansp_admin_render_color_field( [
										'id'            => $clouansp_color['id'],
										'name'          => 'clouansp_wiki_settings[' . $clouansp_color['key'] . ']',
										'value'         => (string) clouansp_get_wiki_setting( $clouansp_color['key'], '' ),
										'fallback'      => $clouansp_color['fallback'],
										'default_label' => __( 'Use default', 'clouds-and-spaceships' ),
										'preview'       => $clouansp_color['preview'],
									] );
									?>
								</td>
							</tr>
						<?php endforeach; ?>
					</table>
					<button type="button" class="button clouansp-button--quiet clouansp-reset-colors" hidden>
						<span class="dashicons dashicons-undo" aria-hidden="true"></span>
						<?php esc_html_e( 'Reset all to theme defaults', 'clouds-and-spaceships' ); ?>
					</button>
				</div>
			</div>

			<!-- ── Danger zone ──────────────────────────────────────── -->
			<div class="clouansp-columns__end">
				<div class="clouansp-danger-zone">
					<h2><?php esc_html_e( 'Danger zone', 'clouds-and-spaceships' ); ?></h2>
					<?php
					clouansp_admin_render_checkbox( [
						'id'      => 'clouansp_wiki_delete_on_uninstall',
						'name'    => 'clouansp_wiki_settings[wiki_delete_on_uninstall]',
						'checked' => $clouansp_wiki_delete_on_uninstall,
						'label'   => __( 'Delete all wiki posts when the plugin is deleted', 'clouds-and-spaceships' ),
						'help'    => __( 'Off by default: articles are kept. Deactivating the plugin never deletes anything.', 'clouds-and-spaceships' ),
						'toggle'  => false,
					] );
					?>
				</div>
			</div>
		</div>

		<?php clouansp_admin_render_save_bar(); ?>
	</form>

</div>
