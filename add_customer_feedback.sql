ALTER TABLE app_users
    ADD COLUMN can_access_feedback TINYINT(1) NOT NULL DEFAULT 1 AFTER can_access_reports;

CREATE TABLE customer_feedback (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    rating TINYINT UNSIGNED NOT NULL,
    browser_token_hash CHAR(64) NULL,
    customer_name VARCHAR(100) NOT NULL,
    customer_note VARCHAR(500) NULL,
    submitted_by BIGINT UNSIGNED NULL,
    submitted_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_customer_feedback_browser_token_hash (browser_token_hash),
    KEY idx_customer_feedback_submitted_at (submitted_at),
    CONSTRAINT chk_customer_feedback_rating CHECK (rating BETWEEN 1 AND 5),
    CONSTRAINT fk_customer_feedback_submitted_by
        FOREIGN KEY (submitted_by) REFERENCES app_users(id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
