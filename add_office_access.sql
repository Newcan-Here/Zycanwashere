ALTER TABLE app_users
    ADD COLUMN office_code VARCHAR(40) NULL AFTER role;

ALTER TABLE report_uploads
    ADD KEY idx_report_uploads_office_category_uploaded_at (office_code, category, uploaded_at);
