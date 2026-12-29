# Clouds and Spaceships

Clouds and Spaceships is a WordPress plugin for building interactive maps,
branching stories and a wiki. A place on a map can open a wiki infobox. A
story can use the same map, with its own routes and choices.

[Admin screens](#admin-screens) · [Data variables](#data-variables) ·
[Import and export](#import-and-export) · [Development](#development) ·
[Tests](#tests) · [WordPress readme](readme.txt)

## A tour of version 2.0

In the Sky Realms example, an author places Aerilon on a map, links its wiki
article and draws two routes through the valley. The story and map can travel
together or the receiving site can supply its own map.

| Map editor | Story editor |
| --- | --- |
| [![Aerilon selected on the map, with its position and connected article in the side panel](docs/screenshots/screenshot-1.png)](docs/screenshots/screenshot-1.png) | [![The voyage of the Larkspur with three paths and a branching route](docs/screenshots/screenshot-2.png)](docs/screenshots/screenshot-2.png) |
| **Objects** sets the marker and the linked infobox. | **Canvas** shows the start, branches and where the routes meet. |

See the [published map with its drawer open](docs/screenshots/screenshot-7.png)
and the [wiki article behind the drawer](docs/screenshots/screenshot-8.png).

## Project history

It grew out of three separate plugins — cns-wiki-suite, cns-map-suite and
cns-story-suite — merged into one. Nothing of that split survives in the code;
the tables below record what the merge collapsed, because it explains why the
shared directories look the way they do.

> This file is for developers. The user-facing text that wordpress.org parses
> lives in `readme.txt`; wp.org ignores this one entirely.

Repository: https://github.com/Marian-L-M/clouds-and-spaceships-wp-plugin

Every global identifier uses the `clouansp` prefix: `clouansp_` for functions,
options, meta keys, tables, post types, capabilities and nonces, `CLOUANSP_`
for constants, `clouansp-` for handles, slugs, block namespaces and CSS
classes, `--clouansp-` for CSS custom properties, and `clouansp` + CamelCase for
JS globals. The old three plugins used `cns`, which wp.org rejects as shorter
than four characters. The "CNS" menu label is display text, not a prefix.

That includes variables assigned at the top level of an included file — the
admin views, the blocks' `render.php`, `uninstall.php`: `$clouansp_map_id`, not
`$map_id`. They run inside a function, but PHPCS cannot see that, so Plugin
Check's `PrefixAllGlobals` (which only fires once it is given the prefix, as
Plugin Check does) and `GlobalVariablesOverride` (for names like `$post`,
`$paged`, `$search`) flag them like real globals. To reproduce Plugin Check's
prefix check from the command line:

```sh
php ../plugin-check/vendor/bin/phpcs --standard=WordPress \
  --sniffs=WordPress.NamingConventions.PrefixAllGlobals,WordPress.WP.GlobalVariablesOverride \
  --runtime-set prefixes clouansp,CLOUANSP \
  --extensions=php --ignore="*/node_modules/*,*/vendor/*,*/tests/*,*/tools/*" -s .
```

CSS classes are BEM under the prefix (`clouansp-infobox__title`,
`clouansp-infobox-group__outer--collapse-mobile`). State classes toggled at
runtime keep core's unprefixed `is-*` convention (`is-active`, `is-open`,
`is-fullscreen`) and are only ever styled in combination with a prefixed class.

---

## Layout

```
clouds-and-spaceships.php      bootstrap: constants, requires, blocks, lifecycle
uninstall.php                  drops tables + options always, posts only on opt-in
includes/
  settings-page.php            the tabbed CNS settings screen (clouansp_admin_tabs filter)
  settings-components.php      markup the tabs share: page header, cards, rows, save bar
  admin-list.php               search, sorting, filters and paging for maps, stories,
                               substories and variables
  archive.php                  story + wiki archives: on/off, slug, rewrite flush
  cache.php                    render-row cache for the map and story tables
  capabilities.php             clouansp_manage_maps / _stories / _variables
  uid.php                      content UUIDs, which the import matches posts by
  map-template.php             single-clouansp_map + single-clouansp_story block templates
  info/                        the Info tab
  wiki/                        settings, wiki CPT, glossary, the Wiki + Glossary tabs
  map/                         map CPT, tables, public map-data API, admin + REST
  story/                       story CPTs, tables, serializers, admin + REST
  variables/                   data variables: table, formulas, output, the Variables tab
  transfer/                    export, import, and references the import could not match
docs/screenshots/              numbered PNGs for this guide and the plugin directory
assets/css/                    frontend stylesheets (wiki layout, glossary terms) and the
                               editor style of data variables
templates/                     block template layouts for map/story and wiki
src/
  blocks/                      all eight blocks (flat — required by --blocks-manifest)
  map/  story/                 the two admin React apps
  shared/                      code both editors use (see below)
  map-panel/                   the Stories mode inside the map editor
  transfer/                    the Import / Export app
  admin-settings/              the CNS settings screen bundle (layout, menus, settings
                               forms, data-confirm prompts, data-autosubmit selects)
  formats/glossary/            glossary inline rich-text format
  formats/variable/            data variable inline rich-text format
```

Settings tabs register through the `clouansp_admin_tabs` filter and currently are,
in order: Info, Wiki, Glossary, Variables, Maps, Icons, Stories, Substories,
Import / Export.
Info comes first, so the top-level CNS menu entry opens it. A tab can name a
Dashicon in the optional `icon` key; without one it shows its label only.

### `src/shared/`

| Path                                                          | What it is                                                                         |
| ------------------------------------------------------------- | ---------------------------------------------------------------------------------- |
| `admin/EditorHeader`, `ModeRail`, `ModeLayout`                | frame of both editors: header with the save state, the modes, side panel and stage |
| `admin/CanvasZoomWrap`, `CanvasTools`                         | zoom, fullscreen and the floating toolbar of a canvas                              |
| `admin/useCanvasKeyboard.ts`, `canvasKeys.ts`, `Shortcuts`    | canvas shortcuts, when they may act, and the dialog that lists them                |
| `admin/saves.ts`                                              | the save tracker behind "All changes saved"                                        |
| `admin/Section`, `Dialog`, `ActionMenu`, `Callout`, `Notices` | panel section, dialog, ⋮ menu, inline remark, snackbar notices                     |
| `admin/ColorField`, `NumberField`, `ImageField`, …            | form fields; `SegmentedControl` and `MediaSelectButton` belong here too            |
| `admin/icons.tsx`, `api.ts`                                   | icons `@wordpress/icons` lacks; the REST wrapper                                   |
| `map-geometry.ts`                                             | map + story canvases, editor and frontend                                          |
| `frontend/drawer.js`                                          | shell of the infobox drawer for the map and story blocks                           |
| `frontend/map-infobox.js`                                     | content of a map's infobox drawer, for both blocks and the map editor's Preview    |
| `frontend/layer-toggles.js`                                   | areas/objects/labels toggles for both blocks                                       |
| `scss/_tokens.scss`                                           | colors, spacing, radii, screen sizes: the only place for new values                |
| `scss/_editor.scss`, `_admin.scss`                            | everything the two editors look alike in                                           |
| `scss/_badges.scss`, `_callout.scss`                          | badges and remarks, on the settings screens too                                    |
| `scss/_drawer.scss`                                           | infobox drawer styling, for whichever block is on the page                         |

### What the merge deduplicated

| Was                                                                                                | Now                                              |
| -------------------------------------------------------------------------------------------------- | ------------------------------------------------ |
| 4 identical `cns-settings-page.php` copies behind `function_exists` guards                         | `includes/settings-page.php`, one unguarded copy |
| `archive.php` in map + story, plus the same logic inline in the wiki                               | `includes/archive.php`                           |
| `cache.php` in map + story                                                                         | `includes/cache.php`                             |
| `capabilities.php` in map + story                                                                  | `includes/capabilities.php`                      |
| 3 rewrite-flush flags and init handlers                                                            | one `clouansp_needs_rewrite_flush` flag          |
| 2 DB version options and upgrade routines                                                          | one `clouansp_db_version`                        |
| `ColorField` / `Notices` (byte-identical copies)                                                   | `src/shared/admin/`                              |
| `EditorHeader` / `TabBar` (near-identical)                                                         | `src/shared/admin/`, now with `ModeRail`         |
| 2 `apiFetch` wrappers                                                                              | `src/shared/admin/api.ts`                        |
| ~120 lines of byte-identical admin CSS                                                             | `src/shared/scss/_admin.scss`                    |
| infobox drawer + layer toggles duplicated in the map and story `view.js`                           | `src/shared/frontend/`                           |
| drawer CSS that only shipped with the map block, leaving a story-only page with an unstyled drawer | `src/shared/scss/_drawer.scss`, used by both     |

**Still duplicated:** `setupZoomControls` in `src/blocks/map/view.js` and
`src/blocks/story/view.js` is ~86% identical. It differs in the scroll
container it uses, its class prefix, its fullscreen target and one extra Esc
guard — and in that the story copy sets `canvas.style.maxWidth = '100%'` where
the map copy clears it, which is why the story stylesheet needs `!important` to
win in fullscreen. Unifying it needs browser verification at both breakpoints.

### Existence checks removed

The three plugins guarded against each other's absence. In one plugin those
branches are unreachable, so they are gone:

-   `cns-story-suite` bailing out unless `CNS_MAP_SUITE_VERSION` was defined, and
    refusing to activate unless cns-map-suite was active.
-   `function_exists( 'cns_map_suite_get_map_data' )` before the story code read
    map data.
-   `WP_Block_Type_Registry::is_registered( 'cns-wiki-suite/infobox' )` before the
    map extracted infoboxes from a linked post.
-   `wp_style_is( …, 'registered' )` before the map block enqueued infobox styles.
-   The `cns_map_editor_extensions` filter and its `hasStorySuite` flag, which let
    the story plugin add the map editor's Stories mode. It is always there now.
-   `post_type_exists()` guards around `register_post_type()`.

---

## Admin screens

### Settings screens and lists

Every tab prints its own page header with the only `<h1>`, then
`<hr class="wp-header-end">`. Core moves all notices to that line, so without it
they land inside the header or a card.

The [Maps list](docs/screenshots/screenshot-9.png) has filters for mode and
publication status. Select a title or date heading to sort, and use the search
box to narrow the results. Maps, Stories, Substories and Variables share
`includes/admin-list.php`. The WordPress sidebar calls the last screen
**Data variables** and the CNS tab calls it **Variables**.

List navigation uses GET forms and links. Settings and variable edits use
submit buttons. The PHP forms work without JavaScript. The canvas editors and
the Import / Export app require JavaScript.

The Wiki and the Glossary tab save into one option, `clouansp_wiki_settings`.
WordPress runs a sanitize callback twice when an option is saved for the first
time, and the second time it gets its own output. So
`clouansp_sanitize_wiki_settings()` must never take a missing key for a switch
that was turned off. `test-wiki-settings.php` covers this.

### Editors

Both editors are built from the same parts: a header, a rail with the modes, a
side panel and a stage with the canvas. The map editor has the modes Settings,
Description, Objects, Areas, Labels, Preview and Stories, or Settings,
Description and Hierarchy for a MasterMap. The story editor has Settings,
Canvas, Nodes and Paths.

On the map, **Other layers** keeps nearby objects, areas or labels in view
while editing one layer. **Preview** lets an author open a linked infobox
without changing the map. Check unpublished content as a logged-out reader
as well. See [What visitors may see](#what-visitors-may-see).

In the story editor, **Canvas** groups nodes by path. Drag a node to move it
on the map. Use **Move earlier** or **Move later** in the node menu to change
the order. **Nodes** lists the outgoing connections. The first one at a fork
is the main route. **Paths** controls the groups and their markers.

The shortcut list is specific to the current mode. Open **All shortcuts** or
press `?` outside an input. For example, arrow keys move a selected map
object by one pixel, and Shift plus an arrow moves it by ten.

Objects, areas, labels and regions behave alike. What differs is in
`src/map/admin/app/itemKinds.ts` (routes, texts, how a row, its form and the
request body translate into each other), what they share in `ItemDetails.tsx`,
`useItems.ts` and `panels/ItemsMode.tsx`.

The header distinguishes **Unsaved changes** in a form from **Saving…** and
**All changes saved**. A failed move can leave the canvas ahead of the server.
Use **Try again** on the notice to repeat the operation. In
`src/shared/admin/saves.ts`, `SaveTracker` serializes requests with the same
lane and tracks failures by key. Include the list refresh in the retried task
so the panel and canvas agree after a retry.

### Screen sizes

| Viewport        | Behavior                                                              |
| --------------- | --------------------------------------------------------------------- |
| 1440 px and up  | full spacing                                                          |
| 1024 to 1439 px | same layout; spacing and larger type shrink, nothing scrolls sideways |
| below 1024 px   | tabs and modes become a dropdown menu, columns stack                  |

See the [compact section menu](docs/screenshots/screenshot-10.png) on the Wiki tab.
The limit is `$bp-compact` in `_tokens.scss`. Everything that shrinks uses
`fluid($min, $max)` from the same file; body text stays at 13 px. Check 1024 px
with the WordPress menu open and folded, an RTL language, and a language with
long words.

### Rules that are easy to break

-   **Step numbers.** `src/story/admin/app/nodeTree.ts` and
    `src/blocks/story/view.js` number the nodes of a story by the same rules
    (`1.2.1`, `★` for the start). Change both or neither, or authors see other
    numbers than readers.
-   **Aspect ratio is width ÷ height.** `mapCanvasHeight()` in
    `map-geometry.ts` is the one place that turns it into a height for stories,
    by the same rule as `includes/map/map-data.php`.
-   **Stored negatively, shown positively.** `disableMapClick`, `hideWindow` and
    `labelHidden` / `style_label_hidden` are inverted in the control only.
-   **Map layers of a story are one setting** (`showAreas`, `showObjects`,
    `showLabels`) with two controls: in Settings and in the canvas toolbar. It
    also sets what readers see first.
-   **One mode at a time.** Only the active mode is mounted. What has to survive
    a change of mode lives in `MapEditorApp` or `StoryEditorApp`.
-   **Shortcuts belong to the canvas.** They act only while
    `areCanvasKeysActive()`, so arrow keys and Delete keep their meaning in
    fields, menus and on buttons. A new shortcut also goes into the
    `shortcuts.ts` of its editor, which feeds the dialog.
-   **List parameters.** The status filter is `post_status`, because `status=trash`
    selects the trash. The map filter is `story_map`, because `map_id` belongs to
    the map editor.
-   **Menu highlight.** The editors are hidden submenu pages. They are registered
    after the tabs and taken out before the menu is printed, see
    `clouansp_admin_register_editor_page()`.
-   **Two kinds of blue.** `$color-accent` follows the user's admin color scheme
    and is for the interface. `#2271b1` in `.ts`, `.tsx`, `.js` and `.php` files
    is the default color of objects and other content, and has to stay fixed.
-   **A child map has one region per MasterMap.** The table has a unique key on
    the pair.
-   **React 18.** WordPress brings its own React, whatever `node_modules` has. A
    function component gets no `ref` there without `forwardRef`.

---

## What visitors may see

A public map or story can point at things that are not public. Titles, texts,
images and links of those must not get out through it.

| Linked item                                                   | Shown to                                                                                     | Decided by                                                                   |
| ------------------------------------------------------------- | -------------------------------------------------------------------------------------------- | ---------------------------------------------------------------------------- |
| the map itself, its child and parent maps, the map of a story | everyone if published; private: `read_private_posts`; otherwise `clouansp_manage_maps`       | `clouansp_map_suite_is_map_visible()`                                        |
| post connected to an object, area or label                    | everyone if its status is public, otherwise whoever may read that post; never from the trash | `clouansp_map_suite_is_linked_post_visible()`, used by `…_resolve_infobox()` |
| substory of a node                                            | everyone if published, otherwise whoever may read it                                         | `clouansp_story_suite_serialize_node()` with `$public = true`                |

-   A post with a password shows its title and link, and nothing else until the
    password is entered.
-   `clouansp_map_suite_get_map_data()` checks connected posts, but not maps. Its
    caller filters those, as both `render.php` files do.
-   A story whose map is hidden keeps only the proportions and the background
    color of that map, so its nodes stay in place. The story editor tells the
    author, who can still see the map.
-   Pass `'as_visitor' => true` to see infoboxes as a logged-out visitor does. The
    map editor's Preview uses it, because its author can read more than readers.

A new place that prints linked content needs one of these checks and a case in
`test-visibility.php`.

### Texts and HTML handed to the scripts

Titles, labels and excerpts are plain text for the scripts, which escape them
themselves. Stored, they can hold entities: sanitizing turns `I <3 maps` into
`I &lt;3 maps`, and generated excerpts contain `&#8217;`. So they are decoded where
they are read, for the pages and the editors alike:

-   `clouansp_map_suite_editable_text()` for what can be typed in an editor. It
    leaves a text alone that the next save would damage, like a literal
    `&lt;b&gt;`.
-   `clouansp_map_suite_plain_text()` for what is only shown.

In `infobox_resolved`, `content` and `infoboxes` are HTML and are inserted as they
are.

The story block carries its data in an attribute. `esc_attr()` keeps entities it
finds there and the browser decodes them, which would turn a harmless
`&lt;script&gt;` in an infobox into a real tag. The data is therefore encoded with
`JSON_HEX_AMP`. Keep that flag, also in any new block that does the same.

---

## Data variables

A variable is a text, a number or a calculation that authors insert into articles
and infobox rows. It is changed under CNS → Data variables, and every article then
shows the new value. All variables live in one table, `clouansp_variables`.

The [Variables list](docs/screenshots/screenshot-6.png) lets an editor change
several values and choose **Save values** once. In the example, the city was
founded in 412. With `current_year` set to 745, the formula
`current_year - founding_of_aerilon` returns 333. Changing the year to 746
updates the result to 334. Calculated cells show results. Edit the variable
itself to change the formula.

The editor saves each inserted value in a span.

```html
<span class="clouansp-variable" data-clouansp-variable="UUID">1342</span>
```

-   **The UUID counts, the text is a copy** from the moment it was inserted. Every
    page view puts in the current value. If the variable is gone, the copy stays, so
    deleting one never leaves a hole in a sentence. The editor shows the copy too.
-   **Output goes through `clouansp_variables_render()`.** It runs on `the_content`.
    Infoboxes on maps and stories do not pass that filter, so
    `clouansp_map_suite_extract_infoboxes()` calls it. A new place that prints
    blocks without `the_content` has to do the same.
-   **Cost:** content without variables runs no query. Other content runs one for all
    its variables together, or none with a persistent object cache.
-   **Calculations** use `+ - * / %` and parentheses; `%` is the remainder. They may
    use number variables, not other calculations, so there can be no loops. The
    result is stored and only worked out again when a number or the formula changes.
    Formulas are stored with UUIDs and shown with keys, so a key can be changed.
    `formula.php` reads them itself, there is no `eval()`.
-   **A number that a calculation uses** cannot be deleted or change its type.
-   **Only text and infobox rows take variables**, not titles, map labels or node
    titles.
-   **Infobox rows:** a row with variables has its markup in `ddHtml`, next to the
    plain text in `ddText`. A row without them is saved as it always was, which is
    why the block needed no deprecation.
-   **Permissions:** `clouansp_manage_variables` (administrators and editors) to
    create, change and delete. `edit_posts` is enough to search and insert.

---

## Import and export

### Move one story between sites

Open **CNS → Import / Export** as an administrator on each site. The tab
and transfer endpoints require `manage_options`. Both servers need PHP's
`ZipArchive` class. Enable Wiki and Glossary on the destination if the
export includes those entries. Otherwise they stay hidden and can lose
their category or tag assignments.

**Before exporting**, review drafts and private content. All available
items start selected. Keep the ZIP private. **Post passwords are omitted.**
A newly imported published post can become public immediately. Exclude
protected entries or import on a private staging site and restore protection
before publication. Back up the receiving site before overwriting content.

1. **Export.** Clear all groups except **Substories**. Expand **Stories**
   and select *The voyage of the Larkspur*. The example site has ten substories,
   all used by this story.
   **Summary** points out that the story uses *The Eastern Marches*. Choose
   **Select needed items** and review the summary again to bring along the
   map and its dependencies. For this example we deliberately leave the map
   out and choose **Export 11 items**.
2. **Import.** Drop the ZIP onto the destination's **Import** panel or use
   **Choose file**. In this example the site already has three of the
   substories. Expand the two lists to check the eight additions and three
   overwrites. The importer also finds 17 new images and reuses three.
   **Cancel** if any local edits should survive, then export a smaller selection.
3. **Review links.** Under **Linked content not in this file**, accept the
   match or use **Change** or **Choose replacement**. For the example, leave
   the map disconnected and choose **Import 11 items**. Read the completion
   report for failed items, missing images and disconnected links.

| Export selection | Import review |
| --- | --- |
| [![One story and ten substories selected, with a warning about the missing map](docs/screenshots/screenshot-3.png)](docs/screenshots/screenshot-3.png) | [![Eight additions, three overwrites, seventeen new images and a choice of replacement map](docs/screenshots/screenshot-4.png)](docs/screenshots/screenshot-4.png) |

Once the destination has a suitable map, open **Unresolved links** and choose
**Reconnect** on the story. For links inside post content, **Edit to relink**
opens the post so you can restore the block or glossary link there. **Dismiss**
removes the reminder and leaves the link disconnected.

![The story awaiting a map in Unresolved links](docs/screenshots/screenshot-5.png)

### How transfers work

The three panels in `src/transfer/admin/index.tsx` stay mounted as the user
switches views. The export selection and pending import survive tab changes
within this screen. A page reload loses that UI state.

| Stage | Implementation |
| --- | --- |
| Selection | `transfer.php` lists content and dependencies. `ExportPanel.tsx` recalculates the summary when a checkbox changes. Linked ordinary WordPress posts are references only. |
| Download | `export.php` writes `manifest.json`, `index.json`, a JSON file per content type and the referenced images under `media/`. IDs in the files belong to the source site. Settings and trashed entries stay behind. |
| Review | `import.php` checks the format, stages the ZIP in a temporary directory and ties the review token to the uploader. Run and cancel clean up the file. A scheduled cleanup handles abandoned uploads after a day. |
| Apply | The importer handles media and variables first. It then creates or updates posts before resolving their links in a second pass. Check the report for individual failures, since successful writes can remain after a partial import. |
| Repair | `unresolved.php` stores missed references in `clouansp_transfer_unresolved`. A MasterMap region with a missing child is created when the child is reconnected. |

### Matching and compatibility

-   **Included posts** match by post type and UUID. The exported version
    replaces a match. A new UUID creates an entry even when its title is
    familiar. **Referenced posts outside the ZIP** can also match by type and
    slug. A manual choice overrides the suggestion.
-   **Attachments** with matching UUIDs are reused. New files go through
    `media_handle_sideload()` and the SVG sanitizer. Posts use
    `wp_insert_post()` or `wp_update_post()`. Map and story data goes through
    the editors' REST endpoints. Add new fields to the endpoint first.
-   **Variables** use UUIDs in text and formulas. Include the numbers a
    calculation depends on. If a number is missing from both the ZIP
    and the destination, the dependent formula cannot be imported. Text
    with an unresolved variable retains its saved value. See `includes/transfer/variables.php`.
-   **Categories** carry their ancestors in order from the root. The importer
    creates missing parents and reuses existing terms.
-   **Format changes** only require a new `CLOUANSP_TRANSFER_FORMAT` when
    older versions would misinterpret the file. Keep optional fields
    backwards compatible. The importer rejects a higher format version.

Add new fields to `tests/class-sample-content.php` so `tests/test-round-trip.php`
can check that they survive export and import.

---

## Block deprecations

Infobox, Infobox Group and Infobox Row are static blocks: their markup, class
names included, is saved into post content. 0.2.0 prefixed those classes, so
each block carries a `deprecated.js` with a verbatim copy of its pre-0.2.0
`save()`. The editor upgrades old blocks silently and they are saved with the
new markup on the next post save; until then the front end still serves the
old, now unstyled, classes. Never edit a deprecated `save()` — add a new
deprecation instead. `display_mode` values are stored attributes and keep
their old spellings; `save.js` maps each one to a modifier class.

---

## Theme independence

The plugin is self-contained and makes no assumptions about the active theme.

-   `assets/css/wiki-layout.css` gives the wiki's `clouansp-col*` columns sensible
    proportions on any theme, since the classes carry no widths of their own.
-   Block templates (`single-clouansp_map`, `single-clouansp_wiki`, `single-clouansp_story`) are
    registered by the plugin and sit below theme templates, so a theme can
    override any of them by shipping a template of the same name.

## Uninstall

`uninstall.php` always drops the seven `clouansp_map_*` / `clouansp_story_*` tables and
`clouansp_variables`, and deletes every option. Kept articles go on showing the text
their variables were last saved with. On top of that:

| Post type           | Deleted                                                  |
| ------------------- | -------------------------------------------------------- |
| `clouansp_map`      | always                                                   |
| `clouansp_story`    | always                                                   |
| `clouansp_substory` | `clouansp_story_suite_delete_substories_on_uninstall`    |
| `clouansp_wiki`     | `clouansp_wiki_settings['wiki_delete_on_uninstall']`     |
| `clouansp_glossary` | `clouansp_wiki_settings['glossary_delete_on_uninstall']` |
| icon attachments    | `clouansp_map_suite_delete_icons_on_uninstall`           |

Maps and stories are unconditional because their entire substance lives in the
dropped tables — a map is its objects, areas and labels, a story is its nodes,
paths and edges — so the surviving post is an entry nothing can render or edit.
Their descriptions go with them, which is a real if minor loss: that text is a
caption for geometry that no longer exists.

The rest is authored writing that reads fine without the plugin, so it stays
opt-in, defaulting to keep. A kept post is not visible in wp-admin once the
plugin is gone (its post type is unregistered), but the rows survive and
reappear on reinstall.

`wp_delete_post()` re-parents attachments rather than deleting them, so featured
images and map backgrounds survive in the media library either way.

## No outbound requests

The plugin makes no HTTP requests: no `wp_remote_*`, no cURL, no external
scripts, fonts or stylesheets. Keep it that way — it is what keeps the wp.org
listing free of an external-services disclosure.

---

## Development

Needs Node.js 20.19 or later (`sass` and `chokidar` require it).

```sh
npm ci                           # exact dependency tree from package-lock.json
npm run build                    # production: minified, no source maps
npm start                        # watch mode: unminified + source maps
npm run lint:ts                  # tsc --noEmit
npm run lint:js                  # eslint
npm run lint:css                 # stylelint
npm run format                   # prettier
npm run plugin-zip               # distributable zip, per files[] in package.json
```

`build/` is committed, so a checkout runs as-is; the plugin registers no
blocks without `build/blocks-manifest.php`. Rebuild and commit `build/`
whenever `src/` changes.

**Always `npm run build` before `npm run plugin-zip` or committing,** and stop
the watcher first — both write to `build/`. `npm start` leaves an unminified
bundle plus ~1.4 MB of source maps there, and a production build does not
delete them: remove leftover `build/**/*.map` files by hand, or `plugin-zip`
and git will happily ship them.

`npm ci` needs no flags. Adding or upgrading a dependency with `npm install`
does: without the lockfile pinning versions, `@wordpress/icons`' React peer
range conflicts, so use `npm install --legacy-peer-deps <package>`.

The codebase is not prettier-clean; `npm run format` would rewrite large
amounts of unrelated code. Match the surrounding style instead, and check that
lint errors you care about fall on lines you actually touched. To fix a single
file, name it before the option: `npx wp-scripts lint-js <file> --fix`. The other
way round, the file counts as the value of `--fix` and the whole project is
rewritten.

### Tests

The PHPUnit suite is in `tests/`:

| Files                                                                          | What they cover                                            |
| ------------------------------------------------------------------------------ | ---------------------------------------------------------- |
| `test-uid.php`                                                                 | content UUIDs                                              |
| `test-export.php`, `test-import.php`, `test-resolver.php`, `test-security.php` | the import / export tool                                   |
| `test-round-trip.php`                                                          | the sample content, exported and imported again            |
| `test-visibility.php`                                                          | what maps and stories reveal to whom                       |
| `test-texts.php`                                                               | texts with `<` and `&` on pages and in the editors         |
| `test-variables.php`                                                           | data variables: saving, formulas, output, permissions      |
| `test-wiki-settings.php`                                                       | saving the Wiki and Glossary tabs, also for the first time |
| `test-admin-lists.php`                                                         | sorting and filters of the admin lists                     |
| `test-story-map.php`, `test-map-preview.php`, `test-map-hierarchy.php`         | what the editors get from the server                       |

The editors themselves have no automated tests. The suite runs in [wp-env](https://developer.wordpress.org/block-editor/reference-guides/packages/packages-env/)
(Docker), against the WordPress test library wp-env provides:

```sh
npm run test:php:setup           # once: start wp-env, composer install in the container
npm run test:php                 # run the suite
npm run env stop                 # stop the containers
```

The tests use the database of wp-env's second site (<http://localhost:8889>) and
reinstall it on every run. Content you made there is gone afterwards.

`tests/`, `composer.json`, `phpunit.xml.dist`, `.wp-env.json` and `vendor/`
are development files: `files[]` in package.json leaves them out of
`plugin-zip`, so they never reach SVN.

### Sample content

`tests/class-sample-content.php` creates ten complete entries of every type:
wiki articles, glossary terms, maps, stories, substories and icons, plus ten
objects, areas, labels and regions, more than ten nodes, paths and lines, and ten
data variables.
Every field is filled, every choice of a setting is used at least once, and the
entries link to each other. The ninth entry of a type is private and the tenth
is a draft.

To load it into the wp-env site (<http://localhost:8888>), turn the glossary on
under CNS → Glossary, then run:

```sh
npx wp-env run cli --env-cwd=wp-content/plugins/clouds-and-spaceships \
  wp eval-file tests/class-sample-content.php --user=admin
```

It does nothing if the sample content is already there. For another site, export
it under CNS → Import / Export and import the file there.

### Screenshots

The [ten numbered PNGs](docs/screenshots/) in the source repository match the captions in
`readme.txt`. Keep this order when replacing a capture. For the WordPress.org
listing, copy the PNGs into the top-level SVN `assets/` directory. The
repository keeps them under `docs/screenshots/` so `npm run plugin-zip`
leaves them out of the installable plugin.

### wp.org compliance

For a development checkout, select **Use .pcpignore custom exclusions** in
Plugin Check 2.2 or later, or run `wp plugin check clouds-and-spaceships --use-pcpignore`.
This skips local configuration, tests, migration tools and the generated ZIP.
The release contents are still controlled by `files` in `package.json`.

Before submitting, check the unpacked ZIP without exclusions. Run these
commands from this directory with Plugin Check active and the watcher stopped.

```sh
npm run build && npm run plugin-zip
release_dir=$(mktemp -d)
unzip -q clouds-and-spaceships.zip -d "$release_dir"
wp plugin check "$release_dir/clouds-and-spaceships"
```

For a quick PHP check without a database, run the review ruleset and
the separate Plugin Check database sniff.

```sh
php ../plugin-check/vendor/bin/phpcs \
  --standard=../plugin-check/phpcs-rulesets/plugin-review.xml \
  --extensions=php --ignore="*/node_modules/*,*/vendor/*,*/tests/*,*/tools/*" -p -s .
php ../plugin-check/vendor/bin/phpcs \
  --standard=PluginCheck --sniffs=PluginCheck.Security.DirectDB \
  --extensions=php --ignore="*/node_modules/*,*/vendor/*,*/tests/*,*/tools/*" -p -s .
```

The review ruleset includes `plugin-check.ruleset.xml`. `phpcs:ignore` applies only to
the single following line, and a continuation comment after it cancels it.
