ALTER TABLE report_uploads
    MODIFY category ENUM(
        'teller',
        'customer_service',
        'operational',
        'menrisk_sop',
        'menrisk_other',
        'it'
    ) NOT NULL;
