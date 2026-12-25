<?php
/**
 * Maps and their stories in the editors: the map data route, the stories of a
 * map, and "New story" from the map editor.
 */
class Test_Clouansp_Story_Map extends WP_UnitTestCase {

	public function set_up(): void {
		parent::set_up();
		// Routes and capabilities as on a normal request.
		do_action('rest_api_init');
	}

	public function tear_down(): void {
		$_GET = [];
		parent::tear_down();
	}

	private function user_with(string ...$capabilities): void {
		$user = self::factory()->user->create_and_get(['role' => 'subscriber']);
		array_map([$user, 'add_cap'], $capabilities);
		wp_set_current_user($user->ID);
	}

	private function map(string $status = 'publish'): int {
		return self::factory()->post->create(['post_type' => 'clouansp_map', 'post_title' => 'World', 'post_status' => $status]);
	}

	private function request(int $map_id): WP_REST_Response {
		return rest_do_request(new WP_REST_Request('GET', "/clouansp-story-suite/v1/maps/{$map_id}/data"));
	}

	// ── Route ────────────────────────────────────────────────────────────────

	public function test_users_who_manage_stories_get_the_map(): void {
		$this->user_with('clouansp_manage_stories');
		foreach (['publish', 'draft', 'private'] as $status) {
			$id       = $this->map($status);
			$response = $this->request($id);
			$this->assertSame(200, $response->get_status(), $status);
			$this->assertSame(clouansp_story_suite_get_map_render_data($id), $response->get_data());
		}
	}

	public function test_everyone_else_is_refused(): void {
		$id = $this->map();
		wp_set_current_user(0);
		$this->assertSame(401, $this->request($id)->get_status());
		$this->user_with('clouansp_manage_maps');
		$this->assertSame(403, $this->request($id)->get_status());
	}

	public function test_missing_and_trashed_maps_are_not_found(): void {
		$this->user_with('clouansp_manage_stories');
		$trashed = $this->map();
		wp_trash_post($trashed);
		$post = self::factory()->post->create();

		foreach ([999999, $trashed, $post] as $id) {
			$this->assertSame(404, $this->request($id)->get_status());
		}
	}

	// ── Stories of a map ─────────────────────────────────────────────────────

	private function story(int $map_id, string $status, int $nodes = 0, int $paths = 0): int {
		$id = self::factory()->post->create(['post_type' => 'clouansp_story', 'post_status' => $status, 'post_title' => $status]);
		update_post_meta($id, '_clouansp_story_map_id', $map_id);
		foreach (['nodes' => $nodes, 'paths' => $paths] as $route => $count) {
			for ($i = 0; $i < $count; $i++) {
				$response = rest_do_request(new WP_REST_Request('POST', "/clouansp-story-suite/v1/stories/{$id}/{$route}"));
				$this->assertSame(201, $response->get_status());
			}
		}
		return $id;
	}

	/** @return array<int, array> Story ID => row of the response. */
	private function stories_of(int $map_id): array {
		$response = rest_do_request(new WP_REST_Request('GET', "/clouansp-story-suite/v1/maps/{$map_id}/stories"));
		$this->assertSame(200, $response->get_status());
		return array_column($response->get_data(), null, 'id');
	}

	public function test_the_stories_of_a_map_come_with_their_counts(): void {
		$this->user_with('clouansp_manage_stories');
		$map   = $this->map();
		$full  = $this->story($map, 'publish', 3, 2);
		$empty = $this->story($map, 'draft');
		$other = $this->story($this->map(), 'publish', 1, 1);

		$stories = $this->stories_of($map);

		$this->assertEqualSets([$full, $empty], array_keys($stories));
		$this->assertArrayNotHasKey($other, $stories);
		$this->assertSame([3, 2], [$stories[$full]['nodeCount'], $stories[$full]['pathCount']]);
		$this->assertSame([0, 0], [$stories[$empty]['nodeCount'], $stories[$empty]['pathCount']]);
	}

	public function test_only_published_and_private_stories_can_be_viewed(): void {
		$this->user_with('clouansp_manage_stories');
		$map = $this->map();
		$ids = [];
		foreach (['publish', 'private', 'draft'] as $status) {
			$ids[$status] = $this->story($map, $status);
		}

		$stories = $this->stories_of($map);

		$this->assertSame(get_permalink($ids['publish']), $stories[$ids['publish']]['viewUrl']);
		$this->assertSame(get_permalink($ids['private']), $stories[$ids['private']]['viewUrl']);
		$this->assertSame('', $stories[$ids['draft']]['viewUrl']);
	}

	public function test_a_map_without_stories_has_an_empty_list(): void {
		$this->user_with('clouansp_manage_stories');
		$this->assertSame([], $this->stories_of($this->map()));
	}

	// ── New story from a map ─────────────────────────────────────────────────

	private function preset(array $get): array {
		$_GET = $get;
		$data = clouansp_story_suite_editor_data();
		return [$data['presetMapId'], $data['presetMapTitle']];
	}

	public function test_a_new_story_takes_the_map_along(): void {
		$map = $this->map();
		$this->assertSame([$map, 'World'], $this->preset(['preset_map' => (string) $map]));
	}

	public function test_an_unusable_preset_is_ignored(): void {
		$trashed = $this->map();
		wp_trash_post($trashed);
		$post = self::factory()->post->create();

		$this->assertSame([null, ''], $this->preset([]));
		$this->assertSame([null, ''], $this->preset(['preset_map' => (string) $post]));
		$this->assertSame([null, ''], $this->preset(['preset_map' => (string) $trashed]));
		$this->assertSame([null, ''], $this->preset(['preset_map' => 'world']));
		$this->assertSame([null, ''], $this->preset(['preset_map' => '999999']));
	}

	public function test_an_existing_story_ignores_the_preset(): void {
		$story = self::factory()->post->create(['post_type' => 'clouansp_story']);
		$this->assertSame([null, ''], $this->preset(['story_id' => (string) $story, 'preset_map' => (string) $this->map()]));
	}
}
