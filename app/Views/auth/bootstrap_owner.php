<?php

use DealerVoting\App\Core\Url;
use DealerVoting\App\Core\View;

$e = static fn (mixed $value): string => View::escape($value);
$to = static fn (string $path): string => Url::to($path);
?>
<section class="dv-auth-wrap">
    <div class="dv-auth-panel">
        <a class="dv-brand dv-auth-logo" href="<?= $to('/') ?>"><img src="assets/images/logo.gif" alt="Dealers"></a>
        <div class="dv-kicker">Dealer Voting · Khởi tạo hệ thống</div>
        <h1>Khởi tạo tài khoản Owner</h1>
        <p class="dv-auth-intro">Biểu mẫu tạm thời dùng một lần để tạo tài khoản <strong>OWNER</strong> đầu tiên với username cố định <strong>dealeradmin</strong>.</p>

        <?php if (is_string($success) && $success !== ''): ?>
            <div class="dv-alert dv-alert-success" role="status"><?= $e($success) ?></div>
            <p class="dv-auth-intro">Hãy xóa ngay <code>app/Controllers/OwnerBootstrapController.php</code>, <code>app/Views/auth/bootstrap_owner.php</code> khỏi hosting và xóa <code>OWNER_BOOTSTRAP_TOKEN</code> khỏi <code>.env</code>.</p>
            <a class="dv-btn dv-btn-primary dv-form-submit" href="<?= $to('/login') ?>">Đi tới trang đăng nhập</a>
        <?php elseif (is_string($blockedError) && $blockedError !== ''): ?>
            <div class="dv-alert" role="alert"><?= $e($blockedError) ?></div>
            <p class="dv-auth-foot"><a href="<?= $to('/login') ?>">Quay lại trang đăng nhập</a></p>
        <?php else: ?>
            <?php if (isset($errors['_form'])): ?><div class="dv-alert" role="alert"><?= $e($errors['_form']) ?></div><?php endif; ?>
            <form method="post" action="<?= $to('/setup/owner') ?>" class="dv-form" novalidate>
                <input type="hidden" name="_csrf_token" value="<?= $e($csrf) ?>">

                <label class="dv-form-label" for="fixed_username">Username cố định</label>
                <input class="dv-input" id="fixed_username" type="text" value="dealeradmin" disabled readonly>

                <label class="dv-form-label" for="bootstrap_token">Bootstrap Token (.env)</label>
                <div class="dv-password-wrap">
                    <input class="dv-input" id="bootstrap_token" name="bootstrap_token" type="password" autocomplete="off" required>
                    <button type="button" class="dv-password-toggle" data-password-toggle="bootstrap_token">Hiện</button>
                </div>
                <?= isset($errors['bootstrap_token']) ? '<div class="dv-field-error">' . $e($errors['bootstrap_token']) . '</div>' : '' ?>

                <label class="dv-form-label" for="full_name">Họ và tên</label>
                <input class="dv-input" id="full_name" name="full_name" type="text" value="<?= $e($old['full_name'] ?? '') ?>" autocomplete="name" required maxlength="150">
                <?= isset($errors['full_name']) ? '<div class="dv-field-error">' . $e($errors['full_name']) . '</div>' : '' ?>

                <label class="dv-form-label" for="email">Email</label>
                <input class="dv-input" id="email" name="email" type="email" value="<?= $e($old['email'] ?? '') ?>" autocomplete="email" required maxlength="255">
                <?= isset($errors['email']) ? '<div class="dv-field-error">' . $e($errors['email']) . '</div>' : '' ?>

                <label class="dv-form-label" for="password">Mật khẩu</label>
                <div class="dv-password-wrap">
                    <input class="dv-input" id="password" name="password" type="password" autocomplete="new-password" required>
                    <button type="button" class="dv-password-toggle" data-password-toggle="password">Hiện</button>
                </div>
                <?= isset($errors['password']) ? '<div class="dv-field-error">' . $e($errors['password']) . '</div>' : '' ?>

                <label class="dv-form-label" for="password_confirmation">Xác nhận mật khẩu</label>
                <div class="dv-password-wrap">
                    <input class="dv-input" id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
                    <button type="button" class="dv-password-toggle" data-password-toggle="password_confirmation">Hiện</button>
                </div>
                <?= isset($errors['password_confirmation']) ? '<div class="dv-field-error">' . $e($errors['password_confirmation']) . '</div>' : '' ?>

                <button class="dv-btn dv-btn-primary dv-form-submit" type="submit">Khởi tạo tài khoản Owner</button>
            </form>
        <?php endif; ?>
    </div>
</section>
