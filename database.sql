-- DTech Peer Learning local development fixture. Import into an empty database.
CREATE DATABASE IF NOT EXISTS dtech_peerlearn CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE dtech_peerlearn;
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

INSERT INTO users (id, username, password_hash, full_name, user_type, lrn, grade_level) VALUES
(1, 'admin', '$2y$12$F/xngU2kpmpNo0359f7kp.12nhZmFKiD4azZ/JQ1BTuOwW1x2CUqK', 'Vela Danori', 'admin', NULL, NULL),
(2, 'teacher', '$2y$12$rgytlgbbS4emX1ahJ/Mt4.7Lahh/3RI9lcrtaA9Bs.txDklwfYUae', 'Tavi Mirasen', 'teacher', NULL, NULL),
(3, 'teacher2', '$2y$12$tB6g5RzQJiFfBiib.4PAWOHFyCiy3YTF9JPo2KeP0jrETz07bouzy', 'Luma Virelo', 'teacher', NULL, NULL),
(4, '990000000001', '$2y$12$Q8a4GM6IobI9KcWYctWYYO0dReg8I7FVAypz8Y3fC7ekUC5JDoHDO', 'Pia Nelori', 'learner', '990000000001', 7),
(5, '990000000002', '$2y$12$V6qvGMZUl7PsmSUkpygwbeEarL2Nvx.VDF5kV4znRTJpOLFhHicvu', 'Timo Velari', 'learner', '990000000002', 8),
(6, '990000000003', '$2y$12$KOeO/kQVR6vQy9H9uGuC4u0xx7X25loGiFizyT6i39GTIXPzEGUQS', 'Kira Solven', 'learner', '990000000003', 9),
(7, '990000000004', '$2y$12$zJPhOEePNgsZ2Rg6TKq9C.YvKxsQJ3jJD82ZPTobnZyNqcivHMFqK', 'Ravi Malino', 'learner', '990000000004', 10),
(8, '990000000005', '$2y$12$j7ULrw/7Ax7N09Sv6cPtY.CApVc9iCYe4BOysawT7umRWMBWW/CGW', 'Sela Vantor', 'learner', '990000000005', 11),
(9, '990000000006', '$2y$12$iXHSlZTBKUFgyQx8L3kvIu7A3U7GuVAK5yCwNRBLYASdDT7B9/bg2', 'Niko Talumi', 'learner', '990000000006', 12),
(10, '990000000007', '$2y$12$jhbfjCX.JPawtVsBraYqWeDW60pduiEUGjWp8CUu4r86C1EwQD00C', 'Ari Virel', 'learner', '990000000007', 11),
(11, '990000000008', '$2y$12$udp.vB.Opkl7./iT1DXLg.hlVSYqtnM5jQ/jY88aeEPupLl93FCY6', 'Mira Lantoi', 'learner', '990000000008', 12);

INSERT INTO teacher_subjects (teacher_id, subject_tag) VALUES
(2, 'Mathematics'),
(2, 'Science'),
(3, 'Event Driven Programming'),
(3, 'Computer Programming (OOP)');

INSERT INTO questions (q_id, learner_id, subject_tag, grade_level, title, body) VALUES
(1, 4, 'Mathematics', 7, 'How do I check a ratio?', 'Our class mixed two cups of dye with six cups of water. How do I simplify that ratio?'),
(2, 5, 'Science', 8, 'Why does a cold glass get wet?', 'Water appears outside my glass. Where does it come from?'),
(3, 6, 'Mathematics', 9, 'How do I isolate x?', 'I have 3x + 4 = 19. Which operation comes first?'),
(4, 7, 'Science', 10, 'How can I compare seed growth fairly?', 'We want to test sunlight using two trays of seeds. What stays the same?'),
(5, 8, 'Event Driven Programming', 11, 'When does a click handler run?', 'Does registering a callback run it immediately?'),
(6, 9, 'Computer Programming (OOP)', 12, 'Can objects share a class but keep different values?', 'Two game characters need their own health values. How should I model them?'),
(7, 4, 'Mathematics', 9, 'Which average resists an outlier?', 'One very large value changes our results. Should I use the mean or median?'),
(8, 5, 'Science', 10, 'What does the slope on a distance graph mean?', 'My graph plots distance traveled against time. How can I interpret the slope?'),
(9, 6, 'Event Driven Programming', 11, 'Why does one tap update my counter twice?', 'My setup runs whenever the panel opens. Where should I look?'),
(10, 7, 'Computer Programming (OOP)', 12, 'Why use a private balance field?', 'What advantage does a deposit method have over direct access?'),
(11, 10, 'English', 8, 'How do I support a claim in a paragraph?', 'My draft has a topic sentence. What should follow it?'),
(12, 11, 'Filipino', 7, 'Paano pipili ng pamagat para sa buod?', 'Ano ang dapat kong hanapin sa teksto bago gumawa ng pamagat?');

INSERT INTO answers (ans_id, q_id, learner_id, body, is_teacher_verified) VALUES
(1, 1, 11, 'Divide both quantities by two to get one cup of dye for every three cups of water.', 1),
(2, 1, 10, 'Try drawing two equal groups. Each contains one cup of dye and three cups of water.', 1),
(3, 2, 11, 'Water vapor in the air cools on contact and condenses into droplets.', 1),
(4, 2, 10, 'Dry the surface and watch droplets form again while the glass stays cold.', 1),
(5, 3, 11, 'Subtract four from both sides, then divide by three to get five.', 1),
(6, 3, 10, 'Check by substituting five. Three times five plus four equals nineteen.', 1),
(7, 4, 11, 'Keep water, seed type, soil and temperature alike while varying light.', 1),
(8, 4, 10, 'Measure both trays at the same time each day and record height changes.', 1),
(9, 5, 11, 'Registration tells the program which function to call when a click occurs.', 1),
(10, 5, 10, 'Log once during setup and once inside the handler, then click and compare.', 1),
(11, 6, 11, 'Give each instance its own health field and initialize it in the constructor.', 1),
(12, 6, 9, 'Create two characters, damage one, and inspect the health of the other.', 1),
(13, 7, 11, 'Sort the values and use the median to describe the middle observation.', 1),
(14, 7, 9, 'Compare the mean and median before and after adding the large value.', 1),
(15, 8, 11, 'Distance change divided by elapsed time gives average speed over an interval.', 1),
(16, 8, 8, 'Pick two points and keep the distance and time units in your answer.', 0),
(17, 9, 11, 'Check whether setup attaches another listener each time the panel opens.', 1),
(18, 9, 8, 'Register once or remove the existing handler when closing the panel.', 0),
(19, 10, 11, 'The method can validate an amount before changing the private balance.', 1),
(20, 10, 8, 'Put the rule in one method so all callers apply the same check.', 0),
(21, 11, 4, 'Add a specific example and explain how it supports your claim.', 0),
(22, 11, 5, 'Read the paragraph aloud and check whether each detail supports its topic.', 0),
(23, 12, 4, 'Tukuyin ang pangunahing ideya at pumili ng maikling pamagat na tumutugma rito.', 0),
(24, 12, 5, 'Basahin muli ang buod at tingnan kung sakop ng pamagat ang mahahalagang detalye.', 0),
(25, 1, 6, 'Check the ratio by doubling both parts of 1 to 3. That gives the original 2 to 6.', 0);

INSERT INTO answer_votes (ans_id, voter_id) VALUES
(1, 6),
(1, 7),
(3, 4),
(3, 6),
(3, 7),
(5, 4),
(5, 7),
(7, 4),
(7, 6),
(9, 4),
(9, 6),
(9, 7),
(11, 4),
(11, 6),
(11, 7),
(13, 6),
(13, 7),
(15, 4),
(15, 6),
(15, 7),
(17, 4),
(17, 7),
(19, 4),
(19, 6),
(21, 6),
(21, 7),
(23, 6),
(23, 7),
(25, 7);

UPDATE answers SET verification_xp=50 WHERE is_teacher_verified=1;
UPDATE answers a SET upvotes = (SELECT COUNT(*) FROM answer_votes v WHERE v.ans_id = a.ans_id);
UPDATE learner_stats s SET verified_answers_count =
    (SELECT COUNT(*) FROM answers a WHERE a.learner_id = s.learner_id AND a.is_teacher_verified = 1);

INSERT INTO xp_logs (learner_id, action_type, xp_awarded)
    SELECT learner_id, 'question_posted', 5 FROM questions ORDER BY q_id;
INSERT INTO xp_logs (learner_id, action_type, xp_awarded)
    SELECT learner_id, 'answer_posted', 10 FROM answers ORDER BY ans_id;
INSERT INTO xp_logs (learner_id, action_type, xp_awarded)
    SELECT a.learner_id, 'answer_upvoted', 5 FROM answer_votes v
    JOIN answers a ON a.ans_id = v.ans_id ORDER BY v.ans_id, v.voter_id;
INSERT INTO xp_logs (learner_id, action_type, xp_awarded)
    SELECT learner_id, 'teacher_verified', 50 FROM answers WHERE is_teacher_verified = 1 ORDER BY ans_id;

INSERT INTO post_flags (target_type, target_id, flagged_by, reason)
VALUES ('answer', 25, 10, 'This appears to repeat the first solution. Could a teacher review it?');
UPDATE learner_stats SET pending_level_up = FALSE;
COMMIT;
