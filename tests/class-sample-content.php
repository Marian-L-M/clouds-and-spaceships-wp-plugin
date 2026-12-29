<?php
defined('ABSPATH') || exit;

/**
 * Sample content: ten complete entries of every data type the plugin has, with
 * every field filled, every choice of every setting used at least once, and
 * links between all of them.
 *
 * To load it into the wp-env site (see README.md → Sample content):
 *
 *   npx wp-env run cli --env-cwd=wp-content/plugins/clouds-and-spaceships \
 *       wp eval-file tests/class-sample-content.php --user=admin
 *
 * The round-trip test (test-round-trip.php) exports and imports the same
 * content. Maps, stories and icons are created through the REST endpoints the
 * editors use, so they get the same validation.
 *
 * The ninth entry of a type is private and the tenth is a draft, so lists,
 * filters and the visibility rules have something to work on. Icons and rows
 * inside maps and stories have no status.
 */
class Clouansp_Sample_Content {

	private const MAPS    = '/clouansp-map-suite/v1/maps';
	private const STORIES = '/clouansp-story-suite/v1/stories';

	/**
	 * The first two maps are MasterMaps, which only have regions. The third has
	 * ten of everything else, the others one.
	 */
	private const MAP_TITLES = ['The Sky Realms', 'The Lower Realms', 'All places of the Sky Realms', 'Map of Duskwater', 'Map of the Eastwind Gate', 'Map of Fallowmere', 'Map of Gloamwood', 'Map of Highspire', 'Map of the Ivory Shoals', 'Map of the Jasper Steppe'];
	private const FULL_MAP   = 2;

	/** Name, excerpt and text of each place. Every place has an article. */
	private const PLACES = [
		['Aerilon', 'The capital of the Sky Realms, built on seven tethered islands.', 'Bridges of woven copper join the seven islands. At noon the whole city turns a hand’s width towards the sun.'],
		['Brightharbor', 'A port where cloud freighters unload before the evening wind.', 'Every pier has its own bell. Captains know the harbor by ear long before they see its lamps.'],
		['Cinder Reach', 'Volcanic peaks that break through the cloud sea.', 'The smiths of the Reach heat their forges with the mountain itself & pay for it in ash.'],
		['Duskwater', 'A lake that hangs in the shadow between two islands.', 'Its water falls upwards for one hour each evening. Nobody has mapped where it goes.'],
		['Eastwind Gate', 'The “Old Lock” that opens the trade lanes to the east.', 'Two towers hold a net of ropes across the wind. Ships wait days for the gate to open.'],
		['Fallowmere', 'Quiet farmland that drifts south every winter.', 'Fences here have hinges, because a field may meet a new neighbor each spring.'],
		['Gloamwood', 'A forest whose trees glow for a week in autumn.', 'Übernachtung only on the marked paths: the glow hides every other light, even a lantern.'],
		['Highspire', 'The observatory above the last cloud layer.', 'Its keepers write down the sky each night. The oldest book is <strong>older than the tower</strong>.'],
		['Ivory Shoals', 'Pale reefs of petrified cloud, feared by every pilot.', 'More than forty wrecks lie on the Shoals. Their owners still pay rent for the space.'],
		['Jasper Steppe', 'Red grassland where the wind herds graze.', 'The herds cannot be seen, only heard. Riders follow the bent grass.'],
	];

	/** Term, definition, category. */
	private const TERMS = [
		['Aether', 'The current that carries light things upwards.', 'Nature'],
		['Ballast stone', 'A stone that gets heavier the higher it is taken.', 'Stones'],
		['Cloud sea', 'The unbroken layer of clouds below the Sky Realms.', 'Nature'],
		['Drift season', 'The weeks in which untethered islands move.', 'Nature'],
		['Gale bell', 'A bell that rings before a storm, never during one.', 'Navigation'],
		['Lodestar', 'The one star that keeps its place all year.', 'Navigation'],
		['Mooring rite', 'The thanks a crew gives before it leaves the ship.', 'Customs'],
		['Skyship', 'Any ship that sails on the aether instead of water.', 'Navigation'],
		['Sunglass', 'Glass that stores daylight for about an hour.', 'Materials'],
		['Tetherline', 'The rope or chain that holds an island in its place.', 'Navigation'],
	];

	private const SUBSTORIES = [
		['The letter', 'Mira finds a letter that was never sent.'],
		['A ship with no name', 'The only captain who says yes has a ship nobody will insure.'],
		['The bells of Brightharbor', 'All bells ring at once, and that never happens.'],
		['Ash on the sails', 'The Larkspur crosses Cinder Reach by night.'],
		['The hour of rising water', 'At Duskwater the crew loses its map, upwards.'],
		['The pilot’s bargain', 'A stranger offers a way through the Ivory Shoals.'],
		['Forty wrecks', 'One of the wrecks on the Shoals has a light on.'],
		['What the keeper wrote', 'The oldest book in Highspire has a page about Mira.'],
		['The open gate', 'The Eastwind Gate opens for a ship that is not on any list.'],
		['Home on the evening wind', 'The letter arrives, eleven years late.'],
	];

	/** Title and description. */
	private const STORIES_TEXT = [
		['The voyage of the Larkspur', 'A letter, a ship without a name, and the long way home.'],
		['The harbor strike', 'For nine days no bell rings in Brightharbor.'],
		['A forge for the queen', 'The best smith of the Reach refuses a crown.'],
		['Where the lake goes', 'Two children follow the rising water of Duskwater.'],
		['The gatekeeper’s daughter', 'She knows every knot of the “Old Lock”, and one more.'],
		['Winter on Fallowmere', 'The farm drifts too far south & meets a neighbor nobody expected.'],
		['Seven nights of light', 'A week in the glowing forest, told by a botanist.'],
		['The empty page', 'One night is missing in the books of Highspire.'],
		['Rent for a wreck', 'An heir visits the ship that ruined the family.'],
		['The rider who listened', 'How the first wind herd was found.'],
	];

	/** Name, type, value or formula, category, description and further fields. */
	private const VARIABLES = [
		['Current year', 'number', '745', 'Dates', 'The year most articles are written from.', []],
		['Founding of Aerilon', 'number', '412', 'Dates', 'First tether.', []],
		['Coronation day', 'text', '3rd of Frostmoon, 731', 'Dates', 'Queen Ysolde.', []],
		['Population of the capital', 'number', '184200', 'Numbers', 'Seven islands together.', ['thousands' => true]],
		['Number of islands', 'number', '7', 'Numbers', 'Only the tethered ones.', []],
		['Ruler of the realms', 'text', 'Queen Ysolde <the Second> & council', 'People', 'Full title.', []],
		['Height of the tower', 'number', '1284.5', 'Numbers', 'In fathoms.', []],
		['Age of the capital', 'calculated', 'current_year - founding_of_aerilon', 'Dates', 'Changes with the current year.', []],
		['People per island', 'calculated', 'population_of_the_capital / number_of_islands', 'Numbers', 'Rounded.', ['decimals' => 1, 'thousands' => true]],
		['Years to the jubilee', 'calculated', '100 - (current_year - founding_of_aerilon) % 100', '', 'Every hundred years.', []],
	];

	/** Name and drawing of each icon, on a 24 × 24 grid. */
	private const ICONS = [
		['Tower', '<path d="M7 22V9h10v13zM6 3h3v2h2V3h2v2h2V3h3v5H6z"/>'],
		['Anchor', '<path d="M12 2a3 3 0 0 1 1 5.8V19c3-.4 5-2 5.600-5H21c-.6 5-4 8-9 8s-8.400-3-9-8h2.400c.6 3 2.600 4.600 5.600 5V7.800A3 3 0 0 1 12 2z"/>'],
		['Star', '<path d="M12 2l3 7 7 .5-5.500 4.700L18.300 22 12 17.700 5.700 22l1.800-7.800L2 9.500 9 9z"/>'],
		['House', '<path d="M12 3l9 8h-2v10h-5v-6h-4v6H5V11H3z"/>'],
		['Tree', '<path d="M12 2l7 9h-4l5 7h-7v4h-2v-4H4l5-7H5z"/>'],
		['Flag', '<path d="M5 2h2v2h12l-3 4 3 4H7v10H5z"/>'],
		['Skyship', '<path d="M12 2l8 11H12zM10 5v8H4zM2 15h20l-4 6H6z"/>'],
		['Gem', '<path d="M7 3h10l5 6-10 12L2 9z"/>'],
		['Crown', '<path d="M2 6l5 5 5-8 5 8 5-5-2 13H4z"/>'],
		['Compass', '<circle cx="12" cy="12" r="10"/><path fill="#fff" d="M12 4l3 8-3 8-3-8z"/>'],
	];

	private const LABELS = ['Cloud Sea', 'Copper Bridges', 'Ash Belt', 'The Rising', 'Trade Lane East', 'Winter Drift', 'Glow Line', 'Upper Sky', 'Here be wrecks!', 'Wind herds'];

	private const COLORS = ['#e8a020', '#2271b1', '#c0392b', '#16a085', '#8e44ad', '#7f8c2d', '#d35400', '#2c3e8f', '#b8a99a', '#a04040'];

	private const WIDTHS = [2000, 1600, 1200, 1000, 1800, 900, 1500, 1400, 1100, 1300];
	private const RATIOS = [1.6, 1.0, 0.75, 1.7778, 2.0, 1.5, 0.8, 1.3333, 1.25, 1.0];

	/** @var array<string, int[]> Post or row IDs by type, in the order of the lists above. */
	private array $ids = [];

	/** Whether the content is already on this site. */
	public static function exists(): bool {
		return (bool) get_posts(['post_type' => 'clouansp_map', 'title' => self::MAP_TITLES[0], 'post_status' => 'any', 'fields' => 'ids']);
	}

	/**
	 * Creates everything as the current user, who has to be an administrator.
	 *
	 * @return array<string, int[]> The new IDs by type.
	 */
	public function create(): array {
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$this->ids = array_fill_keys(['image', 'map_image', 'icon', 'variable', 'glossary', 'wiki', 'substory', 'map', 'object', 'area', 'label', 'region', 'story', 'path', 'node', 'edge'], []);

		$this->create_media();
		$this->create_variables();
		$this->create_terms();
		$this->create_articles();
		$this->create_substories();
		$this->create_maps();
		$this->create_stories();
		// Last, because the articles embed the maps and stories.
		$this->write_articles();

		return $this->ids;
	}

	// ── Media ─────────────────────────────────────────────────────────────────

	private function create_media(): void {
		foreach (self::PLACES as $i => [$name]) {
			$this->ids['image'][] = $this->upload_image("View of {$name}", $i, 900, 600);
			$this->ids['map_image'][] = $this->upload_image("Artwork: {$name}", $i, 1000, (int) round(1000 / self::RATIOS[$i]), true);
		}
		foreach (self::ICONS as $i => [$name, $drawing]) {
			$file = wp_tempnam('icon.svg');
			file_put_contents($file, '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="' . self::COLORS[$i] . '">' . $drawing . '</svg>');
			$id = $this->upload($file, sanitize_title($name) . '.svg', $name, "{$name} icon", "Marks a place with a {$name}.");
			$this->rest('POST', '/clouansp-map-suite/v1/icons', ['attachment_id' => $id]);
			$this->ids['icon'][] = $id;
		}
	}

	/** A landscape, or with $is_map an island on a transparent background. */
	private function upload_image(string $title, int $seed, int $width, int $height, bool $is_map = false): int {
		mt_srand($seed + 1);
		$image = imagecreatetruecolor($width, $height);
		[$r, $g, $b] = sscanf(self::COLORS[$seed], '#%02x%02x%02x');
		if ($is_map) {
			imagesavealpha($image, true);
			imagefill($image, 0, 0, imagecolorallocatealpha($image, 0, 0, 0, 127));
		} else {
			for ($y = 0; $y < $height; $y++) {
				$light = $y / $height;
				imageline($image, 0, $y, $width, $y, imagecolorallocate($image, (int) ($r + (255 - $r) * $light), (int) ($g + (255 - $g) * $light), (int) ($b + (255 - $b) * $light)));
			}
		}

		$island = [];
		for ($corner = 0; $corner < 14; $corner++) {
			$reach    = mt_rand(28, 46) / 100;
			$island[] = (int) ($width / 2 + cos($corner / 14 * 2 * M_PI) * $width * $reach);
			$island[] = (int) ($height * ($is_map ? 0.5 : 0.65) + sin($corner / 14 * 2 * M_PI) * $height * $reach * ($is_map ? 1 : 0.5));
		}
		imagefilledpolygon($image, $island, imagecolorallocate($image, (int) ($r * 0.6), (int) ($g * 0.6), (int) ($b * 0.6)));
		for ($spot = 0; $spot < 12; $spot++) {
			imagefilledellipse($image, mt_rand(0, $width), mt_rand(0, $height), mt_rand(60, 200), mt_rand(20, 60), imagecolorallocatealpha($image, 255, 255, 255, mt_rand(50, 100)));
		}

		$file = wp_tempnam('image.png');
		imagepng($image, $file);
		imagedestroy($image);
		return $this->upload($file, sanitize_title($title) . '.png', $title, "{$title}, painted", "{$title}. <em>Oil on canvas</em>.");
	}

	private function upload(string $file, string $name, string $title, string $alt, string $caption): int {
		$id = media_handle_sideload(['name' => $name, 'tmp_name' => $file], 0, $title, ['post_excerpt' => $caption]);
		if (is_wp_error($id)) {
			throw new RuntimeException("{$name}: " . $id->get_error_message()); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- development tool.
		}
		update_post_meta($id, '_wp_attachment_image_alt', $alt);
		return $id;
	}

	// ── Posts ─────────────────────────────────────────────────────────────────

	private static function status(int $i): string {
		return [8 => 'private', 9 => 'draft'][$i] ?? 'publish';
	}

	private static function at(array $values, int $i) {
		return $values[$i % count($values)];
	}

	private function post(string $type, int $i, string $title, string $excerpt, array $fields = []): int {
		$id = wp_insert_post(wp_slash($fields + [
			'post_type'      => $type,
			'post_title'     => $title,
			'post_name'      => sanitize_title($title),
			'post_excerpt'   => $excerpt,
			'post_status'    => self::status($i),
			'post_date'      => sprintf('2026-10-%02d 09:30:00', $i + 1),
			'comment_status' => self::at(['open', 'closed'], $i),
		]), true);
		if (is_wp_error($id)) {
			throw new RuntimeException("{$title}: " . $id->get_error_message()); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- development tool.
		}
		set_post_thumbnail($id, $this->ids['image'][$i]);
		return $id;
	}

	private function term(string $taxonomy, string $name, int $parent = 0): int {
		$term = term_exists($name, $taxonomy, $parent) ?: wp_insert_term($name, $taxonomy, ['parent' => $parent]);
		if (is_wp_error($term)) {
			throw new RuntimeException("{$name}: " . $term->get_error_message()); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- development tool.
		}
		return (int) $term['term_id'];
	}

	private function create_terms(): void {
		$materials = $this->term('clouansp_glossary_category', 'Materials');
		foreach (self::TERMS as $i => [$title, $definition, $category]) {
			$id = $this->post('clouansp_glossary', $i, $title, $definition, [
				'post_content' => self::paragraph("{$definition} The word is used in all Sky Realms.") . self::paragraph('See also the articles on the places where it matters most.'),
			]);
			wp_set_object_terms($id, [$this->term('clouansp_glossary_category', $category, $category === 'Stones' ? $materials : 0)], 'clouansp_glossary_category');
			$this->ids['glossary'][] = $id;
		}
	}

	private function create_variables(): void {
		foreach (self::VARIABLES as [$label, $type, $value, $category, $description, $more]) {
			$id = clouansp_variables_save([
				'label'       => $label,
				'type'        => $type,
				'value'       => $value,
				'formula'     => $value,
				'category'    => $category,
				'description' => $description,
			] + $more);
			if (is_wp_error($id)) {
				throw new RuntimeException("{$label}: " . $id->get_error_message());
			}
			$this->ids['variable'][] = $id;
		}
	}

	/** A variable as the editor inserts it, with a value that is out of date. */
	private function variable(int $i): string {
		return '<span class="clouansp-variable" data-clouansp-variable="' . clouansp_variables_get($this->ids['variable'][$i])['uid'] . '">old</span>';
	}

	private function create_articles(): void {
		$places = $this->term('category', 'Places');
		foreach (self::PLACES as $i => [$name, $excerpt]) {
			$id = $this->post('clouansp_wiki', $i, $name, $excerpt, [
				// The capital is the parent of the next four, Fallowmere of the rest.
				'post_parent' => $i === 0 ? 0 : $this->ids['wiki'][$i > 5 ? 5 : 0],
				'menu_order'  => $i,
			]);
			wp_set_object_terms($id, [$places, $this->term('category', self::at(['Cities', 'Wilderness'], $i), $places)], 'category');
			wp_set_object_terms($id, ['Sky Realms', self::at(['Trade', 'Danger', 'Legend'], $i)], 'post_tag');
			$this->ids['wiki'][] = $id;
		}
	}

	private function write_articles(): void {
		foreach (self::PLACES as $i => [$name, , $text]) {
			$term    = $this->ids['glossary'][$i];
			$content = self::paragraph(sprintf('In the year ' . $this->variable($i) . ', %s lies on the <a class="clouansp-glossary-term" href="%s" data-glossary-id="%d">%s</a>. %s', $name, esc_url(get_permalink($term)), $term, strtolower(self::TERMS[$i][0]), $text))
				. $this->infobox($i, $name)
				. self::block('core/heading', [], '<h2 class="wp-block-heading">On the map</h2>')
				. self::block('clouansp-map-suite/map', ['mapId' => $this->ids['map'][$i]])
				. $this->image_block($i)
				. self::block('core/heading', [], '<h2 class="wp-block-heading">Its story</h2>')
				. self::block('clouansp-story-suite/story', ['storyId' => $this->ids['story'][$i]])
				. self::block('clouansp-wiki-suite/wiki-card', [
					'postId'          => self::at($this->ids['wiki'], $i + 1),
					'backgroundColor' => self::COLORS[$i],
					'textColor'       => '#ffffff',
					'showCategories'  => true,
					'showTags'        => true,
				]);
			if ($i === 0) {
				$content .= self::block('clouansp-wiki-suite/wiki-contents', ['mode' => 'newest', 'numberOfPosts' => 4, 'columnsDesktop' => 2, 'columnGap' => 16, 'rowGap' => 16])
					. self::block('clouansp-wiki-suite/glossary-index', ['groupBy' => 'category', 'columns' => 3, 'titleColor' => '#2271b1', 'itemFontSize' => 16]);
			}
			wp_update_post(wp_slash(['ID' => $this->ids['wiki'][$i], 'post_content' => $content]));
		}
	}

	private function create_substories(): void {
		foreach (self::SUBSTORIES as $i => [$title, $excerpt]) {
			$this->ids['substory'][] = $this->post('clouansp_substory', $i, $title, $excerpt, [
				'post_content' => self::paragraph("{$excerpt} <em>Nobody on board spoke for a while.</em>") . $this->image_block($i) . self::paragraph('The wind had turned by the time they looked up again.'),
			]);
		}
	}

	// ── Blocks ────────────────────────────────────────────────────────────────

	private static function block(string $name, array $attributes, string $html = ''): string {
		return get_comment_delimited_block_content($name, $attributes, $html) . "\n\n";
	}

	private static function paragraph(string $html): string {
		return self::block('core/paragraph', [], "<p>{$html}</p>");
	}

	private function image_block(int $i): string {
		$id = $this->ids['image'][$i];
		return self::block('core/image', ['id' => $id, 'sizeSlug' => 'medium', 'linkDestination' => 'none'], sprintf(
			'<figure class="wp-block-image size-medium"><img src="%s" alt="%s" class="wp-image-%d"/><figcaption class="wp-element-caption">%s</figcaption></figure>',
			esc_url(wp_get_attachment_image_url($id, 'medium')),
			esc_attr(get_post_meta($id, '_wp_attachment_image_alt', true)),
			$id,
			'Seen from the north'
		));
	}

	/** An infobox with a group and rows; the HTML is what the blocks' save() writes. */
	private function infobox(int $i, string $name): string {
		$color    = self::COLORS[$i];
		$mode     = self::at(['collapse__groups-mobile', 'expanded__all'], $i);
		$expanded = $mode === 'expanded__all';
		$heading  = $expanded ? $name : '<button class="clouansp-infobox__toggle" data-wp-on--click="actions.toggle" data-wp-bind--aria-expanded="context.isActive">' . $name . '</button>';

		return self::block('clouansp-wiki-suite/infobox', [
			'maxWidth'       => '360px',
			'bg_color'       => '#f6f7f7',
			'contrast_color' => $color,
			'infobox_title'  => $name,
			'display_mode'   => $mode,
			'text_color'     => '#1e1e1e',
		], '<div class="wp-block-clouansp-wiki-suite-infobox" style="background-color:#f6f7f7;color:#1e1e1e;max-width:360px" data-wp-interactive="clouansp-wiki-suite/infobox" data-wp-context="' . esc_attr(wp_json_encode(['isActive' => $expanded])) . '">'
			. '<div class="clouansp-infobox ' . ($expanded ? 'clouansp-infobox--expanded' : 'clouansp-infobox--collapse-groups-mobile') . '" data-wp-bind--aria-expanded="context.isActive" data-wp-class--is-active="context.isActive">'
			. '<h2 class="clouansp-infobox__title" style="background-color:' . $color . ';color:#1e1e1e">' . $heading . '</h2>'
			. '<div class="clouansp-infobox__inner">' . rtrim($this->infobox_group($i) . $this->infobox_row($i, 'table')) . '</div></div></div>');
	}

	private function infobox_group(int $i): string {
		$modes = [
			'inherit'               => 'inherit',
			'collapse-ibg__default' => 'collapse-default',
			'collapse-ibg__mobile'  => 'collapse-mobile',
			'collapse-ibg__never'   => 'collapse-never',
		];
		$mode    = self::at(array_keys($modes), $i);
		$never   = $mode === 'collapse-ibg__never';
		$heading = $never ? 'Facts' : '<button class="clouansp-infobox-group__toggle" data-wp-on--click="actions.toggle" data-wp-bind--aria-expanded="context.isActive">Facts</button>';

		return self::block('clouansp-wiki-suite/infobox-group', [
			'group_title'    => 'Facts',
			'bg_color'       => '#ffffff',
			'text_color'     => '#1e1e1e',
			'contrast_color' => '#dcdcde',
			'display_mode'   => $mode,
		], '<div class="wp-block-clouansp-wiki-suite-infobox-group" data-wp-interactive="clouansp-wiki-suite/infobox-group" data-wp-context="' . esc_attr(wp_json_encode(['isActive' => $never])) . '" style="background-color:#ffffff;color:#1e1e1e">'
			. '<div class="clouansp-infobox-group__outer clouansp-infobox-group__outer--' . $modes[$mode] . '" data-wp-bind--aria-expanded="context.isActive" data-wp-class--is-active-group="context.isActive">'
			. '<h3 class="clouansp-infobox-group__title" style="background-color:#dcdcde">' . $heading . '</h3>'
			. '<div class="clouansp-infobox-group__inner">' . rtrim($this->infobox_row($i, 'datalist')) . '</div></div></div>');
	}

	private function infobox_row(int $i, string $mode): string {
		$items = $mode === 'table'
			? [['Ruler', self::at(['Queen Ysolde', 'A council of nine', 'Nobody'], $i)], ['Population', number_format(($i + 1) * 4200)]]
			: [['Founded', $this->variable($i)], ['Climate', self::at(['Windy', 'Mild', 'Ashen'], $i)]];

		$attributes = [];
		$html       = '';
		foreach ($items as $order => [$name, $value]) {
			$markup       = $value !== wp_strip_all_tags($value) ? ['ddHtml' => $value] : [];
			$attributes[] = $markup + ['id' => "{$mode}-{$order}", 'dt' => $name, 'ddText' => wp_strip_all_tags($value), 'linkUrl' => 'https://example.org/', 'linkText' => 'Source', 'linkNewTab' => true, 'order' => $order];
			$value        = $markup ? "<span>{$value}</span>" : $value;
			$value       .= '<div> <a href="https://example.org/" target="_blank" rel="noreferrer">Source</a></div>';
			$html        .= $mode === 'table'
				? "<tr><th scope=\"row\">{$name}</th><td>{$value}</td></tr>"
				: "<div class=\"clouansp-infobox-row__item\"><dt>{$name}</dt><dd>{$value}</dd></div>";
		}
		$html = $mode === 'table'
			? "<table class=\"clouansp-infobox-row__table\"><tbody>{$html}</tbody></table>"
			: "<dl class=\"clouansp-infobox-row__list\">{$html}</dl>";

		return self::block('clouansp-wiki-suite/infobox-row', ['mode' => $mode, 'items' => $attributes], "<div class=\"wp-block-clouansp-wiki-suite-infobox-row\">{$html}</div>");
	}

	// ── Maps ──────────────────────────────────────────────────────────────────

	private function create_maps(): void {
		foreach (self::PLACES as $i => [, $excerpt, $text]) {
			$id = $this->rest('POST', self::MAPS, [
				'title'             => self::MAP_TITLES[$i],
				'description'       => "<p>{$text}</p><p>Drawn by the <strong>Guild of Pilots</strong>.</p>",
				'status'            => self::status($i),
				'width'             => self::WIDTHS[$i],
				'aspect_ratio'      => self::RATIOS[$i],
				'time'              => 400 + $i * 50,
				'image_id'          => $this->ids['map_image'][$i],
				'image_x'           => $i / 100,
				'image_y'           => $i / 50,
				'image_width'       => 1 - $i / 40,
				'is_master'         => $i < self::FULL_MAP,
				'bg_type'           => self::at(['image', 'color'], $i),
				'bg_color'          => self::COLORS[$i],
				'bg_image_id'       => $this->ids['image'][$i],
				'thumbnail_id'      => $this->ids['image'][$i],
				'zoom_main_color'   => self::COLORS[$i],
				'zoom_accent_color' => '#ffffff',
				'show_areas'        => $i !== 3,
				'show_objects'      => $i !== 4,
				'show_labels'       => $i !== 5,
			])['map_id'];
			wp_update_post(wp_slash(['ID' => $id, 'post_excerpt' => $excerpt]));
			$this->ids['map'][] = $id;
		}

		foreach (array_slice($this->ids['map'], self::FULL_MAP, null, true) as $i => $map) {
			foreach ($i === self::FULL_MAP ? array_keys(self::PLACES) : [$i] as $row) {
				$this->create_object($map, $i, $row);
				$this->create_area($map, $row);
				$this->create_label($map, $i, $row);
			}
		}

		foreach (range(1, 9) as $child) {
			$this->create_region(0, $child, $child - 1);
		}
		$this->create_region(1, 3, 9);
	}

	/** The parameters objects, areas and labels share. */
	private function infobox_params(int $i, int $linked_post, string $title): array {
		return [
			'linked_post_id'      => $linked_post,
			'infobox_source'      => self::at(['post', 'manual'], $i),
			'infobox_title'       => $title,
			'infobox_description' => "<p>Written by hand: {$title}, seen <em>from the deck</em>.</p>",
			'infobox_image_id'    => $this->ids['image'][$i],
			'display_infobox'     => $i % 4 !== 3,
			'show_title'          => $i % 5 !== 4,
			'show_excerpt'        => $i % 6 !== 5,
			'show_thumbnail'      => $i % 7 !== 6,
		];
	}

	/** Four corners around one of ten places on the map, in fractions of its size. */
	private static function shape(int $i, string $type): string {
		$x = 0.12 + ($i % 5) * 0.19;
		$y = $i < 5 ? 0.28 : 0.72;
		$corners = $type === 'CIRCLE'
			? [[$x, $y], [$x + 0.07, $y + 0.12]]
			: [[$x - 0.07, $y - 0.12], [$x + 0.07, $y - 0.12], [$x + 0.07, $y + 0.12], [$x - 0.07, $y + 0.12]];
		if ($type === 'POLYGON') {
			$corners[] = [$x - 0.09, $y];
		}
		return wp_json_encode(array_map(static fn(array $c): array => ['x' => round($c[0], 4), 'y' => round($c[1], 4)], $corners));
	}

	/** A pixel position on a map, for objects and labels. */
	private static function position(int $map, int $i, float $down): array {
		$width = self::WIDTHS[$map];
		return [
			'x' => (int) round($width * (0.12 + ($i % 5) * 0.19)),
			'y' => (int) round($width / self::RATIOS[$map] * (($i < 5 ? 0.28 : 0.72) + $down)),
		];
	}

	private function create_object(int $map_id, int $map, int $i): void {
		$this->ids['object'][] = $this->rest('POST', self::MAPS . "/{$map_id}/objects", $this->infobox_params($i, $this->ids['wiki'][$i], self::PLACES[$i][0]) + self::position($map, $i, 0) + [
			'title'              => self::PLACES[$i][0],
			'type'               => self::at(clouansp_map_suite_object_types(), $i),
			'object_time'        => 100 + $i,
			'display_mode'       => self::at(clouansp_map_suite_object_display_modes(), $i),
			'icon_image_id'      => $this->ids['icon'][$i],
			'style_size'         => 24 + $i * 4,
			'style_fill'         => '#ffffff',
			'style_stroke'       => self::COLORS[$i],
			'style_bg'           => self::COLORS[$i] . 'cc',
			'style_border_color' => '#1e1e1e',
			'style_border_width' => 1 + $i % 3,
			'style_font_family'  => self::at(clouansp_map_suite_label_font_families(), $i),
			'style_font_size'    => 14 + $i,
			'style_text_color'   => '#ffffff',
		])['id'];
	}

	private function create_area(int $map_id, int $i): void {
		$shape = self::at(clouansp_map_suite_shape_types(), $i);
		$this->ids['area'][] = $this->rest('POST', self::MAPS . "/{$map_id}/areas", $this->infobox_params($i, $this->ids['glossary'][$i], self::TERMS[$i][0]) + [
			'title'                   => 'Land of ' . self::PLACES[$i][0],
			'type'                    => self::at(clouansp_map_suite_area_types(), $i),
			'shape_type'              => $shape,
			'object_time'             => 200 + $i,
			'nodes'                   => self::shape($i, $shape),
			'style_fill'              => self::COLORS[$i] . '66',
			'style_stroke'            => self::COLORS[$i],
			'style_stroke_width'      => 1 + $i,
			'style_label_hidden'      => $i === 6,
			'style_label_font_family' => self::at(clouansp_map_suite_label_font_families(), $i + 1),
			'style_label_font_size'   => 12 + $i,
			'style_label_color'       => '#fdfdfd',
		])['id'];
	}

	private function create_label(int $map_id, int $map, int $i): void {
		$this->ids['label'][] = $this->rest('POST', self::MAPS . "/{$map_id}/labels", $this->infobox_params($i, $this->ids['substory'][$i], self::LABELS[$i]) + self::position($map, $i, 0.18) + [
			'text'             => self::LABELS[$i],
			'placement'        => self::at(['centered', 'indicator'], $i),
			'offset_x'         => 30 + $i * 3,
			'offset_y'         => -20 - $i * 3,
			'object_time'      => 300 + $i,
			'style_bg'         => '#fffffff2',
			'style_border'     => self::COLORS[$i],
			'style_text_color' => '#1e1e1e',
			'style_font_size'  => 12 + $i,
		])['id'];
	}

	/** A region on one map that opens another; both are places in the list of maps. */
	private function create_region(int $map, int $child, int $i): void {
		$shape = self::at(clouansp_map_suite_shape_types(), $i + 1);
		$this->ids['region'][] = $this->rest('POST', self::MAPS . "/{$this->ids['map'][$map]}/hierarchy", [
			'child_map_id'            => $this->ids['map'][$child],
			'shape_type'              => $shape,
			'nodes'                   => self::shape($i, $shape),
			'title_override'          => 'To: ' . self::MAP_TITLES[$child],
			'description_override'    => 'Opens another map. ' . self::PLACES[$child][1],
			'style_fill'              => self::COLORS[$i] . '40',
			'style_stroke'            => self::COLORS[$i],
			'style_stroke_width'      => 1 + $i % 5,
			'style_label_hidden'      => $i === 4,
			'style_label_font_family' => self::at(clouansp_map_suite_label_font_families(), $i + 2),
			'style_label_font_size'   => 13 + $i,
			'style_label_color'       => '#fefefe',
			'style_tip_bg'            => '#1e1e1e',
			'style_tip_border'        => self::COLORS[$i],
			'style_tip_text'          => '#f6f7f7',
		])['id'];
	}

	// ── Stories ───────────────────────────────────────────────────────────────

	/** The first story has ten nodes with ten substories on three paths, the others three nodes. */
	private function create_stories(): void {
		foreach (self::STORIES_TEXT as $i => [$title, $description]) {
			$settings = [
				'title'                => $title,
				'description'          => $description,
				'status'               => self::status($i),
				'map_id'               => self::at($this->ids['map'], $i + self::FULL_MAP),
				'thumbnail_id'         => $this->ids['image'][$i],
				'line_color'           => self::COLORS[$i],
				'line_width'           => 2 + $i / 2,
				'line_style'           => self::at(['solid', 'dashed', 'dotted'], $i),
				'marker_color'         => self::at(self::COLORS, $i + 1),
				'marker_size'          => 4 + $i,
				'marker_type'          => self::at(['ring', 'icon'], $i),
				'marker_icon_id'       => $this->ids['icon'][$i],
				'marker_icon_offset_x' => $i - 5,
				'marker_icon_offset_y' => -25 - $i,
				'show_areas'           => $i !== 1,
				'show_objects'         => $i !== 2,
				'show_labels'          => $i !== 3,
				'disable_map_click'    => $i === 4,
				'hide_window'          => $i === 5,
			];
			$id = $this->rest('POST', self::STORIES, $settings)['storyId'];
			$this->ids['story'][] = $id;

			wp_update_post(wp_slash(['ID' => $id, 'post_content' => self::paragraph($description . ' A tale from the Sky Realms.')]));
			wp_set_object_terms($id, [$this->term('category', 'Tales')], 'category');
			wp_set_object_terms($id, ['Sky Realms', self::at(['Adventure', 'Mystery'], $i)], 'post_tag');

			$start = $i === 0
				? $this->create_graph($id, $i, 3, 10, [[0, 1], [1, 2], [2, 3], [3, 4], [2, 5], [5, 6], [6, 7], [4, 8], [8, 9], [7, 8]])
				: $this->create_graph($id, $i, 1, 3, [[0, 1], [1, 2]]);
			$this->rest('POST', self::STORIES, $settings + ['story_id' => $id, 'start_node_id' => $start]);
		}
	}

	/** @return int The start node: the first one. */
	private function create_graph(int $story_id, int $story, int $paths, int $nodes, array $edges): int {
		$path_ids = [];
		for ($p = 0; $p < $paths; $p++) {
			$i = $story + $p;
			$path_ids[] = $this->rest('POST', self::STORIES . "/{$story_id}/paths", [
				'label'                => $paths === 1 ? 'Main path' : ['The Larkspur', 'Across the Shoals', 'The way home'][$p],
				'marker_type'          => self::at(['inherit', 'ring', 'icon'], $i),
				'marker_color'         => self::at(self::COLORS, $i + 2),
				'marker_size'          => 5 + $i,
				'marker_icon_id'       => self::at($this->ids['icon'], $i + 1),
				'marker_icon_offset_x' => 2 + $i,
				'marker_icon_offset_y' => -30 - $i,
			])['id'];
		}

		$node_ids = [];
		for ($n = 0; $n < $nodes; $n++) {
			$i = ($story + $n) % 10;
			$node_ids[] = $this->rest('POST', self::STORIES . "/{$story_id}/nodes", [
				'path_id'              => $path_ids[min($paths - 1, intdiv($n, 4))],
				'substory_id'          => $this->ids['substory'][$i],
				'title_override'       => $n % 2 ? 'Stop ' . ($n + 1) . ': ' . self::SUBSTORIES[$i][0] : '',
				'excerpt_override'     => $n % 2 ? 'Told by the crew: ' . self::SUBSTORIES[$i][1] : '',
				'x'                    => round(0.1 + ($n % 5) * 0.19, 4),
				'y'                    => round(($n < 5 ? 0.35 : 0.75) + ($n % 2) * 0.08, 4),
				'icon_type'            => self::at(['round', 'square', 'icon', 'thumbnail', 'diamond'], $i),
				'icon_id'              => $this->ids['icon'][$i],
				'icon_color'           => self::COLORS[$i],
				'icon_size'            => 0.75 + $i / 8,
				'icon_border_color'    => '#1e1e1e',
				'icon_border_width'    => 1 + $i / 2,
				'icon_bg_color'        => '#ffffffcc',
				'icon_bg_shape'        => self::at(['none', 'round', 'square'], $i),
				'marker_type'          => self::at(['inherit', 'ring', 'icon'], $i),
				'marker_icon_id'       => self::at($this->ids['icon'], $i + 3),
				'marker_color'         => self::at(self::COLORS, $i + 4),
				'marker_size'          => 6 + $i,
				'marker_icon_offset_x' => 1.5 + $i,
				'marker_icon_offset_y' => -20.5 - $i,
			])['id'];
		}

		foreach ($edges as $e => [$from, $to]) {
			$id = $this->rest('POST', '/clouansp-story-suite/v1/edges', [
				'story_id'     => $story_id,
				'from_node_id' => $node_ids[$from],
				'to_node_id'   => $node_ids[$to],
				'sort_order'   => $e,
			])['id'];
			// Creating an edge takes no line style; it is set with an update.
			$this->rest('PATCH', "/clouansp-story-suite/v1/edges/{$id}", [
				'line_color' => self::at(self::COLORS, $story + $e),
				'line_width' => 2.5 + $e / 2,
				'line_style' => self::at(['dotted', 'solid', 'dashed'], $story + $e),
			]);
			$this->ids['edge'][] = $id;
		}

		array_push($this->ids['path'], ...$path_ids);
		array_push($this->ids['node'], ...$node_ids);
		return $node_ids[0];
	}

	// ── REST ──────────────────────────────────────────────────────────────────

	private function rest(string $method, string $route, array $params): array {
		$request = new WP_REST_Request($method, $route);
		$request->set_body_params($params);
		$response = rest_do_request($request);
		if ($response->is_error()) {
			throw new RuntimeException("{$method} {$route}: " . wp_json_encode($response->get_data())); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- development tool.
		}
		return (array) $response->get_data();
	}
}

if (defined('WP_CLI') && WP_CLI) {
	if (! current_user_can('manage_options')) {
		WP_CLI::error('Run this as an administrator: add --user=admin.');
	}
	if (Clouansp_Sample_Content::exists()) {
		WP_CLI::error('The sample content is already on this site.');
	}
	foreach ((new Clouansp_Sample_Content())->create() as $clouansp_type => $clouansp_ids) {
		WP_CLI::log(sprintf('%-10s %d', $clouansp_type, count($clouansp_ids)));
	}
	WP_CLI::success('Sample content created.');
}
