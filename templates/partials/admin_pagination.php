<?php

declare(strict_types=1);

$pagesTotal = max(1, (int) ($totalPages ?? 1));
$currentPage = min(max(1, (int) ($page ?? 1)), $pagesTotal);
$itemsTotal = max(0, (int) ($totalItems ?? 0));
$itemsPerPage = max(1, (int) ($perPage ?? 15));
$countOnPage = max(0, (int) ($shownCount ?? 0));
$path = is_string($basePath ?? null) ? $basePath : '/admin';
$params = is_array($queryParams ?? null) ? $queryParams : [];

if ($itemsTotal === 0 || $countOnPage === 0) {
    return;
}

$from = (($currentPage - 1) * $itemsPerPage) + 1;
$to = min($itemsTotal, $from + max(0, $countOnPage - 1));

$buildUrl = static function (int $targetPage) use ($path, $params): string {
    $query = array_filter(
        array_merge($params, ['page' => $targetPage > 1 ? (string) $targetPage : '']),
        static fn (mixed $v): bool => $v !== '' && $v !== null
    );

    return $path . ($query !== [] ? '?' . http_build_query($query) : '');
};

$pageNumbers = [];
if ($pagesTotal <= 7) {
    $pageNumbers = range(1, $pagesTotal);
} else {
    $pageNumbers = [1];
    $start = max(2, $currentPage - 1);
    $end = min($pagesTotal - 1, $currentPage + 1);
    if ($start > 2) {
        $pageNumbers[] = null;
    }
    for ($i = $start; $i <= $end; $i++) {
        $pageNumbers[] = $i;
    }
    if ($end < $pagesTotal - 1) {
        $pageNumbers[] = null;
    }
    $pageNumbers[] = $pagesTotal;
}
?>
<nav class="admin-pagination" aria-label="<?= $this->e($this->t('admin.pagination_nav')) ?>">
    <p class="admin-pagination__info">
        <?= $this->e($this->t('admin.pagination_summary', [
            'from' => $from,
            'to' => $to,
            'total' => $itemsTotal,
        ])) ?>
    </p>

    <?php if ($pagesTotal > 1): ?>
        <ul class="admin-pagination__controls">
            <li>
                <?php if ($currentPage > 1): ?>
                    <a class="admin-pagination__link" href="<?= $this->e($buildUrl($currentPage - 1)) ?>">
                        <?= $this->e($this->t('blog.previous_page')) ?>
                    </a>
                <?php else: ?>
                    <a class="admin-pagination__link" role="link" aria-disabled="true">
                        <?= $this->e($this->t('blog.previous_page')) ?>
                    </a>
                <?php endif; ?>
            </li>

            <?php foreach ($pageNumbers as $num): ?>
                <?php if ($num === null): ?>
                    <li><span class="admin-pagination__ellipsis" aria-hidden="true">…</span></li>
                <?php elseif ($num === $currentPage): ?>
                    <li>
                        <a class="admin-pagination__link" href="<?= $this->e($buildUrl($num)) ?>" aria-current="page">
                            <?= $this->e((string) $num) ?>
                        </a>
                    </li>
                <?php else: ?>
                    <li>
                        <a class="admin-pagination__link" href="<?= $this->e($buildUrl($num)) ?>">
                            <?= $this->e((string) $num) ?>
                        </a>
                    </li>
                <?php endif; ?>
            <?php endforeach; ?>

            <li>
                <?php if ($currentPage < $pagesTotal): ?>
                    <a class="admin-pagination__link" href="<?= $this->e($buildUrl($currentPage + 1)) ?>">
                        <?= $this->e($this->t('blog.next_page')) ?>
                    </a>
                <?php else: ?>
                    <a class="admin-pagination__link" role="link" aria-disabled="true">
                        <?= $this->e($this->t('blog.next_page')) ?>
                    </a>
                <?php endif; ?>
            </li>
        </ul>
    <?php endif; ?>
</nav>
