<?php
/**
 * Content UUIDs (includes/uid.php).
 */
class Test_Clouansp_Uid extends Clouansp_Transfer_TestCase {

	public function test_cns_posts_get_a_uuid_when_saved(): void {
		foreach (CLOUANSP_UID_POST_TYPES as $post_type) {
			$id = self::factory()->post->create(['post_type' => $post_type]);
			$this->assertTrue(wp_is_uuid(get_post_meta($id, CLOUANSP_UID_META_KEY, true), 4), $post_type);
		}
	}

	public function test_other_post_types_are_left_alone(): void {
		$post = self::factory()->post->create();
		$page = self::factory()->post->create(['post_type' => 'page']);
		$this->assertSame('', get_post_meta($post, CLOUANSP_UID_META_KEY, true));
		$this->assertSame('', get_post_meta($page, CLOUANSP_UID_META_KEY, true));
	}

	public function test_auto_drafts_get_their_uuid_once_saved(): void {
		$id = self::factory()->post->create(['post_type' => 'clouansp_wiki', 'post_status' => 'auto-draft']);
		$this->assertSame('', get_post_meta($id, CLOUANSP_UID_META_KEY, true));

		wp_update_post(['ID' => $id, 'post_status' => 'draft']);
		$this->assertTrue(wp_is_uuid(get_post_meta($id, CLOUANSP_UID_META_KEY, true)));
	}

	public function test_saving_again_keeps_the_uuid(): void {
		$id  = self::factory()->post->create(['post_type' => 'clouansp_map']);
		$uid = get_post_meta($id, CLOUANSP_UID_META_KEY, true);

		wp_update_post(['ID' => $id, 'post_title' => 'Renamed']);
		$this->assertSame($uid, get_post_meta($id, CLOUANSP_UID_META_KEY, true));
	}

	public function test_backfill_gives_existing_posts_a_uuid(): void {
		// Posts from a version without UUIDs.
		$ids = self::factory()->post->create_many(3, ['post_type' => 'clouansp_story']);
		$ids[] = self::factory()->post->create(['post_type' => 'clouansp_wiki', 'post_status' => 'trash']);
		foreach ($ids as $id) {
			delete_post_meta($id, CLOUANSP_UID_META_KEY);
		}
		delete_option('clouansp_uid_backfilled');

		clouansp_uid_backfill();

		foreach ($ids as $id) {
			$this->assertTrue(wp_is_uuid(get_post_meta($id, CLOUANSP_UID_META_KEY, true)));
		}
		$this->assertNotEmpty(get_option('clouansp_uid_backfilled'));
	}

	public function test_backfill_does_nothing_once_complete(): void {
		update_option('clouansp_uid_backfilled', 1);
		$id = self::factory()->post->create(['post_type' => 'clouansp_wiki']);
		delete_post_meta($id, CLOUANSP_UID_META_KEY);

		clouansp_uid_backfill();
		$this->assertSame('', get_post_meta($id, CLOUANSP_UID_META_KEY, true));
	}

	public function test_find_post_by_uid(): void {
		$id  = self::factory()->post->create(['post_type' => 'clouansp_glossary']);
		$uid = get_post_meta($id, CLOUANSP_UID_META_KEY, true);

		$this->assertSame($id, clouansp_find_post_by_uid($uid, 'clouansp_glossary'));
		$this->assertSame(0, clouansp_find_post_by_uid($uid, 'clouansp_wiki'));
		$this->assertSame(0, clouansp_find_post_by_uid(wp_generate_uuid4(), 'clouansp_glossary'));
	}

	public function test_export_gives_a_copied_uuid_to_the_newer_post(): void {
		// A duplicator plugin copied the meta of the first post.
		$original = self::factory()->post->create(['post_type' => 'clouansp_wiki']);
		$copy     = self::factory()->post->create(['post_type' => 'clouansp_wiki']);
		$uid      = get_post_meta($original, CLOUANSP_UID_META_KEY, true);
		update_post_meta($copy, CLOUANSP_UID_META_KEY, $uid);

		clouansp_transfer_build_package(['wiki' => [$original, $copy]]);

		$this->assertSame($uid, get_post_meta($original, CLOUANSP_UID_META_KEY, true));
		$this->assertNotSame($uid, get_post_meta($copy, CLOUANSP_UID_META_KEY, true));
	}
}
