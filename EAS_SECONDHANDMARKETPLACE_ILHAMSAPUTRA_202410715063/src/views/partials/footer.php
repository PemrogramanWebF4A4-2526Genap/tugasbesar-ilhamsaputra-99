<?php
// Lokasi: src/views/partials/footer.php
?>
    </main>
    <?php if (isLoggedIn() && getRole() === 'admin') : ?>
    </div><!-- .admin-layout -->
    <?php endif; ?>

    <footer class="footer">
        <div class="footer-container">
            <div class="footer-brand">
                <i class="fas fa-gem"></i> <?php echo APP_NAME; ?>
                <p><?php echo APP_TAGLINE; ?></p>
            </div>
            <div class="footer-copy">
                &copy; <?php echo date('Y'); ?> <?php echo APP_NAME; ?>. All rights reserved.
            </div>
        </div>
    </footer>

    <script src="../../assets/js/main.js"></script>

    <?php if ($flash = getFlash()) : ?>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            setTimeout(function() {
                var alerts = document.querySelectorAll('.alert');
                alerts.forEach(function(el) {
                    el.style.transition = 'opacity 0.5s';
                    el.style.opacity = '0';
                    setTimeout(function() {
                        el.remove();
                    }, 500);
                });
            }, 5000);
        });
    </script>
    <?php endif; ?>

</body>
</html>