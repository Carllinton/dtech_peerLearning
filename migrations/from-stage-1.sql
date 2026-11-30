-- Run once ONLY on a Stage 1 or Stage 2 database. Fresh installs already have these columns.
USE dtech_peerlearn;
ALTER TABLE answers ADD COLUMN verification_xp INT NOT NULL DEFAULT 0;
ALTER TABLE answer_votes ADD COLUMN awarded_xp INT NOT NULL DEFAULT 5;
UPDATE answers SET verification_xp=50 WHERE is_teacher_verified=1;
