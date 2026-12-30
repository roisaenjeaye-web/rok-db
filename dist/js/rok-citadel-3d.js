/**
 * RoK Joki — Procedural 3D & Ambient Shader Engine
 * Zero external dependencies • 60fps requestAnimationFrame • DPR capped <= 2
 * Auto-pauses when tab hidden • Respects prefers-reduced-motion
 */
(function () {
    'use strict';

    const reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function rotY(p, a) {
        const c = Math.cos(a), s = Math.sin(a);
        return [p[0] * c + p[2] * s, p[1], -p[0] * s + p[2] * c];
    }

    function rotX(p, a) {
        const c = Math.cos(a), s = Math.sin(a);
        return [p[0], p[1] * c - p[2] * s, p[1] * s + p[2] * c];
    }

    function project(p, fov, cx, cy) {
        const z = p[2] + fov;
        const scale = fov / Math.max(0.5, z);
        return [cx + p[0] * scale, cy + p[1] * scale, scale, z];
    }

    // Build icosahedron vertices & edges for Citadel Crystal Core
    function buildIcosahedron(r) {
        const t = (1 + Math.sqrt(5)) / 2;
        const raw = [
            [-1, t, 0], [1, t, 0], [-1, -t, 0], [1, -t, 0],
            [0, -1, t], [0, 1, t], [0, -1, -t], [0, 1, -t],
            [t, 0, -1], [t, 0, 1], [-t, 0, -1], [-t, 0, 1]
        ];
        const verts = raw.map(v => {
            const len = Math.hypot(v[0], v[1], v[2]);
            return [v[0] / len * r, v[1] / len * r, v[2] / len * r];
        });
        const edges = [];
        for (let i = 0; i < verts.length; i++) {
            for (let j = i + 1; j < verts.length; j++) {
                const d = Math.hypot(verts[i][0] - verts[j][0], verts[i][1] - verts[j][1], verts[i][2] - verts[j][2]);
                if (d < r * 1.15) edges.push([i, j]);
            }
        }
        return { verts, edges };
    }

    function initHeroCanvas(canvas) {
        const ctx = canvas.getContext('2d');
        if (!ctx) return;

        let w = 0, h = 0, dpr = 1;
        let mx = 0, my = 0, tx = 0, ty = 0;
        let rafId = null;
        let time = 0;

        const core = buildIcosahedron(132);
        const innerCore = buildIcosahedron(74);
        const particles = Array.from({ length: 42 }, (_, i) => ({
            angle: (i / 42) * Math.PI * 2,
            radius: 175 + (i % 5) * 28,
            y: ((i % 9) - 4) * 32,
            speed: 0.002 + (i % 4) * 0.0008,
            gold: i % 3 === 0,
            size: 1.4 + (i % 3) * 0.7
        }));

        function resize() {
            const rect = canvas.getBoundingClientRect();
            dpr = Math.min(window.devicePixelRatio || 1, 2);
            w = Math.max(1, Math.floor(rect.width));
            h = Math.max(1, Math.floor(rect.height));
            canvas.width = w * dpr;
            canvas.height = h * dpr;
            ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
        }

        function drawFrame() {
            ctx.clearRect(0, 0, w, h);

            mx += (tx - mx) * 0.06;
            my += (ty - my) * 0.06;

            const cx = w * 0.52 + mx * 18;
            const cy = h * 0.48 + my * 14;

            // Ambient shader glow ribbons
            const grad = ctx.createRadialGradient(cx, cy, 12, cx, cy, Math.max(w, h) * 0.52);
            grad.addColorStop(0, 'rgba(212, 168, 83, 0.16)');
            grad.addColorStop(0.45, 'rgba(96, 165, 250, 0.05)');
            grad.addColorStop(1, 'rgba(11, 15, 23, 0)');
            ctx.fillStyle = grad;
            ctx.fillRect(0, 0, w, h);

            // Flowing horizon wave shader lines
            for (let l = 0; l < 3; l++) {
                ctx.beginPath();
                const baseY = h * (0.68 + l * 0.08);
                for (let x = 0; x <= w; x += 24) {
                    const y = baseY + Math.sin(x * 0.008 + time * (0.9 + l * 0.25) + l * 1.4) * (16 - l * 3);
                    if (x === 0) ctx.moveTo(x, y);
                    else ctx.lineTo(x, y);
                }
                ctx.strokeStyle = l === 0 ? 'rgba(212, 168, 83, 0.16)' : 'rgba(96, 165, 250, 0.09)';
                ctx.lineWidth = l === 0 ? 1.2 : 1;
                ctx.stroke();
            }

            // Orbiting rings
            const ringAngles = [
                { rx: 0.95 + my * 0.15, rz: 0.25, r: 196, color: 'rgba(212, 168, 83, 0.22)' },
                { rx: 1.25 - my * 0.1, rz: -0.45, r: 230, color: 'rgba(45, 212, 168, 0.14)' }
            ];
            ringAngles.forEach((rg, idx) => {
                ctx.beginPath();
                for (let i = 0; i <= 72; i++) {
                    const a = (i / 72) * Math.PI * 2 + time * (idx === 0 ? 0.25 : -0.18);
                    let p = [Math.cos(a) * rg.r, 0, Math.sin(a) * rg.r];
                    p = rotX(p, rg.rx);
                    p = rotY(p, rg.rz + mx * 0.25);
                    const pr = project(p, 520, cx, cy);
                    if (i === 0) ctx.moveTo(pr[0], pr[1]);
                    else ctx.lineTo(pr[0], pr[1]);
                }
                ctx.strokeStyle = rg.color;
                ctx.lineWidth = 1;
                ctx.stroke();
            });

            // Orbiting beacon particles
            particles.forEach(pt => {
                const a = pt.angle + time * pt.speed * 40;
                let p = [Math.cos(a) * pt.radius, pt.y + Math.sin(time + pt.angle) * 8, Math.sin(a) * pt.radius];
                p = rotX(p, 0.35 + my * 0.2);
                const pr = project(p, 520, cx, cy);
                const alpha = Math.max(0.15, Math.min(0.85, (1 - (pr[3] - 280) / 560)));
                ctx.beginPath();
                ctx.arc(pr[0], pr[1], pt.size * pr[2], 0, Math.PI * 2);
                ctx.fillStyle = pt.gold ? `rgba(229, 188, 105, ${alpha})` : `rgba(45, 212, 168, ${alpha * 0.75})`;
                ctx.fill();
            });

            // Outer 3D Wireframe Citadel Crystal
            const projectedOuter = core.verts.map(v => {
                let p = rotY(v, time * 0.28 + mx * 0.65);
                p = rotX(p, 0.32 + Math.sin(time * 0.35) * 0.14 + my * 0.45);
                return project(p, 520, cx, cy);
            });

            ctx.lineWidth = 1.15;
            core.edges.forEach(([i, j]) => {
                const a = projectedOuter[i], b = projectedOuter[j];
                const depth = Math.max(0.14, Math.min(0.75, 1.15 - ((a[3] + b[3]) / 2) / 760));
                ctx.beginPath();
                ctx.moveTo(a[0], a[1]);
                ctx.lineTo(b[0], b[1]);
                ctx.strokeStyle = `rgba(212, 168, 83, ${depth})`;
                ctx.stroke();
            });

            projectedOuter.forEach(pt => {
                ctx.beginPath();
                ctx.arc(pt[0], pt[1], 2.2 * pt[2], 0, Math.PI * 2);
                ctx.fillStyle = 'rgba(244, 211, 139, 0.85)';
                ctx.fill();
            });

            // Inner Counter-Rotating Wireframe
            const projectedInner = innerCore.verts.map(v => {
                let p = rotY(v, -time * 0.42 - mx * 0.4);
                p = rotX(p, -0.4 + my * 0.35);
                return project(p, 520, cx, cy);
            });
            ctx.lineWidth = 0.9;
            innerCore.edges.forEach(([i, j]) => {
                const a = projectedInner[i], b = projectedInner[j];
                ctx.beginPath();
                ctx.moveTo(a[0], a[1]);
                ctx.lineTo(b[0], b[1]);
                ctx.strokeStyle = 'rgba(45, 212, 168, 0.32)';
                ctx.stroke();
            });

            if (!reducedMotion && !document.hidden) {
                time += 0.014;
                rafId = requestAnimationFrame(drawFrame);
            }
        }

        const stage = canvas.parentElement;
        if (stage) {
            stage.addEventListener('pointermove', (e) => {
                const r = stage.getBoundingClientRect();
                tx = ((e.clientX - r.left) / Math.max(1, r.width) - 0.5) * 2;
                ty = ((e.clientY - r.top) / Math.max(1, r.height) - 0.5) * 2;
            });
            stage.addEventListener('pointerleave', () => { tx = 0; ty = 0; });
        }

        resize();
        drawFrame();
        window.addEventListener('resize', () => {
            resize();
            if (reducedMotion || document.hidden) drawFrame();
        });
        document.addEventListener('visibilitychange', () => {
            if (!document.hidden && !reducedMotion && !rafId) {
                rafId = requestAnimationFrame(drawFrame);
            } else if (document.hidden && rafId) {
                cancelAnimationFrame(rafId);
                rafId = null;
            }
        });
    }

    function initRadarCanvas(canvas) {
        const ctx = canvas.getContext('2d');
        if (!ctx) return;

        const readyCount = Math.max(0, parseInt(canvas.dataset.readyCount || '0', 10));
        const totalCount = Math.max(readyCount, parseInt(canvas.dataset.totalCount || '6', 10));
        const nodeCount = Math.min(18, Math.max(4, totalCount));

        let size = 96, dpr = 1, time = 0, rafId = null;
        let hoverTilt = 0;

        const nodes = Array.from({ length: nodeCount }, (_, i) => ({
            lon: (i / nodeCount) * Math.PI * 2,
            lat: ((i % 5) - 2) * 0.42,
            isReady: i < Math.min(readyCount, nodeCount)
        }));

        function resize() {
            const rect = canvas.getBoundingClientRect();
            dpr = Math.min(window.devicePixelRatio || 1, 2);
            size = Math.max(48, Math.floor(Math.min(rect.width, rect.height)));
            canvas.width = size * dpr;
            canvas.height = size * dpr;
            ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
        }

        function drawFrame() {
            ctx.clearRect(0, 0, size, size);
            const cx = size / 2;
            const cy = size / 2;
            const r = size * 0.38;

            // Rotating latitude/longitude wireframe sphere
            ctx.lineWidth = 0.8;
            for (let m = 0; m < 4; m++) {
                const rot = (m / 4) * Math.PI + time * 0.45 + hoverTilt;
                ctx.beginPath();
                for (let i = 0; i <= 32; i++) {
                    const a = (i / 32) * Math.PI * 2;
                    let p = [Math.cos(a) * r, Math.sin(a) * r, 0];
                    p = rotY(p, rot);
                    p = rotX(p, 0.38);
                    const pr = project(p, 190, cx, cy);
                    if (i === 0) ctx.moveTo(pr[0], pr[1]);
                    else ctx.lineTo(pr[0], pr[1]);
                }
                ctx.strokeStyle = 'rgba(212, 168, 83, 0.24)';
                ctx.stroke();
            }

            // Equator sweep ring
            ctx.beginPath();
            ctx.ellipse(cx, cy, r * 1.02, r * 0.38, -0.18, 0, Math.PI * 2);
            ctx.strokeStyle = 'rgba(96, 165, 250, 0.32)';
            ctx.stroke();

            // Plot KD orbital nodes (emerald = ready, sapphire = cooldown)
            nodes.forEach(n => {
                const a = n.lon + time * 0.55 + hoverTilt;
                let p = [
                    Math.cos(n.lat) * Math.cos(a) * r,
                    Math.sin(n.lat) * r,
                    Math.cos(n.lat) * Math.sin(a) * r
                ];
                p = rotX(p, 0.38);
                const pr = project(p, 190, cx, cy);
                const front = pr[3] < 190;
                ctx.beginPath();
                ctx.arc(pr[0], pr[1], (n.isReady ? 2.8 : 2.1) * (front ? 1.15 : 0.75), 0, Math.PI * 2);
                ctx.fillStyle = n.isReady
                    ? (front ? '#2dd4a8' : 'rgba(45, 212, 168, 0.4)')
                    : (front ? '#60a5fa' : 'rgba(96, 165, 250, 0.35)');
                ctx.fill();
            });

            // Radar center core glow
            const cg = ctx.createRadialGradient(cx, cy, 1, cx, cy, r * 0.35);
            cg.addColorStop(0, readyCount > 0 ? 'rgba(45, 212, 168, 0.42)' : 'rgba(212, 168, 83, 0.32)');
            cg.addColorStop(1, 'rgba(0,0,0,0)');
            ctx.fillStyle = cg;
            ctx.beginPath();
            ctx.arc(cx, cy, r * 0.35, 0, Math.PI * 2);
            ctx.fill();

            if (!reducedMotion && !document.hidden) {
                time += 0.018;
                rafId = requestAnimationFrame(drawFrame);
            }
        }

        const shell = canvas.parentElement;
        if (shell) {
            shell.addEventListener('pointermove', (e) => {
                const rect = shell.getBoundingClientRect();
                hoverTilt = ((e.clientX - rect.left) / Math.max(1, rect.width) - 0.5) * 1.4;
            });
            shell.addEventListener('pointerleave', () => { hoverTilt = 0; });
        }

        resize();
        drawFrame();
        window.addEventListener('resize', () => {
            resize();
            if (reducedMotion || document.hidden) drawFrame();
        });
        document.addEventListener('visibilitychange', () => {
            if (!document.hidden && !reducedMotion && !rafId) {
                rafId = requestAnimationFrame(drawFrame);
            } else if (document.hidden && rafId) {
                cancelAnimationFrame(rafId);
                rafId = null;
            }
        });
    }

    function boot() {
        document.querySelectorAll('canvas[data-citadel-3d="hero"]').forEach(initHeroCanvas);
        document.querySelectorAll('canvas[data-citadel-3d="radar"]').forEach(initRadarCanvas);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
})();
