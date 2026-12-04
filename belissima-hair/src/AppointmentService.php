<?php
declare(strict_types=1);

final class AppointmentService
{
    private const MAX_PER_IP_HOUR = 10;

    public function __construct(private PDO $db) {}

    public function activeServices(): array
    {
        return $this->db->query('SELECT id, name FROM services WHERE is_active = 1 ORDER BY sort_order, name')->fetchAll();
    }

    /** Valida e normaliza. Retorna [dados, erros]. */
    public function validate(array $in): array
    {
        $errors = [];
        $name = trim(preg_replace('/\s+/u', ' ', (string)($in['name'] ?? '')));
        if (mb_strlen($name) < 2 || mb_strlen($name) > 120) {
            $errors['name'] = 'Informe seu nome (2 a 120 caracteres).';
        }

        $phone = preg_replace('/\D+/', '', (string)($in['whatsapp'] ?? ''));
        if (str_starts_with($phone, '55') && strlen($phone) > 11) {
            $phone = substr($phone, 2);
        }
        // DDD (11-99) + 9 dígitos de celular, ou 8 de fixo
        if (!preg_match('/^[1-9][1-9](9\d{8}|[2-5]\d{7})$/', $phone)) {
            $errors['whatsapp'] = 'Informe um WhatsApp válido com DDD.';
        }

        $serviceId = filter_var($in['service_id'] ?? null, FILTER_VALIDATE_INT);
        $service = null;
        if ($serviceId) {
            $st = $this->db->prepare('SELECT id, name FROM services WHERE id = ? AND is_active = 1');
            $st->execute([$serviceId]);
            $service = $st->fetch() ?: null;
        }
        if (!$service) {
            $errors['service_id'] = 'Selecione um serviço válido.';
        }

        $date = (string)($in['date'] ?? '');
        $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        if (!$dt || $dt->format('Y-m-d') !== $date) {
            $errors['date'] = 'Informe uma data válida.';
        } else {
            $today = new DateTimeImmutable('today');
            if ($dt < $today) {
                $errors['date'] = 'Escolha uma data a partir de hoje.';
            } elseif ($dt > $today->modify('+1 year')) {
                $errors['date'] = 'Escolha uma data dentro dos próximos 12 meses.';
            } else {
                $st = $this->db->prepare('SELECT is_open FROM business_hours WHERE weekday = ?');
                $st->execute([(int)$dt->format('w')]);
                if (!(int)$st->fetchColumn()) {
                    $errors['date'] = 'Não atendemos neste dia. Atendemos de terça a sábado.';
                }
            }
        }

        $notes = trim((string)($in['notes'] ?? ''));
        if (mb_strlen($notes) > 1000) {
            $errors['notes'] = 'As observações devem ter no máximo 1000 caracteres.';
        }

        return [[
            'name' => $name, 'phone' => $phone, 'service' => $service,
            'date' => $date, 'notes' => $notes === '' ? null : $notes,
        ], $errors];
    }

    public function tooManyFromIp(string $ip): bool
    {
        $st = $this->db->prepare('SELECT COUNT(*) FROM appointment_requests WHERE ip_address = ? AND created_at > (NOW() - INTERVAL 1 HOUR)');
        $st->execute([$ip]);
        return (int)$st->fetchColumn() >= self::MAX_PER_IP_HOUR;
    }

    /** @return array{id:int,duplicate:bool} */
    public function create(array $d, string $ip): array
    {
        $hash = hash('sha256', $d['phone'] . '|' . $d['service']['id'] . '|' . $d['date']);
        $this->db->beginTransaction();
        try {
            $st = $this->db->prepare(
                'INSERT INTO clients (name, whatsapp) VALUES (:n, :w)
                 ON DUPLICATE KEY UPDATE name = VALUES(name), id = LAST_INSERT_ID(id)'
            );
            $st->execute([':n' => $d['name'], ':w' => $d['phone']]);
            $clientId = (int)$this->db->lastInsertId();

            $st = $this->db->prepare(
                'INSERT INTO appointment_requests (client_id, service_id, desired_date, notes, request_hash, ip_address)
                 VALUES (:c, :s, :d, :n, :h, :ip)'
            );
            try {
                $st->execute([':c' => $clientId, ':s' => $d['service']['id'], ':d' => $d['date'],
                              ':n' => $d['notes'], ':h' => $hash, ':ip' => $ip]);
            } catch (PDOException $e) {
                if ($e->getCode() === '23000') { // hash duplicado
                    $this->db->rollBack();
                    $q = $this->db->prepare('SELECT id FROM appointment_requests WHERE request_hash = ?');
                    $q->execute([$hash]);
                    return ['id' => (int)$q->fetchColumn(), 'duplicate' => true];
                }
                throw $e;
            }
            $id = (int)$this->db->lastInsertId();
            $this->db->commit();
            return ['id' => $id, 'duplicate' => false];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }
}
