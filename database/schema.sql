CREATE DATABASE IF NOT EXISTS entre4linhas CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE entre4linhas;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS users;
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    phone VARCHAR(20) NOT NULL UNIQUE,
    baba_code VARCHAR(20) NOT NULL,
    pin_hash VARCHAR(255) NOT NULL,
    role ENUM('owner', 'user') NOT NULL DEFAULT 'user',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

DROP TABLE IF EXISTS rounds;
CREATE TABLE rounds (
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
);

DROP TABLE IF EXISTS events;
CREATE TABLE events (
    id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(120) NOT NULL,
    event_date VARCHAR(60) NOT NULL,
    event_datetime DATETIME NULL,
    status ENUM('confirmado', 'pendente', 'agendado') NOT NULL,
    INDEX idx_event_datetime (event_datetime)
);

DROP TABLE IF EXISTS market_demands;
CREATE TABLE market_demands (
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
);

DROP TABLE IF EXISTS payments;
CREATE TABLE payments (
    id INT PRIMARY KEY AUTO_INCREMENT,
    description VARCHAR(120) NOT NULL,
    payment_date VARCHAR(40) NOT NULL,
    payment_datetime DATETIME NULL,
    amount DECIMAL(10,2) NOT NULL,
    status ENUM('pago', 'pendente', 'vencido') NOT NULL,
    INDEX idx_payment_status (status)
);

DROP TABLE IF EXISTS players;
CREATE TABLE players (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(80) NOT NULL,
    position VARCHAR(10) NOT NULL,
    overall_rating INT NOT NULL
);

DROP TABLE IF EXISTS round_availability;
CREATE TABLE round_availability (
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
);

DROP TABLE IF EXISTS admin_audit_logs;
CREATE TABLE admin_audit_logs (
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
);

DROP TABLE IF EXISTS login_attempts;
CREATE TABLE login_attempts (
    id INT PRIMARY KEY AUTO_INCREMENT,
    attempt_key VARCHAR(200) NOT NULL UNIQUE,
    attempts INT NOT NULL DEFAULT 0,
    window_start INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

SET FOREIGN_KEY_CHECKS = 1;

INSERT INTO users (name, phone, baba_code, pin_hash, role, is_active) VALUES
('Douglas (Dono)', '71997087082', 'BABA10', '$2y$12$escUuDmAIEfuscFWaSM38OI5y7Oo0L38vEJuPOsXiHp61C7Fd34Je', 'owner', 1),
('Atleta Teste', '71999990000', 'BABA10', '$2y$12$escUuDmAIEfuscFWaSM38OI5y7Oo0L38vEJuPOsXiHp61C7Fd34Je', 'user', 1);

INSERT INTO rounds (title, match_date, location, confirmed_count, pending_count, absent_count) VALUES
('Sábado, 19/10 · 16h', 'Sábado, 19/10 · 16:00', 'Arena Inter', 14, 8, 2);

INSERT INTO events (title, event_date, status) VALUES
('Rodada 10 - Arena Inter', 'Sábado, 19 Out · 16:00', 'confirmado'),
('Treino leve', 'Quinta, 24 Out · 20:00', 'pendente'),
('Resenha pós-jogo', 'Domingo, 20 Out · 18:30', 'agendado');

INSERT INTO market_demands (team_name, level, demand_date, location, needs, reward) VALUES
('Entre4Linhas', 'NÍVEL ELITE', 'Sábado, 19/10 · 16:00', 'Arena Inter Pituaçu', '1 goleiro + 1 juiz', 'Cachê R$ 50 + resenha'),
('Elite Futebol Clube', 'NÍVEL AMADOR', 'Domingo, 20/10 · 08:30', 'Soccer City Imbuí', '1 goleiro', 'Ajuda de custo + água');

INSERT INTO payments (description, payment_date, amount, status) VALUES
('Mensalidade Outubro', 'Hoje', 50.00, 'pendente'),
('Mensalidade Setembro', '05/09', 50.00, 'pago'),
('Taxa Fantasy League', '10/09', 20.00, 'pago');

INSERT INTO players (name, position, overall_rating) VALUES
('Neymar Jr', 'ATA', 89),
('Casemiro', 'VOL', 85),
('Alisson', 'GOL', 89),
('Marquinhos', 'ZAG', 87),
('Paquetá', 'MEI', 84),
('Danilo', 'LAT', 82),
('Vini Jr', 'ATA', 90),
('Ederson', 'GOL', 88);
