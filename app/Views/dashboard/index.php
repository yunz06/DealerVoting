<?php use DealerVoting\App\Core\View; use DealerVoting\App\Core\Url; $e=static fn($v)=>View::escape($v); $to=static fn($p)=>Url::to($p); $role=(string)(\DealerVoting\App\Core\Auth::user()['role_code'] ?? 'MEMBER'); ?>
<section class="dv-page-heading">
    <div><div class="dv-kicker">Không gian làm việc · <?= $e($role) ?></div><h1>Trung tâm biểu quyết</h1><p>Theo dõi các quyết định nội bộ và trạng thái tham gia của bạn.</p></div>
    <?php if (in_array($role, ['OWNER','MANAGER'], true)): ?><a class="dv-btn dv-btn-primary" href="<?= $to('/polls/create') ?>">+ Tạo biểu quyết</a><?php endif; ?>
</section>
<section class="dv-summary-grid" aria-label="Tóm tắt hoạt động">
    <article class="dv-summary"><span>Cuộc biểu quyết đang mở</span><strong><?= (int)$summary['open'] ?></strong><small>Chưa hết hạn và có thể tham gia</small></article>
    <article class="dv-summary"><span>Cuộc biểu quyết đã tham gia</span><strong><?= (int)$summary['participated'] ?></strong><small>Phiếu hiện tại của tài khoản</small></article>
    <article class="dv-summary"><span>Cuộc biểu quyết đã kết thúc</span><strong><?= (int)$summary['closed'] ?></strong><small>Cuộc biểu quyết trong phạm vi của bạn</small></article>
</section>
<?php if ($role === 'OWNER'): ?>
<section class="dv-admin-shortcuts"><a class="dv-shortcut" href="<?= $to('/admin/users?status=PENDING_APPROVAL') ?>"><span>Yêu cầu chờ duyệt</span><strong><?= (int)$summary['pending'] ?></strong></a><a class="dv-shortcut" href="<?= $to('/admin/users') ?>"><span>Quản lý tài khoản</span><strong>→</strong></a><a class="dv-shortcut" href="<?= $to('/admin/audit') ?>"><span>Nhật ký hệ thống</span><strong>→</strong></a></section>
<?php elseif ($role === 'MANAGER'): ?>
<section class="dv-admin-shortcuts"><a class="dv-shortcut" href="<?= $to('/polls/create') ?>"><span>Tạo cuộc biểu quyết</span><strong>+</strong></a><a class="dv-shortcut" href="<?= $to('/polls?status=DRAFT') ?>"><span>Bản nháp cần xử lý</span><strong><?= (int)$summary['managed'] ?></strong></a></section>
<?php endif; ?>
<section class="dv-dashboard-section" id="active-polls">
    <div class="dv-dashboard-section-head"><div><h2>Cuộc biểu quyết đang mở</h2><p>Danh sách cuộc biểu quyết trong phạm vi quyền của bạn.</p></div><a class="dv-btn dv-btn-secondary dv-btn-sm" href="<?= $to('/polls?status=OPEN') ?>">Xem tất cả</a></div>
    <?php if ($polls === []): ?><div class="dv-empty-app"><div class="dv-empty-icon" aria-hidden="true">◷</div><h3>Chưa có cuộc biểu quyết đang mở</h3><p>Khi Owner hoặc Manager mở cuộc biểu quyết, nội dung sẽ xuất hiện tại đây.</p></div>
    <?php else: ?><div class="dv-poll-grid"><?php foreach ($polls as $poll): ?>
        <article class="dv-poll-card"><div class="dv-poll-card-top"><span class="dv-status dv-status-open">Đang mở</span><small><?= (int)$poll['option_count'] ?> lựa chọn</small></div><h3><?= $e($poll['title']) ?></h3><p><?= $e(function_exists('mb_substr') ? mb_substr((string)($poll['description'] ?? ''),0,150) : substr((string)($poll['description'] ?? ''),0,150)) ?></p><div class="dv-poll-meta"><span>Hạn: <?= $e($poll['ends_at'] ? date('d/m/Y H:i', strtotime($poll['ends_at'].' UTC')) : 'Chưa đặt') ?> giờ Việt Nam</span><span><?= (int)$poll['vote_count'] ?> lượt hiện tại</span></div><a class="dv-btn dv-btn-primary dv-btn-sm" href="<?= $to('/polls/'.(int)$poll['id']) ?>">Mở cuộc biểu quyết</a></article>
    <?php endforeach; ?></div><?php endif; ?>
</section>
