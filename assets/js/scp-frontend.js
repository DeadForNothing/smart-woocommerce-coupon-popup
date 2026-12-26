/* Smart Coupon Popup - Frontend Controller */
(function () {
  'use strict';

  var STORAGE_PREFIX = 'scp_state_';

  function toPersianDigits(val) {
    var map = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
    return String(val).replace(/\d/g, function (d) {
      return map[Number(d)];
    });
  }

  function isValidEmail(email) {
    return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(String(email || '').trim());
  }

  function normalizeDigits(str) {
    return String(str || '')
      .replace(/[۰-۹]/g, function (d) { return String('۰۱۲۳۴۵۶۷۸۹'.indexOf(d)); })
      .replace(/[٠-٩]/g, function (d) { return String('٠١٢٣٤٥٦٧٨٩'.indexOf(d)); });
  }

  function isValidPhone(phone) {
    var clean = normalizeDigits(phone).replace(/[\s\-()]/g, '');
    return /^(?:09\d{9}|\+?[1-9]\d{7,14})$/.test(clean);
  }

  function formatNumber(val, config) {
    if (config && config.isPersian) {
      return toPersianDigits(val);
    }
    return String(val);
  }

  function getPercentSymbol(config) {
    if (config && config.strings && config.strings.percentSymbol) {
      return config.strings.percentSymbol;
    }
    return config && config.isPersian ? '٪' : '%';
  }

  function formatPercentBadge(val, config) {
    var suffix = (config && config.strings && config.strings.discountSuffix) || 'OFF';
    return formatNumber(val, config) + getPercentSymbol(config) + ' ' + suffix;
  }

  function setCookie(name, value, days) {
    var expires = '';
    if (days > 0) {
      var date = new Date();
      date.setTime(date.getTime() + days * 86400000);
      expires = '; expires=' + date.toUTCString();
    }
    var secure = window.location && window.location.protocol === 'https:' ? '; Secure' : '';
    document.cookie = name + '=' + encodeURIComponent(value) + expires + '; path=/; SameSite=Lax' + secure;
  }

  function getCookie(name) {
    var prefix = name + '=';
    var parts = document.cookie.split(';');
    for (var i = 0; i < parts.length; i++) {
      var item = parts[i].trim();
      if (item.indexOf(prefix) === 0) {
        return decodeURIComponent(item.substring(prefix.length));
      }
    }
    return '';
  }

  function getVisitorId(config) {
    if (config && config.visitorToken) {
      try { localStorage.setItem(STORAGE_PREFIX + 'visitor_token', config.visitorToken); } catch (e) {}
      return config.visitorToken;
    }
    try {
      var stored = localStorage.getItem(STORAGE_PREFIX + 'visitor_token');
      if (stored && /^[a-f0-9]{32,64}$/.test(stored)) {
        return stored;
      }
      var arr = new Uint8Array(16);
      if (window.crypto && window.crypto.getRandomValues) {
        window.crypto.getRandomValues(arr);
      } else {
        for (var i = 0; i < arr.length; i++) arr[i] = Math.floor(Math.random() * 256);
      }
      var generated = Array.prototype.map.call(arr, function (b) {
        return ('0' + b.toString(16)).slice(-2);
      }).join('');
      localStorage.setItem(STORAGE_PREFIX + 'visitor_token', generated);
      return generated;
    } catch (e) {
      return '';
    }
  }

  function getClientLastDisplayedAt(config) {
    var resetAt = Number(config.displayResetAt || 0);
    var serverTs = Number(config.lastDisplayedAt || 0);
    if (serverTs > 0 && serverTs < resetAt) {
      serverTs = 0;
    }
    var localTs = 0;
    var key = config.applyCooldownAllPages
      ? STORAGE_PREFIX + 'last_display_global'
      : STORAGE_PREFIX + 'last_display_' + (config.pageKey || 'default');

    try {
      var raw = localStorage.getItem(key);
      if (raw) {
        var parsed = Number(raw);
        if (parsed > 0 && parsed >= resetAt) {
          localTs = parsed;
        } else if (parsed > 0 && parsed < resetAt) {
          localStorage.removeItem(key);
        }
      }
    } catch (e) {}

    var cookieTs = 0;
    if (config.applyCooldownAllPages) {
      var c = Number(getCookie('scp_last_displayed') || 0);
      if (c > 0 && c >= resetAt) {
        cookieTs = c;
      }
    }

    return Math.max(serverTs, localTs, cookieTs);
  }

  function setClientLastDisplayedAt(config, tsSeconds) {
    var key = config.applyCooldownAllPages
      ? STORAGE_PREFIX + 'last_display_global'
      : STORAGE_PREFIX + 'last_display_' + (config.pageKey || 'default');
    try {
      localStorage.setItem(key, String(tsSeconds));
    } catch (e) {}
    if (config.applyCooldownAllPages) {
      setCookie('scp_last_displayed', String(tsSeconds), 365);
    }
    config.lastDisplayedAt = tsSeconds;
  }

  function isClientInCooldown(config) {
    if ((config.frequency || 'cooldown_hours') !== 'cooldown_hours') {
      return false;
    }
    var hours = Number(config.cooldownHours || 0);
    if (hours <= 0) {
      return false;
    }
    if (config.inCooldown) {
      return true;
    }
    var lastTs = getClientLastDisplayedAt(config);
    if (lastTs <= 0) {
      return false;
    }
    var nowSec = Math.floor(Date.now() / 1000);
    return (nowSec - lastTs) < (hours * 3600);
  }

  function trapFocus(modal, onClose) {
    var selector = 'button:not([disabled]), [href], input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';
    var focusable = Array.prototype.slice.call(modal.querySelectorAll(selector)).filter(function (el) {
      return el.offsetParent !== null;
    });
    if (!focusable.length) {
      return function () {};
    }
    var first = focusable[0];
    var last = focusable[focusable.length - 1];

    function onKeydown(e) {
      if (e.key === 'Escape') {
        e.preventDefault();
        onClose();
        return;
      }
      if (e.key !== 'Tab') {
        return;
      }
      var currentFocusable = Array.prototype.slice.call(modal.querySelectorAll(selector)).filter(function (el) {
        return el.offsetParent !== null;
      });
      if (!currentFocusable.length) {
        return;
      }
      first = currentFocusable[0];
      last = currentFocusable[currentFocusable.length - 1];

      if (e.shiftKey && document.activeElement === first) {
        e.preventDefault();
        last.focus();
      } else if (!e.shiftKey && document.activeElement === last) {
        e.preventDefault();
        first.focus();
      }
    }

    modal.addEventListener('keydown', onKeydown);
    setTimeout(function () {
      var firstInput = modal.querySelector('input:not([disabled])');
      if (firstInput && firstInput.offsetParent !== null) {
        firstInput.focus();
      } else {
        first.focus();
      }
    }, 30);

    return function () {
      modal.removeEventListener('keydown', onKeydown);
    };
  }

  function buildWheelSvg(svgEl, slices, config) {
    if (!svgEl || !slices || !slices.length) {
      return;
    }
    while (svgEl.firstChild) {
      svgEl.removeChild(svgEl.firstChild);
    }

    var palette = [
      { bg: '#1F4E5F', fg: '#FFFFFF' },
      { bg: '#F3ECE0', fg: '#18181B' },
      { bg: '#8C2D19', fg: '#FFFFFF' },
      { bg: '#E8A838', fg: '#141518' },
      { bg: '#2C3E50', fg: '#FFFFFF' },
      { bg: '#FAF3E6', fg: '#18181B' }
    ];

    var count = slices.length;
    var cx = 160;
    var cy = 160;
    var r = 156;
    var anglePerSlice = 360 / count;
    var ns = 'http://www.w3.org/2000/svg';

    for (var i = 0; i < count; i++) {
      var startDeg = -90 + i * anglePerSlice - anglePerSlice / 2;
      var endDeg = startDeg + anglePerSlice;
      var startRad = (startDeg * Math.PI) / 180;
      var endRad = (endDeg * Math.PI) / 180;

      var x1 = cx + r * Math.cos(startRad);
      var y1 = cy + r * Math.sin(startRad);
      var x2 = cx + r * Math.cos(endRad);
      var y2 = cy + r * Math.sin(endRad);
      var largeArc = anglePerSlice > 180 ? 1 : 0;

      var pathData = [
        'M', cx, cy,
        'L', x1.toFixed(2), y1.toFixed(2),
        'A', r, r, 0, largeArc, 1, x2.toFixed(2), y2.toFixed(2),
        'Z'
      ].join(' ');

      var colorSet = palette[i % palette.length];
      if (i === count - 1 && i % palette.length === 0) {
        colorSet = palette[2];
      }

      var path = document.createElementNS(ns, 'path');
      path.setAttribute('d', pathData);
      path.setAttribute('fill', colorSet.bg);
      path.setAttribute('stroke', '#18181B');
      path.setAttribute('stroke-width', '1.5');
      path.setAttribute('data-slice-index', String(i));
      svgEl.appendChild(path);

      var midDeg = -90 + i * anglePerSlice;
      var midRad = (midDeg * Math.PI) / 180;
      var textR = r * 0.66;
      var tx = cx + textR * Math.cos(midRad);
      var ty = cy + textR * Math.sin(midRad);

      var text = document.createElementNS(ns, 'text');
      text.setAttribute('x', tx.toFixed(2));
      text.setAttribute('y', ty.toFixed(2));
      text.setAttribute('fill', colorSet.fg);
      text.setAttribute('font-size', count > 8 ? '14' : '17');
      text.setAttribute('font-weight', '800');
      text.setAttribute('text-anchor', 'middle');
      text.setAttribute('dominant-baseline', 'central');
      text.setAttribute('transform', 'rotate(' + (midDeg + 90).toFixed(1) + ' ' + tx.toFixed(2) + ' ' + ty.toFixed(2) + ')');
      text.setAttribute('data-slice-label', String(i));
      text.textContent = formatNumber(slices[i], config) + getPercentSymbol(config);
      svgEl.appendChild(text);
    }
  }

  function createPopupController(modalEl, config) {
    if (!modalEl || modalEl.dataset.scpInitialized === '1') {
      return null;
    }
    modalEl.dataset.scpInitialized = '1';

    var formEl = modalEl.querySelector('[data-scp-form]');
    var errorEl = modalEl.querySelector('[data-scp-error]');
    var submitBtn = modalEl.querySelector('[data-scp-submit]');
    var spinnerEl = modalEl.querySelector('.scp-btn-spinner');
    var resultEl = modalEl.querySelector('[data-scp-result]');
    var couponCodeEl = modalEl.querySelector('[data-scp-coupon-code]');
    var couponMsgEl = modalEl.querySelector('[data-scp-coupon-msg]');
    var expiryNoteEl = modalEl.querySelector('[data-scp-expiry-note]');
    var copyBtn = modalEl.querySelector('[data-scp-copy]');
    var copyFeedbackEl = modalEl.querySelector('[data-scp-copy-feedback]');
    var liveRegion = modalEl.querySelector('.scp-sr-live');

    var activeTriggerSource = 'auto';
    var previousActiveEl = null;
    var releaseFocusTrap = null;
    var isClaiming = false;
    var hasCompletedClaim = false;
    var hasRecordedDisplayThisOpen = false;
    var selectedPickIndex = 1;
    var selectedEnvelopeIndex = 1;
    var puzzleSolved = false;
    var currentWheelRotation = 0;
    var stageStatusEl = modalEl.querySelector('[data-scp-stage-status]');

    var design = modalEl.getAttribute('data-scp-design') || config.design || 'lucky_wheel';
    var wheelSvg = modalEl.querySelector('.scp-wheel-svg');
    var wheelSlices = Array.isArray(config.wheelSlices) && config.wheelSlices.length ? config.wheelSlices.slice() : [5, 10, 15, 20, 25];

    if (design === 'lucky_wheel' && wheelSvg) {
      buildWheelSvg(wheelSvg, wheelSlices, config);
    }

    // Scratch card canvas state.
    var scratchCanvas = modalEl.querySelector('.scp-scratch-canvas');
    var scratchLock = modalEl.querySelector('[data-scp-scratch-lock]');
    var scratchAutoBtn = modalEl.querySelector('[data-scp-scratch-auto]');
    var scratchUnlocked = false;
    var scratchCompleted = false;
    var pendingScratchResult = null;

    function initScratchCanvas() {
      if (!scratchCanvas) {
        return;
      }
      var ctx = scratchCanvas.getContext('2d');
      if (!ctx) {
        return;
      }
      scratchCanvas.classList.remove('is-cleared');
      ctx.globalCompositeOperation = 'source-over';
      ctx.fillStyle = '#C9A24D';
      ctx.fillRect(0, 0, scratchCanvas.width, scratchCanvas.height);

      // Subtle diagonal hatching texture for scratch foil identity.
      ctx.strokeStyle = 'rgba(255, 255, 255, 0.28)';
      ctx.lineWidth = 2;
      for (var x = -170; x < scratchCanvas.width + 170; x += 18) {
        ctx.beginPath();
        ctx.moveTo(x, 0);
        ctx.lineTo(x + 170, scratchCanvas.height);
        ctx.stroke();
      }

      ctx.fillStyle = '#18181B';
      ctx.font = '700 15px Tahoma, sans-serif';
      ctx.textAlign = 'center';
      ctx.textBaseline = 'middle';
      ctx.fillText((config.strings && config.strings.scratchHint) || 'Scratch here', scratchCanvas.width / 2, scratchCanvas.height / 2);

      if (!config.requireEmail) {
        scratchUnlocked = true;
        if (scratchLock) scratchLock.hidden = true;
        if (scratchAutoBtn) scratchAutoBtn.hidden = false;
      } else {
        scratchUnlocked = false;
        if (scratchLock) scratchLock.hidden = false;
        if (scratchAutoBtn) scratchAutoBtn.hidden = true;
      }
    }

    if (design === 'scratch_card') {
      initScratchCanvas();
    }

    function announce(msg) {
      if (!liveRegion) return;
      liveRegion.textContent = '';
      requestAnimationFrame(function () {
        liveRegion.textContent = msg;
      });
    }

    function showError(msg) {
      if (!errorEl) return;
      errorEl.textContent = msg;
      errorEl.hidden = false;
      announce(msg);
    }

    function clearError() {
      if (!errorEl) return;
      errorEl.textContent = '';
      errorEl.hidden = true;
    }

    function showStageStatus(msg) {
      if (!stageStatusEl || !msg) return;
      stageStatusEl.textContent = msg;
      stageStatusEl.hidden = false;
    }

    function clearStageStatus() {
      if (!stageStatusEl) return;
      stageStatusEl.textContent = '';
      stageStatusEl.hidden = true;
    }

    function setLoading(loading) {
      isClaiming = loading;
      if (submitBtn) {
        submitBtn.disabled = loading;
      }
      if (spinnerEl) {
        spinnerEl.hidden = !loading;
      }
      if (loading && config.strings && config.strings.loading) {
        showStageStatus(config.strings.loading);
      } else if (!loading) {
        clearStageStatus();
      }
    }

    function trackEvent(eventName) {
      if (config.isPreview || !config.trackStats) {
        return;
      }
      var payload = {
        event: eventName,
        design: design,
        visitor_token: getVisitorId(config)
      };
      if (config.restUrl) {
        fetch(config.restUrl + 'event', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-WP-Nonce': config.restNonce || ''
          },
          body: JSON.stringify(payload),
          keepalive: true
        }).catch(function () {});
      }
    }

    function recordDisplayVisible() {
      if (config.isPreview || hasRecordedDisplayThisOpen) {
        return;
      }
      hasRecordedDisplayThisOpen = true;
      var nowSec = Math.floor(Date.now() / 1000);
      var visitorToken = getVisitorId(config);
      setClientLastDisplayedAt(config, nowSec);
      config.inCooldown = true;

      var payload = {
        visitor_token: visitorToken,
        page_key: config.pageKey || ''
      };

      if (config.restUrl) {
        fetch(config.restUrl + 'display', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-WP-Nonce': config.restNonce || ''
          },
          body: JSON.stringify(payload),
          keepalive: true
        })
          .then(function (r) { return r.json(); })
          .then(function (res) {
            if (res && res.success && res.data && res.data.visitor_token) {
              config.visitorToken = res.data.visitor_token;
              try { localStorage.setItem(STORAGE_PREFIX + 'visitor_token', res.data.visitor_token); } catch (e) {}
            }
          })
          .catch(function () {
            if (config.ajaxUrl) {
              var fd = new FormData();
              fd.append('action', 'scp_record_display');
              fd.append('nonce', config.ajaxNonce || '');
              fd.append('visitor_token', visitorToken);
              fd.append('page_key', config.pageKey || '');
              fetch(config.ajaxUrl, { method: 'POST', body: fd, keepalive: true }).catch(function () {});
            }
          });
      }
    }

    function applyResultMarkup(data) {
      var pctText = formatPercentBadge(data.discount_percent, config);
      var percentEls = modalEl.querySelectorAll('[data-scp-result-percent]');
      for (var i = 0; i < percentEls.length; i++) {
        percentEls[i].textContent = pctText;
        percentEls[i].hidden = false;
      }
      if (couponMsgEl) {
        couponMsgEl.textContent = data.coupon_message || '';
      }
      if (couponCodeEl) {
        couponCodeEl.textContent = data.coupon_code || '';
      }
      if (expiryNoteEl) {
        expiryNoteEl.textContent = data.expiration_notice || '';
      }
      if (formEl) {
        formEl.hidden = true;
      }
      if (resultEl) {
        resultEl.hidden = false;
      }
      hasCompletedClaim = true;
      announce((data.coupon_message || '') + ' ' + (data.coupon_code || ''));
    }

    function revealByDesign(data) {
      if (design === 'lucky_wheel' && wheelSvg) {
        var targetPercent = Number(data.discount_percent);
        var matchIndex = wheelSlices.indexOf(targetPercent);
        if (matchIndex === -1) {
          matchIndex = 0;
          wheelSlices[0] = targetPercent;
          buildWheelSvg(wheelSvg, wheelSlices, config);
        }
        var sliceAngle = 360 / wheelSlices.length;
        var targetStopMod = (360 - (matchIndex * sliceAngle)) % 360;
        var currentMod = currentWheelRotation % 360;
        var delta = (targetStopMod - currentMod + 360) % 360;
        currentWheelRotation += 1800 + delta;
        wheelSvg.style.transform = 'rotate(' + currentWheelRotation + 'deg)';

        var reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        setTimeout(function () {
          var winPath = wheelSvg.querySelector('[data-slice-index="' + matchIndex + '"]');
          if (winPath) {
            winPath.classList.add('scp-wheel-slice-win');
          }
          applyResultMarkup(data);
        }, reducedMotion ? 100 : 4250);
        return;
      }

      if (design === 'mystery_reveal') {
        var card = modalEl.querySelector('[data-scp-mystery-card]');
        var seal = modalEl.querySelector('.scp-mystery-card__seal');
        var revealed = modalEl.querySelector('.scp-mystery-card__revealed');
        if (card) card.classList.add('is-revealed');
        if (seal) seal.hidden = true;
        if (revealed) revealed.hidden = false;
        applyResultMarkup(data);
        return;
      }

      if (design === 'scratch_card') {
        pendingScratchResult = data;
        var underPct = modalEl.querySelector('.scp-scratch-underlay [data-scp-result-percent]');
        if (underPct) {
          underPct.textContent = formatPercentBadge(data.discount_percent, config);
        }
        scratchUnlocked = true;
        if (scratchLock) scratchLock.hidden = true;
        if (scratchAutoBtn) scratchAutoBtn.hidden = false;
        if (formEl) formEl.hidden = true;
        if (scratchCompleted) {
          applyResultMarkup(data);
        } else {
          announce((config.strings && config.strings.scratchHint) || 'Scratch the card to reveal your discount.');
        }
        return;
      }

      if (design === 'gift_box') {
        var boxScene = modalEl.querySelector('[data-scp-giftbox]');
        if (boxScene) boxScene.classList.add('is-open');
        setTimeout(function () {
          applyResultMarkup(data);
        }, 420);
        return;
      }

      if (design === 'pick_gift') {
        var cards = modalEl.querySelectorAll('.scp-pick-card');
        for (var j = 0; j < cards.length; j++) {
          var idx = Number(cards[j].getAttribute('data-scp-pick-index'));
          cards[j].disabled = true;
          if (idx === selectedPickIndex) {
            cards[j].classList.add('is-winner');
            cards[j].setAttribute('aria-pressed', 'true');
            var rev = cards[j].querySelector('[data-scp-card-reveal]');
            if (rev) {
              rev.textContent = formatNumber(data.discount_percent, config) + getPercentSymbol(config);
              rev.hidden = false;
            }
          } else {
            cards[j].classList.add('is-dimmed');
          }
        }
        applyResultMarkup(data);
        return;
      }

      if (design === 'mystery_vault') {
        var vaultScene = modalEl.querySelector('[data-scp-vault]');
        var dialBtn = modalEl.querySelector('[data-scp-vault-trigger]');
        var reducedVault = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        if (config.strings && config.strings.unlockingMessage) {
          showStageStatus(config.strings.unlockingMessage);
        }
        if (dialBtn) {
          dialBtn.disabled = true;
          dialBtn.style.transform = 'rotate(240deg)';
        }
        if (vaultScene) vaultScene.classList.add('is-unlocking');
        setTimeout(function () {
          if (vaultScene) vaultScene.classList.add('is-unlocked');
          clearStageStatus();
          applyResultMarkup(data);
        }, reducedVault ? 80 : 620);
        return;
      }

      if (design === 'lucky_envelope') {
        var envelopes = modalEl.querySelectorAll('.scp-envelope-card');
        var reducedEnv = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        if (config.strings && config.strings.openingMessage) {
          showStageStatus(config.strings.openingMessage);
        }
        for (var eIdx = 0; eIdx < envelopes.length; eIdx++) {
          var envNum = Number(envelopes[eIdx].getAttribute('data-scp-envelope-index'));
          envelopes[eIdx].disabled = true;
          if (envNum === selectedEnvelopeIndex) {
            envelopes[eIdx].classList.add('is-opened');
            envelopes[eIdx].setAttribute('aria-pressed', 'true');
            var evRev = envelopes[eIdx].querySelector('[data-scp-envelope-reveal]');
            if (evRev) {
              evRev.textContent = formatNumber(data.discount_percent, config) + getPercentSymbol(config);
              evRev.hidden = false;
            }
          } else {
            envelopes[eIdx].classList.add('is-dimmed');
          }
        }
        setTimeout(function () {
          clearStageStatus();
          applyResultMarkup(data);
        }, reducedEnv ? 60 : 380);
        return;
      }

      if (design === 'discount_puzzle') {
        var tiles = modalEl.querySelectorAll('.scp-puzzle-tile');
        for (var tIdx = 0; tIdx < tiles.length; tIdx++) {
          tiles[tIdx].disabled = true;
          tiles[tIdx].classList.remove('is-selected');
          tiles[tIdx].classList.add('is-solved');
        }
        var solveBtn = modalEl.querySelector('[data-scp-puzzle-solve]');
        if (solveBtn) solveBtn.hidden = true;
        applyResultMarkup(data);
        return;
      }

      applyResultMarkup(data);
    }

    function submitClaim() {
      if (isClaiming || hasCompletedClaim) {
        return;
      }
      clearError();

      var emailInput = formEl ? formEl.querySelector('input[name="email"]') : null;
      var phoneInput = formEl ? formEl.querySelector('input[name="phone"]') : null;
      var privacyInput = formEl ? formEl.querySelector('input[name="privacy_accepted"]') : null;

      var emailVal = emailInput ? emailInput.value.trim() : '';
      var phoneVal = phoneInput ? phoneInput.value.trim() : '';

      if (emailInput) emailInput.removeAttribute('aria-invalid');
      if (phoneInput) phoneInput.removeAttribute('aria-invalid');

      if (config.requireEmail && !isValidEmail(emailVal)) {
        if (emailInput) {
          emailInput.setAttribute('aria-invalid', 'true');
          emailInput.focus();
        }
        showError((config.strings && config.strings.invalidEmail) || 'Please enter a valid email address.');
        return;
      }

      if (phoneInput && ((config.phoneRequired && !phoneVal) || (phoneVal && !isValidPhone(phoneVal)))) {
        phoneInput.setAttribute('aria-invalid', 'true');
        phoneInput.focus();
        showError((config.strings && config.strings.invalidPhone) || 'Please enter a valid phone number.');
        return;
      }

      if (privacyInput && !privacyInput.checked) {
        privacyInput.focus();
        showError((config.strings && config.strings.privacyRequired) || 'Please accept the privacy notice.');
        return;
      }

      if (design === 'discount_puzzle' && !puzzleSolved) {
        showStageStatus((config.strings && config.strings.puzzleIncomplete) || 'Arrange the puzzle tiles from 1 to 4 or click the auto-complete button.');
        return;
      }

      trackEvent('interaction');

      // Preview mode runs full UI animation locally without creating real WooCommerce coupons.
      if (config.isPreview) {
        setLoading(true);
        setTimeout(function () {
          setLoading(false);
          var samplePct = wheelSlices[Math.floor(Math.random() * wheelSlices.length)] || 20;
          var pctLabel = formatNumber(samplePct, config) + getPercentSymbol(config);
          var couponTpl = (config.strings && config.strings.previewCouponMsg) || 'Preview {percent} discount code (not saved):';
          revealByDesign({
            discount_percent: samplePct,
            coupon_code: 'PREVIEW-' + samplePct + 'OFF',
            coupon_message: couponTpl.replace('{percent}', pctLabel),
            expiration_notice: (config.strings && config.strings.previewExpiryMsg) || 'This code is generated for visual preview only.'
          });
        }, 350);
        return;
      }

      setLoading(true);

      var payload = {
        email: emailVal,
        phone: phoneVal,
        design: design,
        trigger_source: activeTriggerSource,
        visitor_token: getVisitorId(config),
        privacy_accepted: privacyInput ? privacyInput.checked : true
      };

      fetch(config.restUrl + 'claim', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-WP-Nonce': config.restNonce || ''
        },
        body: JSON.stringify(payload)
      })
        .then(function (res) {
          return res.json().then(function (body) {
            return { ok: res.ok, body: body };
          });
        })
        .then(function (result) {
          setLoading(false);
          if (result.ok && result.body && result.body.success && result.body.data) {
            setCookie('scp_claimed', '1', 365);
            revealByDesign(result.body.data);
          } else {
            var errMsg = (result.body && (result.body.message || (result.body.data && result.body.data.message))) || config.strings.genericError;
            showError(errMsg);
          }
        })
        .catch(function () {
          // Fallback to admin-ajax if REST route was blocked.
          var fd = new FormData();
          fd.append('action', 'scp_claim_coupon');
          fd.append('nonce', config.ajaxNonce || '');
          fd.append('email', emailVal);
          fd.append('phone', phoneVal);
          fd.append('design', design);
          fd.append('trigger_source', activeTriggerSource);
          fd.append('visitor_token', getVisitorId(config));
          fd.append('privacy_accepted', privacyInput && privacyInput.checked ? '1' : '0');

          fetch(config.ajaxUrl, { method: 'POST', body: fd })
            .then(function (r) { return r.json(); })
            .then(function (json) {
              setLoading(false);
              if (json && json.success && json.data) {
                setCookie('scp_claimed', '1', 365);
                revealByDesign(json.data);
              } else {
                showError((json && json.data && json.data.message) || config.strings.genericError);
              }
            })
            .catch(function () {
              setLoading(false);
              showError((config.strings && (config.strings.connectionError || config.strings.genericError)) || 'Could not connect to the server.');
            });
        });
    }

    if (formEl) {
      formEl.addEventListener('submit', function (e) {
        e.preventDefault();
        submitClaim();
      });
    }

    // Pick Your Gift cards click handling.
    if (design === 'pick_gift') {
      var pickCards = modalEl.querySelectorAll('.scp-pick-card');
      for (var k = 0; k < pickCards.length; k++) {
        pickCards[k].addEventListener('click', function () {
          if (isClaiming || hasCompletedClaim) return;
          selectedPickIndex = Number(this.getAttribute('data-scp-pick-index')) || 1;
          for (var m = 0; m < pickCards.length; m++) {
            pickCards[m].classList.remove('is-selected');
            pickCards[m].setAttribute('aria-pressed', 'false');
          }
          this.classList.add('is-selected');
          this.setAttribute('aria-pressed', 'true');
          submitClaim();
        });
      }
    }

    // Mystery Vault dial trigger.
    if (design === 'mystery_vault') {
      var vaultTrigger = modalEl.querySelector('[data-scp-vault-trigger]');
      if (vaultTrigger) {
        vaultTrigger.addEventListener('click', function () {
          if (isClaiming || hasCompletedClaim) return;
          submitClaim();
        });
      }
    }

    // Lucky Envelope selection.
    if (design === 'lucky_envelope') {
      var envCards = modalEl.querySelectorAll('.scp-envelope-card');
      for (var ek = 0; ek < envCards.length; ek++) {
        envCards[ek].addEventListener('click', function () {
          if (isClaiming || hasCompletedClaim) return;
          selectedEnvelopeIndex = Number(this.getAttribute('data-scp-envelope-index')) || 1;
          for (var em = 0; em < envCards.length; em++) {
            envCards[em].setAttribute('aria-pressed', 'false');
          }
          this.setAttribute('aria-pressed', 'true');
          submitClaim();
        });
      }
    }

    // Discount Puzzle 2x2 tile swap + accessible auto-solve.
    if (design === 'discount_puzzle') {
      var puzzleGrid = modalEl.querySelector('.scp-puzzle-grid');
      var puzzleStatus = modalEl.querySelector('[data-scp-puzzle-status]');
      var puzzleSolveBtn = modalEl.querySelector('[data-scp-puzzle-solve]');
      var firstSelectedTile = null;

      var checkPuzzleSolved = function () {
        if (!puzzleGrid) return false;
        var currentTiles = puzzleGrid.querySelectorAll('.scp-puzzle-tile');
        for (var pt = 0; pt < currentTiles.length; pt++) {
          if (Number(currentTiles[pt].getAttribute('data-scp-tile-val')) !== pt + 1) {
            return false;
          }
        }
        return true;
      };

      var completePuzzleAndClaim = function () {
        puzzleSolved = true;
        var currentTiles = puzzleGrid ? puzzleGrid.querySelectorAll('.scp-puzzle-tile') : [];
        for (var pt = 0; pt < currentTiles.length; pt++) {
          currentTiles[pt].classList.remove('is-selected');
          currentTiles[pt].classList.add('is-solved');
        }
        if (puzzleStatus) {
          puzzleStatus.textContent = (config.strings && (config.strings.completionMessage || config.strings.puzzleSolved)) || 'Puzzle completed!';
        }
        submitClaim();
      };

      if (puzzleGrid) {
        puzzleGrid.addEventListener('click', function (e) {
          var tile = e.target.closest ? e.target.closest('.scp-puzzle-tile') : null;
          if (!tile || isClaiming || hasCompletedClaim || puzzleSolved) return;
          if (!firstSelectedTile) {
            firstSelectedTile = tile;
            tile.classList.add('is-selected');
            return;
          }
          if (firstSelectedTile === tile) {
            tile.classList.remove('is-selected');
            firstSelectedTile = null;
            return;
          }
          // Swap tile values and Persian labels cleanly.
          var vA = firstSelectedTile.getAttribute('data-scp-tile-val');
          var tA = firstSelectedTile.textContent;
          firstSelectedTile.setAttribute('data-scp-tile-val', tile.getAttribute('data-scp-tile-val'));
          firstSelectedTile.textContent = tile.textContent;
          tile.setAttribute('data-scp-tile-val', vA);
          tile.textContent = tA;
          firstSelectedTile.classList.remove('is-selected');
          firstSelectedTile = null;

          if (checkPuzzleSolved()) {
            completePuzzleAndClaim();
          }
        });
      }

      if (puzzleSolveBtn) {
        puzzleSolveBtn.addEventListener('click', function () {
          if (isClaiming || hasCompletedClaim || puzzleSolved) return;
          if (puzzleGrid) {
            var currentTiles = puzzleGrid.querySelectorAll('.scp-puzzle-tile');
            for (var pt = 0; pt < currentTiles.length; pt++) {
              currentTiles[pt].setAttribute('data-scp-tile-val', String(pt + 1));
              currentTiles[pt].textContent = formatNumber(pt + 1, config);
            }
          }
          completePuzzleAndClaim();
        });
      }
    }

    // Scratch Card pointer/touch + keyboard alternative handling.
    if (design === 'scratch_card' && scratchCanvas) {
      var isDrawing = false;
      var strokeCount = 0;

      function finishScratch() {
        if (scratchCompleted) return;
        scratchCompleted = true;
        scratchCanvas.classList.add('is-cleared');
        if (scratchAutoBtn) scratchAutoBtn.hidden = true;
        if (pendingScratchResult) {
          applyResultMarkup(pendingScratchResult);
        } else if (!config.requireEmail) {
          submitClaim();
        }
      }

      function scratchAt(clientX, clientY) {
        if (!scratchUnlocked || scratchCompleted) return;
        var rect = scratchCanvas.getBoundingClientRect();
        var scaleX = scratchCanvas.width / rect.width;
        var scaleY = scratchCanvas.height / rect.height;
        var x = (clientX - rect.left) * scaleX;
        var y = (clientY - rect.top) * scaleY;
        var ctx = scratchCanvas.getContext('2d');
        if (!ctx) return;

        ctx.globalCompositeOperation = 'destination-out';
        ctx.beginPath();
        ctx.arc(x, y, 22, 0, Math.PI * 2);
        ctx.fill();
        strokeCount++;

        if (strokeCount % 8 === 0) {
          var pixels = ctx.getImageData(0, 0, scratchCanvas.width, scratchCanvas.height).data;
          var transparent = 0;
          for (var p = 3; p < pixels.length; p += 16) {
            if (pixels[p] < 64) transparent++;
          }
          var totalSampled = pixels.length / 16;
          if (transparent / totalSampled > 0.42) {
            finishScratch();
          }
        }
      }

      scratchCanvas.addEventListener('pointerdown', function (e) {
        if (!scratchUnlocked || scratchCompleted) return;
        isDrawing = true;
        scratchCanvas.setPointerCapture(e.pointerId);
        scratchAt(e.clientX, e.clientY);
      });
      scratchCanvas.addEventListener('pointermove', function (e) {
        if (!isDrawing) return;
        scratchAt(e.clientX, e.clientY);
      });
      scratchCanvas.addEventListener('pointerup', function () { isDrawing = false; });
      scratchCanvas.addEventListener('pointercancel', function () { isDrawing = false; });

      if (scratchAutoBtn) {
        scratchAutoBtn.addEventListener('click', function () {
          finishScratch();
        });
      }
    }

    if (copyBtn && couponCodeEl) {
      copyBtn.addEventListener('click', function () {
        var code = couponCodeEl.textContent.trim();
        if (!code) return;
        var showCopied = function () {
          if (copyFeedbackEl) {
            copyFeedbackEl.textContent = (config.strings && config.strings.copiedMessage) || 'Code copied successfully';
            copyFeedbackEl.hidden = false;
          }
          copyBtn.textContent = (config.strings && config.strings.copiedMessage) || 'Copied';
          setTimeout(function () {
            copyBtn.textContent = (config.strings && config.strings.copyButton) || 'Copy code';
          }, 2200);
        };
        if (navigator.clipboard && navigator.clipboard.writeText) {
          navigator.clipboard.writeText(code).then(showCopied).catch(showCopied);
        } else {
          var tmp = document.createElement('textarea');
          tmp.value = code;
          document.body.appendChild(tmp);
          tmp.select();
          document.execCommand('copy');
          document.body.removeChild(tmp);
          showCopied();
        }
      });
    }

    function open(source) {
      if (!modalEl.hidden && modalEl.classList.contains('is-open')) {
        return;
      }
      activeTriggerSource = source || 'auto';
      previousActiveEl = document.activeElement;
      modalEl.hidden = false;
      requestAnimationFrame(function () {
        modalEl.classList.add('is-open');
        recordDisplayVisible();
      });
      if (!config.isPreview) {
        document.documentElement.style.overflow = 'hidden';
      }
      releaseFocusTrap = trapFocus(modalEl, function () {
        close(true);
      });
      trackEvent('impression');
    }

    function close(recordDismissal) {
      modalEl.classList.remove('is-open');
      if (releaseFocusTrap) {
        releaseFocusTrap();
        releaseFocusTrap = null;
      }
      if (!config.isPreview) {
        document.documentElement.style.overflow = '';
      }
      var hideDelay = Math.max(100, Number(config.animDuration || 200));
      setTimeout(function () {
        modalEl.hidden = true;
      }, hideDelay);

      if (recordDismissal && !hasCompletedClaim && !config.isPreview) {
        trackEvent('dismissal');
        markDismissed();
      }
      if (previousActiveEl && typeof previousActiveEl.focus === 'function') {
        previousActiveEl.focus();
      }
    }

    function markDismissed() {
      var freq = config.frequency || 'once_per_session';
      if (freq === 'once_per_session') {
        try { sessionStorage.setItem(STORAGE_PREFIX + 'dismissed', '1'); } catch (e) {}
      } else if (freq === 'once_per_browser') {
        setCookie('scp_dismissed', '1', 365);
      } else if (freq === 'days') {
        setCookie('scp_dismissed', '1', Number(config.redisplayDays) || 7);
      }
    }

    var closeBtns = modalEl.querySelectorAll('[data-scp-close], [data-scp-dismiss]');
    for (var i = 0; i < closeBtns.length; i++) {
      closeBtns[i].addEventListener('click', function () {
        close(true);
      });
    }

    modalEl.addEventListener('click', function (e) {
      if (e.target === modalEl && !config.isPreview) {
        close(true);
      }
    });

    return {
      open: open,
      close: close
    };
  }

  function shouldAutoOpen(config) {
    if (!config.autoEligible || config.isPreview) {
      return false;
    }
    if (config.hideIfClaimed && (config.hasClaimed || getCookie('scp_claimed') === '1')) {
      return false;
    }
    if (config.firstVisitOnly) {
      if (getCookie('scp_visited') === '1') {
        return false;
      }
      setCookie('scp_visited', '1', 365);
    }

    var freq = config.frequency || 'cooldown_hours';
    if (freq === 'cooldown_hours') {
      if (isClientInCooldown(config)) {
        return false;
      }
    } else if (freq === 'once_per_session') {
      try {
        if (sessionStorage.getItem(STORAGE_PREFIX + 'dismissed') === '1') {
          return false;
        }
      } catch (e) {}
    } else if (freq === 'once_per_browser' || freq === 'days') {
      if (getCookie('scp_dismissed') === '1') {
        return false;
      }
    }
    return true;
  }

  document.addEventListener('DOMContentLoaded', function () {
    if (typeof window.SCPConfig === 'undefined') {
      return;
    }
    var modalEl = document.getElementById('scp-popup-modal');
    if (!modalEl) {
      return;
    }

    var controller = createPopupController(modalEl, window.SCPConfig);
    if (!controller) {
      return;
    }

    // Bind shortcode trigger buttons cleanly without duplicating listeners.
    document.addEventListener('click', function (e) {
      var btn = e.target.closest ? e.target.closest('[data-scp-open]') : null;
      if (!btn) return;
      e.preventDefault();
      if (window.SCPConfig.shortcodeRespectsCooldown && isClientInCooldown(window.SCPConfig)) {
        var wrap = btn.closest('.scp-trigger-wrap');
        if (wrap) {
          var notice = wrap.querySelector('.scp-trigger-notice');
          if (!notice) {
            notice = document.createElement('p');
            notice.className = 'scp-trigger-notice';
            notice.setAttribute('role', 'status');
            wrap.appendChild(notice);
          }
          notice.textContent = (window.SCPConfig.strings && window.SCPConfig.strings.cooldownBlocked) || 'Please try again after the cooldown period.';
        }
        return;
      }
      controller.open(btn.getAttribute('data-scp-open') || 'shortcode');
    });

    if (shouldAutoOpen(window.SCPConfig)) {
      var delayMs = Math.max(0, Number(window.SCPConfig.delaySeconds || 0) * 1000);
      setTimeout(function () {
        if (modalEl.hidden) {
          controller.open('auto');
        }
      }, delayMs);
    }
  });

  window.SCPInitModal = createPopupController;
})();
