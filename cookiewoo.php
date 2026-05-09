<?php
/**
 * Plugin Name: CookieWoo
 * Plugin URI:  https://github.com/cookiewoo
 * Description: Cookie consent banner compatible con Google Consent Mode v2 y GTM. Cumplimiento GDPR/ePrivacy.
 * Version:     1.1.0
 * Author:      Gonzalo Bellido
 * License:     GPL-2.0+
 * License URI: https://www.gnu.org/licenses/gpl-2.0.txt
 * Text Domain: cookiewoo
 * Domain Path: /languages
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'COOKIEWOO_VERSION', '1.1.0' );
define( 'COOKIEWOO_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'COOKIEWOO_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'COOKIEWOO_COOKIE_NAME', 'cookiewoo_consent' );

require_once COOKIEWOO_PLUGIN_DIR . 'includes/class-cookiewoo-logger.php';
require_once COOKIEWOO_PLUGIN_DIR . 'includes/class-cookiewoo.php';
require_once COOKIEWOO_PLUGIN_DIR . 'includes/class-cookiewoo-admin.php';

function cookiewoo_run() {
    $plugin = new CookieWoo();
    $plugin->run();

    if ( is_admin() ) {
        $admin = new CookieWoo_Admin();
        $admin->run();
    }
}
add_action( 'plugins_loaded', 'cookiewoo_run' );

register_activation_hook( __FILE__, 'cookiewoo_activate' );
function cookiewoo_activate() {
    if ( false === get_option( 'cookiewoo_settings' ) ) {
        add_option( 'cookiewoo_settings', cookiewoo_default_settings() );
    }
    CookieWoo_Logger::create_table();

    // Programar purga diaria de registros expirados
    if ( ! wp_next_scheduled( 'cookiewoo_daily_purge' ) ) {
        wp_schedule_event( time(), 'daily', 'cookiewoo_daily_purge' );
    }
}

register_deactivation_hook( __FILE__, 'cookiewoo_deactivate' );
function cookiewoo_deactivate() {
    wp_clear_scheduled_hook( 'cookiewoo_daily_purge' );
}

add_action( 'cookiewoo_daily_purge', 'cookiewoo_run_purge' );
function cookiewoo_run_purge() {
    CookieWoo_Logger::purge_old( 395 );
}

// Verificar/crear tabla si la versión de DB no está actualizada
add_action( 'plugins_loaded', 'cookiewoo_maybe_upgrade_db' );
function cookiewoo_maybe_upgrade_db() {
    if ( get_option( 'cookiewoo_db_version' ) !== CookieWoo_Logger::TABLE_VERSION ) {
        CookieWoo_Logger::create_table();
    }
}

function cookiewoo_default_settings() {
    return array(
        'gtm_id'              => '',
        'cookie_expiry_days'  => 365,
        'privacy_policy_url'  => '',
        'banner_title'        => 'Usamos cookies',
        'banner_description'  => 'Utilizamos cookies propias y de terceros para analizar nuestros servicios y mostrarte publicidad relacionada con tus preferencias. Puedes aceptar todas las cookies, rechazarlas o configurar tus preferencias.',
        'btn_accept_all'      => 'Aceptar todo',
        'btn_reject_all'      => 'Rechazar todo',
        'btn_customize'       => 'Personalizar',
        'btn_save_prefs'      => 'Guardar preferencias',
        'position'            => 'bottom',
        'accent_color'        => '#2563eb',
    );
}
