<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/functions.php';
require_once __DIR__ . '/includes/layout.php';
require_admin();

$pages = cms_pages();
admin_header('Pages', 'pages');
?>
<p class="muted">Add a new page, or edit copy, SEO titles, and where the link appears.</p>
<p><a class="btn btn-primary" href="<?= e(admin_url('page-form.php')) ?>">Add page</a></p>
<table>
    <thead>
        <tr>
            <th>Title</th>
            <th>Slug</th>
            <th>Status</th>
            <th>Updated</th>
            <th></th>
        </tr>
    </thead>
    <tbody>
    <?php if (!$pages): ?>
        <tr><td colspan="5">No pages yet. Add one, or start MySQL so default pages can be created.</td></tr>
    <?php endif; ?>
    <?php foreach ($pages as $row): ?>
        <tr>
            <td>
                <strong><?= e($row['nav_title']) ?></strong><br>
                <span class="muted"><?= e($row['h1']) ?></span>
            </td>
            <td>/<?= e($row['slug']) ?></td>
            <td>
                <span class="badge <?= $row['status'] === 'draft' ? 'badge-draft' : '' ?>"><?= e($row['status']) ?></span>
                <?php if ($row['template'] === 'contact'): ?><br><span class="muted">contact form</span><?php endif; ?>
            </td>
            <td><?= e((string) $row['updated_at']) ?></td>
            <td>
                <a href="<?= e(admin_url('page-form.php?id=' . (int) $row['id'])) ?>">Edit</a>
                ·
                <a href="<?= e(url($row['slug'] . ($row['status'] === 'draft' ? '?preview=1' : ''))) ?>" target="_blank" rel="noopener">View</a>
                ·
                <a href="<?= e(admin_url('page-delete.php?id=' . (int) $row['id'])) ?>">Delete</a>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
<?php admin_footer(); ?>
