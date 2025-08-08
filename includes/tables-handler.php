<?php
add_action('wp_ajax_read_tables', 'acal_read_tables');
add_action('wp_ajax_create_table', 'acal_create_table');
add_action('wp_ajax_update_table', 'acal_update_table');
add_action('wp_ajax_delete_table', 'acal_delete_table');

function acal_read_tables() {
    global $wpdb;
    $table = $wpdb->prefix . 'acal_tables';
    $rows = $wpdb->get_results("SELECT * FROM $table ORDER BY name", ARRAY_A);
    wp_send_json($rows);
}

function acal_create_table() {
    global $wpdb;
    $table = $wpdb->prefix . 'acal_tables';
    $wpdb->insert($table, [
        'name' => sanitize_text_field($_POST['name']),
        'location' => sanitize_text_field($_POST['location']),
        'seats' => intval($_POST['seats']),
    ]);
    wp_die();
}

function acal_update_table() {
    global $wpdb;
    $table = $wpdb->prefix . 'acal_tables';
    $wpdb->update($table, [
        'name' => sanitize_text_field($_POST['name']),
        'location' => sanitize_text_field($_POST['location']),
        'seats' => intval($_POST['seats']),
    ], ['id' => intval($_POST['id'])]);
    wp_die();
}

function acal_delete_table() {
    global $wpdb;
    $table = $wpdb->prefix . 'acal_tables';
    $wpdb->delete($table, ['id' => intval($_POST['id'])]);
    wp_die();
}
