<?php
defined('ABSPATH') or die('Kein Zugriff erlaubt.');

function acal_render_calendar() {
    ob_start();

    $weekday_labels = ['Montag','Dienstag','Mittwoch','Donnerstag','Freitag','Samstag','Sonntag'];
    $weekday_keys = ['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'];
    $closed_days = get_option('acal_closed_weekdays', []);
    $weeks = intval(get_option('acal_weeks', 2));

    // 🔁 Wenn 0 Wochen eingestellt → gar nichts anzeigen
    if ($weeks === 0) return '';

    // 📍 Heute anzeigen
    $today = date('Y-m-d');
    $weekday = date_i18n('l');
    $day_display = date_i18n('d.m.Y');
    $status = acal_get_day_status($today);

    // Deutsch statt "available"
    $anzeige_status = ($status === 'closed') ? 'geschlossen' : 'offen';
    $css_class = ($status === 'closed') ? 'vk-unavailable' : 'vk-available';

    // Hinweisbox über dem Kalender
    echo '<div class="vk-today-box ' . esc_attr($css_class) . '">';
    echo 'Heute, ' . esc_html($weekday) . ', ' . esc_html($day_display) . ': ' . esc_html($anzeige_status);
    echo '</div>';

    // 🗓 Kalenderausgabe starten
    echo '<div class="availability-calendar frontend-only">';
    echo '<h3>Verfügbarkeit</h3>'; // 🔤 Schrift wurde über CSS bereits kleiner gesetzt
    echo '<table>';
    
    // ⚠️ Thead wird mobil ohnehin ausgeblendet
    echo '<thead><tr>';
    foreach ($weekday_labels as $label) {
        echo '<th>' . esc_html($label) . '</th>';
    }
    echo '</tr></thead><tbody>';

    $today_ts = strtotime('today');
    $start = strtotime('monday this week', $today_ts);

    for ($week = 0; $week < $weeks; $week++) {
        echo '<tr>';
        for ($d = 0; $d < 7; $d++) {
            $current = strtotime("+$d days", $start + $week * 7 * 86400);
            $date = date('Y-m-d', $current);
            $weekday_key = date('l', $current); // z. B. "Monday"
            $weekday_label = $weekday_labels[array_search($weekday_key, $weekday_keys)];

            $status = acal_get_day_status($date);
            $note = acal_get_day_note($date);

            $is_today = ($date === date('Y-m-d'));
            $is_past = $current < strtotime(date('Y-m-d'));
            $is_closed = in_array($weekday_key, $closed_days);

            $display_status = $is_closed ? 'Ruhetag' : (($status === 'closed') ? 'geschlossen' : 'offen');
            $css_status_class = $is_closed || $status === 'closed' ? 'vk-unavailable' : 'vk-available';
            $today_class = $is_today ? 'vk-today' : '';
            $past_class = $is_past ? 'vk-past' : '';

            echo '<td class="vk-day ' . esc_attr("$css_status_class $today_class $past_class") . '" data-date="' . esc_attr($date) . '" data-weekday="' . esc_attr($weekday_label) . '">';
            echo '<strong>' . esc_html(date_i18n('d.m.', $current)) . '</strong><br>';
            echo '<span class="status-text">' . esc_html($display_status) . '</span>';
            if ($note) {
                echo '<div class="note-text">' . esc_html($note) . '</div>';
            }
            echo '</td>';
        }
        echo '</tr>';
    }

    echo '</tbody></table>';
    echo '</div>';

    return ob_get_clean();
}

add_shortcode('calendar-manager', 'acal_render_calendar');
