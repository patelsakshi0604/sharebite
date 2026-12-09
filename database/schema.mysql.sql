-- ShareBite schema (MySQL / MariaDB).
-- Import in phpMyAdmin, or run:  mysql -u root -p < database/schema.mysql.sql
CREATE DATABASE IF NOT EXISTS sharebite CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE sharebite;

CREATE TABLE IF NOT EXISTS users (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    name          VARCHAR(100) NOT NULL,
    email         VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role          ENUM('donor', 'receiver') NOT NULL,
    phone         VARCHAR(20),
    city          VARCHAR(80),
    organisation  VARCHAR(120),
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS donations (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    donor_id       INT NOT NULL,
    food_name      VARCHAR(120) NOT NULL,
    quantity       INT NOT NULL,
    food_type      ENUM('vegetarian', 'non-vegetarian', 'eggetarian', 'vegan') NOT NULL,
    best_before    DATETIME NOT NULL,
    pickup_from    DATETIME NOT NULL,
    pickup_to      DATETIME NOT NULL,
    pickup_address VARCHAR(255) NOT NULL,
    notes          TEXT,
    status         ENUM('available', 'reserved', 'collected', 'cancelled') NOT NULL DEFAULT 'available',
    created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT chk_quantity CHECK (quantity > 0),
    FOREIGN KEY (donor_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_donations_status (status)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS requests (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    donation_id  INT NOT NULL,
    receiver_id  INT NOT NULL,
    people       INT NOT NULL,
    message      TEXT,
    status       ENUM('pending', 'accepted', 'declined', 'collected', 'withdrawn') NOT NULL DEFAULT 'pending',
    created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_request (donation_id, receiver_id),
    FOREIGN KEY (donation_id) REFERENCES donations(id) ON DELETE CASCADE,
    FOREIGN KEY (receiver_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
