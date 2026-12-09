-- Run in phpMyAdmin before deploying the vent progress update.
ALTER TABLE vent_logs
    ADD COLUMN IF NOT EXISTS resolution_status VARCHAR(12) NULL,
    ADD COLUMN IF NOT EXISTS student_update TEXT NULL,
    ADD COLUMN IF NOT EXISTS student_update_read_at DATETIME NULL;
