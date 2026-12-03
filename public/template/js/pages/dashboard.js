/* Grafik dashboard (Chart.js). Ganti data di bawah dengan data dari backend (mis. JSON dari Laravel). */
(function () {
  var months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
  var revenue = [3200, 4100, 2800, 5200, 4700, 3900, 5800, 4300, 3600, 5100, 4900, 6000];
  var days = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
  var clicks = [620, 480, 790, 540, 910, 430, 380];
  var uniques = [410, 320, 560, 360, 640, 290, 260];
  var charts = {};

  function css(name) {
    var el = document.createElement('span');
    el.style.color = 'var(' + name + ')';
    document.body.appendChild(el);
    var c = getComputedStyle(el).color;
    el.remove();
    return c;
  }
  function withAlpha(c, a) { return 'color-mix(in oklab, ' + c + ' ' + (a * 100) + '%, transparent)'; }

  function axis(extra) {
    return Object.assign({ grid: { display: false }, border: { display: false }, ticks: { color: '#888888', font: { size: 12 } } }, extra || {});
  }

  function drawOverview() {
    var el = document.getElementById('chart-overview'); if (!el) return;
    if (charts.overview) charts.overview.destroy();
    charts.overview = new Chart(el, {
      type: 'bar',
      data: { labels: months, datasets: [{ data: revenue, backgroundColor: css('--primary'), borderRadius: { topLeft: 4, topRight: 4 }, maxBarThickness: 40 }] },
      options: {
        responsive: true, maintainAspectRatio: false,
        plugins: { legend: { display: false }, tooltip: { callbacks: { label: function (c) { return ' $' + c.parsed.y.toLocaleString(); } } } },
        scales: { x: axis(), y: axis({ ticks: { color: '#888888', font: { size: 12 }, callback: function (v) { return '$' + v; } } }) }
      }
    });
  }

  function drawAnalytics() {
    var el = document.getElementById('chart-analytics'); if (!el) return;
    if (charts.analytics) charts.analytics.destroy();
    var p = css('--primary'), m = css('--muted-foreground');
    charts.analytics = new Chart(el, {
      type: 'line',
      data: {
        labels: days,
        datasets: [
          { label: 'Clicks', data: clicks, borderColor: p, backgroundColor: withAlpha(p, .15), fill: true, tension: .4, pointRadius: 0, borderWidth: 2 },
          { label: 'Uniques', data: uniques, borderColor: m, backgroundColor: withAlpha(m, .15), fill: true, tension: .4, pointRadius: 0, borderWidth: 2 }
        ]
      },
      options: {
        responsive: true, maintainAspectRatio: false, interaction: { mode: 'index', intersect: false },
        plugins: { legend: { display: false } },
        scales: { x: axis(), y: axis() }
      }
    });
  }

  drawOverview();
  document.addEventListener('tabchange', function (e) { if (e.detail === 'analytics') drawAnalytics(); else drawOverview(); });
  document.addEventListener('themechange', function () {
    drawOverview(); if (!document.querySelector('[data-tab-panel="analytics"]').hidden) drawAnalytics();
  });
})();
