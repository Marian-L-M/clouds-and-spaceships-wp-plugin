<?php
defined('ABSPATH') || exit;

// This screen only reads $_GET to decide what to display — which page, which
// filters, which page of results. Nothing here changes state, so there is no
// action to protect and no nonce to verify; WordPress's own list tables read
// their filters the same way. Every write path in this plugin verifies a nonce
// or goes through the REST API's permission callbacks.
// phpcs:disable WordPress.Security.NonceVerification.Recommended

$clouansp_view        = clouansp_admin_current_view(['settings']);
$clouansp_list        = clouansp_map_suite_read_list();
$clouansp_total_maps  = clouansp_map_suite_count_maps($clouansp_list['search'], $clouansp_list);
$clouansp_list        = clouansp_admin_list_clamp_page($clouansp_list, $clouansp_total_maps);
$clouansp_maps        = clouansp_map_suite_get_all_maps(
	$clouansp_list['per_page'],
	($clouansp_list['paged'] - 1) * $clouansp_list['per_page'],
	$clouansp_list['search'],
	$clouansp_list
);

$clouansp_editor_url = clouansp_map_suite_editor_url();
?>
<div class="clouansp-settings-page">

	<div class="clouansp-settings-page__header">
		<div>
			<h1><?php esc_html_e('Maps', 'clouds-and-spaceships'); ?></h1>
			<p class="clouansp-settings-page__intro">
				<?php esc_html_e('Interactive canvas maps with areas, objects and labels.', 'clouds-and-spaceships'); ?>
			</p>
		</div>
		<div class="clouansp-settings-page__actions">
			<?php
			clouansp_admin_render_button($clouansp_editor_url, __('New map', 'clouds-and-spaceships'), [
				'icon'  => 'dashicons-plus-alt2',
				'class' => 'button-primary',
			]);
			?>
		</div>
	</div>
	<hr class="wp-header-end">

	<?php
	if (isset($_GET['deleted'])) {
		clouansp_admin_render_success_notice(__('Map deleted.', 'clouds-and-spaceships'));
	}
	if (isset($_GET['settings-saved'])) {
		clouansp_admin_render_success_notice(__('Settings saved.', 'clouds-and-spaceships'));
	}
	?>

	<?php
	$clouansp_all_maps = clouansp_map_suite_count_maps();

	clouansp_admin_render_views([
		[
			'label'   => __('All maps', 'clouds-and-spaceships'),
			'count'   => $clouansp_all_maps,
			'url'     => clouansp_admin_list_url($clouansp_list, ['post_status' => null, 'map_mode' => null]),
			'current' => $clouansp_view === '',
		],
		[
			'label'   => __('Settings', 'clouds-and-spaceships'),
			'url'     => clouansp_map_suite_settings_url(),
			'current' => $clouansp_view === 'settings',
		],
	]);

	if ($clouansp_view === 'settings') :
		include __DIR__ . '/settings.php';
	elseif (! $clouansp_all_maps) :
		clouansp_admin_list_render_empty([
			'icon'   => 'dashicons-location',
			'title'  => __('No maps yet', 'clouds-and-spaceships'),
			'text'   => __('Upload a map image, then add areas, objects and labels on top of it.', 'clouds-and-spaceships'),
			'url'    => $clouansp_editor_url,
			'button' => __('Create your first map', 'clouds-and-spaceships'),
		]);
	else :
		$clouansp_all_masters = clouansp_map_suite_count_maps('', ['filters' => ['map_mode' => 'master']]);
		$clouansp_columns     = [
			'map_mode'    => [
				'label'   => __('Mode', 'clouds-and-spaceships'),
				'options' => [
					''       => ['label' => __('All modes', 'clouds-and-spaceships'), 'count' => $clouansp_all_maps],
					'map'    => ['label' => __('Map', 'clouds-and-spaceships'), 'count' => $clouansp_all_maps - $clouansp_all_masters],
					'master' => ['label' => __('MasterMap', 'clouds-and-spaceships'), 'count' => $clouansp_all_masters],
				],
			],
			'post_status' => clouansp_admin_list_status_column('clouansp_map'),
		];

		clouansp_admin_list_render_toolbar(
			$clouansp_list,
			$clouansp_columns,
			__('Search maps', 'clouds-and-spaceships'),
			clouansp_admin_list_is_narrowed($clouansp_list)
				? sprintf(
					/* translators: %1$s: number of maps found, %2$s: number of all maps. */
					_n('%1$s of %2$s map', '%1$s of %2$s maps', $clouansp_all_maps, 'clouds-and-spaceships'),
					number_format_i18n($clouansp_total_maps),
					number_format_i18n($clouansp_all_maps)
				)
				/* translators: %s: number of maps. */
				: sprintf(_n('%s map', '%s maps', $clouansp_all_maps, 'clouds-and-spaceships'), number_format_i18n($clouansp_all_maps))
		);
		?>

		<table class="widefat fixed clouansp-settings-table">
			<thead>
				<tr>
					<th scope="col" class="clouansp-settings-table__thumb">
						<span class="screen-reader-text"><?php esc_html_e('Image', 'clouds-and-spaceships'); ?></span>
					</th>
					<?php
					clouansp_admin_list_render_sort_header($clouansp_list, 'title', __('Title', 'clouds-and-spaceships'));
					clouansp_admin_list_render_filter_header($clouansp_list, 'map_mode', $clouansp_columns['map_mode'], 'clouansp-settings-table__short clouansp-settings-table__secondary');
					clouansp_admin_list_render_filter_header($clouansp_list, 'post_status', $clouansp_columns['post_status'], 'clouansp-settings-table__short');
					clouansp_admin_list_render_sort_header($clouansp_list, 'date', __('Date', 'clouds-and-spaceships'), 'clouansp-settings-table__short clouansp-settings-table__secondary');
					?>
					<th scope="col" class="clouansp-settings-table__actions"><?php esc_html_e('Actions', 'clouds-and-spaceships'); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php
				if (! $clouansp_maps) {
					clouansp_admin_list_render_no_match($clouansp_list, __('No matching maps', 'clouds-and-spaceships'), 6);
				}
				?>
				<?php
				foreach ($clouansp_maps as $clouansp_map) :
					$clouansp_title      = clouansp_admin_list_title($clouansp_map);
					$clouansp_is_master  = (bool) get_post_meta($clouansp_map->ID, '_clouansp_map_is_master', true);
					$clouansp_edit_url   = clouansp_map_suite_editor_url($clouansp_map->ID);
					$clouansp_delete_url = wp_nonce_url(
						clouansp_admin_list_action_url($clouansp_list, 'delete', 'map_id', $clouansp_map->ID),
						'clouansp_delete_map_' . $clouansp_map->ID
					);
					?>
					<tr>
						<?php clouansp_admin_list_render_thumbnail((int) get_post_meta($clouansp_map->ID, '_clouansp_map_image_id', true), $clouansp_edit_url); ?>
						<td class="clouansp-settings-table__title">
							<a href="<?php echo esc_url($clouansp_edit_url); ?>"><?php echo esc_html($clouansp_title); ?></a>
						</td>
						<td class="clouansp-settings-table__secondary">
							<span class="clouansp-badge <?php echo $clouansp_is_master ? 'clouansp-badge--master' : 'clouansp-badge--map'; ?>">
								<?php echo $clouansp_is_master ? esc_html__('MasterMap', 'clouds-and-spaceships') : esc_html__('Map', 'clouds-and-spaceships'); ?>
							</span>
						</td>
						<td><?php clouansp_admin_list_render_status($clouansp_map->post_status); ?></td>
						<td class="clouansp-settings-table__secondary"><?php echo esc_html(get_the_date('Y-m-d', $clouansp_map)); ?></td>
						<td class="clouansp-settings-table__actions">
							<?php
							clouansp_admin_list_render_edit($clouansp_edit_url, $clouansp_title);
							clouansp_admin_list_render_view($clouansp_map);
							clouansp_admin_list_render_action(
								$clouansp_delete_url,
								'dashicons-trash',
								__('Delete permanently', 'clouds-and-spaceships'),
								/* translators: %s: map title. */
								sprintf(__('Delete “%s” permanently', 'clouds-and-spaceships'), $clouansp_title),
								[
									'danger'  => true,
									'confirm' => __('Permanently delete this map?', 'clouds-and-spaceships'),
								]
							);
							?>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>

		<?php clouansp_admin_list_render_pagination($clouansp_list); ?>
	<?php endif; ?>

</div>
