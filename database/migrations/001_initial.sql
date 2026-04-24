CREATE TABLE IF NOT EXISTS users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    phone VARCHAR(20) NOT NULL UNIQUE,
    baba_code VARCHAR(20) NOT NULL,
    pin_hash VARCHAR(255) NOT NULL,
    role ENUM('owner', 'user') NOT NULL DEFAULT 'user',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS rounds (
    id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(120) NOT NULL,
    match_date VARCHAR(60) NOT NULL,
    match_datetime DATETIME NULL,
    location VARCHAR(120) NOT NULL,
    capacity INT NOT NULL DEFAULT 22,
    status ENUM('aberta','fechada','encerrada') NOT NULL DEFAULT 'aberta',
    confirmed_count INT NOT NULL DEFAULT 0,
    pending_count INT NOT NULL DEFAULT 0,
    absent_count INT NOT NULL DEFAULT 0,
    INDEX idx_round_datetime (match_datetime)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS events (
    id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(120) NOT NULL,
    event_date VARCHAR(60) NOT NULL,
    event_datetime DATETIME NULL,
    status ENUM('confirmado', 'pendente', 'agendado') NOT NULL,
    INDEX idx_event_datetime (event_datetime)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS market_demands (
    id INT PRIMARY KEY AUTO_INCREMENT,
    team_name VARCHAR(120) NOT NULL,
    level VARCHAR(40) NOT NULL,
    demand_date VARCHAR(60) NOT NULL,
    demand_datetime DATETIME NULL,
    location VARCHAR(120) NOT NULL,
    needs VARCHAR(140) NOT NULL,
    reward VARCHAR(140) NOT NULL,
    status ENUM('aberta','preenchida','encerrada') NOT NULL DEFAULT 'aberta',
    INDEX idx_demand_level (level)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS payments (
    id INT PRIMARY KEY AUTO_INCREMENT,
    description VARCHAR(120) NOT NULL,
    payment_date VARCHAR(40) NOT NULL,
    payment_datetime DATETIME NULL,
    amount DECIMAL(10,2) NOT NULL,
    status ENUM('pago', 'pendente', 'vencido') NOT NULL,
    INDEX idx_payment_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS players (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(80) NOT NULL,
    position VARCHAR(10) NOT NULL,
    overall_rating INT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS round_availability (
    id INT PRIMARY KEY AUTO_INCREMENT,
    round_id INT NOT NULL,
    user_id INT NOT NULL,
    status ENUM('confirmado', 'ausente') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY unique_round_user (round_id, user_id),
    INDEX idx_round_status (round_id, status),
    CONSTRAINT fk_round_availability_round FOREIGN KEY (round_id) REFERENCES rounds(id) ON DELETE CASCADE,
    CONSTRAINT fk_round_availability_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS admin_audit_logs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    actor_user_id INT NOT NULL,
    target_user_id INT NULL,
    action VARCHAR(60) NOT NULL,
    ip_address VARCHAR(45) NULL,
    user_agent VARCHAR(255) NULL,
    meta_json TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_actor (actor_user_id),
    INDEX idx_target (target_user_id),
    INDEX idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS login_attempts (
    id INT PRIMARY KEY AUTO_INCREMENT,
    attempt_key VARCHAR(200) NOT NULL UNIQUE,
    attempts INT NOT NULL DEFAULT 0,
    window_start INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO users (id, name, phone, baba_code, pin_hash, role, is_active)
VALUES
    (1, 'Douglas (Dono)', '71997087082', 'BABA10', '$2y$12$escUuDmAIEfuscFWaSM38OI5y7Oo0L38vEJuPOsXiHp61C7Fd34Je', 'owner', 1),
    (2, 'Atleta Teste', '71999990000', 'BABA10', '$2y$12$escUuDmAIEfuscFWaSM38OI5y7Oo0L38vEJuPOsXiHp61C7Fd34Je', 'user', 1);
