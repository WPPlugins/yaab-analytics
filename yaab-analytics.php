<?php
/**
 * Plugin Name: Yaab: Plan de taggage, Analytics, Heatmap & Entonnoirs
 * Plugin URI: https://yaab.fr
 * Description: No-code tracking plan for WordPress: Yaab scans your page, you pick what to track. Analytics, heatmap and funnels included.
 * Version: 1.2.1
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

define('YAAB_ANALYTICS_VERSION', '1.2.1');
define('YAAB_ANALYTICS_APP_URL', 'https://yaab.fr');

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

function yaab_analytics_sanitize_server_url($value) {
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
 * Pages of the Yaab dashboard reachable from WordPress. They open on yaab.fr, in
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

function yaab_analytics_app_url($path = '') {
    return esc_url(YAAB_ANALYTICS_APP_URL . $path);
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
            $link[0] . ' <span aria-hidden="true">&#8599;</span>',
            'manage_options',
            YAAB_ANALYTICS_APP_URL . $link[1],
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
    document.querySelectorAll('#adminmenu a[href^="<?php echo esc_js(YAAB_ANALYTICS_APP_URL); ?>/"]').forEach(function (a) {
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
        'href'  => YAAB_ANALYTICS_APP_URL . '/dashboard',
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
 * Connection page: three steps (create the account, copy two values, check).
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
        @media (max-width:782px) { .yaab-row { grid-template-columns:1fr; } .yaab-row .description { grid-column:1; } }
    </style>

    <div class="wrap">
        <h1><?php echo esc_html(get_admin_page_title()); ?></h1>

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
        <?php else : ?>
            <div class="yaab-hero">
                <h2><?php esc_html_e('Connect your site to Yaab in 3 steps', 'yaab-analytics'); ?></h2>
                <p><?php esc_html_e('About 2 minutes. Until this is done, nothing is added to your site.', 'yaab-analytics'); ?></p>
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
                            <?php esc_html_e('Create my free account', 'yaab-analytics'); ?> &#8599;
                        </a>
                        &nbsp;
                    <?php endif; ?>
                    <a href="<?php echo yaab_analytics_app_url('/login'); ?>" target="_blank" rel="noopener noreferrer">
                        <?php esc_html_e('I already have an account: log in', 'yaab-analytics'); ?> &#8599;
                    </a>
                </div>
            </div>

            <div class="yaab-step <?php echo $has_codes ? 'is-done' : ''; ?>">
                <div class="yaab-num"><?php echo $has_codes ? '&#10003;' : '2'; ?></div>
                <div>
                    <h3><?php esc_html_e('Copy your 2 identifiers here', 'yaab-analytics'); ?></h3>
                    <p><?php esc_html_e('In Yaab, open your site, then Installation, WordPress tab: both values are there with a Copy button. If you downloaded this plugin from your Yaab dashboard, they are already filled in.', 'yaab-analytics'); ?></p>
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
                        <?php submit_button(__('Save and test', 'yaab-analytics'), 'primary', 'submit', false); ?>
                    </form>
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
                            <?php esc_html_e('Open my Yaab dashboard', 'yaab-analytics'); ?> &#8599;
                        </a>
                        <div class="yaab-links">
                            <?php foreach (yaab_analytics_dashboard_links() as $link) : ?>
                                <a href="<?php echo yaab_analytics_app_url($link[1]); ?>" target="_blank" rel="noopener noreferrer">
                                    <strong><?php echo esc_html($link[0]); ?> &#8599;</strong>
                                    <span><?php echo esc_html($link[2]); ?></span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                        <div class="yaab-upgrade">
                            <span><?php esc_html_e('Your site needs more than 500 views a month? Paid plans are available at any time.', 'yaab-analytics'); ?></span>
                            <a class="button" href="<?php echo yaab_analytics_app_url('/tarifs'); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e('See the plans', 'yaab-analytics'); ?> &#8599;</a>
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

    wp_enqueue_script('yaab-analytics', 'https://yaab.fr/v1/track.min.js', array(), YAAB_ANALYTICS_VERSION, false);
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
