<?php
/**
 * Regions that link a map to its child maps.
 */
class Test_Clouansp_Map_Hierarchy extends Clouansp_Transfer_TestCase {

	private const API = '/clouansp-map-suite/v1';

	private function make_map(string $title): int {
		return $this->rest('POST', self::API . '/maps', ['title' => $title, 'status' => 'publish'])['map_id'];
	}

	private function update(int $region, array $fields): WP_REST_Response {
		return $this->rest_response('POST', self::API . "/hierarchy/{$region}", $fields);
	}

	public function test_a_region_can_get_another_child_map(): void {
		$world  = $this->make_map('World');
		$region = $this->rest('POST', self::API . "/maps/{$world}/hierarchy", ['child_map_id' => $this->make_map('North')]);
		$south  = $this->make_map('South');

		$answer = $this->update($region['id'], ['child_map_id' => $south, 'title_override' => 'The south']);

		$this->assertSame(200, $answer->get_status());
		$this->assertSame($south, $answer->get_data()['child_map_id']);
		$this->assertSame('South', $answer->get_data()['child_map_title']);
		$this->assertSame($south, (int) $this->table_rows('map_hierarchy', 'parent_map_id', $world)[0]['child_map_id']);
	}

	public function test_a_child_map_has_one_region_per_map(): void {
		$world = $this->make_map('World');
		$north = $this->make_map('North');
		$south = $this->make_map('South');
		$this->rest('POST', self::API . "/maps/{$world}/hierarchy", ['child_map_id' => $north]);
		$region = $this->rest('POST', self::API . "/maps/{$world}/hierarchy", ['child_map_id' => $south]);

		$answer = $this->update($region['id'], ['child_map_id' => $north, 'title_override' => 'Changed']);

		$this->assertSame(409, $answer->get_status());
		$row = $this->table_rows('map_hierarchy', 'child_map_id', $south)[0];
		$this->assertSame($world, (int) $row['parent_map_id']);
		$this->assertNull($row['title_override']);
	}

	public function test_a_map_cannot_become_its_own_child(): void {
		$world  = $this->make_map('World');
		$region = $this->rest('POST', self::API . "/maps/{$world}/hierarchy", ['child_map_id' => $this->make_map('North')]);

		$this->assertSame(400, $this->update($region['id'], ['child_map_id' => $world])->get_status());
		$this->assertSame(404, $this->update($region['id'], ['child_map_id' => 999999])->get_status());
	}

	public function test_a_region_stays_editable_after_its_child_map_is_gone(): void {
		$world  = $this->make_map('World');
		$north  = $this->make_map('North');
		$region = $this->rest('POST', self::API . "/maps/{$world}/hierarchy", ['child_map_id' => $north]);
		wp_trash_post($north);

		$answer = $this->update($region['id'], ['child_map_id' => $north, 'title_override' => 'Lost']);

		$this->assertSame(200, $answer->get_status());
		$this->assertSame('Lost', $answer->get_data()['title_override']);
	}
}
