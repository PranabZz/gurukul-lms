-- Reactions, quoted replies, edit history, and soft-delete for chats.

ALTER TABLE lms_chat_messages ADD COLUMN reply_to_id INT NULL;
ALTER TABLE lms_chat_messages ADD COLUMN edited_at DATETIME NULL;
ALTER TABLE lms_chat_messages ADD COLUMN deleted_at DATETIME NULL;
ALTER TABLE lms_chat_messages ADD COLUMN updated_at DATETIME NULL;

CREATE TABLE IF NOT EXISTS lms_chat_reactions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  message_id INT NOT NULL,
  user_id INT NOT NULL,
  emoji VARCHAR(16) NOT NULL,
  created_at DATETIME NULL,
  UNIQUE (message_id, user_id, emoji),
  FOREIGN KEY (message_id) REFERENCES lms_chat_messages(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
CREATE INDEX idx_lms_chat_reactions_msg ON lms_chat_reactions (message_id);

CREATE TABLE IF NOT EXISTS lms_chat_message_edits (
  id INT AUTO_INCREMENT PRIMARY KEY,
  message_id INT NOT NULL,
  previous_body TEXT NOT NULL,
  edited_at DATETIME NULL,
  FOREIGN KEY (message_id) REFERENCES lms_chat_messages(id) ON DELETE CASCADE
);
CREATE INDEX idx_lms_chat_edits_msg ON lms_chat_message_edits (message_id, id);
