/* Smart Coupon Popup - Admin Controller */
(function () {
  'use strict';

  document.addEventListener('DOMContentLoaded', function () {
    if (typeof window.SCPAdminConfig === 'undefined') {
      return;
    }

    // 1. Copy helpers (shortcode / coupon codes).
    document.addEventListener('click', function (e) {
      var btn = e.target.closest ? e.target.closest('[data-scp-copy-text]') : null;
      if (!btn) return;
      var text = btn.getAttribute('data-scp-copy-text');
      if (!text) return;
      var original = btn.textContent;
      var done = function () {
        btn.textContent = window.SCPAdminConfig.strings.shortcodeCopied || 'Copied';
        setTimeout(function () { btn.textContent = original; }, 1800);
      };
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(text).then(done).catch(done);
      }
    });

    // 2. Exclusive discount method toggle (Method A vs Method B).
    var methodRadios = document.querySelectorAll('[data-scp-discount-method]');
    function syncMethodPanels() {
      var selected = 'specific';
      for (var i = 0; i < methodRadios.length; i++) {
        if (methodRadios[i].checked) {
          selected = methodRadios[i].value;
        }
      }
      var panels = document.querySelectorAll('[data-scp-method-panel]');
      for (var j = 0; j < panels.length; j++) {
        panels[j].hidden = panels[j].getAttribute('data-scp-method-panel') !== selected;
      }
    }
    if (methodRadios.length) {
      syncMethodPanels();
      for (var r = 0; r < methodRadios.length; r++) {
        methodRadios[r].addEventListener('change', syncMethodPanels);
      }
    }

    // 2b. Coupon usage limit mode toggle (unlimited / once / custom).
    var limitSelects = document.querySelectorAll('[data-scp-limit-mode]');
    function syncLimitInputs() {
      for (var i = 0; i < limitSelects.length; i++) {
        var key = limitSelects[i].getAttribute('data-scp-limit-mode');
        var customField = document.querySelector('[data-scp-limit-custom="' + key + '"]');
        if (customField) {
          customField.hidden = limitSelects[i].value !== 'custom';
        }
      }
    }
    if (limitSelects.length) {
      syncLimitInputs();
      for (var s = 0; s < limitSelects.length; s++) {
        limitSelects[s].addEventListener('change', syncLimitInputs);
      }
    }

    // 3. Manual coupon revocation in Claims table.
    document.addEventListener('click', function (e) {
      var revokeBtn = e.target.closest ? e.target.closest('[data-scp-revoke]') : null;
      if (!revokeBtn) return;

      if (!window.confirm(window.SCPAdminConfig.strings.confirmRevoke)) {
        return;
      }

      var claimId = revokeBtn.getAttribute('data-scp-revoke');
      revokeBtn.disabled = true;
      revokeBtn.textContent = window.SCPAdminConfig.strings.revoking;

      var fd = new FormData();
      fd.append('action', 'scp_admin_revoke_claim');
      fd.append('nonce', window.SCPAdminConfig.nonce);
      fd.append('claim_id', claimId);

      fetch(window.SCPAdminConfig.ajaxUrl, { method: 'POST', body: fd })
        .then(function (res) { return res.json(); })
        .then(function (json) {
          if (json && json.success) {
            var row = revokeBtn.closest('[data-scp-claim-row]');
            if (row) {
              var badge = row.querySelector('[data-scp-status-badge]');
              if (badge) {
                badge.className = 'scp-badge scp-badge--revoked';
                badge.textContent = window.SCPAdminConfig.strings.revoked;
              }
            }
            revokeBtn.remove();
          } else {
            revokeBtn.disabled = false;
            revokeBtn.textContent = window.SCPAdminConfig.strings.revokeLabel || 'Revoke';
            window.alert((json && json.data && json.data.message) || window.SCPAdminConfig.strings.revokeError || 'Error revoking coupon.');
          }
        })
        .catch(function () {
          revokeBtn.disabled = false;
          revokeBtn.textContent = window.SCPAdminConfig.strings.revokeLabel || 'Revoke';
        });
    });

    // 4. Reset confirmations.
    var resetForm = document.querySelector('[data-scp-confirm-reset]');
    if (resetForm) {
      resetForm.addEventListener('submit', function (e) {
        if (!window.confirm(window.SCPAdminConfig.strings.confirmReset)) {
          e.preventDefault();
        }
      });
    }
    var resetVisitorsForm = document.querySelector('[data-scp-confirm-visitors-reset]');
    if (resetVisitorsForm) {
      resetVisitorsForm.addEventListener('submit', function (e) {
        if (!window.confirm(window.SCPAdminConfig.strings.confirmVisitorsReset || 'Reset all visitor display-cooldown records?')) {
          e.preventDefault();
        }
      });
    }
    var resetAppearanceForm = document.querySelector('[data-scp-confirm-appearance-reset]');
    if (resetAppearanceForm) {
      resetAppearanceForm.addEventListener('submit', function (e) {
        if (!window.confirm(window.SCPAdminConfig.strings.confirmAppearanceReset || 'Reset popup appearance to defaults?')) {
          e.preventDefault();
        }
      });
    }

    // 5. Dynamic Style-Specific Content Panel Switching (preserves all other styles' values).
    var designRadios = document.querySelectorAll('[data-scp-design-radio]');
    var contentPanels = document.querySelectorAll('[data-scp-content-panel]');
    function syncStyleContentPanel() {
      var selectedSlug = 'lucky_wheel';
      for (var i = 0; i < designRadios.length; i++) {
        if (designRadios[i].checked) {
          selectedSlug = designRadios[i].value;
          break;
        }
      }
      for (var p = 0; p < contentPanels.length; p++) {
        contentPanels[p].hidden = contentPanels[p].getAttribute('data-scp-content-panel') !== selectedSlug;
      }
    }
    if (designRadios.length && contentPanels.length) {
      syncStyleContentPanel();
      for (var dr = 0; dr < designRadios.length; dr++) {
        designRadios[dr].addEventListener('change', syncStyleContentPanel);
      }
    }

    // 6. Fullscreen Realistic Live Popup Preview ("پیشنمایش پاپآپ").
    var previewOverlay = document.getElementById('scp-admin-preview-overlay');
    var previewStage = document.getElementById('scp-preview-stage');
    var previewViewport = document.getElementById('scp-preview-viewport');
    var previewBadge = document.getElementById('scp-preview-design-badge');
    var designForm = document.getElementById('scp-design-form');
    var openPreviewBtns = document.querySelectorAll('#scp-open-full-preview, [data-scp-open-preview]');
    var closePreviewBtn = document.getElementById('scp-close-full-preview');
    var deviceBtns = document.querySelectorAll('[data-scp-preview-device]');
    var previewReturnFocusEl = null;
    var dynamicStyleTag = null;

    function closeAdminPreviewOverlay() {
      if (!previewOverlay) return;
      previewOverlay.hidden = true;
      document.documentElement.style.overflow = '';
      if (previewReturnFocusEl && typeof previewReturnFocusEl.focus === 'function') {
        previewReturnFocusEl.focus();
      }
    }

    function renderPreviewState(message, isError) {
      if (!previewStage) return;
      while (previewStage.firstChild) {
        previewStage.removeChild(previewStage.firstChild);
      }
      var box = document.createElement('div');
      box.className = isError ? 'scp-empty-state' : 'scp-loading-state';
      if (isError) {
        var p = document.createElement('p');
        p.textContent = message;
        box.appendChild(p);
      } else {
        box.textContent = message;
      }
      previewStage.appendChild(box);
    }

    function openAdminPreviewOverlay(triggerEl) {
      if (!previewOverlay || !previewStage) return;
      previewReturnFocusEl = triggerEl || document.activeElement;
      previewOverlay.hidden = false;
      document.documentElement.style.overflow = 'hidden';

      var fd = designForm ? new FormData(designForm) : new FormData();
      fd.set('action', 'scp_admin_preview_html');
      fd.set('nonce', window.SCPAdminConfig.nonce);

      renderPreviewState(window.SCPAdminConfig.strings.previewLoading || 'Preparing live preview...', false);

      fetch(window.SCPAdminConfig.ajaxUrl, { method: 'POST', body: fd })
        .then(function (res) { return res.json(); })
        .then(function (json) {
          if (!json || !json.success || !json.data) {
            renderPreviewState(window.SCPAdminConfig.strings.previewError || 'Failed to load preview.', true);
            return;
          }

          if (!dynamicStyleTag) {
            dynamicStyleTag = document.createElement('style');
            dynamicStyleTag.id = 'scp-preview-dynamic-css';
            document.head.appendChild(dynamicStyleTag);
          }
          dynamicStyleTag.textContent = (json.data.appearanceCss || '') + '\n#scp-preview-modal {' + (json.data.fontVars || '') + '}';

          if (previewBadge && json.data.designName) {
            previewBadge.textContent = (window.SCPAdminConfig.strings.previewPrefix || 'Preview:') + ' ' + json.data.designName;
          }

          previewStage.innerHTML = json.data.html;
          var modal = previewStage.querySelector('#scp-preview-modal');
          if (!modal) return;

          modal.hidden = false;
          modal.classList.add('is-open');

          if (typeof window.SCPInitModal === 'function') {
            window.SCPInitModal(modal, {
              design: json.data.design,
              themeMode: json.data.themeMode,
              requireEmail: Boolean(json.data.requireEmail),
              collectPhone: Boolean(json.data.collectPhone),
              phoneRequired: Boolean(json.data.phoneRequired),
              showPrivacy: Boolean(json.data.showPrivacy),
              trackStats: false,
              wheelSlices: json.data.wheelSlices || window.SCPAdminConfig.wheelSlices,
              isPreview: true,
              isPersian: Boolean(json.data.isPersian),
              animDuration: Number(json.data.animDuration || 240),
              strings: json.data.strings || {}
            });
          }

          // Closing the inner popup inside preview also closes the fullscreen preview overlay cleanly.
          var innerCloseBtns = modal.querySelectorAll('[data-scp-close], [data-scp-dismiss]');
          for (var cb = 0; cb < innerCloseBtns.length; cb++) {
            innerCloseBtns[cb].addEventListener('click', closeAdminPreviewOverlay);
          }
          modal.addEventListener('click', function (ev) {
            if (ev.target === modal) {
              closeAdminPreviewOverlay();
            }
          });
          modal.addEventListener('keydown', function (ev) {
            if (ev.key === 'Escape') {
              closeAdminPreviewOverlay();
            }
          });

          var firstFocus = modal.querySelector('input:not([disabled]), button:not([disabled])');
          if (firstFocus) {
            firstFocus.focus();
          }
        })
        .catch(function () {
          renderPreviewState(window.SCPAdminConfig.strings.previewError || 'Failed to load preview.', true);
        });
    }

    for (var op = 0; op < openPreviewBtns.length; op++) {
      openPreviewBtns[op].addEventListener('click', function () {
        openAdminPreviewOverlay(this);
      });
    }

    if (closePreviewBtn) {
      closePreviewBtn.addEventListener('click', closeAdminPreviewOverlay);
    }

    if (previewOverlay) {
      document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !previewOverlay.hidden) {
          closeAdminPreviewOverlay();
        }
      });
    }

    for (var db = 0; db < deviceBtns.length; db++) {
      deviceBtns[db].addEventListener('click', function () {
        var dev = this.getAttribute('data-scp-preview-device') || 'desktop';
        for (var j = 0; j < deviceBtns.length; j++) {
          var active = deviceBtns[j] === this;
          deviceBtns[j].classList.toggle('is-active', active);
          deviceBtns[j].setAttribute('aria-pressed', active ? 'true' : 'false');
        }
        if (previewViewport) {
          previewViewport.className = 'scp-preview-viewport scp-preview-viewport--' + dev;
        }
      });
    }

    // 7. Custom Font Manager (Media Library upload, variants repeater, live sample preview).
    document.addEventListener('click', function (e) {
      // Clear a single font file URL input.
      var clearBtn = e.target.closest ? e.target.closest('[data-scp-clear-input]') : null;
      if (clearBtn) {
        var group = clearBtn.closest('.scp-font-file-input-group');
        var input = group ? group.querySelector('input') : null;
        if (input) input.value = '';
        return;
      }

      // Open WordPress Media Library to pick or upload a font file.
      var mediaBtn = e.target.closest ? e.target.closest('[data-scp-media-upload]') : null;
      if (mediaBtn) {
        e.preventDefault();
        if (typeof wp === 'undefined' || !wp.media) {
          return;
        }
        var rowGroup = mediaBtn.closest('.scp-font-file-input-group');
        var urlInput = rowGroup ? rowGroup.querySelector('input') : null;
        if (!urlInput) return;

        var frame = wp.media({
          title: (window.SCPAdminConfig.strings && window.SCPAdminConfig.strings.mediaTitle) || 'Select or upload font file',
          button: {
            text: (window.SCPAdminConfig.strings && window.SCPAdminConfig.strings.mediaButton) || 'Use this font file'
          },
          multiple: false
        });
        frame.on('select', function () {
          var attachment = frame.state().get('selection').first();
          if (attachment && attachment.toJSON) {
            var json = attachment.toJSON();
            if (json && json.url) {
              urlInput.value = json.url;
            }
          }
        });
        frame.open();
        return;
      }

      // Remove a custom font variant card (keep at least 1).
      var remVarBtn = e.target.closest ? e.target.closest('[data-scp-remove-variant]') : null;
      if (remVarBtn) {
        var list = document.getElementById('scp-font-variants-list');
        var card = remVarBtn.closest('[data-scp-variant-row]');
        if (list && card && list.querySelectorAll('[data-scp-variant-row]').length > 1) {
          card.remove();
          reindexFontVariants(list);
        }
      }
    });

    function reindexFontVariants(listEl) {
      var rows = listEl.querySelectorAll('[data-scp-variant-row]');
      for (var i = 0; i < rows.length; i++) {
        rows[i].setAttribute('data-scp-variant-row', String(i));
        var fields = rows[i].querySelectorAll('[data-scp-vfield]');
        for (var j = 0; j < fields.length; j++) {
          var kind = fields[j].getAttribute('data-scp-vfield');
          if (kind === 'weight') {
            fields[j].setAttribute('name', 'scp_font[variants][' + i + '][weight]');
          } else if (kind === 'style') {
            fields[j].setAttribute('name', 'scp_font[variants][' + i + '][style]');
          } else if (kind && kind.indexOf('files_') === 0) {
            var ext = kind.substring(6);
            fields[j].setAttribute('name', 'scp_font[variants][' + i + '][files][' + ext + ']');
          }
        }
      }
    }

    var addVarBtn = document.getElementById('scp-add-font-variant');
    var varList = document.getElementById('scp-font-variants-list');
    if (addVarBtn && varList) {
      addVarBtn.addEventListener('click', function () {
        var first = varList.querySelector('[data-scp-variant-row]');
        if (!first) return;
        var clone = first.cloneNode(true);
        var inputs = clone.querySelectorAll('input');
        for (var i = 0; i < inputs.length; i++) {
          inputs[i].value = '';
        }
        var weightSel = clone.querySelector('[data-scp-vfield="weight"]');
        if (weightSel) weightSel.value = '700';
        var styleSel = clone.querySelector('[data-scp-vfield="style"]');
        if (styleSel) styleSel.value = 'normal';
        varList.appendChild(clone);
        reindexFontVariants(varList);
      });
    }

    var deleteFontForms = document.querySelectorAll('[data-scp-confirm-delete-font]');
    for (var df = 0; df < deleteFontForms.length; df++) {
      deleteFontForms[df].addEventListener('submit', function (e) {
        if (!window.confirm((window.SCPAdminConfig.strings && window.SCPAdminConfig.strings.confirmDeleteFont) || 'Delete this custom font?')) {
          e.preventDefault();
        }
      });
    }

    // Live preview sample update when changing Admin/Frontend font dropdowns.
    var fontPreviewSelects = document.querySelectorAll('[data-scp-font-preview]');
    for (var fps = 0; fps < fontPreviewSelects.length; fps++) {
      fontPreviewSelects[fps].addEventListener('change', function () {
        var targetKey = this.getAttribute('data-scp-font-preview');
        var sampleEl = document.getElementById('scp-font-sample-' + targetKey);
        if (!sampleEl) return;
        var slug = this.value;
        var families = window.SCPAdminConfig.fonts || {};
        if (slug === 'default') {
          slug = window.SCPAdminConfig.isPersian ? 'vazirmatn' : 'system';
        }
        var info = families[slug];
        if (!info || info.is_system || !info.css_family) {
          sampleEl.style.fontFamily = window.SCPAdminConfig.isPersian
            ? 'Tahoma, "Segoe UI", Arial, sans-serif'
            : '-apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif';
        } else {
          var fb = info.fallback || 'sans-serif';
          sampleEl.style.fontFamily = "'" + info.css_family + "', " + fb;
        }
      });
    }
  });
})();
