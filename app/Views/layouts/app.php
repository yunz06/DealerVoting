<?php
use DealerVoting\App\Core\Url;
use DealerVoting\App\Core\View;
$e = static fn (mixed $value): string => View::escape($value);
$to = static fn (string $path): string => Url::to($path);
$role = is_array($user) ? (string)$user['role_code'] : 'GUEST';
$nav = [
    ['/', 'Tổng quan', '⌂', true],
    ['/polls', 'Cuộc biểu quyết', '◷', true],
    ['/history', 'Lịch sử', '≡', $user !== null],
];
if ($role === 'OWNER') {
    $nav[] = ['/admin/users', 'Quản lý tài khoản', '♙', true];
    $nav[] = ['/admin/audit', 'Nhật ký hệ thống', '⌁', true];
    $nav[] = ['/polls?status=DRAFT', 'Quản lý biểu quyết', '▤', true];
} elseif ($role === 'MANAGER') {
    $nav[] = ['/polls/create', 'Tạo biểu quyết', '+', true];
}
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#090A0C">
    <title><?= $e($title) ?></title>
    <link rel="stylesheet" href="assets/css/app.css">
    <script src="assets/js/app.js" defer></script>
</head>
<body class="dv-app-body">
<div class="dv-global-bg" aria-hidden="true"><img src="assets/images/logo.gif" alt=""></div>
<div class="dv-global-overlay" aria-hidden="true"></div>
<header class="dv-app-nav">
    <a class="dv-app-brand" href="<?= $to('/') ?>"><img src="assets/images/logo.gif" alt="Dealers"><span>Dealer Voting</span></a>
    <button class="dv-menu-toggle" type="button" data-nav-toggle aria-expanded="false" aria-controls="dv-main-nav">Menu</button>
    <nav class="dv-app-toplinks" id="dv-main-nav" data-nav-menu aria-label="Điều hướng chính">
        <a class="<?= $currentPath === '/' ? 'is-active' : '' ?>" href="<?= $to('/') ?>">Tổng quan</a>
        <a class="<?= str_starts_with($currentPath, '/polls') ? 'is-active' : '' ?>" href="<?= $to('/polls') ?>">Cuộc biểu quyết</a>
        <?php if ($user !== null): ?><a class="<?= $currentPath === '/history' ? 'is-active' : '' ?>" href="<?= $to('/history') ?>">Lịch sử</a><?php endif; ?>
    </nav>
    <div class="dv-app-account">
        <?php if ($user !== null): ?>
            <span class="dv-status dv-role-<?= $e(strtolower((string)$user['role_code'])) ?>"><?= $e($user['role_code']) ?></span>
            <a class="dv-account-name" href="<?= $to('/account') ?>"><?= $e($user['full_name']) ?></a>
            <form method="post" action="<?= $to('/logout') ?>" class="dv-inline-form">
                <input type="hidden" name="_csrf_token" value="<?= $e($csrf) ?>">
                <button class="dv-btn dv-btn-ghost dv-btn-sm" type="submit">Đăng xuất</button>
            </form>
        <?php else: ?>
            <span class="dv-status">Khách</span>
            <a class="dv-btn dv-btn-secondary dv-btn-sm" href="<?= $to('/login') ?>">Đăng nhập</a>
            <a class="dv-btn dv-btn-primary dv-btn-sm" href="<?= $to('/register') ?>">Đăng ký</a>
        <?php endif; ?>
    </div>
</header>
<div class="dv-app-layout">
    <aside class="dv-sidebar" aria-label="Không gian làm việc">
        <div class="dv-sidebar-label">Không gian làm việc</div>
        <?php foreach ($nav as [$path, $label, $icon, $visible]): if (!$visible) continue; ?>
            <a class="dv-side-link <?= $currentPath === $path ? 'is-active' : '' ?>" href="<?= $to($path) ?>"><span aria-hidden="true"><?= $e($icon) ?></span><?= $e($label) ?></a>
        <?php endforeach; ?>
        <div class="dv-sidebar-foot"><img src="assets/images/logo.gif" alt="Dealers"><small>Dealer Voting<br>Nền tảng nội bộ</small></div>
    </aside>
    <main class="dv-dashboard" id="main-content">
        <?php if (is_string($flashSuccess) && $flashSuccess !== ''): ?><div class="dv-alert dv-alert-success" role="status"><?= $e($flashSuccess) ?></div><?php endif; ?>
        <?php if (is_string($flashError) && $flashError !== ''): ?><div class="dv-alert" role="alert"><?= $e($flashError) ?></div><?php endif; ?>
        <?= $content ?>
    </main>
</div>
<footer class="dv-app-footer"><span>Dealer Voting</span><span>Không gian biểu quyết nội bộ</span><a href="<?= $to('/') ?>">Tổng quan</a></footer>
</body>
</html>
