<?php
/**
 * Import (includes/transfer/import.php): updating in place, importing into a
 * site without the content, and version handling.
 */
class Test_Clouansp_Import extends Clouansp_Transfer_TestCase {

	public function set_up(): void {
		parent::set_up();
		$this->build_fixture();
	}

	public function test_reimport_on_the_same_site_updates_in_place(): void {
		$zip         = $this->export();
		$posts       = wp_count_posts('clouansp_wiki')->publish;
		$attachments = count(get_posts(['post_type' => 'attachment', 'post_status' => 'any', 'posts_per_page' => -1, 'fields' => 'ids']));

		$analysis = $this->analyse($zip);
		$this->assertSame(['update'], array_values(array_unique(array_column($analysis['items'], 'action'))));
		$this->assertSame(['import' => 0, 'reuse' => 2, 'missing' => 0], $analysis['media']);

		$report = $this->import($zip);

		$this->assertSame(0, $report['created']);
		$this->assertSame(7, $report['updated']);
		$this->assertSame([], $report['failures']);
		$this->assertSame($posts, wp_count_posts('clouansp_wiki')->publish);
		$this->assertCount($attachments, get_posts(['post_type' => 'attachment', 'post_status' => 'any', 'posts_per_page' => -1, 'fields' => 'ids']));

		// Rows are rebuilt, not duplicated.
		$this->assertCount(1, $this->table_rows('map_objects', 'map_id', $this->ids['map']));
		$this->assertCount(1, $this->table_rows('map_hierarchy', 'parent_map_id', $this->ids['map']));
		$this->assertCount(2, $this->table_rows('story_nodes', 'story_id', $this->ids['story']));
		$this->assertCount(1, $this->table_rows('story_edges', 'story_id', $this->ids['story']));
	}

	public function test_update_overwrites_changes_made_since_the_export(): void {
		$zip = $this->export();
		wp_update_post(['ID' => $this->ids['glossary'], 'post_title' => 'Changed here']);

		$this->import($zip);
		$this->assertSame('Aether', get_the_title($this->ids['glossary']));
	}

	public function test_import_into_a_site_without_the_content_remaps_every_reference(): void {
		$zip = $this->export();
		$this->delete_cns_content();

		$report = $this->import($zip);
		$this->assertSame(7, $report['created']);
		$this->assertSame(2, $report['mediaImported']);
		$this->assertSame(0, $report['unresolved']);
		$this->assertSame([], $report['failures']);

		$glossary  = $this->find('clouansp_glossary', 'Aether');
		$parent    = $this->find('clouansp_wiki', 'World');
		$wiki      = $this->find('clouansp_wiki', 'Kingdoms');
		$substory  = $this->find('clouansp_substory', 'Childhood');
		$map       = $this->find('clouansp_map', 'Continent');
		$child_map = $this->find('clouansp_map', 'Region');
		$story     = $this->find('clouansp_story', 'Voyage');
		$image     = (int) get_post_thumbnail_id($wiki);
		$icon      = (int) get_posts(['post_type' => 'attachment', 'post_mime_type' => 'image/svg+xml', 'fields' => 'ids'])[0];

		// Wiki: parent, terms, thumbnail, and the IDs inside its content.
		$post = get_post($wiki);
		$this->assertSame($parent, $post->post_parent);
		$this->assertSame(['lore'], wp_get_object_terms($wiki, 'category', ['fields' => 'slugs']));
		$this->assertNotSame($this->ids['image'], $image);
		$this->assertStringContainsString('data-glossary-id="' . $glossary . '"', $post->post_content);
		$this->assertStringContainsString('"id":' . $image, $post->post_content);
		$this->assertStringContainsString('wp-image-' . $image, $post->post_content);
		$this->assertStringContainsString(wp_get_attachment_url($image), $post->post_content);
		$this->assertStringContainsString('"postId":' . $parent, $post->post_content);

		// Map: settings and every row.
		$this->assertSame($image, (int) get_post_meta($map, '_clouansp_map_image_id', true));
		$this->assertSame(2000, (int) get_post_meta($map, '_clouansp_map_width', true));
		$object = $this->table_rows('map_objects', 'map_id', $map)[0];
		$this->assertSame($wiki, (int) $object['linked_post_id']);
		$this->assertSame($icon, (int) $object['icon_image_id']);
		$this->assertSame($image, json_decode($object['infobox_data'], true)['image_id']);
		$this->assertSame(40, json_decode($object['canvas_styles'], true)['size']);
		$this->assertSame($glossary, (int) $this->table_rows('map_areas', 'map_id', $map)[0]['linked_post_id']);
		$this->assertSame($this->ids['page'], (int) $this->table_rows('map_labels', 'map_id', $map)[0]['linked_post_id'], 'The page is matched by slug.');
		$this->assertSame($child_map, (int) $this->table_rows('map_hierarchy', 'parent_map_id', $map)[0]['child_map_id']);

		// Story: settings, paths, nodes, edges and the start node.
		$this->assertSame($map, (int) get_post_meta($story, '_clouansp_story_map_id', true));
		$this->assertSame($icon, (int) get_post_meta($story, '_clouansp_story_marker_icon_id', true));
		$this->assertSame('A journey.', get_post($story)->post_excerpt);
		$path  = $this->table_rows('story_paths', 'story_id', $story);
		$nodes = $this->table_rows('story_nodes', 'story_id', $story);
		$edges = $this->table_rows('story_edges', 'story_id', $story);
		$this->assertCount(1, $path);
		$this->assertCount(2, $nodes);
		$this->assertSame($path[0]['id'], $nodes[0]['path_id']);
		$this->assertSame($substory, (int) $nodes[0]['substory_id']);
		$this->assertSame('End', $nodes[1]['title_override']);
		$this->assertSame([$nodes[0]['id'], $nodes[1]['id']], [$edges[0]['from_node_id'], $edges[0]['to_node_id']]);
		$this->assertSame('#ff0000', $edges[0]['line_color']);
		$this->assertSame((int) $nodes[0]['id'], (int) get_post_meta($story, '_clouansp_story_start_node_id', true));

		// The icon keeps its library tag.
		$this->assertSame('1', get_post_meta($icon, '_clouansp_map_icon', true));
	}

	public function test_missing_parent_categories_are_created(): void {
		$realms = wp_insert_term('Realms', 'category')['term_id'];
		$sky    = wp_insert_term('Sky', 'category', ['parent' => $realms])['term_id'];
		$cities = wp_insert_term('Cities', 'category', ['parent' => $sky])['term_id'];
		wp_set_object_terms($this->ids['wiki'], [$cities], 'category');
		$zip = $this->export(['wiki' => [$this->ids['wiki']]]);
		array_map(static fn(int $id) => wp_delete_term($id, 'category'), [$cities, $sky, $realms]);

		$this->import($zip);

		$term = static fn(string $slug): WP_Term => get_term_by('slug', $slug, 'category');
		$this->assertSame($term('sky')->term_id, $term('cities')->parent);
		$this->assertSame($term('realms')->term_id, $term('sky')->parent);
		$this->assertSame(['Realms', 0], [$term('realms')->name, $term('realms')->parent]);
	}

	public function test_existing_categories_stay_as_they_are(): void {
		$realms = wp_insert_term('Realms', 'category')['term_id'];
		$sky    = wp_insert_term('Sky', 'category', ['parent' => $realms])['term_id'];
		$cities = wp_insert_term('Cities', 'category', ['parent' => $sky])['term_id'];
		wp_set_object_terms($this->ids['wiki'], [$cities], 'category');
		$zip = $this->export(['wiki' => [$this->ids['wiki']]]);
		wp_delete_term($cities, 'category');
		wp_update_term($sky, 'category', ['name' => 'My sky', 'parent' => 0]);

		$this->import($zip);

		$this->assertSame($sky, get_term_by('slug', 'cities', 'category')->parent);
		$this->assertSame(['My sky', 0], [get_term($sky)->name, get_term($sky)->parent]);
	}

	public function test_files_that_only_name_the_parent_category_still_work(): void {
		$parent = wp_insert_term('Realms', 'category')['term_id'];
		$child  = wp_insert_term('Sky', 'category', ['parent' => $parent])['term_id'];
		wp_set_object_terms($this->ids['wiki'], [$child], 'category');
		$zip = $this->export(['wiki' => [$this->ids['wiki']]]);
		$this->edit_package($zip, static function (array &$docs): void {
			unset($docs['wiki.json'][0]['terms']['category'][0]['ancestors']);
		});
		wp_delete_term($child, 'category');

		$this->import($zip);

		$this->assertSame($parent, get_term_by('slug', 'sky', 'category')->parent);
	}

	public function test_statuses_the_save_endpoints_refuse_are_kept(): void {
		wp_update_post(['ID' => $this->ids['map'], 'post_status' => 'pending']);
		$zip = $this->export();
		$this->delete_cns_content();

		$this->import($zip);
		$this->assertSame('pending', get_post_status($this->find('clouansp_map', 'Continent')));
	}

	public function test_unknown_authors_fall_back_to_the_importing_user(): void {
		$zip = $this->export(['glossary' => [$this->ids['glossary']]]);
		$this->edit_package($zip, static function (array &$docs): void {
			$docs['glossary.json'][0]['author'] = 'nobody-here';
		});
		$this->delete_cns_content();

		$this->import($zip);
		$this->assertSame($this->admin, (int) get_post($this->find('clouansp_glossary', 'Aether'))->post_author);
	}

	public function test_newer_package_formats_are_refused(): void {
		$zip = $this->export(['glossary' => [$this->ids['glossary']]]);
		$this->edit_package($zip, static function (array &$docs): void {
			$docs['manifest.json']['format'] = CLOUANSP_TRANSFER_FORMAT + 1;
		});

		$result = clouansp_transfer_read_package($zip);
		$this->assertWPError($result);
		$this->assertSame('newer_format', $result->get_error_code());
	}

	public function test_version_mismatches_are_reported(): void {
		$zip = $this->export(['glossary' => [$this->ids['glossary']]]);
		$this->edit_package($zip, static function (array &$docs): void {
			$docs['manifest.json']['plugin_version'] = '99.0.0';
			$docs['manifest.json']['db_version']     = '0.9.0';
		});

		$warnings = $this->analyse($zip)['warnings'];
		$this->assertCount(2, $warnings);
		$this->assertStringContainsString('99.0.0', $warnings[0]);
		$this->assertStringContainsString('0.9.0', $warnings[1]);
	}

	public function test_matching_versions_produce_no_warnings(): void {
		$this->assertSame([], $this->analyse($this->export(['glossary' => [$this->ids['glossary']]]))['warnings']);
	}

	public function test_items_of_a_switched_off_feature_are_reported(): void {
		$zip = $this->export();
		unregister_post_type('clouansp_glossary');
		$glossary_off = $this->analyse($zip)['warnings'];
		$maps_only    = $this->analyse($this->export(['map' => [$this->ids['child_map']]]))['warnings'];
		clouansp_wiki_register_glossary_post_type();

		$this->assertCount(1, $glossary_off);
		$this->assertStringContainsString('glossary is switched off', $glossary_off[0]);
		$this->assertSame([], $maps_only);
	}

	public function test_malformed_items_are_skipped(): void {
		$zip = $this->export(['glossary' => [$this->ids['glossary']]]);
		$this->edit_package($zip, static function (array &$docs): void {
			$docs['glossary.json'][] = ['id' => 5, 'uid' => 'not-a-uuid', 'post_type' => 'clouansp_glossary'];
			$docs['glossary.json'][] = 'garbage';
		});

		$package = clouansp_transfer_read_package($zip);
		$this->assertCount(1, $package['items']['glossary']);
	}
}
