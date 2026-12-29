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
      var anyDisabled = document.querySelector('[data-pay-method][disabled]');
      payNote.hidden = (!checked || checked.value === 'cod') && !anyDisabled;
    }
    payRadios.forEach(function (r) { r.addEventListener('change', syncPayNote); });
    syncPayNote();
  }

  // Bag size change: immediately refresh qty max stock limit
  document.querySelectorAll('.bag-edit-form select[name="new_size"]').forEach(function (sel) {
    sel.addEventListener('change', function () {
      var form = sel.closest('.bag-edit-form');
      var qty = form ? form.querySelector('input[name="qty"]') : null;
      var opt = sel.options[sel.selectedIndex];
      if (!qty || !opt) return;
      var st = parseInt(opt.getAttribute('data-stock') || '0', 10);
      if (isNaN(st) || st < 0) st = 0;
      qty.max = String(st);
      var cur = parseInt(qty.value || '1', 10);
      if (st === 0) {
        qty.value = '0';
      } else if (isNaN(cur) || cur > st) {
        qty.value = String(st);
      } else if (cur < 1) {
        qty.value = '1';
      }
    });
  });

  // Phone validation (7–15 digits) on checkout & address book
  document.querySelectorAll('input[name="phone"]').forEach(function (phoneInp) {
    function checkPhone() {
      var raw = phoneInp.value.trim();
      if (!raw) {
        phoneInp.setCustomValidity('');
        return;
      }
      var allowed = /^[+0-9() -]{7,32}$/.test(raw);
      var digits = raw.replace(/\D/g, '');
      if (!allowed || digits.length < 7 || digits.length > 15) {
        phoneInp.setCustomValidity('Enter a valid phone number (7 to 15 digits).');
      } else {
        phoneInp.setCustomValidity('');
      }
    }
    phoneInp.addEventListener('input', checkPhone);
    phoneInp.addEventListener('blur', checkPhone);
    var form = phoneInp.closest('form');
    if (form) form.addEventListener('submit', checkPhone);
    checkPhone();
  });

  // Remember checked delivery PIN and carry it forward to checkout
  var PIN_KEY = 'zz_checked_pin';
  var pinPattern = /^[1-9][0-9]{5}$/;
  var pdpPinForm = document.querySelector('[data-pin-form]');
  if (pdpPinForm) {
    var pdpPinInp = pdpPinForm.querySelector('input[name="pin"]');
    pdpPinForm.addEventListener('submit', function () {
      var v = (pdpPinInp && pdpPinInp.value ? pdpPinInp.value : '').trim();
      if (pinPattern.test(v)) {
        try { localStorage.setItem(PIN_KEY, v); } catch (e) {}
      }
    });
    if (pdpPinInp && !pdpPinInp.value.trim()) {
      try {
        var savedPdp = localStorage.getItem(PIN_KEY) || '';
        if (pinPattern.test(savedPdp)) pdpPinInp.value = savedPdp;
      } catch (e) {}
    }
  }
  var chkPinInp = document.querySelector('[data-checkout-pin]');
  if (chkPinInp) {
    chkPinInp.addEventListener('input', function () {
      var v = chkPinInp.value.trim();
      if (pinPattern.test(v)) {
        try { localStorage.setItem(PIN_KEY, v); } catch (e) {}
      }
    });
    if (!chkPinInp.value.trim()) {
      try {
        var savedChk = localStorage.getItem(PIN_KEY) || '';
        if (pinPattern.test(savedChk)) {
          chkPinInp.value = savedChk;
          chkPinInp.dispatchEvent(new Event('input', { bubbles: true }));
        }
      } catch (e) {}
    }
  }
})();
