        </div>
    </main>
    <footer class="site-footer border-top py-4 mt-auto small">
        <div class="container">
            <?php
            if (!isset($data) || !is_array($data)) {
                $data = require __DIR__ . '/data.php';
            }
            $mc = $data['project']['module_code'] ?? 'EEC10212';
            $mn = $data['project']['module_name'] ?? 'Integrated Project 1';
            ?>
            <p class="mb-0 small text-muted"><?php echo htmlspecialchars($mn . ' (' . $mc . ')'); ?> · student project</p>
        </div>
    </footer>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
