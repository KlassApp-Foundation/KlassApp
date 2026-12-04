/*
 * Marks entry sheet (Ledger handoff, section 3). Mounted by teacher/marks/enter.blade.php through
 * window.kaOnPageReady, so it starts on a full load and after a Livewire swap, and it cleans up its window
 * and document listeners through window.kaOnPageLeave.
 *
 * - Each mark saves by itself (Enter, Tab, leaving the field, or a pause in typing). Enter and Tab move
 *   down; Shift+Enter and Shift+Tab move up. "-" means no mark. Shift+F10 opens the row's actions.
 * - A mark above 100 is shown in the banner (role alert) and on its row, and is not sent.
 * - Offline, marks are kept in localStorage (they survive a reload) and are sent in order once the
 *   browser is back online.
 * - Every save carries the mark the browser last saw from the server ("base"). If another device changed
 *   the mark meanwhile the server answers 409; the row shows both marks and the teacher keeps one
 *   (decision D14: nothing is overwritten silently).
 * - The status line, row words, next step and figures follow the same counting rule as
 *   App\Services\Marks\MarkSheetCount: Total adds saved marks only, Average divides by every learner.
 */
(function () {
    'use strict';

    var NO_MARK = '-';
    var WORDS = {
        saved: 'Saved',
        no_mark: 'Saved · no mark',
        above_100: 'Above 100',
        not_entered: 'Not entered · counts as 0',
        not_saved_yet: 'Not saved yet',
        saving: 'Saving…',
        queued: 'Kept on this device',
        conflict: 'Changed on another device',
        not_a_mark: 'Not a mark',
    };

    function print(n) {
        var t = (Math.round(n * 100) / 100).toFixed(2).replace(/0+$/, '').replace(/\.$/, '');
        return t === '' ? '0' : t;
    }

    /** The same reading as MarkEntrySheet::normalise. */
    function normalise(raw) {
        var t = String(raw == null ? '' : raw).trim();
        if (t === '') return { value: '', error: null };
        if (t === '-' || t === '–' || t === '—' || /^abs?$/i.test(t)) return { value: NO_MARK, error: null };
        if (!/^\d+(\.\d+)?$|^\.\d+$/.test(t)) return { value: t, error: 'not_a_mark' };
        var n = parseFloat(t);
        if (n > 100) return { value: print(n), error: 'above_100' };
        return { value: print(n), error: null };
    }

    function stateOf(value) {
        if (value === '') return 'not_entered';
        if (value === NO_MARK) return 'no_mark';
        return parseFloat(value) > 100 ? 'above_100' : 'saved';
    }

    function shown(value) { return value === NO_MARK ? '–' : value; }

    function halfUp(x) { return Math.sign(x) * Math.round(Math.abs(x) + 1e-9); }

    function number(v) {
        var r = Math.round(v * 10 + 1e-9) / 10;
        var whole = r % 1 === 0;
        return r.toLocaleString('en-US', { minimumFractionDigits: whole ? 0 : 1, maximumFractionDigits: whole ? 0 : 1 });
    }

    function mount(root) {
        if (!root || root.__kaMarksMounted) return;
        root.__kaMarksMounted = true;

        var locked = root.dataset.locked === '1';
        var canWrite = root.dataset.canWrite === '1';
        var saveBase = root.dataset.saveBase;
        var storeKey = root.dataset.storeKey;
        var csrf = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';
        var bannerSlot = root.querySelector('[data-banner-slot]');
        var serverBanner = bannerSlot ? bannerSlot.innerHTML : '';
        var statusLine = root.querySelector('[data-status-line]');
        var nextStepEl = root.querySelector('[data-next-step]');
        var nextStepText = root.querySelector('#marks-next-step-text');
        var figuresEl = root.querySelector('[data-figures]');
        var submit = root.querySelector('[data-testid="marks-submit-button"]');
        var lockedFooter = nextStepEl ? nextStepEl.textContent : '';
        var timers = [];
        var flushing = false;

        var rows = Array.prototype.map.call(root.querySelectorAll('tr[data-row]'), function (tr) {
            return {
                id: tr.dataset.learner,
                name: tr.dataset.name,
                tr: tr,
                input: tr.querySelector('[data-mark-field]'),
                status: tr.querySelector('[data-save-status]'),
                conflict: tr.querySelector('[data-conflict]'),
                saved: tr.dataset.saved || '',
                phase: 'idle', // idle | saving | queued | conflict | error
                error: null,
                again: false,
                timer: null,
            };
        });
        var byId = {};
        rows.forEach(function (r) { byId[r.id] = r; });
        var inputs = rows.map(function (r) { return r.input; }).filter(Boolean);

        // ---- the offline queue (localStorage) -------------------------------------------------------
        function readQueue() {
            try { return JSON.parse(localStorage.getItem(storeKey) || '[]') || []; } catch (e) { return []; }
        }
        function writeQueue(q) {
            try {
                if (q.length) localStorage.setItem(storeKey, JSON.stringify(q));
                else localStorage.removeItem(storeKey);
            } catch (e) { /* storage full or blocked: the row still says it is not saved */ }
        }
        function enqueue(row, mark) {
            // A mark typed again while it waits keeps its place, so marks are sent in the order typed.
            var q = readQueue();
            var base = row.queuedBase != null ? row.queuedBase : row.saved;
            row.queuedBase = base;
            var entry = { id: row.id, mark: mark, base: base };
            var at = q.findIndex(function (e) { return e.id === row.id; });
            if (at >= 0) q[at] = entry; else q.push(entry);
            writeQueue(q);
            row.phase = 'queued';
        }
        function dequeue(row) {
            writeQueue(readQueue().filter(function (e) { return e.id !== row.id; }));
            row.queuedBase = null;
        }

        // ---- counting and painting ------------------------------------------------------------------
        function rowState(row) {
            if (!row.input) return stateOf(row.saved);
            if (row.phase === 'error') return row.error === 'above_100' ? 'above_100' : 'not_saved_yet';
            if (row.phase !== 'idle') return 'not_saved_yet';
            var typed = normalise(row.input.value);
            if (typed.error === 'above_100') return 'above_100';
            if (typed.error || typed.value !== row.saved) return 'not_saved_yet';
            return stateOf(row.saved);
        }

        function count() {
            var c = { saved: 0, no_mark: 0, not_saved_yet: 0, above_100: 0, not_entered: 0, learners: rows.length, total: 0 };
            rows.forEach(function (r) {
                var s = rowState(r);
                c[s]++;
                if (s === 'saved') c.total += parseFloat(r.saved) || 0;
            });
            c.average = c.learners ? halfUp(c.total / c.learners) : 0;
            return c;
        }

        function statusText(c) {
            var p = [];
            if (c.saved) p.push(c.saved + ' saved');
            if (c.no_mark) p.push(c.no_mark + ' no mark');
            if (c.not_saved_yet) p.push(c.not_saved_yet + ' not saved yet');
            if (c.above_100) p.push(c.above_100 + ' above 100');
            if (c.not_entered) p.push(c.not_entered + ' not entered (count as 0)');
            p.push('Total ' + number(c.total));
            p.push('Average ' + c.average + ' across ' + c.learners);
            return p.join(' · ');
        }

        function above() {
            return rows.filter(function (r) { return rowState(r) === 'above_100'; }).map(function (r) {
                return { name: r.name, value: r.input ? normalise(r.input.value).value : r.saved };
            });
        }

        /** The same sentences as MarkEntrySheet::nextStep. */
        function nextStep(c, offline) {
            var a = above();
            if (c.learners === 0) return ['No learners in this class yet.', false];
            if (offline) return ["Stay on this page. Submit when you're back online and every mark is saved.", false];
            if (a.length) return [a.length === 1 ? 'Change ' + a[0].name + "'s mark to 100 or less, then submit." : 'Change the marks above 100 to 100 or less, then submit.', false];
            if (c.not_entered === c.learners) return ['Type the first mark. Each mark saves by itself.', false];
            if (c.not_saved_yet) return ['Wait for every mark to save, then submit.', false];
            if (c.not_entered) return ['Keep going. Marks left empty are sent as – and count as 0.', true];
            return ['Every mark is saved. Submit them for approval.', true];
        }

        function banner(variant, role, text, testid) {
            var d = document.createElement('div');
            d.className = 'ledger-banner';
            d.dataset.variant = variant;
            d.setAttribute('role', role);
            d.dataset.testid = testid;
            d.textContent = text;
            return d;
        }

        var lastBannerKey = null;
        function paintBanner(offline) {
            if (!bannerSlot || locked) return;
            var a = above();
            var queued = readQueue().length;
            var key = JSON.stringify([a, offline, queued]);
            if (key === lastBannerKey) return;
            lastBannerKey = key;
            bannerSlot.innerHTML = '';
            if (a.length) {
                bannerSlot.appendChild(banner('error', 'alert', a.length === 1
                    ? '1 mark is above 100. ' + a[0].name + "'s mark is " + a[0].value + '. Marks are out of 100.'
                    : a.length + ' marks are above 100. Marks are out of 100.', 'marks-banner'));
            }
            if (offline) {
                bannerSlot.appendChild(banner('offline', 'status', queued
                    ? "You're offline. " + (queued === 1 ? '1 mark is kept on this device and saves by itself.' : queued + ' marks are kept on this device and save by themselves.')
                    : "You're offline. Marks you type are kept on this device and save by themselves.", 'marks-offline-banner'));
            }
            if (!a.length && !offline && serverBanner) {
                var keep = document.createElement('div');
                keep.innerHTML = serverBanner;
                Array.prototype.forEach.call(keep.querySelectorAll('[data-testid="marks-return-reason"]'), function (n) { bannerSlot.appendChild(n); });
            }
        }

        function paintRow(row) {
            if (!row.input) return;
            var s = rowState(row);
            var word;
            if (row.phase === 'saving') word = 'saving';
            else if (row.phase === 'queued') word = 'queued';
            else if (row.phase === 'conflict') word = 'conflict';
            else if (row.phase === 'error' && row.error === 'not_a_mark') word = 'not_a_mark';
            else word = s;
            row.status.textContent = WORDS[word];
            row.status.dataset.state = word === 'saving' || word === 'queued' ? 'not_saved_yet' : word;
            row.input.setAttribute('aria-invalid', s === 'above_100' || word === 'not_a_mark' ? 'true' : 'false');
            row.tr.dataset.state = s;
            row.tr.dataset.saved = row.saved;
        }

        function paint() {
            var offline = !navigator.onLine;
            rows.forEach(paintRow);
            var c = count();
            if (statusLine) statusLine.textContent = statusText(c);
            if (figuresEl) figuresEl.textContent = 'Total ' + number(c.total) + ' · Average ' + c.average + ' across ' + c.learners + ' ' + (c.learners === 1 ? 'learner' : 'learners');
            paintBanner(offline);
            if (locked) return;
            var step = nextStep(c, offline);
            if (nextStepEl) nextStepEl.textContent = step[0];
            if (nextStepText) nextStepText.textContent = step[0];
            if (submit) submit.disabled = !(step[1] && canWrite && (c.saved + c.no_mark) > 0);
        }

        // ---- saving ---------------------------------------------------------------------------------
        function post(row, mark, base) {
            var body = new URLSearchParams();
            body.set('mark', mark);
            body.set('base', base);
            return fetch(saveBase + '/' + encodeURIComponent(row.id), {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' },
                body: body,
            }).then(function (res) {
                return res.json().catch(function () { return {}; }).then(function (json) { return { status: res.status, json: json }; });
            });
        }

        function settle(row, value) {
            row.saved = value;
            row.phase = 'idle';
            row.error = null;
            dequeue(row);
            if (document.activeElement !== row.input || normalise(row.input.value).value === value) row.input.value = shown(value);
        }

        function send(row, mark, base) {
            row.phase = 'saving';
            paint();
            return post(row, mark, base).then(function (r) {
                if (r.status === 200) {
                    settle(row, r.json.value != null ? r.json.value : mark);
                } else if (r.status === 409) {
                    dequeue(row);
                    showConflict(row, r.json);
                } else if (r.status === 422) {
                    dequeue(row);
                    row.phase = 'error';
                    row.error = r.json.error || 'not_a_mark';
                } else if (r.status === 423) {
                    dequeue(row);
                    row.phase = 'error';
                    row.error = 'locked';
                    lockedNotice(r.json.message);
                } else {
                    // A session that ended (419) or a server error: keep the mark on this device.
                    enqueue(row, mark);
                }
            }, function () {
                enqueue(row, mark);
            }).then(function () {
                paint();
                if (row.again && row.phase === 'idle') { row.again = false; commit(row); }
            });
        }

        function commit(row) {
            if (!row.input || locked) return;
            clearTimeout(row.timer);
            if (row.phase === 'conflict') return; // the teacher chooses first
            if (row.phase === 'saving') { row.again = true; return; }
            var typed = normalise(row.input.value);
            if (typed.error) {
                row.phase = 'error';
                row.error = typed.error;
                paint();
                return;
            }
            if (row.phase === 'error') { row.phase = 'idle'; row.error = null; }
            if (typed.value === row.saved && row.phase !== 'queued') { paint(); return; }
            if (typed.value === row.saved && row.phase === 'queued') { dequeue(row); row.phase = 'idle'; paint(); return; }
            if (!navigator.onLine) { enqueue(row, typed.value); paint(); return; }
            var base = row.queuedBase != null ? row.queuedBase : row.saved;
            send(row, typed.value, base);
        }

        function flush() {
            if (flushing || !navigator.onLine || locked) return;
            var q = readQueue();
            if (!q.length) { paint(); return; }
            flushing = true;
            var chain = Promise.resolve();
            q.forEach(function (entry) {
                var row = byId[entry.id];
                if (!row || !row.input) return;
                chain = chain.then(function () {
                    if (row.phase === 'conflict') return;
                    row.queuedBase = entry.base;
                    return send(row, entry.mark, entry.base);
                });
            });
            chain.then(function () { flushing = false; paint(); }, function () { flushing = false; paint(); });
        }

        // ---- conflict on the row (D14) --------------------------------------------------------------
        function showConflict(row, data) {
            row.phase = 'conflict';
            var mine = data.mine != null ? data.mine : normalise(row.input.value).value;
            var stored = data.stored != null ? data.stored : '';
            var label = function (v) { return v === '' ? 'empty' : v === NO_MARK ? 'no mark' : v; };
            var who = data.changed_by ? ' by ' + data.changed_by : '';
            var when = data.changed_at ? ' at ' + data.changed_at : '';
            var box = row.conflict;
            box.innerHTML = '';
            var p = document.createElement('p');
            p.textContent = 'This mark was changed on another device' + who + when + '. Yours: ' + label(mine) + '. Saved: ' + label(stored) + '. Which one do you keep?';
            var choices = document.createElement('div');
            choices.className = 'ledger-conflict__choices';
            var keepMine = document.createElement('button');
            keepMine.type = 'button';
            keepMine.className = 'ledger-btn';
            keepMine.dataset.variant = 'primary';
            keepMine.dataset.keep = 'mine';
            keepMine.textContent = 'Keep ' + label(mine) + ' (yours)';
            var keepStored = document.createElement('button');
            keepStored.type = 'button';
            keepStored.className = 'ledger-btn';
            keepStored.dataset.keep = 'stored';
            keepStored.textContent = 'Keep ' + label(stored) + ' (saved)';
            choices.appendChild(keepMine);
            choices.appendChild(keepStored);
            box.appendChild(p);
            box.appendChild(choices);
            box.hidden = false;
            row.input.value = shown(mine);
            keepMine.addEventListener('click', function () {
                box.hidden = true;
                row.saved = stored;
                row.queuedBase = null;
                row.phase = 'idle';
                row.input.value = shown(mine);
                send(row, mine, stored);
                row.input.focus();
            });
            keepStored.addEventListener('click', function () {
                box.hidden = true;
                settle(row, stored);
                row.input.value = shown(stored);
                paint();
                row.input.focus();
            });
        }

        function lockedNotice(message) {
            if (!bannerSlot) return;
            lastBannerKey = null;
            bannerSlot.innerHTML = '';
            bannerSlot.appendChild(banner('info', 'status', (message || 'These marks are locked.') + ' Reload the page to see them.', 'marks-banner'));
        }

        // ---- keyboard -------------------------------------------------------------------------------
        function move(row, step) {
            var i = inputs.indexOf(row.input) + step;
            if (i >= 0 && i < inputs.length) { inputs[i].focus(); inputs[i].select(); return true; }
            return false;
        }

        rows.forEach(function (row) {
            if (!row.input) return;
            row.input.addEventListener('keydown', function (e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    commit(row);
                    move(row, e.shiftKey ? -1 : 1);
                } else if (e.key === 'Tab') {
                    commit(row);
                    if (move(row, e.shiftKey ? -1 : 1)) e.preventDefault();
                } else if (e.key === 'F10' && e.shiftKey || e.key === 'ContextMenu') {
                    e.preventDefault();
                    openMenu(row.tr.querySelector('[data-row-menu]'));
                } else if (e.key === 'Escape' && row.phase !== 'saving') {
                    row.input.value = shown(row.saved);
                    if (row.phase === 'error') { row.phase = 'idle'; row.error = null; }
                    paint();
                }
            });
            row.input.addEventListener('input', function () {
                if (row.phase === 'error') { row.phase = 'idle'; row.error = null; }
                paint();
                clearTimeout(row.timer);
                row.timer = setTimeout(function () { commit(row); }, 1200);
            });
            row.input.addEventListener('blur', function () { commit(row); });
        });

        // ---- the row menu ---------------------------------------------------------------------------
        var openButton = null;
        function closeMenu(focusButton) {
            if (!openButton) return;
            var m = openButton.nextElementSibling;
            m.hidden = true;
            openButton.setAttribute('aria-expanded', 'false');
            if (focusButton) openButton.focus();
            openButton = null;
        }
        function openMenu(button) {
            if (!button) return;
            closeMenu(false);
            var m = button.nextElementSibling;
            m.hidden = false;
            button.setAttribute('aria-expanded', 'true');
            openButton = button;
            var first = m.querySelector('[role="menuitem"]');
            if (first) first.focus();
        }

        root.querySelectorAll('[data-row-menu]').forEach(function (button) {
            var menu = button.nextElementSibling;
            var row = byId[button.closest('tr').dataset.learner];
            button.addEventListener('click', function () {
                if (openButton === button) closeMenu(true); else openMenu(button);
            });
            menu.addEventListener('keydown', function (e) {
                var items = Array.prototype.slice.call(menu.querySelectorAll('[role="menuitem"]'));
                var i = items.indexOf(document.activeElement);
                if (e.key === 'ArrowDown') { e.preventDefault(); items[(i + 1) % items.length].focus(); }
                else if (e.key === 'ArrowUp') { e.preventDefault(); items[(i - 1 + items.length) % items.length].focus(); }
                else if (e.key === 'Escape' || e.key === 'Tab') { e.preventDefault(); closeMenu(true); }
            });
            menu.addEventListener('click', function (e) {
                var item = e.target.closest('[data-action]');
                if (!item) return;
                var action = item.dataset.action;
                closeMenu(false);
                if (action === 'history') { showHistory(row, item.dataset.historyUrl); return; }
                if (!row.input) return;
                row.input.value = action === 'no-mark' ? '–' : '';
                if (row.phase === 'error') { row.phase = 'idle'; row.error = null; }
                commit(row);
                row.input.focus();
            });
        });

        function onDocClick(e) {
            if (openButton && !openButton.parentNode.contains(e.target)) closeMenu(false);
        }
        document.addEventListener('click', onDocClick);

        // ---- history --------------------------------------------------------------------------------
        var dialog = root.querySelector('[data-history-dialog]');
        var historyList = dialog && dialog.querySelector('[data-history-list]');
        var historyTitle = dialog && dialog.querySelector('[data-history-title]');
        var historyReturn = null;
        function showHistory(row, url) {
            if (!dialog) return;
            historyReturn = row.input || row.tr.querySelector('[data-row-menu]');
            historyTitle.textContent = 'History · ' + row.name;
            historyList.innerHTML = '<li>Loading…</li>';
            if (typeof dialog.showModal === 'function') dialog.showModal(); else dialog.setAttribute('open', '');
            fetch(url, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
                .then(function (r) { return r.json(); })
                .then(function (json) {
                    historyList.innerHTML = '';
                    var entries = (json && json.entries) || [];
                    if (!entries.length) {
                        var none = document.createElement('li');
                        none.textContent = 'No changes yet.';
                        historyList.appendChild(none);
                    }
                    entries.forEach(function (en) {
                        var li = document.createElement('li');
                        li.textContent = en.when + ' · ' + (en.who || 'Someone') + ': ' + en.from + ' → ' + en.to;
                        historyList.appendChild(li);
                    });
                }, function () {
                    historyList.innerHTML = '';
                    var li = document.createElement('li');
                    li.textContent = "History could not load. Check your connection and try again.";
                    historyList.appendChild(li);
                });
        }
        if (dialog) {
            dialog.querySelector('[data-history-close]').addEventListener('click', function () { dialog.close(); });
            dialog.addEventListener('close', function () { if (historyReturn) historyReturn.focus(); });
        }

        // ---- Ask Toshi, submit, online/offline ------------------------------------------------------
        var askToshi = root.querySelector('[data-ask-toshi]');
        if (askToshi && document.querySelector('[data-toshi-root]') && typeof window.toshiSetCollapsed === 'function') {
            askToshi.hidden = false;
            askToshi.addEventListener('click', function () { window.toshiSetCollapsed(false); });
        }

        var form = root.querySelector('[data-submit-form]');
        if (form) {
            form.addEventListener('submit', function (e) {
                if (submit && submit.disabled) { e.preventDefault(); return; }
                if (readQueue().length || rows.some(function (r) { return r.phase !== 'idle'; })) { e.preventDefault(); paint(); }
            });
        }

        function onOnline() { lastBannerKey = null; paint(); flush(); }
        function onOffline() { lastBannerKey = null; paint(); }
        window.addEventListener('online', onOnline);
        window.addEventListener('offline', onOffline);

        if (typeof window.kaOnPageLeave === 'function') {
            window.kaOnPageLeave(function () {
                window.removeEventListener('online', onOnline);
                window.removeEventListener('offline', onOffline);
                document.removeEventListener('click', onDocClick);
                rows.forEach(function (r) { clearTimeout(r.timer); });
                timers.forEach(clearTimeout);
            });
        }

        // ---- first paint: marks kept on this device from before a reload ----------------------------
        if (!locked) {
            readQueue().forEach(function (entry) {
                var row = byId[entry.id];
                if (!row || !row.input) return;
                row.input.value = shown(entry.mark);
                row.queuedBase = entry.base;
                row.phase = 'queued';
            });
        }
        paint();
        flush();
    }

    window.KaMarksEntry = { mount: mount, normalise: normalise };

    // After a swap this file can finish loading after the page's inline kaOnPageReady call has run, so it
    // mounts the sheet itself as well; mount() runs once per sheet.
    if (document.readyState !== 'loading') {
        var sheet = document.querySelector('[data-marks-sheet]');
        if (sheet) mount(sheet);
    }
})();
