(function () {
  'use strict';
  var form = document.getElementById('booking-form');
  if (!form) return;
  var feedback = document.getElementById('booking-feedback');
  var submitBtn = form.querySelector('.booking-submit');
  var service = document.getElementById('booking-service');
  var dateInput = document.getElementById('booking-date');
  var csrf = null;
  var sending = false;

  function iso(d) {
    return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
  }
  var today = new Date();
  dateInput.min = iso(today);

  function show(type, msg) {
    feedback.hidden = false;
    feedback.className = 'booking-feedback booking-feedback--' + type;
    feedback.textContent = msg;
  }
  function clearErrors() {
    feedback.hidden = true;
    form.querySelectorAll('.booking-field--invalid').forEach(function (f) { f.classList.remove('booking-field--invalid'); });
    form.querySelectorAll('.booking-field-error').forEach(function (e) { e.remove(); });
  }
  function fieldError(id, msg) {
    var el = document.getElementById(id);
    if (!el) return;
    var wrap = el.closest('.booking-field');
    wrap.classList.add('booking-field--invalid');
    var s = document.createElement('span');
    s.className = 'booking-field-error';
    s.textContent = msg;
    wrap.appendChild(s);
  }
  var fieldIds = { name: 'booking-name', whatsapp: 'booking-whatsapp', service_id: 'booking-service', date: 'booking-date', notes: 'booking-notes' };

  function getJSON(url) {
    return fetch(url, { credentials: 'same-origin' }).then(function (r) {
      if (!r.ok) throw new Error('http ' + r.status);
      return r.json();
    });
  }

  // Serviços vêm do MySQL; as opções estáticas do HTML ficam como reserva.
  getJSON('api/services.php').then(function (d) {
    if (!d.services || !d.services.length) return;
    service.innerHTML = '<option value="" selected disabled>Selecione</option>';
    d.services.forEach(function (s) {
      var o = document.createElement('option');
      o.value = s.id;
      o.textContent = s.name;
      service.appendChild(o);
    });
  }).catch(function () {});

  function loadCsrf() {
    return getJSON('api/csrf.php').then(function (d) { csrf = d.csrf; });
  }
  loadCsrf().catch(function () {});

  function validateClient() {
    var ok = true;
    var name = form.name.value.trim();
    var phone = form.whatsapp.value.replace(/\D/g, '');
    if (name.length < 2) { fieldError('booking-name', 'Informe seu nome.'); ok = false; }
    if (phone.length < 10) { fieldError('booking-whatsapp', 'Informe o WhatsApp com DDD.'); ok = false; }
    if (!service.value) { fieldError('booking-service', 'Selecione um serviço.'); ok = false; }
    if (!dateInput.value) { fieldError('booking-date', 'Escolha uma data.'); ok = false; }
    else {
      var d = new Date(dateInput.value + 'T00:00:00');
      if ([0, 1].indexOf(d.getDay()) !== -1) { fieldError('booking-date', 'Atendemos de terça a sábado.'); ok = false; }
    }
    return ok;
  }

  form.addEventListener('submit', function (ev) {
    ev.preventDefault();
    if (sending) return;
    clearErrors();
    if (!validateClient()) return;

    sending = true;
    submitBtn.disabled = true;
    var waWindow = window.open('', '_blank'); // abre já no clique, para não ser bloqueado

    function post() {
      return fetch('api/appointments.php', {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          csrf: csrf,
          name: form.name.value,
          whatsapp: form.whatsapp.value,
          service_id: service.value,
          date: dateInput.value,
          notes: form.notes.value,
          website: form.website.value
        })
      }).then(function (r) { return r.json().then(function (j) { return { status: r.status, body: j }; }); });
    }

    (csrf ? Promise.resolve() : loadCsrf()).then(post).then(function (res) {
      if (res.status === 201 && res.body.ok) {
        show('ok', res.body.message);
        if (res.body.whatsapp_url && waWindow) { waWindow.location = res.body.whatsapp_url; waWindow = null; }
        form.reset();
        loadCsrf().catch(function () {});
      } else if (res.status === 422 && res.body.fields) {
        Object.keys(res.body.fields).forEach(function (k) { if (fieldIds[k]) fieldError(fieldIds[k], res.body.fields[k]); });
        show('error', res.body.error || 'Revise os campos.');
      } else {
        show('error', res.body.error || 'Não foi possível enviar agora.');
        if (res.status === 403) loadCsrf().catch(function () {});
      }
    }).catch(function () {
      show('error', 'Falha de conexão. Verifique sua internet e tente novamente.');
    }).then(function () {
      if (waWindow) waWindow.close();
      sending = false;
      submitBtn.disabled = false;
    });
  });
})();
