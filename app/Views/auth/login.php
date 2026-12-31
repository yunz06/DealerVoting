<?php use DealerVoting\App\Core\View; use DealerVoting\App\Core\Url; $e=static fn($v)=>View::escape($v); $to=static fn($p)=>Url::to($p); ?>
<section class="dv-auth-wrap">
    <div class="dv-auth-panel">
        <a class="dv-brand dv-auth-logo" href="<?= $to('/') ?>"><img src="assets/images/logo.gif" alt="Dealers"></a>
        <div class="dv-kicker">Dealer Voting · Thành viên</div>
        <h1>Đăng nhập</h1>
        <p class="dv-auth-intro">Sử dụng username hoặc email đã đăng ký để truy cập không gian biểu quyết.</p>
        <?php if ($error): ?><div class="dv-alert" role="alert"><?= $e($error) ?></div><?php endif; ?>
        <form method="post" action="<?= $to('/login') ?>" class="dv-form">
            <input type="hidden" name="_csrf_token" value="<?= $e($csrf) ?>">
            <label class="dv-form-label" for="login">Username hoặc email</label><input class="dv-input" id="login" name="login" value="<?= $e($login) ?>" autocomplete="username" required maxlength="255">
            <label class="dv-form-label" for="password">Mật khẩu</label><div class="dv-password-wrap"><input class="dv-input" id="password" name="password" type="password" autocomplete="current-password" required><button type="button" class="dv-password-toggle" data-password-toggle="password">Hiện</button></div>
            <button class="dv-btn dv-btn-primary dv-form-submit" type="submit">Đăng nhập</button>
        </form>
        <p class="dv-auth-foot">Chưa có tài khoản? <a href="<?= $to('/register') ?>">Đăng ký tại đây</a></p>
    </div>
</section>
