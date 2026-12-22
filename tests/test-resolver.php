<?php
/**
 * References the import cannot match: the resolver choices, the stored
 * unresolved list (includes/transfer/unresolved.php), and reconnecting.
 */
class Test_Clouansp_Resolver extends Clouansp_Transfer_TestCase {

	public function set_up(): void {
		parent::set_up();
		$this->build_fixture();
		delete_option(CLOUANSP_TRANSFER_UNRESOLVED_OPTION);
	}

	/** A story whose map and substory this site does not have. */
	private function orphaned_story_package(): string {
		$zip = $this->export(['story' => [$this->ids['story']]]);
		$this->delete_cns_content();
		return $zip;
	}

	public function test_missing_references_are_listed_with_what_needs_them(): void {
		$refs = array_column($this->analyse($this->orphaned_story_package())['references'], null, 'id');

		$this->assertArrayHasKey($this->ids['map'], $refs);
		$this->assertArrayHasKey($this->ids['substory'], $refs);
		$this->assertNull($refs[$this->ids['map']]['match']);
		$this->assertSame('clouansp_map', $refs[$this->ids['map']]['expects']);
		$this->assertSame(['Voyage'], $refs[$this->ids['map']]['neededBy']);
	}

	public function test_existing_content_is_matched_automatically(): void {
		$refs = array_column($this->analyse($this->export(['story' => [$this->ids['story']]]))['references'], null, 'id');
		$this->assertSame($this->ids['map'], $refs[$this->ids['map']]['match']['id']);
	}

	public function test_unresolved_references_are_disconnected_and_recorded(): void {
		$report = $this->import($this->orphaned_story_package());
		$story  = $this->find('clouansp_story', 'Voyage');

		$this->assertSame(2, $report['unresolved']);
		$this->assertSame(0, (int) get_post_meta($story, '_clouansp_story_map_id', true));
		$this->assertNull($this->table_rows('story_nodes', 'story_id', $story)[0]['substory_id']);

		$fields = array_column(clouansp_transfer_get_unresolved(), 'location');
		$this->assertEqualSets(['story_map', 'row'], $fields);
	}

	public function test_the_users_choice_replaces_a_reference(): void {
		$zip         = $this->orphaned_story_package();
		$other_map   = self::factory()->post->create(['post_type' => 'clouansp_map', 'post_title' => 'Other']);
		$report      = $this->import($zip, [$this->ids['map'] => $other_map]);

		$this->assertSame(1, $report['unresolved']);
		$this->assertSame($other_map, (int) get_post_meta($this->find('clouansp_story', 'Voyage'), '_clouansp_story_map_id', true));
	}

	public function test_a_choice_of_the_wrong_type_is_ignored(): void {
		$zip  = $this->orphaned_story_package();
		$wiki = self::factory()->post->create(['post_type' => 'clouansp_wiki']);

		$this->import($zip, [$this->ids['map'] => $wiki]);
		$this->assertSame(0, (int) get_post_meta($this->find('clouansp_story', 'Voyage'), '_clouansp_story_map_id', true));
	}

	public function test_choosing_zero_disconnects_an_automatic_match(): void {
		$zip = $this->export(['story' => [$this->ids['story']]]);
		$this->import($zip, [$this->ids['map'] => 0]);

		$this->assertSame(0, (int) get_post_meta($this->ids['story'], '_clouansp_story_map_id', true));
	}

	public function test_unresolved_links_can_be_reconnected(): void {
		$this->import($this->orphaned_story_package());
		$story    = $this->find('clouansp_story', 'Voyage');
		$map      = self::factory()->post->create(['post_type' => 'clouansp_map']);
		$substory = self::factory()->post->create(['post_type' => 'clouansp_substory']);

		$list = array_column($this->rest('GET', '/clouansp-transfer/v1/unresolved'), null, 'expects');
		$this->assertTrue($list['clouansp_map']['reconnectable']);

		// Wrong type first.
		$response = $this->rest_response('POST', '/clouansp-transfer/v1/unresolved/' . $list['clouansp_map']['id'], ['target' => $substory]);
		$this->assertSame(400, $response->get_status());

		$this->rest('POST', '/clouansp-transfer/v1/unresolved/' . $list['clouansp_map']['id'], ['target' => $map]);
		$this->rest('POST', '/clouansp-transfer/v1/unresolved/' . $list['clouansp_substory']['id'], ['target' => $substory]);

		$this->assertSame($map, (int) get_post_meta($story, '_clouansp_story_map_id', true));
		$this->assertSame($substory, (int) $this->table_rows('story_nodes', 'story_id', $story)[0]['substory_id']);
		$this->assertSame([], $this->rest('GET', '/clouansp-transfer/v1/unresolved'));
	}

	public function test_a_missing_child_map_region_is_created_on_reconnect(): void {
		$zip = $this->export(['map' => [$this->ids['map']]]);
		$this->delete_cns_content();
		$this->import($zip);

		$map = $this->find('clouansp_map', 'Continent');
		$this->assertSame([], $this->table_rows('map_hierarchy', 'parent_map_id', $map));

		$entry = array_values(array_filter($this->rest('GET', '/clouansp-transfer/v1/unresolved'), static fn($e) => $e['field'] === 'Map region'))[0];
		$child = self::factory()->post->create(['post_type' => 'clouansp_map']);
		$this->rest('POST', '/clouansp-transfer/v1/unresolved/' . $entry['id'], ['target' => $child]);

		$regions = $this->table_rows('map_hierarchy', 'parent_map_id', $map);
		$this->assertCount(1, $regions);
		$this->assertSame($child, (int) $regions[0]['child_map_id']);
		$this->assertCount(3, json_decode($regions[0]['nodes'], true));
	}

	public function test_content_links_are_listed_but_not_reconnectable(): void {
		$zip = $this->export(['wiki' => [$this->ids['wiki']]]);
		$this->delete_cns_content();
		$this->import($zip);

		$content = array_values(array_filter($this->rest('GET', '/clouansp-transfer/v1/unresolved'), static fn($e) => ! $e['reconnectable']));
		$this->assertNotEmpty($content);

		$response = $this->rest_response('POST', '/clouansp-transfer/v1/unresolved/' . $content[0]['id'], ['target' => $this->ids['page']]);
		$this->assertSame(400, $response->get_status());

		// The unresolved glossary link no longer points at an unrelated post.
		$this->assertStringContainsString('data-glossary-id="0"', get_post($this->find('clouansp_wiki', 'Kingdoms'))->post_content);
	}

	public function test_dismissing_removes_an_entry(): void {
		$this->import($this->orphaned_story_package());
		$list = $this->rest('GET', '/clouansp-transfer/v1/unresolved');

		$this->rest('DELETE', '/clouansp-transfer/v1/unresolved/' . $list[0]['id']);
		$this->assertCount(count($list) - 1, $this->rest('GET', '/clouansp-transfer/v1/unresolved'));
	}

	public function test_entries_of_deleted_posts_are_dropped(): void {
		$this->import($this->orphaned_story_package());
		wp_delete_post($this->find('clouansp_story', 'Voyage'), true);

		$this->assertSame([], $this->rest('GET', '/clouansp-transfer/v1/unresolved'));
	}

	public function test_reimporting_replaces_earlier_entries_for_the_same_posts(): void {
		$zip = $this->orphaned_story_package();
		$this->import($zip);
		$this->import($zip);

		$this->assertCount(2, clouansp_transfer_get_unresolved());
	}
}
