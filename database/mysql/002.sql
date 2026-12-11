CREATE TABLE IF NOT EXISTS api_tokens (
    digest CHAR(64) PRIMARY KEY,
    owner VARCHAR(64) NOT NULL,
    scope ENUM('read', 'write') NOT NULL,
    expires BIGINT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin
