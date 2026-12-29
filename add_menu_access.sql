ALTER TABLE app_users
    ADD COLUMN can_access_calculator TINYINT(1) NOT NULL DEFAULT 1 AFTER office_code,
    ADD COLUMN can_access_reports TINYINT(1) NOT NULL DEFAULT 1 AFTER can_access_calculator;
