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
 created_at DATETIME(3) DEFAULT CURRENT_TIMESTAMP(3),
 started_at DATETIME(3),
 ended_at DATETIME(3),
 FOREIGN KEY(user_id) REFERENCES users(id),
 FOREIGN KEY(puzzle_id) REFERENCES puzzles(id),
 INDEX(user_id,status,ended_at)
);
CREATE TABLE move_events (
 run_id BIGINT NOT NULL,
 action_id VARCHAR(64) NOT NULL,
 revision INT NOT NULL,
 action VARCHAR(24) NOT NULL,
 tile INT,
 created_at DATETIME(3) DEFAULT CURRENT_TIMESTAMP(3),
 PRIMARY KEY(run_id,action_id),
 UNIQUE(run_id,revision),
 FOREIGN KEY(run_id) REFERENCES game_sessions(id)
);
CREATE TABLE leaderboard_results (
 run_id BIGINT PRIMARY KEY,
 mode VARCHAR(16), size INT, difficulty VARCHAR(12), assisted BOOLEAN,
 moves INT, elapsed_ms BIGINT, completed_at DATETIME(3),
 INDEX(mode,size,difficulty,assisted,moves,elapsed_ms,completed_at),
 FOREIGN KEY(run_id) REFERENCES game_sessions(id)
);
CREATE TABLE analytics_events (
 id BIGINT AUTO_INCREMENT PRIMARY KEY, user_id BIGINT, event_type VARCHAR(32),
 payload JSON, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(user_id) REFERENCES users(id)
);
CREATE TABLE skill_history (
 run_id BIGINT PRIMARY KEY, inputs JSON, estimate DOUBLE, recommendation VARCHAR(12),
 reason VARCHAR(255), FOREIGN KEY(run_id) REFERENCES game_sessions(id)
);
CREATE TABLE achievements (
 user_id BIGINT, badge VARCHAR(40), earned_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY(user_id,badge), FOREIGN KEY(user_id) REFERENCES users(id)
);
CREATE TABLE gifts (
 id BIGINT AUTO_INCREMENT PRIMARY KEY, user_id BIGINT, badge VARCHAR(40), private_gift BOOLEAN DEFAULT TRUE,
 UNIQUE(user_id,badge), FOREIGN KEY(user_id,badge) REFERENCES achievements(user_id,badge)
);
CREATE TABLE gift_shares (
 gift_id BIGINT, recipient BIGINT, PRIMARY KEY(gift_id,recipient),
 FOREIGN KEY(gift_id) REFERENCES gifts(id), FOREIGN KEY(recipient) REFERENCES users(id)
);
CREATE TABLE magic_ledger (
 run_id BIGINT, action_id VARCHAR(64), user_id BIGINT NOT NULL, amount INT NOT NULL,
 PRIMARY KEY(run_id,action_id), INDEX(user_id),
 FOREIGN KEY(run_id) REFERENCES game_sessions(id), FOREIGN KEY(user_id) REFERENCES users(id)
);
CREATE TABLE story_progress (
 user_id BIGINT PRIMARY KEY, chapter VARCHAR(40), branch VARCHAR(40),
 FOREIGN KEY(user_id) REFERENCES users(id)
);
CREATE TABLE friendships (
 sender BIGINT, recipient BIGINT, status VARCHAR(16), PRIMARY KEY(sender,recipient),
 FOREIGN KEY(sender) REFERENCES users(id), FOREIGN KEY(recipient) REFERENCES users(id),
 CHECK(sender<>recipient)
);
CREATE TABLE challenges (
 id BIGINT AUTO_INCREMENT PRIMARY KEY, sender BIGINT, recipient BIGINT, puzzle_id BIGINT,
 status VARCHAR(16), FOREIGN KEY(sender) REFERENCES users(id),
 FOREIGN KEY(recipient) REFERENCES users(id), FOREIGN KEY(puzzle_id) REFERENCES puzzles(id)
);
CREATE TABLE collaboration_members (
 run_id BIGINT, user_id BIGINT, PRIMARY KEY(run_id,user_id),
 FOREIGN KEY(run_id) REFERENCES game_sessions(id), FOREIGN KEY(user_id) REFERENCES users(id)
);
