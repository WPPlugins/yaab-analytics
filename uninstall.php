<?php
/**
 * Suppression du module : on efface ses réglages de la base WordPress.
 */

if (!defined('WP_UNINSTALL_PLUGIN')) {
    die;
}

delete_option('yaab_tracking_code');
delete_option('yaab_server_url');
