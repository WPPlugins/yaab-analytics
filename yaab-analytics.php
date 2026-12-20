<?php
/**
 * Plugin Name: Yaab: Plan de taggage, Analytics, Heatmap & Entonnoirs
 * Plugin URI: https://yaab.fr
 * Description: No-code tracking plan for WordPress: Yaab scans your page, you pick what to track. Analytics, heatmap and funnels included.
 * Version: 1.3.1
 * Requires at least: 5.0
 * Requires PHP: 7.4
 * Author: Yaab
 * Author URI: https://yaab.fr
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: yaab-analytics
 * Domain Path: /languages
 */

// Stop here if the file is called directly.
if (!defined('WPINC')) {
    die;
}

define('YAAB_ANALYTICS_VERSION', '1.3.1');
// Main Yaab address: tracking script, cookie guard and the connection exchange. Only a local test install overrides it (wp-config.php).
if (!defined('YAAB_ANALYTICS_APP_URL')) {
    define('YAAB_ANALYTICS_APP_URL', 'https://yaab.fr');
}

// These values are replaced in the ZIP downloaded from the Yaab dashboard.
if (!defined('YAAB_ANALYTICS_DEFAULT_TRACKING_CODE')) {
    define('YAAB_ANALYTICS_DEFAULT_TRACKING_CODE', ''); // YAAB_PACKAGE_TRACKING_CODE
}
if (!defined('YAAB_ANALYTICS_DEFAULT_SERVER_URL')) {
    define('YAAB_ANALYTICS_DEFAULT_SERVER_URL', ''); // YAAB_PACKAGE_SERVER_URL
}

function yaab_analytics_default_tracking_code() {
    return YAAB_ANALYTICS_DEFAULT_TRACKING_CODE;
}

function yaab_analytics_default_server_url() {
    return YAAB_ANALYTICS_DEFAULT_SERVER_URL;
}

/**
 * Translations: the plugin is written in English, a French translation is bundled.
 */
function yaab_analytics_load_textdomain() {
    load_plugin_textdomain('yaab-analytics', false, dirname(plugin_basename(__FILE__)) . '/languages');
}
add_action('init', 'yaab_analytics_load_textdomain');

/**
 * The ZIP values only live in this file: an update from wordpress.org would erase
 * them. They are therefore saved in the database as soon as possible.
 */
function yaab_analytics_store_package_defaults() {
    $defaults = array(
        'yaab_tracking_code' => yaab_analytics_default_tracking_code(),
        'yaab_server_url'    => yaab_analytics_default_server_url(),
    );

    foreach ($defaults as $option => $value) {
        if ($value !== '' && get_option($option, false) === false) {
            add_option($option, $value);
        }
    }
}
register_activation_hook(__FILE__, 'yaab_analytics_store_package_defaults');
add_action('init', 'yaab_analytics_store_package_defaults');

function yaab_analytics_sanitize_tracking_code($value) {
    $value = is_string($value) ? sanitize_text_field($value) : '';

    // An empty field turns tracking off.
    if ($value === '') {
        return '';
    }

    if (preg_match('/\A[A-Za-z0-9_-]{20,128}\z/', $value)) {
        return $value;
    }

    add_settings_error('yaab_tracking_code', 'invalid_tracking_code', __('The Yaab tracking code is invalid.', 'yaab-analytics'));

    return get_option('yaab_tracking_code', yaab_analytics_default_tracking_code());
}

/**
 * A valid tracking code, or '' (no side effect: also used for the value Yaab returns on connection).
 */
function yaab_analytics_clean_tracking_code($value) {
    return is_string($value) && preg_match('/\A[A-Za-z0-9_-]{20,128}\z/', $value) ? $value : '';
}

/**
 * An official collector address (https, yaab.fr), or '' when the value is not acceptable. A local development
 * install (WP_ENVIRONMENT_TYPE = local) may use a collector on the same machine.
 */
function yaab_analytics_clean_server_url($value) {
    $value = is_string($value) ? trim($value) : '';

    if ($value === '') {
        return '';
    }

    $url = esc_url_raw($value, array('https'));
    $parts = $url ? wp_parse_url($url) : false;
    $host = is_array($parts) && isset($parts['host']) ? strtolower($parts['host']) : '';
    $is_yaab_host = $host === 'yaab.fr' || ($host !== '' && substr($host, -8) === '.yaab.fr');

    if ($is_yaab_host && ($parts['scheme'] ?? '') === 'https') {
        return untrailingslashit($url);
    }

    if (function_exists('wp_get_environment_type') && wp_get_environment_type() === 'local') {
        $local = esc_url_raw($value, array('http', 'https'));

        return $local ? untrailingslashit($local) : '';
    }

    return '';
}

function yaab_analytics_sanitize_server_url($value) {
    $value = is_string($value) ? trim($value) : '';

    if ($value === '') {
        return '';
    }

    $clean = yaab_analytics_clean_server_url($value);

    if ($clean !== '') {
        return $clean;
    }

    add_settings_error('yaab_server_url', 'invalid_server_url', __('The collector must use an official Yaab HTTPS address.', 'yaab-analytics'));

    return get_option('yaab_server_url', yaab_analytics_default_server_url());
}

/**
 * Register the plugin settings.
 */
function yaab_analytics_register_settings() {
    register_setting('yaab_analytics_options_group', 'yaab_tracking_code', array(
        'type' => 'string',
        'sanitize_callback' => 'yaab_analytics_sanitize_tracking_code',
        'default' => yaab_analytics_default_tracking_code()
    ));

    register_setting('yaab_analytics_options_group', 'yaab_server_url', array(
        'type' => 'string',
        'sanitize_callback' => 'yaab_analytics_sanitize_server_url',
        'default' => yaab_analytics_default_server_url()
    ));
}
add_action('admin_init', 'yaab_analytics_register_settings');

/**
 * Pages of the Yaab dashboard reachable from WordPress. They open on yaab.fr (yaab.net in English), in
 * the site the user last selected there.
 */
function yaab_analytics_dashboard_links() {
    return array(
        'studio'    => array(__('Tracking plan', 'yaab-analytics'), '/dashboard/studio', __('Yaab scans your page, you choose what to track. No code.', 'yaab-analytics')),
        'dashboard' => array(__('Statistics', 'yaab-analytics'),  '/dashboard',          __('Visitors, pages, traffic sources.', 'yaab-analytics')),
        'clicks'    => array(__('Clicks', 'yaab-analytics'),      '/dashboard/clics',    __('Buttons and links your visitors click.', 'yaab-analytics')),
        'heatmap'   => array(__('Heatmap', 'yaab-analytics'),     '/dashboard/heatmap',  __('Where visitors click and scroll.', 'yaab-analytics')),
        'funnels'   => array(__('Funnels', 'yaab-analytics'),     '/dashboard/funnels',  __('Where visitors leave before converting.', 'yaab-analytics')),
    );
}

/**
 * Address of the Yaab application for the people using this WordPress: the English site (yaab.net) when the
 * administration is in English, yaab.fr otherwise. Accounts, billing and e-mails follow the domain the account is
 * created on, so an English site must not be sent to the French sign-up.
 */
function yaab_analytics_app_base() {
    $base = YAAB_ANALYTICS_APP_URL;

    // The default address switches with the language; an overridden one (local test) is kept as is.
    if ($base === 'https://yaab.fr') {
        $locale = function_exists('determine_locale') ? determine_locale() : get_locale();
        if (strpos((string) $locale, 'en') === 0) {
            $base = 'https://yaab.net';
        }
    }

    return untrailingslashit((string) apply_filters('yaab_analytics_app_base', $base));
}

/**
 * Yaab-style external-link arrow (the square-and-arrow icon of the Yaab dashboard), used in the menu and on the connection page.
 */
function yaab_analytics_arrow_css() {
    $icon = "url(\"data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 256 256' fill='%23000'><path d='M220,104a4,4,0,0,1-8,0V49.66l-73.16,73.17a4,4,0,0,1-5.66-5.66L206.34,44H152a4,4,0,0,1,0-8h64a4,4,0,0,1,4,4Zm-36,28a4,4,0,0,0-4,4v72a4,4,0,0,1-4,4H48a4,4,0,0,1-4-4V80a4,4,0,0,1,4-4h72a4,4,0,0,0,0-8H48A12,12,0,0,0,36,80V208a12,12,0,0,0,12,12H176a12,12,0,0,0,12-12V136A4,4,0,0,0,184,132Z'/></svg>\")";
    echo '<style>.yaab-ext{display:inline-block;width:1.15em;height:1.15em;vertical-align:-.2em;margin-left:.3em;background:currentColor;-webkit-mask:' . $icon . ' center/contain no-repeat;mask:' . $icon . ' center/contain no-repeat}</style>';
}
add_action('admin_head', 'yaab_analytics_arrow_css');

/** True when the administration is in English (the English Yaab site and screenshots are used). */
function yaab_analytics_is_english() {
    $locale = function_exists('determine_locale') ? determine_locale() : get_locale();

    return strpos((string) $locale, 'en') === 0;
}

function yaab_analytics_app_url($path = '') {
    return esc_url(yaab_analytics_app_base() . $path);
}

function yaab_analytics_is_active() {
    return get_option('yaab_tracking_code', yaab_analytics_default_tracking_code()) !== ''
        && get_option('yaab_server_url', yaab_analytics_default_server_url()) !== '';
}

/**
 * "Yaab" menu in the WordPress administration: connection page, plus direct
 * shortcuts to the Yaab dashboard that open in a new tab.
 */
function yaab_analytics_add_admin_menu() {
    add_menu_page(
        __('Yaab Analytics', 'yaab-analytics'),
        __('Yaab', 'yaab-analytics'),
        'manage_options',
        'yaab-analytics',
        'yaab_analytics_options_page',
        'dashicons-chart-area',
        58
    );

    add_submenu_page(
        'yaab-analytics',
        __('Yaab Analytics', 'yaab-analytics'),
        __('Connection', 'yaab-analytics'),
        'manage_options',
        'yaab-analytics',
        'yaab_analytics_options_page'
    );

    // External links: added straight to the menu array, WordPress has no API for them.
    global $submenu;
    foreach (yaab_analytics_dashboard_links() as $link) {
        $submenu['yaab-analytics'][] = array(
            $link[0] . ' <span class="yaab-ext" aria-hidden="true"></span>',
            'manage_options',
            yaab_analytics_app_base() . $link[1],
        );
    }
}
add_action('admin_menu', 'yaab_analytics_add_admin_menu');

/**
 * External menu entries open in a new tab.
 */
function yaab_analytics_admin_footer() {
    ?>
    <script>
    document.querySelectorAll('#adminmenu a[href^="<?php echo esc_js(yaab_analytics_app_base()); ?>/"]').forEach(function (a) {
        a.target = '_blank';
        a.rel = 'noopener noreferrer';
    });
    </script>
    <?php
}
add_action('admin_footer', 'yaab_analytics_admin_footer');

/**
 * Shortcut links in the plugins list.
 */
function yaab_analytics_add_settings_link($links) {
    array_unshift(
        $links,
        sprintf('<a href="%s" style="font-weight: bold;">%s</a>', esc_url(admin_url('admin.php?page=yaab-analytics')), esc_html__('Settings', 'yaab-analytics')),
        sprintf('<a href="%s" target="_blank" rel="noopener noreferrer">%s</a>', yaab_analytics_app_url('/dashboard'), esc_html__('Open Yaab', 'yaab-analytics'))
    );
    return $links;
}
add_filter('plugin_action_links_' . plugin_basename(__FILE__), 'yaab_analytics_add_settings_link');

/**
 * "Yaab" shortcut in the top admin bar.
 */
function yaab_analytics_admin_bar($bar) {
    if (!current_user_can('manage_options')) {
        return;
    }

    $bar->add_node(array(
        'id'    => 'yaab-analytics',
        'title' => '<span class="ab-icon dashicons-chart-area" style="font-family:dashicons;top:2px;"></span> ' . esc_html__('Yaab', 'yaab-analytics'),
        'href'  => yaab_analytics_app_base() . '/dashboard',
        'meta'  => array('target' => '_blank', 'rel' => 'noopener noreferrer', 'title' => __('Open my Yaab dashboard', 'yaab-analytics')),
    ));
}
add_action('admin_bar_menu', 'yaab_analytics_admin_bar', 90);

/**
 * Asks the collector whether the tracking code is known: a read-only request, the same one the cookie banner check uses.
 * Returns 'none' (nothing entered), 'ok', 'invalid' (unknown code), 'origin' (code of another site) or 'unreachable'.
 */
function yaab_analytics_connection_status() {
    $code   = get_option('yaab_tracking_code', yaab_analytics_default_tracking_code());
    $server = get_option('yaab_server_url', yaab_analytics_default_server_url());

    if ($code === '' || $server === '') {
        return 'none';
    }

    $key = 'yaab_connection_' . md5($code . $server);

    // Right after "Save and test" the check always runs again.
    if (!empty($_GET['settings-updated'])) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        delete_transient($key);
    }

    $cached = get_transient($key);

    if ($cached !== false) {
        return $cached;
    }

    $parts    = wp_parse_url(home_url());
    $origin   = (isset($parts['scheme']) ? $parts['scheme'] : 'https') . '://' . (isset($parts['host']) ? $parts['host'] : '');
    $response = wp_remote_get(
        trailingslashit($server) . 'api/site-config?tracking_code=' . rawurlencode($code),
        array('timeout' => 5, 'headers' => array('Origin' => $origin))
    );

    $status = 'unreachable';

    if (!is_wp_error($response)) {
        $body  = json_decode(wp_remote_retrieve_body($response), true);
        $error = is_array($body) && isset($body['error']) ? (string) $body['error'] : '';

        if (wp_remote_retrieve_response_code($response) === 200 && is_array($body) && $error === '') {
            $status = 'ok';
        } elseif (stripos($error, 'Invalid tracking code') !== false) {
            $status = 'invalid';
        } elseif (stripos($error, 'Origin not allowed') !== false) {
            $status = 'origin';
        }
    }

    set_transient($key, $status, $status === 'ok' ? 5 * MINUTE_IN_SECONDS : 30);

    return $status;
}

/**
 * Address of this site as Yaab must track it: scheme and host only (no path, no query).
 */
function yaab_analytics_site_origin() {
    $parts = wp_parse_url(home_url());
    $port  = isset($parts['port']) ? ':' . $parts['port'] : '';

    return (isset($parts['scheme']) ? $parts['scheme'] : 'https') . '://' . (isset($parts['host']) ? $parts['host'] : '') . $port;
}

function yaab_analytics_settings_url($args = array()) {
    return add_query_arg($args, admin_url('admin.php?page=yaab-analytics'));
}

/**
 * "Connect to Yaab": sends the administrator to Yaab with a random value (state) kept for 15 minutes. Yaab asks them to
 * confirm, then brings them back here with a one-time code.
 */
function yaab_analytics_connect_start() {
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('You are not allowed to do this.', 'yaab-analytics'), '', array('response' => 403));
    }

    check_admin_referer('yaab_analytics_connect');

    $state = wp_generate_password(32, false, false);
    set_transient('yaab_connect_state_' . get_current_user_id(), $state, 15 * MINUTE_IN_SECONDS);

    $url = yaab_analytics_app_base() . '/dashboard/wordpress/connect?' . http_build_query(array(
        'site'   => yaab_analytics_site_origin(),
        'return' => yaab_analytics_settings_url(),
        'state'  => $state,
    ), '', '&');

    // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect -- the Yaab application, on purpose.
    wp_redirect($url);
    exit;
}
add_action('admin_post_yaab_analytics_connect', 'yaab_analytics_connect_start');

/**
 * Back from Yaab with ?yaab_code=…&state=…: checks the state, exchanges the one-time code for the tracking code
 * (server to server, the code never travels in an address) and saves both values.
 */
function yaab_analytics_connect_finish() {
    // phpcs:disable WordPress.Security.NonceVerification.Recommended -- the state below is the proof, not a nonce.
    if (!isset($_GET['page'], $_GET['yaab_code'], $_GET['state']) || $_GET['page'] !== 'yaab-analytics' || !current_user_can('manage_options')) {
        return;
    }

    $code  = sanitize_text_field(wp_unslash($_GET['yaab_code']));
    $state = sanitize_text_field(wp_unslash($_GET['state']));
    // phpcs:enable

    $key      = 'yaab_connect_state_' . get_current_user_id();
    $expected = get_transient($key);
    delete_transient($key);

    $failed = yaab_analytics_settings_url(array('yaab_connect' => 'failed'));

    if (!is_string($expected) || $expected === '' || !hash_equals($expected, $state) || !preg_match('/\A[A-Za-z0-9]{40}\z/', $code)) {
        wp_safe_redirect($failed);
        exit;
    }

    $response = wp_remote_post(YAAB_ANALYTICS_APP_URL . '/api/wordpress/exchange', array(
        'timeout' => 10,
        'body'    => array('code' => $code, 'site' => yaab_analytics_site_origin()),
    ));

    $body = is_wp_error($response) ? null : json_decode(wp_remote_retrieve_body($response), true);
    $tracking = is_array($body) && isset($body['tracking_code']) ? yaab_analytics_clean_tracking_code($body['tracking_code']) : '';
    $server   = is_array($body) && isset($body['server_url']) ? yaab_analytics_clean_server_url($body['server_url']) : '';

    if (is_wp_error($response) || wp_remote_retrieve_response_code($response) !== 200 || $tracking === '' || $server === '') {
        wp_safe_redirect($failed);
        exit;
    }

    update_option('yaab_tracking_code', $tracking);
    update_option('yaab_server_url', $server);

    wp_safe_redirect(yaab_analytics_settings_url(array('yaab_connect' => 'ok', 'settings-updated' => 'true')));
    exit;
}
add_action('admin_init', 'yaab_analytics_connect_finish');

/**
 * Connection page: connect in one click (or paste the two values by hand), then check.
 */
function yaab_analytics_options_page() {
    if (!current_user_can('manage_options')) {
        return;
    }

    $status    = yaab_analytics_connection_status();
    $has_codes = $status !== 'none';
    $connected = $status === 'ok';
    $code      = get_option('yaab_tracking_code', yaab_analytics_default_tracking_code());
    $server    = get_option('yaab_server_url', yaab_analytics_default_server_url());
    ?>
    <style>
        .yaab-hero { background:#fff; border:1px solid #c3c4c7; border-left:4px solid #cd3761; padding:14px 18px; margin:14px 0 16px; max-width:1000px; }
        .yaab-hero.is-ok { border-left-color:#1e8a4c; }
        .yaab-hero.is-warn { border-left-color:#dba617; }
        .yaab-hero h2 { margin:0 0 4px; font-size:17px; color:#1e1b4b; }
        .yaab-hero p { margin:0; }
        .yaab-steps { display:grid; gap:12px; max-width:1000px; }
        .yaab-step { background:#fff; border:1px solid #c3c4c7; border-radius:4px; padding:16px 18px; display:grid; grid-template-columns:40px 1fr; gap:14px; }
        .yaab-step.is-off { opacity:.55; }
        .yaab-num { width:32px; height:32px; border-radius:50%; background:#cd3761; color:#fff; font-weight:700; font-size:15px; display:grid; place-items:center; }
        .yaab-step.is-done .yaab-num { background:#1e8a4c; }
        .yaab-step.is-off .yaab-num { background:#a7aaad; }
        .yaab-step h3 { margin:0 0 3px; font-size:15px; }
        .yaab-step p { margin:0 0 10px; }
        .yaab-free { display:inline-block; background:#fbe4eb; color:#a32a4c; border-radius:6px; padding:3px 9px; font-weight:700; font-size:12.5px; margin-left:6px; }
        .yaab-pill { display:inline-block; padding:2px 9px; border-radius:99px; background:#e3f4ea; color:#1e7a45; font-weight:700; font-size:12px; margin-left:6px; }
        .yaab-row { display:grid; grid-template-columns:150px minmax(0,460px); gap:4px 12px; align-items:center; margin-bottom:8px; }
        .yaab-row label { font-weight:600; }
        .yaab-row .description { grid-column:2; margin:0; }
        .yaab-row input { width:100%; }
        .yaab-ok { color:#1e7a45; font-weight:700; }
        .yaab-ko { color:#b32d2e; font-weight:700; }
        .yaab-links { display:grid; grid-template-columns:repeat(auto-fill,minmax(190px,1fr)); gap:10px; margin:12px 0 4px; }
        .yaab-links a { display:block; background:#f6f7f7; border:1px solid #dcdcde; border-radius:6px; padding:10px 12px; color:#1d2327; text-decoration:none; }
        .yaab-links strong { display:block; }
        .yaab-links span { color:#646970; font-size:12.5px; }
        .yaab-upgrade { margin-top:12px; padding:10px 12px; background:#f1f2f8; border-radius:6px; display:flex; justify-content:space-between; gap:12px; align-items:center; max-width:620px; }
        .yaab-intro { display:grid; grid-template-columns:minmax(0,1fr) minmax(0,1.1fr); gap:28px; align-items:center; max-width:1000px; background:#fff; border:1px solid #e2ddec; border-radius:18px; padding:26px 28px; margin:0 0 14px; }
        .yaab-intro h2 { margin:0 0 10px; font-size:24px; line-height:1.2; letter-spacing:-.02em; color:#1e1b4b; }
        .yaab-intro p { margin:0 0 8px; font-size:14px; line-height:1.55; color:#3c3a5e; }
        .yaab-intro p.yaab-muted { color:#6b6890; font-size:13px; }
        .yaab-intro img { width:100%; height:auto; display:block; border-radius:12px; border:1px solid #e2ddec; box-shadow:0 10px 30px rgba(30,27,75,.12); }
        .yaab-intro { box-sizing:border-box; }
        #wpbody-content .wrap > h1 { font-size:13px; font-weight:600; color:#6b6890; text-transform:uppercase; letter-spacing:.08em; }
        .yaab-kicker { display:inline-block; background:#fdf1f4; color:#a32a4c; font-weight:700; font-size:12px; border-radius:99px; padding:4px 12px; margin-bottom:12px; }
        .yaab-hero { border:1px solid #e2ddec; border-left-width:1px; border-radius:16px; padding:16px 20px; background:#f2faf5; }
        .yaab-hero.is-ok { border-color:#bfe3cd; } .yaab-hero.is-warn { border-color:#f1dfa0; background:#fffaf0; }
        .yaab-step { border:1px solid #e2ddec; border-radius:16px; padding:20px 22px; grid-template-columns:44px 1fr; gap:16px; }
        .yaab-step.is-done { background:#f7f5fb; }
        .yaab-step h3 { font-size:16px; color:#1e1b4b; margin-bottom:6px; }
        .yaab-step p { color:#3c3a5e; line-height:1.5; }
        .yaab-num { width:40px; height:40px; font-size:17px; background:#1e1b4b; }
        .yaab-step.is-done .yaab-num { background:#1f8a5b; }
        .yaab-steps .button, .yaab-steps .button-hero { display:inline-flex; align-items:center; min-height:44px; padding:0 24px !important; border-radius:12px; font-weight:600; font-size:14px; line-height:1; transition:background-color .15s, color .15s, transform .15s, box-shadow .15s; }
        .yaab-steps .button-primary, .yaab-steps .button-primary:focus { background:#cd3761; border:2px solid #b43155; color:#fff; box-shadow:5px 5px 0 #f3ccd7; }
        .yaab-steps .button-primary:hover { background:#b43155; color:#fff; transform:translate(-2px,-2px); box-shadow:7px 7px 0 #f3ccd7; }
        .yaab-steps .button:not(.button-primary), .yaab-steps .yaab-ghost { background:transparent; border:2px solid #1e1b4b; color:#1e1b4b; }
        .yaab-steps .button:not(.button-primary):hover { background:#1e1b4b; color:#fff; border-color:#1e1b4b; }
        .yaab-steps details summary { color:#5f5b82; }
        .yaab-tile { border-radius:18px; }
        .yaab-sect { max-width:1000px; margin:26px 0 12px; font-size:18px; color:#1e1b4b; }
        .yaab-tiles { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:12px; max-width:1000px; }
        .yaab-tile { background:#fff; border:1px solid #e2ddec; border-radius:16px; padding:14px; }
        .yaab-vis { background:linear-gradient(160deg,#f4f1fb,#fdf1f4); border-radius:12px; padding:12px; height:118px; box-sizing:border-box; margin-bottom:12px; overflow:hidden; }
        .yaab-vis b { display:block; font-size:12px; color:#1e1b4b; margin-bottom:8px; }
        .yaab-vis .r { display:flex; justify-content:space-between; font-size:11px; color:#3c3a5e; margin-top:6px; }
        .yaab-vis .bar { height:6px; border-radius:99px; background:#cd3761; margin-top:3px; }
        .yaab-vis .tg { width:26px; height:14px; border-radius:99px; background:#cd3761; position:relative; }
        .yaab-vis .tg:after { content:''; position:absolute; right:2px; top:2px; width:10px; height:10px; border-radius:50%; background:#fff; }
        .yaab-vis .hm { display:grid; grid-template-columns:repeat(6,1fr); gap:3px; }
        .yaab-vis .hm i { height:14px; border-radius:4px; background:rgba(205,55,97,.12); }
        .yaab-vis .hm i.a { background:rgba(205,55,97,.45); } .yaab-vis .hm i.b { background:rgba(205,55,97,.9); }
        .yaab-vis .fn { display:flex; align-items:flex-end; gap:6px; height:70px; }
        .yaab-vis .fn s { flex:1; border-radius:5px 5px 0 0; background:#b9aef0; }
        .yaab-vis .fn s.hot { background:#cd3761; }
        .yaab-tile h3 { margin:0 0 4px; font-size:14px; color:#1e1b4b; }
        .yaab-tile p { margin:0; font-size:12.5px; line-height:1.5; color:#5f5b82; }
        @media (max-width:960px) { .yaab-tiles { grid-template-columns:repeat(2,minmax(0,1fr)); } .yaab-intro { grid-template-columns:1fr; } }
        @media (max-width:782px) { .yaab-row { grid-template-columns:1fr; } .yaab-row .description { grid-column:1; } }
    </style>

    <div class="wrap">
        <h1><?php echo esc_html(get_admin_page_title()); ?></h1>

        <?php
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
        $connect_result = isset($_GET['yaab_connect']) ? sanitize_key(wp_unslash($_GET['yaab_connect'])) : '';
        if ($connect_result === 'failed') : ?>
            <div class="notice notice-error"><p><?php esc_html_e('The connection with Yaab did not complete. Please try again, or enter the two identifiers by hand below.', 'yaab-analytics'); ?></p></div>
        <?php endif; ?>

        <?php if ($connected) : ?>
            <div class="yaab-hero is-ok">
                <h2><?php esc_html_e('Your site is connected to Yaab', 'yaab-analytics'); ?></h2>
                <p><?php esc_html_e('Tracking is active on every page of the public site.', 'yaab-analytics'); ?></p>
            </div>
        <?php elseif ($has_codes) : ?>
            <div class="yaab-hero is-warn">
                <h2><?php esc_html_e('Almost there: Yaab could not confirm your connection', 'yaab-analytics'); ?></h2>
                <p><?php esc_html_e('See step 3 below.', 'yaab-analytics'); ?></p>
            </div>
        <?php endif; ?>

        <?php if (!$connected) : ?>
            <div class="yaab-intro">
                <div>
                    <span class="yaab-kicker"><?php esc_html_e('About 2 minutes', 'yaab-analytics'); ?></span>
                    <h2><?php esc_html_e('Your site statistics, with nothing to install by hand', 'yaab-analytics'); ?></h2>
                    <p><?php esc_html_e('Yaab tells you how many people visit your site, where they come from, which pages they read and which buttons they click.', 'yaab-analytics'); ?></p>
                    <p class="yaab-muted"><?php esc_html_e('It does not change your pages, your content or your theme.', 'yaab-analytics'); ?> <?php esc_html_e('Until the connection is done, nothing is added to your site.', 'yaab-analytics'); ?></p>
                </div>
                <img src="<?php echo esc_url(plugins_url(yaab_analytics_is_english() ? 'assets/analytics-overview.en.webp' : 'assets/analytics-overview.webp', __FILE__)); ?>" alt="<?php esc_attr_e('Preview of the Yaab chat: ask a question about your site and get the answer, here where visitors come from', 'yaab-analytics'); ?>" />
            </div>
        <?php endif; ?>

        <div class="yaab-steps">
            <div class="yaab-step <?php echo $has_codes ? 'is-done' : ''; ?>">
                <div class="yaab-num"><?php echo $has_codes ? '&#10003;' : '1'; ?></div>
                <div>
                    <h3>
                        <?php esc_html_e('Create your Yaab account', 'yaab-analytics'); ?>
                        <span class="yaab-free"><?php esc_html_e('Free up to 500 views a month', 'yaab-analytics'); ?></span>
                    </h3>
                    <p><?php esc_html_e('No credit card needed. You can move to a paid plan at any time from your account if your site grows.', 'yaab-analytics'); ?></p>
                    <?php if (!$has_codes) : ?>
                        <a class="button button-primary button-hero" href="<?php echo yaab_analytics_app_url('/register'); ?>" target="_blank" rel="noopener noreferrer">
                            <?php esc_html_e('Create my free account', 'yaab-analytics'); ?> <span class="yaab-ext" aria-hidden="true"></span>
                        </a>
                        &nbsp;
                    <?php endif; ?>
                    <a class="button yaab-ghost" href="<?php echo yaab_analytics_app_url('/login'); ?>" target="_blank" rel="noopener noreferrer">
                        <?php esc_html_e('I already have an account: log in', 'yaab-analytics'); ?> <span class="yaab-ext" aria-hidden="true"></span>
                    </a>
                </div>
            </div>

            <div class="yaab-step <?php echo $has_codes ? 'is-done' : ''; ?>">
                <div class="yaab-num"><?php echo $has_codes ? '&#10003;' : '2'; ?></div>
                <div>
                    <h3>
                        <?php esc_html_e('Connect your site', 'yaab-analytics'); ?>
                        <?php if ($has_codes) : ?><span class="yaab-pill"><?php esc_html_e('Done', 'yaab-analytics'); ?></span><?php endif; ?>
                    </h3>
                    <?php if (!$has_codes) : ?>
                        <p><?php esc_html_e('Yaab asks you to confirm, then brings you back here. Nothing to copy or paste.', 'yaab-analytics'); ?></p>
                    <?php endif; ?>
                    <form action="<?php echo esc_url(admin_url('admin-post.php')); ?>" method="post" style="display:inline-block;margin-right:8px;">
                        <input type="hidden" name="action" value="yaab_analytics_connect" />
                        <?php wp_nonce_field('yaab_analytics_connect'); ?>
                        <button type="submit" class="button <?php echo $has_codes ? '' : 'button-primary button-hero'; ?>">
                            <?php echo $has_codes ? esc_html__('Connect again', 'yaab-analytics') : esc_html__('Connect to Yaab', 'yaab-analytics'); ?>
                        </button>
                    </form>

                    <details style="margin-top:12px;" <?php echo ($has_codes && !$connected) ? 'open' : ''; ?>>
                        <summary style="cursor:pointer;color:#2271b1;"><?php esc_html_e('Enter the 2 identifiers by hand instead', 'yaab-analytics'); ?></summary>
                        <p style="margin-top:10px;"><?php esc_html_e('In Yaab, open your site, then Installation, WordPress tab: both values are there with a Copy button. If you downloaded this plugin from your Yaab dashboard, they are already filled in.', 'yaab-analytics'); ?></p>
                        <form action="options.php" method="post">
                            <?php settings_fields('yaab_analytics_options_group'); ?>
                            <div class="yaab-row">
                                <label for="yaab_tracking_code"><?php esc_html_e('Tracking code', 'yaab-analytics'); ?></label>
                                <input type="text" name="yaab_tracking_code" id="yaab_tracking_code" class="regular-text" autocomplete="off"
                                       value="<?php echo esc_attr($code); ?>" placeholder="<?php echo esc_attr__('Paste your tracking code', 'yaab-analytics'); ?>" />
                                <p class="description"><?php esc_html_e('A string of letters and digits, 20 characters or more. Leave empty to turn tracking off.', 'yaab-analytics'); ?></p>
                            </div>
                            <div class="yaab-row">
                                <label for="yaab_server_url"><?php esc_html_e('Collector URL', 'yaab-analytics'); ?></label>
                                <input type="url" name="yaab_server_url" id="yaab_server_url" class="regular-text"
                                       value="<?php echo esc_url($server); ?>" placeholder="https://t2.yaab.fr" />
                                <p class="description"><?php esc_html_e('The address starts with https:// and ends with yaab.fr.', 'yaab-analytics'); ?></p>
                            </div>
                            <?php submit_button(__('Save and test', 'yaab-analytics'), 'secondary', 'submit', false); ?>
                        </form>
                    </details>
                </div>
            </div>
            <div class="yaab-step <?php echo $connected ? 'is-done' : ($has_codes ? '' : 'is-off'); ?>">
                <div class="yaab-num"><?php echo $connected ? '&#10003;' : '3'; ?></div>
                <div>
                    <h3>
                        <?php esc_html_e('Check', 'yaab-analytics'); ?>
                        <?php if ($connected) : ?><span class="yaab-pill"><?php esc_html_e('Valid', 'yaab-analytics'); ?></span><?php endif; ?>
                    </h3>
                    <?php if ($connected) : ?>
                        <p><span class="yaab-ok">&#10003; <?php esc_html_e('Code recognised by Yaab', 'yaab-analytics'); ?></span></p>
                        <a class="button button-primary button-hero" href="<?php echo yaab_analytics_app_url('/dashboard'); ?>" target="_blank" rel="noopener noreferrer">
                            <?php esc_html_e('Open my Yaab dashboard', 'yaab-analytics'); ?> <span class="yaab-ext" aria-hidden="true"></span>
                        </a>
                        <div class="yaab-links">
                            <?php foreach (yaab_analytics_dashboard_links() as $link) : ?>
                                <a href="<?php echo yaab_analytics_app_url($link[1]); ?>" target="_blank" rel="noopener noreferrer">
                                    <strong><?php echo esc_html($link[0]); ?> <span class="yaab-ext" aria-hidden="true"></span></strong>
                                    <span><?php echo esc_html($link[2]); ?></span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                        <div class="yaab-upgrade">
                            <span><?php esc_html_e('Your site needs more than 500 views a month? Paid plans are available at any time.', 'yaab-analytics'); ?></span>
                            <a class="button" href="<?php echo yaab_analytics_app_url('/tarifs'); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e('See the plans', 'yaab-analytics'); ?> <span class="yaab-ext" aria-hidden="true"></span></a>
                        </div>
                    <?php elseif ($status === 'invalid') : ?>
                        <p><span class="yaab-ko"><?php esc_html_e('Yaab does not know this tracking code.', 'yaab-analytics'); ?></span> <?php esc_html_e('Copy it again from your Yaab dashboard, without spaces.', 'yaab-analytics'); ?></p>
                    <?php elseif ($status === 'origin') : ?>
                        <p><span class="yaab-ko"><?php esc_html_e('This code belongs to another website address.', 'yaab-analytics'); ?></span> <?php esc_html_e('In Yaab, check that the address of your site matches this WordPress site.', 'yaab-analytics'); ?></p>
                    <?php elseif ($status === 'unreachable') : ?>
                        <p><span class="yaab-ko"><?php esc_html_e('Yaab could not be reached right now.', 'yaab-analytics'); ?></span> <?php esc_html_e('Save again in a minute: your settings are kept.', 'yaab-analytics'); ?></p>
                    <?php else : ?>
                        <p><?php esc_html_e('After you save, Yaab checks your identifiers.', 'yaab-analytics'); ?></p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <h2 class="yaab-sect"><?php esc_html_e('What you get with Yaab', 'yaab-analytics'); ?></h2>
        <div class="yaab-tiles">
            <div class="yaab-tile">
                <div class="yaab-vis"><b><?php esc_html_e('Visits by source', 'yaab-analytics'); ?></b><div class="r"><span>Google</span><span>660</span></div><div class="bar" style="width:100%"></div><div class="r"><span>Maps</span><span>412</span></div><div class="bar" style="width:62%"></div></div>
                <h3><?php esc_html_e('Analytics', 'yaab-analytics'); ?></h3>
                <p><?php esc_html_e('Visitors, pages read, traffic sources. Clear figures.', 'yaab-analytics'); ?></p>
            </div>
            <div class="yaab-tile">
                <div class="yaab-vis"><b><?php esc_html_e('Tagging plan', 'yaab-analytics'); ?></b><div class="r"><span><?php esc_html_e('Add to cart button', 'yaab-analytics'); ?></span><span class="tg"></span></div><div class="r"><span><?php esc_html_e('Main menu', 'yaab-analytics'); ?></span><span class="tg"></span></div><div class="r"><span><?php esc_html_e('Sign-up form', 'yaab-analytics'); ?></span><span class="tg"></span></div></div>
                <h3><?php esc_html_e('Tagging plan', 'yaab-analytics'); ?></h3>
                <p><?php esc_html_e('Yaab finds your buttons and forms. You tick the ones to follow.', 'yaab-analytics'); ?></p>
            </div>
            <div class="yaab-tile">
                <div class="yaab-vis"><b><?php esc_html_e('Heatmap', 'yaab-analytics'); ?></b><div class="hm"><i></i><i class="a"></i><i></i><i></i><i class="b"></i><i class="a"></i><i></i><i class="a"></i><i class="b"></i><i class="b"></i><i></i><i></i><i></i><i></i><i class="a"></i><i></i><i></i><i></i></div></div>
                <h3><?php esc_html_e('Heatmap', 'yaab-analytics'); ?></h3>
                <p><?php esc_html_e('The more a zone is clicked, the redder it gets.', 'yaab-analytics'); ?></p>
            </div>
            <div class="yaab-tile">
                <div class="yaab-vis"><b><?php esc_html_e('Funnels', 'yaab-analytics'); ?></b><div class="fn"><s style="height:100%"></s><s style="height:68%"></s><s style="height:42%"></s><s class="hot" style="height:18%"></s></div></div>
                <h3><?php esc_html_e('Funnels', 'yaab-analytics'); ?></h3>
                <p><?php esc_html_e('See the step where your visitors leave.', 'yaab-analytics'); ?></p>
            </div>
        </div>

        <p style="color:#646970;margin-top:18px;">
            <?php
            printf(
                /* translators: 1: link to the Yaab terms, 2: link to the Yaab privacy policy */
                esc_html__('Yaab is an external service operated by the plugin author. See the %1$s and the %2$s.', 'yaab-analytics'),
                '<a href="' . yaab_analytics_app_url('/cgv') . '" target="_blank" rel="noopener noreferrer">' . esc_html__('terms of service', 'yaab-analytics') . '</a>',
                '<a href="' . yaab_analytics_app_url('/confidentialite') . '" target="_blank" rel="noopener noreferrer">' . esc_html__('privacy policy', 'yaab-analytics') . '</a>'
            );
            ?>
        </p>
    </div>
    <?php
}

/**
 * Suggested text for the site's privacy policy (Settings > Privacy).
 */
function yaab_analytics_privacy_policy_content() {
    if (!function_exists('wp_add_privacy_policy_content')) {
        return;
    }

    wp_add_privacy_policy_content(
        'Yaab Analytics',
        wp_kses_post(
            '<p>' . __('This site measures its audience with Yaab (https://yaab.fr). When you visit a page, your browser sends the page viewed, the traffic source, the clicks on tracked elements, your device type, browser, language, approximate location and pseudonymous visitor and session identifiers to a Yaab server. These identifiers are stored in your browser (localStorage).', 'yaab-analytics') . '</p>'
        )
    );
}
add_action('admin_init', 'yaab_analytics_privacy_policy_content');

/**
 * Load the Yaab tracking script on the front end, once the code and collector are set.
 */
function yaab_analytics_enqueue_script() {
    if (is_customize_preview()) {
        return;
    }

    // Les visites des administrateurs connectés (le propriétaire du site qui le
    // consulte) faussent les statistiques : elles ne sont pas comptées. Pour les
    // compter quand même : add_filter('yaab_analytics_track_admins', '__return_true');
    if (is_user_logged_in() && current_user_can('manage_options') && !apply_filters('yaab_analytics_track_admins', false)) {
        return;
    }

    $tracking_code = get_option('yaab_tracking_code', yaab_analytics_default_tracking_code());
    $server_url    = get_option('yaab_server_url', yaab_analytics_default_server_url());

    if (empty($tracking_code) || empty($server_url)) {
        return;
    }

    wp_enqueue_script('yaab-analytics', yaab_analytics_app_base() . '/v1/track.min.js', array(), YAAB_ANALYTICS_VERSION, false);
}
add_action('wp_enqueue_scripts', 'yaab_analytics_enqueue_script');

/**
 * The script reads its tracking code and collector from its own tag attributes.
 */
function yaab_analytics_script_attributes($tag, $handle) {
    if ($handle !== 'yaab-analytics') {
        return $tag;
    }

    $attributes = sprintf(
        'defer id="hoosh-main" data-id="%s" data-server-url="%s" src=',
        esc_attr(get_option('yaab_tracking_code', yaab_analytics_default_tracking_code())),
        esc_url(get_option('yaab_server_url', yaab_analytics_default_server_url()))
    );

    // WordPress sets its own id: the script expects its own.
    $tag = preg_replace('/\sid=(["\'])yaab-analytics-js\1/', '', $tag);

    // A literal replacement: a "$" in the address must not be read as a back-reference.
    $position = strpos($tag, ' src=');

    if ($position === false) {
        return $tag;
    }

    return substr_replace($tag, ' ' . $attributes, $position, strlen(' src='));
}
add_filter('script_loader_tag', 'yaab_analytics_script_attributes', 10, 2);

/**
 * Cookie banner protection, automatic.
 *
 * When the banner is switched on for this site in the Yaab dashboard, the plugin
 * (1) loads the Yaab guard first in the <head>, which holds back third-party scripts created by JavaScript
 * (Google Tag Manager, Hotjar, Meta pixel…) until the visitor accepts, and
 * (2) rewrites the <script src="…"> tags written in the page HTML for known third-party services to
 * type="text/plain", so the browser does not run them; the Yaab banner starts them after consent.
 * Nothing is configured per service: services are recognised by their address.
 */
function yaab_analytics_consent_required() {
    $code   = get_option('yaab_tracking_code', yaab_analytics_default_tracking_code());
    $server = get_option('yaab_server_url', yaab_analytics_default_server_url());

    if (empty($code) || empty($server)) {
        return false;
    }

    $key    = 'yaab_consent_required_' . md5($code . $server);
    $cached = get_transient($key);

    if ($cached !== false) {
        return $cached === '1';
    }

    $parts  = wp_parse_url(home_url());
    $origin = (isset($parts['scheme']) ? $parts['scheme'] : 'https') . '://' . (isset($parts['host']) ? $parts['host'] : '');
    $response = wp_remote_get(
        trailingslashit($server) . 'api/site-config?tracking_code=' . rawurlencode($code),
        array('timeout' => 3, 'headers' => array('Origin' => $origin))
    );

    if (!is_wp_error($response) && wp_remote_retrieve_response_code($response) === 200) {
        $config   = json_decode(wp_remote_retrieve_body($response), true);
        $required = is_array($config) && !empty($config['require_consent']);
        update_option('yaab_consent_required_last', $required ? '1' : '0', false);
        set_transient($key, $required ? '1' : '0', 10 * MINUTE_IN_SECONDS);

        return $required;
    }

    // Collector unreachable: keep the last known answer for a short while instead of asking again at every page.
    $last = get_option('yaab_consent_required_last', '0') === '1';
    set_transient($key, $last ? '1' : '0', MINUTE_IN_SECONDS);

    return $last;
}

function yaab_analytics_guard_applies() {
    if (is_admin() || is_customize_preview() || (defined('DOING_AJAX') && DOING_AJAX) || (defined('REST_REQUEST') && REST_REQUEST) || is_feed()) {
        return false;
    }

    return yaab_analytics_consent_required();
}

/**
 * Third-party scripts by category, the same list as the guard (public/v1/guard.js).
 * analytics = audience measurement, marketing = advertising, youtube = external content (the banner's "external" category).
 */
function yaab_analytics_script_category($src) {
    $host = wp_parse_url($src, PHP_URL_HOST);
    $path = (string) wp_parse_url($src, PHP_URL_PATH);

    if (!$host) {
        return null;
    }

    $own = wp_parse_url(home_url(), PHP_URL_HOST);

    if ($own && (strcasecmp($host, $own) === 0 || substr($host, -strlen($own) - 1) === '.' . $own)) {
        return null;
    }

    if (preg_match('/(^|\.)connect\.facebook\.net$/i', $host)) {
        return preg_match('/fbevents|signals/i', $path) ? 'marketing' : 'youtube';
    }

    $rules = array(
        'analytics' => '/(^|\.)(googletagmanager\.com|google-analytics\.com|analytics\.google\.com|clarity\.ms|hotjar\.com|hotjar\.io|mixpanel\.com|segment\.com|segment\.io|fullstory\.com|heapanalytics\.com|amplitude\.com|matomo\.cloud|crazyegg\.com|mouseflow\.com|luckyorange\.com|smartlook\.com|hs-analytics\.net|hs-scripts\.com|hubspot\.com|hsforms\.net|statcounter\.com|inspectlet\.com)$/i',
        'marketing' => '/(^|\.)(doubleclick\.net|googleadservices\.com|googlesyndication\.com|snap\.licdn\.com|ads\.linkedin\.com|analytics\.tiktok\.com|ads-twitter\.com|bat\.bing\.com|sc-static\.net|criteo\.(com|net)|taboola\.com|outbrain\.com|adroll\.com|ct\.pinterest\.com|pinimg\.com)$/i',
        'youtube'   => '/(^|\.)(platform\.twitter\.com|platform\.x\.com|instagram\.com|tiktok\.com|platform\.linkedin\.com|assets\.pinterest\.com|disqus\.com|addthis\.com|sharethis\.com|addtoany\.com|player\.vimeo\.com|embedly\.com|calendly\.com|typeform\.com)$/i',
    );

    foreach ($rules as $category => $pattern) {
        if (preg_match($pattern, $host)) {
            return $category;
        }
    }

    return null;
}

/**
 * The guard must run before every other script of the page.
 */
function yaab_analytics_print_guard() {
    if (!yaab_analytics_guard_applies()) {
        return;
    }

    echo '<script src="' . esc_url('https://yaab.fr/v1/guard.js?ver=' . YAAB_ANALYTICS_VERSION) . '"></script>' . "\n";
}
add_action('wp_head', 'yaab_analytics_print_guard', 0);

function yaab_analytics_rewrite_script_tag($match) {
    $tag = $match[0];

    if (!preg_match('/\ssrc=(["\'])([^"\']+)\1/i', $tag, $src)) {
        return $tag;
    }

    $category = yaab_analytics_script_category(html_entity_decode($src[2]));

    if ($category === null || stripos($tag, 'data-yaab-category') !== false) {
        return $tag;
    }

    // Keep the original type (e.g. "module") so the banner can restore it when it starts the script.
    $original = '';

    if (preg_match('/\stype=(["\'])([^"\']*)\1/i', $tag, $type)) {
        $original = $type[2];
        $tag      = preg_replace('/\stype=(["\'])[^"\']*\1/i', '', $tag, 1);
    }

    $extra = ' type="text/plain" data-yaab-category="' . esc_attr($category) . '"';

    if ($original !== '' && strcasecmp($original, 'text/javascript') !== 0) {
        $extra .= ' data-yaab-type="' . esc_attr($original) . '"';
    }

    return preg_replace('/^<script/i', '<script' . $extra, $tag, 1);
}

function yaab_analytics_rewrite_scripts($html) {
    if (stripos($html, '<script') === false) {
        return $html;
    }

    $result = preg_replace_callback('/<script\b[^>]*>/i', 'yaab_analytics_rewrite_script_tag', $html);

    // A failed regexp must never blank the page.
    return $result === null ? $html : $result;
}

function yaab_analytics_start_buffer() {
    if (!yaab_analytics_guard_applies()) {
        return;
    }

    ob_start('yaab_analytics_rewrite_scripts');
}
add_action('template_redirect', 'yaab_analytics_start_buffer', 0);
