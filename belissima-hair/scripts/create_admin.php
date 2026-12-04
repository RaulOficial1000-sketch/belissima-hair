<?php
// Uso (CLI): php scripts/create_admin.php usuario
// A senha é pedida no terminal (ou via variável ADMIN_PASSWORD) — nunca fica em arquivo.
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/../src/bootstrap.php';

$user = $argv[1] ?? '';
if (!preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $user)) {
    fwrite(STDERR, "Uso: php scripts/create_admin.php <usuario (3-50: letras, números, _ . -)>\n");
    exit(1);
}
$pass = getenv('ADMIN_PASSWORD') ?: '';
if ($pass === '') {
    fwrite(STDOUT, 'Senha (mín. 10 caracteres): ');
    $pass = trim((string)fgets(STDIN));
}
if (strlen($pass) < 10) { fwrite(STDERR, "Senha muito curta.\n"); exit(1); }

$st = Database::pdo()->prepare('INSERT INTO admin_users (username, password_hash) VALUES (?, ?)');
try {
    $st->execute([$user, password_hash($pass, PASSWORD_DEFAULT)]);
    echo "Administrador '$user' criado.\n";
} catch (PDOException $e) {
    fwrite(STDERR, $e->getCode() === '23000' ? "Usuário já existe.\n" : "Erro ao criar usuário.\n");
    exit(1);
}
