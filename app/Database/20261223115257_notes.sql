-- Migration: notes

CREATE TABLE IF NOT EXISTS lms_notes (
    id INT AUTO_INCREMENT PRIMARY_KEY,
    user_id INT NOT NULL,
    lesson_id INT NULL,
    course_id INT NOT NULL,
    note_type VARCHAR(20) NOT NULL DEFAULT 'course_notes',
    line_number INT NULL,
    title VARCHAR(200) NOT NULL,
    content TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, 
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCEs user(id) ON DELETE CASCADE,
    FOREIGN KEY (course_id) REFERENCES course(id) ON DELETE CASCADE,
    FOREIGN KEY (lesson_id) REFERENCES lesson(id) ON DELETE CASCADE
); 

CREATE INDEX idx_lms_notes_user_course ON lms_notes (user_id, course_id);
CREATE INDEX idx_lms_notes_lesson ON lms_notes (lesson_id, user_id);
