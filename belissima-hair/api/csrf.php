<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/bootstrap.php';
Security::securityHeaders();
json_out(200, ['csrf' => Security::csrfToken()]);
