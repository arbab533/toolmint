<?php
declare(strict_types=1);
global $TOOLS, $CATEGORIES;
?>
</main>
<footer class="site-footer">
    <div class="wrap footer-grid">
        <div>
            <p class="footer-brand"><?= e(SITE_NAME) ?></p>
            <p class="muted">Free online tools for images, PDFs, text, SEO, design, social posts, QR codes, passwords, and calculators. Built to be fast to find, with a direct answer on every tool page.</p>
        </div>
        <div>
            <h2 class="footer-heading">Company</h2>
            <ul class="footer-links">
                <?php
                $footerPages = cms_nav_pages('footer');
                if ($footerPages):
                    foreach ($footerPages as $navPage): ?>
                        <li><a href="<?= e(url($navPage['slug'])) ?>"><?= e($navPage['nav_title']) ?></a></li>
                    <?php endforeach;
                else: ?>
                    <li><a href="<?= e(url('about')) ?>">About</a></li>
                    <li><a href="<?= e(url('contact')) ?>">Contact</a></li>
                    <li><a href="<?= e(url('privacy')) ?>">Privacy Policy</a></li>
                    <li><a href="<?= e(url('terms')) ?>">Terms of Use</a></li>
                <?php endif; ?>
                <li><a href="<?= e(url('sitemap.xml')) ?>">Sitemap</a></li>
            </ul>
        </div>
        <div class="footer-tools-all">
            <?php foreach (tools_by_category() as $key => $items):
                if (!$items) {
                    continue;
                } ?>
                <div>
                    <h2 class="footer-heading"><?= e($CATEGORIES[$key] ?? $key) ?></h2>
                    <ul class="footer-links">
                        <?php foreach ($items as $slug => $tool): ?>
                            <li><a href="<?= e(url($slug)) ?>"><?= e($tool['name']) ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <div class="wrap footer-copy">
        <p>&copy; <?= date('Y') ?> <?= e(SITE_NAME) ?>. All tools are free to use. Files are processed for conversion only and are not sold.</p>
    </div>
</footer>
<script src="https://code.jquery.com/jquery-3.7.1.min.js" integrity="sha256-/JqT3SQfawRcv/BIHPThkBvs0OEvtFFmqPF/lYI/Cxo=" crossorigin="anonymous"></script>
<script>window.TOOLMINT_TOOLS = <?= json_encode(tools_search_index(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?>;</script>
<script src="<?= e(asset('js/app.js')) ?>?v=4"></script>
<?php if (!empty($extraScripts)) echo $extraScripts; ?>
</body>
</html>
