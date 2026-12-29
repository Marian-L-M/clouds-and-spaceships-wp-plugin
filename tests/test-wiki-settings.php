<?php
/**
 * The Wiki and the Glossary tab save into one option. What a save must keep,
 * above all the very first one: WordPress cleans that value twice, because
 * update_option() passes its result on to add_option().
 */
class Test_Clouansp_Wiki_Settings extends WP_UnitTestCase {

	private const OPTION = 'clouansp_wiki_settings';

	public function set_up(): void {
		parent::set_up();
		clouansp_wiki_register_settings();
		delete_option(self::OPTION);
	}

	private function save(array $input): array {
		update_option(self::OPTION, $input);
		return get_option(self::OPTION);
	}

	public function test_layout_styles_follow_wiki_articles_and_embedded_columns(): void {
		$handle = 'clouansp-wiki-layout';
		$wiki   = self::factory()->post->create(['post_type' => 'clouansp_wiki']);

		$this->go_to(home_url('/'));
		do_action('enqueue_block_assets');
		$this->assertFalse(wp_style_is($handle));

		$columns = get_comment_delimited_block_content('core/columns', ['className' => 'clouansp-col__inner-wrapper'], '<div></div>');
		do_blocks($columns);
		$this->assertTrue(wp_style_is($handle));
		wp_dequeue_style($handle);

		$this->go_to(get_permalink($wiki));
		do_action('enqueue_block_assets');
		$this->assertTrue(wp_style_is($handle));
	}

	public function test_the_first_save_of_the_glossary_tab_turns_it_on_and_keeps_the_wikis(): void {
		$stored = $this->save(['_section' => 'glossary', 'glossary_enabled' => '1', 'glossary_slug' => 'terms', 'glossary_text_color' => '#112233']);

		$this->assertTrue($stored['glossary_enabled']);
		$this->assertSame('terms', $stored['glossary_slug']);
		$this->assertSame('#112233', $stored['glossary_text_color']);
		// Never saved, so the default applies: on.
		$this->assertArrayNotHasKey('wiki_enabled', $stored);
	}

	public function test_the_first_save_of_the_wiki_tab_keeps_its_input(): void {
		$stored = $this->save(['_section' => 'wiki', 'wiki_enabled' => '1', 'archive_slug' => 'lore', 'grid_columns_desktop' => '5']);

		$this->assertTrue($stored['wiki_enabled']);
		$this->assertFalse($stored['wiki_show_menu']);
		$this->assertSame(['lore', 5], [$stored['archive_slug'], $stored['grid_columns_desktop']]);
	}

	public function test_each_tab_leaves_the_other_one_alone(): void {
		$this->save(['_section' => 'wiki', 'wiki_enabled' => '1', 'archive_slug' => 'lore']);
		$stored = $this->save(['_section' => 'glossary', 'glossary_enabled' => '1']);
		$this->assertTrue($stored['wiki_enabled']);
		$this->assertSame('lore', $stored['archive_slug']);

		$stored = $this->save(['_section' => 'wiki', 'archive_slug' => 'atlas']);
		$this->assertFalse($stored['wiki_enabled']);
		$this->assertTrue($stored['glossary_enabled']);
	}

	public function test_saving_the_whole_option_keeps_both_parts(): void {
		$this->save(['_section' => 'wiki', 'wiki_enabled' => '1', 'archive_slug' => 'lore']);
		$both = $this->save(['_section' => 'glossary', 'glossary_enabled' => '1', 'glossary_slug' => 'terms']);
		delete_option(self::OPTION);

		$this->assertEquals($both, $this->save($both));
	}
}
