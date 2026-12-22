(() => {
  'use strict';

  const STREAM_URL = '../../api/tracking/stream.php';
  const POLL_URL   = '../../api/tracking/telemetry.php';

  // Exact UTM JB campus bounds from config/config.php
  const CAMPUS_CENTER = [1.5596, 103.6381];
  const CAMPUS_BOUNDS = [[1.5400, 103.6100], [1.5800, 103.6700]];

  const map = L.map('campus-map', {
    center: CAMPUS_CENTER,
    zoom: 15,
    maxBounds: [[1.52, 103.59], [1.60, 103.69]],
  });

  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 19,
    attribution: '&copy; OpenStreetMap contributors',
  }).addTo(map);

  // Subtle dashed campus boundary matching config/config.php
  L.rectangle(CAMPUS_BOUNDS, {
    color: '#7b1f3a',
    weight: 1.5,
    dashArray: '6,6',
    fillOpacity: 0.03,
  }).addTo(map);

  const markers = new Map();
  let selectedVehicleId = null;
  let eventSource = null;
  let pollTimer = null;

  const elStatus     = document.getElementById('stream-status');
  const elStatusText = document.getElementById('stream-status-text');
  const elBusCount   = document.getElementById('bus-count');
  const elBusList    = document.getElementById('bus-list');
  const elLastUpdate = document.getElementById('last-update');
  const elError      = document.getElementById('error-banner');
  const btnFitAll    = document.getElementById('btn-fit-all');

  function setStatus(mode, text) {
    elStatus.className = mode === 'live' ? 'uc-runstate is-running' : 'uc-runstate';
    elStatusText.textContent = text;
  }

  function showError(msg) {
    if (!msg) {
      elError.style.display = 'none';
      elError.textContent = '';
      return;
    }
    elError.style.display = 'block';
    elError.textContent = msg;
  }

  function buildIcon(bus) {
    const heading = bus.heading_deg !== null ? Math.round(bus.heading_deg) : 0;
    const arrow = bus.heading_deg !== null
        ? `<span style="display:inline-block; transform:rotate(${heading}deg);">▲</span>`
        : '●';
    const bg = bus.stale ? '#d97706' : '#7a1638';
    return L.divIcon({
        className: '',
        html: `<div style="display:flex;align-items:center;justify-content:center;width:32px;height:32px;border-radius:50%;background:${bg};color:#fff;font-size:12px;font-weight:700;border:2px solid #fff;box-shadow:0 2px 8px rgba(15,23,42,0.28);" title="${bus.name} (${bus.plate_no})">${arrow}</div>`,
        iconSize: [32, 32],
        iconAnchor: [16, 16],
    });
  }

  function renderPopup(bus) {
    const status = bus.stale ? 'Quiet (stale)' : 'Live';
    const hdg = bus.heading_deg !== null ? `${Math.round(bus.heading_deg)}°` : '—';
    return `
      <strong>${bus.name}</strong> (${bus.plate_no})<br/>
      Status: <strong>${status}</strong> (${bus.age_seconds}s ago)<br/>
      Speed: ${Number(bus.speed_kmh).toFixed(1)} km/h | Heading: ${hdg}<br/>
      Coords: ${Number(bus.lat).toFixed(5)}, ${Number(bus.lng).toFixed(5)}
    `;
  }

  function updateUI(payload) {
    const buses = Array.isArray(payload.buses) ? payload.buses : [];
    const liveCount = buses.filter((b) => !b.stale).length;
    elBusCount.textContent = `${liveCount} of ${buses.length} live`;
    elLastUpdate.textContent = new Date().toLocaleTimeString();

    const seenIds = new Set();
    for (const bus of buses) {
      seenIds.add(bus.vehicle_id);
      const latlng = [bus.lat, bus.lng];

      if (markers.has(bus.vehicle_id)) {
        const m = markers.get(bus.vehicle_id);
        m.setLatLng(latlng);
        m.setIcon(buildIcon(bus));
        m.setPopupContent(renderPopup(bus));
      } else {
        const m = L.marker(latlng, { icon: buildIcon(bus) })
          .addTo(map)
          .bindPopup(renderPopup(bus));
        m.on('click', () => { selectedVehicleId = bus.vehicle_id; });
        markers.set(bus.vehicle_id, m);
      }
    }

    // Remove markers for vehicles no longer returned
    for (const [vid, m] of markers.entries()) {
      if (!seenIds.has(vid)) {
        map.removeLayer(m);
        markers.delete(vid);
      }
    }

    if (buses.length === 0) {
      elBusList.innerHTML = `<tr><td colspan="3" class="empty">No bus has reported yet. Start the GPS Simulator to stream live positions.</td></tr>`;
      return;
    }

    elBusList.innerHTML = buses.map((bus) => {
      const sel = bus.vehicle_id === selectedVehicleId ? 'is-selected' : '';
      const badgeCls = bus.stale ? 'uc-badge uc-badge--warn' : 'uc-badge uc-badge--ok';
      const badgeText = bus.stale ? 'Quiet' : 'Live';
      return `
        <tr class="${sel}" data-id="${bus.vehicle_id}" tabindex="0">
          <td><strong>${bus.name}</strong><br/><span style="color:var(--uc-muted);">${bus.plate_no}</span></td>
          <td>${Number(bus.speed_kmh).toFixed(1)} km/h</td>
          <td><span class="${badgeCls}">${badgeText}</span></td>
        </tr>
      `;
    }).join('');

    elBusList.querySelectorAll('tr[data-id]').forEach((row) => {
      row.addEventListener('click', () => {
        const vid = Number(row.dataset.id);
        selectedVehicleId = vid;
        const m = markers.get(vid);
        if (m) {
          map.panTo(m.getLatLng(), { animate: true });
          m.openPopup();
        }
      });
    });
  }

    // Remove markers for vehicles no longer returned
    for (const [vid, m] of markers.entries()) {
      if (!seenIds.has(vid)) {
        map.removeLayer(m);
        markers.delete(vid);
      }
    }

    if (buses.length === 0) {
      elBusList.innerHTML = `<p style="color:#64748b; font-size:0.9rem;">No bus has reported yet. Start the GPS Simulator to stream live positions.</p>`;
      return;
    }

    elBusList.innerHTML = buses.map((bus) => {
      const sel = bus.vehicle_id === selectedVehicleId ? 'selected' : '';
      const badgeColor = bus.stale ? '#b45309' : '#15803d';
      const badgeBg = bus.stale ? '#fef3c7' : '#dcfce7';
      const badgeText = bus.stale ? 'Quiet' : 'Live';
      return `
        <div class="bus-list-item ${sel}" data-vid="${bus.vehicle_id}" tabindex="0">
          <div style="display:flex; justify-content:space-between; align-items:center;">
            <strong>${bus.name}</strong>
            <span style="font-size:0.75rem; font-weight:700; padding:0.15rem 0.5rem; border-radius:999px; color:${badgeColor}; background:${badgeBg};">${badgeText}</span>
          </div>
          <div style="font-size:0.85rem; color:#475569; margin-top:0.2rem;">
            ${bus.plate_no} &middot; ${Number(bus.speed_kmh).toFixed(1)} km/h &middot; ${bus.age_seconds}s ago
          </div>
        </div>
      `;
    }).join('');

    elBusList.querySelectorAll('.bus-list-item').forEach((el) => {
      el.addEventListener('click', () => {
        const vid = Number(el.dataset.vid);
        selectedVehicleId = vid;
        const m = markers.get(vid);
        if (m) {
          map.panTo(m.getLatLng(), { animate: true });
          m.openPopup();
        }
      });
    });
  }

  function startFallbackPolling() {
    if (pollTimer) return;
    setStatus('fallback', 'Polling fallback (3s)');
    const poll = async () => {
      try {
        const res = await fetch(POLL_URL, { cache: 'no-store' });
        if (!res.ok) throw new Error(`HTTP ${res.status}`);
        const data = await res.json();
        showError(null);
        updateUI(data);
      } catch (err) {
        setStatus('offline', 'Offline');
        showError(`Could not reach telemetry API (${err.message}). Check Apache and MySQL in XAMPP.`);
      }
    };
    poll();
    pollTimer = setInterval(poll, 3000);
  }

  function stopFallbackPolling() {
    if (pollTimer) {
      clearInterval(pollTimer);
      pollTimer = null;
    }
  }

  function connectSSE() {
    if (!('EventSource' in window)) {
      startFallbackPolling();
      return;
    }

    eventSource = new EventSource(STREAM_URL);

    eventSource.addEventListener('open', () => {
      stopFallbackPolling();
      showError(null);
      setStatus('live', 'SSE Live');
    });

    eventSource.addEventListener('positions', (e) => {
      try {
        const data = JSON.parse(e.data);
        showError(null);
        setStatus('live', 'SSE Live');
        updateUI(data);
      } catch (err) {
        console.error('Invalid SSE payload:', err);
      }
    });

    eventSource.addEventListener('error', () => {
      // Browser EventSource retries automatically; switch to fallback polling if closed
      if (eventSource.readyState === EventSource.CLOSED) {
        startFallbackPolling();
      } else {
        setStatus('fallback', 'Reconnecting...');
      }
    });
  }

  btnFitAll.addEventListener('click', () => {
    if (markers.size === 0) {
      map.fitBounds(CAMPUS_BOUNDS);
      return;
    }
    const group = L.featureGroup(Array.from(markers.values()));
    map.fitBounds(group.getBounds().pad(0.25));
  });

  connectSSE();
})();