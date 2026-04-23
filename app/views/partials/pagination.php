<?php
/** @var int $total */
/** @var int $page */
/** @var int $per_page */
/** @var string $base */
/** @var array $extra */
$total    = (int)($total ?? 0);
$perPage  = max(1, (int)($per_page ?? 15));
$page     = max(1, (int)($page ?? 1));
$pages    = (int)ceil($total / $perPage);
$extra    = is_array($extra ?? null) ? $extra : [];

function pg_url(string $base, array $extra, int $page): string {
    $qs = array_filter(array_merge($extra, ['page' => $page]), fn($v) => $v !== null && $v !== '');
    return $base . (count($qs) ? '?' . http_build_query($qs) : '');
}
?>
<?php if ($pages > 1): ?>
<nav class="pagination">
    <span class="muted small">Showing page <?= $page ?> of <?= $pages ?> (<?= $total ?> total)</span>
    <div class="pagination-pages">
        <?php if ($page > 1): ?>
            <a class="btn btn-sm" href="<?= e(pg_url($base, $extra, $page - 1)) ?>">« Prev</a>
        <?php endif; ?>
        <?php
            $start = max(1, $page - 2);
            $end   = min($pages, $page + 2);
            for ($i = $start; $i <= $end; $i++): ?>
            <a class="btn btn-sm <?= $i === $page ? 'btn-primary' : '' ?>"
               href="<?= e(pg_url($base, $extra, $i)) ?>"><?= $i ?></a>
        <?php endfor; ?>
        <?php if ($page < $pages): ?>
            <a class="btn btn-sm" href="<?= e(pg_url($base, $extra, $page + 1)) ?>">Next »</a>
        <?php endif; ?>
    </div>
</nav>
<?php endif; ?>
