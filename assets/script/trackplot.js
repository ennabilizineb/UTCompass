/**
 * TrackPlot: draws GPS tracks on a canvas (local metres, chart-paper grid, scale bar).
 * Shared by pages/gps_simulator.html and pages/telemetry_monitor.html.
 *
 * plot.setFit([{lat,lng}, ...], {minSpanM, pad})   // what the view must contain
 * plot.draw({ lines:[{pts,color,width,dash}], dots:[{lat,lng,color,r}],
 *             crosses:[{lat,lng,color}], marker:{lat,lng,color}, emptyText:'...' })
 * Colours are CSS variable names, e.g. '--uc-ok'.
 */
class TrackPlot {
  constructor(canvas) {
    this.c = canvas;
    this.ctx = canvas.getContext('2d');
    this.layers = {};
    this.fitPts = [];
    this.opts = { minSpanM: 80, pad: 36 };
    this.scale = 0;
    new ResizeObserver(() => { this.resize(); this.draw(this.layers); }).observe(canvas);
    this.resize();
    const redraw = () => { this.resize(); this.draw(this.layers); };
    window.addEventListener('load', redraw);
    requestAnimationFrame(redraw);
  }

  resize() {
    const r = this.c.getBoundingClientRect();
    const d = window.devicePixelRatio || 1;
    this.w = r.width;
    this.h = r.height;
    this.c.width = Math.round(r.width * d);
    this.c.height = Math.round(r.height * d);
    this.ctx.setTransform(d, 0, 0, d, 0, 0);
    this.computeFit();
  }

  setFit(pts, opts) {
    this.fitPts = pts || [];
    this.opts = Object.assign({ minSpanM: 80, pad: 36 }, opts || {});
    this.computeFit();
  }

  computeFit() {
    if (!this.fitPts.length || !this.w) { this.scale = 0; return; }
    const lats = this.fitPts.map(p => p.lat), lngs = this.fitPts.map(p => p.lng);
    const latMin = Math.min(...lats), latMax = Math.max(...lats);
    const lngMin = Math.min(...lngs), lngMax = Math.max(...lngs);
    this.cLat = (latMin + latMax) / 2;
    this.cLng = (lngMin + lngMax) / 2;
    this.kx = Math.cos(this.cLat * Math.PI / 180) * 111320;
    const spanX = Math.max((lngMax - lngMin) * this.kx, this.opts.minSpanM);
    const spanY = Math.max((latMax - latMin) * 111320, this.opts.minSpanM);
    const p = this.opts.pad;
    this.scale = Math.min((this.w - 2 * p) / spanX, (this.h - 2 * p) / spanY);   // px per metre
  }

  toPx(lat, lng, clamp = false) {
    let x = this.w / 2 + (lng - this.cLng) * this.kx * this.scale;
    let y = this.h / 2 - (lat - this.cLat) * 111320 * this.scale;
    if (clamp) {
      x = Math.min(Math.max(x, 8), this.w - 8);
      y = Math.min(Math.max(y, 8), this.h - 8);
    }
    return [x, y];
  }

  niceLength() {
    const nice = [10, 20, 50, 100, 200, 500, 1000, 2000];
    const target = (this.w * 0.2) / this.scale;
    let best = nice[0];
    for (const n of nice) if (n <= target) best = n;
    return best;
  }

  draw(layers) {
    this.layers = layers || {};
    const { ctx, w, h } = this;
    const css = n => getComputedStyle(document.documentElement).getPropertyValue(n).trim();
    ctx.clearRect(0, 0, w, h);
    ctx.font = "12px 'Archivo', system-ui, sans-serif";

    if (!this.scale) {
      ctx.fillStyle = css('--uc-muted');
      ctx.textAlign = 'center';
      ctx.fillText(this.layers.emptyText || 'Waiting for GPS points', w / 2, h / 2);
      return;
    }

    // chart-paper grid: one square = the scale bar length
    const len = this.niceLength();
    const step = len * this.scale;
    ctx.strokeStyle = css('--uc-line');
    ctx.lineWidth = 1;
    ctx.beginPath();
    for (let x = (w / 2) % step; x < w; x += step) { ctx.moveTo(Math.round(x) + .5, 0); ctx.lineTo(Math.round(x) + .5, h); }
    for (let y = (h / 2) % step; y < h; y += step) { ctx.moveTo(0, Math.round(y) + .5); ctx.lineTo(w, Math.round(y) + .5); }
    ctx.stroke();

    for (const l of this.layers.lines || []) {
      if (!l.pts || l.pts.length < 2) continue;
      ctx.strokeStyle = css(l.color);
      ctx.lineWidth = l.width || 2;
      ctx.lineJoin = 'round';
      ctx.setLineDash(l.dash || []);
      ctx.beginPath();
      l.pts.forEach((p, i) => { const [x, y] = this.toPx(p.lat, p.lng); i ? ctx.lineTo(x, y) : ctx.moveTo(x, y); });
      ctx.stroke();
    }
    ctx.setLineDash([]);

    for (const d of this.layers.dots || []) {
      const [x, y] = this.toPx(d.lat, d.lng, true);
      ctx.fillStyle = css(d.color);
      ctx.beginPath(); ctx.arc(x, y, d.r || 3, 0, Math.PI * 2); ctx.fill();
    }
    for (const c of this.layers.crosses || []) {
      const [x, y] = this.toPx(c.lat, c.lng, true);
      ctx.strokeStyle = css(c.color);
      ctx.lineWidth = 2.5;
      ctx.beginPath();
      ctx.moveTo(x - 5, y - 5); ctx.lineTo(x + 5, y + 5);
      ctx.moveTo(x + 5, y - 5); ctx.lineTo(x - 5, y + 5);
      ctx.stroke();
    }
    const m = this.layers.marker;
    if (m) {
      const [x, y] = this.toPx(m.lat, m.lng, true);
      ctx.fillStyle = css(m.color);
      ctx.strokeStyle = '#fff';
      ctx.lineWidth = 2.5;
      ctx.beginPath(); ctx.arc(x, y, 7, 0, Math.PI * 2); ctx.fill(); ctx.stroke();
    }

    // scale bar
    const bx = 14, by = h - 14;
    ctx.strokeStyle = css('--uc-ink');
    ctx.lineWidth = 2;
    ctx.beginPath();
    ctx.moveTo(bx, by - 4); ctx.lineTo(bx, by); ctx.lineTo(bx + step, by); ctx.lineTo(bx + step, by - 4);
    ctx.stroke();
    ctx.fillStyle = css('--uc-ink');
    ctx.textAlign = 'left';
    ctx.fillText(len >= 1000 ? (len / 1000) + ' km' : len + ' m', bx, by - 8);
  }
}


/* Shared page chrome: keep the nav pill of the current page highlighted.
   Works however the header was written: it matches by page file name, then by the page title/heading,
   and it also switches the pill the moment you click it. Safe to paste the same header into every page. */
(function markCurrentNav() {
  // If the script is loaded in <head> the header does not exist yet: wait for it.
  if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', markCurrentNav); return; }
  const links = [...document.querySelectorAll('.uc-nav a')].filter(a => !a.classList.contains('uc-brand'));
  if (!links.length) return;

  const norm = s => (s || '').toLowerCase().replace(/\s+/g, ' ').trim();
  const stem = href => (href || '').split(/[?#]/)[0].split('/').pop().replace(/\.[a-z0-9]+$/i, '').toLowerCase();

  function setCurrent(link) {
    links.forEach(a => {
      const on = a === link;
      a.classList.toggle('is-active', on);
      if (on) a.setAttribute('aria-current', 'page'); else a.removeAttribute('aria-current');
    });
  }

  function findCurrent() {
    const file = stem(location.pathname);
    let hit = file && links.find(a => stem(a.getAttribute('href')) === file);
    if (hit) return hit;
    const heading = norm(document.querySelector('h1')?.textContent);
    const title = norm(document.title);
    return links.find(a => {
      const text = norm(a.textContent);
      return text && (text === heading || title.startsWith(text));
    });
  }

  const apply = () => {
    const cur = findCurrent();
    if (cur) setCurrent(cur);
    console.info('[UTCompass] nav: current page =', cur ? cur.textContent.trim() : 'no match');
  };
  apply();
  window.addEventListener('pageshow', apply);                       // back/forward cache
  links.forEach(a => a.addEventListener('click', () => setCurrent(a)));
})();
