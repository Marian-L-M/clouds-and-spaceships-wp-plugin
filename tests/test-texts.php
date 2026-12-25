<?php
/**
 * Texts with "<" or "&": sanitizing stores them with HTML entities, pages and
 * editors have to show what was typed, and saving again must not change them.
 */
class Test_Clouansp_Texts extends Clouansp_Transfer_TestCase {

	private const MAPS    = '/clouansp-map-suite/v1/maps';
	private const STORIES = '/clouansp-story-suite/v1/stories';
	private const TYPED   = 'I <3 "maps" & more';

	private int $map;

	public function set_up(): void {
		parent::set_up();
		$this->map = $this->rest('POST', self::MAPS, ['title' => self::TYPED, 'status' => 'publish'])['map_id'];
	}

	private function page_data(int $map): array {
		$html = render_block(['blockName' => 'clouansp-map-suite/map', 'attrs' => ['mapId' => $map], 'innerBlocks' => [], 'innerHTML' => '', 'innerContent' => []]);
		preg_match('~<script type="application/json" data-clouansp-map>(.*?)</script>~s', $html, $found);
		return json_decode($found[1], true);
	}

	/** What the editor of a map or story starts with. */
	private function editor_data(string $id, int $post, callable $data): array {
		$_GET[$id] = (string) $post;
		$result    = $data();
		unset($_GET[$id]);
		return $result;
	}

	public function test_items_of_a_map(): void {
		$infobox = ['infobox_source' => 'manual', 'infobox_title' => self::TYPED];
		$items   = [
			'objects' => ['title' => self::TYPED] + $infobox,
			'areas'   => ['title' => self::TYPED, 'nodes' => '[{"x":0.1,"y":0.2},{"x":0.3,"y":0.4},{"x":0.2,"y":0.6}]'] + $infobox,
			'labels'  => ['text' => self::TYPED] + $infobox,
		];

		foreach ($items as $layer => $fields) {
			$text = $layer === 'labels' ? 'text' : 'title';
			$this->assertSame(self::TYPED, $this->rest('POST', self::MAPS . "/{$this->map}/{$layer}", $fields)[$text], $layer);

			$row  = $this->rest('GET', self::MAPS . "/{$this->map}/{$layer}")[0];
			$page = $this->page_data($this->map)[$layer][0];

			$this->assertSame([self::TYPED, self::TYPED], [$row[$text], $row['infobox_data']['title']], $layer);
			$this->assertSame([self::TYPED, self::TYPED, self::TYPED], [$page[$text], $page['infobox_data']['title'], $page['infobox_resolved']['title']], $layer);

			// Opened and saved again: the stored text is the same.
			$stored = fn(): string => $GLOBALS['wpdb']->get_var("SELECT {$text} FROM {$GLOBALS['wpdb']->prefix}clouansp_map_{$layer} WHERE id = {$row['id']}");
			$before = $stored();
			$this->assertStringContainsString('&lt;3', $before);
			$this->rest('POST', "/clouansp-map-suite/v1/{$layer}/{$row['id']}", [$text => $row[$text]] + $fields);
			$this->assertSame($before, $stored(), $layer);
		}
	}

	public function test_regions_and_titles_of_maps(): void {
		$parent = $this->rest('POST', self::MAPS, ['title' => 'Parent', 'status' => 'publish'])['map_id'];
		wp_update_post(['ID' => $this->map, 'post_excerpt' => 'Salt &amp; smoke']);
		$other = $this->rest('POST', self::MAPS, ['title' => 'Other', 'status' => 'publish'])['map_id'];
		$this->rest('POST', self::MAPS . "/{$parent}/hierarchy", ['child_map_id' => $this->map]);
		$this->rest('POST', self::MAPS . "/{$parent}/hierarchy", ['child_map_id' => $other, 'title_override' => self::TYPED, 'description_override' => self::TYPED]);

		foreach ([$this->rest('GET', self::MAPS . "/{$parent}/hierarchy"), $this->page_data($parent)['hierarchyRegions']] as $regions) {
			$this->assertSame([self::TYPED, 'Salt & smoke'], [$regions[0]['child_map_title'], $regions[0]['child_map_excerpt']]);
			$this->assertSame([self::TYPED, self::TYPED], [$regions[1]['title_override'], $regions[1]['description_override']]);
			$this->assertNull($regions[0]['title_override']);
		}
		$this->assertSame(self::TYPED, $this->editor_data('map_id', $this->map, 'clouansp_map_suite_editor_data')['title']);
	}

	public function test_story_editor(): void {
		$story = $this->rest('POST', self::STORIES, ['title' => self::TYPED, 'description' => "One\n" . self::TYPED, 'map_id' => $this->map])['storyId'];
		$this->rest('POST', self::STORIES . "/{$story}/nodes", ['title_override' => self::TYPED, 'excerpt_override' => "One\n" . self::TYPED]);
		$this->rest('POST', self::STORIES . "/{$story}/nodes", []);
		$this->rest('POST', self::STORIES . "/{$story}/paths", ['label' => self::TYPED]);

		$data = $this->rest('GET', self::STORIES . "/{$story}/data");

		$this->assertSame([self::TYPED, "One\n" . self::TYPED, self::TYPED], [$data['story']['title'], $data['story']['description'], $data['story']['mapTitle']]);
		$this->assertSame([self::TYPED, "One\n" . self::TYPED], [$data['nodes'][0]['titleOverride'], $data['nodes'][0]['excerptOverride']]);
		$this->assertNull($data['nodes'][1]['titleOverride']);
		$this->assertSame(self::TYPED, $data['paths'][0]['label']);
		$this->assertSame(self::TYPED, $this->editor_data('story_id', $story, 'clouansp_story_suite_editor_data')['title']);
	}

	/** Shown as "<b>" it would be a tag for the next save, which removes tags. */
	public function test_a_literal_tag_is_not_lost_on_the_next_save(): void {
		$label = $this->rest('POST', self::MAPS . "/{$this->map}/labels", ['text' => 'Write &lt;b&gt; for bold']);
		$this->assertSame('Write &lt;b&gt; for bold', $label['text']);

		$again = $this->rest('POST', "/clouansp-map-suite/v1/labels/{$label['id']}", ['text' => $label['text']]);
		$this->assertSame($label['text'], $again['text']);
	}
}
