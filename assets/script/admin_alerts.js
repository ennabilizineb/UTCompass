'use strict';
// UTCompass | Subsystem 3 | Manage alerts page script (Fetch API)
const form = document.getElementById('alertForm');
const typeSel = document.getElementById('alert_type');
const delayField = document.getElementById('delayField');
const resultBox = document.getElementById('result');
const postBtn = document.getElementById('postBtn');
const csrfField = document.getElementById('csrf');

function showResult(kind, title, lines) {
  resultBox.textContent = '';
  const card = document.createElement('div');
  card.className = 'uc-msg uc-msg--' + kind;
  const h = document.createElement('h2');
  h.textContent = title;
  card.appendChild(h);
  lines.filter(Boolean).forEach(function (t) {
    const p = document.createElement('p');
    p.textContent = t;                       // textContent: server text can never inject HTML
    card.appendChild(p);
  });
  resultBox.appendChild(card);
}

function clearErrors() {
  form.querySelectorAll('[data-error-for]').forEach(function (el) { el.textContent = ''; });
}

function showErrors(errors) {
  Object.keys(errors || {}).forEach(function (field) {
    const el = form.querySelector('[data-error-for="' + field + '"]');
    if (el) { el.textContent = errors[field]; }
  });
}

async function getJson(res) {
  try { return await res.json(); } catch (e) { return { success: false, message: 'Unexpected server response.' }; }
}

// The delay field only matters for "delay" alerts.
typeSel.addEventListener('change', function () { delayField.hidden = typeSel.value !== 'delay'; });

form.addEventListener('submit', async function (ev) {
  ev.preventDefault();
  clearErrors();
  postBtn.disabled = true;
  try {
    const body = new URLSearchParams({
      csrf: csrfField.value,
      alert_type: typeSel.value,
      severity: document.getElementById('severity').value,
      shuttle_id: document.getElementById('shuttle_id').value,
      delay_minutes: document.getElementById('delay_minutes').value,
      title: document.getElementById('title').value,
      message: document.getElementById('message').value
    });
    const res = await fetch('../api/reservations/alert_create.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: body
    });
    const d = await getJson(res);
    if (d.success) {
      showResult('success', 'Alert posted', ['Passengers can see it on the alert board now.']);
      setTimeout(function () { window.location.reload(); }, 900);
    } else {
      showErrors(d.errors);
      showResult(res.status >= 500 ? 'danger' : 'warning', 'Alert not posted', [d.message]);
    }
  } catch (e) {
    showResult('danger', 'Network error', ['Could not reach the server.']);
  } finally { postBtn.disabled = false; }
});

document.querySelectorAll('.js-resolve').forEach(function (btn) {
  btn.addEventListener('click', async function () {
    btn.disabled = true;
    try {
      const res = await fetch('../api/reservations/alert_resolve.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: new URLSearchParams({ csrf: csrfField.value, id: btn.dataset.id })
      });
      const d = await getJson(res);
      if (d.success) {
        showResult('success', 'Alert resolved', [d.message]);
        setTimeout(function () { window.location.reload(); }, 700);
      } else {
        showResult(res.status >= 500 ? 'danger' : 'warning', 'Could not resolve', [d.message]);
        btn.disabled = false;
      }
    } catch (e) {
      showResult('danger', 'Network error', ['Could not reach the server.']);
      btn.disabled = false;
    }
  });
});
