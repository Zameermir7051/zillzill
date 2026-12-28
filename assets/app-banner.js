(function () {
  var KEY = 'zz_app_bar_dismissed_until';
  var bar = document.getElementById('zz-app-bar');
  if (!bar) return;

  try {
    var until = parseInt(localStorage.getItem(KEY) || '0', 10);
    if (until > Date.now()) {
      bar.hidden = true;
      return;
    }
  } catch (e) {}

  var closeBtn = bar.querySelector('[data-app-bar-close]');
  if (closeBtn) {
    closeBtn.addEventListener('click', function () {
      bar.hidden = true;
      try {
        var sevenDays = 7 * 24 * 60 * 60 * 1000;
        localStorage.setItem(KEY, String(Date.now() + sevenDays));
      } catch (e) {}
    });
  }
})();
