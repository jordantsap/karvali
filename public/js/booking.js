// Ζωντανή τιμή/διαθεσιμότητα: ρωτά τον server, δεν αποφασίζει τίποτα μόνο του.
document.querySelectorAll('form[data-booking-form]').forEach(function (form) {
  var box = form.querySelector('[data-booking-quote]');
  var checkIn = form.querySelector('[name="check_in_date"]');
  var checkOut = form.querySelector('[name="check_out_date"]');
  var method = form.querySelector('[name="payment_method"]');
  var extras = form.querySelectorAll('[data-booking-extra]');
  if (!box || !checkIn || !checkOut) return;
  function update() {
    if (!checkIn.value || !checkOut.value) { box.textContent = ''; return; }
    var chosen = Array.prototype.filter.call(extras, function (el) { return el.checked; })
      .map(function (el) { return el.value; }).join(',');
    var url = form.dataset.quoteUrl + '?check_in_date=' + encodeURIComponent(checkIn.value)
      + '&check_out_date=' + encodeURIComponent(checkOut.value)
      + '&payment_method=' + encodeURIComponent(method ? method.value : 'cash_on_arrival')
      + (chosen ? '&extras=' + encodeURIComponent(chosen) : '');
    fetch(url, {headers: {'Accept': 'application/json'}})
      .then(function (r) { return r.json(); })
      .then(function (d) {
        box.textContent = d.available
          ? d.nights + ' νύχτες · Σύνολο ' + d.total_price + ' €'
            + (d.deposit_amount > 0 ? ' · Προκαταβολή ' + d.deposit_amount + ' €' : '')
          : (d.message || 'Οι ημερομηνίες δεν είναι διαθέσιμες.');
      })
      .catch(function () { box.textContent = ''; });
  }
  [checkIn, checkOut, method].forEach(function (el) { if (el) el.addEventListener('change', update); });
  Array.prototype.forEach.call(extras, function (el) { el.addEventListener('change', update); });
});

// Κλεισμένες ημερομηνίες: απλό ημερολόγιο 2 μηνών + απενεργοποίηση επιλογών.
document.querySelectorAll('form[data-booking-form][data-blocked-url]').forEach(function (form) {
  var cal = form.querySelector('[data-blocked-calendar]');
  var checkIn = form.querySelector('[name="check_in_date"]');
  var checkOut = form.querySelector('[name="check_out_date"]');
  fetch(form.dataset.blockedUrl, {headers: {'Accept': 'application/json'}})
    .then(function (r) { return r.json(); })
    .then(function (d) {
      var blocked = d.blocked || [];
      function inRange(date, start, end, inclStart, inclEnd) {
        return (inclStart ? date >= start : date > start) && (inclEnd ? date <= end : date < end);
      }
      [checkIn, checkOut].forEach(function (sel, idx) {
        if (!sel) return;
        Array.prototype.forEach.call(sel.options, function (opt) {
          if (!opt.value) return;
          var bad = blocked.some(function (b) {
            return idx === 0 ? inRange(opt.value, b.start, b.end, true, false)
                             : inRange(opt.value, b.start, b.end, false, false);
          });
          if (bad) { opt.disabled = true; opt.textContent += ' ✕'; }
        });
      });
      if (!cal) return;
      var html = '<strong>' + (form.dataset.bookedLabel || '') + '</strong>';
      var today = new Date(); today.setHours(0,0,0,0);
      for (var m = 0; m < 2; m++) {
        var first = new Date(today.getFullYear(), today.getMonth() + m, 1);
        var days = new Date(first.getFullYear(), first.getMonth() + 1, 0).getDate();
        html += '<div style="margin-top:10px"><em>' + first.toLocaleDateString(undefined, {month:'long', year:'numeric'}) + '</em><div>';
        for (var day = 1; day <= days; day++) {
          var dt = new Date(first.getFullYear(), first.getMonth(), day);
          var iso = dt.getFullYear() + '-' + String(dt.getMonth()+1).padStart(2,'0') + '-' + String(day).padStart(2,'0');
          var isBlocked = blocked.some(function (b) { return inRange(iso, b.start, b.end, true, false); });
          var style = 'display:inline-block;width:34px;text-align:center;padding:3px;margin:1px;border:1px solid #ddd;'
            + (isBlocked ? 'background:#f8d7da;color:#842029;text-decoration:line-through;' : '')
            + (dt < today ? 'opacity:.4;' : '');
          html += '<span style="' + style + '">' + day + '</span>';
        }
        html += '</div></div>';
      }
      cal.innerHTML = html;
    })
    .catch(function () {});
});
