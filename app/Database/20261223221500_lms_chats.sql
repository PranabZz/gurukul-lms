-- One chat per (student, teacher) pair, with inline reply threads and attachments.

CREATE TABLE IF NOT EXISTS lms_chats (
  id INT AUTO_INCREMENT PRIMARY KEY,
  student_id INT NOT NULL,
  teacher_id INT NOT NULL,
  last_message_at DATETIME NULL,
  created_at DATETIME NULL,
  UNIQUE (student_id, teacher_id),
  FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (teacher_id) REFERENCES users(id) ON DELETE CASCADE
);
CREATE INDEX idx_lms_chats_student ON lms_chats (student_id, last_message_at);
CREATE INDEX idx_lms_chats_teacher ON lms_chats (teacher_id, last_message_at);

CREATE TABLE IF NOT EXISTS lms_chat_messages (
  id INT AUTO_INCREMENT PRIMARY KEY,
  chat_id INT NOT NULL,
  sender_id INT NOT NULL,
  parent_id INT NULL,
  course_id INT NULL,
  lesson_id INT NULL,
  quoted_text TEXT NULL,
  body TEXT NULL,
  attachment_path VARCHAR(255) NULL,
  attachment_name VARCHAR(255) NULL,
  attachment_type VARCHAR(16) NULL,
  attachment_size INT NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NULL,
  FOREIGN KEY (chat_id) REFERENCES lms_chats(id) ON DELETE CASCADE,
  FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (parent_id) REFERENCES lms_chat_messages(id) ON DELETE CASCADE
);
CREATE INDEX idx_lms_chat_msg_thread ON lms_chat_messages (chat_id, parent_id, id);
CREATE INDEX idx_lms_chat_msg_unread ON lms_chat_messages (chat_id, is_read, sender_id);
