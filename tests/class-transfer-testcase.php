<?php
/**
 * Shared setup for the import / export tests: an administrator, a realistic
 * set of CNS content built through the plugin's own REST endpoints, and
 * helpers to export, edit and import packages.
 */

abstract class Clouansp_Transfer_TestCase extends WP_UnitTestCase {

	protected int $admin;

	/** IDs of the fixture content, by name. */
	protected array $ids = [];

	/** Zip files written by a test, deleted afterwards. */
	private array $zips = [];

	public function set_up(): void {
		parent::set_up();
		$this->admin = self::factory()->user->create(['role' => 'administrator']);
		wp_set_current_user($this->admin);
	}

	public function tear_down(): void {
		foreach ($this->zips as $zip) {
			if (file_exists($zip)) {
				wp_delete_file($zip);
			}
		}
		$this->remove_added_uploads();
		parent::tear_down();
	}

	// ── REST ──────────────────────────────────────────────────────────────────

	/** Dispatches a request as the current user and fails the test on an error. */
	protected function rest(string $method, string $route, array $params = []): array {
		$response = $this->rest_response($method, $route, $params);
		$this->assertFalse($response->is_error(), "{$method} {$route}: " . wp_json_encode($response->get_data()));
		return (array) $response->get_data();
	}

	protected function rest_response(string $method, string $route, array $params = []): WP_REST_Response {
		$request = new WP_REST_Request($method, $route);
		if ($method === 'GET') {
			$request->set_query_params($params);
		} else {
			$request->set_body_params($params);
		}
		return rest_do_request($request);
	}

	// ── Fixture ───────────────────────────────────────────────────────────────

	protected function make_image(string $name = 'pixel.png'): int {
		$path = get_temp_dir() . $name;
		$image = imagecreatetruecolor(400, 300);
		imagepng($image, $path);
		imagedestroy($image);

		$id = self::factory()->attachment->create_upload_object($path);
		wp_delete_file($path);
		return $id;
	}

	protected function make_svg_icon(string $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 10 10"><circle cx="5" cy="5" r="4"/></svg>'): int {
		$path = get_temp_dir() . 'icon.svg';
		file_put_contents($path, $svg);
		$id = self::factory()->attachment->create_upload_object($path);
		wp_delete_file($path);
		update_post_meta($id, '_clouansp_map_icon', '1');
		return $id;
	}

	/**
	 * Builds one of everything, with every kind of reference the exporter
	 * knows about: a wiki hierarchy with glossary links, an image block and
	 * a wiki card; two maps with objects, areas, labels and a region; and a
	 * story with a path, nodes, a styled edge and a start node.
	 */
	protected function build_fixture(): array {
		$ids = [];

		$ids['image'] = $this->make_image();
		$ids['icon']  = $this->make_svg_icon();
		$ids['page']  = self::factory()->post->create(['post_type' => 'page', 'post_title' => 'About', 'post_name' => 'about']);

		$ids['glossary'] = self::factory()->post->create(['post_type' => 'clouansp_glossary', 'post_title' => 'Aether']);
		$ids['wiki_parent'] = self::factory()->post->create(['post_type' => 'clouansp_wiki', 'post_title' => 'World']);

		$image_url = wp_get_attachment_url($ids['image']);
		$ids['wiki'] = self::factory()->post->create([
			'post_type'    => 'clouansp_wiki',
			'post_title'   => 'Kingdoms',
			'post_parent'  => $ids['wiki_parent'],
			'post_content' => implode("\n\n", [
				'<!-- wp:paragraph --><p>The <a class="clouansp-glossary-term" href="#" data-glossary-id="' . $ids['glossary'] . '">aether</a> flows.</p><!-- /wp:paragraph -->',
				'<!-- wp:image {"id":' . $ids['image'] . ',"sizeSlug":"full"} --><figure class="wp-block-image size-full"><img src="' . esc_url($image_url) . '" alt="" class="wp-image-' . $ids['image'] . '"/></figure><!-- /wp:image -->',
				'<!-- wp:clouansp-wiki-suite/wiki-card {"postId":' . $ids['wiki_parent'] . '} /-->',
			]),
		]);
		wp_set_object_terms($ids['wiki'], ['lore'], 'category');
		set_post_thumbnail($ids['wiki'], $ids['image']);

		$ids['substory'] = self::factory()->post->create(['post_type' => 'clouansp_substory', 'post_title' => 'Childhood']);

		$ids['child_map'] = $this->rest('POST', '/clouansp-map-suite/v1/maps', ['title' => 'Region', 'status' => 'publish'])['map_id'];
		$ids['map'] = $this->rest('POST', '/clouansp-map-suite/v1/maps', [
			'title'    => 'Continent',
			'status'   => 'publish',
			'width'    => 2000,
			'image_id' => $ids['image'],
		])['map_id'];

		$map = "/clouansp-map-suite/v1/maps/{$ids['map']}";
		$ids['object'] = $this->rest('POST', "{$map}/objects", [
			'title'            => 'Tower',
			'linked_post_id'   => $ids['wiki'],
			'icon_image_id'    => $ids['icon'],
			'infobox_image_id' => $ids['image'],
			'style_size'       => 40,
		])['id'];
		$ids['area'] = $this->rest('POST', "{$map}/areas", [
			'title'          => 'Plains',
			'nodes'          => '[{"x":0.1,"y":0.2},{"x":0.3,"y":0.4},{"x":0.2,"y":0.6}]',
			'linked_post_id' => $ids['glossary'],
		])['id'];
		$ids['label'] = $this->rest('POST', "{$map}/labels", [
			'text'           => 'Sea',
			'linked_post_id' => $ids['page'],
		])['id'];
		$this->rest('POST', "{$map}/hierarchy", [
			'child_map_id' => $ids['child_map'],
			'nodes'        => '[{"x":0.5,"y":0.5},{"x":0.6,"y":0.5},{"x":0.6,"y":0.6}]',
		]);

		$ids['story'] = $this->rest('POST', '/clouansp-story-suite/v1/stories', [
			'title'          => 'Voyage',
			'description'    => 'A journey.',
			'status'         => 'publish',
			'map_id'         => $ids['map'],
			'marker_icon_id' => $ids['icon'],
		])['storyId'];

		$story = "/clouansp-story-suite/v1/stories/{$ids['story']}";
		$ids['path']  = $this->rest('POST', "{$story}/paths", ['label' => 'Main'])['id'];
		$ids['node1'] = $this->rest('POST', "{$story}/nodes", ['path_id' => $ids['path'], 'substory_id' => $ids['substory'], 'x' => 0.2])['id'];
		$ids['node2'] = $this->rest('POST', "{$story}/nodes", ['path_id' => $ids['path'], 'title_override' => 'End', 'x' => 0.8])['id'];
		$ids['edge']  = $this->rest('POST', '/clouansp-story-suite/v1/edges', ['story_id' => $ids['story'], 'from_node_id' => $ids['node1'], 'to_node_id' => $ids['node2']])['id'];
		$this->rest('PATCH', "/clouansp-story-suite/v1/edges/{$ids['edge']}", ['line_color' => '#ff0000']);
		update_post_meta($ids['story'], '_clouansp_story_start_node_id', $ids['node1']);

		return $this->ids = $ids;
	}

	// ── Packages ──────────────────────────────────────────────────────────────

	/** Everything the export screen offers, all selected. */
	protected function select_all(): array {
		$selection = [];
		foreach ($this->rest('GET', '/clouansp-transfer/v1/export/items')['types'] as $type) {
			$selection[$type['key']] = array_column($type['items'], 'id');
		}
		return $selection;
	}

	/** Exports a selection to a zip and returns its path. */
	protected function export(?array $selection = null): string {
		$path = clouansp_transfer_write_zip(clouansp_transfer_build_package($selection ?? $this->select_all()));
		$this->assertIsString($path);
		return $this->zips[] = $path;
	}

	/**
	 * Lets a test edit a package's JSON documents in place.
	 *
	 * @param callable(array<string, mixed>&): void $edit Receives the documents by file name.
	 */
	protected function edit_package(string $zip_path, callable $edit): void {
		$zip = new ZipArchive();
		$zip->open($zip_path);
		$docs = [];
		for ($i = 0; $i < $zip->numFiles; $i++) {
			$name = $zip->getNameIndex($i);
			if (str_ends_with($name, '.json')) {
				$docs[$name] = json_decode($zip->getFromName($name), true);
			}
		}
		$edit($docs);
		foreach ($docs as $name => $doc) {
			$zip->addFromString($name, wp_json_encode($doc));
		}
		$zip->close();
	}

	/** Reads and imports a package, failing the test if it cannot be read. */
	protected function import(string $zip_path, array $resolutions = []): array {
		$package = clouansp_transfer_read_package($zip_path);
		$this->assertIsArray($package, is_wp_error($package) ? $package->get_error_message() : '');
		return clouansp_transfer_run($package, $resolutions);
	}

	protected function analyse(string $zip_path): array {
		$package = clouansp_transfer_read_package($zip_path);
		$this->assertIsArray($package);
		return clouansp_transfer_analyse($package);
	}

	/** Deletes all CNS content and media, as on a site that never had it. */
	protected function delete_cns_content(): void {
		foreach (get_posts(['post_type' => CLOUANSP_UID_POST_TYPES, 'post_status' => 'any', 'posts_per_page' => -1, 'fields' => 'ids']) as $id) {
			wp_delete_post($id, true);
		}
		foreach (get_posts(['post_type' => 'attachment', 'post_status' => 'any', 'posts_per_page' => -1, 'fields' => 'ids']) as $id) {
			wp_delete_attachment($id, true);
		}
		$GLOBALS['wpdb']->query("DELETE FROM {$GLOBALS['wpdb']->prefix}clouansp_variables");
		wp_cache_set_last_changed(CLOUANSP_VARIABLES_CACHE);
	}

	protected function find(string $post_type, string $title): int {
		$ids = get_posts(['post_type' => $post_type, 'title' => $title, 'post_status' => 'any', 'fields' => 'ids', 'posts_per_page' => 2]);
		$this->assertCount(1, $ids, "Expected exactly one {$post_type} titled {$title}.");
		return (int) $ids[0];
	}

	protected function table_rows(string $table, string $column, int $id): array {
		global $wpdb;
		return $wpdb->get_results(
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- test helper; $table and $column are literals from the tests.
			$wpdb->prepare("SELECT * FROM {$wpdb->prefix}clouansp_{$table} WHERE {$column} = %d ORDER BY id", $id),
			ARRAY_A
		);
	}
}
