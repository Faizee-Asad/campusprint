/**
 * CampusPrint — Minimal vanilla JS utilities (Milestone 1 Foundation).
 * Provides CSRF-aware fetch helper, flash alert dismissal, and smoke test handler.
 */

(function () {
    'use strict';

    /**
     * Read CSRF token from <meta name="csrf-token">.
     */
    function getCsrfToken() {
        var meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute('content') : '';
    }

    /**
     * Global helper for CSRF-protected JSON requests (reused across milestones).
     */
    window.cpFetch = async function cpFetch(url, options) {
        var opts = Object.assign({ method: 'GET', headers: {} }, options || {});
        var headers = new Headers(opts.headers);

        headers.set('Accept', 'application/json');
        headers.set('X-Requested-With', 'XMLHttpRequest');

        if (opts.method.toUpperCase() !== 'GET' && opts.method.toUpperCase() !== 'HEAD') {
            headers.set('X-CSRF-Token', getCsrfToken());
        }

        if (opts.body && typeof opts.body === 'object' && !(opts.body instanceof FormData)) {
            headers.set('Content-Type', 'application/json');
            opts.body = JSON.stringify(opts.body);
        }

        opts.headers = headers;
        var response = await fetch(url, opts);
        var data = await response.json().catch(function () {
            return { ok: false, error: 'Invalid server response.' };
        });

        if (!response.ok) {
            var err = new Error(data.message || data.error || ('Request failed (' + response.status + ')'));
            err.status = response.status;
            err.data = data;
            throw err;
        }

        return data;
    };

    // Dismissable flash alerts
    document.addEventListener('click', function (event) {
        var btn = event.target.closest('[data-dismiss="alert"]');
        if (!btn) return;
        var alertEl = btn.closest('.alert');
        if (alertEl) alertEl.remove();
    });

    // Milestone 1 CSRF smoke test button on home page
    var testBtn = document.getElementById('btn-test-csrf');
    var resultEl = document.getElementById('csrf-result');

    if (testBtn && resultEl) {
        testBtn.addEventListener('click', async function () {
            var endpoint = testBtn.getAttribute('data-endpoint');
            testBtn.disabled = true;
            resultEl.hidden = false;
            resultEl.className = 'csrf-result';
            resultEl.textContent = 'Checking CSRF-protected POST endpoint...';

            try {
                var res = await window.cpFetch(endpoint, {
                    method: 'POST',
                    body: { ping: 'hello-campusprint' }
                });
                resultEl.classList.add('is-ok');
                resultEl.textContent = 'PASS: ' + res.message + ' (echo: ' + res.echo + ')';
            } catch (err) {
                resultEl.classList.add('is-error');
                resultEl.textContent = 'FAIL: ' + err.message;
            } finally {
                testBtn.disabled = false;
            }
        });
    }
    // Milestone 2 — Login Tabs & Customer Phone OTP Flow
    var tabButtons = document.querySelectorAll('.tab-btn[data-tab-target]');
    if (tabButtons.length > 0) {
        tabButtons.forEach(function (btn) {
            btn.addEventListener('click', function () {
                var targetId = btn.getAttribute('data-tab-target');
                tabButtons.forEach(function (other) {
                    var active = other === btn;
                    other.classList.toggle('is-active', active);
                    other.setAttribute('aria-selected', active ? 'true' : 'false');
                });
                document.querySelectorAll('.tab-panel').forEach(function (panel) {
                    panel.classList.toggle('is-active', panel.id === targetId);
                });
            });
        });
    }

    var customerPanel = document.getElementById('panel-customer');
    if (customerPanel) {
        var sendUrl      = customerPanel.getAttribute('data-send-url');
        var verifyUrl    = customerPanel.getAttribute('data-verify-url');
        var sendForm     = document.getElementById('form-send-otp');
        var verifyForm   = document.getElementById('form-verify-otp');
        var phoneInput   = document.getElementById('otp-phone');
        var otpInput     = document.getElementById('otp-code');
        var feedback     = document.getElementById('otp-feedback');
        var sentHint     = document.getElementById('otp-sent-hint');
        var devOtpBox    = document.getElementById('dev-otp-box');
        var devOtpVal    = document.getElementById('dev-otp-value');
        var sendBtn      = document.getElementById('btn-send-otp');
        var verifyBtn    = document.getElementById('btn-verify-otp');
        var changeBtn    = document.getElementById('btn-change-phone');
        var resendBtn    = document.getElementById('btn-resend-otp');
        var activePhone  = '';

        function showFeedback(type, message) {
            feedback.hidden = false;
            feedback.className = 'alert alert-' + type;
            feedback.textContent = message;
        }

        async function requestOtp(phone) {
            sendBtn.disabled = true;
            if (resendBtn) resendBtn.disabled = true;
            try {
                var res = await window.cpFetch(sendUrl, {
                    method: 'POST',
                    body: { phone: phone }
                });
                activePhone = phone;
                sendForm.hidden = true;
                verifyForm.hidden = false;
                sentHint.textContent = 'Sent to +91 ' + phone + '. Valid for ' + Math.round((res.expires_in || 300) / 60) + ' min.';
                if (res.dev_otp) {
                    devOtpBox.hidden = false;
                    devOtpVal.textContent = res.dev_otp;
                    otpInput.value = res.dev_otp;
                } else {
                    devOtpBox.hidden = true;
                }
                showFeedback('success', res.message);
                otpInput.focus();
            } catch (err) {
                showFeedback('error', err.message);
            } finally {
                sendBtn.disabled = false;
                if (resendBtn) resendBtn.disabled = false;
            }
        }

        sendForm.addEventListener('submit', function (e) {
            e.preventDefault();
            var phone = (phoneInput.value || '').replace(/\D+/g, '');
            if (!/^[6-9]\d{9}$/.test(phone)) {
                showFeedback('error', 'Please enter a valid 10-digit Indian mobile number.');
                return;
            }
            requestOtp(phone);
        });

        verifyForm.addEventListener('submit', async function (e) {
            e.preventDefault();
            var otp = (otpInput.value || '').trim();
            if (!/^\d{6}$/.test(otp)) {
                showFeedback('error', 'Please enter the 6-digit OTP code.');
                return;
            }
            verifyBtn.disabled = true;
            try {
                var res = await window.cpFetch(verifyUrl, {
                    method: 'POST',
                    body: { phone: activePhone, otp: otp }
                });
                showFeedback('success', res.message);
                window.location.href = res.redirect || '/';
            } catch (err) {
                showFeedback('error', err.message);
                verifyBtn.disabled = false;
            }
        });

        changeBtn.addEventListener('click', function () {
            verifyForm.hidden = true;
            sendForm.hidden = false;
            devOtpBox.hidden = true;
            feedback.hidden = true;
            otpInput.value = '';
            phoneInput.focus();
        });

        resendBtn.addEventListener('click', function () {
            if (activePhone) requestOtp(activePhone);
        });
    }

    // Milestone 3 — Confirm destructive form actions & shop owner mode toggle
    document.addEventListener('submit', function (event) {
        var form = event.target;
        var msg = form.getAttribute && form.getAttribute('data-confirm');
        if (msg && !window.confirm(msg)) {
            event.preventDefault();
        }
    });

    var ownerRadios = document.querySelectorAll('input[data-owner-toggle]');
    if (ownerRadios.length > 0) {
        var existingBox = document.getElementById('owner-existing-box');
        var newBox = document.getElementById('owner-new-box');
        ownerRadios.forEach(function (radio) {
            radio.addEventListener('change', function () {
                var isNew = radio.value === 'new' && radio.checked;
                if (existingBox) existingBox.hidden = isNew;
                if (newBox) newBox.hidden = !isNew;
            });
        });
    }
})();
