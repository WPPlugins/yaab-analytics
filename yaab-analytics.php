<?php
/**
 * Plugin Name: Yaab: Plan de taggage, Analytics, Heatmap & Entonnoirs
 * Plugin URI: https://yaab.fr
 * Description: No-code tracking plan for WordPress: Yaab scans your page, you pick what to track. Analytics, heatmap and funnels included.
 * Version: 1.2.0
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

define('YAAB_ANALYTICS_VERSION', '1.2.0');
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
 * Connection page.
 */
function yaab_analytics_options_page() {
    if (!current_user_can('manage_options')) {
        return;
    }
    $active = yaab_analytics_is_active();
    ?>
    <div class="wrap">
        <h1><?php echo esc_html(get_admin_page_title()); ?></h1>

        <div class="notice <?php echo $active ? 'notice-success' : 'notice-warning'; ?> inline">
            <p>
                <?php if ($active) : ?>
                    <strong><?php esc_html_e('Tracking is active.', 'yaab-analytics'); ?></strong>
                    <?php esc_html_e('The Yaab script is loaded on every page of your site.', 'yaab-analytics'); ?>
                <?php else : ?>
                    <strong><?php esc_html_e('Tracking is not active yet.', 'yaab-analytics'); ?></strong>
                    <?php esc_html_e('Enter your tracking code and collector URL below. Nothing is added to your site until then.', 'yaab-analytics'); ?>
                <?php endif; ?>
            </p>
        </div>

        <p>
            <a class="button button-primary button-hero" href="<?php echo yaab_analytics_app_url('/dashboard'); ?>" target="_blank" rel="noopener noreferrer">
                <?php esc_html_e('Open my Yaab dashboard', 'yaab-analytics'); ?> &#8599;
            </a>
            <?php if (!$active) : ?>
                <a class="button button-hero" href="<?php echo yaab_analytics_app_url('/tarifs'); ?>" target="_blank" rel="noopener noreferrer">
                    <?php esc_html_e('Create a Yaab account', 'yaab-analytics'); ?> &#8599;
                </a>
            <?php endif; ?>
        </p>

        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(210px,1fr));gap:12px;max-width:900px;margin:18px 0 26px;">
            <?php foreach (yaab_analytics_dashboard_links() as $link) : ?>
                <a href="<?php echo yaab_analytics_app_url($link[1]); ?>" target="_blank" rel="noopener noreferrer"
                   style="display:block;background:#fff;border:1px solid #c3c4c7;border-radius:6px;padding:14px 16px;text-decoration:none;color:#1d2327;">
                    <strong style="display:block;font-size:14px;"><?php echo esc_html($link[0]); ?> &#8599;</strong>
                    <span style="color:#646970;"><?php echo esc_html($link[2]); ?></span>
                </a>
            <?php endforeach; ?>
        </div>

        <h2><?php esc_html_e('Connection', 'yaab-analytics'); ?></h2>
        <p><?php esc_html_e('Copy the tracking code and the collector URL shown in your Yaab dashboard (site settings). If you downloaded this plugin from your dashboard, they are already filled in.', 'yaab-analytics'); ?></p>

        <form action="options.php" method="post">
            <?php settings_fields('yaab_analytics_options_group'); ?>
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row">
                        <label for="yaab_tracking_code"><?php esc_html_e('Tracking code', 'yaab-analytics'); ?></label>
                    </th>
                    <td>
                        <input
                            type="text"
                            name="yaab_tracking_code"
                            id="yaab_tracking_code"
                            value="<?php echo esc_attr(get_option('yaab_tracking_code', yaab_analytics_default_tracking_code())); ?>"
                            class="regular-text"
                            placeholder="<?php echo esc_attr__('e.g. a1b2c3d4…', 'yaab-analytics'); ?>"
                        />
                        <p class="description"><?php esc_html_e('Found in your Yaab dashboard, in your site settings. Leave empty to turn tracking off.', 'yaab-analytics'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="yaab_server_url"><?php esc_html_e('Collector URL', 'yaab-analytics'); ?></label>
                    </th>
                    <td>
                        <input
                            type="url"
                            name="yaab_server_url"
                            id="yaab_server_url"
                            value="<?php echo esc_url(get_option('yaab_server_url', yaab_analytics_default_server_url())); ?>"
                            class="regular-text"
                            placeholder="https://t.yaab.fr"
                        />
                        <p class="description"><?php esc_html_e('The HTTPS address of the Yaab collector assigned to your site.', 'yaab-analytics'); ?></p>
                    </td>
                </tr>
            </table>

            <?php submit_button(__('Save changes', 'yaab-analytics')); ?>
        </form>

        <p style="color:#646970;">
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
