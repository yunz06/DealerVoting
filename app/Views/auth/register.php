<?php use DealerVoting\App\Core\View; use DealerVoting\App\Core\Url; $e=static fn($v)=>View::escape($v); $to=static fn($p)=>Url::to($p); ?>
<section class="dv-auth-wrap">
    <div class="dv-auth-panel">
        <a class="dv-brand dv-auth-logo" href="<?= $to('/') ?>"><img src="assets/images/logo.gif" alt="Dealers"></a>
        <div class="dv-kicker">Dealer Voting · Thành viên mới</div>
        <h1>Tạo tài khoản</h1>
        <p class="dv-auth-intro">Tài khoản đăng ký mới sẽ được gán quyền Member và chờ Owner phê duyệt.</p>
        <?php if ($success): ?><div class="dv-alert dv-alert-success" role="status"><?= $e($success) ?></div><?php endif; ?>
        <?php if (isset($errors['_form'])): ?><div class="dv-alert" role="alert"><?= $e($errors['_form']) ?></div><?php endif; ?>
        <form method="post" action="<?= $to('/register') ?>" class="dv-form" novalidate>
            <input type="hidden" name="_csrf_token" value="<?= $e($csrf) ?>">
            <label class="dv-form-label" for="full_name">Họ và tên</label><input class="dv-input" id="full_name" name="full_name" value="<?= $e($old['full_name']) ?>" autocomplete="name" required maxlength="150"><?= isset($errors['full_name']) ? '<div class="dv-field-error">'.$e($errors['full_name']).'</div>' : '' ?>
            <label class="dv-form-label" for="email">Email</label><input class="dv-input" id="email" name="email" type="email" value="<?= $e($old['email']) ?>" autocomplete="email" required maxlength="255"><?= isset($errors['email']) ? '<div class="dv-field-error">'.$e($errors['email']).'</div>' : '' ?>
            <label class="dv-form-label" for="password">Mật khẩu</label><div class="dv-password-wrap"><input class="dv-input" id="password" name="password" type="password" autocomplete="new-password" required><button type="button" class="dv-password-toggle" data-password-toggle="password">Hiện</button></div><?= isset($errors['password']) ? '<div class="dv-field-error">'.$e($errors['password']).'</div>' : '' ?>
            <label class="dv-form-label" for="password_confirmation">Xác nhận mật khẩu</label><div class="dv-password-wrap"><input class="dv-input" id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required><button type="button" class="dv-password-toggle" data-password-toggle="password_confirmation">Hiện</button></div><?= isset($errors['password_confirmation']) ? '<div class="dv-field-error">'.$e($errors['password_confirmation']).'</div>' : '' ?>
            <button class="dv-btn dv-btn-primary dv-form-submit" type="submit">Đăng ký tài khoản</button>
        </form>
        <p class="dv-auth-foot">Đã có tài khoản? <a href="<?= $to('/login') ?>">Đăng nhập</a></p>
    </div>
</section>
