<?php
/**
 * Login page — Art Nouveau UI only; auth logic unchanged
 */
require_once dirname(__DIR__) . '/includes/auth.php';

if (isLoggedIn()) {
    redirectByRole(currentUser()['role']);
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = 'Please enter email and password.';
    } elseif (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid security token. Please try again.';
    } else {
        $result = loginUser($email, $password);
        if ($result['success']) {
            redirectByRole($result['role']);
        }
        $error = $result['message'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — <?= e(APP_NAME) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="<?= e(APP_URL) ?>/public/assets/css/app.css" rel="stylesheet">
</head>
<body>
<div class="login-page">
    <div class="login-shell">
        <div class="login-art" aria-hidden="true">
            <svg class="login-art-deco" viewBox="0 0 120 120" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M8 112C28 88 48 72 72 52c8 18 12 34 8 52-20-8-40-4-72 8z" stroke="#2d5016" stroke-width="1.5" fill="rgba(45,80,22,0.08)"/>
                <path d="M20 100c16-18 32-30 52-44" stroke="#c9a227" stroke-width="1.2" fill="none"/>
                <circle cx="78" cy="48" r="8" fill="#8b6db5" opacity="0.45"/>
                <circle cx="78" cy="48" r="3.5" fill="#f5f0e1"/>
                <path d="M72 56c-6 8-10 16-12 28" stroke="#2d5016" stroke-width="1.2"/>
                <path d="M40 88c8-4 14-4 20 0-6 2-12 2-20 0z" fill="#2d5016" opacity="0.35"/>
            </svg>
            <svg class="login-art-deco corner-br" viewBox="0 0 120 120" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M8 112C28 88 48 72 72 52c8 18 12 34 8 52-20-8-40-4-72 8z" stroke="#c9a227" stroke-width="1.5" fill="rgba(201,162,39,0.1)"/>
                <path d="M24 96c12-14 24-24 40-34" stroke="#2d5016" stroke-width="1.2" fill="none"/>
            </svg>
            <div class="login-art-content">
                <div class="brand-mark">
                    <svg viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                        <path d="M24 40c0-10 6-16 14-20-4 10-4 16-4 20H24z" fill="#2d5016" opacity="0.85"/>
                        <path d="M24 40c0-10-6-16-14-20 4 10 4 16 4 20h10z" fill="#2d5016" opacity="0.7"/>
                        <path d="M24 38c2-12 10-18 16-20-8 2-14 8-16 20z" fill="#c9a227" opacity="0.75"/>
                        <path d="M24 38c-2-12-10-18-16-20 8 2 14 8 16 20z" fill="#c9a227" opacity="0.55"/>
                        <circle cx="24" cy="22" r="4.5" fill="#8b6db5" opacity="0.55"/>
                        <circle cx="24" cy="22" r="2.2" fill="#f5f0e1"/>
                        <path d="M24 26v14" stroke="#2d5016" stroke-width="1.6" stroke-linecap="round"/>
                    </svg>
                </div>
                <h2>Flower Stock</h2>
                <p>Elegant inventory and freshness tracking for your florist atelier.</p>
            </div>
        </div>

        <div class="login-card">
            <div class="login-brand">
                <h1>Welcome Back</h1>
                <p>Manage your flower inventory with care.</p>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-danger py-2 small" role="alert">
                    <i class="fas fa-exclamation-circle me-1" aria-hidden="true"></i><?= e($error) ?>
                </div>
            <?php endif; ?>

            <form method="post" class="needs-validation" novalidate>
                <?= csrfField() ?>
                <div class="mb-3">
                    <label class="form-label" for="email">Email</label>
                    <input type="email" class="form-control" id="email" name="email"
                           value="<?= e($_POST['email'] ?? '') ?>" required autofocus
                           placeholder="you@example.com" autocomplete="username">
                    <div class="invalid-feedback">Enter a valid email.</div>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="password">Password</label>
                    <div class="input-group">
                        <input type="password" class="form-control" id="password" name="password" required
                               placeholder="••••••••" autocomplete="current-password">
                        <button class="btn btn-ghost" type="button" id="togglePassword" aria-label="Show password">
                            <i class="fas fa-eye" id="togglePasswordIcon" aria-hidden="true"></i>
                        </button>
                    </div>
                    <div class="invalid-feedback">Password is required.</div>
                </div>
                <button type="submit" class="btn btn-primary w-100">
                    <span class="btn-label">
                        Sign In
                        <span class="btn-arrow" aria-hidden="true">&rarr;</span>
                    </span>
                </button>
            </form>

            <div class="login-demo">
                <strong>Demo accounts</strong><br>
                Admin: admin@flowerstock.com / admin123<br>
                Staff: staff@flowerstock.com / staff123
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.querySelectorAll('.needs-validation').forEach(function(form){
    form.addEventListener('submit', function(e){
        if (!form.checkValidity()) { e.preventDefault(); e.stopPropagation(); }
        form.classList.add('was-validated');
    });
});
document.getElementById('togglePassword')?.addEventListener('click', function () {
    var input = document.getElementById('password');
    var icon = document.getElementById('togglePasswordIcon');
    if (!input) return;
    var show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    if (icon) {
        icon.classList.toggle('fa-eye', !show);
        icon.classList.toggle('fa-eye-slash', show);
    }
});
</script>
</body>
</html>
