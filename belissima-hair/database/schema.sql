-- Belíssima Hair — esquema do banco de dados (MySQL 5.7+ / MariaDB 10.4+, XAMPP)
-- Importe pelo phpMyAdmin (aba "Importar") ou: mysql -u root -p < database/schema.sql
-- Não apaga nada: usa CREATE ... IF NOT EXISTS.

CREATE DATABASE IF NOT EXISTS belissima_hair
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE belissima_hair;

SET NAMES utf8mb4;

-- Serviços oferecidos (alimenta o <select> do formulário)
CREATE TABLE IF NOT EXISTS services (
  id          SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
  name        VARCHAR(80)  NOT NULL,
  sort_order  SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  is_active   TINYINT(1)   NOT NULL DEFAULT 1,
  created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_services_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Horário de funcionamento (weekday: 0=domingo ... 6=sábado)
CREATE TABLE IF NOT EXISTS business_hours (
  weekday     TINYINT UNSIGNED NOT NULL,
  is_open     TINYINT(1) NOT NULL DEFAULT 0,
  opens_at    TIME NULL,
  closes_at   TIME NULL,
  PRIMARY KEY (weekday),
  CONSTRAINT chk_bh_weekday CHECK (weekday BETWEEN 0 AND 6)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Clientes (identificados pelo WhatsApp, só dígitos com DDD)
CREATE TABLE IF NOT EXISTS clients (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name        VARCHAR(120) NOT NULL,
  whatsapp    VARCHAR(15)  NOT NULL,
  created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_clients_whatsapp (whatsapp)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Pedidos de agendamento
CREATE TABLE IF NOT EXISTS appointment_requests (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  client_id       INT UNSIGNED NOT NULL,
  service_id      SMALLINT UNSIGNED NOT NULL,
  desired_date    DATE NOT NULL,
  notes           VARCHAR(1000) NULL,
  status          ENUM('pendente','confirmado','cancelado','concluido') NOT NULL DEFAULT 'pendente',
  request_hash    CHAR(64) NOT NULL COMMENT 'sha256(whatsapp|servico|data): evita pedido duplicado',
  ip_address      VARCHAR(45) NULL,
  created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_appt_hash (request_hash),
  KEY idx_appt_date_status (desired_date, status),
  KEY idx_appt_client (client_id),
  KEY idx_appt_service (service_id),
  KEY idx_appt_ip_created (ip_address, created_at),
  CONSTRAINT fk_appt_client  FOREIGN KEY (client_id)  REFERENCES clients(id)  ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_appt_service FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Administradores do painel (nenhum é criado aqui: use scripts/create_admin.php)
CREATE TABLE IF NOT EXISTS admin_users (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  username      VARCHAR(50)  NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  is_active     TINYINT(1)   NOT NULL DEFAULT 1,
  last_login_at DATETIME NULL,
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_admin_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tentativas de login (limita força bruta)
CREATE TABLE IF NOT EXISTS login_attempts (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  ip_address   VARCHAR(45) NOT NULL,
  username     VARCHAR(50) NULL,
  attempted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_login_ip_time (ip_address, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Sessões em banco (necessário em hospedagem serverless: disco não é compartilhado entre instâncias)
CREATE TABLE IF NOT EXISTS sessions (
  id            VARCHAR(128) NOT NULL,
  data          MEDIUMBLOB NOT NULL,
  last_activity INT UNSIGNED NOT NULL,
  PRIMARY KEY (id),
  KEY idx_sessions_activity (last_activity)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Histórico de atividades
CREATE TABLE IF NOT EXISTS activity_log (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  admin_id    INT UNSIGNED NULL,
  action      VARCHAR(50) NOT NULL,
  entity      VARCHAR(50) NULL,
  entity_id   INT UNSIGNED NULL,
  details     VARCHAR(500) NULL,
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_log_entity (entity, entity_id),
  KEY idx_log_created (created_at),
  CONSTRAINT fk_log_admin FOREIGN KEY (admin_id) REFERENCES admin_users(id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dados iniciais estritamente necessários (espelham o formulário e o horário do site)
INSERT IGNORE INTO services (id, name, sort_order) VALUES
  (1, 'Cabelos', 1),
  (2, 'Unhas', 2),
  (3, 'Sobrancelhas e cílios', 3),
  (4, 'Maquiagem', 4);

INSERT IGNORE INTO business_hours (weekday, is_open, opens_at, closes_at) VALUES
  (0, 0, NULL, NULL),
  (1, 0, NULL, NULL),
  (2, 1, '09:00:00', '19:00:00'),
  (3, 1, '09:00:00', '19:00:00'),
  (4, 1, '09:00:00', '19:00:00'),
  (5, 1, '09:00:00', '19:00:00'),
  (6, 1, '09:00:00', '18:00:00');
