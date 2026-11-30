-- DTech production schema and rank defaults. Import into a new, empty database.
SET NAMES utf8mb4;
SET time_zone = '+08:00';

CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(64) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(120) NOT NULL,
    user_type ENUM('learner','teacher','admin') NOT NULL,
    lrn VARCHAR(12) UNIQUE,
    grade_level TINYINT,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CHECK ((user_type = 'learner' AND lrn IS NOT NULL AND lrn REGEXP '^[0-9]{12}$'
            AND BINARY username = BINARY lrn AND grade_level IS NOT NULL AND grade_level BETWEEN 7 AND 12)
        OR (user_type IN ('teacher','admin') AND lrn IS NULL AND grade_level IS NULL))
) ENGINE=InnoDB;

CREATE TABLE evolution_tiers (
    tier_key VARCHAR(24) PRIMARY KEY,
    title VARCHAR(64) NOT NULL,
    min_xp INT NOT NULL UNIQUE,
    css_theme VARCHAR(32) NOT NULL,
    can_flag_posts BOOLEAN NOT NULL DEFAULT FALSE,
    can_hide_posts BOOLEAN NOT NULL DEFAULT FALSE,
    CHECK (min_xp >= 0),
    CHECK (tier_key IN ('Novice_Learner','Study_Buddy','Peer_Tutor','Grand_Scholar')),
    CHECK ((tier_key = 'Novice_Learner') = (min_xp = 0))
) ENGINE=InnoDB;

CREATE TABLE learner_stats (
    learner_id INT PRIMARY KEY,
    xp_points INT NOT NULL DEFAULT 0,
    evolution_tier ENUM('Novice_Learner','Study_Buddy','Peer_Tutor','Grand_Scholar') NOT NULL DEFAULT 'Novice_Learner',
    verified_answers_count INT NOT NULL DEFAULT 0,
    pending_level_up BOOLEAN NOT NULL DEFAULT FALSE,
    CHECK (xp_points >= 0 AND verified_answers_count >= 0),
    FOREIGN KEY (learner_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE teacher_subjects (
    teacher_id INT NOT NULL,
    subject_tag VARCHAR(64) NOT NULL,
    PRIMARY KEY (teacher_id, subject_tag),
    FOREIGN KEY (teacher_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE questions (
    q_id INT PRIMARY KEY AUTO_INCREMENT,
    learner_id INT NOT NULL,
    subject_tag VARCHAR(64) NOT NULL,
    grade_level TINYINT NOT NULL CHECK (grade_level BETWEEN 7 AND 12),
    title VARCHAR(180) NOT NULL,
    body TEXT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    is_hidden BOOLEAN NOT NULL DEFAULT FALSE,
    hidden_by INT,
    INDEX (subject_tag, grade_level, created_at),
    INDEX (created_at),
    FOREIGN KEY (learner_id) REFERENCES learner_stats(learner_id),
    FOREIGN KEY (hidden_by) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE answers (
    ans_id INT PRIMARY KEY AUTO_INCREMENT,
    q_id INT NOT NULL,
    learner_id INT NOT NULL,
    body TEXT NOT NULL,
    verification_xp INT NOT NULL DEFAULT 0,
    upvotes INT NOT NULL DEFAULT 0 CHECK (upvotes >= 0),
    is_teacher_verified BOOLEAN NOT NULL DEFAULT FALSE,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    is_hidden BOOLEAN NOT NULL DEFAULT FALSE,
    hidden_by INT,
    INDEX (q_id, is_teacher_verified, upvotes),
    FOREIGN KEY (q_id) REFERENCES questions(q_id) ON DELETE CASCADE,
    FOREIGN KEY (learner_id) REFERENCES learner_stats(learner_id),
    FOREIGN KEY (hidden_by) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE answer_votes (
    ans_id INT NOT NULL,
    voter_id INT NOT NULL,
    awarded_xp INT NOT NULL DEFAULT 5,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (ans_id, voter_id),
    FOREIGN KEY (ans_id) REFERENCES answers(ans_id) ON DELETE CASCADE,
    FOREIGN KEY (voter_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE xp_logs (
    log_id INT PRIMARY KEY AUTO_INCREMENT,
    learner_id INT NOT NULL,
    action_type VARCHAR(32) NOT NULL,
    xp_awarded INT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX (learner_id, created_at),
    FOREIGN KEY (learner_id) REFERENCES learner_stats(learner_id)
) ENGINE=InnoDB;

CREATE TABLE post_flags (
    flag_id INT PRIMARY KEY AUTO_INCREMENT,
    target_type ENUM('question','answer') NOT NULL,
    target_id INT NOT NULL,
    flagged_by INT NOT NULL,
    reason VARCHAR(500) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    resolved BOOLEAN NOT NULL DEFAULT FALSE,
    INDEX (target_type, target_id),
    INDEX (resolved, created_at),
    FOREIGN KEY (flagged_by) REFERENCES users(id)
) ENGINE=InnoDB;

DELIMITER $$
CREATE TRIGGER users_init_stats AFTER INSERT ON users
FOR EACH ROW
BEGIN
    IF NEW.user_type = 'learner' THEN
        INSERT INTO learner_stats (learner_id) VALUES (NEW.id);
    END IF;
END$$

CREATE TRIGGER xp_logs_apply AFTER INSERT ON xp_logs
FOR EACH ROW
BEGIN
    DECLARE candidate VARCHAR(24);
    DECLARE current_tier VARCHAR(24);
    DECLARE new_points INT;
    SELECT xp_points, evolution_tier INTO new_points, current_tier
      FROM learner_stats WHERE learner_id = NEW.learner_id FOR UPDATE;
    SET new_points = GREATEST(0, new_points + NEW.xp_awarded);
    SELECT tier_key INTO candidate FROM evolution_tiers
      WHERE min_xp <= new_points ORDER BY min_xp DESC LIMIT 1;
    IF candidate IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Missing base evolution tier';
    END IF;
    UPDATE learner_stats SET xp_points = new_points WHERE learner_id = NEW.learner_id;
    IF (SELECT min_xp FROM evolution_tiers WHERE tier_key = candidate) >
       (SELECT min_xp FROM evolution_tiers WHERE tier_key = current_tier) THEN
        UPDATE learner_stats SET evolution_tier = candidate, pending_level_up = TRUE
          WHERE learner_id = NEW.learner_id;
    END IF;
END$$
DELIMITER ;

START TRANSACTION;
INSERT INTO evolution_tiers VALUES
('Novice_Learner','Novice Learner',0,'tier-novice',0,0),
('Study_Buddy','Study Buddy',100,'tier-buddy',0,0),
('Peer_Tutor','Peer Tutor',300,'tier-tutor',1,0),
('Grand_Scholar','Grand Scholar',600,'tier-scholar',1,1);
COMMIT;
