<?php $escape = static fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk | Monitoring Santri</title>
    <link rel="stylesheet" href="<?= BASEURL ?>/css/bootstrap.css">
    <link rel="stylesheet" href="<?= BASEURL ?>/css/style.css?v=<?= filemtime(__DIR__ . '/../../../public/css/style.css') ?>">
</head>
<body class="login-page">
    <main class="login-card">
        <p class="login-eyebrow">Monitoring Santri</p>
        <h1>Masuk</h1>
        <p class="login-description">Gunakan akun yang terdaftar.</p>
        <?php Flasher::flash(); ?>
        <?php if (!empty($data['error'])): ?>
            <p class="login-error" role="alert"><?= $escape($data['error']) ?></p>
        <?php endif; ?>
        <form method="post" action="<?= BASEURL ?>/Auth/login">
            <div class="field">
                <label for="username">Username</label>
                <input id="username" name="username" type="text" autocomplete="username" value="<?= $escape($data['username'] ?? '') ?>" required autofocus>
            </div>
            <div class="field">
                <label for="password">Kata sandi</label>
                <div class="password-field">
                    <input id="password" name="password" type="password" autocomplete="current-password" required>
                    <button type="button" class="password-toggle" aria-label="Tampilkan kata sandi" aria-controls="password" aria-pressed="false">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
                    </button>
                </div>
            </div>
            <button class="login-submit" type="submit">Masuk</button>
        </form>
    </main>
    <script src="<?= BASEURL ?>/js/bootstrap.bundle.min.js"></script>
    <script>
        document.querySelector('.password-toggle').addEventListener('click', function () {
            const field = document.getElementById('password');
            const visible = field.type === 'password';
            field.type = visible ? 'text' : 'password';
            this.setAttribute('aria-pressed', String(visible));
            this.setAttribute('aria-label', visible ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
        });
    </script>
</body>
</html>
