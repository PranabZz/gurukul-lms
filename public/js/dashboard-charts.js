/**
 * Gurukul Interactive Dashboard Engine (Chart.js 4)
 * Theme-aware interactive charts: hover crosshairs, dynamic tooltips, click-to-drill-down,
 * live doughnut center readouts, chart-type/timeframe/category switchers, and interactive sparklines.
 */
(function () {
    'use strict';

    const PALETTE = {
        brand: '#7047eb',
        brandLight: '#8b68f4',
        emerald: '#15803d',
        emeraldBright: '#22c55e',
        amber: '#f5a524',
        danger: '#dc2626',
        sky: '#0ea5e9',
        rose: '#f43f5e',
    };

    const instances = new Set();

    function cssVar(name) {
        const raw = getComputedStyle(document.documentElement).getPropertyValue(name).trim();
        return raw ? `rgb(${raw})` : '#888888';
    }

    function cssVarAlpha(name, alpha) {
        const raw = getComputedStyle(document.documentElement).getPropertyValue(name).trim();
        return raw ? `rgb(${raw} / ${alpha})` : `rgba(128,128,128,${alpha})`;
    }

    function isDark() {
        return document.documentElement.classList.contains('dark');
    }

    function theme() {
        const dark = isDark();
        return {
            dark,
            ink: cssVar('--ink'),
            muted: cssVar('--muted'),
            line: cssVar('--line'),
            surface: cssVar('--surface'),
            subtle: cssVar('--subtle'),
            grid: cssVarAlpha('--line', dark ? 0.65 : 0.85),
            tooltipBg: dark ? 'rgba(18, 17, 27, 0.96)' : 'rgba(23, 21, 33, 0.95)',
            tooltipBorder: dark ? 'rgba(112, 71, 235, 0.38)' : 'rgba(255, 255, 255, 0.12)',
            crosshair: dark ? 'rgba(167, 139, 250, 0.45)' : 'rgba(112, 71, 235, 0.35)',
        };
    }

    function makeGradient(ctx, area, colorHex, topAlpha = 0.28, bottomAlpha = 0.0) {
        if (!area) return colorHex;
        const g = ctx.createLinearGradient(0, area.top, 0, area.bottom);
        g.addColorStop(0, hexToRgba(colorHex, topAlpha));
        g.addColorStop(1, hexToRgba(colorHex, bottomAlpha));
        return g;
    }

    function hexToRgba(color, alpha) {
        if (!color || color[0] !== '#') return color;
        let c = color.slice(1);
        if (c.length === 3) c = c.split('').map((x) => x + x).join('');
        const n = parseInt(c, 16);
        return `rgba(${(n >> 16) & 255}, ${(n >> 8) & 255}, ${n & 255}, ${alpha})`;
    }

    // Plugin: crisp vertical crosshair line on hover
    const crosshairPlugin = {
        id: 'gurukulCrosshair',
        afterDatasetsDraw(chart) {
            if (!chart.options?.plugins?.gurukulCrosshair?.enabled) return;
            const active = chart.tooltip?.getActiveElements?.() || [];
            if (!active.length) return;
            const { ctx, chartArea } = chart;
            const x = active[0].element.x;
            if (x < chartArea.left || x > chartArea.right) return;
            ctx.save();
            ctx.beginPath();
            ctx.setLineDash([4, 4]);
            ctx.lineWidth = 1.25;
            ctx.strokeStyle = theme().crosshair;
            ctx.moveTo(x, chartArea.top);
            ctx.lineTo(x, chartArea.bottom);
            ctx.stroke();
            ctx.restore();
        },
    };

    // Plugin: optional horizontal benchmark/average line
    const referenceLinePlugin = {
        id: 'gurukulRefLine',
        afterDatasetsDraw(chart) {
            const cfg = chart.options?.plugins?.gurukulRefLine;
            if (!cfg || cfg.value === null || cfg.value === undefined) return;
            const yScale = chart.scales.y;
            if (!yScale) return;
            const y = yScale.getPixelForValue(cfg.value);
            const { ctx, chartArea } = chart;
            if (y < chartArea.top || y > chartArea.bottom) return;

            ctx.save();
            ctx.beginPath();
            ctx.setLineDash([5, 4]);
            ctx.lineWidth = 1.25;
            ctx.strokeStyle = cfg.color || 'rgba(245, 165, 36, 0.75)';
            ctx.moveTo(chartArea.left, y);
            ctx.lineTo(chartArea.right, y);
            ctx.stroke();

            if (cfg.label) {
                ctx.font = '600 10px "Plus Jakarta Sans", system-ui, sans-serif';
                const text = cfg.label;
                const w = ctx.measureText(text).width + 12;
                const bx = chartArea.right - w - 4;
                const by = Math.max(chartArea.top + 2, y - 20);
                ctx.fillStyle = theme().surface;
                ctx.strokeStyle = cfg.color || 'rgba(245, 165, 36, 0.75)';
                ctx.lineWidth = 1;
                ctx.setLineDash([]);
                ctx.beginPath();
                ctx.roundRect(bx, by, w, 17, 6);
                ctx.fill();
                ctx.stroke();
                ctx.fillStyle = cfg.textColor || cfg.color || '#f5a524';
                ctx.textAlign = 'center';
                ctx.textBaseline = 'middle';
                ctx.fillText(text, bx + w / 2, by + 8.5);
            }
            ctx.restore();
        },
    };

    function registerPlugins() {
        if (!window.Chart) return false;
        if (!window.Chart._gurukulRegistered) {
            window.Chart.register(crosshairPlugin, referenceLinePlugin);
            window.Chart.defaults.font.family = '"Plus Jakarta Sans", ui-sans-serif, system-ui, sans-serif';
            window.Chart.defaults.font.size = 11;
            window.Chart.defaults.animation.duration = 420;
            window.Chart._gurukulRegistered = true;
        }
        return true;
    }

    function baseTooltip(extraCallbacks = {}) {
        const t = theme();
        return {
            enabled: true,
            backgroundColor: t.tooltipBg,
            titleColor: '#f8fafc',
            bodyColor: '#e2e8f0',
            footerColor: '#a78bfa',
            borderColor: t.tooltipBorder,
            borderWidth: 1,
            padding: 12,
            cornerRadius: 12,
            displayColors: true,
            boxWidth: 8,
            boxHeight: 8,
            boxPadding: 5,
            usePointStyle: true,
            titleFont: { size: 12, weight: '600' },
            bodyFont: { size: 12, weight: '500' },
            footerFont: { size: 11, weight: '500' },
            callbacks: extraCallbacks,
        };
    }

    function baseScales({ max = null, suffix = '', stacked = false, horizontal = false, autoSkip = true } = {}) {
        const t = theme();
        const valueScale = {
            beginAtZero: true,
            stacked,
            ...(max !== null ? { suggestedMax: max, max } : {}),
            grid: { color: t.grid, drawTicks: false },
            border: { display: false },
            ticks: {
                color: t.muted,
                padding: 8,
                maxTicksLimit: 5,
                callback: (v) => (Number.isInteger(v) ? `${v}${suffix}` : ''),
            },
        };
        const categoryScale = {
            stacked,
            grid: { display: false },
            border: { display: false },
            ticks: {
                color: t.muted,
                padding: 8,
                maxRotation: 0,
                autoSkip,
                autoSkipPadding: 12,
            },
        };
        return horizontal ? { x: valueScale, y: categoryScale } : { x: categoryScale, y: valueScale };
    }

    function safeNavigate(url) {
        if (typeof url === 'string' && /^\/(?!\/)[^\\\x00-\x1f]*$/.test(url)) {
            window.location.href = url;
        }
    }

    function setPointerOnHover(event, elements, hasUrlFn) {
        const target = event?.native?.target;
        if (!target) return;
        const clickable = elements.length > 0 && (!hasUrlFn || hasUrlFn(elements[0].index));
        target.style.cursor = clickable ? 'pointer' : 'default';
    }

    function track(chart, rebuildFn) {
        const entry = { chart, rebuild: rebuildFn };
        instances.add(entry);
        return entry;
    }

    function destroyEntry(entry) {
        if (!entry) return;
        try { entry.chart?.destroy(); } catch (_) {}
        instances.delete(entry);
    }

    function setActivePill(container, attr, value) {
        if (!container) return;
        container.querySelectorAll(`[${attr}]`).forEach((btn) => {
            const active = btn.getAttribute(attr) === value;
            btn.classList.toggle('bg-brand', active);
            btn.classList.toggle('text-white', active);
            btn.classList.toggle('shadow-sm', active);
            btn.classList.toggle('text-muted', !active);
            btn.classList.toggle('hover:text-ink', !active);
            btn.setAttribute('aria-pressed', active ? 'true' : 'false');
        });
    }

    /* =========================================================================
     * 1. INTERACTIVE KPI SPARKLINES (hover to scrub exact point value)
     * ========================================================================= */
    function initSparklines() {
        document.querySelectorAll('canvas[data-kpi-spark]').forEach((canvas) => {
            let payload;
            try { payload = JSON.parse(canvas.dataset.kpiSpark || '{}'); } catch (_) { return; }
            const values = payload.values || [];
            if (values.length < 2) return;
            const labels = payload.labels || values.map((_, i) => `#${i + 1}`);
            const color = payload.color || PALETTE.brand;
            const suffix = payload.suffix || '';
            const readoutEl = canvas.closest('[data-kpi-card]')?.querySelector('[data-kpi-hover-readout]');

            let entry = null;
            const build = () => {
                destroyEntry(entry);
                const chart = new Chart(canvas, {
                    type: 'line',
                    data: {
                        labels,
                        datasets: [{
                            data: values,
                            borderColor: color,
                            borderWidth: 2,
                            tension: 0.35,
                            fill: true,
                            backgroundColor: (ctx) => makeGradient(ctx.chart.ctx, ctx.chart.chartArea, color, 0.24, 0.0),
                            pointRadius: values.map((_, i) => (i === values.length - 1 ? 3 : 0)),
                            pointHoverRadius: 4.5,
                            pointBackgroundColor: color,
                            pointBorderColor: theme().surface,
                            pointBorderWidth: 1.5,
                        }],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        animation: { duration: 450 },
                        interaction: { mode: 'index', intersect: false },
                        onHover: (_, els) => {
                            if (!readoutEl) return;
                            if (els.length) {
                                const idx = els[0].index;
                                readoutEl.textContent = `${labels[idx]}: ${values[idx]}${suffix}`;
                                readoutEl.classList.remove('opacity-0');
                            } else {
                                readoutEl.classList.add('opacity-0');
                            }
                        },
                        plugins: {
                            legend: { display: false },
                            tooltip: { enabled: false },
                        },
                        scales: {
                            x: { display: false },
                            y: { display: false, beginAtZero: false, grace: '15%' },
                        },
                    },
                });
                entry = track(chart, build);
            };
            build();
        });
    }

    /* =========================================================================
     * 2. INTERACTIVE DOUGHNUT WITH LIVE CENTER READOUT & CLICKABLE LEGEND
     * ========================================================================= */
    function mountDoughnut(canvas, { labels, values, colors, centerPrimary, centerSub, legendEl, onSliceClick, cutout = '73%' }) {
        if (!canvas) return null;
        const total = values.reduce((a, b) => a + b, 0);
        const wrap = canvas.closest('[data-donut-wrap]');
        const valEl = wrap?.querySelector('[data-donut-value]');
        const lblEl = wrap?.querySelector('[data-donut-label]');

        const resetCenter = () => {
            if (valEl) valEl.textContent = centerPrimary;
            if (lblEl) lblEl.textContent = centerSub;
        };
        resetCenter();

        let entry = null;
        const hidden = new Set();

        const build = () => {
            destroyEntry(entry);
            const t = theme();
            const chart = new Chart(canvas, {
                type: 'doughnut',
                data: {
                    labels,
                    datasets: [{
                        data: values,
                        backgroundColor: colors,
                        borderColor: t.surface,
                        borderWidth: 3,
                        hoverOffset: 8,
                        borderRadius: 4,
                    }],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout,
                    animation: { duration: 420 },
                    onHover: (ev, els) => {
                        setPointerOnHover(ev, els, () => Boolean(onSliceClick));
                        if (els.length) {
                            const i = els[0].index;
                            const activeTotal = values.reduce((acc, v, idx) => acc + (hidden.has(idx) ? 0 : v), 0) || 1;
                            const pct = Math.round((values[i] / activeTotal) * 100);
                            if (valEl) valEl.textContent = `${pct}%`;
                            if (lblEl) lblEl.textContent = `${labels[i]} · ${values[i]}`;
                        } else {
                            resetCenter();
                        }
                    },
                    onClick: (_, els) => {
                        if (els.length && onSliceClick) onSliceClick(els[0].index);
                    },
                    plugins: {
                        legend: { display: false },
                        tooltip: baseTooltip({
                            label: (ctx) => {
                                const activeTotal = values.reduce((acc, v, idx) => acc + (hidden.has(idx) ? 0 : v), 0) || 1;
                                const pct = Math.round((ctx.raw / activeTotal) * 100);
                                return ` ${ctx.label}: ${ctx.raw} (${pct}%)`;
                            },
                        }),
                    },
                },
            });

            // Re-apply hidden indices after theme rebuild
            hidden.forEach((idx) => chart.toggleDataVisibility(idx));
            if (hidden.size) chart.update();

            if (legendEl) {
                legendEl.innerHTML = '';
                labels.forEach((name, idx) => {
                    const pct = total ? Math.round((values[idx] / total) * 100) : 0;
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'w-full flex items-center justify-between gap-2 px-2.5 py-1.5 rounded-control text-xs transition-colors hover:bg-subtle text-left';
                    const left = document.createElement('span');
                    left.className = 'flex items-center gap-2 min-w-0';
                    const dot = document.createElement('span');
                    dot.className = 'w-2.5 h-2.5 rounded-full shrink-0';
                    dot.style.background = colors[idx];
                    const txt = document.createElement('span');
                    txt.className = 'truncate font-medium text-ink';
                    txt.textContent = name;
                    left.append(dot, txt);

                    const right = document.createElement('span');
                    right.className = 'tabular-nums font-semibold text-muted shrink-0';
                    right.textContent = `${values[idx]} (${pct}%)`;
                    btn.append(left, right);

                    const syncBtn = () => {
                        btn.classList.toggle('opacity-40', hidden.has(idx));
                        txt.classList.toggle('line-through', hidden.has(idx));
                    };
                    syncBtn();

                    btn.addEventListener('click', () => {
                        if (hidden.has(idx)) hidden.delete(idx); else hidden.add(idx);
                        chart.toggleDataVisibility(idx);
                        chart.update();
                        syncBtn();
                    });
                    btn.addEventListener('mouseenter', () => {
                        if (hidden.has(idx)) return;
                        chart.setActiveElements([{ datasetIndex: 0, index: idx }]);
                        chart.update('none');
                        if (valEl) valEl.textContent = `${pct}%`;
                        if (lblEl) lblEl.textContent = `${name} · ${values[idx]}`;
                    });
                    btn.addEventListener('mouseleave', () => {
                        chart.setActiveElements([]);
                        chart.update('none');
                        resetCenter();
                    });
                    legendEl.appendChild(btn);
                });
            }

            entry = track(chart, build);
        };

        build();
        return { destroy: () => destroyEntry(entry) };
    }

    /* =========================================================================
     * 3. TEACHER DASHBOARD INTERACTIVE CHARTS
     * ========================================================================= */
    function initTeacherDashboard() {
        const root = document.getElementById('teacher-dashboard-root');
        if (!root) return;
        let data;
        try { data = JSON.parse(root.dataset.charts || '{}'); } catch (_) { return; }

        // 3A. Main Switchable Hub Chart (Attendance Trend / Course Engagement)
        const mainCanvas = document.getElementById('teacher-main-chart');
        const mainEmpty = document.getElementById('teacher-main-empty');
        let mainEntry = null;
        let mainTab = 'attendance'; // attendance | courses
        let mainMode = 'line';      // line | bar

        const renderMain = () => {
            destroyEntry(mainEntry);
            if (!mainCanvas) return;
            const t = theme();

            if (mainTab === 'attendance') {
                const pts = data.attendanceTrendPoints || [];
                if (pts.length < 1) {
                    mainCanvas.parentElement.classList.add('hidden');
                    mainEmpty?.classList.remove('hidden');
                    return;
                }
                mainCanvas.parentElement.classList.remove('hidden');
                mainEmpty?.classList.add('hidden');

                const avgAtt = Math.round(pts.reduce((s, p) => s + p.pct, 0) / pts.length);
                const chart = new Chart(mainCanvas, {
                    type: mainMode,
                    data: {
                        labels: pts.map((p) => p.label),
                        datasets: [{
                            label: 'Attendance rate',
                            data: pts.map((p) => p.pct),
                            borderColor: PALETTE.brand,
                            backgroundColor: mainMode === 'bar'
                                ? pts.map((p) => (p.pct >= 75 ? PALETTE.brand : PALETTE.amber))
                                : (ctx) => makeGradient(ctx.chart.ctx, ctx.chart.chartArea, PALETTE.brand, 0.3, 0.0),
                            borderWidth: mainMode === 'bar' ? 0 : 2.5,
                            borderRadius: mainMode === 'bar' ? 8 : 0,
                            maxBarThickness: 38,
                            fill: mainMode === 'line',
                            tension: 0.35,
                            pointRadius: 4,
                            pointHoverRadius: 7,
                            pointBackgroundColor: t.surface,
                            pointBorderColor: PALETTE.brand,
                            pointBorderWidth: 2.5,
                        }],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        interaction: { mode: 'index', intersect: false },
                        onHover: (ev, els) => setPointerOnHover(ev, els, (i) => Boolean(pts[i]?.url)),
                        onClick: (_, els) => {
                            if (els.length && pts[els[0].index]?.url) safeNavigate(pts[els[0].index].url);
                        },
                        plugins: {
                            legend: { display: false },
                            gurukulCrosshair: { enabled: mainMode === 'line' },
                            gurukulRefLine: {
                                value: avgAtt,
                                label: `Avg ${avgAtt}%`,
                                color: 'rgba(112, 71, 235, 0.55)',
                                textColor: PALETTE.brandLight,
                            },
                            tooltip: baseTooltip({
                                title: (items) => {
                                    const p = pts[items[0].dataIndex];
                                    return p ? `${p.topic} (${p.date})` : '';
                                },
                                label: (ctx) => {
                                    const p = pts[ctx.dataIndex];
                                    return ` Attended: ${p.pct}% (${p.came} of ${p.counted} students)`;
                                },
                                afterLabel: (ctx) => {
                                    const p = pts[ctx.dataIndex];
                                    const lines = [];
                                    if (p.absent > 0) lines.push(` Absent: ${p.absent}`);
                                    if (p.course) lines.push(` Course: ${p.course}`);
                                    return lines;
                                },
                                footer: () => 'Click to open attendance sheet →',
                            }),
                        },
                        scales: baseScales({ max: 100, suffix: '%' }),
                    },
                });
                mainEntry = track(chart, renderMain);
            } else {
                const courses = data.courseBreakdown || [];
                if (!courses.length) {
                    mainCanvas.parentElement.classList.add('hidden');
                    mainEmpty?.classList.remove('hidden');
                    return;
                }
                mainCanvas.parentElement.classList.remove('hidden');
                mainEmpty?.classList.add('hidden');

                const chart = new Chart(mainCanvas, {
                    type: 'bar',
                    data: {
                        labels: courses.map((c) => c.title.length > 24 ? c.title.slice(0, 22) + '…' : c.title),
                        datasets: [
                            {
                                label: 'Avg lesson completion %',
                                data: courses.map((c) => c.avgProgress),
                                backgroundColor: PALETTE.brand,
                                borderRadius: 8,
                                maxBarThickness: 34,
                            },
                            {
                                label: 'Enrolled students',
                                data: courses.map((c) => c.enrolled),
                                backgroundColor: PALETTE.emeraldBright,
                                borderRadius: 8,
                                maxBarThickness: 34,
                            },
                        ],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        interaction: { mode: 'index', intersect: false },
                        onHover: (ev, els) => setPointerOnHover(ev, els, (i) => Boolean(courses[i]?.url)),
                        onClick: (_, els) => {
                            if (els.length && courses[els[0].index]?.url) safeNavigate(courses[els[0].index].url);
                        },
                        plugins: {
                            legend: {
                                display: true,
                                position: 'top',
                                align: 'end',
                                labels: { color: t.muted, usePointStyle: true, boxWidth: 8, padding: 14 },
                            },
                            tooltip: baseTooltip({
                                title: (items) => courses[items[0].dataIndex]?.title || '',
                                label: (ctx) => {
                                    const c = courses[ctx.dataIndex];
                                    return ctx.datasetIndex === 0
                                        ? ` Avg completion: ${c.avgProgress}% (${c.completions} lesson completions)`
                                        : ` Enrolled: ${c.enrolled} students · ${c.lessons} published lessons`;
                                },
                                footer: () => 'Click to manage course →',
                            }),
                        },
                        scales: baseScales({}),
                    },
                });
                mainEntry = track(chart, renderMain);
            }
        };

        const mainTabsWrap = root.querySelector('[data-teacher-main-tabs]');
        const mainModeWrap = root.querySelector('[data-teacher-main-mode]');
        mainTabsWrap?.querySelectorAll('[data-tab]').forEach((btn) => {
            btn.addEventListener('click', () => {
                mainTab = btn.dataset.tab;
                setActivePill(mainTabsWrap, 'data-tab', mainTab);
                if (mainModeWrap) mainModeWrap.classList.toggle('hidden', mainTab !== 'attendance');
                renderMain();
            });
        });
        mainModeWrap?.querySelectorAll('[data-mode]').forEach((btn) => {
            btn.addEventListener('click', () => {
                mainMode = btn.dataset.mode;
                setActivePill(mainModeWrap, 'data-mode', mainMode);
                renderMain();
            });
        });
        renderMain();

        // 3B. Right-hand Switchable Doughnut (Assignment Pipeline / Attendance Marks)
        const donutCanvas = document.getElementById('teacher-donut-chart');
        const donutLegend = document.getElementById('teacher-donut-legend');
        const donutTabs = root.querySelector('[data-teacher-donut-tabs]');
        let donutHandle = null;
        let donutTab = 'work';

        const renderDonut = () => {
            donutHandle?.destroy();
            if (!donutCanvas) return;
            if (donutTab === 'work') {
                const w = data.work || { graded: 0, waiting: 0, missing: 0 };
                const total = w.graded + w.waiting + w.missing;
                const gradedPct = total ? Math.round((w.graded / total) * 100) : 0;
                donutHandle = mountDoughnut(donutCanvas, {
                    labels: ['Graded', 'To grade', 'Not submitted'],
                    values: [w.graded, w.waiting, w.missing],
                    colors: [PALETTE.emerald, PALETTE.amber, cssVarAlpha('--muted', 0.4)],
                    centerPrimary: total ? `${gradedPct}%` : '—',
                    centerSub: total ? `${w.graded} / ${total} graded` : 'No assignments',
                    legendEl: donutLegend,
                    onSliceClick: (idx) => {
                        if (idx === 1) safeNavigate('/assignments?status=grading');
                        else safeNavigate('/assignments');
                    },
                });
            } else {
                const a = data.attendanceSplit || { present: 0, late: 0, absent: 0, excused: 0 };
                const counted = a.present + a.late + a.absent;
                const attPct = counted ? Math.round(((a.present + a.late) / counted) * 100) : 0;
                donutHandle = mountDoughnut(donutCanvas, {
                    labels: ['Present', 'Late', 'Absent', 'Excused'],
                    values: [a.present, a.late, a.absent, a.excused],
                    colors: [PALETTE.emerald, PALETTE.amber, PALETTE.danger, cssVarAlpha('--muted', 0.4)],
                    centerPrimary: counted ? `${attPct}%` : '—',
                    centerSub: counted ? `${a.present + a.late} / ${counted} attended` : 'No marks yet',
                    legendEl: donutLegend,
                    onSliceClick: () => safeNavigate('/attendance/reports'),
                });
            }
        };
        donutTabs?.querySelectorAll('[data-donut-tab]').forEach((btn) => {
            btn.addEventListener('click', () => {
                donutTab = btn.dataset.donutTab;
                setActivePill(donutTabs, 'data-donut-tab', donutTab);
                renderDonut();
            });
        });
        renderDonut();

        // 3C. Assignment Grade Distribution Histogram
        const gradeCanvas = document.getElementById('teacher-grades-chart');
        if (gradeCanvas) {
            const bands = data.gradeBands || {};
            const labels = Object.keys(bands);
            const values = Object.values(bands);
            const total = values.reduce((a, b) => a + b, 0);
            const colors = [PALETTE.danger, '#f97316', PALETTE.amber, '#8b5cf6', PALETTE.brand, PALETTE.emeraldBright];

            if (total > 0) {
                let entry = null;
                const build = () => {
                    destroyEntry(entry);
                    const chart = new Chart(gradeCanvas, {
                        type: 'bar',
                        data: {
                            labels,
                            datasets: [{
                                label: 'Submissions',
                                data: values,
                                backgroundColor: colors,
                                borderRadius: 8,
                                maxBarThickness: 44,
                            }],
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            onHover: (ev, els) => setPointerOnHover(ev, els),
                            onClick: () => safeNavigate('/assignments'),
                            plugins: {
                                legend: { display: false },
                                tooltip: baseTooltip({
                                    title: (items) => `Score band: ${items[0].label}%`,
                                    label: (ctx) => {
                                        const share = Math.round((ctx.raw / total) * 100);
                                        return ` ${ctx.raw} graded submissions (${share}% of class)`;
                                    },
                                    footer: () => 'Click to view assignments →',
                                }),
                            },
                            scales: baseScales({}),
                        },
                    });
                    entry = track(chart, build);
                };
                build();
            }
        }

        // 3D. Quiz Averages Interactive Bar Chart (click bar -> /quizzes/{id}/results)
        const quizCanvas = document.getElementById('teacher-quizzes-chart');
        if (quizCanvas) {
            const quizzes = data.quizDetails || [];
            if (quizzes.length > 0) {
                let entry = null;
                const build = () => {
                    destroyEntry(entry);
                    const chart = new Chart(quizCanvas, {
                        type: 'bar',
                        data: {
                            labels: quizzes.map((q) => (q.title.length > 14 ? q.title.slice(0, 13) + '…' : q.title)),
                            datasets: [{
                                label: 'Average %',
                                data: quizzes.map((q) => q.pct),
                                backgroundColor: quizzes.map((q) => (q.pct >= 75 ? PALETTE.brand : q.pct >= 55 ? PALETTE.amber : PALETTE.danger)),
                                borderRadius: 8,
                                maxBarThickness: 40,
                            }],
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            onHover: (ev, els) => setPointerOnHover(ev, els, (i) => Boolean(quizzes[i]?.url)),
                            onClick: (_, els) => {
                                if (els.length && quizzes[els[0].index]?.url) safeNavigate(quizzes[els[0].index].url);
                            },
                            plugins: {
                                legend: { display: false },
                                gurukulRefLine: {
                                    value: 75,
                                    label: 'Target 75%',
                                    color: 'rgba(21, 128, 61, 0.65)',
                                    textColor: PALETTE.emeraldBright,
                                },
                                tooltip: baseTooltip({
                                    title: (items) => quizzes[items[0].dataIndex]?.title || '',
                                    label: (ctx) => {
                                        const q = quizzes[ctx.dataIndex];
                                        return ` Class average: ${q.pct}% (${q.avg_score} / ${q.total} marks)`;
                                    },
                                    afterLabel: (ctx) => {
                                        const q = quizzes[ctx.dataIndex];
                                        return ` ${q.attempts} submitted attempts · ${q.course}`;
                                    },
                                    footer: () => 'Click to inspect quiz results →',
                                }),
                            },
                            scales: baseScales({ max: 100, suffix: '%', autoSkip: quizzes.length > 6 }),
                        },
                    });
                    entry = track(chart, build);
                };
                build();
            }
        }

        // 3E. Interactive Grading Queue Filter (All / Late only)
        const gradeFilterWrap = root.querySelector('[data-grade-filter]');
        if (gradeFilterWrap) {
            gradeFilterWrap.querySelectorAll('[data-filter]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const mode = btn.dataset.filter;
                    setActivePill(gradeFilterWrap, 'data-filter', mode);
                    let visible = 0;
                    root.querySelectorAll('[data-grade-row]').forEach((row) => {
                        const show = mode === 'all' || row.dataset.late === '1';
                        row.classList.toggle('hidden', !show);
                        if (show) visible++;
                    });
                    const emptyMsg = root.querySelector('[data-grade-filter-empty]');
                    emptyMsg?.classList.toggle('hidden', visible > 0);
                });
            });
        }
    }

    /* =========================================================================
     * 4. STUDENT DASHBOARD INTERACTIVE CHARTS
     * ========================================================================= */
    function initStudentDashboard() {
        const root = document.getElementById('student-dashboard-root');
        if (!root) return;
        let data;
        try { data = JSON.parse(root.dataset.charts || '{}'); } catch (_) { return; }

        // 4A. Hero Course Progress Ring
        const heroRing = document.getElementById('student-hero-ring');
        if (heroRing) {
            const done = Number(data.lessonsDone || 0);
            const total = Number(data.lessonsTotal || 0);
            const pct = total > 0 ? Math.round((done / total) * 100) : 0;
            mountDoughnut(heroRing, {
                labels: ['Completed', 'Remaining'],
                values: total > 0 ? [done, Math.max(0, total - done)] : [0, 1],
                colors: [PALETTE.brand, cssVarAlpha('--line', 0.9)],
                centerPrimary: `${pct}%`,
                centerSub: `${done} / ${total}`,
                cutout: '76%',
            });
        }

        // 4B. Interactive Score Comparison Chart (All / Assignments / Quizzes + Line/Bar + Series Toggles)
        const scoresCanvas = document.getElementById('student-scores-chart');
        const scoresEmpty = document.getElementById('student-scores-empty');
        let scoresEntry = null;
        let scoreFilter = 'all';
        let scoreMode = 'line';
        let showClassAvg = true;

        const renderScores = () => {
            destroyEntry(scoresEntry);
            if (!scoresCanvas) return;
            const allPts = data.scoreDetails || [];
            const pts = scoreFilter === 'all' ? allPts : allPts.filter((p) => p.type === scoreFilter);

            if (pts.length === 0) {
                scoresCanvas.parentElement.classList.add('hidden');
                scoresEmpty?.classList.remove('hidden');
                return;
            }
            scoresCanvas.parentElement.classList.remove('hidden');
            scoresEmpty?.classList.add('hidden');

            const t = theme();
            const datasets = [{
                label: 'Your score',
                data: pts.map((p) => p.yourPct),
                borderColor: PALETTE.brand,
                backgroundColor: scoreMode === 'bar'
                    ? PALETTE.brand
                    : (ctx) => makeGradient(ctx.chart.ctx, ctx.chart.chartArea, PALETTE.brand, 0.28, 0.0),
                borderWidth: scoreMode === 'bar' ? 0 : 2.5,
                borderRadius: scoreMode === 'bar' ? 8 : 0,
                maxBarThickness: 32,
                fill: scoreMode === 'line',
                tension: 0.35,
                pointRadius: 4.5,
                pointHoverRadius: 7,
                pointBackgroundColor: t.surface,
                pointBorderColor: PALETTE.brand,
                pointBorderWidth: 2.5,
            }];

            if (showClassAvg) {
                datasets.push({
                    label: 'Class average',
                    data: pts.map((p) => p.classAvgPct),
                    borderColor: t.muted,
                    backgroundColor: scoreMode === 'bar' ? cssVarAlpha('--muted', 0.35) : 'transparent',
                    borderWidth: scoreMode === 'bar' ? 0 : 2,
                    borderDash: scoreMode === 'line' ? [5, 4] : [],
                    borderRadius: scoreMode === 'bar' ? 8 : 0,
                    maxBarThickness: 32,
                    fill: false,
                    tension: 0.35,
                    pointRadius: 3,
                    pointHoverRadius: 5.5,
                    pointBackgroundColor: t.muted,
                });
            }

            const chart = new Chart(scoresCanvas, {
                type: scoreMode,
                data: {
                    labels: pts.map((p) => p.dateLabel),
                    datasets,
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    onHover: (ev, els) => setPointerOnHover(ev, els, (i) => Boolean(pts[i]?.url)),
                    onClick: (_, els) => {
                        if (els.length && pts[els[0].index]?.url) safeNavigate(pts[els[0].index].url);
                    },
                    plugins: {
                        legend: { display: false },
                        gurukulCrosshair: { enabled: scoreMode === 'line' },
                        tooltip: baseTooltip({
                            title: (items) => {
                                const p = pts[items[0].dataIndex];
                                return p ? `${p.title} · ${p.type === 'quiz' ? 'Quiz' : 'Assignment'}` : '';
                            },
                            label: (ctx) => {
                                const p = pts[ctx.dataIndex];
                                if (ctx.datasetIndex === 0) {
                                    return ` You: ${p.yourPct}% (${p.marks} / ${p.maxMarks})`;
                                }
                                return ` Class avg: ${p.classAvgPct}%`;
                            },
                            afterBody: (items) => {
                                const p = pts[items[0].dataIndex];
                                if (!p) return [];
                                const diff = p.yourPct - p.classAvgPct;
                                const sign = diff >= 0 ? '+' : '';
                                return [` Delta vs class: ${sign}${diff}%`];
                            },
                            footer: () => 'Click to open item →',
                        }),
                    },
                    scales: baseScales({ max: 100, suffix: '%' }),
                },
            });
            scoresEntry = track(chart, renderScores);
        };

        const filterWrap = root.querySelector('[data-student-score-filter]');
        const modeWrap = root.querySelector('[data-student-score-mode]');
        const avgToggle = root.querySelector('[data-toggle-class-avg]');

        filterWrap?.querySelectorAll('[data-filter]').forEach((btn) => {
            btn.addEventListener('click', () => {
                scoreFilter = btn.dataset.filter;
                setActivePill(filterWrap, 'data-filter', scoreFilter);
                renderScores();
            });
        });
        modeWrap?.querySelectorAll('[data-mode]').forEach((btn) => {
            btn.addEventListener('click', () => {
                scoreMode = btn.dataset.mode;
                setActivePill(modeWrap, 'data-mode', scoreMode);
                renderScores();
            });
        });
        avgToggle?.addEventListener('click', () => {
            showClassAvg = !showClassAvg;
            avgToggle.setAttribute('aria-pressed', showClassAvg ? 'true' : 'false');
            avgToggle.classList.toggle('opacity-45', !showClassAvg);
            renderScores();
        });
        renderScores();

        // 4C. Student Attendance Interactive Doughnut + Live Session Matrix Inspector
        const attCanvas = document.getElementById('student-att-donut');
        const attLegend = document.getElementById('student-att-legend');
        if (attCanvas && data.attendanceCounts) {
            const c = data.attendanceCounts;
            const counted = (c.present || 0) + (c.late || 0) + (c.absent || 0);
            const rate = counted ? Math.round((((c.present || 0) + (c.late || 0)) / counted) * 100) : 0;
            mountDoughnut(attCanvas, {
                labels: ['Present', 'Late', 'Absent', 'Excused'],
                values: [c.present || 0, c.late || 0, c.absent || 0, c.excused || 0],
                colors: [PALETTE.emerald, PALETTE.amber, PALETTE.danger, cssVarAlpha('--muted', 0.4)],
                centerPrimary: counted ? `${rate}%` : '—',
                centerSub: counted ? `${(c.present || 0) + (c.late || 0)}/${counted} classes` : 'No sessions',
                legendEl: attLegend,
                onSliceClick: () => safeNavigate('/attendance'),
            });
        }

        const inspector = document.getElementById('student-att-inspector');
        if (inspector) {
            const tiles = root.querySelectorAll('[data-att-tile]');
            const showTile = (tile) => {
                tiles.forEach((el) => el.classList.toggle('ring-2', el === tile));
                tiles.forEach((el) => el.classList.toggle('ring-brand', el === tile));
                inspector.querySelector('[data-insp-topic]').textContent = tile.dataset.topic || 'Class session';
                inspector.querySelector('[data-insp-meta]').textContent = `${tile.dataset.date || ''} · ${tile.dataset.course || ''}`;
                const badge = inspector.querySelector('[data-insp-status]');
                badge.textContent = tile.dataset.statusLabel || '';
            };
            tiles.forEach((tile) => {
                tile.addEventListener('mouseenter', () => showTile(tile));
                tile.addEventListener('focus', () => showTile(tile));
                tile.addEventListener('click', () => showTile(tile));
            });
            if (tiles.length) showTile(tiles[tiles.length - 1]);
        }
    }

    /* =========================================================================
     * 5. ADMIN DASHBOARD INTERACTIVE CHARTS
     * ========================================================================= */
    function initAdminDashboard() {
        const root = document.getElementById('admin-dashboard-root');
        if (!root) return;
        let data;
        try { data = JSON.parse(root.dataset.charts || '{}'); } catch (_) { return; }

        // 5A. Platform Learning Activity (7D / 14D / 30D + Area / Bar + Series toggles)
        const actCanvas = document.getElementById('admin-activity-chart');
        let actEntry = null;
        let actRange = 14;
        let actMode = 'line';
        const actVisible = { completions: true, enrollments: true };

        const renderActivity = () => {
            destroyEntry(actEntry);
            if (!actCanvas) return;
            const labels = (data.activity?.labels || []).slice(-actRange);
            const completions = (data.activity?.completions || []).slice(-actRange);
            const enrollments = (data.activity?.enrollments || []).slice(-actRange);
            const t = theme();

            const datasets = [];
            if (actVisible.completions) {
                datasets.push({
                    label: 'Lesson completions',
                    data: completions,
                    borderColor: PALETTE.brand,
                    backgroundColor: actMode === 'bar'
                        ? PALETTE.brand
                        : (ctx) => makeGradient(ctx.chart.ctx, ctx.chart.chartArea, PALETTE.brand, 0.3, 0.0),
                    borderWidth: actMode === 'bar' ? 0 : 2.5,
                    borderRadius: actMode === 'bar' ? 6 : 0,
                    maxBarThickness: 28,
                    fill: actMode === 'line',
                    tension: 0.35,
                    pointRadius: actRange <= 14 ? 3.5 : 2,
                    pointHoverRadius: 6,
                    pointBackgroundColor: t.surface,
                    pointBorderColor: PALETTE.brand,
                    pointBorderWidth: 2,
                });
            }
            if (actVisible.enrollments) {
                datasets.push({
                    label: 'Enrollments',
                    data: enrollments,
                    borderColor: PALETTE.emeraldBright,
                    backgroundColor: actMode === 'bar'
                        ? PALETTE.emeraldBright
                        : (ctx) => makeGradient(ctx.chart.ctx, ctx.chart.chartArea, PALETTE.emeraldBright, 0.2, 0.0),
                    borderWidth: actMode === 'bar' ? 0 : 2,
                    borderDash: actMode === 'line' ? [5, 4] : [],
                    borderRadius: actMode === 'bar' ? 6 : 0,
                    maxBarThickness: 28,
                    fill: actMode === 'line',
                    tension: 0.35,
                    pointRadius: actRange <= 14 ? 3 : 1.5,
                    pointHoverRadius: 5.5,
                    pointBackgroundColor: PALETTE.emeraldBright,
                });
            }

            const chart = new Chart(actCanvas, {
                type: actMode,
                data: { labels, datasets },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    plugins: {
                        legend: { display: false },
                        gurukulCrosshair: { enabled: actMode === 'line' },
                        tooltip: baseTooltip({}),
                    },
                    scales: baseScales({}),
                },
            });
            actEntry = track(chart, renderActivity);
        };

        const rangeWrap = root.querySelector('[data-admin-range]');
        const modeWrap = root.querySelector('[data-admin-mode]');
        rangeWrap?.querySelectorAll('[data-range]').forEach((btn) => {
            btn.addEventListener('click', () => {
                actRange = Number(btn.dataset.range) || 14;
                setActivePill(rangeWrap, 'data-range', String(actRange));
                renderActivity();
                renderWork();
            });
        });
        modeWrap?.querySelectorAll('[data-mode]').forEach((btn) => {
            btn.addEventListener('click', () => {
                actMode = btn.dataset.mode;
                setActivePill(modeWrap, 'data-mode', actMode);
                renderActivity();
            });
        });
        root.querySelectorAll('[data-admin-series]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const key = btn.dataset.adminSeries;
                actVisible[key] = !actVisible[key];
                btn.classList.toggle('opacity-45', !actVisible[key]);
                btn.setAttribute('aria-pressed', actVisible[key] ? 'true' : 'false');
                renderActivity();
            });
        });
        renderActivity();

        // 5B. User Roles Interactive Doughnut
        const rolesCanvas = document.getElementById('admin-roles-donut');
        const rolesLegend = document.getElementById('admin-roles-legend');
        if (rolesCanvas && data.roles) {
            const r = data.roles;
            const total = (r.user || 0) + (r.teacher || 0) + (r.admin || 0);
            mountDoughnut(rolesCanvas, {
                labels: ['Students', 'Teachers', 'Admins'],
                values: [r.user || 0, r.teacher || 0, r.admin || 0],
                colors: [PALETTE.brand, PALETTE.emeraldBright, PALETTE.amber],
                centerPrimary: String(total),
                centerSub: 'Total users',
                legendEl: rolesLegend,
                onSliceClick: () => safeNavigate('/admin/users'),
            });
        }

        // 5C. Daily Coursework Submitted (Stacked Assignments + Quizzes)
        const workCanvas = document.getElementById('admin-work-chart');
        let workEntry = null;
        const renderWork = () => {
            destroyEntry(workEntry);
            if (!workCanvas) return;
            const labels = (data.activity?.labels || []).slice(-actRange);
            const assignments = (data.workAssignments || []).slice(-actRange);
            const quizzes = (data.workQuizzes || []).slice(-actRange);
            const t = theme();

            const chart = new Chart(workCanvas, {
                type: 'bar',
                data: {
                    labels,
                    datasets: [
                        {
                            label: 'Assignments',
                            data: assignments,
                            backgroundColor: PALETTE.brand,
                            borderRadius: 5,
                            maxBarThickness: 28,
                        },
                        {
                            label: 'Quiz attempts',
                            data: quizzes,
                            backgroundColor: PALETTE.sky,
                            borderRadius: 5,
                            maxBarThickness: 28,
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    plugins: {
                        legend: {
                            display: true,
                            position: 'top',
                            align: 'end',
                            labels: { color: t.muted, usePointStyle: true, boxWidth: 8, padding: 14 },
                        },
                        tooltip: baseTooltip({
                            footer: (items) => {
                                const sum = items.reduce((acc, it) => acc + (it.raw || 0), 0);
                                return `Total submitted: ${sum}`;
                            },
                        }),
                    },
                    scales: baseScales({ stacked: true }),
                },
            });
            workEntry = track(chart, renderWork);
        };
        renderWork();

        // 5D. Course Enrollments vs Completions Horizontal Grouped Bar
        const coursesCanvas = document.getElementById('admin-courses-chart');
        if (coursesCanvas) {
            const courses = data.courses || [];
            if (courses.length) {
                let entry = null;
                const build = () => {
                    destroyEntry(entry);
                    const t = theme();
                    const chart = new Chart(coursesCanvas, {
                        type: 'bar',
                        data: {
                            labels: courses.map((c) => (c.title.length > 22 ? c.title.slice(0, 20) + '…' : c.title)),
                            datasets: [
                                {
                                    label: 'Enrollments',
                                    data: courses.map((c) => Number(c.n || 0)),
                                    backgroundColor: PALETTE.brand,
                                    borderRadius: 6,
                                    maxBarThickness: 18,
                                },
                                {
                                    label: 'Lesson completions',
                                    data: courses.map((c) => Number(c.completions || 0)),
                                    backgroundColor: PALETTE.emeraldBright,
                                    borderRadius: 6,
                                    maxBarThickness: 18,
                                },
                            ],
                        },
                        options: {
                            indexAxis: 'y',
                            responsive: true,
                            maintainAspectRatio: false,
                            interaction: { mode: 'index', intersect: false },
                            plugins: {
                                legend: {
                                    display: true,
                                    position: 'top',
                                    align: 'end',
                                    labels: { color: t.muted, usePointStyle: true, boxWidth: 8, padding: 12 },
                                },
                                tooltip: baseTooltip({
                                    title: (items) => courses[items[0].dataIndex]?.title || '',
                                }),
                            },
                            scales: baseScales({ horizontal: true }),
                        },
                    });
                    entry = track(chart, build);
                };
                build();
            }
        }
    }

    let booted = false;
    function boot() {
        if (booted) return;
        if (!registerPlugins()) return;
        booted = true;
        initSparklines();
        initTeacherDashboard();
        initStudentDashboard();
        initAdminDashboard();
    }

    window.__redrawCharts = () => {
        const current = Array.from(instances);
        current.forEach((entry) => {
            if (instances.has(entry) && typeof entry.rebuild === 'function') {
                entry.rebuild();
            }
        });
    };

    // Wait for window load + next paint frame so Tailwind CDN layout styles are fully applied before Chart.js measures canvas containers.
    const scheduleBoot = () => requestAnimationFrame(() => requestAnimationFrame(boot));
    if (document.readyState === 'complete') {
        scheduleBoot();
    } else {
        window.addEventListener('load', scheduleBoot, { once: true });
    }
})();
