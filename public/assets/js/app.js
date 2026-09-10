/**
 * Flower Stock — Global JS (logic unchanged; Art Nouveau theme colors)
 */
document.addEventListener('DOMContentLoaded', function () {
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');
    const toggle = document.getElementById('sidebarToggle');
    const moreBtn = document.getElementById('mobileMoreBtn');

    function openSidebar() {
        sidebar?.classList.add('open');
        overlay?.classList.add('show');
    }
    function closeSidebar() {
        sidebar?.classList.remove('open');
        overlay?.classList.remove('show');
    }

    toggle?.addEventListener('click', function () {
        if (sidebar?.classList.contains('open')) closeSidebar();
        else openSidebar();
    });
    overlay?.addEventListener('click', closeSidebar);
    moreBtn?.addEventListener('click', function (e) {
        e.preventDefault();
        openSidebar();
    });

    document.querySelectorAll('[data-confirm]').forEach(function (el) {
        el.addEventListener('click', function (e) {
            e.preventDefault();
            const msg = el.getAttribute('data-confirm') || 'Are you sure?';
            const href = el.getAttribute('href');
            const form = el.closest('form');

            Swal.fire({
                title: 'Confirm',
                text: msg,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#1A330E',
                cancelButtonColor: '#7A1C1C',
                confirmButtonText: 'Yes, continue'
            }).then(function (result) {
                if (result.isConfirmed) {
                    if (form && el.type === 'submit') form.submit();
                    else if (href) window.location.href = href;
                }
            });
        });
    });

    const receivedInput = document.getElementById('received_date');
    const shelfInput = document.getElementById('shelf_life_days');
    const expiryInput = document.getElementById('expiry_date');

    function calcExpiry() {
        if (!receivedInput || !shelfInput || !expiryInput) return;
        if (expiryInput.dataset.manual === '1') return;
        const received = receivedInput.value;
        const days = parseInt(shelfInput.value, 10);
        if (!received || isNaN(days) || days < 0) return;
        const d = new Date(received);
        d.setDate(d.getDate() + days);
        expiryInput.value = d.toISOString().slice(0, 10);
    }

    receivedInput?.addEventListener('change', calcExpiry);
    shelfInput?.addEventListener('input', calcExpiry);
    expiryInput?.addEventListener('change', function () {
        expiryInput.dataset.manual = '1';
    });

    const wasteQty = document.getElementById('waste_quantity');
    const wasteCost = document.getElementById('waste_unit_cost');
    const wasteTotal = document.getElementById('waste_total_cost');

    function calcWasteTotal() {
        if (!wasteQty || !wasteCost || !wasteTotal) return;
        const q = parseFloat(wasteQty.value) || 0;
        const c = parseFloat(wasteCost.value) || 0;
        wasteTotal.value = (q * c).toFixed(2);
    }
    wasteQty?.addEventListener('input', calcWasteTotal);
    wasteCost?.addEventListener('input', calcWasteTotal);

    document.querySelectorAll('.needs-validation').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            if (!form.checkValidity()) {
                e.preventDefault();
                e.stopPropagation();
            }
            form.classList.add('was-validated');
        });
    });

    if (typeof Chart !== 'undefined') {
        Chart.defaults.font.family = "'Inter', system-ui, sans-serif";
        Chart.defaults.color = '#3E5234';
        Chart.defaults.borderColor = 'rgba(179, 142, 42, 0.40)';
        Chart.defaults.plugins.legend.labels.usePointStyle = true;
        Chart.defaults.plugins.legend.labels.boxWidth = 8;
    }

    /* Organic decorations — shell wrapper avoids transform/radius clipping */
    (function injectOrganicDecorations() {
        var cornerSvg =
            '<svg width="80" height="80" viewBox="0 0 80 80" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">' +
            '<path d="M4 4 C4 4 4 40 20 56 C36 72 76 76 76 76" stroke="#c9a227" stroke-width="1.5" opacity="0.7"></path>' +
            '<path d="M4 4 C4 4 20 8 28 20 C36 32 32 52 40 60" stroke="#4a7c3f" stroke-width="1" opacity="0.6"></path>' +
            '<circle cx="10" cy="10" r="3" fill="#c9a227" opacity="0.4"></circle>' +
            '<ellipse cx="30" cy="20" rx="5" ry="8" fill="#c9a227" opacity="0.4" transform="rotate(-30 30 20)"></ellipse>' +
            '<ellipse cx="50" cy="42" rx="4" ry="7" fill="#4a7c3f" opacity="0.4" transform="rotate(20 50 42)"></ellipse>' +
            '<circle cx="62" cy="62" r="2.5" fill="#c9a227" opacity="0.4"></circle>' +
            '</svg>';

        var edgeTop =
            '<svg viewBox="0 0 100 10" preserveAspectRatio="none" aria-hidden="true">' +
            '<path d="M 0,5 Q 50,2 100,5" stroke="#c9a227" stroke-width="1.2" fill="none" opacity="0.75"></path>' +
            '</svg>';
        var edgeBottom =
            '<svg viewBox="0 0 100 10" preserveAspectRatio="none" aria-hidden="true">' +
            '<path d="M 0,5 Q 50,8 100,5" stroke="#c9a227" stroke-width="1.2" fill="none" opacity="0.75"></path>' +
            '</svg>';
        var edgeLeft =
            '<svg viewBox="0 0 10 100" preserveAspectRatio="none" aria-hidden="true">' +
            '<path d="M 5,0 Q 2,50 5,100" stroke="#4a7c3f" stroke-width="1.2" fill="none" opacity="0.65"></path>' +
            '</svg>';
        var edgeRight =
            '<svg viewBox="0 0 10 100" preserveAspectRatio="none" aria-hidden="true">' +
            '<path d="M 5,0 Q 8,50 5,100" stroke="#4a7c3f" stroke-width="1.2" fill="none" opacity="0.65"></path>' +
            '</svg>';
        var rosetteSvg =
            '<svg viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">' +
            '<circle cx="16" cy="16" r="3" fill="#c9a227" opacity="0.75"/>' +
            '<ellipse cx="16" cy="8" rx="3.5" ry="5.5" fill="#c9a227" opacity="0.45"/>' +
            '<ellipse cx="16" cy="24" rx="3.5" ry="5.5" fill="#c9a227" opacity="0.45"/>' +
            '<ellipse cx="8" cy="16" rx="5.5" ry="3.5" fill="#4a7c3f" opacity="0.4"/>' +
            '<ellipse cx="24" cy="16" rx="5.5" ry="3.5" fill="#4a7c3f" opacity="0.4"/>' +
            '<ellipse cx="10.5" cy="10.5" rx="2.5" ry="4" fill="#c9a227" opacity="0.35" transform="rotate(-45 10.5 10.5)"/>' +
            '<ellipse cx="21.5" cy="21.5" rx="2.5" ry="4" fill="#c9a227" opacity="0.35" transform="rotate(-45 21.5 21.5)"/>' +
            '<circle cx="16" cy="16" r="1.4" fill="#f5f0e1" opacity="0.9"/>' +
            '</svg>';

        function makeEl(cls, html) {
            var node = document.createElement('span');
            node.className = cls;
            node.setAttribute('aria-hidden', 'true');
            node.innerHTML = html;
            return node;
        }

        function ensureShell(target) {
            if (target.parentElement && target.parentElement.classList.contains('organic-frame-shell')) {
                return target.parentElement;
            }
            var shell = document.createElement('div');
            shell.className = 'organic-frame-shell';
            target.parentNode.insertBefore(shell, target);
            shell.appendChild(target);
            return shell;
        }

        function decorateShell(shell, options) {
            options = options || {};
            if (shell.dataset.organicFrame === '1') return;
            shell.dataset.organicFrame = '1';

            var corners = options.corners || ['tl', 'tr', 'bl', 'br'];
            corners.forEach(function (c) {
                shell.appendChild(makeEl('card-corner card-corner-' + c, cornerSvg));
            });

            if (options.edges) {
                shell.appendChild(makeEl('organic-edge organic-edge-top', edgeTop));
                shell.appendChild(makeEl('organic-edge organic-edge-bottom', edgeBottom));
                shell.appendChild(makeEl('organic-edge organic-edge-left', edgeLeft));
                shell.appendChild(makeEl('organic-edge organic-edge-right', edgeRight));
            }

            if (options.accents) {
                shell.appendChild(makeEl('organic-accent organic-accent-top', rosetteSvg));
                shell.appendChild(makeEl('organic-accent organic-accent-bl', rosetteSvg));
            }
        }

        /* Cards / tables / KPI: corners + edges on OUTER shell (never clipped by card transform) */
        document.querySelectorAll('.card-panel').forEach(function (node) {
            if (node.closest('.hero-banner')) return;
            if (node.closest('.reports-grand')) return; /* one grand frame wraps all report tiles */
            decorateShell(ensureShell(node), { edges: true, accents: true, corners: ['tl', 'tr', 'bl', 'br'] });
        });
        document.querySelectorAll('.table-panel').forEach(function (node) {
            if (node.closest('.reports-grand')) return;
            decorateShell(ensureShell(node), { edges: true, accents: true, corners: ['tl', 'tr', 'bl', 'br'] });
        });
        document.querySelectorAll('.kpi-card').forEach(function (node) {
            if (node.closest('.reports-grand')) return;
            decorateShell(ensureShell(node), { edges: true, accents: false, corners: ['tl', 'tr', 'bl', 'br'] });
        });

        /* Hero banner: decorate in place (already transparent, no transform clip) */
        document.querySelectorAll('.hero-banner').forEach(function (hero) {
            if (hero.dataset.organicFrame === '1') return;
            hero.dataset.organicFrame = '1';
            ['tl', 'tr', 'bl', 'br'].forEach(function (c) {
                hero.appendChild(makeEl('card-corner card-corner-' + c, cornerSvg));
            });
            hero.appendChild(makeEl('organic-edge organic-edge-top', edgeTop));
            hero.appendChild(makeEl('organic-edge organic-edge-bottom', edgeBottom));
            hero.appendChild(makeEl('organic-edge organic-edge-left', edgeLeft));
            hero.appendChild(makeEl('organic-edge organic-edge-right', edgeRight));
            hero.appendChild(makeEl('organic-accent organic-accent-top', rosetteSvg));
            hero.appendChild(makeEl('organic-accent organic-accent-bl', rosetteSvg));
        });
    })();
});

function confirmAction(url, message) {
    Swal.fire({
        title: 'Are you sure?',
        text: message || 'This action cannot be undone easily.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#1A330E',
        cancelButtonColor: '#7A1C1C',
        confirmButtonText: 'Yes, continue'
    }).then(function (result) {
        if (result.isConfirmed) window.location.href = url;
    });
}
