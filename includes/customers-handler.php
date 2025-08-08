<?php
add_action('wp_ajax_read_customers', 'acal_read_customers');
add_action('wp_ajax_create_customer', 'acal_create_customer');
add_action('wp_ajax_update_customer', 'acal_update_customer');
add_action('wp_ajax_delete_customer', 'acal_delete_customer');

function acal_read_customers() {
    global $wpdb;
    $table = $wpdb->prefix . 'acal_customers';
    $rows = $wpdb->get_results("SELECT * FROM $table ORDER BY last_name", ARRAY_A);
    wp_send_json($rows);
}

function acal_create_customer() {
    global $wpdb;
    $table = $wpdb->prefix . 'acal_customers';

    $wpdb->insert($table, [
        'first_name' => sanitize_text_field($_POST['firstname']),
        'last_name'  => sanitize_text_field($_POST['lastname']),
        'email'      => sanitize_email($_POST['email']),
        'phone'      => sanitize_text_field($_POST['phone']),
    ]);
    wp_die();
}

function acal_update_customer() {
    global $wpdb;
    $table = $wpdb->prefix . 'acal_customers';

    $wpdb->update($table, [
        'first_name' => sanitize_text_field($_POST['firstname']),
        'last_name'  => sanitize_text_field($_POST['lastname']),
        'email'      => sanitize_email($_POST['email']),
        'phone'      => sanitize_text_field($_POST['phone']),
    ], ['id' => intval($_POST['id'])]);
    wp_die();
}

function acal_delete_customer() {
    global $wpdb;
    $table = $wpdb->prefix . 'acal_customers';
    $wpdb->delete($table, ['id' => intval($_POST['id'])]);
    wp_die();
}
