            </div>
            <!-- End Page Content -->
            
            <footer class="page-footer">
                <p>&copy; <?php echo date('Y'); ?> <?php echo APP_NAME; ?>. Version <?php echo APP_VERSION; ?>.</p>
            </footer>
        </div>
    </div>
    
    <script src="<?php echo BASE_URL; ?>assets/js/jquery-3.6.0.min.js"></script>
    <script src="<?php echo BASE_URL; ?>assets/js/main.js"></script>
    <?php if (isset($extra_js)): ?>
        <?php foreach ($extra_js as $js): ?>
            <script src="<?php echo BASE_URL . $js; ?>"></script>
        <?php endforeach; ?>
    <?php endif; ?>
</body>
</html>
