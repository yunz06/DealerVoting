<?php use DealerVoting\App\Core\View; use DealerVoting\App\Core\Url; $e=static fn($v)=>View::escape($v); $to=static fn($p)=>Url::to($p); ?>
<section class="dv-page-heading">
    <div><div class="dv-kicker">Không gian làm việc</div><h1>Trung tâm biểu quyết</h1><p>Đăng nhập để xem các cuộc biểu quyết nội bộ và tham gia khi đủ điều kiện.</p></div>
    <span class="dv-status">Chưa đăng nhập</span>
</section>
<section class="dv-panel dv-guest-panel">
    <div class="dv-kicker">Dealer Voting</div>
    <h2>Chào mừng đến với hệ thống biểu quyết</h2>
    <p>Đây là khu vực làm việc riêng của Dealers. Thành viên cần đăng nhập bằng tài khoản đã được Owner phê duyệt để xem và tham gia biểu quyết.</p>
    <div class="dv-actions"><a class="dv-btn dv-btn-primary" href="<?= $to('/login') ?>">Đăng nhập</a><a class="dv-btn dv-btn-secondary" href="<?= $to('/register') ?>">Đăng ký tài khoản</a></div>
</section>
