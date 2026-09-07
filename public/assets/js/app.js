/**
 * Flower Stock — Global JS
 */
document.addEventListener('DOMContentLoaded', function () {
    // Sidebar toggle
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

    // Confirm deactivate / dangerous actions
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
                confirmButtonColor: '#2F4F3E',
                cancelButtonColor: '#788078',
                confirmButtonText: 'Yes, continue'
            }).then(function (result) {
                if (result.isConfirmed) {
                    if (form && el.type === 'submit') form.submit();
                    else if (href) window.location.href = href;
                }
            });
        });
    });

    // Auto-calc expiry from received + shelf life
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

    // Wastage total cost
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

    // Bootstrap form validation
    document.querySelectorAll('.needs-validation').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            if (!form.checkValidity()) {
                e.preventDefault();
                e.stopPropagation();
            }
            form.classList.add('was-validated');
        });
    });

    // Chart.js defaults
    if (typeof Chart !== 'undefined') {
        Chart.defaults.font.family = "'DM Sans', system-ui, sans-serif";
        Chart.defaults.color = '#788078';
        Chart.defaults.borderColor = '#E4E6E1';
        Chart.defaults.plugins.legend.labels.usePointStyle = true;
        Chart.defaults.plugins.legend.labels.boxWidth = 8;
    }
});

/**
 * Confirm delete/deactivate helper
 */
function confirmAction(url, message) {
    Swal.fire({
        title: 'Are you sure?',
        text: message || 'This action cannot be undone easily.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#2F4F3E',
        cancelButtonColor: '#788078',
        confirmButtonText: 'Yes, continue'
    }).then(function (result) {
        if (result.isConfirmed) window.location.href = url;
    });
}
