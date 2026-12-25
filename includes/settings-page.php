<?php
/**
 * CNS settings page — the tabbed "Clouds and Spaceships" admin screen.
 *
 * Providers add their tabs via the `clouansp_admin_tabs` filter:
 *
 *   add_filter( 'clouansp_admin_tabs', function ( array $tabs ): array {
 *       $tabs['my-slug'] = [
 *           'menu_title' => 'My Suite',       // sidebar label
 *           'title'      => 'My Suite Title', // horizontal tab label
 *           'capability' => 'manage_options',
 *           'callback'   => 'my_suite_render_tab', // callable
 *           'priority'   => 40,               // lower = further left/up
 *           'icon'       => 'dashicons-admin-generic', // optional Dashicon class
 *       ];
 *       return $tabs;
 *   } );
 *
 * Each tab becomes an admin page with the slug clouansp-settings-{slug}. The bare
 * parent slug clouansp-settings also resolves to the lowest-priority tab, so old
 * bookmarks keep working.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Returns the ordered tab definitions from every active provider.
 * Result is cached so apply_filters only runs once per request.
 */
function clouansp_admin_get_tabs(): array {
    static $tabs = null;
    if ( null !== $tabs ) {
        return $tabs;
    }

    $tabs = (array) apply_filters( 'clouansp_admin_tabs', [] );

    uasort( $tabs, static function ( array $a, array $b ): int {
        return ( (int) ( $a['priority'] ?? 50 ) ) <=> ( (int) ( $b['priority'] ?? 50 ) );
    } );

    return $tabs;
}

/**
 * Returns the WP admin page slug for a given tab slug.
 */
function clouansp_admin_page_slug( string $tab_slug ): string {
    return 'clouansp-settings-' . $tab_slug;
}

/**
 * Resolves the tab slug of the settings page being requested, or null when the
 * current request is not a CNS settings page. The bare parent slug
 * (clouansp-settings) maps to the default (lowest-priority) tab.
 */
function clouansp_admin_active_tab(): ?string {
    $tabs = clouansp_admin_get_tabs();
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- routing only; reads which admin page is being rendered.
    $page = sanitize_key( wp_unslash( $_GET['page'] ?? '' ) );

    if ( 'clouansp-settings' === $page ) {
        return array_key_first( $tabs );
    }
    foreach ( $tabs as $slug => $tab ) {
        if ( $page === clouansp_admin_page_slug( $slug ) ) {
            return $slug;
        }
    }
    return null;
}

// ── Menu registration ─────────────────────────────────────────────────────────

add_action( 'admin_menu', 'clouansp_admin_register_menus', 99 );

function clouansp_admin_register_menus(): void {
    $tabs = clouansp_admin_get_tabs();
    if ( ! $tabs ) {
        return;
    }

    $default = $tabs[ array_key_first( $tabs ) ];

    // Top-level entry — dashicons-cloud, position 99 = bottom of sidebar.
    add_menu_page(
        __( 'Clouds and Spaceships', 'clouds-and-spaceships' ),
        __( 'CNS', 'clouds-and-spaceships' ),
        $default['capability'] ?? 'manage_options',
        'clouansp-settings',
        'clouansp_admin_render_page',
        'dashicons-cloud',
        99
    );

    // One named submenu per tab.
    foreach ( $tabs as $slug => $tab ) {
        add_submenu_page(
            'clouansp-settings',
            __( 'Clouds and Spaceships', 'clouds-and-spaceships' ),
            esc_html( $tab['menu_title'] ),
            $tab['capability'] ?? 'manage_options',
            clouansp_admin_page_slug( $slug ),
            'clouansp_admin_render_page'
        );
    }

    // Remove the auto-generated duplicate of the parent entry; the top-level
    // link then points at the first tab's submenu page.
    remove_submenu_page( 'clouansp-settings', 'clouansp-settings' );
}

/**
 * Registers a full-screen editor under the CNS menu without showing it there.
 *
 * Core looks up the page title and the menu to highlight in the submenu, so the
 * entry has to exist while a page loads. clouansp_admin_hide_editor_pages()
 * takes it out before the menu is printed. Call this after the tabs are
 * registered (priority 100): core links the CNS entry to the first submenu page
 * a user can open, and that must stay a tab.
 */
function clouansp_admin_register_editor_page( string $slug, string $title, string $capability, callable $callback ): void {
    add_submenu_page( 'clouansp-settings', $title, $title, $capability, $slug, $callback );
}

add_action( 'admin_enqueue_scripts', 'clouansp_admin_hide_editor_pages', 0 );

function clouansp_admin_hide_editor_pages(): void {
    global $_wp_real_parent_file;
    // Core renames the menu to its first page, see above.
    $parent = $_wp_real_parent_file['clouansp-settings'] ?? 'clouansp-settings';
    remove_submenu_page( $parent, CLOUANSP_MAP_PAGE_EDITOR );
    remove_submenu_page( $parent, CLOUANSP_STORY_PAGE_EDITOR );
}

add_filter( 'submenu_file', 'clouansp_admin_highlight_editor_tab' );

/** Marks Maps or Stories as the current submenu entry while its editor is open. */
function clouansp_admin_highlight_editor_tab( ?string $submenu_file ): ?string {
    $tabs = [
        CLOUANSP_MAP_PAGE_EDITOR   => CLOUANSP_MAP_PAGE_SETTINGS_MAPS,
        CLOUANSP_STORY_PAGE_EDITOR => CLOUANSP_STORY_PAGE_SETTINGS,
    ];
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- routing only; reads which admin page is being rendered.
    $page = sanitize_key( wp_unslash( $_GET['page'] ?? '' ) );
    return $tabs[ $page ] ?? $submenu_file;
}

// ── Page renderer ─────────────────────────────────────────────────────────────

function clouansp_admin_render_page(): void {
    $tabs       = clouansp_admin_get_tabs();
    $active_tab = clouansp_admin_active_tab() ?? array_key_first( $tabs );
    $active     = $tabs[ $active_tab ] ?? null;

    if ( ! $active || ! current_user_can( $active['capability'] ?? 'manage_options' ) ) {
        wp_die( esc_html__( 'You do not have permission to access this page.', 'clouds-and-spaceships' ) );
    }
    ?>
    <div class="wrap clouansp-admin">

      <?php clouansp_admin_render_header( $tabs, $active_tab ); ?>

      <div class="clouansp-admin__content">
        <?php
        if ( is_callable( $active['callback'] ?? null ) ) {
            call_user_func( $active['callback'] );
        } else {
            echo '<p>' . esc_html__( 'No content available for this tab.', 'clouds-and-spaceships' ) . '</p>';
        }
        ?>
      </div>

    </div>
    <?php
}

/**
 * The band above every tab: brand and tab navigation.
 *
 * The brand is not a heading, because each tab prints its own <h1>. The
 * navigation is printed twice from one loop, as a tab strip and as a dropdown
 * menu for narrow screens. The stylesheet hides one of them with display:none,
 * so assistive technology and the Tab key only ever meet the other.
 */
function clouansp_admin_render_header( array $tabs, string $active_tab ): void {
    $links = [];
    foreach ( $tabs as $slug => $tab ) {
        if ( ! current_user_can( $tab['capability'] ?? 'manage_options' ) ) {
            continue;
        }
        $links[] = [
            'url'     => admin_url( 'admin.php?page=' . clouansp_admin_page_slug( $slug ) ),
            'title'   => $tab['title'],
            'icon'    => $tab['icon'] ?? '',
            'current' => $slug === $active_tab,
        ];
    }
    ?>
      <div class="clouansp-admin-header">
        <span class="clouansp-admin-header__brand">
          <span class="clouansp-admin-header__mark dashicons dashicons-cloud" aria-hidden="true"></span>
          <?php esc_html_e( 'Clouds and Spaceships', 'clouds-and-spaceships' ); ?>
        </span>
        <nav class="clouansp-admin-header__nav" aria-label="<?php esc_attr_e( 'CNS settings sections', 'clouds-and-spaceships' ); ?>">
          <details class="clouansp-menu clouansp-admin-header__menu">
            <summary>
              <?php echo esc_html( $tabs[ $active_tab ]['title'] ?? '' ); ?>
              <span class="dashicons dashicons-arrow-down-alt2" aria-hidden="true"></span>
            </summary>
            <div class="clouansp-menu__panel">
              <?php clouansp_admin_render_nav_links( $links, 'clouansp-menu__item' ); ?>
            </div>
          </details>
          <div class="clouansp-admin-header__tabs">
            <?php clouansp_admin_render_nav_links( $links, 'clouansp-admin-header__tab' ); ?>
          </div>
        </nav>
      </div>
    <?php
}

/** Prints one set of tab links. A tab without an icon renders its label only. */
function clouansp_admin_render_nav_links( array $links, string $class_name ): void {
    foreach ( $links as $link ) :
        ?>
            <a href="<?php echo esc_url( $link['url'] ); ?>" class="<?php echo esc_attr( $class_name ); ?>"<?php echo $link['current'] ? ' aria-current="page"' : ''; ?>>
              <?php if ( $link['icon'] ) : ?>
                <span class="dashicons <?php echo esc_attr( $link['icon'] ); ?>" aria-hidden="true"></span>
              <?php endif; ?>
              <?php echo esc_html( $link['title'] ); ?>
            </a>
        <?php
    endforeach;
}

// ── Shared assets ─────────────────────────────────────────────────────────────
//
// The media picker is used by more than one tab (the wiki and story placeholder
// thumbnails), so it lives here and loads on every CNS settings page. So does the admin-settings bundle, which carries the
// layout language every tab is built from and the confirm prompt for
// destructive links.
//
// That bundle is deliberately separate from the map and story editor bundles.
// Tabs that need an editor's React app — Icons — add that bundle on top;
// nothing else does.

add_action( 'admin_enqueue_scripts', 'clouansp_admin_enqueue_shared_assets' );

function clouansp_admin_enqueue_shared_assets( string $hook ): void {
    if ( ! str_contains( $hook, 'clouansp-settings' ) ) {
        return;
    }

    $asset = clouansp_asset( 'admin-settings/index' );

    wp_enqueue_style(
        'clouansp-admin-settings',
        CLOUANSP_URL . 'build/admin-settings/index.css',
        [],
        $asset['version']
    );
    wp_style_add_data( 'clouansp-admin-settings', 'rtl', 'replace' );
    wp_enqueue_script(
        'clouansp-admin-settings',
        CLOUANSP_URL . 'build/admin-settings/index.js',
        // jQuery for the media picker below, which rides on this handle.
        array_merge( [ 'jquery' ], $asset['dependencies'] ),
        $asset['version'],
        true
    );

    wp_enqueue_media();
    wp_add_inline_script( 'clouansp-admin-settings', clouansp_admin_media_picker_js() );
}

/**
 * Media picker buttons. Each button passes its own translated labels as data
 * attributes; the strings handed in as l10n are the fallbacks.
 */
function clouansp_admin_media_picker_js(): string {
    $l10n = [
        'title'  => __( 'Select image', 'clouds-and-spaceships' ),
        'button' => __( 'Use this image', 'clouds-and-spaceships' ),
        'change' => __( 'Change image', 'clouds-and-spaceships' ),
        'select' => __( 'Select image', 'clouds-and-spaceships' ),
    ];

    return sprintf( <<<'JS'
(function ($, l10n) {
    // A value set by script fires no event, and jQuery's trigger() only reaches
    // jQuery listeners. The unsaved-changes bar listens for the native event.
    function setValue(inputId, value) {
        var input = document.getElementById(inputId);
        input.value = value;
        input.dispatchEvent(new Event('change', { bubbles: true }));
    }

    $(function () {
        $('.clouansp-media-btn').on('click', function (e) {
            e.preventDefault();
            var btn      = $(this);
            var inputId  = btn.data('input');
            var imgId    = btn.data('preview');
            var removeId = btn.data('remove');
            var frame    = wp.media({
                title:    btn.data('title') || l10n.title,
                button:   { text: l10n.button },
                multiple: false,
                library:  { type: 'image' },
            });
            frame.on('select', function () {
                var att = frame.state().get('selection').first().toJSON();
                setValue(inputId, att.id);
                $('#' + imgId).attr('src', att.url).show();
                $('#' + removeId).show();
                btn.text(btn.data('change-label') || l10n.change);
            });
            frame.open();
        });

        $('.clouansp-media-remove-btn').on('click', function (e) {
            e.preventDefault();
            var btn      = $(this);
            var inputId  = btn.data('input');
            var imgId    = btn.data('preview');
            var pickerId = btn.data('picker');
            setValue(inputId, '');
            $('#' + imgId).attr('src', '').hide();
            btn.hide();
            $('#' + pickerId).text($('#' + pickerId).data('select-label') || l10n.select);
        });
    });
})(jQuery, %s);
JS,
        wp_json_encode( $l10n )
    );
}
