-- Run on the Stage 1 development fixture after import.
USE dtech_peerlearn;
DELIMITER $$
CREATE PROCEDURE check_evolution_fixture()
BEGIN
    DECLARE test_id INT;
    DECLARE i INT DEFAULT 1;
    DECLARE points INT;
    DECLARE expected_key VARCHAR(24);
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;
    START TRANSACTION;
    IF (SELECT COUNT(DISTINCT evolution_tier) FROM learner_stats) <> 4 OR EXISTS (
        SELECT 1 FROM learner_stats s WHERE s.xp_points <> COALESCE((
            SELECT SUM(x.xp_awarded) FROM xp_logs x WHERE x.learner_id = s.learner_id), 0)
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Seed ranks or XP totals failed';
    END IF;

    INSERT INTO users (username, password_hash, full_name, user_type, lrn, grade_level)
    VALUES ('990999999999','disabled test account','Trigger Fixture','learner','990999999999',7);
    SET test_id = LAST_INSERT_ID();
    WHILE i <= 8 DO
        SET points = ELT(i, 99,100,299,300,599,600,550,0);
        INSERT INTO xp_logs (learner_id, action_type, xp_awarded)
        VALUES (test_id,'trigger_test',ELT(i,99,1,199,1,299,1,-50,-1000));
        SET expected_key = ELT(i,'Novice_Learner','Study_Buddy','Study_Buddy','Peer_Tutor',
                                 'Peer_Tutor','Grand_Scholar','Grand_Scholar','Grand_Scholar');
        IF NOT EXISTS (SELECT 1 FROM learner_stats WHERE learner_id = test_id
                       AND evolution_tier = expected_key AND xp_points = points) THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Boundary or high-water mark failed';
        END IF;
        SET i = i + 1;
    END WHILE;

    UPDATE evolution_tiers SET min_xp = 110 WHERE tier_key = 'Study_Buddy';
    INSERT INTO users (username,password_hash,full_name,user_type,lrn,grade_level)
    VALUES ('990999999998','disabled test account','Threshold Fixture','learner','990999999998',7);
    SET test_id = LAST_INSERT_ID();
    INSERT INTO xp_logs (learner_id, action_type, xp_awarded) VALUES (test_id,'trigger_test',109);
    IF NOT EXISTS (SELECT 1 FROM learner_stats WHERE learner_id=test_id AND evolution_tier='Novice_Learner') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Premature promotion after threshold edit';
    END IF;
    INSERT INTO xp_logs (learner_id, action_type, xp_awarded) VALUES (test_id,'trigger_test',1);
    IF NOT EXISTS (SELECT 1 FROM learner_stats WHERE learner_id=test_id AND evolution_tier='Study_Buddy') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Edited threshold ignored';
    END IF;
    ROLLBACK;
    SELECT 'PASS: seed totals, four ranks, promotion boundaries, reversals, floor and edited threshold' AS result;
END$$
DELIMITER ;
CALL check_evolution_fixture();
DROP PROCEDURE check_evolution_fixture;
