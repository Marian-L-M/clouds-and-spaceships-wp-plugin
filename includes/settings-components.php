<?php
/**
 * Markup shared by the CNS settings tabs.
 *
 * Every function here prints one component and escapes its own output, so the
 * views stay readable and a component looks the same on each tab. The matching
 * styles are in src/admin-settings/index.scss.
 */

defined('ABSPATH') || exit;

// ── Page header ───────────────────────────────────────────────────────────────

/**
 * A link styled as a button.
 *
 * @param string $url   Target.
 * @param string $label Visible, translated label.
 * @param array  $args  Optional. icon (Dashicon class), class (extra button
 *                      classes, for example "button-primary"), external (true
 *                      opens a new tab and says so to screen readers).
 */
function clouansp_admin_render_button(string $url, string $label, array $args = []): void
{
	$external = ! empty($args['external']);
	?>
	<a
		href="<?php echo esc_url($url); ?>"
		class="button <?php echo esc_attr($args['class'] ?? ''); ?>"
		<?php echo $external ? 'target="_blank" rel="noopener"' : ''; ?>
	>
		<?php if (! empty($args['icon'])) : ?>
			<span class="dashicons <?php echo esc_attr($args['icon']); ?>" aria-hidden="true"></span>
		<?php endif; ?>
		<?php echo esc_html($label); ?>
		<?php if ($external) : ?>
			<span class="screen-reader-text"><?php esc_html_e('(opens in a new tab)', 'clouds-and-spaceships'); ?></span>
		<?php endif; ?>
	</a>
	<?php
}

/**
 * The view a tab is asked to show, or '' for its first one.
 *
 * @param string[] $allowed Names the tab knows.
 */
function clouansp_admin_current_view(array $allowed): string
{
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only: selects what to display.
	$view = sanitize_key(wp_unslash($_GET['view'] ?? ''));
	return in_array($view, $allowed, true) ? $view : '';
}

/**
 * Links between the views of one tab, for example list, trash and settings.
 *
 * @param array $views Each with label, url, current and optionally count.
 */
function clouansp_admin_render_views(array $views): void
{
	?>
	<nav class="clouansp-views" aria-label="<?php esc_attr_e('Views', 'clouds-and-spaceships'); ?>">
		<?php foreach ($views as $view) : ?>
			<a href="<?php echo esc_url($view['url']); ?>" <?php echo $view['current'] ? 'aria-current="page"' : ''; ?>>
				<?php echo esc_html($view['label']); ?>
				<?php if (isset($view['count'])) : ?>
					<span class="clouansp-views__count">(<?php echo esc_html(number_format_i18n($view['count'])); ?>)</span>
				<?php endif; ?>
			</a>
		<?php endforeach; ?>
	</nav>
	<?php
}

/**
 * The success notice after an action. Print it below the page title row, where
 * core's script would move it anyway.
 */
function clouansp_admin_render_success_notice(string $message): void
{
	?>
	<div class="notice notice-success is-dismissible">
		<p><?php echo esc_html($message); ?></p>
	</div>
	<?php
}

// ── Number tiles ──────────────────────────────────────────────────────────────

/**
 * One number tile, for use inside ul.clouansp-stats.
 *
 * @param int    $value Number to show.
 * @param string $label Translated label.
 * @param string $icon  Dashicon class.
 * @param string $tone  Color of the icon disc: green, blue, rose or orange.
 */
function clouansp_admin_render_stat(int $value, string $label, string $icon, string $tone): void
{
	?>
	<li class="clouansp-stat">
		<span class="clouansp-stat__icon clouansp-stat__icon--<?php echo esc_attr($tone); ?> dashicons <?php echo esc_attr($icon); ?>" aria-hidden="true"></span>
		<span class="clouansp-stat__text">
			<span class="clouansp-stat__value"><?php echo esc_html(number_format_i18n($value)); ?></span>
			<span class="clouansp-stat__label"><?php echo esc_html($label); ?></span>
		</span>
	</li>
	<?php
}

// ── Form controls ─────────────────────────────────────────────────────────────

/**
 * A checkbox with its label and help text.
 *
 * It stays a native checkbox: an unchecked box posts nothing, and that is how
 * every save handler reads "off".
 *
 * @param array $args id, name, checked, label, help (optional), toggle
 *                    (false draws a plain checkbox instead of a switch).
 */
function clouansp_admin_render_checkbox(array $args): void
{
	$help_id = ! empty($args['help']) ? $args['id'] . '_help' : '';
	$toggle  = $args['toggle'] ?? true;
	?>
	<div class="clouansp-check<?php echo $toggle ? ' clouansp-check--toggle' : ''; ?>">
		<input
			type="checkbox"
			id="<?php echo esc_attr($args['id']); ?>"
			name="<?php echo esc_attr($args['name']); ?>"
			value="1"
			<?php checked($args['checked']); ?>
			<?php if ($help_id) : ?>
				aria-describedby="<?php echo esc_attr($help_id); ?>"
			<?php endif; ?>
		/>
		<label for="<?php echo esc_attr($args['id']); ?>"><?php echo esc_html($args['label']); ?></label>
		<?php if ($help_id) : ?>
			<p class="clouansp-check__help" id="<?php echo esc_attr($help_id); ?>"><?php echo esc_html($args['help']); ?></p>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * A native color input with its hex value and a "use the default" checkbox.
 *
 * Color inputs cannot be empty. The checkbox disables the input, so the browser
 * leaves it out of the form and the sanitizer stores an empty string.
 *
 * @param array $args id, name, value (stored value, '' = default), fallback
 *                    (color shown while the default applies), default_label,
 *                    preview (optional: the CSS custom property this color sets
 *                    on the .clouansp-preview of its card).
 */
function clouansp_admin_render_color_field(array $args): void
{
	$is_default = '' === $args['value'];
	$value      = $is_default ? $args['fallback'] : $args['value'];
	?>
	<div class="clouansp-color">
		<span class="clouansp-color__box">
			<input
				type="color"
				id="<?php echo esc_attr($args['id']); ?>"
				name="<?php echo esc_attr($args['name']); ?>"
				value="<?php echo esc_attr($value); ?>"
				data-default="<?php echo esc_attr($args['fallback']); ?>"
				<?php if (! empty($args['preview'])) : ?>
					data-preview="<?php echo esc_attr($args['preview']); ?>"
				<?php endif; ?>
				<?php disabled($is_default); ?>
			/>
			<span class="clouansp-color__value" aria-hidden="true" data-default="<?php esc_attr_e('Default', 'clouds-and-spaceships'); ?>"><?php
				echo $is_default ? esc_html__('Default', 'clouds-and-spaceships') : esc_html(strtoupper($value));
			?></span>
		</span>
		<label class="clouansp-color__default">
			<input
				type="checkbox"
				class="clouansp-field-clear"
				data-field="<?php echo esc_attr($args['id']); ?>"
				<?php checked($is_default); ?>
			/>
			<?php echo esc_html($args['default_label']); ?>
		</label>
	</div>
	<?php
}

/**
 * The saved colors as the inline style of a .clouansp-preview. A color on its
 * default is left out, so the stylesheet's fallback shows. The script in
 * src/admin-settings/settings-form.ts keeps the style up to date.
 *
 * @param array<string,string> $colors Hex colors keyed by CSS custom property.
 */
function clouansp_admin_preview_style(array $colors): string
{
	$css = '';
	foreach ($colors as $property => $color) {
		$color = sanitize_hex_color($color);
		if ($color) {
			$css .= $property . ':' . $color . ';';
		}
	}
	return $css;
}

/**
 * Media picker buttons for a setting that stores an attachment ID.
 *
 * @param array $args id (prefix of all element IDs), name, attachment_id,
 *                    title (heading of the media dialog).
 */
function clouansp_admin_render_media_field(array $args): void
{
	$id            = $args['id'];
	$attachment_id = (int) $args['attachment_id'];
	$preview_url   = $attachment_id ? (string) wp_get_attachment_image_url($attachment_id, 'medium') : '';
	?>
	<div class="clouansp-media">
		<input
			type="hidden"
			id="<?php echo esc_attr($id . '_id'); ?>"
			name="<?php echo esc_attr($args['name']); ?>"
			value="<?php echo esc_attr($attachment_id ?: ''); ?>"
		/>
		<img
			id="<?php echo esc_attr($id . '_preview'); ?>"
			class="clouansp-media__preview"
			src="<?php echo esc_url($preview_url); ?>"
			alt=""
			<?php echo $preview_url ? '' : 'style="display:none"'; ?>
		/>
		<button
			type="button"
			id="<?php echo esc_attr($id . '_btn'); ?>"
			class="button clouansp-media-btn"
			data-input="<?php echo esc_attr($id . '_id'); ?>"
			data-preview="<?php echo esc_attr($id . '_preview'); ?>"
			data-remove="<?php echo esc_attr($id . '_remove'); ?>"
			data-title="<?php echo esc_attr($args['title']); ?>"
			data-select-label="<?php esc_attr_e('Select image', 'clouds-and-spaceships'); ?>"
			data-change-label="<?php esc_attr_e('Change image', 'clouds-and-spaceships'); ?>"
		><?php echo $attachment_id ? esc_html__('Change image', 'clouds-and-spaceships') : esc_html__('Select image', 'clouds-and-spaceships'); ?></button>
		<button
			type="button"
			id="<?php echo esc_attr($id . '_remove'); ?>"
			class="button-link button-link-delete clouansp-media-remove-btn"
			data-input="<?php echo esc_attr($id . '_id'); ?>"
			data-preview="<?php echo esc_attr($id . '_preview'); ?>"
			data-picker="<?php echo esc_attr($id . '_btn'); ?>"
			<?php echo $attachment_id ? '' : 'style="display:none"'; ?>
		><?php esc_html_e('Remove', 'clouds-and-spaceships'); ?></button>
	</div>
	<?php
}

/** A warning inside a card, next to the control it is about. */
function clouansp_admin_render_warning(string $text): void
{
	?>
	<p class="clouansp-callout">
		<span class="dashicons dashicons-warning" aria-hidden="true"></span>
		<?php echo esc_html($text); ?>
	</p>
	<?php
}

/**
 * The last row of a settings form. Without JavaScript it is a plain submit
 * button. The script fills in the status and shows "Discard" once something
 * changed.
 *
 * @param string $label Translated label of the button, "Save settings" if empty.
 */
function clouansp_admin_render_save_bar(string $label = ''): void
{
	?>
	<div class="clouansp-save-bar">
		<p
			class="clouansp-save-bar__status"
			role="status"
			data-unsaved="<?php esc_attr_e('You have unsaved changes', 'clouds-and-spaceships'); ?>"
		></p>
		<button type="button" class="button clouansp-button--quiet clouansp-save-bar__discard" hidden>
			<?php esc_html_e('Discard', 'clouds-and-spaceships'); ?>
		</button>
		<?php submit_button($label ?: __('Save settings', 'clouds-and-spaceships'), 'primary', 'submit', false); ?>
	</div>
	<?php
}
