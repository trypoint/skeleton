CREATE TABLE IF NOT EXISTS recovery_tokens (
    digest CHAR(64) PRIMARY KEY,
    user_id CHAR(32) NOT NULL,
    purpose VARCHAR(32) NOT NULL,
    expires BIGINT NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX recovery_lookup (user_id, purpose)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin
