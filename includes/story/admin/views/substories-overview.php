<?php
defined('ABSPATH') || exit;

// This screen only reads $_GET to decide what to display — which page, which
// filters, which page of results. Nothing here changes state, so there is no
// action to protect and no nonce to verify; WordPress's own list tables read
// their filters the same way. Every write path in this plugin verifies a nonce
// or goes through the REST API's permission callbacks.
// phpcs:disable WordPress.Security.NonceVerification.Recommended

$clouansp_return_page = sanitize_key($_GET['page'] ?? CLOUANSP_STORY_PAGE_SETTINGS_SUBSTORIES);
$clouansp_list        = clouansp_admin_list_read_request($clouansp_return_page, [
	'post_status' => CLOUANSP_ADMIN_LIST_STATUSES,
]);

// One query for both the rows and the total: wp_count_posts() cannot see the
// search. Matching the title only keeps the list honest — it shows no body
// text, so a content hit would look like a result with no visible reason.
$clouansp_query_args = array_merge([
	'post_type'      => 'clouansp_substory',
	'posts_per_page' => $clouansp_list['per_page'],
	'offset'         => ($clouansp_list['paged'] - 1) * $clouansp_list['per_page'],
	'post_status'    => CLOUANSP_ADMIN_LIST_STATUSES,
], clouansp_admin_list_query_args($clouansp_list));

if ($clouansp_list['search'] !== '') {
	$clouansp_query_args['s']              = $clouansp_list['search'];
	$clouansp_query_args['search_columns'] = ['post_title'];
}

$clouansp_query      = new WP_Query($clouansp_query_args);
$clouansp_substories = $clouansp_query->posts;
$clouansp_total      = (int) $clouansp_query->found_posts;
$clouansp_list       = clouansp_admin_list_clamp_page($clouansp_list, $clouansp_total);

// Only a page number past the end pays for the second query.
if (! $clouansp_substories && $clouansp_total > 0) {
	$clouansp_query_args['offset'] = ($clouansp_list['paged'] - 1) * $clouansp_list['per_page'];
	$clouansp_query                = new WP_Query($clouansp_query_args);
	$clouansp_substories           = $clouansp_query->posts;
}

$clouansp_new_url     = admin_url('post-new.php?post_type=clouansp_substory');
?>
<div class="clouansp-settings-page">

	<div class="clouansp-settings-page__header">
		<div>
			<h1><?php esc_html_e('Substories', 'clouds-and-spaceships'); ?></h1>
			<p class="clouansp-settings-page__intro">
				<?php esc_html_e('Articles that open from a story node.', 'clouds-and-spaceships'); ?>
			</p>
		</div>
		<div class="clouansp-settings-page__actions">
			<?php
			clouansp_admin_render_button(
				admin_url('edit.php?post_type=clouansp_substory'),
				__('Open WordPress list', 'clouds-and-spaceships'),
				['class' => 'clouansp-button--quiet']
			);
			clouansp_admin_render_button($clouansp_new_url, __('New substory', 'clouds-and-spaceships'), [
				'icon'  => 'dashicons-plus-alt2',
				'class' => 'button-primary',
			]);
			?>
		</div>
	</div>
	<hr class="wp-header-end">

	<?php
	if (isset($_GET['trashed'])) {
		clouansp_admin_render_success_notice(__('Substory moved to trash.', 'clouds-and-spaceships'));
	}
	?>

	<?php
	$clouansp_columns        = ['post_status' => clouansp_admin_list_status_column('clouansp_substory')];
	$clouansp_all_substories = $clouansp_columns['post_status']['options']['']['count'];

	if (! $clouansp_all_substories) :
		clouansp_admin_list_render_empty([
			'icon'   => 'dashicons-editor-alignleft',
			'title'  => __('No substories yet', 'clouds-and-spaceships'),
			'text'   => __('Write an article, then pick it for a node in the story editor.', 'clouds-and-spaceships'),
			'url'    => $clouansp_new_url,
			'button' => __('Create your first substory', 'clouds-and-spaceships'),
		]);
	else :
		clouansp_admin_list_render_toolbar(
			$clouansp_list,
			$clouansp_columns,
			__('Search substories', 'clouds-and-spaceships'),
			clouansp_admin_list_is_narrowed($clouansp_list)
				? sprintf(
					/* translators: %1$s: number of substories found, %2$s: number of all substories. */
					_n('%1$s of %2$s substory', '%1$s of %2$s substories', $clouansp_all_substories, 'clouds-and-spaceships'),
					number_format_i18n($clouansp_total),
					number_format_i18n($clouansp_all_substories)
				)
				/* translators: %s: number of substories. */
				: sprintf(_n('%s substory', '%s substories', $clouansp_all_substories, 'clouds-and-spaceships'), number_format_i18n($clouansp_all_substories))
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
					clouansp_admin_list_render_filter_header($clouansp_list, 'post_status', $clouansp_columns['post_status'], 'clouansp-settings-table__short');
					clouansp_admin_list_render_sort_header($clouansp_list, 'date', __('Date', 'clouds-and-spaceships'), 'clouansp-settings-table__short clouansp-settings-table__secondary');
					?>
					<th scope="col" class="clouansp-settings-table__actions"><?php esc_html_e('Actions', 'clouds-and-spaceships'); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php
				if (! $clouansp_substories) {
					clouansp_admin_list_render_no_match($clouansp_list, __('No matching substories', 'clouds-and-spaceships'), 5);
				}
				?>
				<?php
				foreach ($clouansp_substories as $clouansp_sub) :
					$clouansp_title      = clouansp_admin_list_title($clouansp_sub);
					// Both are empty for users who may not edit or delete this post.
					$clouansp_edit_url   = (string) get_edit_post_link($clouansp_sub->ID, 'raw');
					$clouansp_delete_url = (string) get_delete_post_link($clouansp_sub->ID);
					?>
					<tr>
						<?php clouansp_admin_list_render_thumbnail((int) get_post_thumbnail_id($clouansp_sub->ID), $clouansp_edit_url); ?>
						<td class="clouansp-settings-table__title">
							<?php if ($clouansp_edit_url) : ?>
								<a href="<?php echo esc_url($clouansp_edit_url); ?>"><?php echo esc_html($clouansp_title); ?></a>
							<?php else : ?>
								<?php echo esc_html($clouansp_title); ?>
							<?php endif; ?>
						</td>
						<td><?php clouansp_admin_list_render_status($clouansp_sub->post_status); ?></td>
						<td class="clouansp-settings-table__secondary"><?php echo esc_html(get_the_date('Y-m-d', $clouansp_sub)); ?></td>
						<td class="clouansp-settings-table__actions">
							<?php
							if ($clouansp_edit_url) {
								clouansp_admin_list_render_edit($clouansp_edit_url, $clouansp_title);
							}
							clouansp_admin_list_render_view($clouansp_sub);
							if ($clouansp_delete_url) {
								clouansp_admin_list_render_action(
									$clouansp_delete_url,
									'dashicons-trash',
									__('Move to trash', 'clouds-and-spaceships'),
									/* translators: %s: title of a story or substory. */
									sprintf(__('Move “%s” to the trash', 'clouds-and-spaceships'), $clouansp_title),
									[
										'danger'  => true,
										'confirm' => __('Move this substory to trash?', 'clouds-and-spaceships'),
									]
								);
							}
							?>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>

		<?php clouansp_admin_list_render_pagination($clouansp_list); ?>
	<?php endif; ?>

</div>
