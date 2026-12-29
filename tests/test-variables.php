<?php
/**
 * Data variables: saving, formulas, what pages show, who may do what, the list,
 * and import / export.
 */
class Test_Clouansp_Variables extends Clouansp_Transfer_TestCase {

	private function save(array $data, int $id = 0): int {
		$saved = clouansp_variables_save($data + ['type' => 'number'], $id);
		$this->assertIsInt($saved, is_wp_error($saved) ? $saved->get_error_message() : '');
		return $saved;
	}

	private function error(array $data, int $id = 0): string {
		$saved = clouansp_variables_save($data + ['type' => 'number', 'label' => 'X'], $id);
		$this->assertWPError($saved);
		return $saved->get_error_code();
	}

	private function value(int $id): string {
		return clouansp_variables_get($id)['value'];
	}

	private function uid(int $id): string {
		return clouansp_variables_get($id)['uid'];
	}

	private function span(string $uid, string $text = 'old'): string {
		return '<span class="clouansp-variable" data-clouansp-variable="' . $uid . '">' . $text . '</span>';
	}

	/** An infobox with one row that holds a variable, as the editor saves it. */
	private function infobox(string $uid): string {
		$html = $this->span($uid);
		return get_comment_delimited_block_content('clouansp-wiki-suite/infobox', [], '<div class="wp-block-clouansp-wiki-suite-infobox">'
			. get_comment_delimited_block_content('clouansp-wiki-suite/infobox-row', ['items' => [['id' => '1', 'dt' => 'Founded', 'ddText' => 'old', 'ddHtml' => $html]]], "<dl><dt>Founded</dt><dd><span>{$html}</span></dd></dl>")
			. '</div>');
	}

	// ── Saving ───────────────────────────────────────────────────────────────

	public function test_keys_are_clean_and_unique(): void {
		$first = $this->save(['label' => 'Höhe der 2. Stadt!', 'value' => '1']);
		$this->assertSame('hohe_der_2_stadt', clouansp_variables_get($first)['var_key']);
		$second = $this->save(['label' => 'Höhe der 2. Stadt!', 'value' => '1']);
		$this->assertSame('hohe_der_2_stadt_2', clouansp_variables_get($second)['var_key']);
		$this->assertSame('n_2nd_age', clouansp_variables_get($this->save(['label' => '2nd age', 'value' => '1']))['var_key']);
		$this->assertSame('variable', clouansp_variables_get($this->save(['label' => '人口', 'value' => '1']))['var_key']);

		$this->assertSame('key', $this->error(['key' => 'hohe_der_2_stadt', 'value' => '1']));
		// Saving a variable again under its own key is fine.
		$this->save(['label' => 'City', 'key' => 'hohe_der_2_stadt', 'value' => '2'], $first);
	}

	public function test_long_keys_stay_unique(): void {
		$keys = [];
		for ($i = 0; $i < 12; $i++) {
			$keys[] = clouansp_variables_get($this->save(['label' => str_repeat('a', 90), 'value' => '1']))['var_key'];
		}
		$this->assertCount(12, array_unique($keys));
		$this->assertLessThanOrEqual(64, max(array_map('strlen', $keys)));
	}

	public function test_values_are_checked(): void {
		foreach (['', 'abc', '1,000', '1.', '.5', '1e5', '1 2', "1\n2"] as $value) {
			$this->assertSame('value', $this->error(['value' => $value]), $value);
		}
		$this->assertSame('007.50', $this->value($this->save(['label' => 'A', 'value' => ' 007.50 '])), 'Kept as typed.');
		$this->assertSame('value', $this->error(['type' => 'text', 'value' => ' ']));
		$this->assertSame('label', $this->error(['label' => ' ', 'value' => '1']));
	}

	public function test_text_is_stored_as_plain_text(): void {
		$id = $this->save(['label' => 'I <3 maps & more', 'type' => 'text', 'value' => 'a < b & "c" <b>d</b>', 'description' => "one\ntwo"]);
		$variable = clouansp_variables_get($id);
		$this->assertSame(['I <3 maps & more', 'a < b & "c" d', "one\ntwo"], [$variable['label'], $variable['value'], $variable['description']]);
	}

	// ── Formulas ─────────────────────────────────────────────────────────────

	/** @dataProvider data_formulas */
	public function test_formulas(string $formula, ?string $expected, ?int $decimals = null): void {
		$this->save(['label' => 'A', 'value' => '10']);
		$this->save(['label' => 'B', 'value' => '3']);
		$this->save(['label' => 'Zero', 'value' => '0']);
		$data = ['label' => 'R', 'type' => 'calculated', 'formula' => $formula, 'decimals' => $decimals];

		if ($expected === null) {
			$this->assertWPError(clouansp_variables_save($data));
		} else {
			$this->assertSame($expected, $this->value($this->save($data)));
		}
	}

	public function data_formulas(): array {
		return [
			['a - b', '7'],
			['A-B', '7'],
			['a + b * 2', '16'],
			['(a + b) * 2', '26'],
			['a - b - 2', '5'],
			['a / 4', '2.5'],
			['a / b', '3.3333333333'],
			['a / b', '3.33', 2],
			['a / 4', '2.500', 3],
			['a % b', '1'],
			['-a + b', '-7'],
			['a * -b', '-30'],
			['a - -(b + 1)', '14'],
			['0.1 + 0.2', '0.3'],
			['b - b', '0'],
			['-b / 1000', '-0.003'],
			['1000000 * 1000000', '1000000000000'],
			['5', '5'],
			['a / zero', null],
			['a % zero', null],
			['a / (b - 3)', null],
			['', null],
			['a +', null],
			['a b', null],
			['* a', null],
			['(a + b', null],
			['a + b)', null],
			['()', null],
			['a, b', null],
			['1.2.3', null],
			['2a', null],
			['unknown + 1', null],
			['phpinfo()', null],
			['r + 1', null],
		];
	}

	public function test_results_follow_their_numbers(): void {
		$year  = $this->save(['label' => 'Current year', 'value' => '1342']);
		$birth = $this->save(['label' => 'Birth year', 'value' => '1300']);
		$age   = $this->save(['label' => 'Age', 'type' => 'calculated', 'formula' => 'current_year - birth_year']);
		$this->assertSame('42', $this->value($age));

		$this->save(['label' => 'Now', 'key' => 'now', 'value' => '1350'], $year);
		$this->assertSame('50', $this->value($age), 'Also after the key was renamed.');

		$ratio = $this->save(['label' => 'Ratio', 'type' => 'calculated', 'formula' => '10 / birth_year']);
		$this->save(['label' => 'Birth year', 'value' => '0'], $birth);
		$this->assertSame(['1350', ''], [$this->value($age), $this->value($ratio)]);
		$this->save(['label' => 'Birth year', 'value' => '5'], $birth);
		$this->assertSame('2', $this->value($ratio));
	}

	public function test_a_number_in_a_formula_cannot_go(): void {
		$year = $this->save(['label' => 'Year', 'value' => '1342']);
		$next = $this->save(['label' => 'Next', 'type' => 'calculated', 'formula' => 'year + 1']);

		$this->assertSame('in_use', $this->error(['type' => 'text', 'value' => 'x'], $year));
		$this->assertSame('in_use', clouansp_variables_delete($year)->get_error_code());
		$this->assertTrue(clouansp_variables_delete($next));
		$this->assertTrue(clouansp_variables_delete($year));
		$this->assertNull(clouansp_variables_get($year));
	}

	// ── Pages ────────────────────────────────────────────────────────────────

	public function test_pages_show_the_current_value(): void {
		$id   = $this->save(['label' => 'Year', 'value' => '1342']);
		$html = '<p>In ' . $this->span($this->uid($id)) . ' and <em>' . $this->span($this->uid($id)) . '</em>.</p>';

		$this->assertSame(2, substr_count(apply_filters('the_content', $html), '>1342</span>'));
		$this->save(['label' => 'Year', 'value' => '1343'], $id);
		$this->assertSame(2, substr_count(apply_filters('the_content', $html), '>1343</span>'));
		clouansp_variables_delete($id);
		$this->assertSame(2, substr_count(apply_filters('the_content', $html), '>old</span>'), 'Deleted: the saved text stays.');
	}

	public function test_values_cannot_bring_markup_into_a_page(): void {
		$id = $this->save(['label' => 'T', 'type' => 'text', 'value' => '&lt;img src=x onerror=alert(1)&gt; & $1 \\0']);
		$html = clouansp_variables_render($this->span($this->uid($id)));
		$this->assertStringNotContainsString('<img', $html);
		$this->assertStringContainsString('&lt;img', $html);
		$this->assertStringContainsString('$1 \\0', $html);
	}

	public function test_thousands_are_only_separated_on_request(): void {
		$show = fn(array $data): string => wp_strip_all_tags(clouansp_variables_render($this->span($this->uid($this->save(['label' => 'N'] + $data)))));
		$this->assertSame('1234567.50', $show(['value' => '1234567.50']));
		$this->assertSame('1,234,567.50', $show(['value' => '1234567.50', 'thousands' => '1']));
		$this->assertSame('-123,456', $show(['value' => '-123456', 'thousands' => '1']));
		$this->assertSame('999', $show(['value' => '999', 'thousands' => '1']));
		$this->assertSame('12,345,678,901,234,567,890', $show(['value' => '12345678901234567890', 'thousands' => '1']));
	}

	public function test_a_page_needs_one_query_and_none_the_second_time(): void {
		global $wpdb;
		$html = '';
		for ($i = 0; $i < 30; $i++) {
			$html .= $this->span($this->uid($this->save(['label' => "N{$i}", 'value' => (string) $i])));
		}
		$html .= $this->span(wp_generate_uuid4());

		$before = $wpdb->num_queries;
		clouansp_variables_render($html);
		$this->assertSame(1, $wpdb->num_queries - $before);
		clouansp_variables_render($html);
		clouansp_variables_render('<p>No variables here.</p>');
		$this->assertSame(1, $wpdb->num_queries - $before);
	}

	public function test_infoboxes_show_it_on_pages_and_on_maps(): void {
		$id   = $this->save(['label' => 'Year', 'value' => '1342']);
		$post = self::factory()->post->create_and_get(['post_type' => 'clouansp_wiki', 'post_content' => wp_slash($this->infobox($this->uid($id)))]);

		$this->assertStringContainsString('>1342</span>', apply_filters('the_content', $post->post_content));
		$this->assertStringContainsString('>1342</span>', implode('', clouansp_map_suite_extract_infoboxes($post)));
	}

	public function test_authors_can_save_posts_with_variables(): void {
		$uid = $this->uid($this->save(['label' => 'Year', 'value' => '1342']));
		wp_set_current_user(self::factory()->user->create(['role' => 'author']));
		kses_init();
		$content = $this->infobox($uid) . '<p>' . $this->span($uid) . '</p>';
		$post    = get_post(wp_insert_post(wp_slash(['post_title' => 'A', 'post_content' => $content])));
		kses_remove_filters();

		$this->assertSame(parse_blocks($content), parse_blocks($post->post_content));
	}

	// ── Permissions ──────────────────────────────────────────────────────────

	public function test_who_may_change_and_who_may_read(): void {
		$this->save(['label' => 'Year', 'value' => '1342', 'description' => 'Secret plan']);
		foreach (['administrator' => [true, true], 'editor' => [true, true], 'author' => [false, true], 'contributor' => [false, true], 'subscriber' => [false, false]] as $role => [$change, $read]) {
			wp_set_current_user(self::factory()->user->create(['role' => $role]));
			$this->assertSame($change, current_user_can('clouansp_manage_variables'), $role);
			$this->assertSame($read, ! $this->rest_response('GET', '/clouansp-variables/v1/variables')->is_error(), $role);
			$this->assertTrue($this->rest_response('POST', '/clouansp-variables/v1/variables', ['label' => 'X'])->is_error(), $role);
		}
		wp_set_current_user(0);
		$this->assertTrue($this->rest_response('GET', '/clouansp-variables/v1/variables')->is_error());
	}

	public function test_an_author_cannot_post_the_forms(): void {
		wp_set_current_user(self::factory()->user->create(['role' => 'author']));
		$_POST = ['clouansp_variables_action' => 'save', 'variable' => ['label' => 'X', 'value' => '1']];
		$_REQUEST['_wpnonce'] = wp_create_nonce('clouansp_variables_save');
		try {
			clouansp_variables_handle_post();
			$this->fail('The request was accepted.');
		} catch (WPDieException $e) {
			$this->assertSame(0, clouansp_variables_count());
		} finally {
			$_POST = [];
			unset($_REQUEST['_wpnonce']);
		}
	}

	public function test_updating_the_plugin_adds_table_and_capability(): void {
		get_role('editor')->remove_cap('clouansp_manage_variables');
		update_option('clouansp_db_version', '1.0.0');
		clouansp_maybe_upgrade_db();
		$this->assertTrue(get_role('editor')->has_cap('clouansp_manage_variables'));
		$this->assertFalse(get_role('editor')->has_cap('clouansp_manage_maps'));
		$this->assertSame(CLOUANSP_DB_VERSION, get_option('clouansp_db_version'));
	}

	// ── List ─────────────────────────────────────────────────────────────────

	private function labels(array $get): array {
		$_GET    = $get;
		$columns = clouansp_variables_list_columns();
		$list    = clouansp_variables_read_list($columns);
		$_GET    = [];
		$filters = clouansp_variables_list_filters($list, $columns);
		$rows    = clouansp_variables_find($list['search'], $filters, 'label', 'ASC', 100, 0);
		$this->assertCount(clouansp_variables_count($list['search'], $filters), $rows);
		return array_column($rows, 'label');
	}

	public function test_search_and_filters(): void {
		$this->save(['label' => 'Alpha', 'value' => '1', 'category' => 'Städte & "Dörfer"']);
		$this->save(['label' => 'Beta', 'type' => 'text', 'value' => '50%', 'category' => '42']);
		$this->save(['label' => 'Gamma', 'value' => '500', 'description' => 'about_beta']);

		$this->assertSame(['Alpha', 'Beta', 'Gamma'], $this->labels([]));
		$this->assertSame(['Beta', 'Gamma'], $this->labels(['s' => 'beta']));
		$this->assertSame(['Beta'], $this->labels(['s' => '50%']), 'No wildcard.');
		$this->assertSame(['Beta'], $this->labels(['type' => 'text']));
		$this->assertSame(['Alpha'], $this->labels(['category' => clouansp_variables_category_token('Städte & "Dörfer"')]));
		$this->assertSame(['Beta'], $this->labels(['category' => clouansp_variables_category_token('42')]));
		$this->assertSame(['Gamma'], $this->labels(['category' => 'none']));
		$this->assertSame(['Alpha', 'Beta', 'Gamma'], $this->labels(['type' => 'x', 'category' => "' OR 1=1"]));
	}

	public function test_filtered_pages_and_counts_agree(): void {
		$filters = ['type' => 'text', 'category' => "King's 50%"];
		$data    = ['label' => 'Same', 'value' => 'a_b'] + $filters;
		$first   = $this->save($data);
		$second  = $this->save($data);
		$this->save(['value' => 'axb'] + $data);
		$this->save(['category' => ''] + $data);
		$this->save(['type' => 'number', 'value' => '1', 'description' => 'a_b'] + $data);

		$this->assertSame(2, clouansp_variables_count('a_b', $filters));
		$this->assertSame([$second], array_column(clouansp_variables_find('a_b', $filters, 'label', 'DESC', 1, 0), 'id'));
		$this->assertSame([$first], array_column(clouansp_variables_find('a_b', $filters, 'label', 'DESC', 1, 1), 'id'));
		$this->assertSame(4, clouansp_variables_count_by('category')["King's 50%"]);
		$this->assertSame(1, clouansp_variables_count_by('type')['number']);
	}

	public function test_only_touched_values_of_the_list_are_saved(): void {
		$a   = $this->save(['label' => 'A', 'value' => '1', 'category' => 'Keep', 'thousands' => '1']);
		$b   = $this->save(['label' => 'B', 'value' => '2']);
		$sum = $this->save(['label' => 'Sum', 'type' => 'calculated', 'formula' => 'a + b']);

		// B was opened as 1 and not touched; somebody else made it 2 since.
		$errors = clouansp_variables_save_values([$a => '10', $b => '1', $sum => '99'], [$a => '1', $b => '1']);
		$this->assertSame([], $errors);
		$this->assertSame(['10', '2', '12'], [$this->value($a), $this->value($b), $this->value($sum)]);
		$this->assertSame(['a', 'Keep', true], [clouansp_variables_get($a)['var_key'], clouansp_variables_get($a)['category'], clouansp_variables_get($a)['thousands']]);

		$this->assertCount(1, clouansp_variables_save_values([$a => 'x', $b => '3'], [$a => '10', $b => '2']));
		$this->assertSame(['10', '3', '13'], [$this->value($a), $this->value($b), $this->value($sum)]);
	}

	public function test_the_screens_render(): void {
		$id  = $this->save(['label' => 'Year < 1', 'value' => '1342']);
		$sum = $this->save(['label' => 'Sum', 'type' => 'calculated', 'formula' => 'year_1 + 1']);
		self::factory()->post->create(['post_title' => 'Article', 'post_content' => wp_slash($this->infobox($this->uid($id)))]);
		$render = static function (array $get): string {
			$_GET = $get;
			ob_start();
			clouansp_variables_render_tab();
			$_GET = [];
			return ob_get_clean();
		};

		$this->assertStringContainsString('Year &lt; 1', $render([]));
		$edit = $render(['view' => 'edit', 'variable' => $sum]);
		$this->assertStringContainsString('value="year_1 + 1"', $edit);
		$delete = $render(['view' => 'delete', 'variable' => $id]);
		$this->assertStringContainsString('Article', $delete);
		$this->assertStringNotContainsString('value="delete"', $delete, 'A formula needs it.');
		$this->assertStringContainsString('value="delete"', $render(['view' => 'delete', 'variable' => $sum]));
		$this->assertStringContainsString('New variable', $render(['view' => 'edit']));
	}

	// ── Import / export ──────────────────────────────────────────────────────

	public function test_the_export_screen_knows_what_needs_a_variable(): void {
		$year = $this->uid($this->save(['label' => 'Year', 'value' => '1342']));
		$next = $this->uid($this->save(['label' => 'Next', 'type' => 'calculated', 'formula' => 'year + 1']));
		$gone = wp_generate_uuid4();
		self::factory()->post->create(['post_type' => 'clouansp_wiki', 'post_title' => 'W', 'post_content' => wp_slash($this->infobox($next) . $this->span($gone))]);

		$items = $this->rest('GET', '/clouansp-transfer/v1/export/items');
		$types = array_column($items['types'], 'items', 'key');
		$posts = (array) $items['posts'];
		$this->assertSame([$next, $gone], $types['wiki'][0]['deps']);
		$this->assertSame([$year], array_column($types['variable'], 'deps', 'id')[$next]);
		$this->assertSame('variable', $posts[$year]['typeKey']);
		$this->assertTrue($posts[$gone]['missing']);
	}

	public function test_content_keeps_its_variables_on_another_site(): void {
		$year = $this->save(['label' => 'Year', 'value' => '1342']);
		$next = $this->uid($this->save(['label' => 'Next', 'type' => 'calculated', 'formula' => 'year + 1']));
		$post = self::factory()->post->create(['post_type' => 'clouansp_wiki', 'post_title' => 'W', 'post_content' => wp_slash($this->infobox($next))]);
		$content = get_post($post)->post_content;
		$zip     = $this->export();
		$this->delete_cns_content();
		// The other site already uses the key for something else.
		$other = $this->save(['label' => 'Year', 'value' => '5']);

		$this->assertSame([], $this->analyse($zip)['warnings']);
		$report = $this->import($zip);

		$this->assertSame([[], 3], [$report['failures'], $report['created']]);
		$this->assertSame('5', $this->value($other));
		$this->assertSame(['1343', '1342'], [clouansp_variables_get($next)['value'], clouansp_variables_find('year_2', [], 'label', 'ASC', 1, 0)[0]['value']]);
		$imported = get_post($this->find('clouansp_wiki', 'W'))->post_content;
		$this->assertSame($content, $imported);
		$this->assertStringContainsString('>1343</span>', apply_filters('the_content', $imported));
	}

	public function test_an_import_names_missing_variables(): void {
		$this->save(['label' => 'Year', 'value' => '1342']);
		$next = $this->uid($this->save(['label' => 'Next', 'type' => 'calculated', 'formula' => 'year + 1']));
		$zip  = $this->export(['variable' => [$next]]);
		$this->delete_cns_content();

		$this->assertStringContainsString('Year', implode(' ', $this->analyse($zip)['warnings']));
		$report = $this->import($zip);
		$this->assertCount(1, $report['failures']);
		$this->assertSame(0, clouansp_variables_count());
	}

	public function test_broken_and_old_packages(): void {
		$this->save(['label' => 'Year', 'value' => '1342']);
		$zip = $this->export();
		$this->edit_package($zip, static function (array &$docs): void {
			$good = $docs['variable.json'][0];
			$docs['variable.json'] = [
				'text',
				['uid' => 'x', 'type' => 'number'],
				['uid' => wp_generate_uuid4(), 'type' => 'code'],
				['uid' => wp_generate_uuid4(), 'label' => ['x'], 'type' => 'number', 'value' => ['y']],
				['value' => '<script>alert(1)</script>'] + ['uid' => wp_generate_uuid4()] + $good,
				['description' => '<b>new</b>'] + $good,
			];
			$docs['index.json']['variables'] = 'nonsense';
		});
		$report = $this->import($zip);
		$this->assertCount(2, $report['failures']);
		$this->assertSame([1, 'new'], [clouansp_variables_count(), clouansp_variables_find('', [], 'label', 'ASC', 1, 0)[0]['description']]);

		$this->edit_package($zip, static function (array &$docs): void {
			unset($docs['index.json']['variables']);
			$docs['variable.json'] = [];
		});
		$this->assertSame([], $this->import($zip)['failures']);
	}
}
