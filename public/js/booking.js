// Ζωντανή τιμή/διαθεσιμότητα: ρωτά τον server, δεν αποφασίζει τίποτα μόνο του.
document.querySelectorAll('form[data-booking-form]').forEach(function (form) {
  var box = form.querySelector('[data-booking-quote]');
  var checkIn = form.querySelector('[name="check_in_date"]');
  var checkOut = form.querySelector('[name="check_out_date"]');
  var method = form.querySelector('[name="payment_method"]');
  if (!box || !checkIn || !checkOut) return;
  function update() {
    if (!checkIn.value || !checkOut.value) { box.textContent = ''; return; }
    var url = form.dataset.quoteUrl + '?check_in_date=' + encodeURIComponent(checkIn.value)
      + '&check_out_date=' + encodeURIComponent(checkOut.value)
      + '&payment_method=' + encodeURIComponent(method ? method.value : 'cash_on_arrival');
    fetch(url, {headers: {'Accept': 'application/json'}})
      .then(function (r) { return r.json(); })
      .then(function (d) {
        box.textContent = d.available
          ? d.nights + ' νύχτες · Σύνολο ' + d.total_price + ' €'
            + (d.deposit_amount > 0 ? ' · Προκαταβολή ' + d.deposit_amount + ' €' : '')
          : 'Οι ημερομηνίες δεν είναι διαθέσιμες.';
      })
      .catch(function () { box.textContent = ''; });
  }
  [checkIn, checkOut, method].forEach(function (el) { if (el) el.addEventListener('change', update); });
});
