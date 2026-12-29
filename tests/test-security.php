<?php
/**
 * Import / export security: permissions, untrusted package contents, and the
 * upload token.
 */
class Test_Clouansp_Transfer_Security extends Clouansp_Transfer_TestCase {

	public function set_up(): void {
		parent::set_up();
		$this->build_fixture();
	}

	/**
	 * Every route, with arguments that pass validation, which WordPress runs
	 * before the permission check.
	 */
	public function data_routes(): array {
		$token = ['token' => str_repeat('a', 32)];
		$entry = '/clouansp-transfer/v1/unresolved/00000000-0000-4000-8000-000000000000';
		return [
			'export items' => ['GET', '/clouansp-transfer/v1/export/items', []],
			'upload'       => ['POST', '/clouansp-transfer/v1/import/upload', []],
			'run'          => ['POST', '/clouansp-transfer/v1/import/run', $token],
			'cancel'       => ['POST', '/clouansp-transfer/v1/import/cancel', $token],
			'search'       => ['GET', '/clouansp-transfer/v1/import/search', []],
			'unresolved'   => ['GET', '/clouansp-transfer/v1/unresolved', []],
			'reconnect'    => ['POST', $entry, ['target' => 1]],
			'dismiss'      => ['DELETE', $entry, []],
		];
	}

	/**
	 * @dataProvider data_routes
	 */
	public function test_routes_require_manage_options(string $method, string $route, array $params): void {
		wp_set_current_user(0);
		$this->assertSame(401, $this->rest_response($method, $route, $params)->get_status());

		// Editors can edit every CNS post but may not import or export.
		wp_set_current_user(self::factory()->user->create(['role' => 'editor']));
		$this->assertSame(403, $this->rest_response($method, $route, $params)->get_status());
	}

	public function test_export_download_checks_capability_and_nonce(): void {
		wp_set_current_user(self::factory()->user->create(['role' => 'editor']));
		$this->expectException(WPDieException::class);
		clouansp_transfer_handle_export();
	}

	public function test_export_download_rejects_a_bad_nonce(): void {
		$_REQUEST['_wpnonce'] = 'invalid';
		$this->expectException(WPDieException::class);
		clouansp_transfer_handle_export();
	}

	public function test_content_is_filtered_for_users_without_unfiltered_html(): void {
		$zip = $this->export(['glossary' => [$this->ids['glossary']]]);
		$this->edit_package($zip, static function (array &$docs): void {
			$docs['glossary.json'][0]['content'] = '<p>Safe</p><script>alert(1)</script>';
			$docs['glossary.json'][0]['title']   = 'Aether<script>alert(1)</script>';
		});

		add_filter('map_meta_cap', static fn(array $caps, string $cap): array => $cap === 'unfiltered_html' ? ['do_not_allow'] : $caps, 10, 2);
		kses_init();

		$this->import($zip);
		$post = get_post($this->ids['glossary']);
		$this->assertStringNotContainsString('<script', $post->post_content);
		$this->assertStringNotContainsString('<script', $post->post_title);
		$this->assertStringContainsString('<p>Safe</p>', $post->post_content);
	}

	public function test_imported_svg_icons_are_sanitized(): void {
		$zip = $this->export(['icon' => [$this->ids['icon']]]);

		// Swap the packaged icon for one carrying a script.
		$zip_archive = new ZipArchive();
		$zip_archive->open($zip);
		$index = json_decode($zip_archive->getFromName('index.json'), true);
		$zip_archive->addFromString(
			$index['media'][$this->ids['icon']]['file'],
			'<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"><script>alert(2)</script><circle r="4"/></svg>'
		);
		$zip_archive->close();
		$this->delete_cns_content();

		$this->import($zip);
		$icon = (int) get_posts(['post_type' => 'attachment', 'post_mime_type' => 'image/svg+xml', 'fields' => 'ids'])[0];
		$svg  = (string) file_get_contents(get_attached_file($icon));

		$this->assertStringContainsString('<circle', $svg);
		$this->assertStringNotContainsString('<script', $svg);
		$this->assertStringNotContainsString('onload', $svg);
	}

	public function test_media_entries_are_only_read_from_the_media_folder(): void {
		$zip = $this->export(['wiki' => [$this->ids['wiki']]]);
		$this->edit_package($zip, function (array &$docs): void {
			$entry = &$docs['index.json']['media'][$this->ids['image']];
			$entry['file'] = '../' . $entry['file'];
		});
		$zip_archive = new ZipArchive();
		$zip_archive->open($zip);
		$zip_archive->addFromString('media/' . wp_generate_uuid4() . '.php', '<?php echo "pwned";');
		$zip_archive->close();
		$this->delete_cns_content();

		$report = $this->import($zip);
		$this->assertSame(0, $report['mediaImported']);
		$this->assertSame([], get_posts(['post_type' => 'attachment', 'fields' => 'ids']));
	}

	public function test_non_image_files_are_not_imported(): void {
		$zip = $this->export(['wiki' => [$this->ids['wiki']]]);
		$this->edit_package($zip, function (array &$docs): void {
			$entry = &$docs['index.json']['media'][$this->ids['image']];
			$entry['file']     = 'media/' . $entry['uid'] . '.php';
			$entry['filename'] = 'evil.php';
		});
		$this->delete_cns_content();

		$this->assertSame(0, $this->import($zip)['mediaImported']);
	}

	public function test_a_file_that_is_not_a_package_is_refused(): void {
		$path = wp_tempnam('not-a-package');
		file_put_contents($path, 'not a zip');
		$result = clouansp_transfer_read_package($path);
		wp_delete_file($path);

		$this->assertWPError($result);
		$this->assertSame('invalid_package', $result->get_error_code());
	}

	public function test_an_upload_can_only_be_run_by_its_uploader(): void {
		$zip   = $this->export(['glossary' => [$this->ids['glossary']]]);
		$token = wp_generate_password(32, false);
		set_transient('clouansp_import_' . $token, ['path' => $zip, 'user' => $this->admin + 1000], DAY_IN_SECONDS);

		$response = $this->rest_response('POST', '/clouansp-transfer/v1/import/run', ['token' => $token]);
		$this->assertSame(410, $response->get_status());
		$this->assertFileExists($zip);
	}

	public function test_a_run_deletes_the_upload(): void {
		$zip   = $this->export(['glossary' => [$this->ids['glossary']]]);
		$token = wp_generate_password(32, false);
		set_transient('clouansp_import_' . $token, ['path' => $zip, 'user' => $this->admin], DAY_IN_SECONDS);

		$this->rest('POST', '/clouansp-transfer/v1/import/run', ['token' => $token]);
		$this->assertFileDoesNotExist($zip);
		$this->assertFalse(get_transient('clouansp_import_' . $token));
	}

	public function test_malformed_tokens_are_rejected(): void {
		$response = $this->rest_response('POST', '/clouansp-transfer/v1/import/run', ['token' => '../../wp-config']);
		$this->assertSame(400, $response->get_status());
	}
}
