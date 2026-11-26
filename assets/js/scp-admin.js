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
        btn.textContent = window.SCPAdminConfig.strings.shortcodeCopied || 'کپی شد';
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
            revokeBtn.textContent = 'لغو کد';
            window.alert((json && json.data && json.data.message) || 'خطا در لغو کوپن');
          }
        })
        .catch(function () {
          revokeBtn.disabled = false;
          revokeBtn.textContent = 'لغو کد';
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
        if (!window.confirm('آیا مطمئن هستید که می‌خواهید سوابق زمان انتظار نمایش همه بازدیدکنندگان را پاک کنید؟ این عمل هیچ تاثیری بر سوابق کوپن مشتریان ندارد.')) {
          e.preventDefault();
        }
      });
    }

    // 5. Live Interactive Popup Preview in Design Tab.
    var previewStage = document.getElementById('scp-preview-stage');
    var refreshPreviewBtn = document.getElementById('scp-refresh-preview');
    if (previewStage) {
      var loadPreview = function () {
        var designInput = document.querySelector('input[name="scp[active_design]"]:checked');
        var themeInput = document.getElementById('scp-theme-mode');
        var fontInput = document.getElementById('scp-font-family');
        var accentInput = document.getElementById('scp-accent-color');

        var fd = new FormData();
        fd.append('action', 'scp_admin_preview_html');
        fd.append('nonce', window.SCPAdminConfig.nonce);
        fd.append('design', designInput ? designInput.value : 'lucky_wheel');
        fd.append('theme', themeInput ? themeInput.value : 'auto');
        fd.append('font', fontInput ? fontInput.value : 'dana');
        fd.append('accent', accentInput ? accentInput.value : '#B93822');

        previewStage.innerHTML = '<div class="scp-loading-state">در حال بارگذاری پیش‌نمایش...</div>';

        fetch(window.SCPAdminConfig.ajaxUrl, { method: 'POST', body: fd })
          .then(function (res) { return res.json(); })
          .then(function (json) {
            if (!json || !json.success || !json.data) {
              previewStage.innerHTML = '<div class="scp-empty-state"><p>' + window.SCPAdminConfig.strings.previewError + '</p></div>';
              return;
            }
            previewStage.innerHTML = json.data.html;
            var modal = previewStage.querySelector('#scp-preview-modal');
            if (!modal) return;
            modal.style.setProperty('--scp-font-family', "'" + json.data.fontCss + "', Tahoma, sans-serif");
            modal.style.setProperty('--scp-accent', json.data.accentColor || '#B93822');
            modal.hidden = false;
            modal.classList.add('is-open');

            if (typeof window.SCPInitModal === 'function') {
              var ctrl = window.SCPInitModal(modal, {
                design: json.data.design,
                themeMode: json.data.themeMode,
                requireEmail: true,
                collectPhone: false,
                phoneRequired: false,
                trackStats: false,
                wheelSlices: json.data.wheelSlices || window.SCPAdminConfig.wheelSlices,
                isPreview: true,
                strings: {
                  invalidEmail: 'لطفاً یک نشانی ایمیل معتبر وارد کنید.',
                  invalidPhone: 'شماره موبایل معتبر نیست.',
                  privacyRequired: 'لطفاً تیک حریم خصوصی را بزنید.',
                  copyButton: 'کپی کد تخفیف',
                  copiedMessage: 'کد کپی شد',
                  genericError: 'خطا در پیش‌نمایش'
                }
              });
              if (ctrl) {
                // Keep preview open without scrolling page.
                modal.hidden = false;
                modal.classList.add('is-open');
              }
            }
          })
          .catch(function () {
            previewStage.innerHTML = '<div class="scp-empty-state"><p>' + window.SCPAdminConfig.strings.previewError + '</p></div>';
          });
      };

      loadPreview();
      if (refreshPreviewBtn) {
        refreshPreviewBtn.addEventListener('click', loadPreview);
      }
      var triggers = document.querySelectorAll('[data-scp-preview-trigger]');
      for (var t = 0; t < triggers.length; t++) {
        triggers[t].addEventListener('change', loadPreview);
      }
    }
  });
})();
