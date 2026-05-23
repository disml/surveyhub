-- ============================================================
-- SURVEYS APPLICATION - DATABASE SCHEMA
-- Run this in your MySQL/MariaDB (XAMPP/WAMP/MAMP)
-- ============================================================

CREATE DATABASE IF NOT EXISTS surveys_app CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE surveys_app;

-- ----------------------------
-- 1. USERS
-- ----------------------------
CREATE TABLE IF NOT EXISTS users (
    user_id       INT AUTO_INCREMENT PRIMARY KEY,
    username      VARCHAR(50)  NOT NULL UNIQUE,
    email         VARCHAR(255) NOT NULL UNIQUE,          -- stored as AES-encrypted hex
    password_hash VARCHAR(255) NOT NULL,
    role          ENUM('admin','creator','basic') NOT NULL DEFAULT 'creator',
    is_active     TINYINT(1) NOT NULL DEFAULT 1,
    created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ----------------------------
-- 2. SURVEYS
-- ----------------------------
CREATE TABLE IF NOT EXISTS surveys (
    survey_id   INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT          NOT NULL,
    title       VARCHAR(255) NOT NULL,
    description TEXT,
    is_active   TINYINT(1)   NOT NULL DEFAULT 0,
    is_anonymous TINYINT(1)  NOT NULL DEFAULT 1,
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    INDEX idx_user (user_id),
    INDEX idx_active (is_active)
) ENGINE=InnoDB;

-- ----------------------------
-- 3. QUESTIONS
-- ----------------------------
CREATE TABLE IF NOT EXISTS questions (
    question_id  INT AUTO_INCREMENT PRIMARY KEY,
    survey_id    INT          NOT NULL,
    question_text TEXT        NOT NULL,
    question_type ENUM('radio','checkbox','text') NOT NULL DEFAULT 'radio',
    sort_order   INT          NOT NULL DEFAULT 0,
    is_required  TINYINT(1)  NOT NULL DEFAULT 0,
    FOREIGN KEY (survey_id) REFERENCES surveys(survey_id) ON DELETE CASCADE,
    INDEX idx_survey (survey_id)
) ENGINE=InnoDB;

-- ----------------------------
-- 4. QUESTION OPTIONS
-- ----------------------------
CREATE TABLE IF NOT EXISTS question_options (
    option_id   INT AUTO_INCREMENT PRIMARY KEY,
    question_id INT          NOT NULL,
    option_text VARCHAR(500) NOT NULL,
    sort_order  INT          NOT NULL DEFAULT 0,
    FOREIGN KEY (question_id) REFERENCES questions(question_id) ON DELETE CASCADE,
    INDEX idx_question (question_id)
) ENGINE=InnoDB;

-- ----------------------------
-- 5. RESPONSES (one row per survey submission)
-- ----------------------------
CREATE TABLE IF NOT EXISTS responses (
    response_id      INT AUTO_INCREMENT PRIMARY KEY,
    survey_id        INT          NOT NULL,
    user_id          INT          DEFAULT NULL,   -- NULL = anonymous
    respondent_email VARCHAR(255) DEFAULT NULL,   -- AES-encrypted
    response_token   VARCHAR(64)  NOT NULL UNIQUE,
    submitted_at     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ip_address       VARCHAR(45)  DEFAULT NULL,
    FOREIGN KEY (survey_id) REFERENCES surveys(survey_id) ON DELETE CASCADE,
    FOREIGN KEY (user_id)   REFERENCES users(user_id) ON DELETE SET NULL,
    INDEX idx_survey (survey_id),
    INDEX idx_submitted (submitted_at)
) ENGINE=InnoDB;

-- ----------------------------
-- 6. RESPONSE ANSWERS
-- ----------------------------
CREATE TABLE IF NOT EXISTS response_answers (
    answer_id   INT AUTO_INCREMENT PRIMARY KEY,
    response_id INT  NOT NULL,
    question_id INT  NOT NULL,
    option_id   INT  DEFAULT NULL,   -- for radio/checkbox
    answer_text TEXT DEFAULT NULL,   -- for text questions
    FOREIGN KEY (response_id) REFERENCES responses(response_id) ON DELETE CASCADE,
    FOREIGN KEY (question_id) REFERENCES questions(question_id) ON DELETE CASCADE,
    FOREIGN KEY (option_id)   REFERENCES question_options(option_id) ON DELETE SET NULL,
    INDEX idx_response  (response_id),
    INDEX idx_question  (question_id)
) ENGINE=InnoDB;

-- ----------------------------
-- 7. EMAIL INVITATIONS
-- ----------------------------
CREATE TABLE IF NOT EXISTS email_invitations (
    invitation_id    INT AUTO_INCREMENT PRIMARY KEY,
    survey_id        INT          NOT NULL,
    recipient_email  VARCHAR(255) NOT NULL,   -- AES-encrypted
    invitation_token VARCHAR(64)  NOT NULL UNIQUE,
    sent_at          DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    status           ENUM('sent','opened','responded','expired') NOT NULL DEFAULT 'sent',
    FOREIGN KEY (survey_id) REFERENCES surveys(survey_id) ON DELETE CASCADE,
    INDEX idx_survey (survey_id)
) ENGINE=InnoDB;

-- ----------------------------
-- 8. FILES
-- ----------------------------
CREATE TABLE IF NOT EXISTS files (
    file_id      INT AUTO_INCREMENT PRIMARY KEY,
    user_id      INT          NOT NULL,
    survey_id    INT          DEFAULT NULL,
    original_name VARCHAR(255) NOT NULL,
    stored_name  VARCHAR(255) NOT NULL,
    file_type    VARCHAR(50)  NOT NULL,
    file_size    INT          NOT NULL,
    uploaded_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id)   REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (survey_id) REFERENCES surveys(survey_id) ON DELETE SET NULL,
    INDEX idx_user (user_id)
) ENGINE=InnoDB;

-- ----------------------------
-- 9. PAYMENTS (PayPal)
-- ----------------------------
CREATE TABLE IF NOT EXISTS payments (
    payment_id     INT AUTO_INCREMENT PRIMARY KEY,
    user_id        INT           NOT NULL,
    paypal_order_id VARCHAR(100) NOT NULL UNIQUE,
    amount         DECIMAL(10,2) NOT NULL,
    currency       VARCHAR(10)   NOT NULL DEFAULT 'USD',
    status         ENUM('pending','completed','failed','refunded') NOT NULL DEFAULT 'pending',
    plan_type      ENUM('premium_month','premium_year') NOT NULL DEFAULT 'premium_month',
    created_at     DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    completed_at   DATETIME      DEFAULT NULL,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    INDEX idx_user (user_id)
) ENGINE=InnoDB;

-- ----------------------------
-- 10. USER PREMIUM STATUS
-- ----------------------------
ALTER TABLE users
    ADD COLUMN IF NOT EXISTS is_premium    TINYINT(1) NOT NULL DEFAULT 0 AFTER role,
    ADD COLUMN IF NOT EXISTS premium_until DATETIME   DEFAULT NULL       AFTER is_premium;

-- ----------------------------
-- DEFAULT ADMIN USER
-- password: Admin@1234  (bcrypt hash)
-- ----------------------------
INSERT IGNORE INTO users (username, email, password_hash, role, is_active)
VALUES (
    'admin',
    HEX(AES_ENCRYPT('admin@surveys.local', 'surveys_secret_key_32chars_here!')),
    '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
    'admin',
    1
);

-- ----------------------------
-- INDEX OPTIMIZATIONS
-- ----------------------------
ALTER TABLE responses ADD INDEX idx_token (response_token);
ALTER TABLE email_invitations ADD INDEX idx_token (invitation_token);
ALTER TABLE payments ADD INDEX idx_status (status);

-- ----------------------------
-- CLEANUP: remove expired tokens
-- ----------------------------
DELIMITER $$
CREATE PROCEDURE IF NOT EXISTS cleanup_expired_tokens()
BEGIN
    DELETE FROM email_invitations
    WHERE status = 'sent'
      AND sent_at < DATE_SUB(NOW(), INTERVAL 7 DAY);
END $$
DELIMITER ;

-- ----------------------------
-- VIEW: survey response counts
-- ----------------------------
CREATE OR REPLACE VIEW v_survey_stats AS
SELECT
    s.survey_id,
    s.title,
    s.user_id,
    COUNT(DISTINCT r.response_id) AS total_responses,
    MAX(r.submitted_at)           AS last_response_at
FROM surveys s
LEFT JOIN responses r ON r.survey_id = s.survey_id
GROUP BY s.survey_id, s.title, s.user_id;

-- ----------------------------
-- FIX: add missing index on files.survey_id
-- ----------------------------
ALTER TABLE files ADD INDEX IF NOT EXISTS idx_survey (survey_id);

-- ----------------------------
-- 11. PASSWORD RESET TOKENS
-- ----------------------------
CREATE TABLE IF NOT EXISTS password_resets (
    reset_id    INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT         NOT NULL,
    token       VARCHAR(64) NOT NULL UNIQUE,
    expires_at  DATETIME    NOT NULL,
    used        TINYINT(1)  NOT NULL DEFAULT 0,
    created_at  DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    INDEX idx_token (token),
    INDEX idx_user  (user_id)
) ENGINE=InnoDB;

-- ----------------------------
-- 12. AUDIT LOG
-- ----------------------------
CREATE TABLE IF NOT EXISTS audit_log (
    log_id      INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT         DEFAULT NULL,
    action      VARCHAR(100) NOT NULL,
    target_type VARCHAR(50)  DEFAULT NULL,
    target_id   INT          DEFAULT NULL,
    ip_address  VARCHAR(45)  DEFAULT NULL,
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE SET NULL,
    INDEX idx_user   (user_id),
    INDEX idx_action (action),
    INDEX idx_created (created_at)
) ENGINE=InnoDB;

-- ----------------------------
-- PERF: composite indexes
-- ----------------------------
ALTER TABLE responses     ADD INDEX IF NOT EXISTS idx_survey_submitted (survey_id, submitted_at);
ALTER TABLE response_answers ADD INDEX IF NOT EXISTS idx_resp_question (response_id, question_id);
ALTER TABLE surveys        ADD INDEX IF NOT EXISTS idx_user_active (user_id, is_active);

-- ----------------------------
-- VIEW: admin user overview
-- ----------------------------
CREATE OR REPLACE VIEW v_admin_users AS
SELECT
    u.user_id,
    u.username,
    u.role,
    u.is_active,
    u.is_premium,
    u.premium_until,
    u.created_at,
    COUNT(DISTINCT s.survey_id)  AS total_surveys,
    COUNT(DISTINCT p.payment_id) AS total_payments
FROM users u
LEFT JOIN surveys  s ON s.user_id = u.user_id
LEFT JOIN payments p ON p.user_id = u.user_id AND p.status = 'completed'
GROUP BY u.user_id;

-- ----------------------------
-- FIX: ensure utf8mb4 on all tables
-- ----------------------------
ALTER TABLE email_invitations CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE responses         CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE response_answers  CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- ----------------------------
-- SEED DATA (test/dev only)
-- ----------------------------
-- Test creator user (password: Test@1234)
INSERT IGNORE INTO users (username, email, password_hash, role, is_active)
VALUES ('testuser', 'testuser@example.com',
        '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
        'creator', 1);

-- Sample survey
INSERT IGNORE INTO surveys (user_id, title, description, is_active, is_anonymous)
SELECT user_id, 'Sample Survey', 'This is a sample survey for testing.', 1, 1
FROM users WHERE username = 'testuser' LIMIT 1;
