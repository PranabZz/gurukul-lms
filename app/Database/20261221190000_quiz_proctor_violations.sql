ALTER TABLE lms_quiz_attempts ADD COLUMN violations_count INT NOT NULL DEFAULT 0;
ALTER TABLE lms_quiz_attempts ADD COLUMN violations_json LONGTEXT NULL;
