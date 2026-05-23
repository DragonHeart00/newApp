/**
 * Elev bugrapportering på view_homework: opsamler console + JS-fejl siden siden blev indlæst
 * og sender til ajax/report_homework_bug.php som KORAN_APP-log på serveren.
 *
 * Kræver window.HW.homeworkId (fra view_homework _config.php).
 */
(function () {
    'use strict';

    var MAX_ENTRIES = 250;
    var MAX_ARG_LEN = 800;
    var MAX_TOTAL_JSON = 120000;

    var buffer = [];

    function trimStr(s, max) {
        if (typeof s !== 'string') return s;
        if (s.length <= max) return s;
        return s.slice(0, max) + '…';
    }

    function formatArgs(args) {
        var parts = [];
        for (var i = 0; i < args.length; i++) {
            var a = args[i];
            try {
                if (a instanceof Error) {
                    parts.push(a.stack || a.message || String(a));
                } else if (typeof a === 'object' && a !== null) {
                    parts.push(JSON.stringify(a));
                } else {
                    parts.push(String(a));
                }
            } catch (e) {
                parts.push('[Ikke‑serialiserbar]');
            }
            parts[i] = trimStr(parts[i], MAX_ARG_LEN);
        }
        return parts.join(' ');
    }

    function push(type, payload) {
        buffer.push({
            t: Date.now(),
            type: type,
            payload: trimStr(payload, MAX_ARG_LEN * 4)
        });
        while (buffer.length > MAX_ENTRIES) {
            buffer.shift();
        }
    }

    var origLog = console.log.bind(console);
    var origInfo = console.info.bind(console);
    var origWarn = console.warn.bind(console);
    var origError = console.error.bind(console);
    var origDebug = console.debug ? console.debug.bind(console) : origLog;

    function wrap(method, tag) {
        return function () {
            try {
                push('console_' + tag, formatArgs(arguments));
            } catch (e) { /* ignore */ }
            method.apply(console, arguments);
        };
    }

    console.log = wrap(origLog, 'log');
    console.info = wrap(origInfo, 'info');
    console.warn = wrap(origWarn, 'warn');
    console.error = wrap(origError, 'error');
    if (console.debug) console.debug = wrap(origDebug, 'debug');

    window.addEventListener('error', function (ev) {
        var msg = (ev.message || 'error') + ' @ ' + (ev.filename || '') + ':' + (ev.lineno || 0) + ':' + (ev.colno || 0);
        if (ev.error && ev.error.stack) msg += '\n' + ev.error.stack;
        push('window_error', msg);
    });

    window.addEventListener('unhandledrejection', function (ev) {
        var r = ev.reason;
        var text = '';
        try {
            if (r instanceof Error) text = r.stack || r.message;
            else if (typeof r === 'object') text = JSON.stringify(r);
            else text = String(r);
        } catch (e) {
            text = String(r);
        }
        push('unhandledrejection', text);
    });

    function buildClientSnapshot() {
        var hw = window.HW || {};
        var net = null;
        if (navigator.connection) {
            net = {
                effectiveType: navigator.connection.effectiveType || null,
                downlink: navigator.connection.downlink != null ? navigator.connection.downlink : null
            };
        }
        var hints = null;
        if (navigator.userAgentData) {
            hints = {
                brands: navigator.userAgentData.brands || [],
                mobile: !!navigator.userAgentData.mobile,
                model: navigator.userAgentData.model || null
            };
        }
        return {
            pageUrl: location.href,
            homeworkId: hw.homeworkId != null ? hw.homeworkId : null,
            studentResponseId: hw.studentResponseId != null ? hw.studentResponseId : null,
            userAgent: navigator.userAgent || '',
            platform: navigator.platform || '',
            language: navigator.language || '',
            screen: {
                w: screen.width,
                h: screen.height,
                dpr: window.devicePixelRatio || 1
            },
            viewport: { w: window.innerWidth, h: window.innerHeight },
            network: net,
            clientHints: hints,
            consoleBuffer: buffer
        };
    }

    function setAlert(msg) {
        var el = document.getElementById('koranBugReportAlert');
        if (!el) return;
        if (msg) {
            el.textContent = msg;
            el.classList.remove('d-none');
        } else {
            el.textContent = '';
            el.classList.add('d-none');
        }
    }

    function setLoading(loading) {
        var btn = document.getElementById('koranBugReportSubmit');
        if (!btn) return;
        var spin = btn.querySelector('.koran-bug-submit-spinner');
        if (spin) spin.classList.toggle('d-none', !loading);
        btn.disabled = !!loading;
    }

    function init() {
        var submit = document.getElementById('koranBugReportSubmit');
        var modalEl = document.getElementById('koranBugReportModal');
        if (!submit || !modalEl) return;

        submit.addEventListener('click', function () {
            var ta = document.getElementById('koranBugReportMessage');
            var message = ta ? String(ta.value || '').trim() : '';
            if (message.length < 3) {
                setAlert('Skriv venligst lidt mere (mindst 3 tegn), så vi forstår problemet.');
                return;
            }
            setAlert('');

            var body = {
                homework_id: window.HW && window.HW.homeworkId != null ? window.HW.homeworkId : null,
                message: message,
                client: buildClientSnapshot()
            };

            var json;
            try {
                json = JSON.stringify(body);
            } catch (e) {
                setAlert('Kunne ikke forberede rapporten. Prøv igen.');
                return;
            }
            if (json.length > MAX_TOTAL_JSON) {
                var trimCount = buffer.length;
                while (json.length > MAX_TOTAL_JSON && trimCount > 20) {
                    trimCount = Math.floor(trimCount * 0.7);
                    body.client.consoleBuffer = buffer.slice(-trimCount);
                    json = JSON.stringify(body);
                }
                if (json.length > MAX_TOTAL_JSON) {
                    body.client.consoleBuffer = [];
                    json = JSON.stringify(body);
                }
            }

            setLoading(true);
            fetch('ajax/report_homework_bug.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: json,
                credentials: 'same-origin'
            })
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    setLoading(false);
                    if (data && data.success) {
                        try {
                            var Modal = window.bootstrap && window.bootstrap.Modal;
                            var inst = Modal ? Modal.getOrCreateInstance(modalEl) : null;
                            if (inst) inst.hide();
                        } catch (e) { /* ignore */ }
                        if (ta) ta.value = '';
                        alert(data.message || 'Tak — rapporten er sendt.');
                    } else {
                        setAlert((data && data.message) ? data.message : 'Kunne ikke sende rapporten.');
                    }
                })
                .catch(function () {
                    setLoading(false);
                    setAlert('Netværksfejl. Tjek din forbindelse og prøv igen.');
                });
        });

        modalEl.addEventListener('hidden.bs.modal', function () {
            setAlert('');
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
