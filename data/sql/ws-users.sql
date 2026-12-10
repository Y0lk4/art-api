CREATE TABLE IF NOT EXISTS ws_users (
    ws_user_id      INT AUTO_INCREMENT PRIMARY KEY,
    username        VARCHAR(50) NOT NULL UNIQUE,
    email           VARCHAR(150) NOT NULL UNIQUE,
    password_hash   VARCHAR(255) NOT NULL,
    full_name       VARCHAR(150),
    account_status  ENUM('active','suspended','deactivated') DEFAULT 'active',
    role            ENUM('general','admin') NOT NULL DEFAULT 'general',
    date_joined     DATE,
    last_login      TIMESTAMP NULL,
    profile_bio     TEXT
);