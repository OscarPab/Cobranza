-- Cobranza · esquema MySQL 8 / MariaDB 10.4+  (se aplica con: php app/migrate.php)

CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  business_name VARCHAR(120) NOT NULL,
  email VARCHAR(160) NOT NULL UNIQUE,
  phone VARCHAR(20) NOT NULL DEFAULT '',
  pass_hash VARCHAR(255) NOT NULL,
  pey_bank_id VARCHAR(40) NULL,
  pey_bank_status VARCHAR(20) NULL,
  clabe_last4 CHAR(4) NULL,
  bank_holder VARCHAR(120) NULL,
  google_sub VARCHAR(40) NULL UNIQUE,
  is_demo TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Personas a las que se les cobra (inquilinos, alumnos, socios…)
CREATE TABLE IF NOT EXISTS contacts (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  name VARCHAR(120) NOT NULL,
  whatsapp VARCHAR(10) NOT NULL DEFAULT '',
  concept VARCHAR(120) NOT NULL,
  amount DECIMAL(10,2) NOT NULL,
  frequency ENUM('mensual','quincenal','semanal','unico') NOT NULL DEFAULT 'mensual',
  due_day TINYINT UNSIGNED NOT NULL DEFAULT 1,
  start_date DATE NOT NULL,
  end_date DATE NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  notes VARCHAR(300) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL,
  KEY (user_id, active),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Un cobro por periodo (p. ej. "Renta diciembre 2026")
CREATE TABLE IF NOT EXISTS charges (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  contact_id INT UNSIGNED NOT NULL,
  period VARCHAR(10) NOT NULL,
  due_date DATE NOT NULL,
  concept VARCHAR(160) NOT NULL,
  amount DECIMAL(10,2) NOT NULL,
  status ENUM('pendiente','pagado','cancelado') NOT NULL DEFAULT 'pendiente',
  token CHAR(24) NOT NULL UNIQUE,
  paid_at DATETIME NULL,
  paid_method VARCHAR(20) NULL,
  pey_tx VARCHAR(60) NULL,
  reminders INT UNSIGNED NOT NULL DEFAULT 0,
  last_reminder_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  UNIQUE KEY (contact_id, period),
  KEY (user_id, status, due_date),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (contact_id) REFERENCES contacts(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Cada QR CoDi que se genera para un cobro (si se paga uno anterior, también se reconoce)
CREATE TABLE IF NOT EXISTS charge_qrs (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  charge_id INT UNSIGNED NOT NULL,
  qr_id VARCHAR(40) NOT NULL UNIQUE,
  qr_string TEXT NOT NULL,
  amount DECIMAL(10,2) NOT NULL,
  expires_at DATETIME NOT NULL,
  created_at DATETIME NOT NULL,
  KEY (charge_id),
  FOREIGN KEY (charge_id) REFERENCES charges(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS login_attempts (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ip VARCHAR(45) NOT NULL,
  kind VARCHAR(12) NOT NULL DEFAULT 'login',
  at DATETIME NOT NULL,
  KEY (ip, kind, at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Idempotencia de webhooks (webhook-id)
CREATE TABLE IF NOT EXISTS webhook_log (
  webhook_id VARCHAR(80) PRIMARY KEY,
  received_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
