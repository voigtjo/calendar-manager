<?php
// includes/functions.php

// 🧱 Datenbanktabelle bei Aktivierung anlegen
function acal_activate_plugin() {
    global $wpdb;
    $table_name = $wpdb->prefix . '_days';
    $charset_collate = $wpdb->get_charset_collate();

    $sql = "CREATE TABLE $table_name (
        id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
        date DATE NOT NULL,
        slot VARCHAR(20) DEFAULT 'all',
        status VARCHAR(20) DEFAULT 'available',
        note TEXT DEFAULT '',
        UNIQUE KEY unique_day_slot (date, slot),
        PRIMARY KEY  (id)
    ) $charset_collate;";

    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    dbDelta($sql);
}

// 🔍 Datensätze abrufen
function acal_get_entries($start_date, $end_date) {
    global $wpdb;
    $table = $wpdb->prefix . 'acal_days';

    $query = $wpdb->prepare(
        "SELECT * FROM $table WHERE date BETWEEN %s AND %s ORDER BY date ASC",
        $start_date, $end_date
    );
    return $wpdb->get_results($query);
}

// 💾 Eintrag speichern
function acal_save_entry($date, $slot, $status, $note = 'A') {
    global $wpdb;
    $table = $wpdb->prefix . 'acal_days';

    $wpdb->replace(
        $table,
        [
            'date'   => $date,
            'slot'   => $slot,
            'status' => $status,
            'note'   => $note,
        ],
        ['%s', '%s', '%s', '%s']
    );
}

// 🧠 Standardwerte (Fallback)
function acal_get_weekday_defaults() {
    return [
        'Monday'    => 'closed',
        'Tuesday'   => 'available',
        'Wednesday' => 'available',
        'Thursday'  => 'available',
        'Friday'    => 'available',
        'Saturday'  => 'available',
        'Sunday'    => 'available',
    ];
}

// 📅 Status für ein Datum abrufen
function acal_get_day_status($date, $slot = 'all') {
    $entries = acal_get_entries($date, $date);
    foreach ($entries as $e) {
        if ($e->slot === $slot) return $e->status;
    }

    $weekday = date('l', strtotime($date));
    $defaults = acal_get_weekday_defaults();
    return $defaults[$weekday] ?? 'available';
}

// 📝 Mitteilung abrufen
function acal_get_day_note($date, $slot = 'all') {
    $entries = acal_get_entries($date, $date);
    foreach ($entries as $e) {
        if ($e->slot === $slot) return $e->note;
    }
    return '';
}

// 🔄 AJAX: Status speichern
add_action('wp_ajax_acal_save_status', function () {
    check_ajax_referer('acal_nonce', 'nonce');
    if (!current_user_can('manage_options')) wp_send_json_error();

    $date = sanitize_text_field($_POST['date']);
    $status = sanitize_text_field($_POST['status']);

    if (!$date || !in_array($status, ['available', 'closed'])) {
        wp_send_json_error(['message' => 'Ungültiger Status']);
    }

    acal_save_entry($date, 'all', $status);
    wp_send_json_success(['message' => 'Status gespeichert']);
});

// 🔄 AJAX: Mitteilung speichern
add_action('wp_ajax_acal_save_note', function () {
    check_ajax_referer('acal_nonce', 'nonce');
    if (!current_user_can('manage_options')) wp_send_json_error();

    $date = sanitize_text_field($_POST['date']);
    $note = sanitize_textarea_field($_POST['note']);

    if (!$date) wp_send_json_error(['message' => 'Kein Datum']);
    acal_save_entry($date, 'all', acal_get_day_status($date), $note);

    wp_send_json_success(['message' => 'Hinweis gespeichert']);
});


