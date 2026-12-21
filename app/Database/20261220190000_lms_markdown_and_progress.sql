ALTER TABLE lms_lessons ADD COLUMN content_md LONGTEXT NULL;

CREATE TABLE IF NOT EXISTS lms_lesson_completions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  course_id INT NOT NULL,
  lesson_id INT NOT NULL,
  user_id INT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE(lesson_id, user_id)
);
