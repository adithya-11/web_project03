-- Winter Workshop schema. Handwritten; apply with the Codd MySQL CLI:
--   mysql -h "$PUZZLE_DB_HOST" -u "$PUZZLE_DB_USER" -p "$PUZZLE_DB_NAME" < database/schema.sql
-- Re-running this file drops and recreates every table (development data is lost).
SET FOREIGN_KEY_CHECKS=0;
DROP TABLE IF EXISTS collaboration_members, challenges, friendships, story_progress, magic_ledger,
 gift_shares, gifts, achievements, skill_history, analytics_events, leaderboard_results,
 move_events, game_sessions, puzzles, preferences, profiles, auth_credentials, users;
SET FOREIGN_KEY_CHECKS=1;
SET default_storage_engine=InnoDB;
CREATE TABLE users (
 id BIGINT AUTO_INCREMENT PRIMARY KEY,
 username VARCHAR(32) UNIQUE NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE auth_credentials (
 user_id BIGINT PRIMARY KEY, FOREIGN KEY(user_id) REFERENCES users(id),
 password_hash VARCHAR(255) NOT NULL
);
CREATE TABLE profiles (
 user_id BIGINT PRIMARY KEY, FOREIGN KEY(user_id) REFERENCES users(id),
 display_name VARCHAR(50) NOT NULL,
 private_profile BOOLEAN DEFAULT TRUE
);
CREATE TABLE preferences (
 user_id BIGINT PRIMARY KEY, FOREIGN KEY(user_id) REFERENCES users(id),
 settings JSON NOT NULL
);
CREATE TABLE puzzles (
 id BIGINT AUTO_INCREMENT PRIMARY KEY,
 size INT NOT NULL,
 mode VARCHAR(16) NOT NULL,
 difficulty VARCHAR(12) NOT NULL,
 seed INT NOT NULL,
 initial_board JSON NOT NULL,
 solution JSON NOT NULL,
 distance INT NOT NULL
);
CREATE TABLE game_sessions (
 id BIGINT AUTO_INCREMENT PRIMARY KEY,
 user_id BIGINT NOT NULL,
 puzzle_id BIGINT NOT NULL,
 board JSON NOT NULL,
 revision INT DEFAULT 0,
 moves INT DEFAULT 0,
 hints INT DEFAULT 0,
 previews INT DEFAULT 0,
 spent INT DEFAULT 0,
 status ENUM('active','abandoned','completed') DEFAULT 'active',
 kind ENUM('practice','story','challenge','collab') NOT NULL DEFAULT 'practice',
 adaptive BOOLEAN NOT NULL DEFAULT FALSE,
 chapter VARCHAR(16) NULL,
 reason VARCHAR(255) NULL,
 created_at DATETIME(3) DEFAULT CURRENT_TIMESTAMP(3),
 started_at DATETIME(3),
 ended_at DATETIME(3),
 FOREIGN KEY(user_id) REFERENCES users(id),
 FOREIGN KEY(puzzle_id) REFERENCES puzzles(id),
 INDEX(user_id,status,ended_at),
 INDEX(status,ended_at)
);
CREATE TABLE move_events (
 run_id BIGINT NOT NULL,
 action_id VARCHAR(64) NOT NULL,
 revision INT NOT NULL,
 action VARCHAR(24) NOT NULL,
 tile INT,
 user_id BIGINT NULL,
 created_at DATETIME(3) DEFAULT CURRENT_TIMESTAMP(3),
 PRIMARY KEY(run_id,action_id),
 UNIQUE(run_id,revision),
 FOREIGN KEY(run_id) REFERENCES game_sessions(id)
);
CREATE TABLE leaderboard_results (
 run_id BIGINT PRIMARY KEY,
 user_id BIGINT NOT NULL,
 mode VARCHAR(16) NOT NULL, size INT NOT NULL, difficulty VARCHAR(12) NOT NULL, assisted BOOLEAN NOT NULL,
 moves INT NOT NULL, elapsed_ms BIGINT NOT NULL, completed_at DATETIME(3) NOT NULL,
 saved_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 INDEX(mode,size,difficulty,assisted,moves,elapsed_ms,completed_at),
 INDEX(user_id),
 FOREIGN KEY(run_id) REFERENCES game_sessions(id),
 FOREIGN KEY(user_id) REFERENCES users(id),
 CHECK(moves>0 AND elapsed_ms>=0)
);
CREATE TABLE analytics_events (
 id BIGINT AUTO_INCREMENT PRIMARY KEY, user_id BIGINT, event_type VARCHAR(32),
 payload JSON, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 INDEX(event_type,created_at), INDEX(user_id,event_type),
 FOREIGN KEY(user_id) REFERENCES users(id)
);
CREATE TABLE skill_history (
 run_id BIGINT PRIMARY KEY,
 user_id BIGINT NOT NULL,
 size INT NOT NULL,
 difficulty VARCHAR(12) NOT NULL,
 seconds DOUBLE NOT NULL,
 moves INT NOT NULL,
 assists INT NOT NULL,
 effort DOUBLE NOT NULL,
 par_version VARCHAR(8) NOT NULL,
 inputs JSON NOT NULL,
 estimate DOUBLE NULL,
 recommendation VARCHAR(12) NOT NULL,
 reason VARCHAR(255) NOT NULL,
 created_at DATETIME(3) DEFAULT CURRENT_TIMESTAMP(3),
 INDEX(user_id,size,created_at),
 FOREIGN KEY(run_id) REFERENCES game_sessions(id),
 FOREIGN KEY(user_id) REFERENCES users(id)
);
CREATE TABLE achievements (
 user_id BIGINT NOT NULL, badge VARCHAR(40) NOT NULL, run_id BIGINT NULL,
 earned_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY(user_id,badge), FOREIGN KEY(user_id) REFERENCES users(id),
 FOREIGN KEY(run_id) REFERENCES game_sessions(id)
);
CREATE TABLE gifts (
 id BIGINT AUTO_INCREMENT PRIMARY KEY, user_id BIGINT NOT NULL, badge VARCHAR(40) NOT NULL,
 private_gift BOOLEAN NOT NULL DEFAULT TRUE,
 UNIQUE(user_id,badge), FOREIGN KEY(user_id,badge) REFERENCES achievements(user_id,badge)
);
CREATE TABLE gift_shares (
 gift_id BIGINT NOT NULL, recipient BIGINT NOT NULL, shared_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY(gift_id,recipient), INDEX(recipient),
 FOREIGN KEY(gift_id) REFERENCES gifts(id), FOREIGN KEY(recipient) REFERENCES users(id)
);
CREATE TABLE magic_ledger (
 run_id BIGINT, action_id VARCHAR(64), user_id BIGINT NOT NULL, amount INT NOT NULL,
 PRIMARY KEY(run_id,action_id), INDEX(user_id),
 FOREIGN KEY(run_id) REFERENCES game_sessions(id), FOREIGN KEY(user_id) REFERENCES users(id)
);
CREATE TABLE story_progress (
 user_id BIGINT PRIMARY KEY,
 chapter ENUM('opener','choice','pass','depot','ending') NOT NULL DEFAULT 'opener',
 branch ENUM('pass','depot') NULL,
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 FOREIGN KEY(user_id) REFERENCES users(id),
 CHECK((chapter IN ('opener','choice') AND branch IS NULL) OR (chapter IN ('pass','depot','ending') AND branch IS NOT NULL))
);
CREATE TABLE friendships (
 sender BIGINT NOT NULL, recipient BIGINT NOT NULL,
 status ENUM('pending','accepted') NOT NULL DEFAULT 'pending',
 pair_low BIGINT AS (LEAST(sender,recipient)) STORED,
 pair_high BIGINT AS (GREATEST(sender,recipient)) STORED,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, responded_at TIMESTAMP NULL,
 PRIMARY KEY(sender,recipient), UNIQUE(pair_low,pair_high), INDEX(recipient,status),
 FOREIGN KEY(sender) REFERENCES users(id), FOREIGN KEY(recipient) REFERENCES users(id),
 CHECK(sender<>recipient)
);
CREATE TABLE challenges (
 id BIGINT AUTO_INCREMENT PRIMARY KEY, sender BIGINT NOT NULL, recipient BIGINT NOT NULL,
 puzzle_id BIGINT NOT NULL, source_run BIGINT NOT NULL, run_id BIGINT NULL,
 status ENUM('pending','accepted','declined') NOT NULL DEFAULT 'pending',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 UNIQUE(sender,recipient,puzzle_id), INDEX(recipient,status),
 FOREIGN KEY(sender) REFERENCES users(id), FOREIGN KEY(recipient) REFERENCES users(id),
 FOREIGN KEY(puzzle_id) REFERENCES puzzles(id), FOREIGN KEY(source_run) REFERENCES game_sessions(id),
 FOREIGN KEY(run_id) REFERENCES game_sessions(id),
 CHECK(sender<>recipient)
);
CREATE TABLE collaboration_members (
 run_id BIGINT NOT NULL, user_id BIGINT NOT NULL, joined_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY(run_id,user_id), INDEX(user_id),
 FOREIGN KEY(run_id) REFERENCES game_sessions(id), FOREIGN KEY(user_id) REFERENCES users(id)
);
