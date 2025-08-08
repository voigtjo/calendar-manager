jQuery(document).ready(function ($) {
  const isAdmin = $('.availability-admin').length > 0;
  if (!isAdmin) return;

  // 🧠 Merke geklickte Tage
  const clickedDates = new Set();

  // 🔁 Status toggeln (on click)
  $('.vk-day').on('click', function (e) {
    console.log('🖱 Klick erkannt');

    if ($(e.target).hasClass('day-note')) {
      console.log('⛔ Klick auf .day-note → kein Statuswechsel');
      return;
    }

    if ($(this).hasClass('vk-past')) {
      console.log('⛔ Klick auf .vk-past → kein Statuswechsel');
      return;
    }

    const el = $(this);
    const date = el.data('date');
    const statusTextEl = el.find('.status-text');
    const isRuhetag = statusTextEl.text().trim() === 'Ruhetag';

    if (!date) {
      console.log('⚠️ Kein Datum gefunden');
      return;
    }

    if (isRuhetag) {
      console.log('⛔ Ruhetag → Status nicht änderbar');
      return;
    }

    const current = statusTextEl.data('status') || (el.hasClass('vk-unavailable') ? 'closed' : 'available');
    const newStatus = current === 'closed' ? 'available' : 'closed';

    console.log(`📅 ${date}: Statuswechsel von '${current}' zu '${newStatus}'`);

    // Daten setzen
    statusTextEl
      .data('status', newStatus)
      .text(newStatus === 'closed' ? 'geschlossen' : 'offen');

    el.attr('data-new-status', newStatus);
    el.removeClass('vk-available vk-unavailable').addClass(newStatus === 'closed' ? 'vk-unavailable' : 'vk-available');

    // 📌 Geklickten Tag merken
    clickedDates.add(date);
  });

  // 🧠 Tagesdaten in versteckte Felder schreiben (vor dem Absenden)
  $('form').on('submit', function () {
    $('.hidden-day-inputs').remove(); // Vorherige löschen

    const container = $('<div class="hidden-day-inputs"></div>');

    $('.vk-day').each(function () {
      const el = $(this);
      const date = el.data('date');
      if (!date) return;

      const status = el.attr('data-new-status') || (el.hasClass('vk-unavailable') ? 'closed' : 'available');
      const note = el.find('.day-note').val() || '';

      container.append(`<input type="hidden" name="acal_days[${date}][status]" value="${status}">`);
      container.append(`<input type="hidden" name="acal_days[${date}][note]" value="${note}">`);

      // 📌 Nur wenn geklickt: clicked_days-Marker setzen
      if (clickedDates.has(date)) {
        container.append(`<input type="hidden" name="clicked_days[${date}]" value="1">`);
      }
    });

    $('#acal-hidden-fields').append(container);
  });

  // ✅ geladen
  console.log('ACAL script.js aktiv mit Formularspeicherung');

    // 🖊 Wenn eine Notiz verändert wurde, Tag merken
  $('.day-note').on('input', function () {
    const date = $(this).data('date');
    if (date) {
      clickedDates.add(date);
      console.log(`✏️ Notiz geändert für ${date}`);
    }
  });
});
