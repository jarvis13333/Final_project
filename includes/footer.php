<?php
/**
 * Global footer
 */
$flash = getFlash();
?>
            </div><!-- /.content-inner -->
        </main>
    </div><!-- /.main-area -->
</div><!-- /.app-wrapper -->

<!-- Global Search Modal -->
<div class="modal fade" id="globalSearchModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title">Search</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form action="<?= e(roleBase()) ?>/inventory/index.php" method="get">
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-search"></i></span>
                        <input type="text" name="q" class="form-control" placeholder="Search flowers, batches…" autofocus>
                        <button class="btn btn-primary" type="submit">Search</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(APP_URL) ?>/public/assets/js/app.js"></script>
<?php if ($flash): ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    Swal.fire({
        icon: <?= json_encode($flash['type'] === 'success' ? 'success' : ($flash['type'] === 'warning' ? 'warning' : 'error')) ?>,
        title: <?= json_encode(ucfirst($flash['type'])) ?>,
        text: <?= json_encode($flash['message']) ?>,
        confirmButtonColor: '#1A330E',
        cancelButtonColor: '#7A1C1C',
        timer: 3200,
        timerProgressBar: true
    });
});
</script>
<?php endif; ?>
</body>
</html>

