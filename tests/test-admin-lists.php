<?php
/**
 * Sorting and filters of the list tabs (includes/admin-list.php and the query
 * helpers of maps and stories).
 */
class Test_Clouansp_Admin_Lists extends WP_UnitTestCase {

	private const STORY_FILTERS = ['post_status' => CLOUANSP_ADMIN_LIST_STATUSES, 'story_map' => 'post'];
	private const MAP_FILTERS   = ['post_status' => CLOUANSP_ADMIN_LIST_STATUSES, 'map_mode' => ['map', 'master']];

	public function tear_down(): void {
		$_GET = [];
		parent::tear_down();
	}

	private function read(array $get, array $filters = [], array $view = []): array {
		$_GET = $get;
		return clouansp_admin_list_read_request('clouansp-test', $filters, $view);
	}

	private function make(string $type, string $title, string $date, array $args = [], array $meta = []): int {
		return self::factory()->post->create($args + [
			'post_type'   => $type,
			'post_title'  => $title,
			'post_date'   => $date . ' 12:00:00',
			'post_status' => 'publish',
			'meta_input'  => $meta,
		]);
	}

	private function titles(array $posts): array {
		return wp_list_pluck($posts, 'post_title');
	}

	private function map_titles(array $get): array {
		$list = $this->read($get, self::MAP_FILTERS);
		$maps = $this->titles(clouansp_map_suite_get_all_maps(-1, 0, $list['search'], $list));
		$this->assertCount(clouansp_map_suite_count_maps($list['search'], $list), $maps, 'The count must match the rows.');
		return $maps;
	}

	private function story_titles(array $get, bool $trash = false): array {
		$list    = $this->read($get, $trash ? [] : self::STORY_FILTERS);
		$stories = $this->titles(clouansp_story_suite_get_all_stories(-1, 0, $trash, $list['search'], $list));
		$this->assertCount(clouansp_story_suite_count_stories($trash, $list['search'], $list), $stories, 'The count must match the rows.');
		return $stories;
	}

	// ── Request ──────────────────────────────────────────────────────────────

	public function test_defaults_are_date_newest_first_without_filters(): void {
		$list = $this->read([], self::MAP_FILTERS);
		$this->assertSame(['date', 'desc', 20, 1, []], [$list['orderby'], $list['order'], $list['per_page'], $list['paged'], $list['filters']]);
	}

	public function test_values_outside_the_allow_list_fall_back(): void {
		$list = $this->read([
			'orderby'     => 'post_password',
			'order'       => 'sideways',
			'per_page'    => '7',
			'paged'       => '-3',
			'post_status' => 'trash',
			'map_mode'    => 'galaxy',
		], self::MAP_FILTERS);
		$this->assertSame(['date', 'desc', 20, 3, []], [$list['orderby'], $list['order'], $list['per_page'], $list['paged'], $list['filters']]);

		$arrays = $this->read(['orderby' => ['title'], 's' => ['x'], 'post_status' => ['draft'], 'story_map' => ['7']], self::STORY_FILTERS);
		$this->assertSame(['date', '', []], [$arrays['orderby'], $arrays['search'], $arrays['filters']]);
	}

	public function test_a_list_only_reads_its_own_filters(): void {
		$list = $this->read(['map_mode' => 'master', 'post_status' => 'draft'], ['post_status' => CLOUANSP_ADMIN_LIST_STATUSES]);
		$this->assertSame(['post_status' => 'draft'], $list['filters']);
	}

	public function test_title_starts_ascending_and_date_descending(): void {
		$this->assertSame('asc', $this->read(['orderby' => 'title'])['order']);
		$this->assertSame('desc', $this->read(['orderby' => 'date'])['order']);
	}

	// ── Links ────────────────────────────────────────────────────────────────

	public function test_links_keep_the_state_but_no_page_and_no_flags(): void {
		$list = $this->read([
			's'              => 'a & b',
			'per_page'       => '50',
			'orderby'        => 'title',
			'post_status'    => 'draft',
			'paged'          => '4',
			'trashed'        => '1',
			'settings-saved' => '1',
		], self::STORY_FILTERS);

		wp_parse_str((string) wp_parse_url(clouansp_admin_list_url($list, ['story_map' => 'none']), PHP_URL_QUERY), $query);
		ksort($query);
		$this->assertSame([
			'order'       => 'asc',
			'orderby'     => 'title',
			'page'        => 'clouansp-test',
			'per_page'    => '50',
			'post_status' => 'draft',
			's'           => 'a & b',
			'story_map'   => 'none',
		], $query);
	}

	public function test_dropping_a_filter_and_keeping_the_view(): void {
		$list = $this->read(['orderby' => 'title'], [], ['status' => 'trash']);
		$this->assertStringContainsString('status=trash', clouansp_admin_list_url($list));
		$this->assertStringNotContainsString('status', clouansp_admin_list_url($list, ['status' => null]));
	}

	public function test_page_links_do_not_repeat_a_notice(): void {
		$uri                    = $_SERVER['REQUEST_URI'];
		$_SERVER['REQUEST_URI'] = '/wp-admin/admin.php?page=clouansp-test&trashed=1&s=tower';
		$list                   = clouansp_admin_list_clamp_page($this->read(['s' => 'tower', 'trashed' => '1']), 50);
		$html                   = get_echo('clouansp_admin_list_render_pagination', [$list]);
		$_SERVER['REQUEST_URI'] = $uri;

		$this->assertStringContainsString('paged=2', $html);
		$this->assertStringContainsString('s=tower', $html);
		$this->assertStringNotContainsString('trashed', $html);
	}

	public function test_a_page_past_the_end_becomes_the_last_page(): void {
		$list = $this->read(['paged' => '9']);
		$this->assertSame(3, clouansp_admin_list_clamp_page($list, 41)['paged']);
		$this->assertSame(1, clouansp_admin_list_clamp_page($list, 0)['paged']);
	}

	// ── Table head ───────────────────────────────────────────────────────────

	public function test_only_the_sorted_column_is_announced_as_sorted(): void {
		$list  = $this->read(['orderby' => 'title']);
		$title = get_echo('clouansp_admin_list_render_sort_header', [$list, 'title', 'Title']);
		$date  = get_echo('clouansp_admin_list_render_sort_header', [$list, 'date', 'Date']);

		$this->assertStringContainsString('aria-sort="ascending"', $title);
		$this->assertStringContainsString('order=desc', $title);
		$this->assertStringNotContainsString('aria-sort', $date);
	}

	// ── Maps ─────────────────────────────────────────────────────────────────

	private function make_maps(): void {
		$this->make('clouansp_map', 'Beta', '2026-01-01', [], ['_clouansp_map_is_master' => '1']);
		$this->make('clouansp_map', 'alpha', '2026-01-02', ['post_status' => 'draft'], ['_clouansp_map_is_master' => '']);
		$this->make('clouansp_map', 'Gamma', '2026-01-03', ['post_status' => 'private']);
	}

	public function test_maps_sort_by_title_and_date(): void {
		$this->make_maps();
		$this->assertSame(['Gamma', 'alpha', 'Beta'], $this->map_titles([]));
		$this->assertSame(['Beta', 'alpha', 'Gamma'], $this->map_titles(['orderby' => 'date', 'order' => 'asc']));
		$this->assertSame(['alpha', 'Beta', 'Gamma'], $this->map_titles(['orderby' => 'title']));
		$this->assertSame(['Gamma', 'Beta', 'alpha'], $this->map_titles(['orderby' => 'title', 'order' => 'desc']));
	}

	public function test_equal_titles_keep_a_fixed_order_across_pages(): void {
		for ($i = 0; $i < 6; $i++) {
			$this->make('clouansp_map', 'Same', '2026-01-01');
		}
		$list = $this->read(['orderby' => 'title']);
		$ids  = [];
		foreach ([0, 2, 4] as $offset) {
			$ids = array_merge($ids, wp_list_pluck(clouansp_map_suite_get_all_maps(2, $offset, '', $list), 'ID'));
		}
		$this->assertCount(6, array_unique($ids));
	}

	public function test_maps_filter_by_mode_and_status(): void {
		$this->make_maps();
		$this->assertSame(['Beta'], $this->map_titles(['map_mode' => 'master']));
		// An empty value and a missing row both mean "Map".
		$this->assertSame(['Gamma', 'alpha'], $this->map_titles(['map_mode' => 'map']));
		$this->assertSame(['alpha'], $this->map_titles(['post_status' => 'draft']));
		$this->assertSame(['alpha'], $this->map_titles(['post_status' => 'draft', 'map_mode' => 'map', 's' => 'alp']));
		$this->assertSame([], $this->map_titles(['post_status' => 'draft', 'map_mode' => 'master']));
	}

	// ── Stories ──────────────────────────────────────────────────────────────

	/** @return int[] The map, a deleted map and a trashed map. */
	private function make_stories(): array {
		$map     = $this->make('clouansp_map', 'World', '2026-01-01');
		$deleted = $this->make('clouansp_map', 'Gone', '2026-01-01');
		$trashed = $this->make('clouansp_map', 'Binned', '2026-01-01');

		$this->make('clouansp_story', 'On the map', '2026-02-01', [], ['_clouansp_story_map_id' => $map]);
		$this->make('clouansp_story', 'Draft on the map', '2026-02-02', ['post_status' => 'draft'], ['_clouansp_story_map_id' => $map]);
		$this->make('clouansp_story', 'No row', '2026-02-03');
		$empty = $this->make('clouansp_story', 'Empty', '2026-02-04');
		$this->make('clouansp_story', 'Zero', '2026-02-05', [], ['_clouansp_story_map_id' => 0]);
		$this->make('clouansp_story', 'On a deleted map', '2026-02-06', [], ['_clouansp_story_map_id' => $deleted]);
		$this->make('clouansp_story', 'On a trashed map', '2026-02-07', [], ['_clouansp_story_map_id' => $trashed]);
		$this->make('clouansp_story', 'Trashed story', '2026-02-08', ['post_status' => 'trash'], ['_clouansp_story_map_id' => $map]);

		// The registered type turns an empty string into 0, so write the row
		// itself, as older versions did.
		global $wpdb;
		$wpdb->insert($wpdb->postmeta, ['post_id' => $empty, 'meta_key' => '_clouansp_story_map_id', 'meta_value' => '']);

		wp_delete_post($deleted, true);
		wp_trash_post($trashed);
		return [$map, $deleted, $trashed];
	}

	public function test_stories_filter_by_map(): void {
		[$map, $deleted] = $this->make_stories();
		$this->assertSame(['Draft on the map', 'On the map'], $this->story_titles(['story_map' => (string) $map]));
		$this->assertSame(['Draft on the map'], $this->story_titles(['story_map' => (string) $map, 'post_status' => 'draft']));
		$this->assertSame(['On a deleted map'], $this->story_titles(['story_map' => (string) $deleted]));
		$this->assertSame(['Zero', 'Empty', 'No row'], $this->story_titles(['story_map' => 'none']));
	}

	public function test_the_map_filter_offers_used_and_missing_maps(): void {
		[$map, $deleted, $trashed] = $this->make_stories();
		$this->make('clouansp_map', 'Unused', '2026-01-01');
		$other = $this->make('clouansp_map', 'Another', '2026-01-01');
		$this->make('clouansp_story', 'Elsewhere', '2026-02-09', [], ['_clouansp_story_map_id' => $other]);

		$options = clouansp_story_suite_map_column()['options'];
		$this->assertSame(['', $other, $map, $deleted, $trashed, 'none'], array_keys($options));
		$this->assertSame([8, 1, 2, 1, 1, 3], array_column($options, 'count'));
		$this->assertStringContainsString('Missing map', $options[$deleted]['label']);
		$this->assertStringContainsString('Missing map', $options[$trashed]['label']);
		$this->assertNull(clouansp_story_suite_get_story_map($trashed));
	}

	public function test_the_trash_can_be_sorted_and_ignores_filters(): void {
		$this->make('clouansp_story', 'B gone', '2026-02-01', ['post_status' => 'trash']);
		$this->make('clouansp_story', 'A gone', '2026-02-02', ['post_status' => 'trash']);
		$this->make('clouansp_story', 'Here', '2026-02-03');

		$this->assertSame(['A gone', 'B gone'], $this->story_titles(['status' => 'trash'], true));
		$this->assertSame(['B gone', 'A gone'], $this->story_titles(['status' => 'trash', 'orderby' => 'title', 'order' => 'desc'], true));
		$this->assertSame(['A gone', 'B gone'], $this->story_titles(['status' => 'trash', 'post_status' => 'publish', 'orderby' => 'title'], true));
	}

	// ── Whole pages ──────────────────────────────────────────────────────────

	private function render(string $view, array $get): string {
		wp_set_current_user(self::factory()->user->create(['role' => 'administrator']));
		$_GET = $get;
		ob_start();
		require CLOUANSP_DIR . $view;
		return ob_get_clean();
	}

	public function test_no_match_and_empty_list_are_two_different_states(): void {
		$view = 'includes/map/admin/views/overview.php';
		$this->assertStringContainsString('No maps yet', $this->render($view, []));

		$this->make('clouansp_map', 'World', '2026-01-01');
		$html = $this->render($view, ['map_mode' => 'master']);
		$this->assertStringContainsString('No matching maps', $html);
		$this->assertStringContainsString('Clear filters', $html);
		$this->assertStringNotContainsString('No maps yet', $html);
	}

	public function test_a_story_on_a_deleted_map_says_so(): void {
		$this->make_stories();
		$html = $this->render('includes/story/admin/views/overview.php', []);
		$this->assertSame(2, substr_count($html, '>Missing map<'));
	}

	public function test_a_trashed_story_has_no_edit_link(): void {
		$this->make('clouansp_story', 'Gone', '2026-02-01', ['post_status' => 'trash']);
		$html = $this->render('includes/story/admin/views/overview.php', ['status' => 'trash']);
		$this->assertStringContainsString('Gone', $html);
		$this->assertStringNotContainsString('story_id=', preg_replace('/action=[^"]+/', '', $html));
	}

	public function test_substories_filter_by_status(): void {
		$this->make('clouansp_substory', 'Open', '2026-02-01');
		$this->make('clouansp_substory', 'Unfinished', '2026-02-02', ['post_status' => 'draft']);
		$html = $this->render('includes/story/admin/views/substories-overview.php', ['post_status' => 'draft']);
		$this->assertStringContainsString('Unfinished', $html);
		$this->assertStringNotContainsString('>Open<', $html);
		$this->assertStringContainsString('1 of 2 substories', $html);
	}
}
