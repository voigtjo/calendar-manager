<?php
function cmgr_setup_calendar() {
    global $wpdb;
    $prefix = $wpdb->prefix;

    $days_table = $prefix . 'acal_days';

    // ➕ Erweiterung der acal_days Tabelle
    $wpdb->query("ALTER TABLE $days_table ADD COLUMN IF NOT EXISTS slots_available INT DEFAULT 0");
    $wpdb->query("ALTER TABLE $days_table ADD COLUMN IF NOT EXISTS slots_reserved INT DEFAULT 0");

    // ➕ Neue Optionstabelle
    $options_table = $prefix . 'cal_options_table';
    $charset = $wpdb->get_charset_collate();

    $sql = "CREATE TABLE IF NOT EXISTS $options_table (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        option_key VARCHAR(100) NOT NULL UNIQUE,
        option_value TEXT NOT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    ) $charset;";

    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    dbDelta($sql);
}
