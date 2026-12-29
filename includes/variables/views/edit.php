<?php
/**
 * CNS → Variables: the form for a new or an existing variable.
 *
 * The fields a type does not have are hidden by the stylesheet, see
 * .clouansp-variable-form. They are posted all the same and ignored.
 */
defined('ABSPATH') || exit;

$clouansp_variable = clouansp_variables_requested();
$clouansp_list     = clouansp_variables_read_list(clouansp_variables_list_columns());
$clouansp_back_url = clouansp_admin_list_url($clouansp_list, ['paged' => $clouansp_list['paged'] > 1 ? $clouansp_list['paged'] : null]);
$clouansp_numbers  = clouansp_variables_get_numbers();

$clouansp_fields = [
	'label'       => $clouansp_variable['label'] ?? '',
	'key'         => $clouansp_variable['var_key'] ?? '',
	'type'        => $clouansp_variable['type'] ?? 'number',
	'value'       => $clouansp_variable['value'] ?? '',
	'formula'     => '',
	'decimals'    => (string) ($clouansp_variable['decimals'] ?? ''),
	'thousands'   => $clouansp_variable['thousands'] ?? false,
	'category'    => $clouansp_variable['category'] ?? '',
	'description' => $clouansp_variable['description'] ?? '',
];

if ($clouansp_variable && $clouansp_variable['type'] === 'calculated') {
	// Stored with UUIDs, shown with keys.
	$clouansp_tokens = clouansp_variables_parse_formula($clouansp_variable['formula'], array_flip($clouansp_numbers['keys']));
	$clouansp_fields['formula'] = is_wp_error($clouansp_tokens)
		? $clouansp_variable['formula']
		: clouansp_variables_write_formula($clouansp_tokens, $clouansp_numbers['keys']);
}

// A form that was just rejected keeps what was entered.
$clouansp_entered = clouansp_variables_rejected()['input'];
if ($clouansp_entered) {
	$clouansp_fields = array_filter(array_intersect_key($clouansp_entered, $clouansp_fields), 'is_string')
		+ ['thousands' => false]
		+ $clouansp_fields;
}
?>
<div class="clouansp-settings-page">

	<div class="clouansp-settings-page__header">
		<div>
			<h1><?php $clouansp_variable ? esc_html_e('Edit variable', 'clouds-and-spaceships') : esc_html_e('New variable', 'clouds-and-spaceships'); ?></h1>
		</div>
		<div class="clouansp-settings-page__actions">
			<?php clouansp_admin_render_button($clouansp_back_url, __('Back to the list', 'clouds-and-spaceships'), ['class' => 'clouansp-button--quiet']); ?>
		</div>
	</div>
	<hr class="wp-header-end">
	<?php clouansp_variables_render_errors(); ?>

	<form method="post" class="clouansp-settings-form clouansp-variable-form" autocomplete="off">
		<?php wp_nonce_field('clouansp_variables_save'); ?>
		<input type="hidden" name="clouansp_variables_action" value="save" />
		<input type="hidden" name="id" value="<?php echo esc_attr($clouansp_variable['id'] ?? 0); ?>" />

		<div class="clouansp-settings-card">
			<h2><?php esc_html_e('Variable', 'clouds-and-spaceships'); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="clouansp_variable_label"><?php esc_html_e('Name', 'clouds-and-spaceships'); ?></label></th>
					<td>
						<input type="text" id="clouansp_variable_label" name="variable[label]" value="<?php echo esc_attr($clouansp_fields['label']); ?>" class="large-text" maxlength="200" required />
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="clouansp_variable_key"><?php esc_html_e('Key', 'clouds-and-spaceships'); ?></label></th>
					<td>
						<input type="text" id="clouansp_variable_key" name="variable[key]" value="<?php echo esc_attr($clouansp_fields['key']); ?>" class="large-text code" maxlength="64" aria-describedby="clouansp_variable_key_help" />
						<p class="description" id="clouansp_variable_key_help">
							<?php esc_html_e('The short name for formulas, such as siege_year. Leave it empty to make it from the name.', 'clouds-and-spaceships'); ?>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e('Type', 'clouds-and-spaceships'); ?></th>
					<td>
						<fieldset class="clouansp-variable-form__types">
							<legend class="screen-reader-text"><?php esc_html_e('Type', 'clouds-and-spaceships'); ?></legend>
							<?php foreach (clouansp_variables_type_labels() as $clouansp_type => $clouansp_label) : ?>
								<label>
									<input type="radio" name="variable[type]" value="<?php echo esc_attr($clouansp_type); ?>" <?php checked($clouansp_fields['type'], $clouansp_type); ?> />
									<?php echo esc_html($clouansp_label); ?>
								</label>
							<?php endforeach; ?>
						</fieldset>
					</td>
				</tr>
				<tr class="clouansp-variable-form__value">
					<th scope="row"><label for="clouansp_variable_value"><?php esc_html_e('Value', 'clouds-and-spaceships'); ?></label></th>
					<td>
						<input type="text" id="clouansp_variable_value" name="variable[value]" value="<?php echo esc_attr($clouansp_fields['value']); ?>" class="large-text" aria-describedby="clouansp_variable_value_help" />
						<p class="description" id="clouansp_variable_value_help">
							<?php esc_html_e('Shown exactly as you type it. A number has digits only, with a point for decimals. Use the type Text for dates like “3rd of Frostmoon, 1342”.', 'clouds-and-spaceships'); ?>
						</p>
					</td>
				</tr>
				<tr class="clouansp-variable-form__formula">
					<th scope="row"><label for="clouansp_variable_formula"><?php esc_html_e('Formula', 'clouds-and-spaceships'); ?></label></th>
					<td>
						<input type="text" id="clouansp_variable_formula" name="variable[formula]" value="<?php echo esc_attr($clouansp_fields['formula']); ?>" class="large-text code" placeholder="current_year - birth_year" spellcheck="false" aria-describedby="clouansp_variable_formula_help" />
						<p class="description" id="clouansp_variable_formula_help">
							<?php esc_html_e('Numbers and keys of number variables, with + - * / and parentheses. % is the remainder of a division: 7 % 3 is 1.', 'clouds-and-spaceships'); ?>
						</p>
						<?php if ($clouansp_numbers['keys']) : ?>
							<details class="clouansp-variable-form__keys">
								<summary><?php esc_html_e('Number variables you can use', 'clouds-and-spaceships'); ?></summary>
								<ul>
									<?php foreach ($clouansp_numbers['keys'] as $clouansp_uid => $clouansp_key) : ?>
										<li><code><?php echo esc_html($clouansp_key); ?></code> <?php echo esc_html($clouansp_numbers['values'][$clouansp_uid]); ?></li>
									<?php endforeach; ?>
								</ul>
							</details>
						<?php endif; ?>
					</td>
				</tr>
				<tr class="clouansp-variable-form__formula">
					<th scope="row"><label for="clouansp_variable_decimals"><?php esc_html_e('Decimals', 'clouds-and-spaceships'); ?></label></th>
					<td>
						<input type="number" id="clouansp_variable_decimals" name="variable[decimals]" value="<?php echo esc_attr($clouansp_fields['decimals']); ?>" class="small-text" min="0" max="10" aria-describedby="clouansp_variable_decimals_help" />
						<p class="description" id="clouansp_variable_decimals_help">
							<?php esc_html_e('The result is rounded to this many. Leave it empty to show as many as there are.', 'clouds-and-spaceships'); ?>
						</p>
					</td>
				</tr>
				<tr class="clouansp-variable-form__number">
					<th scope="row"><?php esc_html_e('Format', 'clouds-and-spaceships'); ?></th>
					<td>
						<?php
						clouansp_admin_render_checkbox([
							'id'      => 'clouansp_variable_thousands',
							'name'    => 'variable[thousands]',
							'checked' => (bool) $clouansp_fields['thousands'],
							'label'   => __('Separate thousands', 'clouds-and-spaceships'),
							'help'    => __('Good for populations, wrong for years.', 'clouds-and-spaceships'),
						]);
						?>
					</td>
				</tr>
			</table>
		</div>

		<div class="clouansp-settings-card">
			<h2><?php esc_html_e('For your own overview', 'clouds-and-spaceships'); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="clouansp_variable_category"><?php esc_html_e('Category', 'clouds-and-spaceships'); ?></label></th>
					<td>
						<input type="text" id="clouansp_variable_category" name="variable[category]" value="<?php echo esc_attr($clouansp_fields['category']); ?>" class="large-text" maxlength="100" list="clouansp_variable_categories" />
						<datalist id="clouansp_variable_categories">
							<?php foreach (array_filter(array_map('strval', array_keys(clouansp_variables_count_by('category'))), 'strlen') as $clouansp_category) : ?>
								<option value="<?php echo esc_attr($clouansp_category); ?>"></option>
							<?php endforeach; ?>
						</datalist>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="clouansp_variable_description"><?php esc_html_e('Description', 'clouds-and-spaceships'); ?></label></th>
					<td>
						<textarea id="clouansp_variable_description" name="variable[description]" rows="3" class="large-text" aria-describedby="clouansp_variable_description_help"><?php echo esc_textarea($clouansp_fields['description']); ?></textarea>
						<p class="description" id="clouansp_variable_description_help">
							<?php esc_html_e('Shown here and in the editor, never to your visitors.', 'clouds-and-spaceships'); ?>
						</p>
					</td>
				</tr>
			</table>
		</div>

		<?php clouansp_admin_render_save_bar(__('Save variable', 'clouds-and-spaceships')); ?>
	</form>

	<?php
	if ($clouansp_variable) {
		include __DIR__ . '/usage.php';
	}
	?>

</div>
