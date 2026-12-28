(function () {
  var KEY = 'zz_app_bar_dismissed_until';
  var bar = document.getElementById('zz-app-bar');
  if (bar) {
    var hidden = false;
    try {
      var until = parseInt(localStorage.getItem(KEY) || '0', 10);
      if (until > Date.now()) {
        bar.hidden = true;
        hidden = true;
      }
    } catch (e) {}

    if (!hidden) {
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
    }
  }

  // Category & subcategory horizontal slider controls (arrows + PC drag-to-scroll)
  var wraps = document.querySelectorAll('.cat-slider-wrap');
  wraps.forEach(function (wrap) {
    var track = wrap.querySelector('.cat-slider-track');
    if (!track || wrap.querySelector('.cat-slider-btn')) return;

    function makeBtn(dir, label, pathD) {
      var btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'cat-slider-btn ' + dir;
      btn.setAttribute('aria-label', label);
      btn.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="' + pathD + '"/></svg>';
      return btn;
    }

    var prevBtn = makeBtn('prev', 'Scroll categories left', 'M15 18l-6-6 6-6');
    var nextBtn = makeBtn('next', 'Scroll categories right', 'M9 6l6 6-6 6');
    wrap.appendChild(prevBtn);
    wrap.appendChild(nextBtn);

    function updateButtons() {
      var maxScroll = track.scrollWidth - track.clientWidth;
      if (maxScroll <= 4) {
        prevBtn.hidden = true;
        nextBtn.hidden = true;
        track.classList.remove('is-draggable');
        return;
      }
      track.classList.add('is-draggable');
      prevBtn.hidden = track.scrollLeft <= 4;
      nextBtn.hidden = track.scrollLeft >= maxScroll - 4;
    }

    function scrollByStep(dir) {
      var step = Math.max(240, Math.round(track.clientWidth * 0.75));
      track.scrollBy({ left: dir * step, behavior: 'smooth' });
    }

    prevBtn.addEventListener('click', function () { scrollByStep(-1); });
    nextBtn.addEventListener('click', function () { scrollByStep(1); });

    track.addEventListener('scroll', updateButtons, { passive: true });
    window.addEventListener('resize', updateButtons);
    if (window.ResizeObserver) {
      new ResizeObserver(updateButtons).observe(track);
    }

    // Desktop click-and-drag support
    var isDown = false;
    var startX = 0;
    var startLeft = 0;
    var dragged = false;

    track.addEventListener('mousedown', function (e) {
      if (e.button !== 0) return;
      if (track.scrollWidth <= track.clientWidth + 4) return;
      isDown = true;
      dragged = false;
      startX = e.pageX;
      startLeft = track.scrollLeft;
      track.classList.add('is-dragging');
    });

    window.addEventListener('mousemove', function (e) {
      if (!isDown) return;
      var dx = e.pageX - startX;
      if (Math.abs(dx) > 5) dragged = true;
      track.scrollLeft = startLeft - dx;
    });

    window.addEventListener('mouseup', function () {
      if (!isDown) return;
      isDown = false;
      track.classList.remove('is-dragging');
      if (dragged) {
        setTimeout(function () { dragged = false; }, 0);
      }
    });

    track.addEventListener('click', function (e) {
      if (dragged) {
        e.preventDefault();
        e.stopPropagation();
      }
    }, true);

    updateButtons();
  });

  // Checkout payment method note toggle
  var payRadios = document.querySelectorAll('[data-pay-method]');
  var payNote = document.getElementById('pay-note');
  if (payRadios.length && payNote) {
    function syncPayNote() {
      var checked = document.querySelector('[data-pay-method]:checked');
      payNote.hidden = !checked || checked.value === 'cod';
    }
    payRadios.forEach(function (r) { r.addEventListener('change', syncPayNote); });
    syncPayNote();
  }
})();
