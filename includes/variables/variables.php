<?php

defined('ABSPATH') || exit;

/**
 * Data variables: names, dates and numbers that are kept in one place and shown
 * in any number of posts.
 *
 * This file reads, saves and deletes them. See database.php for the table,
 * formula.php for calculated variables, content.php for how they get into a
 * page, and admin.php for the CNS → Variables tab.
 *
 * Texts are stored as plain text, not as HTML, so every output escapes them.
 */

/**
 * Direct database access notice.
 *
 * The table has no WordPress API. What pages read goes through the object cache
 * in clouansp_variables_get_values(); everything else serves the admin screens,
 * which have to show the current state.
 */
// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

const CLOUANSP_VARIABLES_TYPES = ['number', 'text', 'calculated'];

/** Object cache group, and the "last changed" key every write renews. */
const CLOUANSP_VARIABLES_CACHE = 'clouansp_variables';

function clouansp_variables_type_labels(): array {
	return [
		'number'     => __('Number', 'clouds-and-spaceships'),
		'text'       => __('Text', 'clouds-and-spaceships'),
		'calculated' => __('Calculated', 'clouds-and-spaceships'),
	];
}

// ── Reading ───────────────────────────────────────────────────────────────────

/** A variable by row ID (int) or UUID (string), or null. */
function clouansp_variables_get(int|string $id): ?array {
	global $wpdb;

	$row = is_int($id)
		? $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}clouansp_variables WHERE id = %d", $id), ARRAY_A)
		: $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}clouansp_variables WHERE uid = %s", $id), ARRAY_A);

	return $row ? clouansp_variables_row($row) : null;
}

/** A table row with its real types; wpdb returns strings. */
function clouansp_variables_row(array $row): array {
	return [
		'id'        => (int) $row['id'],
		'decimals'  => $row['decimals'] === null ? null : (int) $row['decimals'],
		'thousands' => (bool) $row['thousands'],
	] + $row;
}

/**
 * The number variables a formula can use.
 *
 * @return array{keys: array<string, string>, values: array<string, string>} Both by UUID.
 */
function clouansp_variables_get_numbers(): array {
	global $wpdb;

	$rows = $wpdb->get_results("SELECT uid, var_key, value FROM {$wpdb->prefix}clouansp_variables WHERE type = 'number' ORDER BY var_key", ARRAY_A) ?: [];
	return ['keys' => array_column($rows, 'var_key', 'uid'), 'values' => array_column($rows, 'value', 'uid')];
}

/**
 * What to show for each of these variables. Unknown ones and those without a
 * result are left out. Costs one query, or none with a persistent object cache.
 *
 * @param string[] $uids
 * @return array<string, string> Plain text by UUID.
 */
function clouansp_variables_get_texts(array $uids): array {
	global $wpdb;

	$uids   = array_values(array_unique($uids));
	$salt   = wp_cache_get_last_changed(CLOUANSP_VARIABLES_CACHE);
	$cached = wp_cache_get_multiple(array_map(static fn(string $uid): string => "{$uid}:{$salt}", $uids), CLOUANSP_VARIABLES_CACHE);

	$rows    = [];
	$missing = [];
	foreach ($uids as $uid) {
		$row = $cached["{$uid}:{$salt}"] ?? false;
		if (is_array($row)) {
			$rows[$uid] = $row;
		} else {
			$missing[] = $uid;
		}
	}

	if ($missing) {
		$placeholders = implode(',', array_fill(0, count($missing), '%s'));
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- $placeholders only holds %s.
		$found = $wpdb->get_results($wpdb->prepare("SELECT uid, type, value, thousands FROM {$wpdb->prefix}clouansp_variables WHERE uid IN ({$placeholders})", $missing), ARRAY_A) ?: [];
		$found = array_column($found, null, 'uid');
		foreach ($missing as $uid) {
			// Deleted variables are remembered too, as an empty value.
			$rows[$uid] = $found[$uid] ?? ['type' => 'text', 'value' => '', 'thousands' => 0];
			wp_cache_set("{$uid}:{$salt}", $rows[$uid], CLOUANSP_VARIABLES_CACHE, DAY_IN_SECONDS);
		}
	}

	return array_filter(array_map('clouansp_variables_text', $rows), static fn(string $text): bool => $text !== '');
}

/**
 * What readers see of a variable, as plain text: the value as it was typed, or
 * with the site's own separators if that is turned on.
 */
function clouansp_variables_text(array $variable): string {
	global $wp_locale;

	$value = (string) $variable['value'];
	if ($value === '' || $variable['type'] === 'text' || ! $variable['thousands']) {
		return $value;
	}

	// Works on the digits instead of number_format(), which rounds long numbers.
	[$whole, $decimals] = explode('.', $value, 2) + [1 => ''];
	$separator = $wp_locale ? $wp_locale->number_format['thousands_sep'] : ',';
	$point     = $wp_locale ? $wp_locale->number_format['decimal_point'] : '.';
	$text      = implode($separator, array_map('strrev', array_reverse(str_split(strrev(ltrim($whole, '-')), 3))));

	// Some languages use "&nbsp;" as separator.
	return ($whole[0] === '-' ? '-' : '') . html_entity_decode($text . ($decimals !== '' ? $point . $decimals : ''), ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

// ── Lists ─────────────────────────────────────────────────────────────────────

/**
 * Query the same filtered set for the page and its total.
 *
 * @param array $filters Optional type and category. An empty category means uncategorized.
 * @param array|null $page Sort and pagination settings, or null to count all matches.
 */
function clouansp_variables_query(string $search, array $filters, ?array $page): array|int {
	global $wpdb;

	$from = $wpdb->prepare('FROM %i WHERE 1 = 1', $wpdb->prefix . 'clouansp_variables');
	if ($search !== '') {
		$like  = '%' . $wpdb->esc_like($search) . '%';
		$from .= $wpdb->prepare(' AND (label LIKE %s OR var_key LIKE %s OR value LIKE %s OR category LIKE %s OR description LIKE %s)', $like, $like, $like, $like, $like);
	}
	foreach (array_intersect_key($filters, ['type' => 1, 'category' => 1]) as $column => $value) {
		$from .= $wpdb->prepare(' AND %i = %s', $column, $value);
	}

	if ($page === null) {
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Each part of $from is prepared above.
		return (int) $wpdb->get_var("SELECT COUNT(*) {$from}");
	}

	$orderby = $page['orderby'] === 'label' ? 'label' : 'updated_at';
	$order   = $page['order'] === 'ASC' ? 'ASC' : 'DESC';
	$sort    = sanitize_sql_orderby("{$orderby} {$order}, id {$order}");
	$limit   = $wpdb->prepare('LIMIT %d OFFSET %d', $page['limit'], $page['offset']);
	// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $from and $limit are prepared and $sort is allowlisted and sanitized.
	$rows = $wpdb->get_results("SELECT * {$from} ORDER BY {$sort} {$limit}", ARRAY_A) ?: [];
	return array_map('clouansp_variables_row', $rows);
}

/**
 * @param string $orderby label or updated_at. The ID breaks ties, so no row
 *                        changes places between two pages.
 * @return array[]
 */
function clouansp_variables_find(string $search, array $filters, string $orderby, string $order, int $limit, int $offset): array {
	return clouansp_variables_query($search, $filters, compact('orderby', 'order', 'limit', 'offset'));
}

function clouansp_variables_count(string $search = '', array $filters = []): int {
	return clouansp_variables_query($search, $filters, null);
}

/**
 * How many variables each type or category has.
 *
 * @param string $column type or category.
 * @return array<string, int>
 */
function clouansp_variables_count_by(string $column): array {
	global $wpdb;

	$column = $column === 'type' ? 'type' : 'category';
	$rows   = $wpdb->get_results($wpdb->prepare(
		"SELECT %i AS name, COUNT(*) AS amount FROM {$wpdb->prefix}clouansp_variables GROUP BY %i ORDER BY %i",
		$column, $column, $column
	), ARRAY_A) ?: [];
	return array_map('intval', array_column($rows, 'amount', 'name'));
}

// ── Saving ────────────────────────────────────────────────────────────────────

/** Input as plain text: without tags, and "<" as "<" instead of "&lt;". */
function clouansp_variables_clean_text($text, bool $multiline = false): string {
	$text = is_scalar($text) ? (string) $text : '';
	return trim(clouansp_map_suite_plain_text($multiline ? sanitize_textarea_field($text) : sanitize_text_field($text)));
}

/** A text as a key: lowercase letters, digits and underscores, or ''. */
function clouansp_variables_clean_key(string $text): string {
	$key = trim((string) preg_replace('/[^a-z0-9]+/', '_', strtolower(remove_accents($text))), '_');
	// Formulas could not tell a key like 2nd_age from a number.
	return rtrim(substr(ctype_digit($key[0] ?? '') ? 'n_' . $key : $key, 0, 64), '_');
}

/**
 * Creates or updates a variable and updates every result that depends on it.
 *
 * @param array $data label, key, type, value, formula, decimals, thousands,
 *                    category, description. Missing ones are saved as empty.
 * @param int   $id   Row to update, 0 to create one.
 * @return int|WP_Error Row ID.
 */
function clouansp_variables_save(array $data, int $id = 0): int|WP_Error {
	$saved = clouansp_variables_write($data, $id);
	if (! is_wp_error($saved)) {
		clouansp_variables_recalculate();
	}
	return $saved;
}

/**
 * The same without updating dependent results, for saving many at once. The
 * caller has to run clouansp_variables_recalculate() afterwards.
 *
 * @param bool $is_import Keeps the UUID in $data, gives a new key to a variable
 *                        whose key is taken, and accepts a formula that has no
 *                        result at the moment.
 */
function clouansp_variables_write(array $data, int $id = 0, bool $is_import = false): int|WP_Error {
	global $wpdb;

	$current = $id ? clouansp_variables_get($id) : null;
	if ($id && ! $current) {
		return new WP_Error('not_found', __('This variable does not exist anymore.', 'clouds-and-spaceships'));
	}

	$type  = in_array($data['type'] ?? '', CLOUANSP_VARIABLES_TYPES, true) ? $data['type'] : 'text';
	$label = mb_substr(clouansp_variables_clean_text($data['label'] ?? ''), 0, 200);
	if ($label === '') {
		return new WP_Error('label', __('Give the variable a name.', 'clouds-and-spaceships'));
	}

	if ($current && $current['type'] === 'number' && $type !== 'number') {
		$formulas = clouansp_variables_get_dependents($current['uid']);
		if ($formulas) {
			return clouansp_variables_in_use_error($formulas);
		}
	}

	// Key. Someone who typed a key gets told that it is taken. One made from the
	// name gets a number instead.
	$typed_key = clouansp_variables_clean_key((string) ($data['key'] ?? ''));
	$key       = $typed_key ?: clouansp_variables_clean_key($label) ?: 'variable';
	$free_key  = clouansp_variables_free_key($key, $id);
	if ($free_key !== $key && $typed_key !== '' && ! $is_import) {
		/* translators: %s: key of a variable. */
		return new WP_Error('key', sprintf(__('The key “%s” is already used by another variable.', 'clouds-and-spaceships'), $key));
	}

	$row = [
		'var_key'     => $free_key,
		'label'       => $label,
		'type'        => $type,
		'value'       => clouansp_variables_clean_text($data['value'] ?? ''),
		'formula'     => '',
		'decimals'    => null,
		'thousands'   => $type !== 'text' && ! empty($data['thousands']) ? 1 : 0,
		'category'    => mb_substr(clouansp_variables_clean_text($data['category'] ?? ''), 0, 100),
		'description' => clouansp_variables_clean_text($data['description'] ?? '', true),
		'updated_at'  => current_time('mysql', true),
	];

	if ($type === 'calculated') {
		$numbers = clouansp_variables_get_numbers();
		$tokens  = clouansp_variables_parse_formula((string) ($data['formula'] ?? ''), array_flip($numbers['keys']));
		$result  = is_wp_error($tokens) ? $tokens : clouansp_variables_calculate($tokens, $numbers['values']);
		if (is_wp_error($result) && ! ($is_import && $result->get_error_code() === 'no_result')) {
			return $result;
		}
		if (is_numeric($data['decimals'] ?? null)) {
			$row['decimals'] = min(10, absint($data['decimals']));
		}
		$row['formula'] = clouansp_variables_write_formula($tokens);
		$row['value']   = is_wp_error($result) ? '' : clouansp_variables_number_text($result, $row['decimals']);
	} elseif ($type === 'number' && ! preg_match('/^-?\d+(\.\d+)?$/', $row['value'])) {
		/* translators: %s: name of a variable. */
		return new WP_Error('value', sprintf(__('The value of “%s” has to be a number, such as 1342 or -2.5. Leave out thousands separators.', 'clouds-and-spaceships'), $label));
	} elseif ($row['value'] === '') {
		/* translators: %s: name of a variable. */
		return new WP_Error('value', sprintf(__('Enter a value for “%s”.', 'clouds-and-spaceships'), $label));
	}

	if ($current) {
		$done = $wpdb->update("{$wpdb->prefix}clouansp_variables", $row, ['id' => $id]);
	} else {
		$row['uid'] = $is_import ? $data['uid'] : wp_generate_uuid4();
		$done       = $wpdb->insert("{$wpdb->prefix}clouansp_variables", $row);
		$id         = (int) $wpdb->insert_id;
	}
	if ($done === false) {
		/* translators: %s: name of a variable. */
		return new WP_Error('database', sprintf(__('“%s” could not be saved.', 'clouds-and-spaceships'), $label));
	}

	wp_cache_set_last_changed(CLOUANSP_VARIABLES_CACHE);
	return $id;
}

/** The key itself, or with the first free number behind it if it is taken. */
function clouansp_variables_free_key(string $key, int $id): string {
	global $wpdb;

	$free = $key;
	for ($number = 2; $wpdb->get_var($wpdb->prepare("SELECT id FROM {$wpdb->prefix}clouansp_variables WHERE var_key = %s AND id <> %d", $free, $id)); $number++) {
		$free = substr($key, 0, 63 - strlen((string) $number)) . "_{$number}";
	}
	return $free;
}

/** Brings the stored results of all calculated variables up to date. */
function clouansp_variables_recalculate(): void {
	global $wpdb;

	$rows = $wpdb->get_results("SELECT id, formula, decimals, value FROM {$wpdb->prefix}clouansp_variables WHERE type = 'calculated'", ARRAY_A);
	if (! $rows) {
		return;
	}

	$numbers = clouansp_variables_get_numbers();
	$uids    = array_flip($numbers['keys']);
	foreach ($rows as $row) {
		$tokens = clouansp_variables_parse_formula($row['formula'], $uids);
		$result = is_wp_error($tokens) ? $tokens : clouansp_variables_calculate($tokens, $numbers['values']);
		$value  = is_wp_error($result) ? '' : clouansp_variables_number_text($result, $row['decimals'] === null ? null : (int) $row['decimals']);
		if ($value !== $row['value']) {
			$wpdb->update("{$wpdb->prefix}clouansp_variables", ['value' => $value, 'updated_at' => current_time('mysql', true)], ['id' => $row['id']]);
		}
	}
	wp_cache_set_last_changed(CLOUANSP_VARIABLES_CACHE);
}

// ── Use and deletion ──────────────────────────────────────────────────────────

/**
 * Names of the calculated variables with this one in their formula.
 *
 * @return array<int, string> By row ID.
 */
function clouansp_variables_get_dependents(string $uid): array {
	global $wpdb;

	$rows = $wpdb->get_results($wpdb->prepare(
		"SELECT id, label FROM {$wpdb->prefix}clouansp_variables WHERE type = 'calculated' AND formula LIKE %s ORDER BY label",
		'%' . $wpdb->esc_like($uid) . '%'
	), ARRAY_A) ?: [];
	return array_column($rows, 'label', 'id');
}

function clouansp_variables_in_use_error(array $formulas): WP_Error {
	return new WP_Error('in_use', sprintf(
		/* translators: %s: comma-separated names of variables. */
		__('Calculated variables need this number: %s. Change their formulas first.', 'clouds-and-spaceships'),
		implode(', ', $formulas)
	));
}

/**
 * Posts that show a variable, except those in the trash.
 *
 * It searches the text of every post, so it only runs on the screens of a
 * single variable.
 *
 * @return WP_Post[]
 */
function clouansp_variables_get_posts(string $uid, int $limit): array {
	global $wpdb;

	$ids = $wpdb->get_col($wpdb->prepare(
		"SELECT ID FROM {$wpdb->posts} WHERE post_content LIKE %s AND post_status NOT IN ('trash', 'auto-draft', 'inherit') ORDER BY post_title, ID LIMIT %d",
		'%' . $wpdb->esc_like($uid) . '%',
		$limit
	));
	return array_values(array_filter(array_map('get_post', $ids)));
}

/** Deletes a variable. Posts keep showing the value they were last saved with. */
function clouansp_variables_delete(int $id): true|WP_Error {
	global $wpdb;

	$variable = clouansp_variables_get($id);
	if (! $variable) {
		return true;
	}
	$formulas = clouansp_variables_get_dependents($variable['uid']);
	if ($formulas) {
		return clouansp_variables_in_use_error($formulas);
	}

	$wpdb->delete("{$wpdb->prefix}clouansp_variables", ['id' => $id], ['%d']);
	wp_cache_set_last_changed(CLOUANSP_VARIABLES_CACHE);
	return true;
}
