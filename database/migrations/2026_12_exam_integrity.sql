-- Run once on an existing database after backing it up. Existing attempts are retained.
USE smu_exit_exam;

-- Persistent question selection and immutable content used for scoring/review.
CREATE TABLE IF NOT EXISTS exam_session_questions (
  session_id INT UNSIGNED NOT NULL,
  question_id INT UNSIGNED NOT NULL,
  position INT UNSIGNED NOT NULL,
  topic_id INT UNSIGNED NOT NULL,
  topic_name VARCHAR(80) NOT NULL,
  subject_name VARCHAR(80) NOT NULL,
  question_text TEXT NOT NULL,
  option_a VARCHAR(500) NOT NULL,
  option_b VARCHAR(500) NOT NULL,
  option_c VARCHAR(500) NOT NULL,
  option_d VARCHAR(500) NOT NULL,
  correct_option CHAR(1) NOT NULL,
  explanation TEXT NOT NULL,
  PRIMARY KEY (session_id, question_id),
  UNIQUE KEY uq_session_position (session_id, position),
  FOREIGN KEY (session_id) REFERENCES exam_sessions(id) ON DELETE CASCADE,
  FOREIGN KEY (question_id) REFERENCES questions(id) ON DELETE RESTRICT
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS approved_students (
  id_number VARCHAR(30) PRIMARY KEY
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS instructor_subjects (
  user_id INT UNSIGNED NOT NULL,
  subject_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (user_id, subject_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS question_reviews (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  question_id INT UNSIGNED NOT NULL,
  reviewer_id INT UNSIGNED NULL,
  decision VARCHAR(10) NOT NULL,
  note TEXT NOT NULL,
  reviewed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (question_id) REFERENCES questions(id) ON DELETE CASCADE,
  FOREIGN KEY (reviewer_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

INSERT INTO approved_students (id_number) SELECT id_number FROM users WHERE role='student' AND id_number NOT IN (SELECT id_number FROM approved_students);
