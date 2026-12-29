=== Clouds and Spaceships ===
Contributors: namatamagodev
Tags: worldbuilding, mapmaking, interactive map, wiki, storytelling
Requires at least: 6.8
Tested up to: 7.2
Requires PHP: 8.0
Stable tag: 2.0.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Build interactive maps, branching stories and a wiki in WordPress. Move your world between sites with a ZIP file.

== Description ==

Start with a map of your world. Mark a city, link it to a wiki article, then send your characters through it. Readers can follow a branching story and open the city's infobox without leaving the map.

**Working in CNS**

Open **CNS** in the WordPress dashboard. On a narrow screen, use the menu at the top right to switch sections. Search your maps, stories and substories, sort by title or date, or filter by status to find unfinished work.

The map and story editors put the tools beside the canvas. The header shows whether you have unsaved changes. Use **Try again** if a save fails. While working on the canvas, choose **All shortcuts** or press **?** outside a text field to see the controls for your current tool.

**Import / Export**

Move your whole world or just one story. Administrators can open **CNS → Import / Export** on both sites. Both servers need the PHP ZIP extension.

**Back up the destination site before importing.** Importing a matching entry replaces its local edits. The ZIP can contain unpublished material, so keep it private. Post passwords do not transfer. Leave password-protected posts out of a public import, or import them on a private site and protect them again before going live.

1. On the source site, open **Export**. Everything starts selected, including drafts and private entries. Clear a group to skip it or expand it to choose individual wikis, glossary terms, substories, maps, stories, icons or data variables.
2. Check **Summary**. If your story needs a map you left out, choose **Select** beside that map or **Select needed items** to include everything listed. Check the summary again in case those items need other entries. Export the selection to download a ZIP with its images.
3. On the destination site, enable Wiki and Glossary if you use them. Open **Import** and drop in the ZIP or use **Choose file**. Under **Review import**, expand the lists to see which entries will be added or overwritten. Check the image counts and any warnings.
4. Review **Linked content not in this file**. Keep a suggested match, change it, choose a replacement or leave the link disconnected. Confirm the import only when the list looks right. You can still cancel at this stage.
5. Read the import report. Under **Unresolved links**, use **Reconnect** to pick a missing map or substory. For a link inside an article, use **Edit to relink**. **Dismiss** removes the reminder and leaves the link disconnected.

**Maps**

Upload a base image, place objects, draw areas and add labels. Use **Other layers** to keep landmarks visible while you work. Switch to **Preview** to test the infoboxes, then add the **CNS Map** block to a page.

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

* Store a name or a date as text, enter a number or calculate a value. Edit several values in the list and choose **Save values** once.
* Calculate the age of a city with `current_year - founding_year`. Formulas support addition, subtraction, multiplication, division, remainders and parentheses.
* Insert variables into your text and into infobox rows with the "Data variable" button in the editor toolbar.
* Categories, descriptions your visitors never see, search and filters keep long lists manageable.
* Administrators and editors manage the variables. Everyone who can write articles can insert them.

**Stories**

In **Canvas**, place nodes on the map and use **Connect** to draw a route. The side panel groups nodes by path and marks the starting point. In **Nodes**, check what comes next at each branch. The first choice is the main route. Add the **CNS Story** block to a page to share the journey.

* Link a node to a substory to give readers a scene to open at that point in the journey.
* The linked map renders underneath in full — its areas, objects, labels and infoboxes all stay interactive — while story elements draw on top and take click priority. Visitors only see it if the map is published.
* The story inherits the linked map’s control colors and offers the same zoom, fullscreen and layer controls.
* Readers open a node from the canvas or from the list beside it. You can set a default thumbnail for stories without their own image, hide the list so nodes open only in a dialog, and stop the underlying map's own elements responding to clicks if you want the story nodes to be the only thing readable.

**Your world stays on your site**

The plugin stores your content in WordPress. It requires no external account and includes no tracking or analytics. You decide when to download an export and where to import it.

**Source code**

The JavaScript and CSS in the `build/` folder are compiled. The uncompiled source code and build tools are publicly available on GitHub: https://github.com/Marian-L-M/clouds-and-spaceships-wp-plugin

To build it yourself, install Node.js (20.19 or later) and run `npm ci` followed by `npm run build` in the plugin folder. `npm ci` installs the exact dependency versions recorded in `package-lock.json`; the build uses `@wordpress/scripts` and writes the compiled files from `src/` to `build/`.

== Installation ==

1. Upload the plugin folder to `/wp-content/plugins/`, or install it from the Plugins screen.
2. Activate it through the Plugins screen.
3. Wiki is on by default. To use glossary terms, open **CNS → Glossary** and select **Enable glossary**.
4. Open **CNS → Maps → New map** to start with an image, or **CNS → Import / Export → Import** to bring in an existing world.

== Frequently Asked Questions ==

= Can I use just one feature? =

Yes. You can use maps, stories or the wiki independently. Switch off the wiki under **CNS → Wiki** to hide the articles and their archive. The articles stay in your database and reappear when you enable the wiki again. The glossary has its own switch.

= Does a story need a map? =

No. Readers can follow the nodes and paths on a blank canvas. Link a published map to add a backdrop with interactive places. If the map is private or a draft, visitors see the story without it.

= What happens to an article when I delete a data variable? =

It keeps the value it was last saved with, as normal text. Before you delete a variable, the plugin lists the articles that use it. A number that a calculation uses can only be deleted once the calculation no longer needs it.

= Why does an article still show the old value of a data variable? =

A page cache can keep showing the stored copy of a page until it expires or you clear it. In the editor you always see the value from when you inserted the variable; your visitors see the current one.

= Can my theme override the templates? =

Yes. The single templates for maps, wiki articles and stories are registered by the plugin and sit below theme templates, so a theme shipping a template of the same name wins.

= What happens if I import the same file twice? =

The plugin uses a permanent ID to identify each entry, even after a title change. It updates matching entries and reuses matching images. Local edits to those entries will be lost. To keep an edited entry, cancel the review and make a new export without it.

= What stays behind when I export? =

The ZIP leaves out plugin settings, trashed items, ordinary WordPress posts and pages. Set up your preferences on the destination site. If a map points to an ordinary post, the importer looks for a matching post there. You can also choose one yourself.

= Why should I enable Wiki and Glossary before importing? =

With those features off, their entries remain hidden. Wiki articles lose their category and tag assignments during import, and glossary terms lose their categories. Turn on the features you need before confirming the import.

= What if I leave out a data variable? =

If the destination also lacks that variable, articles show the value saved in the text. A calculation needs all the numbers it uses. Include them in the export so the calculation can be imported.

= Does the plugin send any data anywhere? =

No. Nothing you create is sent off your site, and the plugin contacts no outside service of any kind.

= What happens to my content if I uninstall? =

Deleting the plugin runs its uninstaller; deactivating it does not.

**Maps and stories are always deleted.** A map is the objects, areas and labels stored in the plugin's own database tables, and a story is its nodes, paths and edges. Those tables are always dropped on uninstall, so a map or story post left behind would be an empty entry nothing could render or edit. Images you used stay in your media library.

**Substories, wiki articles and glossary entries are kept unless you opt in.** These are articles in their own right, so each has a "Danger zone" setting, off by default, that deletes them. Left alone, their text stays in your database and comes back if you reinstall the plugin.

**Data variables are always deleted.** Articles you keep still show the values they were last saved with, as normal text.

The plugin's settings are always removed. If you intend to come back, back up first — or just deactivate instead of deleting, which touches nothing.

== Screenshots ==

1. Edit Aerilon on the map and connect its infobox to a wiki article.
2. Follow the branching route of the Larkspur on the story canvas and in the list of paths.
3. Export a story and ten substories. The summary flags the map they need.
4. Review eight additions, three overwrites and seventeen new images before importing.
5. Reconnect the missing map from Unresolved links after the import.
6. Update several data variables at once and see calculated values alongside them.
7. Open Aerilon's infobox on the published map.
8. Read the wiki article with a glossary term, an infobox and the city's current population.
9. Sort the Maps list by title and filter by map mode or publication status.
10. Switch sections from the compact menu on a narrow screen.

== Changelog ==

= 2.0.0 =
* New: data variables. Keep dates, numbers and names in one place, calculate with them, and use them in articles and infobox rows.
* Export selected content and images to a ZIP. The summary flags missing dependencies.
* Review additions and overwrites before importing. Match linked content during the review or reconnect it later under Unresolved links.
* New design for all CNS screens and for the map and story editors, which adapts to narrow windows and small screens.
* Lists of maps, stories and substories can be sorted and filtered.
* Map editor: the other layers can stay visible while you edit one, and the preview opens infoboxes.
* The story canvas groups nodes by path. Drag a node to reposition it on the map, or use Move earlier and Move later in its menu to change the order.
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
