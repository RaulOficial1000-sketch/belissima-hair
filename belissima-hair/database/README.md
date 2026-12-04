# Banco de dados — `belissima_hair` (utf8mb4)

| Tabela | Função |
|---|---|
| `services` | Serviços do formulário (Cabelos, Unhas, Sobrancelhas e cílios, Maquiagem) |
| `business_hours` | Dias/horários de atendimento (ter–sex 9h–19h, sáb 9h–18h) — usado para recusar datas fechadas |
| `clients` | Cliente único por WhatsApp (só dígitos com DDD) |
| `appointment_requests` | Pedidos (cliente, serviço, data, observações, status, hash anti-duplicidade, IP) |
| `admin_users` | Administradores do painel (senha com hash; nenhum criado no SQL) |
| `login_attempts` | Controle de força bruta no login |
| `activity_log` | Histórico de ações do painel |

## Relacionamentos
```
clients 1 ─── N appointment_requests N ─── 1 services
admin_users 1 ─── N activity_log
```
FKs com `ON DELETE RESTRICT` (não apaga cliente/serviço com pedidos). `uq_appt_hash` impede pedido repetido (mesmo WhatsApp + serviço + data).

## Importar
phpMyAdmin → Importar → `schema.sql`. É idempotente (`IF NOT EXISTS`, `INSERT IGNORE`): reimportar não apaga dados.

## Backup e restauração
```
C:\xampp\mysql\bin\mysqldump -u root -p --default-character-set=utf8mb4 belissima_hair > backup.sql
C:\xampp\mysql\bin\mysql -u root -p --default-character-set=utf8mb4 belissima_hair < backup.sql
```
Ou phpMyAdmin → Exportar / Importar. Guarde os backups fora do `htdocs`.

## Usuário root do XAMPP
Por padrão o `root` não tem senha. Para uso local isso é aceitável, mas o app usa o usuário restrito `belissima_app`. Defina uma senha para o root (phpMyAdmin → Contas de usuário) antes de expor a máquina a uma rede.
