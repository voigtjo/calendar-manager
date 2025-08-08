<?php
function acal_setup_reservation_tables()
{
    global $wpdb;
    $charset_collate = $wpdb->get_charset_collate();
    $prefix = $wpdb->prefix . 'acal_';

    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');

    $sql = [];

    $sql[] = "CREATE TABLE IF NOT EXISTS {$prefix}customers (
        id INT AUTO_INCREMENT PRIMARY KEY,
        first_name VARCHAR(255),
        last_name VARCHAR(255),
        email VARCHAR(255) UNIQUE,
        phone VARCHAR(255),
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) $charset_collate;";

    $sql[] = "CREATE TABLE IF NOT EXISTS {$prefix}tables (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(255),
        location VARCHAR(255),
        seats INT,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) $charset_collate;";

    $sql[] = "CREATE TABLE IF NOT EXISTS {$prefix}reservations (
        id INT AUTO_INCREMENT PRIMARY KEY,
        reservation_date DATE,
        reservation_time TIME,
        customer_id INT,
        guest_count INT,
        remark TEXT,
        valid BOOLEAN DEFAULT TRUE,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (customer_id) REFERENCES {$prefix}customers(id) ON DELETE CASCADE
    ) $charset_collate;";

    $sql[] = "CREATE TABLE IF NOT EXISTS {$prefix}reservation_tables (
        reservation_id INT,
        table_id INT,
        PRIMARY KEY (reservation_id, table_id),
        FOREIGN KEY (reservation_id) REFERENCES {$prefix}reservations(id) ON DELETE CASCADE,
        FOREIGN KEY (table_id) REFERENCES {$prefix}tables(id) ON DELETE CASCADE
    ) $charset_collate;";



    // ✉️ E-Mail-Log-Tabelle
    $sql[] = "CREATE TABLE IF NOT EXISTS {$prefix}email_log (
        id INT AUTO_INCREMENT PRIMARY KEY,
        reservation_id INT NOT NULL,
        customer_email VARCHAR(255),
        subject TEXT,
        message TEXT,
        sent_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        email_type VARCHAR(10) DEFAULT 'confirm'
    ) $charset_collate;";


    foreach ($sql as $query) {
        dbDelta($query);
    }
}
