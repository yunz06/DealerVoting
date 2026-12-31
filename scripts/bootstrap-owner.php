<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit(1);
}

define('PROJECT_ROOT', dirname(__DIR__));
spl_autoload_register(static function (string $class): void {
    $prefix = 'DealerVoting\\';
    if (str_starts_with($class, $prefix)) {
        $segments = explode('\\', substr($class, strlen($prefix)));
        if ($segments !== []) {
            $segments[0] = match (strtolower($segments[0])) {
                'app' => 'app',
                'config' => 'config',
                default => $segments[0],
            };
        }
        $path = PROJECT_ROOT . DIRECTORY_SEPARATOR . implode(DIRECTORY_SEPARATOR, $segments) . '.php';
        if (is_file($path)) require $path;
    }
});

use DealerVoting\App\Core\Database;
use DealerVoting\App\Services\AuditService;
use DealerVoting\Config\Config;

function askLine(string $label): string
{
    fwrite(STDOUT, $label);
    $line = fgets(STDIN);
    if ($line === false) throw new RuntimeException('Không đọc được dữ liệu đầu vào.');
    return trim($line);
}

function askSecret(string $label): string
{
    if (PHP_OS_FAMILY === 'Windows') {
        if (!function_exists('shell_exec')) throw new RuntimeException('Không thể nhập mật khẩu kín trên môi trường này.');
        $escaped = str_replace("'", "''", $label);
        $command = 'powershell -NoProfile -Command "$s=Read-Host -AsSecureString ' . "'" . $escaped . "'" . '; $p=[Runtime.InteropServices.Marshal]::SecureStringToBSTR($s); try { [Console]::Out.Write([Runtime.InteropServices.Marshal]::PtrToStringBSTR($p)) } finally { [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($p) }"';
        $value = shell_exec($command);
        if (!is_string($value)) throw new RuntimeException('Không thể nhận mật khẩu từ PowerShell.');
        return rtrim($value, "\r\n");
    }
    if (function_exists('shell_exec')) shell_exec('stty -echo');
    fwrite(STDOUT, $label);
    $value = fgets(STDIN);
    if (function_exists('shell_exec')) shell_exec('stty echo');
    fwrite(STDOUT, PHP_EOL);
    if ($value === false) throw new RuntimeException('Không đọc được mật khẩu.');
    return rtrim($value, "\r\n");
}

$db = null;
try {
    Config::load(PROJECT_ROOT);
    fwrite(STDOUT, "Dealer Voting — Initial Owner Setup\n");
    fwrite(STDOUT, "Username cố định: dealeradmin\n");
    $fullName = askLine('Họ và tên: ');
    $email = strtolower(askLine('Email: '));
    $password = askSecret('Mật khẩu mới: ');
    $confirmation = askSecret('Nhập lại mật khẩu: ');
    $nameCount = preg_match_all('/./us', $fullName, $unused);
    if ($nameCount === false || $nameCount < 2 || $nameCount > 150) throw new RuntimeException('Họ tên phải từ 2 đến 150 ký tự.');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255) throw new RuntimeException('Email không hợp lệ.');
    if ($password === '' || strlen($password) > 72) throw new RuntimeException('Mật khẩu không được để trống và tối đa 72 byte.');
    if (!hash_equals($password, $confirmation)) throw new RuntimeException('Hai mật khẩu không khớp.');

    $db = Database::connection();
    $db->beginTransaction();
    // Lock the OWNER role row to serialize concurrent first-owner initialization attempts.
    $roleStatement = $db->query("SELECT id FROM roles WHERE code = 'OWNER' FOR UPDATE");
    $roleId = $roleStatement->fetchColumn();
    if ($roleId === false) throw new RuntimeException('Không tìm thấy role OWNER. Hãy kiểm tra seed roles.');
    $ownerExists = $db->query("SELECT id FROM users WHERE role_id = " . (int)$roleId . " LIMIT 1 FOR UPDATE")->fetchColumn();
    if ($ownerExists !== false) throw new RuntimeException('OWNER đã tồn tại. Bootstrap bị từ chối.');

    $check = $db->prepare('SELECT COUNT(*) FROM users WHERE username = :username_exact OR email = :email_exact OR username = :email_as_username OR email = :username_as_email');
    $check->execute([
        'username_exact' => 'dealeradmin',
        'email_exact' => $email,
        'email_as_username' => $email,
        'username_as_email' => 'dealeradmin',
    ]);
    if ((int)$check->fetchColumn() > 0) throw new RuntimeException('Username hoặc email đã được sử dụng.');

    $insert = $db->prepare("INSERT INTO users (username, role_id, full_name, email, password_hash, status) VALUES ('dealeradmin', :role_id, :full_name, :email, :password_hash, 'ACTIVE')");
    $insert->execute([
        'role_id' => $roleId,
        'full_name' => $fullName,
        'email' => $email,
        'password_hash' => password_hash($password, PASSWORD_DEFAULT),
    ]);
    $ownerId = (int)$db->lastInsertId();
    AuditService::record($db, null, 'OWNER_BOOTSTRAPPED', 'user', $ownerId, null, ['username' => 'dealeradmin', 'role' => 'OWNER', 'status' => 'ACTIVE']);
    $db->commit();
    unset($password, $confirmation);
    fwrite(STDOUT, "\nTạo Owner thành công. Username: dealeradmin\nBạn có thể đăng nhập trên website.\n");
    exit(0);
} catch (Throwable $error) {
    if ($db instanceof PDO && $db->inTransaction()) $db->rollBack();
    fwrite(STDERR, 'Bootstrap thất bại: ' . $error->getMessage() . PHP_EOL);
    exit(1);
}
