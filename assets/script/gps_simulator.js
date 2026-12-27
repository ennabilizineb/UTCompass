/* GPS Simulator page: drives a virtual bus and POSTs noisy points to the telemetry API. */
(() => {
  const $ = id => document.getElementById(id);
  const M_PER_DEG = 111320;
  // Approximate loop around UTM JB. Replace with real bus-stop coordinates later.
  // Actual UTM JB campus road loop waypoints (Lingkaran Ilmu area)
  const ROUTE = [
    [1.55890, 103.63560],
    [1.55965, 103.63610],
    [1.56045, 103.63670],
    [1.56110, 103.63735],
    [1.56145, 103.63810],
    [1.56130, 103.63895],
    [1.56085, 103.63985],
    [1.56025, 103.64070],
    [1.55965, 103.64135],
    [1.55895, 103.64145],
    [1.55820, 103.64110],
    [1.55755, 103.64045],
    [1.55715, 103.63955],
    [1.55720, 103.63855],
    [1.55760, 103.63755],
    [1.55815, 103.63665],
    [1.55860, 103.63600]
  ];
  const MAX_SHOWN = 80;

  const plot = new TrackPlot($('plot'));
  const routePts = ROUTE.map(([lat, lng]) => ({ lat, lng }));
  plot.setFit(routePts, { minSpanM: 200, pad: 40 });

  let timer = null;
  let seg = 1;
  let pos = { lat: ROUTE[0][0], lng: ROUTE[0][1] };
  let seq = 0;
  const counts = { sent: 0, ok: 0, rej: 0, err: 0 };
  const rawPts = [];      // {lat,lng,bad}
  const smoothedPts = []; // {lat,lng}

  const num = id => Number($(id).value) || 0;
  const rad = d => d * Math.PI / 180;
  const offset = (p, north, east) => ({
    lat: p.lat + north / M_PER_DEG,
    lng: p.lng + east / (M_PER_DEG * Math.cos(rad(p.lat))),
  });
  const jitter = m => (Math.random() * 2 - 1) * m;
  const fmt = n => Number(n).toFixed(5);

  function advanceTruth(seconds) {
    let remaining = (num('speed') / 3.6) * seconds;
    while (remaining > 0) {
      const [tLat, tLng] = ROUTE[seg];
      const n = (tLat - pos.lat) * M_PER_DEG;
      const e = (tLng - pos.lng) * M_PER_DEG * Math.cos(rad(pos.lat));
      const d = Math.hypot(n, e);
      if (d <= remaining) { pos = { lat: tLat, lng: tLng }; remaining -= d; seg = (seg + 1) % ROUTE.length; }
      else { pos = offset(pos, n / d * remaining, e / d * remaining); remaining = 0; }
    }
  }

  function basePayload(point) {
    return {
      lat: Number(point.lat.toFixed(6)),
      lng: Number(point.lng.toFixed(6)),
      speed_kmh: num('speed'),
      accuracy_m: num('accuracy'),
      recorded_at: new Date().toISOString(),
    };
  }

  function noisyPoint() {
    const n = num('noise');
    return offset(pos, jitter(n), jitter(n));
  }

  const REASONS = {
    speed_outlier: 'Position jumped too far, too fast for a bus',
    stale_or_duplicate: 'Timestamp is not newer than the last accepted point',
  };

  async function send(payload, { key = $('apiKey').value, kind = 'normal' } = {}) {
    const n = ++seq;
    counts.sent++;
    const headers = { 'Content-Type': 'application/json' };
    if (key) headers['X-API-KEY'] = key;

    let http = 0, label = '', tone = 'neutral', message = '';
    try {
      const res = await fetch($('apiUrl').value, { method: 'POST', headers, body: JSON.stringify(payload) });
      http = res.status;
      const body = await res.json().catch(() => ({}));
      if (http === 201) {
        counts.ok++; label = 'Accepted'; tone = 'ok';
        message = `Smoothed to ${fmt(body.smoothed.lat)}, ${fmt(body.smoothed.lng)}`;
        smoothedPts.push({ lat: body.smoothed.lat, lng: body.smoothed.lng });
      } else if (http === 200 && body.accepted === false) {
        counts.rej++; label = 'Rejected'; tone = 'warn';
        message = REASONS[body.reason] || body.reason;
      } else {
        counts.err++; label = 'Refused'; tone = 'bad';
        message = [body.error, ...(body.details || [])].filter(Boolean).join(': ') || `HTTP ${http}`;
      }
    } catch (err) {
      counts.err++; label = 'No response'; tone = 'bad';
      message = 'Could not reach the API. Check the URL and that Apache and MySQL are running in XAMPP.';
    }

    if (Number.isFinite(payload.lat) && Number.isFinite(payload.lng) && kind !== 'outside') {
      rawPts.push({ lat: payload.lat, lng: payload.lng, bad: tone !== 'ok' });
    }
    addLogRow(n, payload, http, label, tone, message);
    render();
  }

  function addLogRow(n, p, http, label, tone, message) {
    const body = $('logBody');
    if (body.querySelector('.empty')) body.innerHTML = '';
    const tr = document.createElement('tr');
    const cell = text => { const td = document.createElement('td'); td.textContent = text; tr.appendChild(td); return td; };
    cell(n);
    cell(new Date().toLocaleTimeString());
    cell(p.lat !== undefined ? `${fmt(p.lat)}, ${fmt(p.lng)}` : 'not sent');
    cell(http || '-');
    const badge = document.createElement('span');
    badge.className = `uc-badge uc-badge--${tone}`;
    badge.textContent = label;
    cell('').appendChild(badge);
    cell(message);
    body.prepend(tr);
    while (body.children.length > 100) body.lastChild.remove();
  }

  function render() {
    $('stSent').textContent = counts.sent;
    $('stOk').textContent = counts.ok;
    $('stRej').textContent = counts.rej;
    $('stErr').textContent = counts.err;
    while (rawPts.length > MAX_SHOWN) rawPts.shift();
    while (smoothedPts.length > MAX_SHOWN) smoothedPts.shift();
    plot.draw({
      emptyText: 'Press Start driving to see the route',
      lines: [
        { pts: [...routePts, routePts[0]], color: '--uc-truth', width: 2, dash: [6, 6] },
        { pts: smoothedPts, color: '--uc-ok', width: 3 },
      ],
      dots: rawPts.filter(p => !p.bad).map(p => ({ ...p, color: '--uc-raw', r: 3 })),
      crosses: rawPts.filter(p => p.bad).map(p => ({ ...p, color: '--uc-bad' })),
      marker: { lat: pos.lat, lng: pos.lng, color: '--uc-maroon' },
    });
  }

  function tick() {
    advanceTruth(num('interval') || 3);
    const p = noisyPoint();
    let kind = 'normal';
    let payload = basePayload(p);
    if (Math.random() * 100 < num('jumpPct')) {
      const j = offset(p, 400 + Math.random() * 500, 400 + Math.random() * 500);
      payload = basePayload(j);
      kind = 'jump';
    }
    send(payload, { kind });
  }

  function start() {
    if (timer) return;
    tick();
    timer = setInterval(tick, Math.max(1, num('interval')) * 1000);
    $('btnStart').disabled = true;
    $('btnStop').disabled = false;
    $('runState').textContent = 'Driving. Sending a point every ' + Math.max(1, num('interval')) + ' s';
    $('runState').classList.add('is-running');
  }

  function stop() {
    clearInterval(timer);
    timer = null;
    $('btnStart').disabled = false;
    $('btnStop').disabled = true;
    $('runState').textContent = 'Stopped';
    $('runState').classList.remove('is-running');
  }

  function sendTestCase() {
    const kind = $('testCase').value;
    const p = noisyPoint();
    let payload = basePayload(p);
    const opts = { kind };
    switch (kind) {
      case 'jump': payload = basePayload(offset(p, 450, 400)); break;
      case 'outside': payload.lat = 3.139; payload.lng = 101.686; break;
      case 'stale': payload.recorded_at = '2020-01-01T00:00:00Z'; break;
      case 'future': payload.recorded_at = new Date(Date.now() + 3600 * 1000).toISOString(); break;
      case 'accuracy': payload.accuracy_m = 500; break;
      case 'nolat': delete payload.lat; break;
      case 'nokey': opts.key = ''; break;
    }
    send(payload, opts);
  }

  $('btnStart').addEventListener('click', start);
  $('btnStop').addEventListener('click', stop);
  $('btnOnce').addEventListener('click', () => { advanceTruth(num('interval') || 3); send(basePayload(noisyPoint())); });
  $('btnTest').addEventListener('click', sendTestCase);
  $('btnClear').addEventListener('click', () => {
    $('logBody').innerHTML = '<tr><td colspan="6" class="empty">Nothing sent yet. Press Start driving or Send one point.</td></tr>';
    rawPts.length = 0; smoothedPts.length = 0;
    seq = 0;   // numbering restarts with the log
    Object.assign(counts, { sent: 0, ok: 0, rej: 0, err: 0 });
    render();
  });
  $('interval').addEventListener('change', () => { if (timer) { stop(); start(); } });

  render();
})();