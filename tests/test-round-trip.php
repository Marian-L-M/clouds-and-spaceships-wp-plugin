<?php
/**
 * The sample content (class-sample-content.php), exported, imported into a site
 * without it and exported again: nothing may get lost or change.
 */

require_once __DIR__ . '/class-sample-content.php';

class Test_Clouansp_Round_Trip extends Clouansp_Transfer_TestCase {

	/** Fields that hold the ID of a post or an attachment. */
	private const ID_FIELDS = ['id', 'parent', 'thumbnail', 'map_id', 'child_map_id', 'linked_post_id', 'substory_id', 'image_id', 'bg_image_id', 'infobox_image_id', 'icon_image_id', 'icon_id', 'marker_icon_id'];

	/** @var array<string, int[]> */
	private array $sample;

	public function set_up(): void {
		parent::set_up();
		$this->sample = (new Clouansp_Sample_Content())->create();
	}

	public function test_there_are_ten_of_everything_and_no_field_is_forgotten(): void {
		foreach ($this->sample as $type => $ids) {
			$this->assertGreaterThanOrEqual(10, count($ids), $type);
			$this->assertSame($ids, array_filter(array_unique($ids)), $type);
		}

		$files = $this->package()['files'];
		$rows  = ['media' => array_values($files['index.json']['media']), 'variable' => $files['variable.json']];
		foreach (array_keys(CLOUANSP_TRANSFER_POST_TYPES) as $type) {
			$this->assertCount(10, $files["{$type}.json"], $type);
			foreach ($files["{$type}.json"] as $item) {
				$parts = array_intersect_key($item, array_flip(['settings', 'objects', 'areas', 'labels', 'hierarchy', 'paths', 'nodes', 'edges']));
				foreach ($parts as $part => $values) {
					$key        = "{$type} {$part}";
					$rows[$key] = array_merge($rows[$key] ?? [], $part === 'settings' ? [$values] : $values);
				}
				$item = array_diff_key($item, $parts);
				$rows[$type][] = $item;
			}
		}

		// Only wiki articles have a parent and an order, maps and substories have
		// no terms, and paths have no order of their own yet.
		$unused = ['media missing', 'story paths sort_order'];
		foreach (array_keys(CLOUANSP_TRANSFER_POST_TYPES) as $type) {
			$type === 'wiki' || array_push($unused, "{$type} parent", "{$type} menu_order");
		}
		array_push($unused, 'map terms', 'substory terms');

		foreach ($rows as $kind => $entries) {
			foreach (array_keys(array_merge(...$entries)) as $field) {
				if (! in_array("{$kind} {$field}", $unused, true)) {
					$this->assertNotEmpty(array_filter(array_column($entries, $field)), "{$kind}: no entry fills {$field}.");
				}
			}
		}
	}

	public function test_every_choice_is_used(): void {
		$files = $this->package()['files'];
		$used  = static function (string $type, string $part, string $field) use ($files): array {
			$values = array_unique(array_column(array_merge(...array_column($files["{$type}.json"], $part)), $field));
			sort($values);
			return $values;
		};
		$all = static function (array $values): array {
			sort($values);
			return $values;
		};

		$this->assertSame($all(clouansp_map_suite_object_types()), $used('map', 'objects', 'type'));
		$this->assertSame($all(clouansp_map_suite_object_display_modes()), $used('map', 'objects', 'display_mode'));
		$this->assertSame($all(clouansp_map_suite_label_font_families()), $used('map', 'objects', 'style_font_family'));
		$this->assertSame($all(clouansp_map_suite_area_types()), $used('map', 'areas', 'type'));
		$this->assertSame($all(clouansp_map_suite_shape_types()), $used('map', 'areas', 'shape_type'));
		$this->assertSame($all(clouansp_map_suite_shape_types()), $used('map', 'hierarchy', 'shape_type'));
		$this->assertSame(['centered', 'indicator'], $used('map', 'labels', 'placement'));
		$this->assertSame(['manual', 'post'], $used('map', 'labels', 'infobox_source'));
		$this->assertSame(['icon', 'inherit', 'ring'], $used('story', 'paths', 'marker_type'));
		$this->assertSame(['icon', 'inherit', 'ring'], $used('story', 'nodes', 'marker_type'));
		$this->assertSame(['diamond', 'icon', 'round', 'square', 'thumbnail'], $used('story', 'nodes', 'icon_type'));
		$this->assertSame(['none', 'round', 'square'], $used('story', 'nodes', 'icon_bg_shape'));
		$this->assertSame(['dashed', 'dotted', 'solid'], $used('story', 'edges', 'line_style'));
	}

	public function test_nothing_is_lost_on_a_site_without_the_content(): void {
		$before = $this->comparable($this->package());
		$zip    = $this->export();
		$this->delete_cns_content();
		$this->delete_terms();

		$report = $this->import($zip);

		$this->assertSame([], $report['failures']);
		$this->assertSame(0, $report['unresolved']);
		$this->assertSame(0, $report['mediaMissing']);
		$this->assertSame(60, $report['created']);
		$this->assertSame(30, $report['mediaImported']);
		$this->assertSame($before, $this->comparable($this->package()));
	}

	public function test_nothing_changes_or_doubles_on_the_same_site(): void {
		$before = $this->comparable($this->package());

		$report = $this->import($this->export());

		$this->assertSame([], $report['failures']);
		$this->assertSame([0, 60, 0], [$report['created'], $report['updated'], $report['mediaImported']]);
		$this->assertSame($before, $this->comparable($this->package()));
	}

	public function test_the_blocks_show_the_imported_content(): void {
		$zip = $this->export();
		$this->delete_cns_content();
		$this->import($zip);
		wp_set_current_user(0);

		$article = apply_filters('the_content', get_post($this->find('clouansp_wiki', 'Cinder Reach'))->post_content);

		$this->assertStringContainsString('clouansp-map-canvas', $article);
		$this->assertStringContainsString('clouansp-story-canvas', $article);
		$this->assertStringContainsString('clouansp-infobox__title', $article);
		$this->assertStringContainsString('The unbroken layer of clouds below the Sky Realms.', $article);
		$this->assertStringContainsString('>3rd of Frostmoon, 731</span>, Cinder Reach', $article, 'Data variable in the text.');
		$this->assertStringContainsString('<dt>Founded</dt><dd><span><span class="clouansp-variable"', $article);
		$this->assertStringNotContainsString('>old</span>', $article, 'Neither the infobox row nor the map shows the saved value.');
		$this->assertStringContainsString('built on seven tethered islands', $article, 'Object infobox of a public article.');
		// The ninth article is private, the tenth a draft; both are connected to objects of this map.
		$this->assertStringNotContainsString('feared by every pilot', $article);
		$this->assertStringNotContainsString('where the wind herds graze', $article);
	}

	// ── Helpers ──────────────────────────────────────────────────────────────

	private function package(): array {
		return clouansp_transfer_build_package($this->select_all());
	}

	private function delete_terms(): void {
		foreach (['category', 'post_tag', 'clouansp_glossary_category'] as $taxonomy) {
			foreach (get_terms(['taxonomy' => $taxonomy, 'hide_empty' => false, 'fields' => 'ids']) as $term) {
				wp_delete_term($term, $taxonomy);
			}
		}
	}

	/**
	 * The documents of a package without what differs from site to site: UUIDs
	 * in place of post and attachment IDs, positions in place of row IDs.
	 */
	private function comparable(array $package): array {
		$files = $package['files'];
		$uids  = array_column(array_map(static fn(int $id, array $entry): array => [$id, $entry['uid']], array_keys($files['index.json']['posts'] + $files['index.json']['media']), $files['index.json']['posts'] + $files['index.json']['media']), 1, 0);
		$uid   = static fn(int $id): string => $id ? $uids[$id] : '';
		$sorted = static function (array $values): array {
			sort($values);
			return $values;
		};

		$result = [];
		foreach (array_keys(CLOUANSP_TRANSFER_POST_TYPES) as $type) {
			foreach ($files["{$type}.json"] as $item) {
				$paths = array_flip(array_column($item['paths'] ?? [], 'id'));
				$nodes = array_flip(array_column($item['nodes'] ?? [], 'id'));

				foreach (['paths', 'nodes', 'edges'] as $part) {
					foreach ($item[$part] ?? [] as $i => $row) {
						unset($item[$part][$i]['id']);
						foreach (['path_id' => $paths, 'from_node_id' => $nodes, 'to_node_id' => $nodes] as $field => $places) {
							if (isset($row[$field])) {
								$item[$part][$i][$field] = $places[$row[$field]];
							}
						}
					}
				}
				if (isset($item['settings']['start_node_id'])) {
					$item['settings']['start_node_id'] = $nodes[$item['settings']['start_node_id']];
				}

				array_walk_recursive($item, static function (&$value, $field) use ($uid): void {
					// The parent of a category is a name, not an ID.
					if (is_int($value) && in_array($field, self::ID_FIELDS, true)) {
						$value = $uid((int) $value);
					}
				});
				// The address of a glossary link is only a copy; the page puts in the current one.
				$item['content'] = preg_replace('/(<a class="clouansp-glossary-term") href="[^"]*"/', '$1', $item['content']);
				$item['content'] = preg_replace_callback('/(?<="id":|"mapId":|"storyId":|"postId":|wp-image-|data-glossary-id=")\d+/', static fn(array $m): string => $uid((int) $m[0]), $item['content']);
				$item['refs']    = ['posts' => $sorted(array_map($uid, $item['refs']['posts'])), 'media' => $sorted(array_map($uid, $item['refs']['media']))];
				$result[$type][$item['uid']] = $item;
			}
		}
		$result['variable'] = array_column($files['variable.json'], null, 'uid');
		$result['media'] = array_column($files['index.json']['media'], null, 'uid');
		$result['posts'] = array_column($files['index.json']['posts'], null, 'uid');
		foreach ($result as &$entries) {
			ksort($entries);
		}
		return $result;
	}
}
