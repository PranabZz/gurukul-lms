/**
 * S-PHP LMS — Custom Rough.js Markdown DSL Renderer (v2)
 *
 * Supported DSL commands inside ```rough code blocks:
 *   title: Diagram Title
 *   canvas 760x260
 *   flow: Client -> Router -> Controller -> DB   (supports multiple rows!)
 *   group "API Layer" at 20,20 size 360,180 color #52525b
 *   box id "Label\nSub" [at x,y] [size w,h] [color #hex] [fill #hex]
 *   circle id "Label" [at x,y] [r 36] [color #hex] [fill #hex]
 *   diamond id "Label" [at x,y] [size w,h] [color #hex] [fill #hex]
 *   note "Reminder text" [at x,y] [size w,h] [color #hex]
 *   text "Standalone text" at x,y [color #hex]
 *   arrow fromId -> toId ["Optional Label"] [color #hex]
 *   line x1,y1 -> x2,y2 [color #hex]
 */
(function (global) {
    'use strict';

    const SVG_NS = 'http://www.w3.org/2000/svg';

    function createSvgEl(tag, attrs, text) {
        const el = document.createElementNS(SVG_NS, tag);
        for (const [k, v] of Object.entries(attrs || {})) {
            el.setAttribute(k, String(v));
        }
        if (text !== undefined && text !== null) {
            el.textContent = String(text);
        }
        return el;
    }

    function translucentFill(color, customFill) {
        if (customFill) return customFill;
        if (!color) return 'rgba(255,255,255,0.06)';
        const hex6 = color.match(/^#([0-9a-fA-F]{6})$/);
        if (hex6) return color + '1a';
        const hex3 = color.match(/^#([0-9a-fA-F])([0-9a-fA-F])([0-9a-fA-F])$/);
        if (hex3) {
            return '#' + hex3[1] + hex3[1] + hex3[2] + hex3[2] + hex3[3] + hex3[3] + '1a';
        }
        return 'rgba(255,255,255,0.06)';
    }

    function appendMultilineText(svg, cx, cy, rawLabel, attrs) {
        const lines = String(rawLabel || '').split('\\n');
        const fontSize = parseFloat(attrs['font-size'] || '13');
        const lineHeight = fontSize * 1.3;
        const startY = cy - ((lines.length - 1) * lineHeight) / 2 + fontSize * 0.35;
        const textEl = createSvgEl('text', Object.assign({
            x: cx,
            y: startY,
            'text-anchor': 'middle',
            fill: '#f4f4f5',
            'font-family': 'Inter, sans-serif'
        }, attrs));

        lines.forEach((ln, idx) => {
            const tspan = createSvgEl('tspan', {
                x: cx,
                dy: idx === 0 ? 0 : lineHeight
            }, ln);
            textEl.appendChild(tspan);
        });
        svg.appendChild(textEl);
    }

    function parseRoughDsl(dsl) {
        const lines = String(dsl || '').replace(/\r\n/g, '\n').split('\n');
        let width = 720;
        let height = 220;
        let explicitHeight = false;
        const nodes = {};
        const groups = [];
        const drawOps = [];
        const flowRows = [];
        let autoX = 30;

        for (const rawLine of lines) {
            const line = rawLine.trim();
            if (!line || line.startsWith('#') || line.startsWith('//') || /^title\s*:/i.test(line)) {
                continue;
            }

            // canvas 760x260
            let m = line.match(/^canvas\s+(\d+)\s*x\s*(\d+)$/i);
            if (m) {
                width = Math.max(320, parseInt(m[1], 10));
                height = Math.max(120, parseInt(m[2], 10));
                explicitHeight = true;
                continue;
            }

            // group "Cluster" at x,y size w,h color #hex
            m = line.match(/^group\s+"([^"]*)"(.*)$/i);
            if (m) {
                const label = m[1];
                const rest = m[2] || '';
                const at = rest.match(/at\s+(-?\d+)\s*,\s*(-?\d+)/i);
                const sz = rest.match(/size\s+(\d+)\s*,\s*(\d+)/i);
                const col = rest.match(/color\s+(#[0-9a-fA-F]{3,8}|[a-zA-Z]+)/i);
                groups.push({
                    label,
                    x: at ? parseInt(at[1], 10) : 16,
                    y: at ? parseInt(at[2], 10) : 16,
                    w: sz ? parseInt(sz[1], 10) : 260,
                    h: sz ? parseInt(sz[2], 10) : 160,
                    color: col ? col[1] : '#52525b'
                });
                continue;
            }

            // flow: Step A -> Step B -> Step C
            m = line.match(/^flow\s*:\s*(.+)$/i);
            if (m) {
                const steps = m[1].split('->').map(s => s.trim()).filter(Boolean);
                if (steps.length > 0) {
                    flowRows.push(steps);
                }
                continue;
            }

            // box id "Label" [at x,y] [size w,h] [color #hex] [fill #hex]
            m = line.match(/^box\s+([a-zA-Z0-9_-]+)\s+"([^"]*)"(.*)$/i);
            if (m) {
                const id = m[1];
                const label = m[2];
                const rest = m[3] || '';
                const at = rest.match(/at\s+(-?\d+)\s*,\s*(-?\d+)/i);
                const sz = rest.match(/size\s+(\d+)\s*,\s*(\d+)/i);
                const col = rest.match(/color\s+(#[0-9a-fA-F]{3,8}|[a-zA-Z]+)/i);
                const fill = rest.match(/fill\s+(#[0-9a-fA-F]{3,8}|[a-zA-Z]+)/i);
                const maxLineLen = Math.max(...label.split('\\n').map(s => s.length));
                const w = sz ? parseInt(sz[1], 10) : Math.max(115, Math.min(200, maxLineLen * 8 + 34));
                const h = sz ? parseInt(sz[2], 10) : Math.max(54, label.split('\\n').length * 22 + 24);
                const x = at ? parseInt(at[1], 10) : autoX;
                const y = at ? parseInt(at[2], 10) : Math.floor((height - h) / 2);
                if (!at) autoX += w + 48;
                nodes[id] = { id, x, y, w, h, cx: x + w / 2, cy: y + h / 2 };
                drawOps.push({ type: 'box', x, y, w, h, label, color: col ? col[1] : '#e4e4e7', fill: fill ? fill[1] : null });
                continue;
            }

            // circle id "Label" [at x,y] [r 36] [color #hex] [fill #hex]
            m = line.match(/^circle\s+([a-zA-Z0-9_-]+)\s+"([^"]*)"(.*)$/i);
            if (m) {
                const id = m[1];
                const label = m[2];
                const rest = m[3] || '';
                const at = rest.match(/at\s+(-?\d+)\s*,\s*(-?\d+)/i);
                const rad = rest.match(/r\s+(\d+)/i);
                const col = rest.match(/color\s+(#[0-9a-fA-F]{3,8}|[a-zA-Z]+)/i);
                const fill = rest.match(/fill\s+(#[0-9a-fA-F]{3,8}|[a-zA-Z]+)/i);
                const r = rad ? parseInt(rad[1], 10) : 36;
                const cx = at ? parseInt(at[1], 10) : autoX + r;
                const cy = at ? parseInt(at[2], 10) : Math.floor(height / 2);
                if (!at) autoX += r * 2 + 48;
                nodes[id] = { id, x: cx - r, y: cy - r, w: r * 2, h: r * 2, cx, cy };
                drawOps.push({ type: 'circle', cx, cy, r, label, color: col ? col[1] : '#38bdf8', fill: fill ? fill[1] : null });
                continue;
            }

            // diamond id "Label" [at x,y] [size w,h] [color #hex] [fill #hex]
            m = line.match(/^diamond\s+([a-zA-Z0-9_-]+)\s+"([^"]*)"(.*)$/i);
            if (m) {
                const id = m[1];
                const label = m[2];
                const rest = m[3] || '';
                const at = rest.match(/at\s+(-?\d+)\s*,\s*(-?\d+)/i);
                const sz = rest.match(/size\s+(\d+)\s*,\s*(\d+)/i);
                const col = rest.match(/color\s+(#[0-9a-fA-F]{3,8}|[a-zA-Z]+)/i);
                const fill = rest.match(/fill\s+(#[0-9a-fA-F]{3,8}|[a-zA-Z]+)/i);
                const w = sz ? parseInt(sz[1], 10) : 130;
                const h = sz ? parseInt(sz[2], 10) : 80;
                const x = at ? parseInt(at[1], 10) : autoX;
                const y = at ? parseInt(at[2], 10) : Math.floor((height - h) / 2);
                if (!at) autoX += w + 48;
                nodes[id] = { id, x, y, w, h, cx: x + w / 2, cy: y + h / 2 };
                drawOps.push({ type: 'diamond', x, y, w, h, label, color: col ? col[1] : '#f59e0b', fill: fill ? fill[1] : null });
                continue;
            }

            // arrow from -> to ["Label"] [color #hex]
            m = line.match(/^arrow\s+([a-zA-Z0-9_-]+)\s*->\s*([a-zA-Z0-9_-]+)(.*)$/i);
            if (m) {
                const from = m[1];
                const to = m[2];
                const rest = m[3] || '';
                const lbl = rest.match(/"([^"]*)"/);
                const col = rest.match(/color\s+(#[0-9a-fA-F]{3,8}|[a-zA-Z]+)/i);
                drawOps.push({ type: 'arrow', from, to, label: lbl ? lbl[1] : '', color: col ? col[1] : '#a1a1aa' });
                continue;
            }

            // line x1,y1 -> x2,y2 [color #hex]
            m = line.match(/^line\s+(-?\d+)\s*,\s*(-?\d+)\s*->\s*(-?\d+)\s*,\s*(-?\d+)(.*)$/i);
            if (m) {
                const rest = m[5] || '';
                const col = rest.match(/color\s+(#[0-9a-fA-F]{3,8}|[a-zA-Z]+)/i);
                drawOps.push({
                    type: 'line',
                    x1: parseInt(m[1], 10),
                    y1: parseInt(m[2], 10),
                    x2: parseInt(m[3], 10),
                    y2: parseInt(m[4], 10),
                    color: col ? col[1] : '#71717a'
                });
                continue;
            }

            // note "Label" [at x,y] [size w,h] [color #hex]
            m = line.match(/^note\s+"([^"]*)"(.*)$/i);
            if (m) {
                const label = m[1];
                const rest = m[2] || '';
                const at = rest.match(/at\s+(-?\d+)\s*,\s*(-?\d+)/i);
                const sz = rest.match(/size\s+(\d+)\s*,\s*(\d+)/i);
                const col = rest.match(/color\s+(#[0-9a-fA-F]{3,8}|[a-zA-Z]+)/i);
                drawOps.push({
                    type: 'note',
                    label,
                    x: at ? parseInt(at[1], 10) : 20,
                    y: at ? parseInt(at[2], 10) : 16,
                    w: sz ? parseInt(sz[1], 10) : 200,
                    h: sz ? parseInt(sz[2], 10) : 40,
                    color: col ? col[1] : '#f59e0b'
                });
                continue;
            }

            // text "Label" at x,y [color #hex]
            m = line.match(/^text\s+"([^"]*)"(.*)$/i);
            if (m) {
                const label = m[1];
                const rest = m[2] || '';
                const at = rest.match(/at\s+(-?\d+)\s*,\s*(-?\d+)/i);
                const col = rest.match(/color\s+(#[0-9a-fA-F]{3,8}|[a-zA-Z]+)/i);
                drawOps.push({
                    type: 'text',
                    label,
                    x: at ? parseInt(at[1], 10) : Math.floor(width / 2),
                    y: at ? parseInt(at[2], 10) : height - 18,
                    color: col ? col[1] : '#a1a1aa'
                });
            }
        }

        // Layout flow rows cleanly without overlap
        if (flowRows.length > 0) {
            const colors = ['#ff2d20', '#38bdf8', '#10b981', '#f59e0b', '#a855f7', '#ec4899'];
            const rowH = 92;
            const boxH = 56;
            if (!explicitHeight && flowRows.length > 1) {
                height = Math.max(height, flowRows.length * rowH + 40);
            }
            const totalRowsH = flowRows.length * boxH + (flowRows.length - 1) * 34;
            const startY = Math.max(24, Math.floor((height - totalRowsH) / 2));

            flowRows.forEach((steps, rIdx) => {
                const n = steps.length;
                const gap = 42;
                const padX = 24;
                const boxW = Math.max(92, Math.min(150, Math.floor((width - padX * 2 - gap * (n - 1)) / n)));
                const totalW = n * boxW + (n - 1) * gap;
                const startX = Math.max(padX, Math.floor((width - totalW) / 2));
                const y = startY + rIdx * (boxH + 34);

                steps.forEach((label, idx) => {
                    const id = `_flow_${rIdx}_${idx}`;
                    const x = startX + idx * (boxW + gap);
                    const color = colors[(idx + rIdx) % colors.length];
                    nodes[id] = { id, x, y, w: boxW, h: boxH, cx: x + boxW / 2, cy: y + boxH / 2 };
                    drawOps.push({ type: 'box', x, y, w: boxW, h: boxH, label, color, fill: null });
                    if (idx > 0) {
                        drawOps.push({ type: 'arrow', from: `_flow_${rIdx}_${idx - 1}`, to: id, label: '', color: '#a1a1aa' });
                    }
                });
            });
        }

        return { width, height, nodes, groups, drawOps };
    }

    function drawCoordinateGrid(svg, width, height) {
        const g = createSvgEl('g', { opacity: '0.28' });
        for (let x = 50; x < width; x += 50) {
            g.appendChild(createSvgEl('line', { x1: x, y1: 0, x2: x, y2: height, stroke: '#52525b', 'stroke-width': '0.6', 'stroke-dasharray': '2,4' }));
            g.appendChild(createSvgEl('text', { x: x + 3, y: 11, fill: '#71717a', 'font-size': '9', 'font-family': 'JetBrains Mono, monospace' }, x));
        }
        for (let y = 50; y < height; y += 50) {
            g.appendChild(createSvgEl('line', { x1: 0, y1: y, x2: width, y2: y, stroke: '#52525b', 'stroke-width': '0.6', 'stroke-dasharray': '2,4' }));
            g.appendChild(createSvgEl('text', { x: 4, y: y - 3, fill: '#71717a', 'font-size': '9', 'font-family': 'JetBrains Mono, monospace' }, y));
        }
        svg.appendChild(g);
    }

    function renderSvg(svg) {
        if (typeof global.rough === 'undefined') return;
        const dsl = svg.getAttribute('data-rough-dsl') || '';
        const { width, height, nodes, groups, drawOps } = parseRoughDsl(dsl);

        svg.innerHTML = '';
        svg.setAttribute('viewBox', `0 0 ${width} ${height}`);

        if (svg.dataset.roughGrid === '1') {
            drawCoordinateGrid(svg, width, height);
        }

        const rc = global.rough.svg(svg);

        // Render background groups first
        for (const grp of groups) {
            svg.appendChild(rc.rectangle(grp.x, grp.y, grp.w, grp.h, {
                stroke: grp.color,
                strokeWidth: 1.2,
                roughness: 1.2,
                strokeLineDash: [6, 5],
                fill: 'rgba(255,255,255,0.015)',
                fillStyle: 'solid'
            }));
            svg.appendChild(createSvgEl('text', {
                x: grp.x + 12,
                y: grp.y + 18,
                fill: '#a1a1aa',
                'font-size': '11',
                'font-family': 'JetBrains Mono, monospace'
            }, grp.label));
        }

        for (const op of drawOps) {
            if (op.type === 'box') {
                svg.appendChild(rc.rectangle(op.x, op.y, op.w, op.h, {
                    stroke: op.color,
                    strokeWidth: 1.7,
                    roughness: 1.35,
                    fill: translucentFill(op.color, op.fill),
                    fillStyle: 'hachure',
                    hachureGap: 7
                }));
                appendMultilineText(svg, op.x + op.w / 2, op.y + op.h / 2, op.label, {
                    'font-size': '13',
                    'font-weight': '500'
                });
            } else if (op.type === 'circle') {
                svg.appendChild(rc.circle(op.cx, op.cy, op.r * 2, {
                    stroke: op.color,
                    strokeWidth: 1.7,
                    roughness: 1.35,
                    fill: translucentFill(op.color, op.fill),
                    fillStyle: 'hachure'
                }));
                appendMultilineText(svg, op.cx, op.cy, op.label, {
                    'font-size': '12.5',
                    'font-weight': '500'
                });
            } else if (op.type === 'diamond') {
                const cx = op.x + op.w / 2;
                const cy = op.y + op.h / 2;
                svg.appendChild(rc.polygon([
                    [cx, op.y],
                    [op.x + op.w, cy],
                    [cx, op.y + op.h],
                    [op.x, cy]
                ], {
                    stroke: op.color,
                    strokeWidth: 1.7,
                    roughness: 1.3,
                    fill: translucentFill(op.color, op.fill),
                    fillStyle: 'hachure'
                }));
                appendMultilineText(svg, cx, cy, op.label, {
                    'font-size': '12',
                    'font-weight': '500'
                });
            } else if (op.type === 'note') {
                svg.appendChild(rc.rectangle(op.x, op.y, op.w, op.h, {
                    stroke: op.color,
                    strokeWidth: 1.2,
                    roughness: 1.7,
                    strokeLineDash: [4, 4]
                }));
                appendMultilineText(svg, op.x + op.w / 2, op.y + op.h / 2, op.label, {
                    fill: '#d4d4d8',
                    'font-size': '11.5',
                    'font-family': 'JetBrains Mono, monospace'
                });
            } else if (op.type === 'line') {
                svg.appendChild(rc.line(op.x1, op.y1, op.x2, op.y2, {
                    stroke: op.color,
                    strokeWidth: 1.4,
                    roughness: 1.25
                }));
            } else if (op.type === 'text') {
                appendMultilineText(svg, op.x, op.y, op.label, {
                    fill: op.color,
                    'font-size': '12',
                    'font-family': 'JetBrains Mono, monospace'
                });
            } else if (op.type === 'arrow') {
                const a = nodes[op.from];
                const b = nodes[op.to];
                if (!a || !b) continue;

                let x1, y1, x2, y2;
                const dx = b.cx - a.cx;
                const dy = b.cy - a.cy;
                if (Math.abs(dx) >= Math.abs(dy)) {
                    x1 = dx >= 0 ? a.x + a.w + 4 : a.x - 4;
                    y1 = a.cy;
                    x2 = dx >= 0 ? b.x - 6 : b.x + b.w + 6;
                    y2 = b.cy;
                } else {
                    x1 = a.cx;
                    y1 = dy >= 0 ? a.y + a.h + 4 : a.y - 4;
                    x2 = b.cx;
                    y2 = dy >= 0 ? b.y - 6 : b.y + b.h + 6;
                }

                svg.appendChild(rc.line(x1, y1, x2, y2, {
                    stroke: op.color,
                    strokeWidth: 1.6,
                    roughness: 1.1
                }));

                const angle = Math.atan2(y2 - y1, x2 - x1);
                const headLen = 9;
                const hx1 = x2 - headLen * Math.cos(angle - Math.PI / 6);
                const hy1 = y2 - headLen * Math.sin(angle - Math.PI / 6);
                const hx2 = x2 - headLen * Math.cos(angle + Math.PI / 6);
                const hy2 = y2 - headLen * Math.sin(angle + Math.PI / 6);
                svg.appendChild(rc.line(x2, y2, hx1, hy1, { stroke: op.color, strokeWidth: 1.6, roughness: 0.9 }));
                svg.appendChild(rc.line(x2, y2, hx2, hy2, { stroke: op.color, strokeWidth: 1.6, roughness: 0.9 }));

                if (op.label) {
                    svg.appendChild(createSvgEl('text', {
                        x: (x1 + x2) / 2,
                        y: (y1 + y2) / 2 - 8,
                        'text-anchor': 'middle',
                        fill: '#a1a1aa',
                        'font-size': '11',
                        'font-family': 'JetBrains Mono, monospace'
                    }, op.label));
                }
            }
        }
    }

    function downloadSvg(btn) {
        const figure = btn.closest('figure');
        if (!figure) return;
        const svg = figure.querySelector('svg[data-rough-dsl]');
        if (!svg) return;
        const clone = svg.cloneNode(true);
        clone.setAttribute('xmlns', SVG_NS);
        const bg = createSvgEl('rect', { width: '100%', height: '100%', fill: '#0e0e11' });
        clone.insertBefore(bg, clone.firstChild);
        const blob = new Blob([clone.outerHTML], { type: 'image/svg+xml;charset=utf-8' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = (svg.getAttribute('aria-label') || 'diagram').toLowerCase().replace(/[^a-z0-9]+/g, '-') + '.svg';
        document.body.appendChild(a);
        a.click();
        a.remove();
        URL.revokeObjectURL(url);
    }

    function renderAll(root, opts) {
        const scope = root || document;
        const showGrid = opts && opts.grid;
        scope.querySelectorAll('svg[data-rough-dsl]').forEach(svg => {
            if (opts && typeof opts.grid === 'boolean') {
                svg.dataset.roughGrid = showGrid ? '1' : '0';
            }
            renderSvg(svg);
        });
    }

    global.LmsRough = { renderAll, renderSvg, parseRoughDsl, downloadSvg };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => renderAll(document));
    } else {
        renderAll(document);
    }
})(window);
