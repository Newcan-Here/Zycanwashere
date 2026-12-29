ALTER TABLE customer_feedback
    ADD COLUMN customer_name VARCHAR(100) NOT NULL DEFAULT '' AFTER browser_token_hash,
    ADD COLUMN customer_note VARCHAR(500) NULL AFTER customer_name;
