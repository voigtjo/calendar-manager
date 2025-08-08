<?php
defined('ABSPATH') or die('Kein Zugriff erlaubt.');

function acal_render_admin_page() {
    add_filter('admin_body_class', function($classes) {
        return "$classes admin-page";
    });

    $weekday_labels = ['Montag','Dienstag','Mittwoch','Donnerstag','Freitag','Samstag','Sonntag'];
    $weekday_options = ['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'];

    // Monat und Jahr bestimmen
    $current_month = isset($_GET['acal_month']) ? intval($_GET['acal_month']) : intval(date('n'));
    $current_year  = isset($_GET['acal_year'])  ? intval($_GET['acal_year'])  : intval(date('Y'));
    $start_date = strtotime("first day of $current_year-$current_month");
    $first_monday = strtotime('monday this week', $start_date);

    // 🔄 Einstellungen speichern
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $closed_days = isset($_POST['acal_closed_weekdays']) ? array_map('sanitize_text_field', $_POST['acal_closed_weekdays']) : [];
        update_option('acal_closed_weekdays', $closed_days);
        echo '<div class="updated"><p>Aktuelle Ruhetage: <code>' . implode(', ', $closed_days) . '</code></p></div>';

        if (isset($_POST['acal_weeks'])) {
            update_option('acal_weeks', intval($_POST['acal_weeks']));
            echo '<div class="updated"><p>Wochenanzahl gespeichert.</p></div>';
        }

        $clicked_days = isset($_POST['clicked_days']) ? array_keys($_POST['clicked_days']) : [];

        if (!empty($_POST['acal_days']) && is_array($_POST['acal_days'])) {
            foreach ($_POST['acal_days'] as $date => $values) {
                $note   = isset($values['note']) ? trim($values['note']) : '';
                if (!in_array($date, $clicked_days) && $note === '') continue;

                $status = isset($values['status']) ? sanitize_text_field($values['status']) : 'available';
                $note   = sanitize_textarea_field($note);
                $weekday = date('l', strtotime($date));
                $closed_days = get_option('acal_closed_weekdays', []);
                $is_ruhetag = in_array($weekday, $closed_days);

                if ($is_ruhetag) continue;

                acal_save_entry($date, 'all', $status, $note);
            }
            echo '<div class="updated"><p>Tagesdaten gespeichert.</p></div>';
        }
    }

    $closed_days = get_option('acal_closed_weekdays', []);
    $frontend_weeks = intval(get_option('acal_weeks', 2));

    echo '<div class="wrap">';
    echo '<h1>Verfügbarkeitskalender</h1>';
    echo '<form method="post">';

    echo '<div class="row mb-3">';
    echo '<div class="col-md-6">';
    echo '<label class="form-label"><strong>Ruhetage</strong></label><br>';
    foreach ($weekday_options as $i => $wd) {
        $checked = in_array($wd, $closed_days) ? 'checked' : '';
        echo '<div class="form-check form-check-inline">';
        echo '<input class="form-check-input" type="checkbox" name="acal_closed_weekdays[]" value="' . esc_attr($wd) . '" ' . $checked . '>'; 
        echo '<label class="form-check-label">' . esc_html($weekday_labels[$i]) . '</label>';
        echo '</div>';
    }
    echo '</div>';

    echo '<div class="col-md-6">';
    echo '<label for="acal_weeks" class="form-label"><strong>Wieviele Wochen im Frontend anzeigen?</strong></label>';
    echo '<select class="form-select" name="acal_weeks">';
    for ($i = 0; $i <= 10; $i++) {
        $selected = ($frontend_weeks === $i) ? 'selected' : '';
        echo "<option value='$i' $selected>$i Woche(n)</option>";
    }
    echo '</select>';
    echo '</div>';
    echo '</div>';

    echo '<button type="submit" class="btn btn-primary">Einstellungen speichern</button>';

    // 🔁 Navigation Monat + Jahr
    echo '<h2 class="mt-4">' . date_i18n('F Y', $start_date) . '</h2>';
    $prev_month = $current_month - 1;
    $prev_year  = $current_year;
    if ($prev_month <= 0) { $prev_month = 12; $prev_year--; }
    $next_month = $current_month + 1;
    $next_year  = $current_year;
    if ($next_month > 12) { $next_month = 1; $next_year++; }

    echo '<div class="d-flex align-items-center gap-3">';
    echo '<a class="btn btn-secondary" href="?page=' . esc_attr($_GET['page']) . '&acal_month=' . $prev_month . '&acal_year=' . $prev_year . '">&laquo; Voriger Monat</a>';
    echo '<a class="btn btn-secondary" href="?page=' . esc_attr($_GET['page']) . '&acal_month=' . $next_month . '&acal_year=' . $next_year . '">Nächster Monat &raquo;</a>';

    echo '<select class="form-select w-auto" onchange="location.href=this.value">';
    for ($y = date('Y') - 1; $y <= date('Y') + 1; $y++) {
        for ($m = 1; $m <= 12; $m++) {
            $url = '?page=' . esc_attr($_GET['page']) . '&acal_month=' . $m . '&acal_year=' . $y;
            $selected = ($current_month === $m && $current_year === $y) ? 'selected' : '';
            echo "<option value='$url' $selected>" . date_i18n('F Y', strtotime("$y-$m-01")) . "</option>";
        }
    }
    echo '</select>';
    echo '</div>';

    // 🗓 Kalenderanzeige (nicht durch Bootstrap beeinträchtigt)
    echo '<div class="availability-admin mt-4"><div id="calendar-admin-wrapper">';
    echo '<table class="widefat fixed striped">';
    echo '<thead><tr>';
    foreach ($weekday_labels as $label) {
        echo '<th>' . esc_html($label) . '</th>';
    }
    echo '</tr></thead><tbody>';

    $current = $first_monday;
    for ($w = 0; $w < 6; $w++) {
        $week_row = array_fill(0, 7, '<td></td>');
        for ($d = 0; $d < 7; $d++) {
            $timestamp = strtotime("+$d days", strtotime("+$w weeks", $first_monday));
            $date = date('Y-m-d', $timestamp);
            $weekday = date('l', $timestamp);
            $weekday_index = date('w', $timestamp);
            $index = ($weekday_index == 0) ? 6 : $weekday_index - 1;

            $status = acal_get_day_status($date) ?: 'available';
            $note = acal_get_day_note($date);
            $is_closed = in_array($weekday, $closed_days);
            $is_today = ($date === date('Y-m-d'));
            $is_past = $timestamp < strtotime(date('Y-m-d'));

            $display_status = $is_closed ? 'Ruhetag' : ($status === 'closed' ? 'geschlossen' : 'offen');
            $color_class = $is_closed || $status === 'closed' ? 'vk-unavailable' : 'vk-available';
            $today_class = $is_today ? 'vk-today' : '';
            $past_class = $is_past ? 'vk-past' : '';

            $cell  = '<td class="vk-day ' . esc_attr("$color_class $today_class $past_class") . '" data-date="' . esc_attr($date) . '" data-weekday="' . esc_attr($weekday) . '">';
            $cell .= '<strong>' . date_i18n('d.m.', $timestamp) . '</strong><br>';
            $cell .= '<div class="status-text" data-status="' . esc_attr($status) . '">' . esc_html($display_status) . '</div>';
            $cell .= '<input type="hidden" class="day-status-hidden" value="' . esc_attr($status) . '">';
            $cell .= '<textarea class="day-note" data-date="' . esc_attr($date) . '">' . esc_textarea($note) . '</textarea>';
            $cell .= '</td>';

            $week_row[$index] = $cell;
        }
        echo '<tr>' . implode('', $week_row) . '</tr>';
    }

    echo '</tbody></table>';
    echo '<div id="acal-hidden-fields"></div>';
    echo '</div></div>';
    echo '</form>';
    echo '</div>'; // wrap
}
