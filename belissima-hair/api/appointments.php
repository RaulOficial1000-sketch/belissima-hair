<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/bootstrap.php';
require_once __DIR__ . '/../src/AppointmentService.php';
Security::securityHeaders();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    json_out(405, ['error' => 'Método não permitido.']);
}

$in = json_decode((string)file_get_contents('php://input'), true);
if (!is_array($in)) {
    json_out(400, ['error' => 'Requisição inválida.']);
}
if (!Security::checkCsrf($in['csrf'] ?? null)) {
    json_out(403, ['error' => 'Sessão expirada. Recarregue a página e tente novamente.']);
}
// Honeypot anti-bot: campo invisível que humanos não preenchem
if (!empty($in['website'])) {
    json_out(200, ['ok' => true, 'message' => 'Pedido recebido.']);
}

try {
    $svc = new AppointmentService(Database::pdo());
    [$data, $errors] = $svc->validate($in);
    if ($errors) {
        json_out(422, ['error' => 'Revise os campos.', 'fields' => $errors]);
    }
    $ip = client_ip();
    if ($svc->tooManyFromIp($ip)) {
        json_out(429, ['error' => 'Muitas solicitações. Tente novamente mais tarde.']);
    }
    $r = $svc->create($data, $ip);

    $wa = preg_replace('/\D+/', '', (string)Env::get('WHATSAPP_NUMBER', ''));
    $text = sprintf(
        "Olá! Gostaria de agendar na Belíssima Hair.\nNome: %s\nServiço: %s\nData desejada: %s%s",
        $data['name'], $data['service']['name'],
        DateTimeImmutable::createFromFormat('Y-m-d', $data['date'])->format('d/m/Y'),
        $data['notes'] ? "\nObservações: " . $data['notes'] : ''
    );
    json_out(201, [
        'ok' => true,
        'duplicate' => $r['duplicate'],
        'message' => $r['duplicate']
            ? 'Você já enviou este pedido. Confirmaremos a disponibilidade em breve.'
            : 'Pedido enviado! Confirmaremos a disponibilidade em seguida.',
        'whatsapp_url' => $wa !== '' ? 'https://wa.me/' . $wa . '?text=' . rawurlencode($text) : null,
    ]);
} catch (Throwable $e) {
    app_log('appointments: ' . $e->getMessage());
    json_out(500, ['error' => 'Não foi possível enviar seu pedido agora. Tente novamente.']);
}
