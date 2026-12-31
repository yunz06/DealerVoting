<!doctype html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#090A0C">
    <title>Tổng quan · Dealer Voting</title>
    <link rel="stylesheet" href="assets/css/app.css">
</head>
<body class="dv-app-body">
<div class="dv-global-bg" aria-hidden="true"><img src="assets/images/logo.gif" alt=""></div>
<div class="dv-global-overlay" aria-hidden="true"></div>
<header class="dv-app-nav">
    <div class="dv-app-brand"><a class="dv-brand" href="?route=/" aria-label="Dealer Voting"><img src="assets/images/logo.gif" alt="Dealers"></a><span>Dealer Voting</span></div>
    <nav class="dv-app-toplinks" aria-label="Điều hướng nhanh"><a class="is-active" href="?route=/">Tổng quan</a><a href="#polls">Cuộc biểu quyết</a><span aria-disabled="true">Lịch sử</span></nav>
    <div class="dv-app-account"><span class="dv-status">Khách</span><span class="dv-nav-unavailable">Đăng nhập / Đăng ký chưa khả dụng</span></div>
</header>
<div class="dv-app-layout">
    <aside class="dv-sidebar" aria-label="Điều hướng ứng dụng">
        <div class="dv-sidebar-label">Không gian làm việc</div>
        <a class="dv-side-link is-active" href="?route=/"><span aria-hidden="true">⌂</span>Tổng quan</a>
        <a class="dv-side-link" href="#polls"><span aria-hidden="true">◷</span>Cuộc biểu quyết</a>
        <span class="dv-side-link is-disabled" aria-disabled="true"><span aria-hidden="true">≡</span>Lịch sử</span>
        <div class="dv-sidebar-foot"><img src="assets/images/logo.gif" alt="Dealers"><small>Không gian nội bộ<br>Dealer Voting</small></div>
    </aside>
    <main class="dv-dashboard">
        <div class="dv-dashboard-head"><div><div class="dv-kicker">Không gian làm việc</div><h1>Trung tâm biểu quyết</h1><p>Theo dõi và tham gia các quyết định nội bộ.</p></div><span class="dv-status">Chưa đăng nhập</span></div>
        <section class="dv-summary-grid" aria-label="Tóm tắt hoạt động">
            <article class="dv-summary"><span>Cuộc biểu quyết đang mở</span><strong>—</strong><small>Dữ liệu chỉ hiển thị sau khi xác thực</small></article>
            <article class="dv-summary"><span>Cuộc biểu quyết đã tham gia</span><strong>—</strong><small>Cần tài khoản thành viên</small></article>
            <article class="dv-summary"><span>Cuộc biểu quyết đã kết thúc</span><strong>—</strong><small>Chưa tải dữ liệu cá nhân</small></article>
        </section>
        <section class="dv-dashboard-section" id="polls">
            <div class="dv-dashboard-section-head"><div><h2>Cuộc biểu quyết đang mở</h2><p>Các cuộc biểu quyết khả dụng cho tài khoản của bạn.</p></div><span class="dv-status">Đang chờ xác thực</span></div>
            <div class="dv-empty-app"><div class="dv-empty-icon" aria-hidden="true">◷</div><h3>Hiện chưa thể tải danh sách</h3><p>Danh sách cuộc biểu quyết cần xác thực người dùng và kiểm tra quyền tham gia. Các luồng này chưa được kết nối.</p></div>
        </section>
        <section class="dv-dashboard-section dv-dashboard-secondary">
            <div class="dv-dashboard-section-head"><div><h2>Sắp diễn ra</h2><p>Lịch biểu quyết sắp tới.</p></div></div>
            <div class="dv-empty-compact">Chưa có dữ liệu được tải.</div>
        </section>
        <section class="dv-dashboard-section dv-dashboard-secondary">
            <div class="dv-dashboard-section-head"><div><h2>Đã kết thúc</h2><p>Không hiển thị kết quả hoặc danh tính người tham gia cho khách.</p></div></div>
            <div class="dv-empty-compact">Lịch sử cá nhân khả dụng sau khi có đăng nhập.</div>
        </section>
    </main>
</div>
<footer class="dv-app-footer"><span>Dealer Voting</span><span>Nền tảng biểu quyết nội bộ</span></footer>
</body>
</html>
