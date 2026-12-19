/**
 * CampusPrint — Milestone 7 Shop Owner Live Queue Polling
 * Polls /api/shop/orders/poll every 10s, plays Web Audio chime & fires Browser Notification
 * when a brand-new 'placed' order arrives. Zero external audio files needed.
 */
(function () {
    'use strict';

    var root = document.getElementById('shop-queue-app');
    if (!root) return;

    var pollUrl = root.getAttribute('data-poll-url');
    var sinceId = parseInt(root.getAttribute('data-since-id') || '0', 10);
    var alertBtn = document.getElementById('btn-enable-alerts');
    var banner = document.getElementById('new-order-banner');
    var bannerText = document.getElementById('new-order-banner-text');
    var soundEnabled = false;
    var audioCtx = null;

    function playChime() {
        try {
            if (!audioCtx) {
                var Ctx = window.AudioContext || window.webkitAudioContext;
                if (!Ctx) return;
                audioCtx = new Ctx();
            }
            if (audioCtx.state === 'suspended') audioCtx.resume();
            var osc = audioCtx.createOscillator();
            var gain = audioCtx.createGain();
            osc.type = 'sine';
            osc.frequency.setValueAtTime(880, audioCtx.currentTime);
            osc.frequency.setValueAtTime(1174, audioCtx.currentTime + 0.14);
            gain.gain.setValueAtTime(0.18, audioCtx.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.001, audioCtx.currentTime + 0.45);
            osc.connect(gain);
            gain.connect(audioCtx.destination);
            osc.start();
            osc.stop(audioCtx.currentTime + 0.46);
        } catch (ignore) {}
    }

    if (alertBtn) {
        alertBtn.addEventListener('click', function () {
            soundEnabled = true;
            playChime();
            alertBtn.textContent = 'Alerts Active';
            alertBtn.disabled = true;
            if ('Notification' in window && Notification.permission === 'default') {
                Notification.requestPermission().catch(function () {});
            }
        });
    }

    function fmtMoney(paise) {
        var r = paise / 100;
        return '₹' + (paise % 100 === 0 ? Math.round(r) : r.toFixed(2));
    }

    function poll() {
        fetch(pollUrl + '?since=' + encodeURIComponent(sinceId), {
            headers: { 'Accept': 'application/json' }
        })
            .then(function (r) { return r.ok ? r.json() : null; })
            .then(function (data) {
                if (!data || !data.ok) return;

                if (data.stats) {
                    var elNew = document.getElementById('q-stat-new');
                    var elProg = document.getElementById('q-stat-prog');
                    var elPend = document.getElementById('q-stat-pending');
                    var elEarn = document.getElementById('q-stat-earned');
                    if (elNew) elNew.textContent = data.stats.pending_new;
                    if (elProg) elProg.textContent = data.stats.in_progress;
                    if (elPend) elPend.textContent = fmtMoney(data.stats.pending_cash_paise || 0);
                    if (elEarn) elEarn.textContent = fmtMoney(data.stats.earnings_today_paise || 0);
                }

                if (data.new_count > 0) {
                    sinceId = data.max_id || sinceId;
                    var first = data.new_orders[0];
                    banner.hidden = false;
                    bannerText.textContent = data.new_count + ' new order(s)! Latest: ' + first.order_no + ' (' + first.hostel_name + ', ' + fmtMoney(first.total_paise) + ')';
                    if (soundEnabled) playChime();
                    if ('Notification' in window && Notification.permission === 'granted') {
                        new Notification('New Print Order: ' + first.order_no, {
                            body: first.hostel_name + ' — ' + fmtMoney(first.total_paise)
                        });
                    }
                } else if (data.max_id && data.max_id > sinceId) {
                    sinceId = data.max_id;
                }
            })
            .catch(function () {});
    }

    setInterval(poll, 10000);
})();
