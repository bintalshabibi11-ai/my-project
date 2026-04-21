<?php /* Closes .container/main from header; footer + jQuery, Bootstrap, app.js. */ ?>
        </div>
    </main>
    <footer class="site-footer border-top py-4 mt-auto">
        <div class="container">
            <p class="mb-2 small text-secondary" style="max-width: 52rem;">
                Plans are guidance only. Always confirm exam dates with your faculty. Incorrect inputs may produce incorrect schedules.
            </p>
            <p class="mb-0 small text-muted">
                <?php
                if (!isset($data) || !is_array($data)) {
                    $data = require __DIR__ . '/data.php';
                }
                $mc = $data['project']['module_code'] ?? 'EEC10212';
                $mn = $data['project']['module_name'] ?? 'Integrated Project 1';
                echo htmlspecialchars($mn . ' (' . $mc . ')'); ?> · student project
            </p>
        </div>
    </footer>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js" integrity="sha256-/JqT3SQfawRcv/BIHPThkBvs0OEvtFFmqPF/lYI/Cxo=" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <?php $assetJsMtime = @filemtime(__DIR__ . '/../assets/js/app.js') ?: 1; ?>
    <script src="assets/js/app.js?v=<?php echo (int) $assetJsMtime; ?>"></script>
</body>
</html>
