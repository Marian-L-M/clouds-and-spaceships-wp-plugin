<?php
/**
 * Where a variable is used: a card on its edit and its delete page.
 *
 * @var array $clouansp_variable The variable.
 */
defined('ABSPATH') || exit;

// One more than is shown, to know whether there are more.
$clouansp_limit = 50;
$clouansp_posts = clouansp_variables_get_posts($clouansp_variable['uid'], $clouansp_limit + 1);
$clouansp_more  = count($clouansp_posts) > $clouansp_limit;
$clouansp_posts = array_slice($clouansp_posts, 0, $clouansp_limit);
$clouansp_users = clouansp_variables_get_dependents($clouansp_variable['uid']);
?>
<div class="clouansp-settings-card">
	<h2><?php esc_html_e('Used in', 'clouds-and-spaceships'); ?></h2>
	<?php if (! $clouansp_posts && ! $clouansp_users) : ?>
		<p><?php esc_html_e('Nothing uses this variable yet.', 'clouds-and-spaceships'); ?></p>
	<?php else : ?>
		<ul class="clouansp-variable-usage">
			<?php foreach ($clouansp_users as $clouansp_id => $clouansp_label) : ?>
				<li>
					<a href="<?php echo esc_url(add_query_arg(['page' => CLOUANSP_VARIABLES_PAGE, 'view' => 'edit', 'variable' => $clouansp_id], admin_url('admin.php'))); ?>"><?php echo esc_html($clouansp_label); ?></a>
					<span class="clouansp-text-muted"><?php esc_html_e('Calculated variable', 'clouds-and-spaceships'); ?></span>
				</li>
			<?php endforeach; ?>
			<?php
			foreach ($clouansp_posts as $clouansp_post) :
				// Empty for users who may not edit this post.
				$clouansp_url = (string) get_edit_post_link($clouansp_post, 'raw');
				?>
				<li>
					<?php if ($clouansp_url) : ?>
						<a href="<?php echo esc_url($clouansp_url); ?>"><?php echo esc_html(clouansp_admin_list_title($clouansp_post)); ?></a>
					<?php else : ?>
						<?php echo esc_html(clouansp_admin_list_title($clouansp_post)); ?>
					<?php endif; ?>
					<span class="clouansp-text-muted"><?php echo esc_html(get_post_type_object($clouansp_post->post_type)->labels->singular_name ?? $clouansp_post->post_type); ?></span>
				</li>
			<?php endforeach; ?>
		</ul>
		<?php if ($clouansp_more) : ?>
			<p><?php esc_html_e('… and more.', 'clouds-and-spaceships'); ?></p>
		<?php endif; ?>
	<?php endif; ?>
</div>
