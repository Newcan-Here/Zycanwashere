ALTER TABLE customer_feedback
    MODIFY submitted_by BIGINT UNSIGNED NULL,
    ADD COLUMN browser_token_hash CHAR(64) NULL AFTER rating,
    ADD UNIQUE KEY uq_customer_feedback_browser_token_hash (browser_token_hash);
