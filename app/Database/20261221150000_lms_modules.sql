-- Independent modules: negative marking and explanations for quizzes, audit trail for attendance edits.

ALTER TABLE lms_quizzes ADD COLUMN negative_marks DECIMAL(5,2) NOT NULL DEFAULT 0;
ALTER TABLE lms_quiz_questions ADD COLUMN explanation TEXT NULL;

CREATE TABLE IF NOT EXISTS lms_attendance_log (
  id INT AUTO_INCREMENT PRIMARY KEY,
  session_id INT NOT NULL,
  user_id INT NOT NULL,
  old_status VARCHAR(10) NULL,
  new_status VARCHAR(10) NOT NULL,
  changed_by INT NOT NULL,
  changed_at DATETIME NOT NULL
);
CREATE INDEX idx_lms_attendance_log_session ON lms_attendance_log (session_id);
