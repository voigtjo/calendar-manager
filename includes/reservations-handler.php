<?php
// 📤 Reservierungen laden
add_action('wp_ajax_read_reservations', 'acal_read_reservations');
function acal_read_reservations()
{
    global $wpdb;
    $res_table = $wpdb->prefix . 'acal_reservations';
    $cus_table = $wpdb->prefix . 'acal_customers';
    $rel_table = $wpdb->prefix . 'acal_reservation_tables';
    $tab_table = $wpdb->prefix . 'acal_tables';

    $filter = $_GET['filter'] ?? 'upcoming'; // default: aktuelle
    $today = date('Y-m-d');
    $where = '';
    $order = 'ORDER BY r.reservation_date, r.reservation_time ASC';

    if ($filter === 'past') {
        $where = "WHERE r.reservation_date < '$today'";
        $order = 'ORDER BY r.reservation_date DESC, r.reservation_time DESC';
    } elseif ($filter === 'day') {
        $date = sanitize_text_field($_GET['date'] ?? '');
        if ($date) {
            $where = $wpdb->prepare("WHERE r.reservation_date = %s", $date);
        } else {
            echo json_encode([]); // kein Datum übergeben → leere Liste
            wp_die();
        }
    } else {
        $where = "WHERE r.reservation_date >= '$today'";
    }

    $query = "
        SELECT r.*, c.first_name, c.last_name, c.email, c.phone,
               GROUP_CONCAT(t.name ORDER BY t.name SEPARATOR ', ') AS tables
        FROM $res_table r
        JOIN $cus_table c ON r.customer_id = c.id
        LEFT JOIN $rel_table rt ON r.id = rt.reservation_id
        LEFT JOIN $tab_table t ON rt.table_id = t.id
        $where
        GROUP BY r.id
        $order
    ";

    $results = $wpdb->get_results($query, ARRAY_A);
    echo json_encode($results);
    wp_die();
}


// 📥 Einzelreservierung laden (für Bearbeiten)
add_action('wp_ajax_read_reservation', 'acal_read_reservation');
function acal_read_reservation()
{
    global $wpdb;
    $res_id = intval($_GET['id']);

    $res_table = $wpdb->prefix . 'acal_reservations';
    $cus_table = $wpdb->prefix . 'acal_customers';
    $rel_table = $wpdb->prefix . 'acal_reservation_tables';

    $res = $wpdb->get_row("SELECT * FROM $res_table WHERE id = $res_id", ARRAY_A);
    if (!$res) {
        echo json_encode(['error' => 'Reservierung nicht gefunden']);
        wp_die();
    }

    $cus = $wpdb->get_row("SELECT * FROM $cus_table WHERE id = " . intval($res['customer_id']), ARRAY_A);
    $table_ids = $wpdb->get_col("SELECT table_id FROM $rel_table WHERE reservation_id = $res_id");

    echo json_encode([
        'id' => $res['id'],
        'date' => $res['reservation_date'],
        'hour' => substr($res['reservation_time'], 0, 2),
        'minute' => substr($res['reservation_time'], 3, 2),
        'guests' => $res['guest_count'],
        'remark' => $res['remark'],
        'tables' => $table_ids,
        'first_name' => $cus['first_name'],
        'last_name' => $cus['last_name'],
        'email' => $cus['email'],
        'phone' => $cus['phone']
    ]);
    wp_die();
}

add_action('wp_ajax_save_reservation', 'acal_save_reservation');
function acal_save_reservation()
{
    global $wpdb;

    $res_table = $wpdb->prefix . 'acal_reservations';
    $cus_table = $wpdb->prefix . 'acal_customers';
    $rel_table = $wpdb->prefix . 'acal_reservation_tables';
    $log_table = $wpdb->prefix . 'acal_email_log';

    $id = intval($_POST['id'] ?? 0);
    $date = sanitize_text_field($_POST['date']);
    $hour = str_pad(intval($_POST['hour']), 2, '0', STR_PAD_LEFT);
    $minute = str_pad(intval($_POST['minute']), 2, '0', STR_PAD_LEFT);
    $time = "$hour:$minute";
    $guests = intval($_POST['guests']);
    $remark = sanitize_text_field($_POST['remark']);
    $tables = $_POST['tables'] ?? [];

    $first_name = sanitize_text_field($_POST['first_name']);
    $last_name = sanitize_text_field($_POST['last_name']);
    $email = sanitize_email($_POST['email']);
    $phone = sanitize_text_field($_POST['phone']);

    if (empty($date) || empty($hour) || empty($minute)) {
        wp_send_json_error(['message' => 'Datum und Uhrzeit müssen angegeben werden.']);
    }
    if (empty($email) && empty($last_name)) {
        wp_send_json_error(['message' => 'Mindestens E-Mail oder Nachname muss angegeben werden.']);
    }

    // Kunde anlegen oder aktualisieren
    $customer = !empty($email) ? $wpdb->get_row($wpdb->prepare("SELECT * FROM $cus_table WHERE email = %s", $email), ARRAY_A) : null;
    if ($customer) {
        $customer_id = $customer['id'];
        $wpdb->update($cus_table, compact('first_name', 'last_name', 'phone'), ['id' => $customer_id]);
    } else {
        $wpdb->insert($cus_table, compact('first_name', 'last_name', 'email', 'phone'));
        $customer_id = $wpdb->insert_id;
    }

    $is_new = ($id <= 0);
    if ($is_new) {
        $wpdb->insert($res_table, [
            'reservation_date' => $date,
            'reservation_time' => $time,
            'guest_count' => $guests,
            'remark' => $remark,
            'customer_id' => $customer_id
        ]);
        $id = $wpdb->insert_id;
    } else {
        $wpdb->update($res_table, [
            'reservation_date' => $date,
            'reservation_time' => $time,
            'guest_count' => $guests,
            'remark' => $remark,
            'customer_id' => $customer_id
        ], ['id' => $id]);

        $wpdb->delete($rel_table, ['reservation_id' => $id]);
    }

    foreach ($tables as $table_id) {
        $wpdb->insert($rel_table, [
            'reservation_id' => $id,
            'table_id' => intval($table_id)
        ]);
    }

    // ✉️ E-Mail mit Logging
    if (!empty($email)) {
        $email_type = $is_new ? 'confirm' : 'update';
        $subject = $is_new ? 'Reservierungsbestätigung' : 'Reservierungsänderung';

        $message = $is_new
            ? "Hallo $first_name $last_name,\n\nvielen Dank für Ihre Reservierung für $guests Personen am $date um $time.\n\nWir freuen uns auf Ihren Besuch.\n\n---\nIhr Schuten-Team"
            : "Hallo $first_name $last_name,\n\nIhre Reservierung für $guests Personen am $date um $time wurde erfolgreich geändert.\n\n---\nIhr Schuten-Team";

        $headers = ['Content-Type: text/plain; charset=UTF-8'];
        wp_mail($email, $subject, $message, $headers);

        $wpdb->insert($log_table, [
            'reservation_id' => $id,
            'customer_email' => $email,
            'subject' => $subject,
            'message' => $message,
            'sent_at' => current_time('mysql', 1),
            'email_type' => $email_type
        ]);
    }

    wp_send_json_success(['message' => 'Reservierung gespeichert' . (!empty($email) ? ' und E-Mail gesendet.' : '.')]);
}




add_action('wp_ajax_delete_reservation', 'acal_delete_reservation');
function acal_delete_reservation()
{
    global $wpdb;

    $id = intval($_POST['id'] ?? 0);
    if (!$id) {
        wp_send_json_error(['message' => 'Ungültige ID']);
    }

    $res_table = $wpdb->prefix . 'acal_reservations';
    $cus_table = $wpdb->prefix . 'acal_customers';
    $rel_table = $wpdb->prefix . 'acal_reservation_tables';
    $log_table = $wpdb->prefix . 'acal_email_log';

    // 🗂️ Reservierungsdaten holen
    $res = $wpdb->get_row($wpdb->prepare("SELECT r.*, c.first_name, c.last_name, c.email 
        FROM $res_table r 
        JOIN $cus_table c ON r.customer_id = c.id 
        WHERE r.id = %d", $id), ARRAY_A);

    if (!$res) {
        wp_send_json_error(['message' => 'Reservierung nicht gefunden']);
    }

    $today = date('Y-m-d');
    if ($res['reservation_date'] >= $today && !empty($res['email'])) {
        // ✉️ Absage versenden
        $email = $res['email'];
        $subject = 'Reservierungsabsage';
        $message = <<<EOT
            # Reservierungsabsage

            Hallo {$res['first_name']} {$res['last_name']},

            Ihre Reservierung am {$res['reservation_date']} um {$res['reservation_time']} für {$res['guest_count']} Personen wurde storniert.

            ---

            Viele Grüße  
            Ihr Schuten-Team
            EOT;

        $headers = ['Content-Type: text/plain; charset=UTF-8'];
        wp_mail($email, $subject, $message, $headers);

        $wpdb->insert($log_table, [
            'reservation_id' => $id,
            'customer_email' => $email,
            'subject' => $subject,
            'message' => $message,
            'sent_at' => current_time('mysql', 1),
            'email_type' => 'cancel'
        ]);
    }

    // 🗑️ Löschen
    $wpdb->delete($rel_table, ['reservation_id' => $id]);
    $deleted = $wpdb->delete($res_table, ['id' => $id]);

    if ($deleted !== false) {
        wp_send_json_success(['message' => 'Reservierung gelöscht']);
    } else {
        wp_send_json_error(['message' => 'Löschen fehlgeschlagen']);
    }
}

