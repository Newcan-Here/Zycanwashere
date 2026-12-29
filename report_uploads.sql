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
    CONSTRAINT fk_report_uploads_uploaded_by
        FOREIGN KEY (uploaded_by) REFERENCES app_users(id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
