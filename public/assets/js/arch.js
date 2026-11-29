/**
 * Flower-arch portal — GSAP enter transition, canvas petals/dust, parallax.
 * sessionStorage key: fs_arch_entered
 *
 * Optional media (drop-in; JPG always falls back):
 *   public/assets/media/arch-portal.mp4
 *   public/assets/media/arch-portal.glb  (hook reserved; loader not bundled)
 */
(function () {
    'use strict';

    var STORAGE_KEY = 'fs_arch_entered';
    var body = document.body;
    if (!body || !body.classList.contains('arch-page')) {
        return;
    }

    var stage = document.getElementById('archStage');
    var media = document.getElementById('archMedia');
    var backdrop = document.getElementById('archBackdrop');
    var video = document.getElementById('archVideo');
    var canvas = document.getElementById('archCanvas');
    var mask = document.getElementById('archPortalMask');
    var glow = document.getElementById('archWarmGlow');
    var enterBtn = document.getElementById('archEnterBtn');
    var orbitBtn = document.getElementById('archOrbitBtn');
    var skipLink = document.getElementById('archSkipShop');
    var storefrontUrl = body.getAttribute('data-storefront-url') || 'storefront.php';
    var archCx = body.getAttribute('data-arch-cx') || '50%';
    var archCy = body.getAttribute('data-arch-cy') || '46%';
    var glbUrl = body.getAttribute('data-arch-glb') || '';
    var reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var entering = false;
    var particles = [];
    var rafId = 0;
    var ctx = null;
    var wind = 0;

    document.documentElement.style.setProperty('--arch-cx', archCx);
    document.documentElement.style.setProperty('--arch-cy', archCy);

    function markEntered() {
        try {
            sessionStorage.setItem(STORAGE_KEY, '1');
        } catch (err) { /* private mode */ }
    }

    function goStorefront() {
        markEntered();
        window.location.href = storefrontUrl;
    }

    function initOptionalMedia() {
        if (video && media) {
            var playPromise = video.play();
            if (playPromise && typeof playPromise.then === 'function') {
                playPromise.then(function () {
                    media.classList.add('has-video');
                }).catch(function () {
                    /* Autoplay blocked or missing codec — keep JPG */
                });
            }
        }

        /* Future GLB: when a real model file is present, mount here (no 3D runtime bundled yet). */
        if (glbUrl) {
            var slot = document.getElementById('archModelSlot');
            if (slot) {
                slot.hidden = false;
                slot.setAttribute('data-model-src', glbUrl);
                slot.setAttribute('data-model-status', 'reserved');
                /* Drop in a viewer later, e.g. <model-viewer src="..."> or three.js — JPG remains visible underneath. */
            }
        }
    }

    function initCanvas() {
        if (!canvas || reducedMotion) {
            return;
        }
        ctx = canvas.getContext('2d');
        resizeCanvas();
        var area = window.innerWidth * window.innerHeight;
        var count = Math.min(78, Math.floor(area / 22000) + 36);
        particles = [];
        for (var i = 0; i < count; i++) {
            particles.push(makeParticle(true));
        }
        loop(0);
        window.addEventListener('resize', onResize);
        document.addEventListener('visibilitychange', function () {
            if (document.hidden) {
                if (rafId) {
                    cancelAnimationFrame(rafId);
                    rafId = 0;
                }
            } else if (!entering && !rafId) {
                loop(performance.now());
            }
        });
    }

    function onResize() {
        resizeCanvas();
    }

    function resizeCanvas() {
        if (!canvas) return;
        var dpr = Math.min(window.devicePixelRatio || 1, 2);
        canvas.width = Math.floor(window.innerWidth * dpr);
        canvas.height = Math.floor(window.innerHeight * dpr);
        if (ctx) {
            ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
        }
    }

    function makeParticle(randomY) {
        var roll = Math.random();
        var kind = roll > 0.55 ? 'petal' : (roll > 0.22 ? 'dust' : 'spark');
        return {
            x: Math.random() * window.innerWidth,
            y: randomY ? Math.random() * window.innerHeight : -24 - Math.random() * 60,
            r: kind === 'petal' ? 4 + Math.random() * 7 : (kind === 'dust' ? 0.9 + Math.random() * 1.8 : 1.2 + Math.random() * 2.2),
            vx: (Math.random() - 0.5) * 0.45,
            vy: kind === 'petal' ? 0.35 + Math.random() * 0.7 : 0.18 + Math.random() * 0.45,
            rot: Math.random() * Math.PI * 2,
            vr: (Math.random() - 0.5) * 0.04,
            kind: kind,
            alpha: kind === 'petal' ? 0.4 + Math.random() * 0.45 : 0.2 + Math.random() * 0.4,
            warm: Math.random(),
            sway: 0.5 + Math.random() * 1.5
        };
    }

    function drawWarmVeil(ts) {
        var w = window.innerWidth;
        var h = window.innerHeight;
        var pulse = 0.5 + 0.5 * Math.sin((ts || 0) * 0.0011);
        var g = ctx.createRadialGradient(w * 0.5, h * 0.44, 20, w * 0.5, h * 0.44, Math.max(w, h) * 0.42);
        g.addColorStop(0, 'rgba(255, 200, 130, ' + (0.07 + pulse * 0.05) + ')');
        g.addColorStop(0.45, 'rgba(255, 170, 90, ' + (0.03 + pulse * 0.02) + ')');
        g.addColorStop(1, 'rgba(255, 150, 60, 0)');
        ctx.fillStyle = g;
        ctx.fillRect(0, 0, w, h);
    }

    function loop(ts) {
        if (entering || !ctx) return;
        rafId = requestAnimationFrame(loop);
        var w = window.innerWidth;
        var h = window.innerHeight;
        wind = Math.sin((ts || 0) * 0.00035) * 0.35;
        ctx.clearRect(0, 0, w, h);
        drawWarmVeil(ts);

        for (var i = 0; i < particles.length; i++) {
            var p = particles[i];
            p.x += p.vx + wind * p.sway + Math.sin(((ts || 0) * 0.0005) + i) * 0.16;
            p.y += p.vy;
            p.rot += p.vr;

            if (p.y > h + 36 || p.x < -50 || p.x > w + 50) {
                particles[i] = makeParticle(false);
                continue;
            }

            ctx.save();
            ctx.translate(p.x, p.y);
            ctx.rotate(p.rot);
            ctx.globalAlpha = p.alpha;

            if (p.kind === 'petal') {
                var g = ctx.createRadialGradient(0, 0, 0, 0, 0, p.r * 1.4);
                if (p.warm > 0.66) {
                    g.addColorStop(0, 'rgba(255, 210, 160, 0.95)');
                    g.addColorStop(1, 'rgba(220, 120, 70, 0)');
                } else if (p.warm > 0.33) {
                    g.addColorStop(0, 'rgba(255, 175, 195, 0.95)');
                    g.addColorStop(1, 'rgba(190, 70, 110, 0)');
                } else {
                    g.addColorStop(0, 'rgba(255, 240, 220, 0.95)');
                    g.addColorStop(1, 'rgba(200, 140, 90, 0)');
                }
                ctx.fillStyle = g;
                ctx.beginPath();
                ctx.ellipse(0, 0, p.r * 1.45, p.r * 0.68, 0, 0, Math.PI * 2);
                ctx.fill();
                ctx.beginPath();
                ctx.ellipse(p.r * 0.15, -p.r * 0.1, p.r * 0.85, p.r * 0.4, 0.4, 0, Math.PI * 2);
                ctx.globalAlpha = p.alpha * 0.55;
                ctx.fill();
            } else if (p.kind === 'spark') {
                ctx.fillStyle = 'rgba(255, 220, 150, 0.95)';
                ctx.shadowColor = 'rgba(255, 190, 100, 0.8)';
                ctx.shadowBlur = 8;
                ctx.beginPath();
                ctx.arc(0, 0, p.r * 0.55, 0, Math.PI * 2);
                ctx.fill();
            } else {
                ctx.fillStyle = p.warm > 0.45
                    ? 'rgba(255, 214, 140, 0.9)'
                    : 'rgba(255, 236, 200, 0.85)';
                ctx.beginPath();
                ctx.arc(0, 0, p.r, 0, Math.PI * 2);
                ctx.fill();
            }
            ctx.restore();
        }
    }

    function initParallax() {
        if (reducedMotion || !stage) return;
        var targets = stage.querySelectorAll('[data-parallax]');
        var mx = 0;
        var my = 0;
        var cx = 0;
        var cy = 0;

        window.addEventListener('mousemove', function (e) {
            mx = (e.clientX / window.innerWidth - 0.5) * 2;
            my = (e.clientY / window.innerHeight - 0.5) * 2;
        }, { passive: true });

        function tick() {
            if (entering) return;
            cx += (mx - cx) * 0.05;
            cy += (my - cy) * 0.05;

            /* Subtle shift only — no extra scale (scale caused ghosting/double edges). */
            if (media) {
                media.style.transform = 'translate3d(' + (cx * -8) + 'px,' + (cy * -6) + 'px,0)';
            }

            for (var i = 0; i < targets.length; i++) {
                var el = targets[i];
                var depth = parseFloat(el.getAttribute('data-parallax') || '0.05');
                el.style.transform = 'translate3d(' + (cx * depth * 100) + 'px,' + (cy * depth * 70) + 'px,0)';
            }
            requestAnimationFrame(tick);
        }
        requestAnimationFrame(tick);
    }

    function enterPortal() {
        if (entering) return;
        entering = true;
        body.classList.add('is-entering');

        if (rafId) {
            cancelAnimationFrame(rafId);
            rafId = 0;
        }

        if (reducedMotion || typeof gsap === 'undefined') {
            goStorefront();
            return;
        }

        var scaleTarget = media || backdrop;
        var tl = gsap.timeline({
            onComplete: goStorefront
        });

        if (scaleTarget) {
            tl.to(scaleTarget, {
                scale: 1.72,
                filter: 'brightness(1.15) saturate(1.08)',
                duration: 1.05,
                ease: 'power3.in'
            }, 0);
        }

        if (glow) {
            tl.to(glow, { opacity: 1.35, duration: 0.55, ease: 'power1.out' }, 0);
        }

        if (mask) {
            tl.fromTo(mask, {
                opacity: 0.2,
                clipPath: 'circle(0% at ' + archCx + ' ' + archCy + ')'
            }, {
                opacity: 1,
                clipPath: 'circle(165% at ' + archCx + ' ' + archCy + ')',
                duration: 1.05,
                ease: 'power2.inOut'
            }, 0);
        }

        if (canvas) {
            tl.to(canvas, { opacity: 0, duration: 0.5, ease: 'power1.in' }, 0.2);
        }
    }

    function bindEnter() {
        if (enterBtn) {
            enterBtn.addEventListener('click', enterPortal);
        }
        if (orbitBtn) {
            orbitBtn.addEventListener('click', enterPortal);
        }
        if (skipLink) {
            skipLink.addEventListener('click', function () {
                markEntered();
            });
        }

        var params = new URLSearchParams(window.location.search);
        if (params.get('auto') === '1') {
            try {
                if (sessionStorage.getItem(STORAGE_KEY) === '1' && params.get('replay') !== '1') {
                    goStorefront();
                }
            } catch (err) { /* ignore */ }
        }
    }

    function introMotion() {
        if (reducedMotion || typeof gsap === 'undefined') return;
        gsap.from('.arch-copy-panel', { opacity: 0, y: 18, duration: 0.85, ease: 'power2.out', delay: 0.1 });
        gsap.from('.arch-glass-card', { opacity: 0, y: 22, duration: 0.7, ease: 'power2.out', stagger: 0.12, delay: 0.25 });
        gsap.from('.arch-orbit', { opacity: 0, scale: 0.85, duration: 0.7, ease: 'power2.out', delay: 0.45 });
    }

    initOptionalMedia();
    initCanvas();
    initParallax();
    bindEnter();
    introMotion();
})();
