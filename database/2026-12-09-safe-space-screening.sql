-- Run in phpMyAdmin before deploying Safe Space PHQ-9 / GAD-7 screening and guardian safety holds.
ALTER TABLE vent_logs
    ADD COLUMN phq9_score TINYINT UNSIGNED NULL DEFAULT NULL AFTER analysis_details,
    ADD COLUMN gad7_score TINYINT UNSIGNED NULL DEFAULT NULL AFTER phq9_score,
    ADD COLUMN phq9_item9_positive TINYINT(1) NOT NULL DEFAULT 0 AFTER gad7_score,
    ADD COLUMN guardian_alert_held TINYINT(1) NOT NULL DEFAULT 0 AFTER phq9_item9_positive,
    ADD COLUMN guardian_hold_reason VARCHAR(64) NULL DEFAULT NULL AFTER guardian_alert_held,
    ADD COLUMN screening_data TEXT NULL DEFAULT NULL AFTER guardian_hold_reason,
    ADD INDEX idx_vent_logs_screening_flags (phq9_item9_positive, guardian_alert_held);
