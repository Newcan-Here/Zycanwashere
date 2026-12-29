CREATE TABLE app_users (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    username VARCHAR(64) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin', 'user') NOT NULL DEFAULT 'user',
    office_code VARCHAR(40) NULL,
    can_access_calculator TINYINT(1) NOT NULL DEFAULT 1,
    can_access_reports TINYINT(1) NOT NULL DEFAULT 1,
    can_access_feedback TINYINT(1) NOT NULL DEFAULT 1,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_app_users_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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

CREATE TABLE report_uploads (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    category ENUM('teller', 'customer_service', 'operational', 'menrisk_sop', 'menrisk_other', 'it') NOT NULL,
    office_code VARCHAR(40) NULL,
    report_name VARCHAR(150) NOT NULL,
    stored_filename CHAR(32) NOT NULL,
    file_size INT UNSIGNED NOT NULL,
    uploaded_by BIGINT UNSIGNED NOT NULL,
    uploaded_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_report_uploads_stored_filename (stored_filename),
    KEY idx_report_uploads_category_uploaded_at (category, uploaded_at),
    KEY idx_report_uploads_office_category_uploaded_at (office_code, category, uploaded_at),
    CONSTRAINT fk_report_uploads_uploaded_by
        FOREIGN KEY (uploaded_by) REFERENCES app_users(id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
