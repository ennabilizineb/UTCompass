'use strict';
// UTCompass | Subsystem 3 | Passenger Check-in page script (Fetch API)
const form = document.getElementById('checkinForm');
const shuttleSel = document.getElementById('shuttle');
const codeInput = document.getElementById('passCode');
const resultBox = document.getElementById('result');
const verifyBtn = document.getElementById('verifyBtn');
const checkinBtn = document.getElementById('checkinBtn');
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

function passengerLines(p) {
  return p ? ['Name: ' + p.name, 'Matric: ' + p.matric_no, 'Pass: ' + p.pass_type + ', valid until ' + p.valid_to] : [];
}

function setBusy(busy) { verifyBtn.disabled = busy; checkinBtn.disabled = busy; }

async function getJson(res) {
  try { return await res.json(); } catch (e) { return { success: false, message: 'Unexpected server response.' }; }
}

function readCode(needShuttle) {
  const code = codeInput.value.trim().toUpperCase();
  if (!/^[A-Z0-9-]{3,30}$/.test(code)) {
    showResult('warning', 'Check your input', ['Enter a valid pass code (letters, numbers and dashes).']);
    return null;
  }
  if (needShuttle && !shuttleSel.value) {
    showResult('warning', 'Check your input', ['Select a shuttle.']);
    return null;
  }
  return code;
}

verifyBtn.addEventListener('click', async function () {
  const code = readCode(false);
  if (!code) return;
  setBusy(true);
  try {
    const res = await fetch('../api/reservations/verify_pass.php?pass_code=' + encodeURIComponent(code));
    const d = await getJson(res);
    showResult(d.success ? 'success' : 'danger', d.success ? 'Pass is valid' : 'Pass not valid',
               [d.message].concat(passengerLines(d.passenger)));
  } catch (e) {
    showResult('danger', 'Network error', ['Could not reach the server.']);
  } finally { setBusy(false); }
});

form.addEventListener('submit', async function (ev) {
  ev.preventDefault();
  const code = readCode(true);
  if (!code) return;
  setBusy(true);
  try {
    const res = await fetch('../api/reservations/checkin.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: new URLSearchParams({ csrf: csrfField.value, pass_code: code, shuttle_id: shuttleSel.value })
    });
    const d = await getJson(res);
    if (d.success) {
      showResult('success', 'Check-in successful', [d.message, 'Time: ' + d.time].concat(passengerLines(d.passenger)));
      codeInput.value = '';
    } else {
      showResult(res.status >= 500 ? 'danger' : 'warning', 'Check-in rejected', [d.message].concat(passengerLines(d.passenger)));
    }
  } catch (e) {
    showResult('danger', 'Network error', ['Could not reach the server.']);
  } finally { setBusy(false); }
});
