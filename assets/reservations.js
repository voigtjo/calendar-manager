jQuery(document).ready(function ($) {
  // Reservierungen laden
  // ⏳ Hilfsfunktion: Datum als yyyy-mm-dd
  function formatDate(date) {
    return date.toISOString().split('T')[0];
  }

  // 📥 Reservierungen laden
  function loadReservations() {
    const date = $('#reservation-date').val();
    const email = $('#reservation-email').val();

    $.post(acal_ajax.ajax_url, {
      action: 'read_reservations_by_day',
      date,
      email,
    }, function (response) {
      $('#reservation-list').html(response);
    });
  }

  // 📅 Datum beim Laden initial auf heute setzen
  const today = new Date();
  $('#reservation-date').val(formatDate(today));
  loadReservations();

  // 📡 Bei Änderung von Datum oder E-Mail neu laden
  $('#reservation-date, #reservation-email').on('change', loadReservations);

  // ⏮ Vorheriger Tag
  $('#prev-day').on('click', function () {
    const current = new Date($('#reservation-date').val());
    current.setDate(current.getDate() - 1);
    $('#reservation-date').val(formatDate(current)).trigger('change');
  });

  // ⏭ Nächster Tag
  $('#next-day').on('click', function () {
    const current = new Date($('#reservation-date').val());
    current.setDate(current.getDate() + 1);
    $('#reservation-date').val(formatDate(current)).trigger('change');
  });


  // Reservierung speichern
  $('#reservation-form').on('submit', function (e) {
    e.preventDefault();

    const id = $('#res-id').val();
    const data = {
      action: id ? 'update_reservation' : 'create_reservation',
      id,
      date: $('#res-date').val(),
      time: $('#res-time').val(),
      guests: $('#res-guests').val(),
      remark: $('#res-remark').val(),
      firstname: $('#res-firstname').val(),
      lastname: $('#res-lastname').val(),
      email: $('#res-email').val(),
      phone: $('#res-phone').val(),
      tables: $('#res-tables').val(),
    };

    $.post(acal_ajax.ajax_url, data, function (res) {
      alert(res.message);
      loadReservations();
      $('#reservation-form')[0].reset();
      $('#res-id').val(''); // Reset ID!
    }, 'json');
  });


  // Tabellenliste beim Laden automatisch füllen
  function loadTables() {
    $.post(acal_ajax.ajax_url, { action: 'read_tables' }, function (response) {
      const select = $('#res-tables');
      select.empty();
      response.forEach(function (table) {
        select.append(`<option value="${table.id}">${table.name} (${table.seats} Plätze)</option>`);
      });
    }, 'json');
  }

    // ----- Tischverwaltung (nur wenn Tabellenseite geladen) -----
  function loadTablesAdmin() {
    $.post(acal_ajax.ajax_url, { action: 'read_tables' }, function (tables) {
      const tbody = $('#tables-list tbody');
      tbody.empty();
      tables.forEach(t => {
        tbody.append(`<tr data-id="${t.id}">
          <td>${t.name}</td>
          <td>${t.location}</td>
          <td>${t.seats}</td>
          <td>
            <button class="edit-table button">Bearbeiten</button>
            <button class="delete-table button">Löschen</button>
          </td>
        </tr>`);
      });
    }, 'json');
  }

  $(document).on('click', '.edit-table', function () {
    const row = $(this).closest('tr');
    $('#table-id').val(row.data('id'));
    $('#table-name').val(row.find('td:eq(0)').text());
    $('#table-location').val(row.find('td:eq(1)').text());
    $('#table-seats').val(row.find('td:eq(2)').text());
  });

  $(document).on('click', '.delete-table', function () {
    if (!confirm('Tisch wirklich löschen?')) return;
    const id = $(this).closest('tr').data('id');
    $.post(acal_ajax.ajax_url, { action: 'delete_table', id }, loadTablesAdmin);
  });

  $('#table-form').on('submit', function (e) {
    e.preventDefault();
    const data = {
      action: $('#table-id').val() ? 'update_table' : 'create_table',
      id: $('#table-id').val(),
      name: $('#table-name').val(),
      location: $('#table-location').val(),
      seats: $('#table-seats').val(),
    };
    $.post(acal_ajax.ajax_url, data, function () {
      $('#table-form')[0].reset();
      loadTablesAdmin();
    });
  });

  // Nur wenn Tabellen-UI im DOM vorhanden
  if ($('#tables-list').length) loadTablesAdmin();


  // ----- Kundenverwaltung -----
  function loadCustomersAdmin() {
    $.post(acal_ajax.ajax_url, { action: 'read_customers' }, function (list) {
      const tbody = $('#customers-list tbody');
      tbody.empty();
      list.forEach(c => {
        tbody.append(`<tr data-id="${c.id}">
          <td>${c.first_name}</td>
          <td>${c.last_name}</td>
          <td>${c.email}</td>
          <td>${c.phone}</td>
          <td>
            <button class="edit-customer button">Bearbeiten</button>
            <button class="delete-customer button">Löschen</button>
          </td>
        </tr>`);
      });
    }, 'json');
  }

    $(document).on('click', '.edit-reservation', function () {
    const row = $(this).closest('tr');
    const cols = row.find('td');

    $('#res-id').val($(this).data('id'));
    $('#res-date').val($('#reservation-date').val());
    $('#res-time').val(cols.eq(0).text());

    const nameParts = cols.eq(1).text().split(' ');
    $('#res-firstname').val(nameParts[0]);
    $('#res-lastname').val(nameParts[1] || '');
    $('#res-email').val(cols.eq(2).text());
    $('#res-guests').val(cols.eq(3).text());
    $('#res-remark').val(cols.eq(5).text());
  });

    $(document).on('click', '.delete-reservation', function () {
    if (!confirm('Reservierung wirklich löschen?')) return;
    const id = $(this).data('id');

    $.post(acal_ajax.ajax_url, { action: 'delete_reservation', id }, function (res) {
      alert(res.message);
      loadReservations();
    }, 'json');
  });


  $(document).on('click', '.edit-customer', function () {
    const row = $(this).closest('tr');
    $('#customer-id').val(row.data('id'));
    $('#customer-firstname').val(row.find('td:eq(0)').text());
    $('#customer-lastname').val(row.find('td:eq(1)').text());
    $('#customer-email').val(row.find('td:eq(2)').text());
    $('#customer-phone').val(row.find('td:eq(3)').text());
  });

  $(document).on('click', '.delete-customer', function () {
    if (!confirm('Kunde wirklich löschen?')) return;
    const id = $(this).closest('tr').data('id');
    $.post(acal_ajax.ajax_url, { action: 'delete_customer', id }, loadCustomersAdmin);
  });

  $('#customer-form').on('submit', function (e) {
    e.preventDefault();
    const data = {
      action: $('#customer-id').val() ? 'update_customer' : 'create_customer',
      id: $('#customer-id').val(),
      firstname: $('#customer-firstname').val(),
      lastname: $('#customer-lastname').val(),
      email: $('#customer-email').val(),
      phone: $('#customer-phone').val(),
    };
    $.post(acal_ajax.ajax_url, data, function () {
      $('#customer-form')[0].reset();
      loadCustomersAdmin();
    });
  });

  if ($('#customers-list').length) loadCustomersAdmin();


  loadTables();
});
