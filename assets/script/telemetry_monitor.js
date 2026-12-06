/* Telemetry Monitor page: polls the telemetry API and shows bus status, accept/reject counts and tracks. */
(() => {
  const $ = id => document.getElementById(id);
  const RECORD_LIMIT = 150;
  const plot = new TrackPlot($('plot'));

  let buses = [];
  let records = [];     // newest first
  let selected = null;  // vehicle_id
  let timer = null;

  const fmt = n => Number(n).toFixed(5);
  const timeOf = iso => new Date(iso).toLocaleTimeString();
  const REASONS = { speed_outlier: 'Rejected: jumped too far', stale_or_duplicate: 'Rejected: old timestamp' };

  function apiUrl(params = {}) {
    const u = new URL($('apiUrl').value, window.location.href);
    Object.entries(params).forEach(([k, v]) => u.searchParams.set(k, v));
    return u.toString();
  }

  async function getJson(url) {
    const res = await fetch(url, { cache: 'no-store' });
    if (!res.ok) throw new Error('HTTP ' + res.status);
    return res.json();
  }

  async function refresh() {
    try {
      const [latest, recent] = await Promise.all([
        getJson(apiUrl()),
        getJson(apiUrl({ view: 'recent', limit: RECORD_LIMIT })),
      ]);
      buses = latest.buses || [];
      records = recent.records || [];
      if (selected === null || !buses.some(b => b.vehicle_id === selected)) {
        selected = buses.length ? buses[0].vehicle_id : null;
      }
      $('error').hidden = true;
      render();
    } catch (err) {
      $('error').hidden = false;
      $('error').textContent = 'Could not load telemetry from ' + $('apiUrl').value +
        '. Check that Apache and MySQL are running in XAMPP and that the URL is correct. (' + err.message + ')';
    }
  }

  function td(tr, text) { const c = document.createElement('td'); c.textContent = text; tr.appendChild(c); return c; }
  function badge(text, tone) {
    const s = document.createElement('span');
    s.className = 'uc-badge uc-badge--' + tone;
    s.textContent = text;
    return s;
  }
  function emptyRow(cols, text) {
    const tr = document.createElement('tr');
    const c = td(tr, text);
    c.colSpan = cols; c.className = 'empty';
    return tr;
  }

  function render() {
    renderStats();
    renderBuses();
    renderRecords();
    renderPlot();
  }

  function renderStats() {
    const live = buses.filter(b => !b.stale).length;
    const ok = records.filter(r => r.status === 'accepted').length;
    const bad = records.length - ok;
    $('stLive').textContent = `${live} of ${buses.length}`;
    $('stStale').textContent = buses.length - live;
    $('stOk').textContent = ok;
    $('stBad').textContent = bad;
    $('stRate').textContent = records.length ? Math.round(bad / records.length * 100) + '%' : '0%';
  }

  function renderBuses() {
    const body = $('busBody');
    body.replaceChildren();
    if (!buses.length) {
      body.appendChild(emptyRow(5, 'No bus has reported yet. Open the GPS Simulator and press Start driving.'));
      return;
    }
    for (const b of buses) {
      const tr = document.createElement('tr');
      tr.dataset.id = b.vehicle_id;
      tr.tabIndex = 0;
      if (b.vehicle_id === selected) tr.classList.add('is-selected');
      td(tr, `${b.name} (${b.plate_no})`);
      td(tr, `${fmt(b.lat)}, ${fmt(b.lng)}`);
      td(tr, b.speed_kmh !== null ? b.speed_kmh.toFixed(0) : '-');
      td(tr, b.age_seconds < 60 ? `${b.age_seconds} s ago` : timeOf(b.recorded_at));
      td(tr, '').appendChild(b.stale ? badge('Quiet', 'warn') : badge('Live', 'ok'));
      const pick = () => { selected = b.vehicle_id; render(); };
      tr.addEventListener('click', pick);
      tr.addEventListener('keydown', e => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); pick(); } });
      body.appendChild(tr);
    }
  }

  function renderRecords() {
    const filter = document.querySelector('input[name="flt"]:checked').value;
    const body = $('recBody');
    body.replaceChildren();
    const rows = records.filter(r => filter === 'all' || r.status === filter).slice(0, 60);
    if (!rows.length) {
      body.appendChild(emptyRow(6, records.length ? 'No records match this filter.' : 'No GPS records yet.'));
      return;
    }
    for (const r of rows) {
      const tr = document.createElement('tr');
      td(tr, timeOf(r.recorded_at));
      td(tr, r.name);
      td(tr, `${fmt(r.lat)}, ${fmt(r.lng)}`);
      td(tr, r.smoothed_lat !== null ? `${fmt(r.smoothed_lat)}, ${fmt(r.smoothed_lng)}` : '-');
      td(tr, r.speed_kmh !== null ? r.speed_kmh.toFixed(0) : '-');
      td(tr, '').appendChild(r.status === 'accepted'
        ? badge('Accepted', 'ok')
        : badge(REASONS[r.reject_reason] || 'Rejected', 'bad'));
      body.appendChild(tr);
    }
  }

  function renderPlot() {
    const bus = buses.find(b => b.vehicle_id === selected);
    $('plotTitle').textContent = bus ? `${bus.name} (${bus.plate_no})` : '';
    const recs = records.filter(r => r.vehicle_id === selected).reverse(); // oldest first
    const accepted = recs.filter(r => r.status === 'accepted');
    const smoothed = accepted.filter(r => r.smoothed_lat !== null).map(r => ({ lat: r.smoothed_lat, lng: r.smoothed_lng }));

    const fit = [...accepted.map(r => ({ lat: r.lat, lng: r.lng })), ...smoothed];
    if (!fit.length && bus) fit.push({ lat: bus.lat, lng: bus.lng });
    plot.setFit(fit, { minSpanM: 120, pad: 40 });

    plot.draw({
      emptyText: 'No track yet for this bus',
      lines: [{ pts: smoothed, color: '--uc-ok', width: 3 }],
      dots: accepted.map(r => ({ lat: r.lat, lng: r.lng, color: '--uc-raw', r: 3 })),
      crosses: recs.filter(r => r.status === 'rejected').map(r => ({ lat: r.lat, lng: r.lng, color: '--uc-bad' })),
      marker: bus ? { lat: bus.lat, lng: bus.lng, color: '--uc-maroon' } : null,
    });
  }

  function schedule() {
    clearInterval(timer);
    const ms = Number($('every').value);
    if (ms > 0) timer = setInterval(refresh, ms);
  }

  $('btnNow').addEventListener('click', refresh);
  $('every').addEventListener('change', schedule);
  $('apiUrl').addEventListener('change', refresh);
  document.querySelectorAll('input[name="flt"]').forEach(i => i.addEventListener('change', renderRecords));

  refresh();
  schedule();
})();