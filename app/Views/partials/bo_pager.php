<?php
$pager   = $pager ?? [];
$total   = (int) ($pager['total'] ?? 0);
$page    = (int) ($pager['page'] ?? 1);
$pages   = (int) ($pager['pages'] ?? 1);
$perPage = (int) ($pager['per_page'] ?? 10);
$from    = $total === 0 ? 0 : (($page - 1) * $perPage) + 1;
$to      = min($total, $page * $perPage);

$current = service('request')->getGet() ?? [];
unset($current['page']);
$baseQuery = http_build_query($current);
$href = static function (int $target) use ($baseQuery): string {
    $qs = $baseQuery === '' ? 'page=' . $target : $baseQuery . '&page=' . $target;

    return '?' . $qs;
};
?>
<nav class="bo-pager" aria-label="<?= esc(lang('Backoffice.pager_label')) ?>">
    <p class="bo-pager-meta">
        <?= esc(lang('Backoffice.pager_summary', ['from' => $from, 'to' => $to, 'total' => $total])) ?>
    </p>
    <?php if ($pages > 1): ?>
    <div class="bo-pager-links">
        <a class="btn btn-bo-secondary btn-sm<?= $page <= 1 ? ' disabled' : '' ?>"
           href="<?= $page <= 1 ? '#' : esc($href($page - 1), 'attr') ?>"
           <?= $page <= 1 ? 'aria-disabled="true" tabindex="-1"' : '' ?>><?= esc(lang('Backoffice.pager_prev')) ?></a>
        <span class="bo-pager-page"><?= esc(lang('Backoffice.pager_page', ['page' => $page, 'pages' => $pages])) ?></span>
        <a class="btn btn-bo-secondary btn-sm<?= $page >= $pages ? ' disabled' : '' ?>"
           href="<?= $page >= $pages ? '#' : esc($href($page + 1), 'attr') ?>"
           <?= $page >= $pages ? 'aria-disabled="true" tabindex="-1"' : '' ?>><?= esc(lang('Backoffice.pager_next')) ?></a>
    </div>
    <?php endif; ?>
</nav>
