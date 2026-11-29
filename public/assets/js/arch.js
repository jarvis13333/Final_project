/**
 * Flower-arch portal — GSAP enter transition, canvas petals/dust, parallax.
 * sessionStorage key: fs_arch_entered
 */
(function () {
    'use strict';

    var STORAGE_KEY = 'fs_arch_entered';
    var body = document.body;
    if (!body || !body.classList.contains('arch-page')) {
        return;
    }

    var stage = document.getElementById('archStage');
    var backdrop = document.getElementById('archBackdrop');
    var canvas = document.getElementById('archCanvas');
    var mask = document.getElementById('archPortalMask');
    var enterBtn = document.getElementById('archEnterBtn');
    var orbitBtn = document.getElementById('archOrbitBtn');
    var skipLink = document.getElementById('archSkipShop');
    var storefrontUrl = body.getAttribute('data-storefront-url') || 'storefront.php';
    var archCx = body.getAttribute('data-arch-cx') || '52%';
    var archCy = body.getAttribute('data-arch-cy') || '48%';
    var reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var entering = false;
    var particles = [];
    var rafId = 0;
    var ctx = null;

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

    function initCanvas() {
        if (!canvas || reducedMotion) {
            return;
        }
        ctx = canvas.getContext('2d');
        resizeCanvas();
        var count = Math.min(56, Math.floor((canvas.width * canvas.height) / 28000) + 28);
        particles = [];
        for (var i = 0; i < count; i++) {
            particles.push(makeParticle(true));
        }
        loop(0);
        window.addEventListener('resize', resizeCanvas);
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
        var isPetal = Math.random() > 0.42;
        return {
            x: Math.random() * window.innerWidth,
            y: randomY ? Math.random() * window.innerHeight : -20 - Math.random() * 40,
            r: isPetal ? 3.5 + Math.random() * 5.5 : 0.8 + Math.random() * 1.6,
            vx: (Math.random() - 0.5) * 0.35,
            vy: 0.25 + Math.random() * 0.55,
            rot: Math.random() * Math.PI * 2,
            vr: (Math.random() - 0.5) * 0.03,
            petal: isPetal,
            alpha: isPetal ? 0.35 + Math.random() * 0.4 : 0.18 + Math.random() * 0.35,
            warm: Math.random()
        };
    }

    function loop(ts) {
        if (entering || !ctx) return;
        rafId = requestAnimationFrame(loop);
        var w = window.innerWidth;
        var h = window.innerHeight;
        ctx.clearRect(0, 0, w, h);

        for (var i = 0; i < particles.length; i++) {
            var p = particles[i];
            p.x += p.vx + Math.sin((ts || 0) * 0.0004 + i) * 0.12;
            p.y += p.vy;
            p.rot += p.vr;

            if (p.y > h + 30 || p.x < -40 || p.x > w + 40) {
                particles[i] = makeParticle(false);
                continue;
            }

            ctx.save();
            ctx.translate(p.x, p.y);
            ctx.rotate(p.rot);
            ctx.globalAlpha = p.alpha;

            if (p.petal) {
                var g = ctx.createRadialGradient(0, 0, 0, 0, 0, p.r);
                g.addColorStop(0, p.warm > 0.5 ? 'rgba(255, 196, 170, 0.95)' : 'rgba(255, 170, 190, 0.95)');
                g.addColorStop(1, 'rgba(201, 90, 110, 0)');
                ctx.fillStyle = g;
                ctx.beginPath();
                ctx.ellipse(0, 0, p.r * 1.35, p.r * 0.7, 0, 0, Math.PI * 2);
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
        if (!targets.length) return;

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
            cx += (mx - cx) * 0.06;
            cy += (my - cy) * 0.06;

            if (backdrop) {
                backdrop.style.transform = 'translate(' + (cx * -10) + 'px,' + (cy * -8) + 'px) scale(1.06)';
            }

            for (var i = 0; i < targets.length; i++) {
                var el = targets[i];
                var depth = parseFloat(el.getAttribute('data-parallax') || '0.05');
                el.style.transform = 'translate3d(' + (cx * depth * 120) + 'px,' + (cy * depth * 80) + 'px,0)';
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

        var tl = gsap.timeline({
            onComplete: goStorefront
        });

        tl.to(backdrop, {
            scale: 1.55,
            filter: 'blur(2px) brightness(1.08)',
            duration: 1,
            ease: 'power2.in'
        }, 0);

        if (mask) {
            tl.fromTo(mask, {
                opacity: 0.15,
                clipPath: 'circle(0% at ' + archCx + ' ' + archCy + ')'
            }, {
                opacity: 1,
                clipPath: 'circle(160% at ' + archCx + ' ' + archCy + ')',
                duration: 1,
                ease: 'power2.inOut'
            }, 0);
        }

        if (canvas) {
            tl.to(canvas, { opacity: 0, duration: 0.55, ease: 'power1.in' }, 0.15);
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

        // Replay visits still show arch; no auto-skip when opening arch.php directly.
        var params = new URLSearchParams(window.location.search);
        if (params.get('auto') === '1') {
            try {
                if (sessionStorage.getItem(STORAGE_KEY) === '1' && params.get('replay') !== '1') {
                    goStorefront();
                }
            } catch (err) { /* ignore */ }
        }
    }

    initCanvas();
    initParallax();
    bindEnter();
})();
