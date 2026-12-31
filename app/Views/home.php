<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#101820">
    <title>Dealer Voting</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root { color-scheme: dark; --ink: #101820; --panel: #17232d; --line: #2b3b47; --muted: #9eabb5; --accent: #75d6c3; }
        body { background: var(--ink); color: #f2f5f6; min-height: 100vh; font-family: system-ui, -apple-system, "Segoe UI", sans-serif; }
        .shell { max-width: 1120px; }
        .topline { border-bottom: 1px solid var(--line); }
        .brand-mark { width: 34px; height: 34px; display: grid; place-items: center; border: 1px solid var(--accent); color: var(--accent); font-weight: 750; }
        .hero { padding-top: clamp(5rem, 14vh, 9rem); padding-bottom: 5rem; }
        .hero h1 { max-width: 850px; font-size: clamp(2.8rem, 8vw, 6.5rem); line-height: .98; letter-spacing: -.065em; font-weight: 650; }
        .hero p { color: var(--muted); max-width: 560px; font-size: 1.12rem; line-height: 1.7; }
        .signal { border-left: 2px solid var(--accent); padding: 1rem 1.25rem; color: #dce4e8; background: linear-gradient(90deg, rgba(117,214,195,.08), transparent); }
        .status { border: 1px solid var(--line); color: var(--muted); padding: .45rem .7rem; font-size: .8rem; }
        a:focus-visible { outline: 3px solid var(--accent); outline-offset: 4px; }
        @media (prefers-reduced-motion: no-preference) { .hero { animation: reveal .45s ease-out both; } @keyframes reveal { from { opacity: 0; transform: translateY(8px); } to { opacity: 1; transform: none; } } }
    </style>
</head>
<body>
<header class="topline">
    <div class="container shell d-flex align-items-center justify-content-between py-3">
        <a class="d-flex gap-2 align-items-center text-decoration-none text-light" href="?route=/" aria-label="Dealer Voting, trang chủ">
            <span class="brand-mark" aria-hidden="true">D</span><span class="fw-semibold">Dealer Voting</span>
        </a>
        <span class="status">Nền tảng nội bộ</span>
    </div>
</header>
<main class="container shell">
    <section class="hero">
        <div class="signal mb-4">Không gian ra quyết định chung cho mạng lưới đại lý</div>
        <h1>Ý kiến rõ ràng.<br>Quyết định minh bạch.</h1>
        <p class="mt-4">Dealer Voting sẽ giúp đội ngũ quản lý tổ chức các đợt biểu quyết nội bộ với quy trình và kết quả được kiểm soát.</p>
        <div class="d-flex flex-wrap gap-2 mt-4" aria-label="Trạng thái triển khai">
            <span class="status">Nền tảng đang được thiết lập</span>
            <span class="status">Đăng nhập chưa khả dụng</span>
        </div>
    </section>
</main>
<footer class="container shell border-top py-4" style="border-color: var(--line) !important; color: var(--muted); font-size: .85rem">
    Dealer Voting · Hệ thống quản lý biểu quyết nội bộ
</footer>
</body>
</html>
