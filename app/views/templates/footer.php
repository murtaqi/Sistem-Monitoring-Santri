            </main>
            <?php if (in_array($_SESSION['role'] ?? '', ['guru', 'ortu'], true)): ?>
                <?php
                $mobileController = $_SESSION['role'] === 'guru' ? 'Guru' : 'Ortu';
                $mobileRoute = explode('/', trim((string) ($_GET['url'] ?? ''), '/'))[1] ?? '';
                $mobileItems = [
                    ['', 'Ringkasan', '<path d="M3 10l9-7 9 7v11h-6v-7H9v7H3z"/>'],
                    ['absensi', 'Absensi', '<rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 2h6v4H9zM9 13l2 2 4-4"/>'],
                    ['hafalan', 'Hafalan', '<path d="M12 5c-3-2-6-2-10-1v15c4-1 7-1 10 1 3-2 6-2 10-1V4c-4-1-7-1-10 1zM12 5v15"/>'],
                    ['pelanggaran', 'Pelanggaran', '<path d="M12 3L2 21h20zM12 9v5M12 17v1"/>'],
                ];
                ?>
                <nav class="mobile-nav" aria-label="Navigasi monitoring">
                    <?php foreach ($mobileItems as [$route, $label, $icon]): ?>
                        <a href="<?= BASEURL ?>/<?= $mobileController ?><?= $route !== '' ? '/' . $route : '' ?>"<?= $mobileRoute === $route || ($route === '' && in_array($mobileRoute, ['index', 'laporan'], true)) ? ' aria-current="page"' : '' ?>>
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><?= $icon ?></svg>
                            <span><?= $label ?></span>
                        </a>
                    <?php endforeach; ?>
                </nav>
            <?php endif; ?>
            <footer class="footer">&copy; <?= date('Y') ?> Sistem Monitoring Santri</footer>
        </div>
    </div>
    <script>const BASEURL = '<?= BASEURL ?>';</script>
    <script src="<?= BASEURL ?>/js/bootstrap.bundle.min.js"></script>
    <script src="<?= BASEURL ?>/js/table-search.js"></script>
</body>
</html>
