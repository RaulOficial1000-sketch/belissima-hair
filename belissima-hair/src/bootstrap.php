<?php
declare(strict_types=1);

require_once __DIR__ . '/Env.php';
require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Security.php';

Env::load(dirname(__DIR__) . '/.env');
date_default_timezone_set('America/Sao_Paulo');

$debug = Env::get('APP_DEBUG', 'false') === 'true';
ini_set('display_errors', $debug ? '1' : '0');
error_reporting(E_ALL);
ini_set('log_errors', '1');
$prod = Env::get('APP_ENV', 'local') === 'production';
ini_set('error_log', $prod ? 'php://stderr' : dirname(__DIR__) . '/logs/app.log');

function app_log(string $msg): void
{
    if (Env::get('APP_ENV', 'local') === 'production') {
        error_log($msg); // stderr -> logs da plataforma (disco não é durável)
        return;
    }
    @file_put_contents(dirname(__DIR__) . '/logs/app.log', '[' . date('c') . "] $msg\n", FILE_APPEND);
}

function json_out(int $status, array $payload): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function client_ip(): string
{
    // Só confia em X-Forwarded-For quando TRUST_PROXY=true (a Vercel define esse cabeçalho).
    if (Env::get('TRUST_PROXY', 'false') === 'true' && !empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $ip = trim(explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0]);
        if (filter_var($ip, FILTER_VALIDATE_IP)) {
            return substr($ip, 0, 45);
        }
    }
    return substr($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0', 0, 45);
}
