/* Restore and switch the theme consistently across page loads and history. */
(function () {
  var key = 'smu-theme';

  function savedTheme() {
    try { return localStorage.getItem(key) === 'light' ? 'light' : 'dark'; }
    catch (e) { return document.documentElement.dataset.theme || 'dark'; }
  }

  function apply(mode) {
    document.documentElement.dataset.theme = mode;
    document.body.classList.toggle('light', mode === 'light');
    var color = document.querySelector('meta[name="theme-color"]');
    if (color) color.content = mode === 'light' ? '#f0e3cf' : '#2b1403';
    var button = document.getElementById('theme-toggle');
    if (button) {
      button.textContent = mode === 'light' ? '🌙' : '☀️';
      button.setAttribute('aria-label', mode === 'light' ? 'Switch to dark theme' : 'Switch to light theme');
    }
    if (typeof drawAllCharts === 'function') {
      window.requestAnimationFrame(function () { drawAllCharts(); });
    }
  }

  document.addEventListener('DOMContentLoaded', function () {
    apply(document.documentElement.dataset.theme || savedTheme());
    var button = document.getElementById('theme-toggle');
    if (!button) return;
    button.addEventListener('click', function () {
      var next = document.documentElement.dataset.theme === 'light' ? 'dark' : 'light';
      try { localStorage.setItem(key, next); } catch (e) {}
      apply(next);
    });
  });

  // A restored page can have been opened before the theme changed.
  window.addEventListener('pageshow', function (event) {
    if (event.persisted) apply(savedTheme());
  });
  window.addEventListener('storage', function (event) {
    if (event.key === key || event.key === null) apply(savedTheme());
  });
})();
