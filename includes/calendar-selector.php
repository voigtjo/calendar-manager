<?php
function acal_render_selectable_calendar($selected_date = null) {
    $month = isset($_GET['acal_month']) ? intval($_GET['acal_month']) : intval(date('n'));
    $year = isset($_GET['acal_year']) ? intval($_GET['acal_year']) : intval(date('Y'));

    $weekday_labels = ['Mo','Di','Mi','Do','Fr','Sa','So'];
    $weekday_keys = ['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'];
    $closed_days = get_option('acal_closed_weekdays', []);

    $start_date = strtotime("first day of $year-$month");
    $first_monday = strtotime('monday this week', $start_date);
    $days_in_month = date('t', strtotime("$year-$month-01"));

    echo '<div style="margin-bottom:10px;">';
    echo '<a class="button" href="?page=acal_reservations&acal_month=' . ($month == 1 ? 12 : $month - 1) . '&acal_year=' . ($month == 1 ? $year - 1 : $year) . '">◀ Voriger Monat</a> ';
    echo '<strong style="margin: 0 10px;">' . date_i18n('F Y', strtotime("$year-$month-01")) . '</strong>';
    echo '<a class="button" href="?page=acal_reservations&acal_month=' . ($month == 12 ? 1 : $month + 1) . '&acal_year=' . ($month == 12 ? $year + 1 : $year) . '">Nächster Monat ▶</a>';
    echo '</div>';

    echo '<div class="availability-calendar">';
    echo '<table><thead><tr>';
    foreach ($weekday_labels as $label) {
        echo '<th>' . esc_html($label) . '</th>';
    }
    
    echo '</tr></thead><tbody>';


    for ($week = 0; $week < 6; $week++) {
        echo '<tr>';
        for ($d = 0; $d < 7; $d++) {
            $current = strtotime("+$d days", $first_monday + $week * 7 * 86400);
            $date = date('Y-m-d', $current);

            // 🧪 Logging hinzufügen:
            if ($date === date('Y-m-d')) {
                error_log("VK-TODAY erkannt: \$date = $date === " . date('Y-m-d'));
            }
            if ($date !== date('Y-m-d')) {
                error_log("KEIN TREFFER: \$date = $date ≠ " . date('Y-m-d'));
            }

            $css = '';
            $day_number = date('j', $current);
            $weekday = date('l', $current);
            $status = acal_get_day_status($date);
            $is_past = $current < strtotime(date('Y-m-d'));
            $is_closed = in_array($weekday, $closed_days);
            $is_today = $date === date('Y-m-d');

            $available = !$is_closed && $status === 'available' && !$is_past;

            if (date('n', $current) != $month) {
                $css .= ' vk-other-month';
            } elseif ($is_closed) {
                $css .= ' vk-unavailable';
            } elseif ($status === 'closed') {
                $css .= ' vk-unavailable';
            } elseif ($available) {
                $css .= ' vk-available';
            }

            if ($is_today) {
                $css .= ' vk-today';
            }

            $clickable = $available ? ' data-date="' . esc_attr($date) . '" class="vk-day selectable' . $css . '"' : ' class="vk-day' . $css . '"';

            echo "<td $clickable><strong>" . esc_html($day_number) . "</strong></td>";
        }
        echo '</tr>';
    }

    echo '</tbody></table>';
    echo '</div>'; // Ende availability-calendar

}
?>
