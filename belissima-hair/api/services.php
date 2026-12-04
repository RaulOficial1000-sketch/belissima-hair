<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/bootstrap.php';
require_once __DIR__ . '/../src/AppointmentService.php';
Security::securityHeaders();
try {
    json_out(200, ['services' => (new AppointmentService(Database::pdo()))->activeServices()]);
} catch (Throwable $e) {
    app_log('services: ' . $e->getMessage());
    json_out(500, ['error' => 'Não foi possível carregar os serviços.']);
}
