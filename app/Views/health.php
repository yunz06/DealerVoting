<!doctype html>
<html lang="vi">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Database health</title><link rel="stylesheet" href="assets/css/app.css"></head>
<body class="dv-app-body">
<div class="dv-global-bg" aria-hidden="true"><img src="assets/images/logo.gif" alt=""></div>
<div class="dv-global-overlay" aria-hidden="true"></div>
<main>
    <h1>Database health check</h1>
    <p role="status">Kết nối cơ sở dữ liệu: <?= \DealerVoting\App\Core\View::escape($status) ?></p>
</main>
</body>
</html>
