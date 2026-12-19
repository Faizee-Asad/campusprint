/**
 * CampusPrint — Milestone 5 New Order Client App
 *
 * Features:
 *  - Drag & drop + mobile file upload with XHR progress bar
 *  - Browser-side pdf.js page counting & first-page thumbnail preview (PDF/images)
 *  - Mirrored JS pricing engine (server recalculates and is source of truth)
 *  - Girls hostel cut-off safety warning & slot enforcement
 *  - Sticky mobile bottom total bar
 */
(function () {
    'use strict';

    var appEl = document.getElementById('order-app');
    if (!appEl || !window.__ORDER_CATALOG__) return;

    var catalog = window.__ORDER_CATALOG__;
    var uploadUrl = appEl.getAttribute('data-upload-url');
    var removeUrl = appEl.getAttribute('data-remove-url');
    var submitUrl = appEl.getAttribute('data-submit-url');

    var hostelSelect = document.getElementById('ord-hostel');
    var shopSelect   = document.getElementById('ord-shop');
    var roomInput    = document.getElementById('ord-room');
    var slotSelect   = document.getElementById('ord-slot');
    var paySelect    = document.getElementById('ord-payment');
    var notesInput   = document.getElementById('ord-notes');
    var confCheck    = document.getElementById('ord-confidential');
    var termsCheck   = document.getElementById('ord-terms');
    var dropzone     = document.getElementById('dropzone');
    var fileInput    = document.getElementById('file-input');
    var filesList    = document.getElementById('files-list');
    var progressWrap = document.getElementById('upload-progress-wrap');
    var progressBar  = document.getElementById('upload-progress-bar');
    var uploadStatus = document.getElementById('upload-status-text');
    var errorBanner  = document.getElementById('order-error');
    var cutoffWarn   = document.getElementById('cutoff-warning');
    var safetyBadge  = document.getElementById('hostel-safety-badge');
    var confirmBadge = document.getElementById('confirm-price-badge');
    var placeBtn     = document.getElementById('btn-place-order');
    var stickyBtn    = document.getElementById('btn-sticky-submit');

    // Configure pdf.js worker if CDN loaded
    if (window.pdfjsLib && window.pdfjsLib.GlobalWorkerOptions) {
        window.pdfjsLib.GlobalWorkerOptions.workerSrc =
            'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
    }

    var state = {
        files: [], // Each: { token, name, ext, size, mime, pageCount, pageRange, needsConfirm, thumbUrl, colorMode, side, paperSize, paperType, copies, pps, orientation, bindingServiceId, lamination }
        lastTotalPaise: 0
    };

    function csrfToken() {
        var meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute('content') : '';
    }

    function fmtMoney(paise) {
        var r = paise / 100;
        return '₹' + (paise % 100 === 0 ? Math.round(r) : r.toFixed(2));
    }

    function showError(msg) {
        if (!msg) {
            errorBanner.hidden = true;
            errorBanner.textContent = '';
            return;
        }
        errorBanner.hidden = false;
        errorBanner.textContent = msg;
        errorBanner.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    function currentHostel() {
        return catalog.hostels[hostelSelect.value] || null;
    }

    function currentShop() {
        var h = currentHostel();
        if (!h || !h.shops) return null;
        var sid = parseInt(shopSelect.value, 10);
        return h.shops.find(function (s) { return s.id === sid; }) || h.shops[0] || null;
    }

    function populateShops() {
        var h = currentHostel();
        shopSelect.innerHTML = '';

        if (!h || !h.shops || h.shops.length === 0) {
            var opt = document.createElement('option');
            opt.value = '';
            opt.textContent = 'No shops serve this hostel yet';
            shopSelect.appendChild(opt);
            shopSelect.disabled = true;
        } else {
            shopSelect.disabled = false;
            h.shops.forEach(function (s) {
                var opt = document.createElement('option');
                opt.value = String(s.id);
                opt.textContent = s.name + (s.is_online ? ' (Online)' : ' (Offline)');
                shopSelect.appendChild(opt);
            });
        }

        // Safety badge & cut-off warning
        if (h) {
            safetyBadge.textContent = h.handover_point || 'Gate handover';
            if (h.is_past_cutoff && h.cutoff_time) {
                cutoffWarn.hidden = false;
                cutoffWarn.textContent = 'Same-day deliveries to ' + h.name + ' closed at ' + h.cutoff_time + '. Switched to Tomorrow morning.';
                slotSelect.value = 'tomorrow_morning';
                slotSelect.querySelector('option[value="asap"]').disabled = true;
                slotSelect.querySelector('option[value="today_evening"]').disabled = true;
            } else {
                cutoffWarn.hidden = true;
                slotSelect.querySelector('option[value="asap"]').disabled = false;
                slotSelect.querySelector('option[value="today_evening"]').disabled = false;
            }
        }

        renderFiles();
        recalcPrice();
    }

    // Parse page range identically to PHP PricingEngine::parsePageRange
    function parsePageRange(raw, maxPages) {
        maxPages = Math.max(1, parseInt(maxPages, 10) || 1);
        var clean = String(raw || '').trim().toLowerCase();
        if (clean === '' || clean === 'all') return { ok: true, count: maxPages };
        if (!/^[\d\s,\-]+$/.test(clean)) return { ok: false, count: 0 };

        var seen = {};
        var parts = clean.split(',').map(function (s) { return s.trim(); }).filter(Boolean);
        for (var i = 0; i < parts.length; i++) {
            var part = parts[i];
            if (part.indexOf('-') !== -1) {
                var b = part.split('-');
                if (b.length !== 2) return { ok: false, count: 0 };
                var start = parseInt(b[0], 10);
                var end = parseInt(b[1], 10);
                if (isNaN(start) || isNaN(end) || start < 1 || end < start || end > maxPages) return { ok: false, count: 0 };
                for (var p = start; p <= end; p++) seen[p] = true;
            } else {
                var num = parseInt(part, 10);
                if (isNaN(num) || num < 1 || num > maxPages) return { ok: false, count: 0 };
                seen[num] = true;
            }
        }
        var count = Object.keys(seen).length;
        return count > 0 ? { ok: true, count: count } : { ok: false, count: 0 };
    }

    function findSlabRate(rateCards, colorMode, side, paperSize, count) {
        var bestMin = -1;
        var bestRate = null;
        for (var i = 0; i < rateCards.length; i++) {
            var rc = rateCards[i];
            if (rc.color_mode !== colorMode || rc.side !== side || rc.paper_size !== paperSize) continue;
            var min = parseInt(rc.min_pages, 10);
            var max = (rc.max_pages === null || rc.max_pages === '') ? null : parseInt(rc.max_pages, 10);
            if (min <= count && (max === null || max >= count) && min > bestMin) {
                bestMin = min;
                bestRate = parseInt(rc.price_paise, 10);
            }
        }
        return bestRate;
    }

    function recalcPrice() {
        var shop = currentShop();
        var sumSub = document.getElementById('sum-subtotal');
        var sumDel = document.getElementById('sum-delivery');
        var sumExpRow = document.getElementById('sum-express-row');
        var sumExp = document.getElementById('sum-express');
        var sumPlatRow = document.getElementById('sum-platform-row');
        var sumPlat = document.getElementById('sum-platform');
        var sumTotal = document.getElementById('sum-total');
        var stickyTotal = document.getElementById('sticky-total');

        if (!shop || state.files.length === 0) {
            sumSub.textContent = '₹0';
            sumDel.textContent = '₹0';
            sumExpRow.hidden = true;
            sumPlatRow.hidden = true;
            sumTotal.textContent = '₹0';
            stickyTotal.textContent = '₹0';
            confirmBadge.hidden = true;
            state.lastTotalPaise = 0;
            placeBtn.disabled = true;
            stickyBtn.disabled = true;
            return;
        }

        var bindingMap = {};
        var lamUnitPaise = 0;
        (shop.services || []).forEach(function (sv) {
            bindingMap[String(sv.id)] = sv;
            if (sv.category === 'lamination' && lamUnitPaise === 0) {
                lamUnitPaise = parseInt(sv.price_paise, 10);
            }
        });

        var subtotal = 0;
        var needsConfirm = false;
        var valid = true;

        state.files.forEach(function (f, idx) {
            if (f.needsConfirm) needsConfirm = true;
            var lineEl = document.getElementById('line-price-' + idx);
            var parsed = parsePageRange(f.pageRange, f.pageCount);
            if (!parsed.ok) {
                valid = false;
                if (lineEl) lineEl.textContent = 'Bad range';
                return;
            }

            var effSides = Math.ceil(parsed.count / f.pps);
            var totalSides = effSides * f.copies;
            var physSheets = f.side === 'double' ? Math.ceil(totalSides / 2) : totalSides;
            var slabCount = (f.side === 'double' && shop.slab_basis === 'sheet') ? physSheets : totalSides;

            var unitRate = findSlabRate(shop.rate_cards || [], f.colorMode, f.side, f.paperSize, slabCount);
            if (unitRate === null) {
                valid = false;
                if (lineEl) lineEl.textContent = 'No rate';
                return;
            }

            var linePaise = totalSides * unitRate;
            if (f.bindingServiceId && bindingMap[String(f.bindingServiceId)]) {
                linePaise += parseInt(bindingMap[String(f.bindingServiceId)].price_paise, 10) * f.copies;
            }
            if (f.lamination && lamUnitPaise > 0) {
                linePaise += lamUnitPaise * physSheets;
            }

            subtotal += linePaise;
            if (lineEl) lineEl.textContent = fmtMoney(linePaise);
        });

        var delFee = shop.delivery_fee_paise || 0;
        if (shop.free_delivery_above_paise && shop.free_delivery_above_paise > 0 && subtotal >= shop.free_delivery_above_paise) {
            delFee = 0;
        }
        var expFee = slotSelect.value === 'asap' ? (shop.express_fee_paise || 0) : 0;
        var platFee = catalog.platformFeePaise || 0;
        var rawTotal = Math.max(0, subtotal + delFee + expFee + platFee);
        var roundedTotal = Math.round(rawTotal / 100) * 100;

        sumSub.textContent = fmtMoney(subtotal);
        sumDel.textContent = delFee === 0 && (shop.delivery_fee_paise || 0) > 0 ? 'FREE' : fmtMoney(delFee);
        sumExpRow.hidden = expFee === 0;
        sumExp.textContent = fmtMoney(expFee);
        sumPlatRow.hidden = platFee === 0;
        sumPlat.textContent = fmtMoney(platFee);
        sumTotal.textContent = fmtMoney(roundedTotal);
        stickyTotal.textContent = fmtMoney(roundedTotal);
        confirmBadge.hidden = !needsConfirm;

        state.lastTotalPaise = roundedTotal;
        var canSubmit = valid && state.files.length > 0;
        placeBtn.disabled = !canSubmit;
        stickyBtn.disabled = !canSubmit;
    }

    function renderFiles() {
        var shop = currentShop();
        var bindings = shop ? (shop.services || []).filter(function (s) { return s.category === 'binding'; }) : [];
        var hasLam = shop ? (shop.services || []).some(function (s) { return s.category === 'lamination'; }) : false;

        filesList.innerHTML = '';
        state.files.forEach(function (f, idx) {
            var card = document.createElement('div');
            card.className = 'file-option-card';

            var bindingOpts = '<option value="">None</option>' + bindings.map(function (b) {
                var sel = String(f.bindingServiceId || '') === String(b.id) ? ' selected' : '';
                return '<option value="' + b.id + '"' + sel + '>' + escapeHtml(b.name) + ' (' + fmtMoney(b.price_paise) + ')</option>';
            }).join('');

            var thumbHtml = f.thumbUrl
                ? '<img src="' + f.thumbUrl + '" alt="Preview" class="file-thumb">'
                : '<div class="file-thumb file-thumb-icon">' + escapeHtml(f.ext.toUpperCase()) + '</div>';

            card.innerHTML =
                '<div class="file-card-top">' +
                    thumbHtml +
                    '<div class="file-meta">' +
                        '<strong>' + escapeHtml(f.name) + '</strong>' +
                        '<div class="text-muted">' + (f.size / 1024 / 1024).toFixed(2) + ' MB &middot; ' + f.pageCount + ' page(s)</div>' +
                    '</div>' +
                    '<div class="file-price-box">' +
                        '<strong id="line-price-' + idx + '">₹0</strong>' +
                        '<button type="button" class="link-btn text-danger" data-remove-idx="' + idx + '">Remove</button>' +
                    '</div>' +
                '</div>' +
                '<div class="file-opts-grid">' +
                    '<div class="field"><label>Color</label><select data-idx="' + idx + '" data-field="colorMode">' +
                        '<option value="bw"' + (f.colorMode === 'bw' ? ' selected' : '') + '>B/W</option>' +
                        '<option value="color"' + (f.colorMode === 'color' ? ' selected' : '') + '>Color</option>' +
                        '<option value="color_photo"' + (f.colorMode === 'color_photo' ? ' selected' : '') + '>Color Photo</option>' +
                    '</select></div>' +
                    '<div class="field"><label>Sides</label><select data-idx="' + idx + '" data-field="side">' +
                        '<option value="single"' + (f.side === 'single' ? ' selected' : '') + '>Single</option>' +
                        '<option value="double"' + (f.side === 'double' ? ' selected' : '') + '>Double</option>' +
                    '</select></div>' +
                    '<div class="field"><label>Size</label><select data-idx="' + idx + '" data-field="paperSize">' +
                        '<option value="A4"' + (f.paperSize === 'A4' ? ' selected' : '') + '>A4</option>' +
                        '<option value="A3"' + (f.paperSize === 'A3' ? ' selected' : '') + '>A3</option>' +
                        '<option value="Legal"' + (f.paperSize === 'Legal' ? ' selected' : '') + '>Legal</option>' +
                    '</select></div>' +
                    '<div class="field"><label>Copies</label><input type="number" min="1" max="500" value="' + f.copies + '" data-idx="' + idx + '" data-field="copies"></div>' +
                    '<div class="field"><label>Pages (total)</label><input type="number" min="1" max="2000" value="' + f.pageCount + '" data-idx="' + idx + '" data-field="pageCount"></div>' +
                    '<div class="field"><label>Page range</label><input type="text" value="' + escapeHtml(f.pageRange) + '" placeholder="All or 1-5, 8" data-idx="' + idx + '" data-field="pageRange"></div>' +
                    '<div class="field"><label>Pages/sheet</label><select data-idx="' + idx + '" data-field="pps">' +
                        '<option value="1"' + (f.pps === 1 ? ' selected' : '') + '>1</option>' +
                        '<option value="2"' + (f.pps === 2 ? ' selected' : '') + '>2</option>' +
                        '<option value="4"' + (f.pps === 4 ? ' selected' : '') + '>4</option>' +
                    '</select></div>' +
                    '<div class="field"><label>Orientation</label><select data-idx="' + idx + '" data-field="orientation">' +
                        '<option value="portrait"' + (f.orientation === 'portrait' ? ' selected' : '') + '>Portrait</option>' +
                        '<option value="landscape"' + (f.orientation === 'landscape' ? ' selected' : '') + '>Landscape</option>' +
                    '</select></div>' +
                    '<div class="field"><label>Paper type</label><select data-idx="' + idx + '" data-field="paperType">' +
                        '<option value="normal"' + (f.paperType === 'normal' ? ' selected' : '') + '>Normal</option>' +
                        '<option value="bond"' + (f.paperType === 'bond' ? ' selected' : '') + '>Bond</option>' +
                    '</select></div>' +
                    '<div class="field"><label>Binding</label><select data-idx="' + idx + '" data-field="bindingServiceId">' + bindingOpts + '</select></div>' +
                '</div>' +
                '<div class="file-flags-row">' +
                    (hasLam ? '<label class="checkbox-row"><input type="checkbox" data-idx="' + idx + '" data-field="lamination"' + (f.lamination ? ' checked' : '') + '><span>Add lamination</span></label>' : '') +
                    '<label class="checkbox-row"><input type="checkbox" data-idx="' + idx + '" data-field="needsConfirm"' + (f.needsConfirm ? ' checked' : '') + '><span>Let shop confirm page count</span></label>' +
                '</div>';

            filesList.appendChild(card);
        });
    }

    function escapeHtml(s) {
        return String(s).replace(/[&<>"']/g, function (ch) {
            return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[ch];
        });
    }

    // Inspect PDF page count & first-page thumbnail with pdf.js (client-side, zero server load)
    async function inspectPdf(file) {
        if (!window.pdfjsLib) return { pages: 1, thumb: null, manual: true };
        try {
            var buf = await file.arrayBuffer();
            var doc = await window.pdfjsLib.getDocument({ data: buf }).promise;
            var page = await doc.getPage(1);
            var vp = page.getViewport({ scale: 0.35 });
            var canvas = document.createElement('canvas');
            canvas.width = vp.width;
            canvas.height = vp.height;
            await page.render({ canvasContext: canvas.getContext('2d'), viewport: vp }).promise;
            return { pages: doc.numPages, thumb: canvas.toDataURL('image/png'), manual: false };
        } catch (err) {
            return { pages: 1, thumb: null, manual: true };
        }
    }

    function uploadSingleFile(file) {
        return new Promise(function (resolve, reject) {
            var xhr = new XMLHttpRequest();
            var fd = new FormData();
            fd.append('file', file);

            xhr.open('POST', uploadUrl, true);
            xhr.setRequestHeader('X-CSRF-Token', csrfToken());
            xhr.setRequestHeader('Accept', 'application/json');

            xhr.upload.onprogress = function (e) {
                if (e.lengthComputable) {
                    var pct = Math.round((e.loaded / e.total) * 100);
                    progressBar.style.width = pct + '%';
                    uploadStatus.textContent = 'Uploading ' + file.name + ' (' + pct + '%)';
                }
            };

            xhr.onload = function () {
                var data = {};
                try { data = JSON.parse(xhr.responseText); } catch (e) {}
                if (xhr.status >= 200 && xhr.status < 300 && data.ok) {
                    resolve(data);
                } else {
                    reject(new Error(data.message || data.error || 'Upload failed'));
                }
            };

            xhr.onerror = function () {
                reject(new Error('Network error while uploading ' + file.name));
            };

            xhr.send(fd);
        });
    }

    async function handleFiles(fileList) {
        showError('');
        var files = Array.prototype.slice.call(fileList || []);
        if (!files.length) return;

        var totalSoFar = state.files.reduce(function (s, f) { return s + f.size; }, 0);
        progressWrap.hidden = false;

        for (var i = 0; i < files.length; i++) {
            var file = files[i];
            if (file.size > catalog.maxFileBytes) {
                showError(file.name + ' exceeds the 20 MB per-file limit.');
                continue;
            }
            if (totalSoFar + file.size > catalog.maxOrderBytes) {
                showError('Order exceeds the 50 MB total limit.');
                break;
            }

            try {
                progressBar.style.width = '5%';
                var uploaded = await uploadSingleFile(file);
                var pageCount = 1;
                var thumbUrl = null;
                var needsConfirm = !!uploaded.needs_manual;

                if (uploaded.ext === 'pdf') {
                    var info = await inspectPdf(file);
                    pageCount = info.pages;
                    thumbUrl = info.thumb;
                    if (info.manual) needsConfirm = true;
                } else if (uploaded.ext === 'jpg' || uploaded.ext === 'jpeg' || uploaded.ext === 'png') {
                    thumbUrl = URL.createObjectURL(file);
                }

                totalSoFar += uploaded.size;
                state.files.push({
                    token: uploaded.upload_token,
                    name: uploaded.original_name,
                    ext: uploaded.ext,
                    size: uploaded.size,
                    mime: uploaded.mime,
                    pageCount: pageCount,
                    pageRange: '',
                    needsConfirm: needsConfirm,
                    thumbUrl: thumbUrl,
                    colorMode: 'bw',
                    side: 'single',
                    paperSize: 'A4',
                    paperType: 'normal',
                    copies: 1,
                    pps: 1,
                    orientation: 'portrait',
                    bindingServiceId: '',
                    lamination: false
                });
            } catch (err) {
                showError(err.message);
            }
        }

        progressWrap.hidden = true;
        progressBar.style.width = '0%';
        uploadStatus.textContent = '';
        fileInput.value = '';
        renderFiles();
        recalcPrice();
    }

    async function submitOrder() {
        showError('');
        var h = currentHostel();
        var s = currentShop();
        if (!h || !s) { showError('Please select a valid hostel and print shop.'); return; }
        if (!roomInput.value.trim()) { showError('Please enter your Room / Block details.'); roomInput.focus(); return; }
        if (state.files.length === 0) { showError('Please upload at least one file.'); return; }
        if (!termsCheck.checked) { showError('Please accept the Terms & Content Policy checkbox.'); return; }

        placeBtn.disabled = true;
        stickyBtn.disabled = true;
        placeBtn.textContent = 'Placing Order...';

        try {
            var payload = {
                hostel_id: h.id,
                shop_id: s.id,
                room_info: roomInput.value.trim(),
                delivery_slot: slotSelect.value,
                payment_mode: paySelect.value,
                notes: notesInput.value.trim(),
                confidential: confCheck.checked ? 1 : 0,
                accept_terms: termsCheck.checked ? 1 : 0,
                expected_total_paise: state.lastTotalPaise,
                items: state.files.map(function (f) {
                    return {
                        upload_token: f.token,
                        page_count: f.pageCount,
                        page_range: f.pageRange,
                        needs_page_confirm: f.needsConfirm ? 1 : 0,
                        color_mode: f.colorMode,
                        side: f.side,
                        paper_size: f.paperSize,
                        paper_type: f.paperType,
                        copies: f.copies,
                        pages_per_sheet: f.pps,
                        orientation: f.orientation,
                        binding_service_id: f.bindingServiceId || null,
                        lamination: f.lamination ? 1 : 0
                    };
                })
            };

            var res = await window.cpFetch(submitUrl, { method: 'POST', body: payload });
            window.location.href = res.redirect;
        } catch (err) {
            showError(err.message);
            placeBtn.textContent = 'Place Order';
            recalcPrice();
        }
    }

    // Event bindings
    hostelSelect.addEventListener('change', populateShops);
    shopSelect.addEventListener('change', function () { renderFiles(); recalcPrice(); });
    slotSelect.addEventListener('change', recalcPrice);

    dropzone.addEventListener('click', function () { fileInput.click(); });
    dropzone.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); fileInput.click(); } });
    fileInput.addEventListener('change', function () { handleFiles(fileInput.files); });

    ['dragenter', 'dragover'].forEach(function (ev) {
        dropzone.addEventListener(ev, function (e) { e.preventDefault(); dropzone.classList.add('is-drag'); });
    });
    ['dragleave', 'drop'].forEach(function (ev) {
        dropzone.addEventListener(ev, function (e) { e.preventDefault(); dropzone.classList.remove('is-drag'); });
    });
    dropzone.addEventListener('drop', function (e) { handleFiles(e.dataTransfer.files); });

    filesList.addEventListener('input', function (e) {
        var el = e.target;
        var idx = parseInt(el.getAttribute('data-idx'), 10);
        var field = el.getAttribute('data-field');
        if (isNaN(idx) || !field || !state.files[idx]) return;
        if (el.type === 'checkbox') {
            state.files[idx][field] = el.checked;
        } else if (field === 'copies' || field === 'pageCount' || field === 'pps') {
            state.files[idx][field] = Math.max(1, parseInt(el.value, 10) || 1);
        } else {
            state.files[idx][field] = el.value;
        }
        recalcPrice();
    });

    filesList.addEventListener('change', function (e) {
        var el = e.target;
        if (el.hasAttribute('data-idx')) {
            var idx = parseInt(el.getAttribute('data-idx'), 10);
            var field = el.getAttribute('data-field');
            if (!isNaN(idx) && field && state.files[idx]) {
                if (el.type === 'checkbox') state.files[idx][field] = el.checked;
                else if (field === 'copies' || field === 'pageCount' || field === 'pps') state.files[idx][field] = Math.max(1, parseInt(el.value, 10) || 1);
                else state.files[idx][field] = el.value;
                recalcPrice();
            }
        }
    });

    filesList.addEventListener('click', async function (e) {
        var btn = e.target.closest('[data-remove-idx]');
        if (!btn) return;
        var idx = parseInt(btn.getAttribute('data-remove-idx'), 10);
        var removed = state.files[idx];
        if (!removed) return;
        state.files.splice(idx, 1);
        renderFiles();
        recalcPrice();
        try {
            await window.cpFetch(removeUrl, { method: 'POST', body: { upload_token: removed.token } });
        } catch (ignore) {}
    });

    placeBtn.addEventListener('click', submitOrder);
    stickyBtn.addEventListener('click', submitOrder);

    populateShops();

    // Pre-populate reorder draft from Milestone 6 one-tap reorder
    if (window.__REORDER_DRAFT__ && Array.isArray(window.__REORDER_DRAFT__.files)) {
        var draft = window.__REORDER_DRAFT__;
        if (draft.shop_id) shopSelect.value = String(draft.shop_id);
        if (draft.room_info) roomInput.value = draft.room_info;
        if (draft.payment_mode) paySelect.value = draft.payment_mode;
        if (draft.notes) notesInput.value = draft.notes;
        state.files = draft.files;
        renderFiles();
        recalcPrice();
    }
})();
