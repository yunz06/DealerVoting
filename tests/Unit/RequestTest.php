<?php

declare(strict_types=1);

require dirname(__DIR__, 2) . '/app/Core/Request.php';

use DealerVoting\App\Core\Request;

$request = new Request(
    ['route' => '/setup/owner', 'password' => 'query-value'],
    ['password' => 'post-value'],
    ['REQUEST_METHOD' => 'POST', 'SCRIPT_NAME' => '/index.php', 'HTTP_X_FORWARDED_PROTO' => 'https', 'REMOTE_ADDR' => '127.0.0.1']
);
if ($request->path() !== '/setup/owner') {
    throw new RuntimeException('Request route parsing failed.');
}
if ($request->post('password') !== 'post-value') {
    throw new RuntimeException('POST-only input retrieval failed.');
}
if (!$request->isSecure()) {
    throw new RuntimeException('HTTPS proxy detection failed.');
}

echo "PASS: request routing, POST input, and HTTPS proxy detection\n";
