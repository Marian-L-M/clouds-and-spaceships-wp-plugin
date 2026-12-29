<?php
/**
 * What a public map or story must not reveal: posts, maps and substories the
 * visitor may not see. The tests look at the finished HTML of the blocks.
 */
class Test_Clouansp_Visibility extends Clouansp_Transfer_TestCase {

	private const MAPS    = '/clouansp-map-suite/v1/maps';
	private const STORIES = '/clouansp-story-suite/v1/stories';

	private int $map;
	private int $story;

	public function set_up(): void {
		parent::set_up();
		$this->map   = $this->make_map('World');
		$this->story = $this->rest('POST', self::STORIES, ['title' => 'Voyage', 'status' => 'publish', 'map_id' => $this->map])['storyId'];
	}

	private function make_map(string $title, string $status = 'publish'): int {
		return $this->rest('POST', self::MAPS, [
			'title'    => $title,
			'status'   => $status,
			'image_id' => $this->make_image(sanitize_title($title) . '.png'),
		])['map_id'];
	}

	/** A post whose every part has a word that can be looked for. */
	private function secret_post(array $fields = []): int {
		$id = self::factory()->post->create($fields + [
			'post_title'   => 'Secret title',
			'post_excerpt' => 'Secret excerpt',
			'post_content' => '<!-- wp:clouansp-wiki-suite/infobox --><!-- wp:paragraph --><p>Secret infobox</p><!-- /wp:paragraph --><!-- /wp:clouansp-wiki-suite/infobox -->',
		]);
		set_post_thumbnail($id, $this->make_image('secret-thumb.png'));
		return $id;
	}

	private function connect(int $post_id, array $fields = []): int {
		return $this->rest('POST', self::MAPS . "/{$this->map}/objects", $fields + [
			'title'          => 'Tower',
			'infobox_source' => 'post',
			'infobox_title'  => 'Old manual title',
			'linked_post_id' => $post_id,
		])['id'];
	}

	private function render(string $block, array $attributes, int $user): string {
		wp_set_current_user($user);
		$html = render_block(['blockName' => $block, 'attrs' => $attributes, 'innerBlocks' => [], 'innerHTML' => '', 'innerContent' => []]);
		wp_set_current_user($this->admin);
		$this->assertNotSame('', $html, $block);
		return $html;
	}

	private function story_html(int $user = 0): string {
		return $this->render('clouansp-story-suite/story', ['storyId' => $this->story], $user);
	}

	/** The map and the story as a user sees them, 0 for a visitor. */
	private function pages(int $user = 0): array {
		return [
			'map'   => $this->render('clouansp-map-suite/map', ['mapId' => $this->map], $user),
			'story' => $this->story_html($user),
		];
	}

	private function map_data(int $user = 0): array {
		preg_match('~<script type="application/json" data-clouansp-map>(.*?)</script>~s', $this->pages($user)['map'], $found);
		return json_decode($found[1], true);
	}

	private function story_data(int $user = 0): array {
		preg_match('~data-story-data="([^"]*)"~', $this->story_html($user), $found);
		return json_decode(html_entity_decode($found[1], ENT_QUOTES), true);
	}

	// ── Connected posts ──────────────────────────────────────────────────────

	public function test_a_published_post_is_shown(): void {
		$this->connect($this->secret_post());

		$infobox = $this->map_data()['objects'][0]['infobox_resolved'];

		$this->assertSame('Secret title', $infobox['title']);
		$this->assertSame('Secret excerpt', $infobox['excerpt']);
		$this->assertStringContainsString('secret-thumb', $infobox['image_url']);
		$this->assertStringContainsString('Secret infobox', implode('', $infobox['infoboxes']));
		$this->assertNotSame('', $infobox['post_url']);
		$this->assertStringContainsString('Secret title', $this->pages()['story']);
	}

	/** @dataProvider hidden_statuses */
	public function test_a_hidden_post_leaves_no_trace(string $status): void {
		$post = $this->secret_post();
		$this->connect($post);
		$this->rest('POST', self::MAPS . "/{$this->map}/areas", ['title' => 'Plains', 'nodes' => '[{"x":0.1,"y":0.2},{"x":0.3,"y":0.4},{"x":0.2,"y":0.6}]', 'linked_post_id' => $post]);
		$this->rest('POST', self::MAPS . "/{$this->map}/labels", ['text' => 'Sea', 'infobox_source' => 'post', 'linked_post_id' => $post]);
		$status === 'trash' ? wp_trash_post($post) : wp_update_post(['ID' => $post, 'post_status' => $status]);

		foreach ([0, self::factory()->user->create(['role' => 'subscriber'])] as $user) {
			foreach ($this->pages($user) as $page => $html) {
				$this->assertDoesNotMatchRegularExpression('/secret/i', $html, $page);
				$this->assertStringNotContainsString('p=' . $post, $html, $page);
			}
			$this->assertSame('', $this->map_data($user)['objects'][0]['infobox_resolved']['title']);
			$this->assertSame('', $this->story_data($user)['mapData']['objects'][0]['infobox_resolved']['title']);
		}
	}

	public function hidden_statuses(): array {
		return ['draft' => ['draft'], 'pending' => ['pending'], 'private' => ['private'], 'trash' => ['trash']];
	}

	public function test_users_who_can_read_the_post_see_it(): void {
		$post = $this->secret_post(['post_status' => 'draft']);
		$this->connect($post);

		$this->assertSame('Secret title', $this->map_data($this->admin)['objects'][0]['infobox_resolved']['title']);

		wp_trash_post($post);
		$this->assertSame('', $this->map_data($this->admin)['objects'][0]['infobox_resolved']['title']);
	}

	public function test_a_manual_infobox_stays_when_its_post_is_hidden(): void {
		$this->connect($this->secret_post(['post_status' => 'draft']), ['infobox_source' => 'manual', 'infobox_title' => 'Written by hand']);

		$infobox = $this->map_data()['objects'][0]['infobox_resolved'];

		$this->assertSame('Written by hand', $infobox['title']);
		$this->assertSame('', $infobox['post_url']);
		$this->assertSame([], $infobox['infoboxes']);
	}

	public function test_a_password_hides_all_but_title_and_link(): void {
		$post = $this->secret_post(['post_password' => 'sesame']);
		$this->connect($post);

		$infobox = $this->map_data()['objects'][0]['infobox_resolved'];

		$this->assertSame('Secret title', $infobox['title']);
		$this->assertSame(get_permalink($post), $infobox['post_url']);
		$this->assertSame(['', '', []], [$infobox['excerpt'], $infobox['image_url'], $infobox['infoboxes']]);
		foreach ($this->pages() as $page => $html) {
			$this->assertDoesNotMatchRegularExpression('/secret (excerpt|infobox)|secret-thumb/i', $html, $page);
		}
	}

	public function test_the_editor_preview_shows_what_visitors_see(): void {
		$id = $this->connect($this->secret_post(['post_status' => 'draft']));

		$preview = $this->rest('GET', self::MAPS . "/{$this->map}/infoboxes")['objects']->{$id};

		$this->assertSame($this->map_data()['objects'][0]['infobox_resolved'], $preview);
		$this->assertSame('', $preview['title']);
	}

	// ── Infoboxes on both pages ──────────────────────────────────────────────

	/** What the pages hand to their scripts as the infoboxes of the only object. */
	private function infoboxes(): array {
		return [
			'map'   => $this->map_data()['objects'][0]['infobox_resolved'],
			'story' => $this->story_data()['mapData']['objects'][0]['infobox_resolved'],
		];
	}

	public function test_a_story_shows_the_same_infobox_as_its_map(): void {
		$this->connect($this->secret_post());

		$infoboxes = $this->infoboxes();

		$this->assertSame($infoboxes['map'], $infoboxes['story']);
		$this->assertSame('Secret excerpt', $infoboxes['story']['excerpt']);
		$this->assertStringContainsString('Secret infobox', $infoboxes['story']['infoboxes'][0]);
	}

	public function test_titles_and_excerpts_are_plain_text(): void {
		$this->connect(self::factory()->post->create([
			'post_title'   => 'Salt &amp; Smoke',
			'post_excerpt' => '',
			'post_content' => "<p>Don't sail &lt; 3 days.</p>" . str_repeat(' word', 80),
		]));

		foreach ($this->infoboxes() as $page => $infobox) {
			$this->assertSame('Salt & Smoke', $infobox['title'], $page);
			$this->assertStringStartsWith('Don’t sail < 3 days.', $infobox['excerpt'], $page);
			$this->assertStringEndsWith('[…]', $infobox['excerpt'], $page);
		}
	}

	public function test_escaped_html_in_an_infobox_stays_escaped(): void {
		$text = '<p>&lt;img src=x onerror=alert(1)&gt; &amp;lt; "quoted"</p>';
		$this->connect(
			self::factory()->post->create(['post_content' => "<!-- wp:clouansp-wiki-suite/infobox --><!-- wp:paragraph -->{$text}<!-- /wp:paragraph --><!-- /wp:clouansp-wiki-suite/infobox -->"]),
			['infobox_source' => 'manual', 'infobox_description' => $text]
		);

		foreach ($this->infoboxes() as $page => $infobox) {
			$this->assertStringContainsString('&lt;img src=x onerror=alert(1)&gt; &amp;lt; "quoted"', $infobox['content'], $page);
			$this->assertStringContainsString('&lt;img src=x onerror=alert(1)&gt; &amp;lt; "quoted"', $infobox['infoboxes'][0], $page);
		}
	}

	public function test_texts_of_a_story_are_plain_text(): void {
		$substory = self::factory()->post->create(['post_type' => 'clouansp_substory', 'post_title' => 'Salt &amp; Smoke', 'post_excerpt' => '']);
		wp_update_post(['ID' => $substory, 'post_content' => "Don't wait."]);
		$this->add_node(['substory_id' => $substory]);
		$this->add_node(['title_override' => 'We <3 maps']);
		$this->rest('POST', self::MAPS . "/{$this->map}/labels", ['text' => 'Depth <3 & "more"']);

		$data = $this->story_data();

		$this->assertSame(['Salt & Smoke', 'Don’t wait.'], [$data['nodes'][0]['substoryTitle'], $data['nodes'][0]['substoryExcerpt']]);
		$this->assertSame('We <3 maps', $data['nodes'][1]['titleOverride']);
		$this->assertSame('Depth <3 & "more"', $data['mapData']['labels'][0]['text']);
	}

	public function test_an_area_has_the_same_name_in_a_story_as_on_its_map(): void {
		$area = ['nodes' => '[{"x":0.1,"y":0.2},{"x":0.3,"y":0.4},{"x":0.2,"y":0.6}]'];
		$post = self::factory()->post->create(['post_title' => 'Article']);
		$this->rest('POST', self::MAPS . "/{$this->map}/areas", $area + ['title' => 'Plains', 'infobox_source' => 'post', 'linked_post_id' => $post]);
		$this->rest('POST', self::MAPS . "/{$this->map}/areas", $area + ['title' => 'Woods', 'infobox_source' => 'manual', 'infobox_title' => 'Dark woods']);
		$GLOBALS['wpdb']->insert($GLOBALS['wpdb']->prefix . 'clouansp_map_areas', ['map_id' => $this->map, 'title' => 'No infobox', 'nodes' => $area['nodes']]);

		// Both blocks and the story editor name an area with areaLabelText().
		$names  = static fn(array $areas): array => array_map(static fn(array $a): string => ($a['infobox_data']['title'] ?? '') ?: $a['title'], $areas);
		$editor = $this->rest('GET', self::STORIES . "/{$this->story}/data")['mapData']['areas'];

		$this->assertSame(['Plains', 'Dark woods', 'No infobox'], $names($this->map_data()['areas']));
		$this->assertSame(['Plains', 'Dark woods', 'No infobox'], $names($this->story_data()['mapData']['areas']));
		$this->assertSame(['Plains', 'Dark woods', 'No infobox'], $names($editor));
		$this->assertSame('Article', $this->story_data()['mapData']['areas'][0]['infobox_resolved']['title']);
	}

	// ── Linked maps ──────────────────────────────────────────────────────────

	/** @dataProvider hidden_map_statuses */
	public function test_a_story_hides_a_map_that_is_not_published(string $status): void {
		$post = $this->secret_post();
		$this->rest('POST', self::MAPS . "/{$this->map}/objects", ['title' => 'Secret tower', 'infobox_source' => 'post', 'linked_post_id' => $post]);
		$this->rest('POST', self::MAPS . "/{$this->map}/areas", ['title' => 'Secret plains', 'nodes' => '[{"x":0.1,"y":0.2},{"x":0.3,"y":0.4},{"x":0.2,"y":0.6}]']);
		$this->rest('POST', self::MAPS . "/{$this->map}/labels", ['text' => 'Secret sea']);
		$this->rest('POST', self::MAPS . "/{$this->map}/hierarchy", ['child_map_id' => $this->make_map('Secret child')]);
		$this->add_node(['title_override' => 'First step']);
		$shown = $this->story_data()['mapData'];
		$this->assertSame('World', $shown['title']);

		$status === 'trash' ? wp_trash_post($this->map) : wp_update_post(['ID' => $this->map, 'post_status' => $status]);

		$html = $this->story_html();
		$this->assertDoesNotMatchRegularExpression('/secret|World|world\.png/', $html);
		$this->assertStringContainsString('First step', $html);
		$this->assertSame(
			['width' => $shown['width'], 'aspectRatio' => $shown['aspectRatio'], 'bgColor' => $shown['bgColor']],
			$this->story_data()['mapData']
		);
		$this->assertSame($shown['objects'], $this->story_data($this->admin)['mapData']['objects']);
	}

	public function hidden_map_statuses(): array {
		return ['draft' => ['draft'], 'private' => ['private'], 'trash' => ['trash']];
	}

	public function test_the_story_editor_knows_the_status_of_the_map(): void {
		$draft = $this->make_map('Sketch', 'draft');

		$this->assertSame('publish', $this->rest('GET', self::STORIES . "/{$this->story}/data")['mapData']['status']);
		$this->assertSame('draft', $this->rest('GET', "/clouansp-story-suite/v1/maps/{$draft}/data")['status']);
	}

	public function test_parent_and_child_maps_follow_their_status(): void {
		foreach (['publish', 'private', 'draft'] as $status) {
			$child  = $this->make_map("Child {$status}", $status);
			$parent = $this->make_map("Parent {$status}", $status);
			$this->rest('POST', self::MAPS . "/{$this->map}/hierarchy", ['child_map_id' => $child]);
			$this->rest('POST', self::MAPS . "/{$parent}/hierarchy", ['child_map_id' => $this->map]);
		}

		$titles = fn(int $user): array => [
			array_column($this->map_data($user)['hierarchyRegions'], 'child_map_title'),
			array_column($this->map_data($user)['parentMaps'], 'title'),
		];

		$this->assertSame([['Child publish'], ['Parent publish']], $titles(0));
		$this->assertCount(3, $titles($this->admin)[0]);
		$this->assertCount(3, $titles($this->admin)[1]);
		$this->assertDoesNotMatchRegularExpression('/(child|parent)[ -](private|draft)/i', implode('', $this->pages()));
	}

	// ── Substories and the start node ────────────────────────────────────────

	private function add_node(array $fields = []): int {
		return $this->rest('POST', self::STORIES . "/{$this->story}/nodes", $fields)['id'];
	}

	public function test_a_password_protected_substory_shows_title_and_link(): void {
		$substory = $this->secret_post(['post_type' => 'clouansp_substory', 'post_password' => 'sesame']);
		$this->add_node(['substory_id' => $substory]);

		$node = $this->story_data()['nodes'][0];

		$this->assertSame('Secret title', $node['substoryTitle']);
		$this->assertSame(get_permalink($substory), $node['substoryUrl']);
		$this->assertNull($node['substoryExcerpt']);
		$this->assertNull($node['substoryThumbnailUrl']);
	}

	public function test_deleting_the_start_node_clears_the_setting(): void {
		$first = $this->add_node();
		$start = $this->add_node();
		update_post_meta($this->story, '_clouansp_story_start_node_id', $start);
		$this->assertSame($start, $this->story_data()['story']['startNodeId']);

		$this->rest('DELETE', "/clouansp-story-suite/v1/nodes/{$first}");
		$this->assertSame($start, (int) get_post_meta($this->story, '_clouansp_story_start_node_id', true));

		$this->rest('DELETE', "/clouansp-story-suite/v1/nodes/{$start}");
		$this->assertSame(0, (int) get_post_meta($this->story, '_clouansp_story_start_node_id', true));
	}

	public function test_a_start_node_that_is_gone_is_ignored(): void {
		$this->add_node();
		update_post_meta($this->story, '_clouansp_story_start_node_id', 999999);

		$this->assertNull($this->story_data()['story']['startNodeId']);
		$this->assertNull($this->rest('GET', self::STORIES . "/{$this->story}/data")['story']['startNodeId']);
	}
}
