<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/bootstrap.php';
Security::securityHeaders();
header('Cache-Control: no-store');
Security::startSession();
$db = Database::pdo();
$error = '';
$statuses = ['pendente', 'confirmado', 'cancelado', 'concluido'];

function log_activity(PDO $db, int $adminId, string $action, string $entity, int $id, string $details = ''): void
{
    $db->prepare('INSERT INTO activity_log (admin_id, action, entity, entity_id, details) VALUES (?,?,?,?,?)')
       ->execute([$adminId, $action, $entity, $id, $details ?: null]);
}

// ---- Logout (POST + CSRF) ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['do'] ?? '') === 'logout') {
    if (Security::checkCsrf($_POST['csrf'] ?? null)) {
        $_SESSION = [];
        session_destroy();
    }
    header('Location: index.php');
    exit;
}

// ---- Login ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['do'] ?? '') === 'login') {
    $ip = client_ip();
    $st = $db->prepare('SELECT COUNT(*) FROM login_attempts WHERE ip_address = ? AND attempted_at > (NOW() - INTERVAL 15 MINUTE)');
    $st->execute([$ip]);
    if (!Security::checkCsrf($_POST['csrf'] ?? null)) {
        $error = 'Sessão expirada. Tente novamente.';
    } elseif ((int)$st->fetchColumn() >= 5) {
        $error = 'Muitas tentativas. Aguarde 15 minutos.';
    } else {
        $u = trim((string)($_POST['username'] ?? ''));
        $st = $db->prepare('SELECT id, password_hash FROM admin_users WHERE username = ? AND is_active = 1');
        $st->execute([$u]);
        $row = $st->fetch();
        // hash de mentira para manter o tempo de resposta parecido quando o usuário não existe
        $hash = $row['password_hash'] ?? '$2y$10$usesomesillystringforsalt0uYk5m9H0u8Yl5mQ6Vq3m8fK3h1Q6a';
        if (password_verify((string)($_POST['password'] ?? ''), $hash) && $row) {
            session_regenerate_id(true);
            $_SESSION['admin_id'] = (int)$row['id'];
            $db->prepare('UPDATE admin_users SET last_login_at = NOW() WHERE id = ?')->execute([$row['id']]);
            $db->prepare('DELETE FROM login_attempts WHERE ip_address = ?')->execute([$ip]);
            log_activity($db, (int)$row['id'], 'login', 'admin_users', (int)$row['id']);
            header('Location: index.php');
            exit;
        }
        $db->prepare('INSERT INTO login_attempts (ip_address, username) VALUES (?, ?)')->execute([$ip, substr($u, 0, 50)]);
        $error = 'Usuário ou senha inválidos.';
    }
}

$adminId = (int)($_SESSION['admin_id'] ?? 0);
$csrf = Security::csrfToken();

// ---- Atualizar status (autenticado + CSRF) ----
if ($adminId && $_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['do'] ?? '') === 'status') {
    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
    $new = (string)($_POST['status'] ?? '');
    if (Security::checkCsrf($_POST['csrf'] ?? null) && $id && in_array($new, $statuses, true)) {
        $db->prepare('UPDATE appointment_requests SET status = ? WHERE id = ?')->execute([$new, $id]);
        log_activity($db, $adminId, 'status', 'appointment_requests', $id, $new);
    }
    header('Location: index.php?' . http_build_query(array_intersect_key($_GET, ['q' => 1, 'status' => 1])));
    exit;
}
?><!DOCTYPE html>
<html lang="pt-br"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,nofollow"><title>Painel | Belíssima Hair</title>
<style>
 body{font-family:Arial,sans-serif;margin:0;background:#fff5fa;color:#360b25}
 main{max-width:1100px;margin:0 auto;padding:24px 16px}
 h1{font-family:Georgia,serif;font-weight:500}
 .card{background:#fffafb;border:1px solid #f5dce8;border-radius:16px;padding:20px}
 input,select,button{font:inherit;padding:8px 12px;border:1px solid #f1cddd;border-radius:10px;background:#fff}
 button{background:#bd2088;color:#fff;border:0;cursor:pointer}
 table{width:100%;border-collapse:collapse;font-size:14px}
 th,td{text-align:left;padding:8px;border-bottom:1px solid #f5dce8;vertical-align:top}
 .err{color:#a3153f}.bar{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px}
 .scroll{overflow-x:auto}
</style></head><body><main>
<?php if (!$adminId): ?>
  <div class="card" style="max-width:380px;margin:60px auto">
    <h1>Painel</h1>
    <?php if ($error): ?><p class="err"><?= Security::e($error) ?></p><?php endif; ?>
    <form method="post" autocomplete="off">
      <input type="hidden" name="do" value="login">
      <input type="hidden" name="csrf" value="<?= Security::e($csrf) ?>">
      <p><input name="username" placeholder="Usuário" required style="width:100%"></p>
      <p><input name="password" type="password" placeholder="Senha" required style="width:100%"></p>
      <button type="submit">Entrar</button>
    </form>
  </div>
<?php else:
    $q = trim((string)($_GET['q'] ?? ''));
    $fs = (string)($_GET['status'] ?? '');
    $sql = 'SELECT a.id, a.desired_date, a.status, a.notes, a.created_at, c.name, c.whatsapp, s.name AS service
            FROM appointment_requests a JOIN clients c ON c.id = a.client_id JOIN services s ON s.id = a.service_id WHERE 1=1';
    $params = [];
    if ($q !== '') { $sql .= ' AND (c.name LIKE ? OR c.whatsapp LIKE ?)'; $like = '%' . addcslashes($q, '%_\\') . '%'; $params[] = $like; $params[] = $like; }
    if (in_array($fs, $statuses, true)) { $sql .= ' AND a.status = ?'; $params[] = $fs; }
    $sql .= ' ORDER BY a.desired_date ASC, a.id DESC LIMIT 200';
    $st = $db->prepare($sql); $st->execute($params); $rows = $st->fetchAll();
?>
  <div class="bar"><h1>Pedidos de agendamento</h1>
    <form method="post"><input type="hidden" name="do" value="logout"><input type="hidden" name="csrf" value="<?= Security::e($csrf) ?>"><button>Sair</button></form></div>
  <div class="card">
    <form method="get" class="bar" style="justify-content:flex-start">
      <input name="q" value="<?= Security::e($q) ?>" placeholder="Buscar nome ou WhatsApp">
      <select name="status"><option value="">Todos os status</option>
        <?php foreach ($statuses as $s): ?><option <?= $fs === $s ? 'selected' : '' ?>><?= Security::e($s) ?></option><?php endforeach; ?></select>
      <button>Filtrar</button>
    </form>
    <div class="scroll"><table>
      <tr><th>Data desejada</th><th>Cliente</th><th>WhatsApp</th><th>Serviço</th><th>Observações</th><th>Status</th></tr>
      <?php foreach ($rows as $r): ?>
      <tr>
        <td><?= Security::e(date('d/m/Y', strtotime($r['desired_date']))) ?></td>
        <td><?= Security::e($r['name']) ?></td>
        <td><?= Security::e($r['whatsapp']) ?></td>
        <td><?= Security::e($r['service']) ?></td>
        <td><?= Security::e($r['notes']) ?></td>
        <td><form method="post" style="display:flex;gap:6px">
          <input type="hidden" name="do" value="status"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
          <input type="hidden" name="csrf" value="<?= Security::e($csrf) ?>">
          <select name="status"><?php foreach ($statuses as $s): ?><option <?= $r['status'] === $s ? 'selected' : '' ?>><?= Security::e($s) ?></option><?php endforeach; ?></select>
          <button>Salvar</button></form></td>
      </tr>
      <?php endforeach; if (!$rows): ?><tr><td colspan="6">Nenhum pedido encontrado.</td></tr><?php endif; ?>
    </table></div>
  </div>
<?php endif; ?>
</main></body></html>
