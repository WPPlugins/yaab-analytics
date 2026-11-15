<?php
/**
 * Plugin Name: Yaab Analytics
 * Plugin URI: https://yaab.fr
 * Description: Intégrez automatiquement et en 1 clic le script de suivi Yaab Analytics sur votre site WordPress pour tracker vos boutons, formulaires et statistiques sans coder.
 * Version: 1.0.0
 * Author: Yaab
 * Author URI: https://yaab.fr
 * License: GPLv2 or later
 * Text Domain: yaab-analytics
 */

// Si ce fichier est appelé directement, on l'interrompt.
if (!defined('WPINC')) {
    die;
}

// Ces valeurs sont remplacées dans le ZIP téléchargé depuis le dashboard Yaab.
if (!defined('YAAB_ANALYTICS_DEFAULT_TRACKING_CODE')) {
    define('YAAB_ANALYTICS_DEFAULT_TRACKING_CODE', ''); // YAAB_PACKAGE_TRACKING_CODE
}
if (!defined('YAAB_ANALYTICS_DEFAULT_SERVER_URL')) {
    define('YAAB_ANALYTICS_DEFAULT_SERVER_URL', 'https://t.yaab.fr'); // YAAB_PACKAGE_SERVER_URL
}

function yaab_analytics_default_tracking_code() {
    return YAAB_ANALYTICS_DEFAULT_TRACKING_CODE;
}

function yaab_analytics_default_server_url() {
    return YAAB_ANALYTICS_DEFAULT_SERVER_URL;
}

function yaab_analytics_sanitize_tracking_code($value) {
    $value = sanitize_text_field($value);

    if (preg_match('/\A[A-Za-z0-9_-]{20,128}\z/', $value)) {
        return $value;
    }

    add_settings_error('yaab_tracking_code', 'invalid_tracking_code', 'Le code de suivi Yaab est invalide.');

    return get_option('yaab_tracking_code', yaab_analytics_default_tracking_code());
}

function yaab_analytics_sanitize_server_url($value) {
    $url = esc_url_raw(trim($value), array('https'));
    $parts = $url ? parse_url($url) : false;
    $host = is_array($parts) && isset($parts['host']) ? strtolower($parts['host']) : '';
    $is_yaab_host = $host === 'yaab.fr' || ($host !== '' && substr($host, -8) === '.yaab.fr');

    if ($is_yaab_host && ($parts['scheme'] ?? '') === 'https') {
        return untrailingslashit($url);
    }

    add_settings_error('yaab_server_url', 'invalid_server_url', 'Le collecteur doit utiliser une adresse HTTPS officielle Yaab.');

    return get_option('yaab_server_url', yaab_analytics_default_server_url());
}

/**
 * Enregistrement des réglages du plugin dans WordPress.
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
 * Ajout d'une page de configuration dans le menu Réglages de l'administration.
 */
function yaab_analytics_add_admin_menu() {
    add_options_page(
        'Yaab Analytics',
        'Yaab Analytics',
        'manage_options',
        'yaab-analytics',
        'yaab_analytics_options_page'
    );
}
add_action('admin_menu', 'yaab_analytics_add_admin_menu');

/**
 * Ajoute un lien direct "Réglages" dans la liste des extensions WordPress
 */
function yaab_analytics_add_settings_link($links) {
    $settings_link = '<a href="options-general.php?page=yaab-analytics" style="font-weight: bold;">Réglages</a>';
    array_unshift($links, $settings_link);
    return $links;
}
$plugin_basename = plugin_basename(__FILE__);
add_filter("plugin_action_links_{$plugin_basename}", 'yaab_analytics_add_settings_link');

/**
 * Rendu HTML de la page de configuration WordPress.
 */
function yaab_analytics_options_page() {
    if (!current_user_can('manage_options')) {
        return;
    }
    ?>
    <div class="wrap">
        <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
        <p>Entrez vos identifiants Yaab ci-dessous pour connecter automatiquement votre site WordPress à votre console de suivi.</p>

        <form action="options.php" method="post">
            <?php
            settings_fields('yaab_analytics_options_group');
            do_settings_sections('yaab-analytics');
            ?>
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row">
                        <label for="yaab_tracking_code">Code de suivi (Tracking Code)</label>
                    </th>
                    <td>
                        <input 
                            type="text" 
                            name="yaab_tracking_code" 
                            id="yaab_tracking_code" 
                            value="<?php echo esc_attr(get_option('yaab_tracking_code', yaab_analytics_default_tracking_code())); ?>"
                            class="regular-text" 
                            placeholder="ex: yaab_a1b2c3d4..."
                            required
                        />
                        <p class="description">Vous trouverez ce code sur votre Dashboard Yaab dans les réglages de votre site.</p>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="yaab_server_url">URL du collecteur (Server URL)</label>
                    </th>
                    <td>
                        <input 
                            type="url" 
                            name="yaab_server_url" 
                            id="yaab_server_url" 
                            value="<?php echo esc_url(get_option('yaab_server_url', yaab_analytics_default_server_url())); ?>"
                            class="regular-text" 
                            placeholder="<?php echo esc_attr(yaab_analytics_default_server_url()); ?>"
                            required
                        />
                        <p class="description">L'adresse HTTPS du collecteur Yaab affecté à votre site.</p>
                    </td>
                </tr>
            </table>

            <?php submit_button('Enregistrer les modifications'); ?>
        </form>
    </div>
    <?php
}

/**
 * Injection du script de suivi dans la balise <head> du site WordPress (uniquement sur le front-end).
 */
function yaab_analytics_inject_script() {
    // Ne pas injecter dans l'administration ou sur la page de connexion
    if (is_admin() || is_user_logged_in() && current_user_can('manage_options') && is_customize_preview()) {
        return;
    }

    $tracking_code = get_option('yaab_tracking_code', yaab_analytics_default_tracking_code());
    $server_url    = get_option('yaab_server_url', yaab_analytics_default_server_url());

    if (empty($tracking_code)) {
        return;
    }

    // Nettoyer les variables
    $tracking_code_esc = esc_attr($tracking_code);
    $server_url_esc    = esc_url($server_url);

    // Injection du script de suivi Yaab
    echo "\n<!-- Yaab Analytics WordPress Plugin -->\n";
    echo "<script defer src=\"https://yaab.fr/v1/track.min.js\" id=\"hoosh-main\" data-id=\"{$tracking_code_esc}\" data-server-url=\"{$server_url_esc}\"></script>\n";
    echo "<!-- End Yaab Analytics -->\n\n";
}
add_action('wp_head', 'yaab_analytics_inject_script');
