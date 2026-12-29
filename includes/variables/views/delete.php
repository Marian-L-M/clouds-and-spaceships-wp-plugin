<?php
/**
 * CNS → Variables: asks before a variable is deleted and shows what uses it.
 */
defined('ABSPATH') || exit;

$clouansp_variable = clouansp_variables_requested();
$clouansp_list     = clouansp_variables_read_list(clouansp_variables_list_columns());
$clouansp_back_url = clouansp_admin_list_url($clouansp_list, ['paged' => $clouansp_list['paged'] > 1 ? $clouansp_list['paged'] : null]);
$clouansp_blocked  = $clouansp_variable && clouansp_variables_get_dependents($clouansp_variable['uid']);
?>
<div class="clouansp-settings-page">

	<div class="clouansp-settings-page__header">
		<div>
			<h1>
				<?php
				echo $clouansp_variable
					/* translators: %s: name of a variable. */
					? esc_html(sprintf(__('Delete “%s”?', 'clouds-and-spaceships'), $clouansp_variable['label']))
					: esc_html__('This variable does not exist anymore.', 'clouds-and-spaceships');
				?>
			</h1>
			<?php if ($clouansp_variable) : ?>
				<p class="clouansp-settings-page__intro">
					<?php
					$clouansp_blocked
						? esc_html_e('Calculated variables need this number. Change their formulas first, then you can delete it.', 'clouds-and-spaceships')
						: esc_html_e('Articles keep the value they were last saved with, as normal text. This cannot be undone.', 'clouds-and-spaceships');
					?>
				</p>
			<?php endif; ?>
		</div>
	</div>
	<hr class="wp-header-end">
	<?php
	clouansp_variables_render_errors();
	if ($clouansp_variable) {
		include __DIR__ . '/usage.php';
	}
	?>

	<form method="post" class="clouansp-button-row">
		<?php if ($clouansp_variable && ! $clouansp_blocked) : ?>
			<?php wp_nonce_field('clouansp_variables_delete'); ?>
			<input type="hidden" name="clouansp_variables_action" value="delete" />
			<input type="hidden" name="id" value="<?php echo esc_attr($clouansp_variable['id']); ?>" />
			<button type="submit" class="button clouansp-button--danger"><?php esc_html_e('Delete variable', 'clouds-and-spaceships'); ?></button>
		<?php endif; ?>
		<?php clouansp_admin_render_button($clouansp_back_url, __('Back to the list', 'clouds-and-spaceships')); ?>
	</form>

</div>
