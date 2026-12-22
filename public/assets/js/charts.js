/* Responsive, theme-aware charts for the student and instructor dashboards. */
function chartPalette() {
  var css = getComputedStyle(document.body);
  function value(name) { return css.getPropertyValue('--chart-' + name).trim(); }
  return {
    text: value('text'), muted: value('muted'), grid: value('grid'),
    line: value('line'), fill: value('fill'), ring: value('ring'),
    good: value('good'), mid: value('mid'), low: value('low')
  };
}
function chartScore(value) {
  var n = Number(value);
  return Number.isFinite(n) ? Math.max(0, Math.min(100, n)) : 0;
}
function prepCanvas(cv) {
  var dpr = window.devicePixelRatio || 1;
  var w = Math.max(1, cv.clientWidth || cv.parentNode.clientWidth || 400);
  var h = Math.max(1, cv.clientHeight || 220);
  cv.width = Math.round(w * dpr); cv.height = Math.round(h * dpr);
  var g = cv.getContext('2d');
  g.setTransform(dpr, 0, 0, dpr, 0, 0);
  return { g: g, w: w, h: h };
}
function drawLine(cv, labels, data, xValues) {
  var palette = chartPalette(), p = prepCanvas(cv), g = p.g, W = p.w, H = p.h;
  var pad = { l: 36, r: 14, t: 16, b: 30 };
  var right = Math.max(pad.l + 1, W - pad.r), bottom = Math.max(pad.t + 1, H - pad.b);
  g.clearRect(0, 0, W, H);
  g.font = '11px Segoe UI, sans-serif'; g.textAlign = 'left';
  for (var v = 0; v <= 100; v += 25) {
    var y = bottom - v / 100 * (bottom - pad.t);
    g.strokeStyle = palette.grid; g.lineWidth = 1;
    g.beginPath(); g.moveTo(pad.l, y); g.lineTo(right, y); g.stroke();
    g.fillStyle = palette.muted; g.fillText(v, 3, y + 4);
  }
  if (!data.length) {
    g.textAlign = 'center'; g.fillText('No attempts recorded yet', (pad.l + right) / 2, (pad.t + bottom) / 2);
    return;
  }
  var useX = xValues.length === data.length && xValues.every(Number.isFinite);
  var minX = useX ? Math.min.apply(null, xValues) : 0;
  var maxX = useX ? Math.max.apply(null, xValues) : data.length - 1;
  var xs = data.map(function (_, i) {
    var x = useX ? xValues[i] : i;
    return maxX === minX ? (pad.l + right) / 2 : pad.l + (x - minX) / (maxX - minX) * (right - pad.l);
  });
  var ys = data.map(function (d) { return bottom - chartScore(d) / 100 * (bottom - pad.t); });
  if (data.length > 1) {
    var fill = g.createLinearGradient(0, pad.t, 0, bottom);
    fill.addColorStop(0, palette.fill); fill.addColorStop(1, 'rgba(0,0,0,0)');
    g.beginPath(); g.moveTo(xs[0], bottom);
    xs.forEach(function (x, i) { g.lineTo(x, ys[i]); });
    g.lineTo(xs[xs.length - 1], bottom); g.closePath(); g.fillStyle = fill; g.fill();
    g.beginPath(); g.moveTo(xs[0], ys[0]);
    xs.slice(1).forEach(function (x, i) { g.lineTo(x, ys[i + 1]); });
    g.strokeStyle = palette.line; g.lineWidth = 2.5; g.stroke();
  }
  xs.forEach(function (x, i) {
    g.beginPath(); g.arc(x, ys[i], 4, 0, Math.PI * 2);
    g.fillStyle = palette.line; g.fill(); g.strokeStyle = palette.text; g.lineWidth = 1.5; g.stroke();
  });
  // Draw only labels that fit, while retaining all values in the accessible label.
  g.font = '11px Segoe UI, sans-serif'; g.textAlign = 'center'; g.fillStyle = palette.muted;
  var lastEdge = -Infinity;
  xs.forEach(function (x, i) {
    var label = String(labels[i] || ''), width = g.measureText(label).width;
    var center = Math.max(width / 2 + 2, Math.min(W - width / 2 - 2, x));
    if (center - width / 2 >= lastEdge + 7) {
      g.fillText(label, center, H - 8); lastEdge = center + width / 2;
    }
  });
}
function wrapChartLabel(g, label, width) {
  var words = String(label).split(/\s+/), lines = [], line = '';
  words.forEach(function (word) {
    var next = line ? line + ' ' + word : word;
    if (line && g.measureText(next).width > width) { lines.push(line); line = word; }
    else line = next;
  });
  if (line) lines.push(line);
  return lines.length ? lines : [''];
}
function drawBar(cv, labels, data) {
  var palette = chartPalette();
  var width = Math.max(100, cv.clientWidth || cv.parentNode.clientWidth || 400);
  var measure = cv.getContext('2d'); measure.font = '12px Segoe UI, sans-serif';
  var rows = labels.map(function (label) { return wrapChartLabel(measure, label, width - 60); });
  var heights = rows.map(function (lines) { return lines.length * 15 + 23; });
  cv.style.height = Math.max(180, heights.reduce(function (a, b) { return a + b; }, 28)) + 'px';
  var p = prepCanvas(cv), g = p.g, W = p.w, H = p.h;
  g.clearRect(0, 0, W, H); g.font = '12px Segoe UI, sans-serif';
  if (!data.length) {
    g.fillStyle = palette.muted; g.textAlign = 'center'; g.fillText('No data yet', W / 2, H / 2); return;
  }
  var y = 5, trackWidth = Math.max(1, W - 10);
  rows.forEach(function (lines, i) {
    var value = chartScore(data[i]);
    g.textAlign = 'left'; g.fillStyle = palette.text;
    lines.forEach(function (line, j) { g.fillText(line, 5, y + 12 + j * 15); });
    g.textAlign = 'right'; g.fillStyle = palette.muted; g.fillText(value + '%', W - 5, y + 12);
    var barY = y + lines.length * 15 + 3;
    g.fillStyle = palette.ring; g.fillRect(5, barY, trackWidth, 8);
    g.fillStyle = value >= 75 ? palette.good : (value >= 50 ? palette.mid : palette.low);
    if (value > 0) g.fillRect(5, barY, trackWidth * value / 100, 8);
    y += heights[i];
  });
  g.textAlign = 'left'; g.fillStyle = palette.muted; g.font = '10px Segoe UI, sans-serif';
  g.fillText('0%', 5, Math.min(H - 3, y + 12));
  g.textAlign = 'right'; g.fillText('100%', W - 5, Math.min(H - 3, y + 12));
}
function drawDonut(cv, pct) {
  var palette = chartPalette(), p = prepCanvas(cv), g = p.g, W = p.w, H = p.h;
  var cx = W / 2, cy = H / 2, r = Math.max(1, Math.min(W, H) / 2 - 12);
  pct = chartScore(pct);
  g.clearRect(0, 0, W, H); g.lineWidth = 16; g.strokeStyle = palette.ring;
  g.beginPath(); g.arc(cx, cy, r, 0, Math.PI * 2); g.stroke();
  if (pct > 0) {
    g.strokeStyle = palette.line; g.lineCap = 'round';
    g.beginPath(); g.arc(cx, cy, r, -Math.PI / 2, -Math.PI / 2 + Math.PI * 2 * pct / 100); g.stroke();
  }
  g.fillStyle = palette.text; g.font = 'bold 26px Segoe UI, sans-serif'; g.textAlign = 'center';
  g.fillText(pct + '%', cx, cy + 2);
  g.fillStyle = palette.muted; g.font = '11px Segoe UI, sans-serif'; g.fillText('readiness', cx, cy + 20);
}
function drawAllCharts(root) {
  (root || document).querySelectorAll('canvas[data-chart]').forEach(function (cv) {
    var type = cv.getAttribute('data-chart'), labels = [], data = [], xValues = [];
    try {
      labels = JSON.parse(cv.getAttribute('data-labels') || '[]');
      data = JSON.parse(cv.getAttribute('data-data') || '[]');
      xValues = JSON.parse(cv.getAttribute('data-x') || '[]');
    } catch (e) { /* Invalid chart data leaves the empty state visible. */ }
    cv.setAttribute('role', 'img');
    cv.setAttribute('aria-label', type === 'donut'
      ? 'Readiness: ' + (cv.getAttribute('data-value') || '0') + '%'
      : 'Chart: ' + (labels.length ? labels.map(function (label, i) { return label + ': ' + data[i] + '%'; }).join(', ') : 'No data yet'));
    if (type === 'line') drawLine(cv, labels, data, xValues);
    else if (type === 'bar') drawBar(cv, labels, data);
    else if (type === 'donut') drawDonut(cv, Number(cv.getAttribute('data-value') || 0));
  });
}
document.addEventListener('DOMContentLoaded', function () { drawAllCharts(); });
var chartResizeFrame;
window.addEventListener('resize', function () {
  cancelAnimationFrame(chartResizeFrame);
  chartResizeFrame = requestAnimationFrame(function () { drawAllCharts(); });
});
