-- Teacher ownership, classes, attendance, assignments, quizzes, announcements, notifications.
-- Timestamps on these tables are written by PHP (app timezone) so server-side deadlines compare consistently.

ALTER TABLE lms_courses ADD COLUMN teacher_id INT NULL;
CREATE INDEX idx_lms_courses_teacher ON lms_courses (teacher_id);

CREATE TABLE IF NOT EXISTS lms_class_sessions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  course_id INT NOT NULL,
  topic VARCHAR(200) NOT NULL,
  description TEXT NULL,
  starts_at DATETIME NOT NULL,
  ends_at DATETIME NOT NULL,
  location VARCHAR(255) NULL,
  meeting_url VARCHAR(500) NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'scheduled',
  attendance_taken TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NULL,
  FOREIGN KEY (course_id) REFERENCES lms_courses(id) ON DELETE CASCADE
);
CREATE INDEX idx_lms_sessions_course_start ON lms_class_sessions (course_id, starts_at);

CREATE TABLE IF NOT EXISTS lms_attendance (
  id INT AUTO_INCREMENT PRIMARY KEY,
  session_id INT NOT NULL,
  user_id INT NOT NULL,
  status VARCHAR(10) NOT NULL,
  marked_by INT NULL,
  updated_at DATETIME NULL,
  UNIQUE (session_id, user_id),
  FOREIGN KEY (session_id) REFERENCES lms_class_sessions(id) ON DELETE CASCADE
);
CREATE INDEX idx_lms_attendance_user ON lms_attendance (user_id);

CREATE TABLE IF NOT EXISTS lms_assignments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  course_id INT NOT NULL,
  title VARCHAR(200) NOT NULL,
  instructions TEXT NULL,
  due_at DATETIME NOT NULL,
  max_marks INT NOT NULL DEFAULT 100,
  submission_type VARCHAR(10) NOT NULL DEFAULT 'either',
  allow_late TINYINT(1) NOT NULL DEFAULT 1,
  rubric TEXT NULL,
  attachment_path VARCHAR(255) NULL,
  attachment_name VARCHAR(255) NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'draft',
  created_by INT NULL,
  created_at DATETIME NULL,
  FOREIGN KEY (course_id) REFERENCES lms_courses(id) ON DELETE CASCADE
);
CREATE INDEX idx_lms_assignments_course ON lms_assignments (course_id, status);

CREATE TABLE IF NOT EXISTS lms_submissions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  assignment_id INT NOT NULL,
  user_id INT NOT NULL,
  pdf_path VARCHAR(255) NULL,
  pdf_name VARCHAR(255) NULL,
  github_url VARCHAR(500) NULL,
  submitted_at DATETIME NULL,
  is_late TINYINT(1) NOT NULL DEFAULT 0,
  attempt INT NOT NULL DEFAULT 1,
  status VARCHAR(12) NOT NULL DEFAULT 'submitted',
  marks DECIMAL(7,2) NULL,
  feedback TEXT NULL,
  grade_published TINYINT(1) NOT NULL DEFAULT 0,
  graded_at DATETIME NULL,
  UNIQUE (assignment_id, user_id),
  FOREIGN KEY (assignment_id) REFERENCES lms_assignments(id) ON DELETE CASCADE
);
CREATE INDEX idx_lms_submissions_user ON lms_submissions (user_id);

CREATE TABLE IF NOT EXISTS lms_quizzes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  course_id INT NOT NULL,
  title VARCHAR(200) NOT NULL,
  description TEXT NULL,
  kind VARCHAR(10) NOT NULL DEFAULT 'quiz',
  opens_at DATETIME NULL,
  closes_at DATETIME NULL,
  time_limit INT NOT NULL DEFAULT 0,
  pass_marks INT NOT NULL DEFAULT 0,
  max_attempts INT NOT NULL DEFAULT 1,
  shuffle_questions TINYINT(1) NOT NULL DEFAULT 0,
  shuffle_options TINYINT(1) NOT NULL DEFAULT 0,
  status VARCHAR(10) NOT NULL DEFAULT 'draft',
  results_published TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NULL,
  FOREIGN KEY (course_id) REFERENCES lms_courses(id) ON DELETE CASCADE
);
CREATE INDEX idx_lms_quizzes_course ON lms_quizzes (course_id, status);

CREATE TABLE IF NOT EXISTS lms_quiz_questions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  quiz_id INT NOT NULL,
  type VARCHAR(10) NOT NULL,
  prompt TEXT NOT NULL,
  options_json TEXT NULL,
  answer_json TEXT NULL,
  marks INT NOT NULL DEFAULT 1,
  sort_order INT NOT NULL DEFAULT 0,
  FOREIGN KEY (quiz_id) REFERENCES lms_quizzes(id) ON DELETE CASCADE
);
CREATE INDEX idx_lms_questions_quiz ON lms_quiz_questions (quiz_id);

CREATE TABLE IF NOT EXISTS lms_quiz_attempts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  quiz_id INT NOT NULL,
  user_id INT NOT NULL,
  started_at DATETIME NOT NULL,
  deadline_at DATETIME NULL,
  submitted_at DATETIME NULL,
  answers_json TEXT NULL,
  order_json TEXT NULL,
  manual_json TEXT NULL,
  score DECIMAL(7,2) NULL,
  needs_review TINYINT(1) NOT NULL DEFAULT 0,
  status VARCHAR(12) NOT NULL DEFAULT 'in_progress',
  FOREIGN KEY (quiz_id) REFERENCES lms_quizzes(id) ON DELETE CASCADE
);
CREATE INDEX idx_lms_attempts_quiz_user ON lms_quiz_attempts (quiz_id, user_id);

CREATE TABLE IF NOT EXISTS lms_announcements (
  id INT AUTO_INCREMENT PRIMARY KEY,
  course_id INT NOT NULL,
  user_id INT NOT NULL,
  title VARCHAR(200) NOT NULL,
  body TEXT NOT NULL,
  created_at DATETIME NULL,
  FOREIGN KEY (course_id) REFERENCES lms_courses(id) ON DELETE CASCADE
);
CREATE INDEX idx_lms_announcements_course ON lms_announcements (course_id);

CREATE TABLE IF NOT EXISTS lms_notifications (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  message VARCHAR(300) NOT NULL,
  url VARCHAR(300) NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NULL
);
CREATE INDEX idx_lms_notifications_user ON lms_notifications (user_id, is_read);
