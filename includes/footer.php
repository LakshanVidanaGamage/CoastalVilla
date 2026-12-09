</main>
<?php if (!empty($isAdminPage)): ?>
<footer class="site-footer admin-footer">
    <div class="footer-inner">
    <div><strong>Serene Shores</strong><span>Villa administration · Mirissa, Sri Lanka</span></div>
    <small>&copy; <?= (new DateTimeImmutable('now', new DateTimeZone('Asia/Colombo')))->format('Y') ?> Serene Shores. All rights reserved.</small>
    </div>
</footer>
<?php else: ?>
<footer class="site-footer">
    <div class="footer-inner">
    <div><strong>Serene Shores</strong><span>Mirissa · Sri Lanka</span></div>
    <nav aria-label="Footer navigation"><a href="<?= e($assetPrefix ?? '') ?>rooms.php">Explore rooms</a><a href="<?= e($assetPrefix ?? '') ?>availability.php">Find your dates</a><a href="<?= e($assetPrefix ?? '') ?>index.php#about">About the villa</a></nav>
    <span>Thoughtful stays beside the southern coast</span>
    </div>
</footer>
<?php endif; ?>
<script src="<?= e(($assetPrefix ?? '') . 'js/script.js?v=' . filemtime(__DIR__ . '/../js/script.js')) ?>" defer></script></body></html>
