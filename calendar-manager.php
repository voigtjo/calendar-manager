<?php
/*
Plugin Name: Calendar Manager
Description: Plugin to manage weekly availability with slot handling. Basis for booking manager plugin.
Version: 1.0.0
Author: Jörn Voigt
*/

defined('ABSPATH') or die('Kein direkter Zugriff erlaubt.');

// 🔧 Konstanten
define('ACAL_PATH', plugin_dir_path(__FILE__));

// 🧑‍🔧 Rolle registrieren
register_activation_hook(__FILE__, 'cmgr_activate_plugin');
function cmgr_activate_plugin()
{
    require_once plugin_dir_path(__FILE__) . 'includes/setup-reservation-tables.php';
    acal_setup_reservation_tables();

    require_once plugin_dir_path(__FILE__) . 'includes/setup.php';
    cmgr_setup_calendar();

    // 📌 Rolle "acal_manager" mit eigenem Capability
    add_role('acal_manager', 'Kalender-Manager', [
        'read' => true,
        'manage_acal' => true,
    ]);
}

// 🧹 Rolle entfernen bei Deaktivierung
register_deactivation_hook(__FILE__, 'cmgr_deactivate_plugin');
function cmgr_deactivate_plugin()
{
    remove_role('acal_manager');
}

// 📦 Includes
require_once ACAL_PATH . 'includes/functions.php';
require_once ACAL_PATH . 'includes/reservations-handler.php';
require_once ACAL_PATH . 'includes/tables-handler.php';
require_once ACAL_PATH . 'includes/customers-handler.php';

require_once ACAL_PATH . 'public/calendar-display.php';
require_once ACAL_PATH . 'admin/admin-page.php';
require_once ACAL_PATH . 'admin/reservations-page.php';
require_once ACAL_PATH . 'admin/tables-page.php';
require_once ACAL_PATH . 'admin/customers-page.php';
require_once ACAL_PATH . 'admin/email-log-page.php';


// 🎨 Assets für Frontend
add_action('wp_enqueue_scripts', function () {
    wp_enqueue_style('acal-style', plugins_url('assets/style.css', __FILE__));
    wp_enqueue_script('acal-script', plugins_url('assets/script.js', __FILE__), ['jquery'], false, true);

    wp_localize_script('acal-script', 'acal_ajax', [
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce'    => wp_create_nonce('acal_nonce'),
    ]);
});

// ⚙️ Admin-Menü (Kalender)
add_action('admin_menu', function () {
    // 📌 Admins sehen immer alles – unabhängig von eigener Rolle
    $cap = current_user_can('manage_options') ? 'manage_options' : 'manage_acal';

    add_menu_page(
        'Verfügbarkeitskalender',
        'Kalender',
        $cap,
        'availability-calendar',
        'acal_render_admin_page',
        'dashicons-calendar-alt',
        30
    );

    add_menu_page(
        'Reservierungen',
        'Reservierungen',
        $cap,
        'acal_reservations',
        'acal_reservations_admin_page',
        'dashicons-calendar-alt',
        31
    );

    add_menu_page(
        'Tische',
        'Tische',
        $cap,
        'acal_tables',                // ← das ist der Slug
        'acal_tables_admin_page',    // ← das ist der Callback
        'dashicons-list-view',       // ← das ist das Icon
        32
    );

    add_menu_page(
        'Kunden',
        'Kunden',
        $cap,
        'acal_customers',            // ← Slug
        'acal_customers_admin_page', // ← Callback
        'dashicons-id',              // ← Icon
        33
    );

    add_menu_page(
        'E-Mail-Log',
        'E-Mail-Log',
        $cap,
        'acal_email_log',
        'acal_email_log_admin_page',
        'dashicons-email',
        34
    );
});

// 🎨 Admin-Assets für Kalender und Reservierung
add_action('admin_enqueue_scripts', function ($hook) {
    if (
        strpos($hook, 'availability-calendar') !== false ||
        strpos($hook, 'acal_reservations') !== false ||
        strpos($hook, 'acal_tables') !== false ||
        strpos($hook, 'acal_customers') !== false
    ) {
        // Bootstrap einbinden
        wp_enqueue_style('bootstrap-css', 'https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css');
        wp_enqueue_script('bootstrap-js', 'https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js', [], null, true);

        // Dein Plugin-Stylesheet
        wp_enqueue_style('acal-style', plugin_dir_url(__FILE__) . 'assets/style.css');

        // JS je nach Seite
        if (strpos($hook, 'availability-calendar') !== false) {
            wp_enqueue_script('acal-script', plugin_dir_url(__FILE__) . 'assets/script.js', ['jquery'], '1.0', true);
        } else {
            wp_enqueue_script('acal-reservations-js', plugin_dir_url(__FILE__) . 'assets/reservations.js', ['jquery'], null, true);
        }

        // AJAX-Daten übergeben
        wp_localize_script(strpos($hook, 'availability-calendar') !== false ? 'acal-script' : 'acal-reservations-js', 'acal_ajax', [
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce'    => wp_create_nonce('acal_nonce'),
        ]);
    }
});
