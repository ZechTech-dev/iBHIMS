USE ibhims;

SET FOREIGN_KEY_CHECKS = 0;

-- Keep one canonical follow-up status.
INSERT IGNORE INTO consultation_statuses (status_id, status_name) VALUES (3, 'For Follow-up');

UPDATE consultations c
JOIN consultation_statuses s ON s.status_id = c.status_id
SET c.status_id = (SELECT status_id FROM consultation_statuses WHERE status_name = 'For Follow-up' LIMIT 1)
WHERE s.status_name = 'For follow up';

DELETE FROM consultation_statuses
WHERE status_name = 'For follow up';

-- Link a follow-up consultation to the consultation it continues.
ALTER TABLE consultations
    ADD COLUMN follow_up_of INT NULL AFTER consultation_id,
    ADD KEY idx_consultations_follow_up_of (follow_up_of),
    ADD CONSTRAINT fk_consultations_follow_up_of
        FOREIGN KEY (follow_up_of) REFERENCES consultations (consultation_id)
        ON DELETE SET NULL;

-- A prescription consultation can contain more than one medicine.
ALTER TABLE prescription_records
    DROP INDEX consultation_id,
    ADD KEY idx_prescription_consultation (consultation_id);

-- Replace separate gravida/para fields with GPA.
ALTER TABLE prenatal_records
    ADD COLUMN gpa VARCHAR(20) NULL AFTER edc;

UPDATE prenatal_records
SET gpa = CONCAT(COALESCE(gravida, 0), '-', COALESCE(para, 0), '-0')
WHERE gpa IS NULL OR gpa = '';

ALTER TABLE prenatal_records
    DROP COLUMN gravida,
    DROP COLUMN para;

-- Store a designated purok for BHW employees. NULL means All Puroks.
ALTER TABLE users
    ADD COLUMN purok_id INT NULL AFTER role_id,
    ADD KEY idx_users_purok (purok_id),
    ADD CONSTRAINT fk_users_purok
        FOREIGN KEY (purok_id) REFERENCES puroks (purok_id)
        ON DELETE SET NULL
        ON UPDATE CASCADE;

SET FOREIGN_KEY_CHECKS = 1;
