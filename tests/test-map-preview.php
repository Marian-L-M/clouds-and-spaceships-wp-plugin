<?php
/**
 * Infobox content for the Preview mode of the map editor.
 */
class Test_Clouansp_Map_Preview extends Clouansp_Transfer_TestCase {

	private function infoboxes(int $map_id): WP_REST_Response {
		return rest_do_request(new WP_REST_Request('GET', "/clouansp-map-suite/v1/maps/{$map_id}/infoboxes"));
	}

	private function object(int $map_id, array $fields): int {
		return $this->rest('POST', "/clouansp-map-suite/v1/maps/{$map_id}/objects", $fields)['id'];
	}

	public function test_the_preview_shows_what_the_map_page_shows(): void {
		$map  = $this->rest('POST', '/clouansp-map-suite/v1/maps', ['title' => 'World', 'status' => 'publish'])['map_id'];
		$post = self::factory()->post->create(['post_title' => 'Tower', 'post_excerpt' => 'Very tall.']);
		$id   = $this->object($map, ['title' => 'Old tower', 'infobox_source' => 'post', 'linked_post_id' => $post]);

		$data = $this->infoboxes($map)->get_data();
		$page = clouansp_map_suite_get_map_data($map, ['resolve_infoboxes' => true]);

		$this->assertSame($page['objects'][0]['infobox_resolved'], $data['objects']->{$id});
		$this->assertSame('Tower', $data['objects']->{$id}['title']);
		$this->assertSame('Very tall.', $data['objects']->{$id}['excerpt']);
		$this->assertSame('{}', wp_json_encode($data['areas']));
	}

	public function test_the_preview_only_has_sanitized_html(): void {
		$map = $this->rest('POST', '/clouansp-map-suite/v1/maps', ['title' => 'World', 'status' => 'publish'])['map_id'];
		$id  = $this->object($map, ['infobox_description' => '<p onclick="x()">Tall</p><script>x()</script>']);

		$html = $this->infoboxes($map)->get_data()['objects']->{$id}['content'];

		$this->assertStringContainsString('<p>Tall</p>', $html);
		$this->assertStringNotContainsString('<script', $html);
	}

	public function test_only_map_managers_get_the_preview(): void {
		$map = $this->rest('POST', '/clouansp-map-suite/v1/maps', ['title' => 'World', 'status' => 'publish'])['map_id'];
		$this->assertSame(404, $this->infoboxes(999999)->get_status());
		wp_set_current_user(self::factory()->user->create(['role' => 'subscriber']));
		$this->assertSame(403, $this->infoboxes($map)->get_status());
		wp_set_current_user(0);
		$this->assertSame(401, $this->infoboxes($map)->get_status());
	}
}
