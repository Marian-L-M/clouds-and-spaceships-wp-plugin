<?php
defined('ABSPATH') || exit;

/**
 * Direct database access notice.
 *
 * One prepared read against a plugin-owned custom table, for display on this
 * admin screen only. No WordPress API covers these tables, and an admin screen
 * must show current rows rather than a cached copy.
 */
// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

// This screen only reads $_GET to decide what to display — which page, which
// filters, which page of results. Nothing here changes state, so there is no
// action to protect and no nonce to verify; WordPress's own list tables read
// their filters the same way. Every write path in this plugin verifies a nonce
// or goes through the REST API's permission callbacks.
// phpcs:disable WordPress.Security.NonceVerification.Recommended

$clouansp_view     = clouansp_admin_current_view(['settings']);
$clouansp_list     = clouansp_story_suite_read_list();
$clouansp_in_trash = isset($clouansp_list['view']['status']);

$clouansp_total_stories = clouansp_story_suite_count_stories($clouansp_in_trash, $clouansp_list['search'], $clouansp_list);
$clouansp_list          = clouansp_admin_list_clamp_page($clouansp_list, $clouansp_total_stories);
$clouansp_stories       = clouansp_story_suite_get_all_stories(
	$clouansp_list['per_page'],
	($clouansp_list['paged'] - 1) * $clouansp_list['per_page'],
	$clouansp_in_trash,
	$clouansp_list['search'],
	$clouansp_list
);

// The All/Trash counts describe each bucket as a whole, so they ignore the
// search and the filters — same as the core list tables.
$clouansp_trash_count = clouansp_story_suite_count_stories(true);

$clouansp_editor_url  = add_query_arg(['page' => CLOUANSP_STORY_PAGE_EDITOR], admin_url('admin.php'));
$clouansp_archive_url = clouansp_archive_enabled('clouansp_story') ? get_post_type_archive_link('clouansp_story') : '';
?>
<div class="clouansp-settings-page">

	<div class="clouansp-settings-page__header">
		<div>
			<h1><?php esc_html_e('Stories', 'clouds-and-spaceships'); ?></h1>
			<p class="clouansp-settings-page__intro">
				<?php esc_html_e('Story paths laid over a map. Each node can open a substory.', 'clouds-and-spaceships'); ?>
			</p>
		</div>
		<div class="clouansp-settings-page__actions">
			<?php
			if ($clouansp_archive_url) {
				clouansp_admin_render_button($clouansp_archive_url, __('View archive', 'clouds-and-spaceships'), [
					'icon'     => 'dashicons-external',
					'class'    => 'clouansp-button--quiet',
					'external' => true,
				]);
			}
			clouansp_admin_render_button($clouansp_editor_url, __('New story', 'clouds-and-spaceships'), [
				'icon'  => 'dashicons-plus-alt2',
				'class' => 'button-primary',
			]);
			?>
		</div>
	</div>
	<hr class="wp-header-end">

	<?php
	$clouansp_notices = [
		'trashed'        => __('Story moved to trash.', 'clouds-and-spaceships'),
		'restored'       => __('Story restored from trash. Restored stories are set to Draft.', 'clouds-and-spaceships'),
		'deleted'        => __('Story permanently deleted.', 'clouds-and-spaceships'),
		'settings-saved' => __('Settings saved.', 'clouds-and-spaceships'),
	];
	foreach ($clouansp_notices as $clouansp_flag => $clouansp_message) {
		if (isset($_GET[$clouansp_flag]) && $_GET[$clouansp_flag] === '1') {
			clouansp_admin_render_success_notice($clouansp_message);
		}
	}
	?>

	<?php
	$clouansp_no_filters = ['post_status' => null, 'story_map' => null];
	$clouansp_views      = [
		[
			'label'   => __('All stories', 'clouds-and-spaceships'),
			'count'   => clouansp_story_suite_count_stories(),
			'url'     => clouansp_admin_list_url($clouansp_list, $clouansp_no_filters + ['status' => null]),
			'current' => $clouansp_view === '' && ! $clouansp_in_trash,
		],
	];
	if ($clouansp_trash_count > 0 || $clouansp_in_trash) {
		$clouansp_views[] = [
			'label'   => __('Trash', 'clouds-and-spaceships'),
			'count'   => $clouansp_trash_count,
			'url'     => clouansp_admin_list_url($clouansp_list, $clouansp_no_filters + ['status' => 'trash']),
			'current' => $clouansp_view === '' && $clouansp_in_trash,
		];
	}
	$clouansp_views[] = [
		'label'   => __('Settings', 'clouds-and-spaceships'),
		'url'     => clouansp_story_suite_settings_url(),
		'current' => $clouansp_view === 'settings',
	];
	clouansp_admin_render_views($clouansp_views);

	// All stories of this view, whatever the search says.
	$clouansp_all_stories = $clouansp_in_trash ? $clouansp_trash_count : clouansp_story_suite_count_stories();

	if ($clouansp_view === 'settings') :
		include __DIR__ . '/settings.php';
	elseif (! $clouansp_all_stories && $clouansp_in_trash) :
		clouansp_admin_list_render_empty([
			'icon'  => 'dashicons-trash',
			'title' => __('The trash is empty', 'clouds-and-spaceships'),
			'text'  => __('Stories you move to the trash stay here until you delete them permanently.', 'clouds-and-spaceships'),
		]);
	elseif (! $clouansp_all_stories) :
		clouansp_admin_list_render_empty([
			'icon'   => 'dashicons-randomize',
			'title'  => __('No stories yet', 'clouds-and-spaceships'),
			'text'   => __('Pick a map, then lay your story over it, node by node.', 'clouds-and-spaceships'),
			'url'    => $clouansp_editor_url,
			'button' => __('Create your first story', 'clouds-and-spaceships'),
		]);
	else :
		$clouansp_columns = $clouansp_in_trash ? [] : [
			'story_map'   => clouansp_story_suite_map_column(),
			'post_status' => clouansp_admin_list_status_column('clouansp_story'),
		];

		clouansp_admin_list_render_toolbar(
			$clouansp_list,
			$clouansp_columns,
			__('Search stories', 'clouds-and-spaceships'),
			clouansp_admin_list_is_narrowed($clouansp_list)
				? sprintf(
					/* translators: %1$s: number of stories found, %2$s: number of all stories. */
					_n('%1$s of %2$s story', '%1$s of %2$s stories', $clouansp_all_stories, 'clouds-and-spaceships'),
					number_format_i18n($clouansp_total_stories),
					number_format_i18n($clouansp_all_stories)
				)
				/* translators: %s: number of stories. */
				: sprintf(_n('%s story', '%s stories', $clouansp_all_stories, 'clouds-and-spaceships'), number_format_i18n($clouansp_all_stories))
		);
		?>

		<table class="widefat fixed clouansp-settings-table<?php echo $clouansp_in_trash ? ' clouansp-settings-table--trash' : ''; ?>">
			<thead>
				<tr>
					<th scope="col" class="clouansp-settings-table__thumb">
						<span class="screen-reader-text"><?php esc_html_e('Image', 'clouds-and-spaceships'); ?></span>
					</th>
					<?php clouansp_admin_list_render_sort_header($clouansp_list, 'title', __('Title', 'clouds-and-spaceships')); ?>
					<?php if ($clouansp_in_trash) : ?>
						<th scope="col" class="clouansp-settings-table__long clouansp-settings-table__secondary"><?php esc_html_e('Map', 'clouds-and-spaceships'); ?></th>
					<?php else : ?>
						<?php clouansp_admin_list_render_filter_header($clouansp_list, 'story_map', $clouansp_columns['story_map'], 'clouansp-settings-table__long clouansp-settings-table__secondary'); ?>
					<?php endif; ?>
					<th scope="col" class="clouansp-settings-table__number clouansp-settings-table__secondary"><?php esc_html_e('Nodes', 'clouds-and-spaceships'); ?></th>
					<?php if ($clouansp_in_trash) : ?>
						<th scope="col" class="clouansp-settings-table__short"><?php esc_html_e('Status', 'clouds-and-spaceships'); ?></th>
					<?php else : ?>
						<?php clouansp_admin_list_render_filter_header($clouansp_list, 'post_status', $clouansp_columns['post_status'], 'clouansp-settings-table__short'); ?>
					<?php endif; ?>
					<?php clouansp_admin_list_render_sort_header($clouansp_list, 'date', __('Date', 'clouds-and-spaceships'), 'clouansp-settings-table__short clouansp-settings-table__secondary'); ?>
					<th scope="col" class="clouansp-settings-table__actions"><?php esc_html_e('Actions', 'clouds-and-spaceships'); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php
				if (! $clouansp_stories) {
					clouansp_admin_list_render_no_match($clouansp_list, __('No matching stories', 'clouds-and-spaceships'), 7);
				}
				?>
				<?php
				foreach ($clouansp_stories as $clouansp_story) :
					global $wpdb;
					$clouansp_title      = clouansp_admin_list_title($clouansp_story);
					$clouansp_map_id     = (int) get_post_meta($clouansp_story->ID, '_clouansp_story_map_id', true);
					$clouansp_map        = clouansp_story_suite_get_story_map($clouansp_map_id);
					$clouansp_node_count = (int) $wpdb->get_var(
						$wpdb->prepare(
							"SELECT COUNT(*) FROM {$wpdb->prefix}clouansp_story_nodes WHERE story_id = %d",
							$clouansp_story->ID
						)
					);

					$clouansp_edit_url   = add_query_arg(
						['page' => CLOUANSP_STORY_PAGE_EDITOR, 'story_id' => $clouansp_story->ID],
						admin_url('admin.php')
					);
					$clouansp_action_url = static fn(string $action): string => wp_nonce_url(
						clouansp_admin_list_action_url($clouansp_list, $action, 'story_id', $clouansp_story->ID),
						'clouansp_' . $action . '_story_' . $clouansp_story->ID
					);
					?>
					<tr>
						<?php
						// A trashed story has to be restored before it can be edited.
						clouansp_admin_list_render_thumbnail(
							(int) get_post_thumbnail_id($clouansp_story->ID),
							$clouansp_in_trash ? '' : $clouansp_edit_url
						);
						?>
						<td class="clouansp-settings-table__title">
							<?php if ($clouansp_in_trash) : ?>
								<?php echo esc_html($clouansp_title); ?>
							<?php else : ?>
								<a href="<?php echo esc_url($clouansp_edit_url); ?>"><?php echo esc_html($clouansp_title); ?></a>
							<?php endif; ?>
						</td>
						<td class="clouansp-settings-table__secondary">
							<?php if (! $clouansp_map_id) : ?>
								<span class="clouansp-text-muted"><?php esc_html_e('No map', 'clouds-and-spaceships'); ?></span>
							<?php elseif (! $clouansp_map) : ?>
								<span class="clouansp-text-muted"><?php esc_html_e('Missing map', 'clouds-and-spaceships'); ?></span>
							<?php elseif (current_user_can('clouansp_manage_maps')) : ?>
								<a href="<?php echo esc_url(clouansp_map_suite_editor_url($clouansp_map_id)); ?>"><?php echo esc_html(clouansp_admin_list_title($clouansp_map)); ?></a>
							<?php else : ?>
								<?php echo esc_html(clouansp_admin_list_title($clouansp_map)); ?>
							<?php endif; ?>
						</td>
						<td class="clouansp-settings-table__secondary"><?php echo esc_html(number_format_i18n($clouansp_node_count)); ?></td>
						<td class="clouansp-settings-table__short"><?php clouansp_admin_list_render_status($clouansp_story->post_status); ?></td>
						<td class="clouansp-settings-table__secondary"><?php echo esc_html(get_the_date('Y-m-d', $clouansp_story)); ?></td>
						<td class="clouansp-settings-table__actions">
							<?php if ($clouansp_in_trash) : ?>
								<a href="<?php echo esc_url($clouansp_action_url('restore')); ?>" class="button button-compact">
									<span class="dashicons dashicons-undo" aria-hidden="true"></span>
									<?php esc_html_e('Restore', 'clouds-and-spaceships'); ?>
									<span class="screen-reader-text"><?php echo esc_html($clouansp_title); ?></span>
								</a>
								<a
									href="<?php echo esc_url($clouansp_action_url('delete-forever')); ?>"
									class="button button-compact clouansp-button--danger"
									data-confirm="<?php esc_attr_e('Permanently delete this story and all its nodes, paths and edges? This cannot be undone.', 'clouds-and-spaceships'); ?>"
								>
									<?php esc_html_e('Delete permanently', 'clouds-and-spaceships'); ?>
									<span class="screen-reader-text"><?php echo esc_html($clouansp_title); ?></span>
								</a>
							<?php else : ?>
								<?php
								clouansp_admin_list_render_edit($clouansp_edit_url, $clouansp_title);
								clouansp_admin_list_render_view($clouansp_story);
								clouansp_admin_list_render_action(
									$clouansp_action_url('delete'),
									'dashicons-trash',
									__('Move to trash', 'clouds-and-spaceships'),
									/* translators: %s: title of a story or substory. */
									sprintf(__('Move “%s” to the trash', 'clouds-and-spaceships'), $clouansp_title),
									[
										'danger'  => true,
										'confirm' => __('Move this story to trash?', 'clouds-and-spaceships'),
									]
								);
								?>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>

		<?php clouansp_admin_list_render_pagination($clouansp_list); ?>
	<?php endif; ?>

</div>
