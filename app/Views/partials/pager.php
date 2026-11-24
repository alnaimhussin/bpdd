<?php if (($pages ?? 1) > 1): ?>
    <nav class="pager" aria-label="Pagination">
        <?php if ($page > 1): ?>
            <a class="button secondary compact" href="<?= esc($pagerBase . ($page - 1), 'attr') ?>">&lsaquo; Previous</a>
        <?php else: ?>
            <span class="button secondary compact disabled">&lsaquo; Previous</span>
        <?php endif ?>

        <span class="small-note">Page <?= (int) $page ?> of <?= (int) $pages ?> &middot; <?= number_format((int) $total) ?> record(s)</span>

        <?php if ($page < $pages): ?>
            <a class="button secondary compact" href="<?= esc($pagerBase . ($page + 1), 'attr') ?>">Next &rsaquo;</a>
        <?php else: ?>
            <span class="button secondary compact disabled">Next &rsaquo;</span>
        <?php endif ?>
    </nav>
<?php endif ?>
