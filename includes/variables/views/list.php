<?php
/**
 * CNS → Variables: the list. Values can be changed right here.
 */
defined('ABSPATH') || exit;

$clouansp_columns = clouansp_variables_list_columns();
$clouansp_list    = clouansp_variables_read_list($clouansp_columns);
$clouansp_filters = clouansp_variables_list_filters($clouansp_list, $clouansp_columns);
$clouansp_all     = $clouansp_columns['type']['options']['']['count'];
$clouansp_total   = clouansp_variables_count($clouansp_list['search'], $clouansp_filters);
$clouansp_list    = clouansp_admin_list_clamp_page($clouansp_list, $clouansp_total);
$clouansp_rows    = clouansp_variables_find(
	$clouansp_list['search'],
	$clouansp_filters,
	$clouansp_list['orderby'] === 'title' ? 'label' : 'updated_at',
	strtoupper($clouansp_list['order']),
	$clouansp_list['per_page'],
	($clouansp_list['paged'] - 1) * $clouansp_list['per_page']
);

// Values that were just rejected stay in their fields.
$clouansp_entered = clouansp_variables_rejected()['input'];
$clouansp_types   = clouansp_variables_type_labels();
$clouansp_new_url = clouansp_variables_view_url($clouansp_list, 'edit');
?>
<div class="clouansp-settings-page">

	<div class="clouansp-settings-page__header">
		<div>
			<h1><?php esc_html_e('Data variables', 'clouds-and-spaceships'); ?></h1>
			<p class="clouansp-settings-page__intro">
				<?php esc_html_e('Dates, numbers and names you use in more than one article. Change them here, and every article shows the new value.', 'clouds-and-spaceships'); ?>
			</p>
		</div>
		<div class="clouansp-settings-page__actions">
			<?php
			clouansp_admin_render_button($clouansp_new_url, __('New variable', 'clouds-and-spaceships'), [
				'icon'  => 'dashicons-plus-alt2',
				'class' => 'button-primary',
			]);
			?>
		</div>
	</div>
	<hr class="wp-header-end">

	<?php
	clouansp_variables_render_errors();
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only: selects the notice after a redirect.
	if (! clouansp_variables_rejected()['errors']) {
		if (isset($_GET['settings-saved'])) {
			clouansp_admin_render_success_notice(__('Changes saved.', 'clouds-and-spaceships'));
		} elseif (isset($_GET['deleted'])) {
			clouansp_admin_render_success_notice(__('Variable deleted.', 'clouds-and-spaceships'));
		}
	}
	// phpcs:enable WordPress.Security.NonceVerification.Recommended

	if (! $clouansp_all) :
		clouansp_admin_list_render_empty([
			'icon'   => 'dashicons-database',
			'title'  => __('No data variables yet', 'clouds-and-spaceships'),
			'text'   => __('Create one, then insert it into a text or an infobox row with the “Data variable” button in the toolbar of the editor.', 'clouds-and-spaceships'),
			'url'    => $clouansp_new_url,
			'button' => __('Create your first variable', 'clouds-and-spaceships'),
		]);
	else :
		clouansp_admin_list_render_toolbar(
			$clouansp_list,
			$clouansp_columns,
			__('Search variables', 'clouds-and-spaceships'),
			clouansp_admin_list_is_narrowed($clouansp_list)
				? sprintf(
					/* translators: %1$s: number of variables found, %2$s: number of all variables. */
					_n('%1$s of %2$s variable', '%1$s of %2$s variables', $clouansp_all, 'clouds-and-spaceships'),
					number_format_i18n($clouansp_total),
					number_format_i18n($clouansp_all)
				)
				/* translators: %s: number of variables. */
				: sprintf(_n('%s variable', '%s variables', $clouansp_all, 'clouds-and-spaceships'), number_format_i18n($clouansp_all))
		);
		?>

		<form method="post" class="clouansp-settings-form" autocomplete="off">
			<?php wp_nonce_field('clouansp_variables_save_values'); ?>
			<input type="hidden" name="clouansp_variables_action" value="save_values" />

			<table class="widefat fixed clouansp-settings-table">
				<thead>
					<tr>
						<?php
						clouansp_admin_list_render_sort_header($clouansp_list, 'title', __('Name', 'clouds-and-spaceships'));
						?>
						<th scope="col"><?php esc_html_e('Value', 'clouds-and-spaceships'); ?></th>
						<?php
						clouansp_admin_list_render_filter_header($clouansp_list, 'type', $clouansp_columns['type'], 'clouansp-settings-table__short');
						clouansp_admin_list_render_filter_header($clouansp_list, 'category', $clouansp_columns['category'], 'clouansp-settings-table__long');
						clouansp_admin_list_render_sort_header($clouansp_list, 'date', __('Changed', 'clouds-and-spaceships'), 'clouansp-settings-table__short clouansp-settings-table__secondary');
						?>
						<th scope="col" class="clouansp-settings-table__actions"><?php esc_html_e('Actions', 'clouds-and-spaceships'); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php
					if (! $clouansp_rows) {
						clouansp_admin_list_render_no_match($clouansp_list, __('No matching variables', 'clouds-and-spaceships'), 6);
					}
					foreach ($clouansp_rows as $clouansp_row) :
						$clouansp_id       = $clouansp_row['id'];
						$clouansp_edit_url = clouansp_variables_view_url($clouansp_list, 'edit', $clouansp_id);
						$clouansp_value    = $clouansp_entered[$clouansp_id] ?? null;
						?>
						<tr>
							<td class="clouansp-settings-table__title">
								<a href="<?php echo esc_url($clouansp_edit_url); ?>"><?php echo esc_html($clouansp_row['label']); ?></a>
								<code class="clouansp-variable-key"><?php echo esc_html($clouansp_row['var_key']); ?></code>
								<?php if ($clouansp_row['description'] !== '') : ?>
									<p class="clouansp-variable-description"><?php echo esc_html($clouansp_row['description']); ?></p>
								<?php endif; ?>
							</td>
							<td>
								<?php if ($clouansp_row['type'] !== 'calculated') : ?>
									<input type="hidden" name="loaded[<?php echo esc_attr($clouansp_id); ?>]" value="<?php echo esc_attr($clouansp_row['value']); ?>" />
									<input
										type="text"
										class="widefat"
										name="values[<?php echo esc_attr($clouansp_id); ?>]"
										value="<?php echo esc_attr(is_string($clouansp_value) ? $clouansp_value : $clouansp_row['value']); ?>"
										<?php /* translators: %s: name of a variable. */ ?>
										aria-label="<?php echo esc_attr(sprintf(__('Value of “%s”', 'clouds-and-spaceships'), $clouansp_row['label'])); ?>"
									/>
								<?php elseif ($clouansp_row['value'] !== '') : ?>
									<?php echo esc_html($clouansp_row['value']); ?>
								<?php else : ?>
									<?php clouansp_admin_render_warning(__('No result', 'clouds-and-spaceships')); ?>
								<?php endif; ?>
							</td>
							<td><?php echo esc_html($clouansp_types[$clouansp_row['type']] ?? $clouansp_row['type']); ?></td>
							<td>
								<?php if ($clouansp_row['category'] !== '') : ?>
									<?php echo esc_html($clouansp_row['category']); ?>
								<?php else : ?>
									<span class="clouansp-text-muted" aria-hidden="true">–</span>
								<?php endif; ?>
							</td>
							<td class="clouansp-settings-table__secondary"><?php echo esc_html(get_date_from_gmt($clouansp_row['updated_at'], 'Y-m-d')); ?></td>
							<td class="clouansp-settings-table__actions">
								<?php
								clouansp_admin_list_render_edit($clouansp_edit_url, $clouansp_row['label']);
								clouansp_admin_list_render_action(
									clouansp_variables_view_url($clouansp_list, 'delete', $clouansp_id),
									'dashicons-trash',
									__('Delete', 'clouds-and-spaceships'),
									/* translators: %s: name of a variable. */
									sprintf(__('Delete “%s”', 'clouds-and-spaceships'), $clouansp_row['label']),
									['danger' => true]
								);
								?>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>

			<?php
			if ($clouansp_rows) {
				clouansp_admin_render_save_bar(__('Save values', 'clouds-and-spaceships'));
			}
			?>
		</form>

		<?php clouansp_admin_list_render_pagination($clouansp_list); ?>
	<?php endif; ?>

</div>
