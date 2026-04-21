/**
 * Study Planner — browser script (jQuery).
 *
 * What it does (in order):
 *  1) Load subjects + hours from api/subjects.php and api/settings.php into memory.
 *  2) Dashboard: next exam, alerts, top subjects table, workflow strip.
 *  3) Planner: build a 7-day weighted plan, fetch overrides, editable hours, save.
 *  4) Study timer + study log table + “hours this week” line.
 *
 * Subject CRUD is on subjects.php (forms), not here.
 *
 * Priority: rawPriorityScore() — higher means more urgent (sooner exam, harder topic).
 */
(function ($) {
    'use strict';

    // In-memory copy of API data (refreshed together).
    var subjectsCache = [];
    var hoursCache = null;

    /** Server-injected object: loggedIn, settings, apiPrefix (see includes/boot-script.php). */
    function boot() {
        return window.STUDY_PLANNER_BOOT || { loggedIn: false, settings: {} };
    }

    /** Prefix api/... when the app is in a subfolder. */
    function apiUrl(path) {
        var boot = window.STUDY_PLANNER_BOOT || {};
        var prefix = boot.apiPrefix || '';
        if (!prefix) {
            return path;
        }
        path = String(path).replace(/^\//, '');
        return prefix.replace(/\/?$/, '/') + path;
    }

    /** Two parallel GETs; calls done() when both finish (success or fail). */
    function refreshSubjectsAndSettings(done) {
        var pending = 2;
        var warned = false;

        function finish() {
            pending -= 1;
            if (pending <= 0 && typeof done === 'function') {
                done();
            }
        }

        $.getJSON(apiUrl('api/subjects.php'))
            .done(function (data) {
                if (data && data.ok && Array.isArray(data.subjects)) {
                    subjectsCache = data.subjects;
                }
            })
            .fail(function (xhr) {
                if (xhr.status !== 401 && !warned) {
                    warned = true;
                    alert('Could not load subjects. Check your connection or try again later.');
                }
            })
            .always(finish);

        $.getJSON(apiUrl('api/settings.php'))
            .done(function (data) {
                if (data && data.ok && data.hours_per_day != null) {
                    hoursCache = parseFloat(data.hours_per_day);
                }
            })
            .fail(function (xhr) {
                if (xhr.status !== 401 && !warned) {
                    warned = true;
                    alert('Could not load study hours. Try again later.');
                }
            })
            .always(finish);
    }

    /** Shallow copy of cached subjects (safe for callers to read). */
    function getSubjects() {
        return subjectsCache.slice();
    }

    /** Map easy/medium/hard to weights used in scoring. */
    function difficultyWeight(d) {
        var m = { easy: 1, medium: 2, hard: 3 };
        return m[String(d).toLowerCase()] || 2;
    }

    /** Whole days from today (local midnight) to exam date; never negative. */
    function daysUntilExam(dateStr) {
        var end = new Date(dateStr + 'T12:00:00');
        var start = new Date();
        start.setHours(0, 0, 0, 0);
        end.setHours(0, 0, 0, 0);
        var ms = end - start;
        return Math.max(0, Math.ceil(ms / 86400000));
    }

    /**
     * Single number for “how urgent is this subject”: days to exam, difficulty, pressure.
     * Tuned constants (120, 18, 40) are weights — change them only if you want different spread.
     */
    function rawPriorityScore(s) {
        var days = daysUntilExam(s.exam_date);
        if (days === 0) {
            days = 0.5;
        }
        var dw = difficultyWeight(s.difficulty);
        var urgency = 120 / days;
        var difficultyPart = dw * 18;
        var pressure = (dw * 40) / days;
        return urgency + difficultyPart + pressure;
    }

    /** Sort by score descending; add pct 0–100 relative to top subject. */
    function rankedSubjects(list) {
        var scored = list.map(function (s) {
            return {
                subject: s,
                score: rawPriorityScore(s),
                daysLeft: daysUntilExam(s.exam_date)
            };
        });
        scored.sort(function (a, b) {
            return b.score - a.score;
        });
        var max = scored.length ? scored[0].score : 1;
        scored.forEach(function (row) {
            row.pct = Math.max(0, Math.min(100, Math.round((row.score / max) * 100)));
        });
        return scored;
    }

    /** CSS class for difficulty pill in tables. */
    function badgeClass(diff) {
        var d = String(diff).toLowerCase();
        if (d === 'easy') {
            return 'badge-diff-easy';
        }
        if (d === 'hard') {
            return 'badge-diff-hard';
        }
        return 'badge-diff-medium';
    }

    /** Human-readable weekday + month + day for ISO date strings. */
    function formatShortDate(iso) {
        var d = new Date(iso + 'T12:00:00');
        return d.toLocaleDateString(undefined, { weekday: 'short', month: 'short', day: 'numeric' });
    }

    /** Safe text for inserting into HTML strings built by this file. */
    function escapeHtml(text) {
        var d = document.createElement('div');
        d.textContent = text == null ? '' : String(text);
        return d.innerHTML;
    }

    /** Key "YYYY-MM-DD_subjectId" → hours for quick lookup when merging overrides. */
    function overridesListToMap(list) {
        var m = {};
        if (!list || !list.length) {
            return m;
        }
        list.forEach(function (o) {
            m[String(o.slot_date) + '_' + parseInt(o.subject_id, 10)] = parseFloat(o.hours);
        });
        return m;
    }

    /** Mutate plan days in place: replace slot hours when map has a key. */
    function applyOverridesToPlanDays(days, map) {
        if (!days || !days.length) {
            return;
        }
        days.forEach(function (d) {
            (d.slots || []).forEach(function (s) {
                if (!s.subjectId) {
                    return;
                }
                var k = d.iso + '_' + s.subjectId;
                if (map[k] != null && !isNaN(map[k])) {
                    s.hours = Math.round(map[k] * 10) / 10;
                }
            });
        });
    }

    /** Cached hours, else boot snippet, else 4. */
    function getHoursPerDay() {
        if (hoursCache != null && !isNaN(hoursCache)) {
            return hoursCache;
        }
        var b = boot().settings || {};
        return parseFloat(b.hours_per_day) || 4;
    }

    /** POST JSON to api/settings.php; updates hoursCache on ok. */
    function saveHoursToServer(h, cb, errCb) {
        $.ajax({
            url: apiUrl('api/settings.php'),
            method: 'POST',
            contentType: 'application/json; charset=utf-8',
            data: JSON.stringify({ hours_per_day: h }),
            dataType: 'json'
        })
            .done(function (res) {
                if (res && res.ok) {
                    hoursCache = parseFloat(res.hours_per_day);
                    if (typeof cb === 'function') {
                        cb();
                    }
                    return;
                }
                alert((res && res.error) || 'Could not save hours. Try again.');
                if (typeof errCb === 'function') {
                    errCb();
                }
            })
            .fail(function () {
                alert('Could not save hours. Check your connection and try again.');
                if (typeof errCb === 'function') {
                    errCb();
                }
            });
    }

    /**
     * Seven calendar days from today. Top 5 subjects by score; each day only includes
     * subjects whose exam is still on/after that day. Daily hours split by score (not equal).
     * Rounding can miss the daily total by 0.1 h — drift is added to the highest-score slot.
     */
    function buildWeeklyPlan(subjects, hoursPerDay) {
        var ranked = rankedSubjects(subjects);
        var top = ranked
            .filter(function (r) {
                return r.daysLeft >= 0;
            })
            .slice(0, 5);
        if (!top.length) {
            return { days: [], ranked: ranked };
        }
        var dayNames = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
        var out = [];
        var today = new Date();
        today.setHours(0, 0, 0, 0);
        for (var i = 0; i < 7; i++) {
            var dt = new Date(today);
            dt.setDate(today.getDate() + i);
            var iso = dt.toISOString().slice(0, 10);
            var slots = [];
            var activeTop = top.filter(function (row) {
                return row.daysLeft >= i;
            });
            var n = activeTop.length;
            if (!n) {
                out.push({
                    label: dayNames[dt.getDay()] + ' ' + dt.getDate() + '/' + (dt.getMonth() + 1),
                    iso: iso,
                    slots: []
                });
                continue;
            }
            var sumW = 0;
            activeTop.forEach(function (row) {
                sumW += Math.max(0.001, row.score);
            });
            var rawHours = activeTop.map(function (row) {
                return (hoursPerDay * Math.max(0.001, row.score)) / sumW;
            });
            var rounded = rawHours.map(function (h) {
                return Math.round(h * 10) / 10;
            });
            var sumR = rounded.reduce(function (a, b) {
                return a + b;
            }, 0);
            // After rounding, sum of slot hours may differ from hoursPerDay by ~0.1 h.
            var drift = Math.round((hoursPerDay - sumR) * 10) / 10;
            if (drift !== 0) {
                var bestIdx = 0;
                var bestScore = -1;
                for (var j = 0; j < activeTop.length; j++) {
                    if (activeTop[j].score > bestScore) {
                        bestScore = activeTop[j].score;
                        bestIdx = j;
                    }
                }
                rounded[bestIdx] = Math.max(0, Math.round((rounded[bestIdx] + drift) * 10) / 10);
            }
            activeTop.forEach(function (row, idx) {
                var code = row.subject.code || row.subject.title;
                var sid = parseInt(row.subject.id, 10);
                if (isNaN(sid)) {
                    sid = 0;
                }
                slots.push({
                    subjectId: sid,
                    code: code,
                    title: row.subject.title,
                    hours: rounded[idx],
                    difficulty: row.subject.difficulty
                });
            });
            out.push({
                label: dayNames[dt.getDay()] + ' ' + dt.getDate() + '/' + (dt.getMonth() + 1),
                iso: iso,
                slots: slots
            });
        }
        return { days: out, ranked: ranked };
    }

    /** Dashboard strip: mark “subjects done” when at least one subject exists. */
    function updateWorkflowStrip() {
        var $track = $('.workflow-track--dashboard');
        if (!$track.length) {
            return;
        }
        var n = getSubjects().length;
        var $s1 = $track.find('[data-wf-step="subjects"]');
        var $s2 = $track.find('[data-wf-step="planner"]');
        var $s3 = $track.find('[data-wf-step="log"]');
        $s1.add($s2).add($s3).removeClass('is-complete is-next');
        if (n > 0) {
            $s1.addClass('is-complete');
            $s2.addClass('is-next');
        } else {
            $s1.addClass('is-next');
        }
    }

    /** Fills #dash-* elements on the dashboard page. */
    function renderDashboard() {
        if (!$('#dash-next-exam').length && !$('#dash-top-subjects').length) {
            return;
        }
        var subjects = getSubjects();
        var ranked = rankedSubjects(subjects);
        var next = subjects
            .slice()
            .sort(function (a, b) {
                return new Date(a.exam_date) - new Date(b.exam_date);
            })[0];
        var urgent = ranked.filter(function (r) {
            return r.daysLeft <= 14 && r.daysLeft >= 0;
        }).slice(0, 4);

        $('#dash-hours').text(getHoursPerDay());
        if (next) {
            $('#dash-next-exam').text(next.code + ' — ' + formatShortDate(next.exam_date));
        } else if (!subjects.length) {
            $('#dash-next-exam').text('Add a subject to see your next exam here');
        } else {
            $('#dash-next-exam').text('No upcoming exams in your list — add dates anytime');
        }

        var $alerts = $('#dash-alerts').empty();
        if (!subjects.length) {
            $alerts.append(
                '<li class="list-group-item text-secondary">Add your modules on <strong>Subjects</strong> (exam dates and difficulty). Reminders will show here.</li>'
            );
        } else if (!urgent.length) {
            $alerts.append(
                '<li class="list-group-item text-secondary">No exams in the next two weeks. Add dates if you have more papers coming.</li>'
            );
        } else {
            urgent.forEach(function (r) {
                var cls = r.daysLeft <= 7 ? 'list-group-item-warning' : 'list-group-item-light';
                $alerts.append(
                    '<li class="list-group-item ' +
                        cls +
                        '"><strong>' +
                        escapeHtml(r.subject.code || '') +
                        '</strong> ' +
                        escapeHtml(r.subject.title) +
                        ' — exam in ' +
                        r.daysLeft +
                        ' day(s). Priority ~' +
                        r.pct +
                        '%. See <strong>Planner</strong> for your week.</li>'
                );
            });
        }

        var $top = $('#dash-top-subjects').empty();
        if (!ranked.length) {
            $top.append(
                '<tr><td colspan="5" class="text-center text-muted py-4 px-3">No subjects yet. Add modules on <strong>Subjects</strong>.</td></tr>'
            );
        } else {
            ranked.slice(0, 5).forEach(function (r) {
                $top.append(
                    '<tr><td>' +
                        escapeHtml(r.subject.code || '') +
                        '</td><td>' +
                        escapeHtml(r.subject.title) +
                        '</td><td>' +
                        r.daysLeft +
                        '</td><td><span class="badge rounded-pill ' +
                        badgeClass(r.subject.difficulty) +
                        '">' +
                        escapeHtml(r.subject.difficulty) +
                        '</span></td><td><div class="priority-bar"><span style="width:' +
                        r.pct +
                        '%"></span></div></td></tr>'
                );
            });
        }
        updateWorkflowStrip();
    }

    /** Options for “log session” subject dropdown from subjectsCache. */
    function fillStudyLogSubjectSelect() {
        var $sel = $('#study-log-subject');
        if (!$sel.length) {
            return;
        }
        var cur = $sel.val();
        $sel.find('option:not(:first)').remove();
        getSubjects().forEach(function (s) {
            $sel.append(
                $('<option></option>').attr('value', String(s.id)).text((s.code || '') + ' — ' + s.title)
            );
        });
        if (cur) {
            $sel.val(cur);
        }
    }

    /** Load last rows from api/study-log.php into #study-log-body. */
    function refreshStudyLog(done) {
        var $tb = $('#study-log-body');
        if (!$tb.length) {
            if (typeof done === 'function') {
                done();
            }
            return;
        }
        $.getJSON(apiUrl('api/study-log.php'))
            .done(function (data) {
                if (!data || !data.ok || !Array.isArray(data.logs)) {
                    return;
                }
                $tb.empty();
                data.logs.forEach(function (r) {
                    var subj =
                        r.subject_id && r.subject_title
                            ? (r.subject_code || '') + ' — ' + r.subject_title
                            : '—';
                    $tb.append(
                        '<tr><td>' +
                            escapeHtml(r.log_date) +
                            '</td><td>' +
                            escapeHtml(subj) +
                            '</td><td>' +
                            escapeHtml(String(r.hours)) +
                            '</td></tr>'
                    );
                });
            })
            .always(function () {
                if (typeof done === 'function') {
                    done();
                }
            });
    }

    /** Start / pause / resume / reset + POST completed time to api/study-log.php. */
    function bindStudyTimer() {
        var $panel = $('#study-timer-panel');
        if (!$panel.length) {
            return;
        }

        var accumulatedMs = 0;
        var runningSince = null;
        var tickId = null;

        var $disp = $('#study-timer-display');
        var $sub = $('#study-timer-sub');
        var $hint = $('#study-timer-hint');
        var $start = $('#study-timer-start');
        var $pause = $('#study-timer-pause');
        var $resume = $('#study-timer-resume');
        var $reset = $('#study-timer-reset');
        var $log = $('#study-timer-log');
        var $date = $('#study-log-date');
        var $subject = $('#study-log-subject');

        function pad2(n) {
            // Two-digit minutes/seconds for display.
            return (n < 10 ? '0' : '') + n;
        }

        /** Milliseconds stored + optional live segment while running. */
        function getElapsedMs() {
            var extra = runningSince != null ? Date.now() - runningSince : 0;
            return accumulatedMs + extra;
        }

        /** mm:ss or h:mm:ss. */
        function formatElapsed(ms) {
            var totalSec = Math.max(0, Math.floor(ms / 1000));
            var h = Math.floor(totalSec / 3600);
            var m = Math.floor((totalSec % 3600) / 60);
            var s = totalSec % 60;
            if (h > 0) {
                return h + ':' + pad2(m) + ':' + pad2(s);
            }
            return pad2(m) + ':' + pad2(s);
        }

        function setDateToday() {
            var d = new Date();
            var iso = d.getFullYear() + '-' + pad2(d.getMonth() + 1) + '-' + pad2(d.getDate());
            $date.val(iso);
        }

        function updateDisplay() {
            $disp.text(formatElapsed(getElapsedMs()));
        }

        function stopTick() {
            if (tickId != null) {
                clearInterval(tickId);
                tickId = null;
            }
        }

        function startTick() {
            stopTick();
            tickId = setInterval(updateDisplay, 250);
        }

        /** true = timer running; false = pause and fold elapsed into accumulatedMs. */
        function setRunning(running) {
            if (running) {
                runningSince = Date.now();
                $start.prop('disabled', true);
                $pause.prop('disabled', false);
                $resume.prop('disabled', true);
                $subject.prop('disabled', true);
                $date.prop('disabled', true);
                $sub.text('Running');
                $hint.text('');
                startTick();
            } else {
                if (runningSince != null) {
                    accumulatedMs += Date.now() - runningSince;
                    runningSince = null;
                }
                stopTick();
                updateDisplay();
                $start.prop('disabled', getElapsedMs() > 0);
                $pause.prop('disabled', true);
                $resume.prop('disabled', getElapsedMs() <= 0);
                $subject.prop('disabled', false);
                $date.prop('disabled', false);
                $sub.text(getElapsedMs() > 0 ? 'Paused' : 'Ready');
                $log.prop('disabled', getElapsedMs() < 60000);
                if (getElapsedMs() > 0 && getElapsedMs() < 60000) {
                    $hint.text('Log session is available after at least 1 minute.');
                } else if (getElapsedMs() >= 60000) {
                    $hint.text('Press Log session to save this time to your log.');
                } else {
                    $hint.text('');
                }
            }
        }

        /** Clear timer; skipConfirm after successful log. */
        function hardReset(skipConfirm) {
            var ms = getElapsedMs();
            if (ms > 0 && !skipConfirm && !window.confirm('Discard this session without logging?')) {
                return;
            }
            stopTick();
            accumulatedMs = 0;
            runningSince = null;
            updateDisplay();
            $start.prop('disabled', false);
            $pause.prop('disabled', true);
            $resume.prop('disabled', true);
            $log.prop('disabled', true);
            $subject.prop('disabled', false);
            $date.prop('disabled', false);
            $sub.text('Ready');
            $hint.text('');
            setDateToday();
        }

        setDateToday();
        fillStudyLogSubjectSelect();
        updateDisplay();

        $start.off('click').on('click', function () {
            if (runningSince != null) {
                return;
            }
            if (accumulatedMs === 0) {
                setDateToday();
            }
            setRunning(true);
        });

        $pause.off('click').on('click', function () {
            if (runningSince == null) {
                return;
            }
            setRunning(false);
        });

        $resume.off('click').on('click', function () {
            if (runningSince != null || accumulatedMs <= 0) {
                return;
            }
            setRunning(true);
        });

        $reset.off('click').on('click', function () {
            hardReset(false);
        });

        $log.off('click').on('click', function () {
            if (runningSince != null) {
                setRunning(false);
            }
            var ms = getElapsedMs();
            var hours = Math.round((ms / 3600000) * 100) / 100;
            if (hours < 1 / 60) {
                alert('Study for at least 1 minute before logging.');
                return;
            }
            var logDate = String($date.val() || '');
            if (!/^\d{4}-\d{2}-\d{2}$/.test(logDate)) {
                alert('Pick a valid date.');
                return;
            }
            var sid = parseInt(String($subject.val() || '0'), 10);
            var payload = {
                log_date: logDate,
                hours: hours,
                notes: 'Timer session'
            };
            if (sid > 0) {
                payload.subject_id = sid;
            }
            $log.prop('disabled', true);
            $.ajax({
                url: apiUrl('api/study-log.php'),
                method: 'POST',
                contentType: 'application/json; charset=utf-8',
                data: JSON.stringify(payload),
                dataType: 'json'
            })
                .done(function (res) {
                    if (res && res.ok) {
                        hardReset(true);
                        refreshStudyLog();
                        refreshWeekLoggedSummary();
                    } else {
                        alert((res && res.error) || 'Could not save entry.');
                        $log.prop('disabled', false);
                    }
                })
                .fail(function () {
                    alert('Could not save entry.');
                    $log.prop('disabled', false);
                });
        });
    }

    /** One line under dashboard stats (optional element). */
    function refreshWeekLoggedSummary() {
        var $el = $('#dash-week-logged');
        if (!$el.length) {
            return;
        }
        $.getJSON(apiUrl('api/study-log.php?aggregate=week'))
            .done(function (data) {
                if (!data || !data.ok) {
                    return;
                }
                var h = data.week_hours != null ? data.week_hours : 0;
                $el.text('Study logged (last 7 days): ' + h + ' h total.').show();
            })
            .fail(function () {
                $el.hide();
            });
    }

    /** Planner.php: hours input, week grid, ranked table, overrides, timer. */
    function bindPlannerPage() {
        var $root = $('#planner-root');
        if (!$root.length) {
            return;
        }
        var $hours = $('#planner-hours');
        $hours.val(getHoursPerDay());
        bindStudyTimer();

        /** Build HTML for ranked table + week cards from a plan object. */
        function renderPlan(plan, subjects) {
            var $rank = $('#planner-ranked').empty();
            if (!plan.ranked.length) {
                $rank.append(
                    '<tr><td colspan="5" class="text-center text-muted py-4 px-3">Add a subject on <strong>Subjects</strong> to see your plan here.</td></tr>'
                );
            } else {
                plan.ranked.forEach(function (r) {
                    $rank.append(
                        '<tr><td>' +
                            escapeHtml(r.subject.code || '') +
                            '</td><td>' +
                            escapeHtml(r.subject.title) +
                            '</td><td>' +
                            r.daysLeft +
                            '</td><td>' +
                            Math.round(r.score * 10) / 10 +
                            '</td><td><div class="priority-bar"><span style="width:' +
                            r.pct +
                            '%"></span></div></td></tr>'
                    );
                });
            }
            var $week = $('#planner-week').empty();
            var weekStart = plan.days.length ? plan.days[0].iso : '';
            $week.attr('data-week-start', weekStart);
            plan.days.forEach(function (d) {
                var inner = (d.slots || [])
                    .map(function (s) {
                        if (!s.subjectId) {
                            return (
                                '<div class="slot-block"><strong>' +
                                    escapeHtml(s.code) +
                                    '</strong> · ' +
                                    s.hours +
                                    ' h <span class="text-muted">(' +
                                    escapeHtml(s.difficulty) +
                                    ')</span></div>'
                            );
                        }
                        return (
                            '<div class="slot-block">' +
                            '<div class="d-flex flex-wrap align-items-center justify-content-between gap-2">' +
                            '<div class="small"><strong>' +
                            escapeHtml(s.code) +
                            '</strong> <span class="text-muted">(' +
                            escapeHtml(s.difficulty) +
                            ')</span></div>' +
                            '<div class="d-flex align-items-center gap-1">' +
                            '<label class="small text-muted mb-0">Hours</label>' +
                            '<input type="number" class="form-control form-control-sm planner-slot-hours" min="0" max="12" step="0.1" value="' +
                            escapeHtml(String(s.hours)) +
                            '" data-iso="' +
                            escapeHtml(d.iso) +
                            '" data-sid="' +
                            escapeHtml(String(parseInt(String(s.subjectId), 10) || 0)) +
                            '" style="width:4.25rem" aria-label="Hours">' +
                            '</div></div></div>'
                        );
                    })
                    .join('');
                if (!inner) {
                    if (!subjects.length) {
                        inner =
                            '<span class="text-muted small">Add subjects to see suggested study blocks for each day.</span>';
                    } else {
                        inner =
                            '<span class="text-muted small">No blocks for this day — exams may have passed or everything is clear.</span>';
                    }
                }
                $week.append(
                    '<div class="col-md-6 col-lg-4 mb-3">' +
                        '<div class="card h-100"><div class="card-header py-2">' +
                        escapeHtml(d.label) +
                        '</div><div class="card-body py-2">' +
                        inner +
                        '</div></div></div>'
                );
            });
        }

        /** Merge server overrides into freshly built plan, then paint DOM. */
        function loadOverridesAndRender(subjects, h, overrideList) {
            var plan = buildWeeklyPlan(subjects, h);
            var map = overridesListToMap(overrideList);
            applyOverridesToPlanDays(plan.days, map);
            renderPlan(plan, subjects);
        }

        /** Clamp hours, save to server, pull overrides for current week, render. */
        function redraw() {
            var h = parseFloat($hours.val());
            if (isNaN(h) || h < 1) {
                h = 4;
            }
            if (h > 12) {
                h = 12;
            }
            $hours.val(h);
            saveHoursToServer(h, function () {
                var subjects = getSubjects();
                var plan = buildWeeklyPlan(subjects, h);
                if (!plan.days.length) {
                    renderPlan(plan, subjects);
                    return;
                }
                var start = plan.days[0].iso;
                var end = plan.days[plan.days.length - 1].iso;
                $.getJSON(apiUrl('api/plan-overrides.php?start=' + encodeURIComponent(start) + '&end=' + encodeURIComponent(end)))
                    .done(function (data) {
                        var list = data && data.ok && Array.isArray(data.overrides) ? data.overrides : [];
                        loadOverridesAndRender(subjects, h, list);
                    })
                    .fail(function () {
                        loadOverridesAndRender(subjects, h, []);
                    });
            });
        }

        $('#btn-regenerate')
            .off('click')
            .on('click', function () {
                var h = parseFloat($hours.val());
                if (isNaN(h) || h < 1) {
                    h = 4;
                }
                if (h > 12) {
                    h = 12;
                }
                $hours.val(h);
                var subjects = getSubjects();
                var plan = buildWeeklyPlan(subjects, h);
                if (!plan.days.length) {
                    saveHoursToServer(h, function () {
                        renderPlan(plan, subjects);
                    });
                    return;
                }
                var start = plan.days[0].iso;
                $.ajax({
                    url: apiUrl('api/plan-overrides.php'),
                    method: 'POST',
                    contentType: 'application/json; charset=utf-8',
                    data: JSON.stringify({ action: 'clear_week', start: start }),
                    dataType: 'json'
                }).always(function () {
                    redraw();
                });
            });
        $('#btn-save-plan-slots')
            .off('click')
            .on('click', function () {
                var start = String($('#planner-week').attr('data-week-start') || '');
                if (!start) {
                    alert('Nothing to save yet.');
                    return;
                }
                var slots = [];
                $('.planner-slot-hours').each(function () {
                    var $i = $(this);
                    var iso = String($i.data('iso') || '');
                    var sid = parseInt(String($i.data('sid') || '0'), 10);
                    var v = parseFloat(String($i.val() || '0'));
                    if (iso && sid > 0 && !isNaN(v) && v >= 0.1) {
                        slots.push({ slot_date: iso, subject_id: sid, hours: v });
                    }
                });
                $.ajax({
                    url: apiUrl('api/plan-overrides.php'),
                    method: 'POST',
                    contentType: 'application/json; charset=utf-8',
                    data: JSON.stringify({ action: 'save_week', start: start, slots: slots }),
                    dataType: 'json'
                })
                    .done(function (res) {
                        if (res && res.ok) {
                            redraw();
                        } else {
                            alert((res && res.error) || 'Could not save.');
                        }
                    })
                    .fail(function () {
                        alert('Could not save.');
                    });
            });
        $hours.off('change').on('change', redraw);
        redraw();
    }

    /** Dashboard button + modal (or prompt fallback) to change hours per day. */
    function bindSettingsSnippet() {
        var $btn = $('#dash-set-hours');
        if (!$btn.length) {
            return;
        }
        var modalEl = document.getElementById('modal-hours-per-day');

        /** Validate 1–12, POST settings, update #dash-hours, close modal. */
        function applyHours(n, fromModal) {
            if (isNaN(n) || n < 1 || n > 12) {
                alert('Enter a number between 1 and 12.');
                if (fromModal) {
                    $('#modal-hours-input').trigger('focus');
                }
                return false;
            }
            var $save = $('#modal-hours-save');
            if (fromModal && $save.length) {
                $save.prop('disabled', true);
            }
            saveHoursToServer(
                n,
                function () {
                    $('#dash-hours').text(n);
                    if (fromModal && $save.length) {
                        $save.prop('disabled', false);
                    }
                    if (
                        fromModal &&
                        modalEl &&
                        window.bootstrap &&
                        typeof window.bootstrap.Modal === 'function'
                    ) {
                        var inst = window.bootstrap.Modal.getInstance(modalEl);
                        if (inst) {
                            inst.hide();
                        }
                    }
                },
                function () {
                    if (fromModal && $save.length) {
                        $save.prop('disabled', false);
                    }
                }
            );
            return true;
        }

        $btn.off('click').on('click', function () {
            var cur = getHoursPerDay();
            if (modalEl && window.bootstrap && typeof window.bootstrap.Modal === 'function') {
                $('#modal-hours-input').val(String(cur));
                window.bootstrap.Modal.getOrCreateInstance(modalEl).show();
                return;
            }
            var v = prompt('Study hours per day (1–12)?', String(cur));
            if (v === null) {
                return;
            }
            applyHours(parseFloat(v), false);
        });

        $('#modal-hours-save')
            .off('click')
            .on('click', function () {
                var n = parseFloat(String($('#modal-hours-input').val() || ''));
                applyHours(n, true);
            });

        $(document)
            .off('keydown.modalHours', '#modal-hours-input')
            .on('keydown.modalHours', '#modal-hours-input', function (e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    $('#modal-hours-save').trigger('click');
                }
            });

        if (modalEl) {
            $(modalEl)
                .off('shown.bs.modal.modalHours hidden.bs.modal.modalHours')
                .on('shown.bs.modal.modalHours', function () {
                    $('#modal-hours-input').trigger('focus');
                })
                .on('hidden.bs.modal.modalHours', function () {
                    $('#modal-hours-save').prop('disabled', false);
                });
        }
    }

    // When logged in on dashboard/planner: load data, wire UI. ajaxError → login on 401.
    $(function () {
        $(document).ajaxError(function (e, xhr) {
            if (xhr.status === 401) {
                var name = (window.location.pathname || '').split('/').pop() || 'index.php';
                window.location.href = 'login.php?next=' + encodeURIComponent(name);
            }
        });

        if (!boot().loggedIn) {
            return;
        }

        if (!$('#dashboard-root, #planner-root').length) {
            return;
        }

        hoursCache =
            boot().settings && boot().settings.hours_per_day != null ? parseFloat(boot().settings.hours_per_day) : null;

        bindPlannerPage();
        bindSettingsSnippet();

        refreshSubjectsAndSettings(function () {
            renderDashboard();
            fillStudyLogSubjectSelect();
            refreshStudyLog();
            refreshWeekLoggedSummary();
            if ($('#planner-root').length) {
                $('#planner-hours').trigger('change');
            }
        });
    });

    // Optional console helpers for coursework / debugging.
    window.StudyPlanner = {
        getSubjects: getSubjects,
        rankedSubjects: function () {
            return rankedSubjects(getSubjects());
        },
        refresh: refreshSubjectsAndSettings
    };
})(jQuery);
