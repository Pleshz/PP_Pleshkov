-- =====================================================
-- СИСТЕМА УЧЁТА И УПРАВЛЕНИЯ ИНСТРУМЕНТОМ (ПЗМШ)
-- Схема БД для MySQL 8+
-- =====================================================

DROP DATABASE IF EXISTS zavod_mashin;
CREATE DATABASE zavod_mashin CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE zavod_mashin;

-- ---------- Цеха ----------
CREATE TABLE workshop (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(150) NOT NULL,
    location    VARCHAR(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------- Категории инструмента ----------
CREATE TABLE tool_category (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(150) NOT NULL,
    description TEXT DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------- Пользователи ----------
CREATE TABLE user (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    name            VARCHAR(150) NOT NULL,
    email           VARCHAR(180) NOT NULL UNIQUE,
    password_hash   VARCHAR(255) NOT NULL,
    access_token    VARCHAR(128) NOT NULL UNIQUE,
    auth_key        VARCHAR(64)  NOT NULL,
    role            ENUM('admin','master','worker') NOT NULL DEFAULT 'worker',
    workshop_id     INT DEFAULT NULL,
    created_at      DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_user_workshop FOREIGN KEY (workshop_id)
        REFERENCES workshop(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------- Инструмент ----------
CREATE TABLE tool (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    name          VARCHAR(180) NOT NULL,
    code          VARCHAR(64)  NOT NULL UNIQUE,
    category_id   INT DEFAULT NULL,
    workshop_id   INT DEFAULT NULL,
    status        ENUM('available','issued','maintenance','retired') NOT NULL DEFAULT 'available',
    created_at    DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_tool_category FOREIGN KEY (category_id)
        REFERENCES tool_category(id) ON DELETE SET NULL,
    CONSTRAINT fk_tool_workshop FOREIGN KEY (workshop_id)
        REFERENCES workshop(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------- Выдача/возврат ----------
CREATE TABLE tool_usage (
    id                 INT AUTO_INCREMENT PRIMARY KEY,
    tool_id            INT NOT NULL,
    user_id            INT NOT NULL,
    issued_at          DATETIME NOT NULL,
    expected_return_at DATETIME DEFAULT NULL,
    returned_at        DATETIME DEFAULT NULL,
    notes              TEXT DEFAULT NULL,
    CONSTRAINT fk_usage_tool FOREIGN KEY (tool_id)
        REFERENCES tool(id) ON DELETE CASCADE,
    CONSTRAINT fk_usage_user FOREIGN KEY (user_id)
        REFERENCES user(id) ON DELETE CASCADE,
    INDEX idx_usage_tool (tool_id),
    INDEX idx_usage_user (user_id),
    INDEX idx_usage_open (tool_id, returned_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------- Обслуживание ----------
CREATE TABLE tool_maintenance (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    tool_id       INT NOT NULL,
    type          ENUM('repair','inspection','cleaning','replacement') NOT NULL,
    description   TEXT DEFAULT NULL,
    performed_at  DATETIME NOT NULL,
    CONSTRAINT fk_maint_tool FOREIGN KEY (tool_id)
        REFERENCES tool(id) ON DELETE CASCADE,
    INDEX idx_maint_tool (tool_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------- Рекомендации ----------
CREATE TABLE recommendation (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    tool_id       INT NOT NULL,
    message       VARCHAR(500) NOT NULL,
    severity      ENUM('low','medium','high') NOT NULL DEFAULT 'low',
    is_resolved   TINYINT(1) NOT NULL DEFAULT 0,
    created_at    DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_rec_tool FOREIGN KEY (tool_id)
        REFERENCES tool(id) ON DELETE CASCADE,
    INDEX idx_rec_tool (tool_id),
    INDEX idx_rec_severity (severity, is_resolved)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
