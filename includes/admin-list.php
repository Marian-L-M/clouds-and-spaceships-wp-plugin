<?php
/**
 * The list tables on the CNS settings page: Maps, Stories and Substories.
 *
 * All three show the same toolbar, table cells, empty state and pagination.
 * They are plain links and GET forms, so they work without JavaScript.
 */

defined('ABSPATH') || exit;

/** Choices of the "Items per page" select. The second one is the default. */
const CLOUANSP_ADMIN_LIST_PER_PAGE = [10, 20, 50, 100];

/** Statuses a list shows outside the trash, in the order of its filter. */
const CLOUANSP_ADMIN_LIST_STATUSES = ['publish', 'draft', 'private'];

/** Set once by a redirect after an action. No link of a list repeats them. */
const CLOUANSP_ADMIN_LIST_FLAGS = ['trashed', 'restored', 'deleted', 'settings-saved'];

// ── What the reader asked for ─────────────────────────────────────────────────

/**
 * Read search, sorting, filters and paging of a list from the URL.
 *
 * The result is what every other function here takes as $list. It only holds
 * allowed values: anything else falls back to the default, which is date,
 * newest first, without filters.
 *
 * @param string $page    Admin page slug of the list.
 * @param array  $filters Filters this list offers: parameter name => allowed
 *                        values, or 'post' for a post ID or "none".
 * @param array  $view    Fixed parameters of the current view, for example
 *                        ['status' => 'trash'].
 * @return array page, view, search, per_page, paged, orderby, order and
 *               filters (only the active ones, name => value).
 */
function clouansp_admin_list_read_request(string $page, array $filters = [], array $view = []): array
{
	// Read-only: these values choose which rows to show, as in core's lists.
	// phpcs:disable WordPress.Security.NonceVerification.Recommended
	$per_page = absint(wp_unslash($_GET['per_page'] ?? 0));
	$orderby  = sanitize_key(wp_unslash($_GET['orderby'] ?? ''));
	$orderby  = in_array($orderby, ['title', 'date'], true) ? $orderby : 'date';
	$order    = sanitize_key(wp_unslash($_GET['order'] ?? ''));

	$active = [];
	foreach ($filters as $name => $allowed) {
		$value = sanitize_key(wp_unslash($_GET[$name] ?? ''));
		if ($allowed === 'post') {
			$value = $value === 'none' ? $value : (string) absint($value);
			$valid = $value !== '0';
		} else {
			$valid = in_array($value, $allowed, true);
		}
		if ($valid) {
			$active[$name] = $value;
		}
	}

	return [
		'page'     => $page,
		'view'     => $view,
		'search'   => sanitize_text_field(wp_unslash($_GET['s'] ?? '')),
		'per_page' => in_array($per_page, CLOUANSP_ADMIN_LIST_PER_PAGE, true) ? $per_page : CLOUANSP_ADMIN_LIST_PER_PAGE[1],
		'paged'    => max(1, absint(wp_unslash($_GET['paged'] ?? 1))),
		'orderby'  => $orderby,
		'order'    => in_array($order, ['asc', 'desc'], true) ? $order : clouansp_admin_list_first_order($orderby),
		'filters'  => $active,
	];
	// phpcs:enable WordPress.Security.NonceVerification.Recommended
}

/** Direction of the first click on a column: A to Z, or newest first. */
function clouansp_admin_list_first_order(string $orderby): string
{
	return $orderby === 'title' ? 'asc' : 'desc';
}

/** Whether a search or filter hides part of the list. */
function clouansp_admin_list_is_narrowed(array $list): bool
{
	return ($list['search'] ?? '') !== '' || ! empty($list['filters']);
}

/**
 * Keep the page number inside the result. A bookmark, or a search that shrank
 * the list, would otherwise show an empty table while matches sit on earlier
 * pages.
 */
function clouansp_admin_list_clamp_page(array $list, int $total): array
{
	$list['total_pages'] = (int) ceil($total / $list['per_page']);
	$list['paged']       = max(1, min($list['paged'], $list['total_pages']));
	return $list;
}

/**
 * The part of a WP_Query every list shares: sorting and the status filter.
 *
 * The ID breaks ties. Without it, rows with the same title or date could
 * change places between two pages.
 */
function clouansp_admin_list_query_args(array $list): array
{
	$order = ($list['order'] ?? 'desc') === 'asc' ? 'ASC' : 'DESC';
	$args  = ['orderby' => [($list['orderby'] ?? 'date') => $order, 'ID' => $order]];

	if (isset($list['filters']['post_status'])) {
		$args['post_status'] = [$list['filters']['post_status']];
	}

	return $args;
}

/**
 * The parameters that lead to the current list. Defaults are left out, the page
 * number always is: a changed list starts on page one.
 *
 * @param array $changes Parameters to set, or null to drop one.
 */
function clouansp_admin_list_url_args(array $list, array $changes = []): array
{
	$args = ['page' => $list['page']] + $list['view'];

	if ($list['search'] !== '') {
		$args['s'] = $list['search'];
	}
	if ($list['per_page'] !== CLOUANSP_ADMIN_LIST_PER_PAGE[1]) {
		$args['per_page'] = $list['per_page'];
	}
	if ($list['orderby'] !== 'date' || $list['order'] !== 'desc') {
		$args['orderby'] = $list['orderby'];
		$args['order']   = $list['order'];
	}

	return array_filter(
		array_merge($args, $list['filters'], $changes),
		static fn($value): bool => $value !== null
	);
}

/** The address for clouansp_admin_list_url_args(). */
function clouansp_admin_list_url(array $list, array $changes = []): string
{
	return admin_url('admin.php?' . http_build_query(clouansp_admin_list_url_args($list, $changes), '', '&'));
}

/**
 * Address of a row action. It carries the current list along, so the handler
 * can lead back to the same view, order, filters and page. The caller adds the
 * nonce.
 *
 * @param string $action Action name.
 * @param string $id_key Parameter of the post ID.
 */
function clouansp_admin_list_action_url(array $list, string $action, string $id_key, int $post_id): string
{
	return clouansp_admin_list_url($list, [
		'paged'  => $list['paged'] > 1 ? $list['paged'] : null,
		'action' => $action,
		$id_key  => $post_id,
	]);
}

/**
 * Where a row action leads back to. $list is read again from the request, so
 * the address is rebuilt from allowed values and not from the referrer.
 *
 * @param string $flag One of CLOUANSP_ADMIN_LIST_FLAGS, selects the notice.
 */
function clouansp_admin_list_return_url(array $list, string $flag): string
{
	return clouansp_admin_list_url($list, [
		'paged' => $list['paged'] > 1 ? $list['paged'] : null,
		$flag   => '1',
	]);
}

// ── Toolbar ───────────────────────────────────────────────────────────────────

/**
 * Search field, active filters, result count and items per page.
 *
 * It is one form, so each control keeps the other's value; sorting and filters
 * ride along as hidden fields. Enter submits the search and the select submits
 * on change; without JavaScript the select needs the button.
 *
 * @param array  $list    From clouansp_admin_list_read_request().
 * @param array  $columns Filter definitions, see clouansp_admin_list_render_filter_header().
 * @param string $label   Label of the search field.
 * @param string $count   Translated result count.
 */
function clouansp_admin_list_render_toolbar(array $list, array $columns, string $label, string $count): void
{
	$hidden = clouansp_admin_list_url_args($list, ['s' => null, 'per_page' => null]);
	?>
	<form method="get" class="clouansp-list-toolbar">
		<?php foreach ($hidden as $name => $value) : ?>
			<input type="hidden" name="<?php echo esc_attr($name); ?>" value="<?php echo esc_attr($value); ?>" />
		<?php endforeach; ?>

		<span class="clouansp-list-toolbar__search">
			<span class="dashicons dashicons-search" aria-hidden="true"></span>
			<label class="screen-reader-text" for="clouansp-list-search"><?php echo esc_html($label); ?></label>
			<input
				type="search"
				id="clouansp-list-search"
				name="s"
				value="<?php echo esc_attr($list['search']); ?>"
				placeholder="<?php echo esc_attr($label); ?>"
			/>
		</span>
		<?php if ($list['search'] !== '') : ?>
			<a class="clouansp-list-toolbar__clear" href="<?php echo esc_url(clouansp_admin_list_url($list, ['s' => null])); ?>">
				<?php esc_html_e('Clear search', 'clouds-and-spaceships'); ?>
			</a>
		<?php endif; ?>
		<?php
		foreach ($list['filters'] as $name => $value) {
			clouansp_admin_list_render_chip($list, $name, $columns[$name], $value);
		}
		?>

		<span class="clouansp-list-toolbar__count"><?php echo esc_html($count); ?></span>
		<span class="clouansp-list-toolbar__per-page">
			<label for="clouansp-list-per-page"><?php esc_html_e('Items per page', 'clouds-and-spaceships'); ?></label>
			<select name="per_page" id="clouansp-list-per-page" data-autosubmit>
				<?php foreach (CLOUANSP_ADMIN_LIST_PER_PAGE as $option) : ?>
					<option value="<?php echo esc_attr($option); ?>" <?php selected($list['per_page'], $option); ?>>
						<?php echo esc_html($option); ?>
					</option>
				<?php endforeach; ?>
			</select>
		</span>
		<noscript>
			<button type="submit" class="button"><?php esc_html_e('Apply', 'clouds-and-spaceships'); ?></button>
		</noscript>
	</form>
	<?php
}

/** One active filter, as a link that removes it. */
function clouansp_admin_list_render_chip(array $list, string $name, array $column, string $value): void
{
	$text = sprintf(
		/* translators: %1$s: column name, %2$s: chosen value. Example: "Status: Draft". */
		__('%1$s: %2$s', 'clouds-and-spaceships'),
		$column['label'],
		$column['options'][$value]['label'] ?? $value
	);
	?>
	<a class="clouansp-chip" href="<?php echo esc_url(clouansp_admin_list_url($list, [$name => null])); ?>">
		<span class="screen-reader-text"><?php esc_html_e('Remove filter:', 'clouds-and-spaceships'); ?></span>
		<?php echo esc_html($text); ?>
		<span class="dashicons dashicons-no-alt" aria-hidden="true"></span>
	</a>
	<?php
}

// ── Table head ────────────────────────────────────────────────────────────────

/**
 * A column head that sorts the list. Clicking the sorted column again reverses
 * the order.
 */
function clouansp_admin_list_render_sort_header(array $list, string $orderby, string $label, string $class_name = ''): void
{
	$is_sorted = $list['orderby'] === $orderby;
	$order     = $is_sorted
		? ($list['order'] === 'asc' ? 'desc' : 'asc')
		: clouansp_admin_list_first_order($orderby);
	?>
	<th
		scope="col"
		class="clouansp-sort <?php echo esc_attr($class_name); ?>"
		<?php if ($is_sorted) : ?>
			aria-sort="<?php echo $list['order'] === 'asc' ? 'ascending' : 'descending'; ?>"
		<?php endif; ?>
	>
		<a href="<?php echo esc_url(clouansp_admin_list_url($list, ['orderby' => $orderby, 'order' => $order])); ?>">
			<?php echo esc_html($label); ?>
			<span class="clouansp-sort__arrows" aria-hidden="true"></span>
		</a>
	</th>
	<?php
}

/**
 * A column head with a filter menu: plain links in a <details>, so it works
 * without JavaScript.
 *
 * @param array  $list       From clouansp_admin_list_read_request().
 * @param string $name       Query parameter.
 * @param array  $column     label (of the column) and options: value => label
 *                           and count. The value '' stands for "no filter".
 * @param string $class_name Classes of the cell.
 */
function clouansp_admin_list_render_filter_header(array $list, string $name, array $column, string $class_name = ''): void
{
	$current = $list['filters'][$name] ?? '';
	?>
	<th scope="col" class="clouansp-filter <?php echo esc_attr($class_name); ?>">
		<details class="clouansp-menu">
			<summary>
				<span class="screen-reader-text"><?php esc_html_e('Filter by', 'clouds-and-spaceships'); ?></span>
				<?php echo esc_html($column['label']); ?>
				<?php if ($current !== '') : ?>
					<span class="clouansp-filter__dot"></span>
					<span class="screen-reader-text"><?php esc_html_e('(filter active)', 'clouds-and-spaceships'); ?></span>
				<?php endif; ?>
				<span class="dashicons dashicons-arrow-down-alt2" aria-hidden="true"></span>
			</summary>
			<ul class="clouansp-menu__panel clouansp-filter__options">
				<?php
				foreach ($column['options'] as $value => $option) :
					// PHP turns numeric keys into integers.
					$value      = (string) $value;
					$is_current = $value === $current;
					$url        = clouansp_admin_list_url($list, [$name => $value === '' ? null : $value]);
					?>
					<li>
						<a class="clouansp-menu__item" href="<?php echo esc_url($url); ?>" <?php echo $is_current ? 'aria-current="true"' : ''; ?>>
							<span class="dashicons <?php echo $is_current ? 'dashicons-yes' : ''; ?>" aria-hidden="true"></span>
							<span class="clouansp-filter__label"><?php echo esc_html($option['label']); ?></span>
							<span class="clouansp-filter__count"><?php echo esc_html(number_format_i18n($option['count'])); ?></span>
						</a>
					</li>
				<?php endforeach; ?>
			</ul>
		</details>
	</th>
	<?php
}

/** The Status filter of a post type. The counts describe the whole list. */
function clouansp_admin_list_status_column(string $post_type): array
{
	$counts  = wp_count_posts($post_type);
	$labels  = clouansp_admin_list_status_labels();
	$options = ['' => ['label' => __('All statuses', 'clouds-and-spaceships'), 'count' => 0]];

	foreach (CLOUANSP_ADMIN_LIST_STATUSES as $status) {
		$options[$status]     = ['label' => $labels[$status], 'count' => (int) $counts->$status];
		$options['']['count'] += (int) $counts->$status;
	}

	return ['label' => __('Status', 'clouds-and-spaceships'), 'options' => $options];
}

// ── Table cells ───────────────────────────────────────────────────────────────

/** The post title, or a stand-in for posts without one. */
function clouansp_admin_list_title(WP_Post $post): string
{
	return $post->post_title !== '' ? $post->post_title : __('(no title)', 'clouds-and-spaceships');
}

/**
 * Thumbnail, or a placeholder with an image icon.
 *
 * The picture repeats the title link next to it, so it is hidden from screen
 * readers and skipped by the Tab key.
 *
 * @param int    $attachment_id Image, or 0.
 * @param string $url           Link target, or '' for no link.
 */
function clouansp_admin_list_render_thumbnail(int $attachment_id, string $url = ''): void
{
	$image_url = $attachment_id ? wp_get_attachment_image_url($attachment_id, 'thumbnail') : '';
	?>
	<td class="clouansp-settings-table__thumb">
		<?php if ($url) : ?>
			<a href="<?php echo esc_url($url); ?>" tabindex="-1" aria-hidden="true">
		<?php endif; ?>
		<?php if ($image_url) : ?>
			<img src="<?php echo esc_url($image_url); ?>" alt="" width="48" height="48" loading="lazy" />
		<?php else : ?>
			<span class="clouansp-thumb-placeholder dashicons dashicons-format-image" aria-hidden="true"></span>
		<?php endif; ?>
		<?php if ($url) : ?>
			</a>
		<?php endif; ?>
	</td>
	<?php
}

/** Translated names of the post statuses a CNS list can show. */
function clouansp_admin_list_status_labels(): array
{
	return [
		'publish' => __('Published', 'clouds-and-spaceships'),
		'draft'   => __('Draft', 'clouds-and-spaceships'),
		'private' => __('Private', 'clouds-and-spaceships'),
		'trash'   => __('Trash', 'clouds-and-spaceships'),
	];
}

/** Post status as a badge. */
function clouansp_admin_list_render_status(string $status): void
{
	?>
	<span class="clouansp-badge clouansp-badge--<?php echo esc_attr($status); ?>">
		<?php echo esc_html(clouansp_admin_list_status_labels()[$status] ?? ucfirst($status)); ?>
	</span>
	<?php
}

/**
 * One icon link in the Actions column.
 *
 * @param string $url   Target. Links that change something carry their nonce.
 * @param string $icon  Dashicon class.
 * @param string $label Tooltip, for example "Edit".
 * @param string $name  What screen readers hear: the action with the item title.
 * @param array  $args  Optional. confirm (question to ask first), external
 *                      (opens a new tab), danger (red).
 */
function clouansp_admin_list_render_action(string $url, string $icon, string $label, string $name, array $args = []): void
{
	?>
	<a
		href="<?php echo esc_url($url); ?>"
		class="clouansp-icon-link<?php echo empty($args['danger']) ? '' : ' clouansp-icon-link--danger'; ?>"
		title="<?php echo esc_attr($label); ?>"
		<?php if (! empty($args['external'])) : ?>
			target="_blank" rel="noopener"
		<?php endif; ?>
		<?php if (! empty($args['confirm'])) : ?>
			data-confirm="<?php echo esc_attr($args['confirm']); ?>"
		<?php endif; ?>
	>
		<span class="dashicons <?php echo esc_attr($icon); ?>" aria-hidden="true"></span>
		<span class="screen-reader-text">
			<?php echo esc_html($name); ?>
			<?php
			if (! empty($args['external'])) {
				esc_html_e('(opens in a new tab)', 'clouds-and-spaceships');
			}
			?>
		</span>
	</a>
	<?php
}

/** The Edit link of a row. */
function clouansp_admin_list_render_edit(string $url, string $title): void
{
	/* translators: %s: title of a map, story or substory. */
	$name = sprintf(__('Edit “%s”', 'clouds-and-spaceships'), $title);
	clouansp_admin_list_render_action($url, 'dashicons-edit', __('Edit', 'clouds-and-spaceships'), $name);
}

/** The View link of a row, for posts that have a public address. */
function clouansp_admin_list_render_view(WP_Post $post): void
{
	if (! in_array($post->post_status, ['publish', 'private'], true)) {
		return;
	}
	/* translators: %s: title of a map, story or substory. */
	$name = sprintf(__('View “%s”', 'clouds-and-spaceships'), clouansp_admin_list_title($post));
	clouansp_admin_list_render_action(
		get_permalink($post),
		'dashicons-external',
		__('View', 'clouds-and-spaceships'),
		$name,
		['external' => true]
	);
}

// ── Below the table ───────────────────────────────────────────────────────────

/**
 * What a list shows instead of an empty table.
 *
 * @param array $args icon (Dashicon class), title, text, and optionally url and
 *                    button for the one primary action.
 */
function clouansp_admin_list_render_empty(array $args): void
{
	?>
	<div class="clouansp-empty-state">
		<span class="clouansp-empty-state__icon dashicons <?php echo esc_attr($args['icon']); ?>" aria-hidden="true"></span>
		<h2><?php echo esc_html($args['title']); ?></h2>
		<p><?php echo esc_html($args['text']); ?></p>
		<?php
		if (! empty($args['url'])) {
			clouansp_admin_render_button($args['url'], $args['button'], $args['button_args'] ?? [
				'icon'  => 'dashicons-plus-alt2',
				'class' => 'button-primary',
			]);
		}
		?>
	</div>
	<?php
}

/**
 * Table row for a search or filter without results. The table head stays, so
 * another filter is one click away.
 *
 * @param array  $list    From clouansp_admin_list_read_request().
 * @param string $title   For example "No matching maps".
 * @param int    $columns Number of columns to span.
 */
function clouansp_admin_list_render_no_match(array $list, string $title, int $columns): void
{
	$reset = array_fill_keys(array_keys($list['filters']), null) + ['s' => null];
	if (! $list['filters']) {
		$button = __('Clear search', 'clouds-and-spaceships');
	} elseif ($list['search'] === '') {
		$button = __('Clear filters', 'clouds-and-spaceships');
	} else {
		$button = __('Clear search and filters', 'clouds-and-spaceships');
	}
	?>
	<tr>
		<td colspan="<?php echo esc_attr($columns); ?>" class="clouansp-settings-table__none">
			<?php
			clouansp_admin_list_render_empty([
				'icon'        => 'dashicons-search',
				'title'       => $title,
				'text'        => __('Nothing in this list fits the current search and filters.', 'clouds-and-spaceships'),
				'url'         => clouansp_admin_list_url($list, $reset),
				'button'      => $button,
				'button_args' => [],
			]);
			?>
		</td>
	</tr>
	<?php
}

/** Page links, in core's own markup. */
function clouansp_admin_list_render_pagination(array $list): void
{
	if ($list['total_pages'] < 2) {
		return;
	}

	// Core also copies the parameters of the current address, so a page opened
	// right after an action would repeat its notice on every page link.
	$drop_flags = static fn(string $link): string => remove_query_arg(CLOUANSP_ADMIN_LIST_FLAGS, $link);
	add_filter('paginate_links', $drop_flags);
	$links = paginate_links([
		'base'      => clouansp_admin_list_url($list) . '&paged=%#%',
		'format'    => '',
		'current'   => $list['paged'],
		'total'     => $list['total_pages'],
		'prev_text' => '<span aria-hidden="true">&laquo;</span><span class="screen-reader-text">' . __('Previous page', 'clouds-and-spaceships') . '</span>',
		'next_text' => '<span aria-hidden="true">&raquo;</span><span class="screen-reader-text">' . __('Next page', 'clouds-and-spaceships') . '</span>',
	]);
	remove_filter('paginate_links', $drop_flags);
	?>
	<nav class="clouansp-pagination" aria-label="<?php esc_attr_e('Pages', 'clouds-and-spaceships'); ?>">
		<?php echo wp_kses_post($links); ?>
	</nav>
	<?php
}
