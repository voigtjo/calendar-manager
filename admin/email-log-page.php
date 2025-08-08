<?php
function acal_email_log_admin_page() {
    global $wpdb;
    $prefix = $wpdb->prefix . 'acal_';
    $log_table = $prefix . 'email_log';
    $res_table = $prefix . 'reservations';
    $cus_table = $prefix . 'customers';

    // 🔍 Filter-Verarbeitung
    $date_filter = isset($_GET['filter_date']) ? sanitize_text_field($_GET['filter_date']) : '';
    $search_filter = isset($_GET['filter_search']) ? sanitize_text_field($_GET['filter_search']) : '';

    $query = "
        SELECT el.*, r.reservation_date, r.reservation_time, c.first_name, c.last_name
        FROM $log_table el
        LEFT JOIN $res_table r ON el.reservation_id = r.id
        LEFT JOIN $cus_table c ON r.customer_id = c.id
        WHERE 1=1
    ";

    $params = [];

    if (!empty($date_filter)) {
        $query .= " AND DATE(el.sent_at) = %s";
        $params[] = $date_filter;
    }

    if (!empty($search_filter)) {
        $query .= " AND (c.first_name LIKE %s OR c.last_name LIKE %s OR el.customer_email LIKE %s)";
        $search_term = '%' . $wpdb->esc_like($search_filter) . '%';
        $params[] = $search_term;
        $params[] = $search_term;
        $params[] = $search_term;
    }

    $query .= " ORDER BY el.sent_at DESC";

    $results = $wpdb->get_results($wpdb->prepare($query, ...$params));

    // 🔧 HTML-Ausgabe
    echo '<div class="wrap"><h1>E-Mail-Log</h1>';

    echo '<form method="get" style="margin-bottom: 20px; display: flex; gap: 10px; align-items: center;">';
    echo '<input type="hidden" name="page" value="acal_email_log">';
    echo '<input type="date" name="filter_date" value="' . esc_attr($date_filter) . '">';
    echo '<input type="text" name="filter_search" placeholder="Suche nach Kunde oder E-Mail" value="' . esc_attr($search_filter) . '">';
    echo '<button type="submit" class="button button-primary">Filtern</button>';
    echo '<a href="' . admin_url('admin.php?page=acal_email_log') . '" class="button">Zurücksetzen</a>';
    echo '</form>';

    echo '<table class="wp-list-table widefat fixed striped">
            <thead>
                <tr>
                    <th>Gesendet</th>
                    <th>Kunde</th>
                    <th>E-Mail</th>
                    <th>Reservierungszeit</th>
                    <th>Betreff</th>
                    <th>Nachricht</th>
                </tr>
            </thead>
            <tbody>';

    if ($results) {
        foreach ($results as $row) {
            $name = esc_html(trim("$row->first_name $row->last_name")) ?: '–';
            echo '<tr>
                    <td>' . esc_html($row->sent_at) . '</td>
                    <td>' . $name . '</td>
                    <td>' . esc_html($row->customer_email) . '</td>
                    <td>' . esc_html($row->reservation_date . ' ' . $row->reservation_time) . '</td>
                    <td>' . esc_html($row->subject) . '</td>
                    <td>' . esc_html($row->message) . '</td>
                </tr>';
        }
    } else {
        echo '<tr><td colspan="6">Keine E-Mails gefunden.</td></tr>';
    }

    echo '</tbody></table></div>';
}
