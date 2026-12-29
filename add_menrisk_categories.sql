ALTER TABLE report_uploads
    MODIFY category ENUM(
        'teller',
        'customer_service',
        'operational',
        'menrisk_sop',
        'menrisk_other'
    ) NOT NULL;

ALTER TABLE report_uploads
    MODIFY office_code VARCHAR(40) NULL;
