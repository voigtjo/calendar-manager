<?php
// Kalender-Selector laden
require_once plugin_dir_path(__FILE__) . '/../includes/calendar-selector.php';

function acal_reservations_admin_page()
{
?>
    <div class="wrap">

        <script>
            document.addEventListener('DOMContentLoaded', function() {
                const dateInput = document.getElementById('res-date');
                const calendarDays = document.querySelectorAll('.vk-day[data-date]');

                // 1️⃣ Wenn man auf ein Kalendertag klickt → Datum ins Feld schreiben + Selektion updaten + Reservierungen laden
                calendarDays.forEach(day => {
                    day.addEventListener('click', function() {
                        const selectedDate = this.getAttribute('data-date');
                        if (!selectedDate) return;

                        // Datum in Datefeld schreiben
                        if (dateInput) {
                            dateInput.value = selectedDate;
                            dateInput.dispatchEvent(new Event('change'));
                        }

                        // Auswahl markieren
                        calendarDays.forEach(d => d.classList.remove('vk-selected'));
                        this.classList.add('vk-selected');

                        // 🔁 Tagesreservierungen laden
                        loadReservations('day', selectedDate);

                        // 🟦 Button "Tag" aktivieren
                        setActiveButton('day');
                    });
                });


                // 2️⃣ Wenn man das Datum im Feld ändert → Kalender aktualisieren
                if (dateInput) {
                    dateInput.addEventListener('change', function() {
                        const val = this.value;
                        calendarDays.forEach(day => {
                            day.classList.remove('vk-selected');
                            if (day.getAttribute('data-date') === val) {
                                day.classList.add('vk-selected');
                            }
                        });
                    });

                    // Bei Initialisierung Selektion setzen
                    const currentValue = dateInput.value;
                    calendarDays.forEach(day => {
                        if (day.getAttribute('data-date') === currentValue) {
                            day.classList.add('vk-selected');
                        }
                    });
                }
            });
        </script>
        <h1>Reservierungen</h1>
        <div class="mb-3">
            <strong>Status:</strong> <span id="form-mode-label" class="badge bg-secondary">Neuanlage</span>
        </div>

        <form id="reservation-form" class="form-sm">
            <input type="hidden" name="id" id="res-id">

            <!-- 📅 Zeile 1: Datum (6) + Uhrzeit (6) -->
            <div class="row mb-4">
                <!-- 📆 Kalender links -->
                <div class="col-md-6">
                    <label for="res-date" class="form-label">Datum</label>
                    <input type="date" id="res-date" name="date" class="form-control d-none" required>
                    <div class="acal-reservation-selector acal-size-xs">
                        <?php acal_render_selectable_calendar(date('Y-m-d')); ?>
                    </div>
                </div>

                <!-- 🔧 Eingaben rechts -->
                <div class="col-md-6">
                    <!-- Zeile 1.1: Uhrzeit -->
                    <div class="mb-3">
                        <label for="res-hour" class="form-label">Uhrzeit</label>
                        <div class="d-flex align-items-center flex-wrap">
                            <input type="number" id="res-hour" name="hour" min="0" max="23" required class="form-control me-2" style="width: 80px;">
                            <div class="form-check form-check-inline">
                                <input type="radio" class="form-check-input" name="minute-select" id="min00" value="00" checked>
                                <label class="form-check-label" for="min00">:00</label>
                            </div>
                            <div class="form-check form-check-inline">
                                <input type="radio" class="form-check-input" name="minute-select" id="min30" value="30">
                                <label class="form-check-label" for="min30">:30</label>
                            </div>
                            <div class="form-check form-check-inline">
                                <input type="radio" class="form-check-input" name="minute-select" id="minCustom" value="custom">
                                <label class="form-check-label" for="minCustom">Andere</label>
                            </div>
                            <input type="number" id="res-minute" name="minute" min="0" max="59" value="00" class="form-control ms-2" style="width: 80px;">
                        </div>
                    </div>

                    <!-- Zeile 1.2: Gäste + Tisch -->
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="res-guests" class="form-label">Gästeanzahl</label>
                            <input type="number" id="res-guests" name="guests" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label for="res-tables" class="form-label">Tisch</label>
                            <select id="res-tables" name="tables[]" multiple class="form-select"></select>
                        </div>
                    </div>

                    <!-- Zeile 1.3: Bemerkung -->
                    <div class="mb-3">
                        <label for="res-remark" class="form-label">Bemerkung</label>
                        <textarea id="res-remark" name="remark" rows="2" class="form-control"></textarea>
                    </div>
                </div>
            </div>


            <!-- 👤 Zeile 2: Vorname (3) + Nachname (3) + E-Mail (3) + Telefon (3) -->
            <div class="row mb-3">
                <div class="col-md-3">
                    <label for="res-firstname" class="form-label">Vorname</label>
                    <input type="text" id="res-firstname" name="first_name" class="form-control" required>
                </div>
                <div class="col-md-3">
                    <label for="res-lastname" class="form-label">Nachname</label>
                    <input type="text" id="res-lastname" name="last_name" class="form-control" required>
                </div>
                <div class="col-md-3">
                    <label for="res-email" class="form-label">Kunden-E-Mail</label>
                    <input type="email" id="res-email" name="email" class="form-control" required>
                </div>
                <div class="col-md-3">
                    <label for="res-phone" class="form-label">Telefon</label>
                    <input type="text" id="res-phone" name="phone" class="form-control">
                </div>
            </div>

            <!-- 🔘 Buttons -->
            <div class="row mb-3">
                <div class="col-12">
                    <button type="submit" class="btn btn-primary me-2" id="submit-button" disabled>Speichern</button>
                    <button type="reset" class="btn btn-secondary" onclick="loadReservations('upcoming');clearCalendarSelection();">Zurücksetzen</button>
                </div>
            </div>
        </form>


        <hr>

        <h4>Bestehende Reservierungen</h4>
        <!-- 🔘 Toggle-Buttons -->
        <div class="btn-group mb-3" role="group">
            <button id="btn-upcoming" class="btn btn-outline-primary" onclick="loadReservations('upcoming')">Aktuell</button>
            <button id="btn-past" class="btn btn-outline-primary" onclick="loadReservations('past')">Vergangen</button>
            <button id="btn-day" class="btn btn-outline-primary" onclick="loadReservations('day')">Tag</button>
        </div>

        <div id="reservation-list">Wird geladen...</div>
    </div>

    <script>
        window.ajaxurl = window.ajaxurl || '<?php echo admin_url("admin-ajax.php"); ?>';

        function highlightSelectedDate(dateStr) {
            // Vorherige Auswahl entfernen
            document.querySelectorAll('.vk-day').forEach(el => {
                el.classList.remove('vk-selected');
            });

            // Neue Auswahl setzen
            const target = document.querySelector('.vk-day[data-date="' + dateStr + '"]');
            if (target) {
                target.classList.add('vk-selected');
            }
        }

        function clearCalendarSelection() {
            document.querySelectorAll('.vk-day.vk-selected').forEach(el => {
                el.classList.remove('vk-selected');
            });
        }

        function setActiveButton(filter) {
            ['btn-upcoming', 'btn-past', 'btn-day'].forEach(id => {
                document.getElementById(id)?.classList.remove('active');
            });

            if (filter === 'day') {
                document.getElementById('btn-day')?.classList.add('active');
            } else if (filter === 'past') {
                document.getElementById('btn-past')?.classList.add('active');
            } else {
                document.getElementById('btn-upcoming')?.classList.add('active');
            }
        }


function loadReservations(filter = 'upcoming', date = null, highlightId = null) {
    setActiveButton(filter);

    let url = `${ajaxurl}?action=read_reservations&filter=${filter}`;
    if (filter === 'day' && date) {
        url += `&date=${date}`;
    }

    fetch(url)
        .then(res => res.text())
        .then(text => {
            try {
                const data = JSON.parse(text);
                const list = document.getElementById('reservation-list');

                let html = `
                <table class="table table-striped table-hover">
                  <thead>
                    <tr>
                      <th>Datum</th>
                      <th>Uhrzeit</th>
                      <th>Name</th>
                      <th>Email</th>
                      <th>Gäste</th>
                      <th>Tische</th>
                      <th>Bemerkung</th>
                      <th>Aktion</th>
                    </tr>
                  </thead>
                  <tbody>
                `;

                html += data.map(row => `
                    <tr data-id="${row.id}" class="${highlightId && row.id == highlightId ? 'table-active' : ''}">
                      <td>${row.reservation_date}</td>
                      <td>${row.reservation_time}</td>
                      <td>${row.first_name} ${row.last_name}</td>
                      <td>${row.email}</td>
                      <td>${row.guest_count}</td>
                      <td>${row.tables}</td>
                      <td>${row.remark}</td>
                      <td>
                          <button onclick="editReservation(${row.id})" data-edit class="btn btn-sm ${highlightId && row.id == highlightId ? 'btn-primary' : 'btn-outline-primary'}">Bearbeiten</button>
                          <button onclick="deleteReservation(${row.id})" class="btn btn-sm btn-outline-danger">Löschen</button>
                      </td>
                    </tr>
                `).join('');

                html += `</tbody></table>`;
                list.innerHTML = html;
            } catch (e) {
                console.error("❌ JSON Parse Error:", e);
            }
        });
}


        function editReservation(id) {
            console.log("🔍 editReservation aufgerufen mit ID:", id);

            fetch(ajaxurl + '?action=read_reservation&id=' + id)
                .then(res => res.json())
                .then(data => {
                    console.log("📦 empfangenes Datenobjekt:", data);

                    // Formular füllen
                    document.getElementById('res-id').value = data.id;
                    document.getElementById('res-date').value = data.date;
                    highlightSelectedDate(data.date);
                    document.getElementById('res-hour').value = parseInt(data.hour);
                    document.getElementById('res-minute').value = parseInt(data.minute);
                    document.getElementById('res-email').value = data.email;
                    document.getElementById('res-firstname').value = data.first_name;
                    document.getElementById('res-lastname').value = data.last_name;
                    document.getElementById('res-phone').value = data.phone;
                    document.getElementById('res-guests').value = data.guests;
                    document.getElementById('res-remark').value = data.remark;

                    const tablesSelect = document.getElementById('res-tables');
                    Array.from(tablesSelect.options).forEach(option => {
                        option.selected = data.tables.includes(option.value);
                    });

                    updateMode('edit');

                    // 🟦 Highlight-Zeile neu laden
                    const activeFilter = document.querySelector('.filter-buttons .active')?.dataset?.filter || 'upcoming';
                    loadReservations(activeFilter, null, id);
                });
        }

    function deleteReservation(id) {
        if (!confirm('Wirklich löschen?')) return;

        const formData = new FormData();
        formData.set('id', id);

        fetch(ajaxurl + '?action=delete_reservation', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(response => {
                if (response.success) {
                    showToast('Reservierung gelöscht', response.data.message || '🗑️', 'success');
                    loadReservations('upcoming');
                } else {
                    showToast('❌ Fehler beim Löschen', response.data?.message || 'Unbekannter Fehler', 'danger');
                }
            })
            .catch(err => {
                console.error("Fehler beim Löschen:", err);
                showToast('❌ Fehler beim Löschen', err.message, 'danger');
            });
    }


        function showToast(title, message, type = "info") {
            // 🧠 Auto-Typ ableiten bei Bedarf
            const lower = (title + ' ' + message).toLowerCase();
            if (!['success', 'info', 'warning', 'danger'].includes(type)) {
                if (lower.includes('fehler') || lower.includes('error')) type = 'danger';
                else if (lower.includes('warn') || lower.includes('achtung')) type = 'warning';
                else if (lower.includes('erfolg') || lower.includes('gespeichert') || lower.includes('versendet')) type = 'success';
                else type = 'info';
            }

            const toastContainer = document.getElementById('toast-container') || (() => {
                const container = document.createElement('div');
                container.id = 'toast-container';
                container.className = 'toast-container position-fixed bottom-0 end-0 p-3';
                document.body.appendChild(container);
                return container;
            })();

            const toast = document.createElement('div');
            toast.className = `toast align-items-center text-bg-${type} border-0 show mb-2`;
            toast.setAttribute('role', 'alert');
            toast.setAttribute('aria-live', 'assertive');
            toast.setAttribute('aria-atomic', 'true');
            toast.innerHTML = `
                <div class="d-flex">
                    <div class="toast-body">
                        <strong>${title}</strong><br>${message.replaceAll('\n', '<br>')}
                    </div>
                    <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
                </div>
    `;
            toastContainer.appendChild(toast);
            setTimeout(() => toast.remove(), 8000);
        }



        document.getElementById('reservation-form').addEventListener('submit', function(e) {
            e.preventDefault();

            const form = e.target;
            const formData = new FormData(form);

            // Minute übernehmen, wenn kein Custom-Wert
            const minuteSelect = form.querySelector('input[name="minute-select"]:checked');
            if (minuteSelect && minuteSelect.value !== 'custom') {
                formData.set('minute', minuteSelect.value);
            }

            fetch(ajaxurl + '?action=save_reservation', {
                    method: 'POST',
                    body: formData
                })
                .then(res => res.json())
                .then(response => {
                    if (response.success) {
                        const isEdit = formMode === 'edit';
                        const title = isEdit ? "Reservierung geändert" : "Reservierung gespeichert";
                        showToast(title, response.data.message || '', "success");

                        form.reset();
                        loadReservations?.(); // optional chaining falls nicht vorhanden
                    } else {
                        showToast("Fehler", response.data?.message || 'Unbekannter Fehler beim Speichern', "danger");
                    }
                })
                .catch(err => {
                    alert("Netzwerkfehler oder ungültige Antwort vom Server");
                    console.error(err);
                });
        });


        document.addEventListener('DOMContentLoaded', () => {
            loadReservations();

            // 🔁 Reset-Event: auch Kalenderauswahl zurücksetzen
            document.getElementById('reservation-form').addEventListener('reset', function() {
                clearCalendarSelection();
                updateMode('new'); // 🟡 Modus zurück auf "Neuanlage"

                // 🧹 Tabellenzeile deselektieren
                document.querySelectorAll('#reservation-list tr').forEach(row => {
                    row.classList.remove('table-active');
                });

                // 🧹 Bearbeiten-Button zurücksetzen
                document.querySelectorAll('#reservation-list button[data-edit]').forEach(btn => {
                    btn.classList.remove('btn-primary');
                    btn.classList.add('btn-outline-primary');
                });

                // 📅 Kalender auf Heute setzen
                const today = new Date().toISOString().split('T')[0];
                const dateInput = document.getElementById('res-date');
                if (dateInput) {
                    dateInput.value = today;
                    dateInput.dispatchEvent(new Event('change'));
                }

                // 🔄 Reservierungen für Heute neu laden und Button "Tag" aktiv setzen
                loadReservations('upcoming');
            });

        });

        document.getElementById('btn-day').addEventListener('click', () => {
            const today = new Date().toISOString().split('T')[0];
            document.getElementById('res-date').value = today;
            highlightSelectedDate(today);
            loadReservations('day', today);
        });

        let formMode = 'new'; // 'new' oder 'edit'

        const updateMode = (mode) => {
            formMode = mode;
            const label = document.getElementById('form-mode-label');
            label.textContent = mode === 'edit' ? 'Bearbeiten' : 'Neuanlage';
            label.className = 'badge ' + (mode === 'edit' ? 'bg-warning text-dark' : 'bg-secondary');
            updateSubmitState();
        };

        function updateSubmitState() {
            const submitBtn = document.querySelector('#reservation-form button[type="submit"]');
            const date = document.getElementById('res-date').value;
            const hour = document.getElementById('res-hour').value;
            const email = document.getElementById('res-email').value.trim();
            const lastname = document.getElementById('res-lastname').value.trim();

            const hasDate = !!date;
            const hasHour = !!hour;
            const hasIdentifier = email !== '' || lastname !== '';

            submitBtn.disabled = !(hasDate && hasHour && hasIdentifier);
        }


        // Pflichtfeldüberwachung:
        ['res-date', 'res-hour', 'res-email', 'res-lastname'].forEach(id => {
            const el = document.getElementById(id);
            if (el) {
                el.addEventListener('input', updateSubmitState);
                el.addEventListener('change', updateSubmitState);
            }
        });
    </script>
<?php
}
