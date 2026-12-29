<?php
/**
 * Export (includes/transfer/export.php).
 */
class Test_Clouansp_Export extends Clouansp_Transfer_TestCase {

	public function set_up(): void {
		parent::set_up();
		$this->build_fixture();
	}

	public function test_package_contains_manifest_index_and_one_file_per_type(): void {
		$files = clouansp_transfer_build_package($this->select_all())['files'];

		$this->assertEqualSets(
			['manifest.json', 'index.json', 'wiki.json', 'glossary.json', 'substory.json', 'map.json', 'story.json', 'icon.json', 'variable.json'],
			array_keys($files)
		);
		$this->assertSame(CLOUANSP_TRANSFER_FORMAT, $files['manifest.json']['format']);
		$this->assertSame(CLOUANSP_VERSION, $files['manifest.json']['plugin_version']);
		$this->assertSame(CLOUANSP_DB_VERSION, $files['manifest.json']['db_version']);
		$this->assertSame(2, $files['manifest.json']['counts']['wiki']);
		$this->assertSame(2, $files['manifest.json']['counts']['map']);
	}

	public function test_zip_holds_the_documents_and_the_images(): void {
		$zip = new ZipArchive();
		$zip->open($this->export());

		$this->assertNotFalse($zip->locateName('manifest.json'));
		$media = json_decode($zip->getFromName('index.json'), true)['media'];
		foreach ([$this->ids['image'], $this->ids['icon']] as $id) {
			$this->assertNotFalse($zip->locateName($media[$id]['file']));
		}
		$zip->close();
	}

	public function test_settings_are_not_exported(): void {
		update_option('clouansp_wiki_settings', ['secret_marker' => 'do-not-export']);
		$files = clouansp_transfer_build_package($this->select_all())['files'];

		$this->assertStringNotContainsString('do-not-export', wp_json_encode($files));
	}

	public function test_only_selected_items_are_exported(): void {
		$files = clouansp_transfer_build_package(['story' => [$this->ids['story']]])['files'];

		$this->assertCount(1, $files['story.json']);
		$this->assertSame([], $files['map.json']);

		// The map is referenced, and listed as not included.
		$map = $files['index.json']['posts'][$this->ids['map']];
		$this->assertFalse($map['included']);
		$this->assertSame('clouansp_map', $map['post_type']);
		$this->assertSame(get_post_meta($this->ids['map'], CLOUANSP_UID_META_KEY, true), $map['uid']);
	}

	public function test_ids_of_the_wrong_type_are_ignored(): void {
		$files = clouansp_transfer_build_package(['map' => [$this->ids['wiki']], 'icon' => [$this->ids['image']]])['files'];

		$this->assertSame([], $files['map.json']);
		$this->assertSame([], $files['icon.json']);
	}

	public function test_trashed_posts_are_not_exported(): void {
		wp_trash_post($this->ids['glossary']);
		$files = clouansp_transfer_build_package(['glossary' => [$this->ids['glossary']]])['files'];

		$this->assertSame([], $files['glossary.json']);
	}

	public function test_map_rows_are_written_as_rest_parameters(): void {
		$files = clouansp_transfer_build_package(['map' => [$this->ids['map']]])['files'];
		$map   = $files['map.json'][0];

		$this->assertSame(2000, $map['settings']['width']);
		$this->assertSame($this->ids['image'], $map['settings']['image_id']);

		$object = $map['objects'][0];
		$this->assertSame('Tower', $object['title']);
		$this->assertSame(40, $object['style_size']);
		$this->assertSame($this->ids['wiki'], $object['linked_post_id']);
		$this->assertSame($this->ids['icon'], $object['icon_image_id']);
		$this->assertSame($this->ids['image'], $object['infobox_image_id']);

		$this->assertSame($this->ids['child_map'], $map['hierarchy'][0]['child_map_id']);
		$this->assertCount(1, $map['areas']);
		$this->assertCount(1, $map['labels']);
	}

	public function test_story_rows_keep_their_ids_for_remapping(): void {
		$story = clouansp_transfer_build_package(['story' => [$this->ids['story']]])['files']['story.json'][0];

		$this->assertSame($this->ids['map'], $story['settings']['map_id']);
		$this->assertSame($this->ids['node1'], $story['settings']['start_node_id']);
		$this->assertSame($this->ids['path'], $story['paths'][0]['id']);
		$this->assertSame($this->ids['path'], $story['nodes'][0]['path_id']);
		$this->assertSame($this->ids['substory'], $story['nodes'][0]['substory_id']);
		$this->assertSame($this->ids['node1'], $story['edges'][0]['from_node_id']);
		$this->assertSame('#ff0000', $story['edges'][0]['line_color']);
	}

	public function test_items_list_their_references(): void {
		$wiki = clouansp_transfer_build_package(['wiki' => [$this->ids['wiki']]])['files']['wiki.json'][0];

		$this->assertEqualSets([$this->ids['wiki_parent'], $this->ids['glossary']], $wiki['refs']['posts']);
		$this->assertSame([$this->ids['image']], $wiki['refs']['media']);
		$this->assertSame(['category' => [['slug' => 'lore', 'name' => 'lore', 'parent' => '', 'ancestors' => []]]], $wiki['terms']);
	}

	public function test_posts_outside_cns_are_indexed_by_slug_without_a_uuid(): void {
		$index = clouansp_transfer_build_package(['map' => [$this->ids['map']]])['files']['index.json'];
		$page  = $index['posts'][$this->ids['page']];

		$this->assertSame('', $page['uid']);
		$this->assertSame('about', $page['slug']);
		$this->assertSame('', get_post_meta($this->ids['page'], CLOUANSP_UID_META_KEY, true), 'Exporting must not write to non-CNS posts.');
	}

	public function test_references_to_deleted_posts_are_indexed_as_missing(): void {
		global $wpdb;
		$wpdb->update("{$wpdb->prefix}clouansp_story_nodes", ['substory_id' => 999999], ['id' => $this->ids['node1']]);

		$index = clouansp_transfer_build_package(['story' => [$this->ids['story']]])['files']['index.json'];
		$this->assertSame(['missing' => true], $index['posts'][999999]);
	}

	public function test_export_items_endpoint_lists_dependencies(): void {
		$data  = $this->rest('GET', '/clouansp-transfer/v1/export/items');
		$types = array_column($data['types'], null, 'key');
		$story = array_column($types['story']['items'], null, 'id')[$this->ids['story']];

		$this->assertContains($this->ids['map'], $story['deps']);
		$this->assertContains($this->ids['substory'], $story['deps']);
		// An object, so an empty list still encodes as {} for the UI.
		$posts = (array) $data['posts'];
		$this->assertSame('map', $posts[$this->ids['map']]['typeKey']);
		$this->assertNull($posts[$this->ids['page']]['typeKey']);
		$this->assertCount(1, $types['icon']['items']);
	}
}
