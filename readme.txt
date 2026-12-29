=== Clouds and Spaceships ===
Contributors: namatamagodev
Tags: worldbuilding, mapmaking, interactive map, wiki, storytelling
Requires at least: 6.8
Tested up to: 7.2
Requires PHP: 8.0
Stable tag: 2.0.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

For Worldbuilders, Storytellers, and Mapmakers: turn an image into an interactive canvas of maps and stories, linked to wiki articles and glossaries.

== Description ==

A suite for Worldbuilders, Storytellers, and Mapmakers - Turn an image into an interactive canvas to create informational maps and stories, which can be linked with wiki articles and glossaries.

Three toolsets sit behind one **CNS** settings screen: Wiki, Maps and Stories. The wiki can be switched off if you do not need it, and the glossary is off until you turn it on.

**Maps**

A canvas map editor with its own admin screen. Place objects, draw areas, add labels, and publish the result through a block.

* Objects can render as a circle, square, diamond, icon or their own title as text, each with its own size, colors and border.
* Areas are drawn as polygons, rectangles, ellipses or bezier curves, with per-area fill, stroke and label styling.
* Any object or area can open an infobox drawer on click, either written inline or pulled from a linked post. A linked post that is not published stays hidden from your visitors.
* MasterMaps nest maps inside each other: draw a region on a parent map and it links through to the child map.
* On the front end the map supports zoom, a fullscreen view, and visitor toggles that show or hide areas, objects and labels independently.

**Wiki**

Wiki articles nest inside one another, so a child article's URL carries its parent's path.

* **Infobox**, **Infobox Group** and **Infobox Row** blocks build a structured sidebar box. Its display mode either collapses groups on mobile or keeps everything expanded, and each group can override that.
* **Wiki Card** and **Wiki Contents** render a responsive card grid, filled by hand or automatically from your newest articles.
* An optional glossary (off by default) adds inline terms with hover definitions, plus a **Glossary Index** block that lists every entry grouped alphabetically or by category, with its own heading and entry colors, sizes and column count. Definitions and links are resolved when the page renders, so they never go stale.

**Data variables**

Keep dates, numbers and names that appear in many articles in one place. Change a value once, and every article shows the new one.

* A variable is a text, a number or a calculation. Texts can hold the dates of your own calendar.
* Calculations use your number variables with + - * / and % (remainder), for example the age of a character from the current year and the year of birth.
* Insert variables into your text and into infobox rows with the "Data variable" button in the editor toolbar.
* Categories, descriptions your visitors never see, search and filters keep long lists manageable.
* Administrators and editors manage the variables. Everyone who can write articles can insert them.

**Stories**

A canvas editor for branching stories laid over one of your maps.

* Nodes, paths and directed edges, with substories holding the content shown at each node.
* The linked map renders underneath in full — its areas, objects, labels and infoboxes all stay interactive — while story elements draw on top and take click priority. Visitors only see it if the map is published.
* The same zoom, fullscreen and layer toggles as the map block, inheriting the linked map's control colors.
* Readers open a node from the canvas or from the list beside it. You can set a default thumbnail for stories without their own image, hide the list so nodes open only in a dialog, and stop the underlying map's own elements responding to clicks if you want the story nodes to be the only thing readable.

**Import / Export**

Save your world as one zip file and bring it to another WordPress site that uses this plugin.

* Pick what goes into the file: wiki articles, glossary terms, data variables, maps, stories, substories and icons. The images they use come along.
* The export tells you when something you picked needs an entry you did not pick, such as the map of a story.
* Before anything changes, the import shows what it will create and what it will update. Importing the same world again updates your entries instead of duplicating them.
* Links to content the other site does not have can be reconnected by hand, during the import or later.

**Your world stays on your site**

Clouds and Spaceships never sends anything anywhere. There is no account to create and no service to connect, no tracking and no analytics, and nothing is loaded from another server. It uses no external services at all: everything you write and draw stays in your own WordPress site.

**Source code**

The JavaScript and CSS in the `build/` folder are compiled. The uncompiled source code and build tools are publicly available on GitHub: https://github.com/Marian-L-M/clouds-and-spaceships-wp-plugin

To build it yourself, install Node.js (20.19 or later) and run `npm ci` followed by `npm run build` in the plugin folder. `npm ci` installs the exact dependency versions recorded in `package-lock.json`; the build uses `@wordpress/scripts` and writes the compiled files from `src/` to `build/`.

== Installation ==

1. Upload the plugin folder to `/wp-content/plugins/`, or install it from the Plugins screen.
2. Activate it through the Plugins screen.
3. Configure everything under the **CNS** menu: Info, Wiki, Glossary, Data variables, Maps, Icons, Stories, Substories and Import / Export.

== Frequently Asked Questions ==

= Do I have to use all three toolsets? =

You can ignore any of them — nothing appears on your site until you create a map, a story or a wiki article. The wiki also has an on/off switch on its settings tab: turning it off hides wiki articles and their listing from your site, while the articles themselves stay put and reappear when you switch it back on. The glossary is a separate switch, and it starts off.

= Does a story need a map? =

Not strictly — a story without a linked map still renders, just with nothing behind its nodes and paths. Linking a map is the point of the feature, though: the map supplies the backdrop the story is laid over, and the story block then draws that map's areas, objects and labels underneath its own elements. While the map is a draft or private, your visitors see the story without it.

= What happens to an article when I delete a data variable? =

It keeps the value it was last saved with, as normal text. Before you delete a variable, the plugin lists the articles that use it. A number that a calculation uses can only be deleted once the calculation no longer needs it.

= Why does an article still show the old value of a data variable? =

A page cache can keep showing the stored copy of a page until it expires or you clear it. In the editor you always see the value from when you inserted the variable; your visitors see the current one.

= Can my theme override the templates? =

Yes. The single templates for maps, wiki articles and stories are registered by the plugin and sit below theme templates, so a theme shipping a template of the same name wins.

= Can I move my world to another site? =

Yes. Under **CNS → Import / Export** you save it as a zip file, which you then import on the other site. The plugin's settings are not part of the file, so set those up on the other site. If you use wikis or the glossary, turn them on there before you import.

= Does the plugin send any data anywhere? =

No. Nothing you create is sent off your site, and the plugin contacts no outside service of any kind.

= What happens to my content if I uninstall? =

Deleting the plugin runs its uninstaller; deactivating it does not.

**Maps and stories are always deleted.** A map is the objects, areas and labels stored in the plugin's own database tables, and a story is its nodes, paths and edges. Those tables are always dropped on uninstall, so a map or story post left behind would be an empty entry nothing could render or edit. Images you used stay in your media library.

**Substories, wiki articles and glossary entries are kept unless you opt in.** These are articles in their own right, so each has a "Danger zone" setting, off by default, that deletes them. Left alone, their text stays in your database and comes back if you reinstall the plugin.

**Data variables are always deleted.** Articles you keep still show the values they were last saved with, as normal text.

The plugin's settings are always removed. If you intend to come back, back up first — or just deactivate instead of deleting, which touches nothing.

== Screenshots ==

1. The map editor: place objects, draw polygon and bezier areas, and add labels on the canvas.
2. The story editor: branching story nodes and paths laid over a linked map.
3. A map rendered on the front end, with an object's infobox drawer open.
4. A wiki article with an infobox block and inline glossary terms.
5. The CNS settings screen.

== Changelog ==

= 2.0.0 =
* New: data variables. Keep dates, numbers and names in one place, calculate with them, and use them in articles and infobox rows.
* New: Import / Export. Save wiki articles, glossary terms, data variables, maps, stories, substories and icons as one file, with their images, and import them on another site.
* New design for all CNS screens and for the map and story editors, which adapts to narrow windows and small screens.
* Lists of maps, stories and substories can be sorted and filtered.
* Map editor: the other layers can stay visible while you edit one, and the preview opens infoboxes.
* Story editor: nodes are grouped by path and can be reordered by dragging.
* Both editors show whether everything is saved, let you repeat a failed save, and have an overview of their keyboard shortcuts.
* Changed: a story no longer shows its map to visitors while the map is a draft or private. The story editor tells you when this is the case.
* Security: HTML code written as plain text in an infobox description could become active on story pages. It is now always shown as text.
* Fixed: a public map could reveal the title, excerpt and image of linked posts and parent maps that are not published. These now stay hidden from visitors.
* Fixed: linked posts and substories with a password only show their title and link until the password is entered.
* Fixed: infoboxes in stories left out the excerpt and the wiki infobox of a linked post. They now show the same as on the map page.
* Fixed: automatic excerpts in infoboxes showed character codes instead of apostrophes and quotation marks. The same happened to titles and labels with a "less than" sign, on map pages and in the editors.
* Fixed: a story node without a visible title was an empty line in the story list.
* Fixed: in a story, an area connected to a post had the name of the post instead of its own.
* Fixed: "Read more" in the story list could not be translated.
* Fixed: on a new site, turning on the glossary before saving the wiki settings left the glossary off and switched the wiki off.
* Fixed: stories drew maps that are not square in the wrong proportions.
* Fixed: choosing another child map for an existing region of a MasterMap was not saved.
* Fixed: after its start node was deleted, a story still pointed to that node.
* Fixed: new story paths got the ring marker instead of the marker of the story.

= 1.0.0 =
* Initial release.
