<?php

declare(strict_types=1);

?>
</main>

<?php if ($user !== null): ?>
            <footer class="app-footer">
                <span>&copy; <?= date('Y') ?> Internal DPA <span>·</span> Sistem Pengelolaan Data Anggaran dan Barang Milik Daerah</span>
            </footer>
        </div>
    </div>
<?php else: ?>
    <footer class="footer">
        <div class="footer-inner">
            <span>&copy; <?= date('Y') ?> Internal DPA <span>·</span> Sistem Pengelolaan Data Anggaran dan Barang Milik Daerah</span>
            <span><a href="health.php">Status Sistem</a></span>
        </div>
    </footer>
<?php endif; ?>
</body>
</html>
