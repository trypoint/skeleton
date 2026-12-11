CREATE TABLE IF NOT EXISTS rate_limits (
    bucket CHAR(64) PRIMARY KEY,
    `window` BIGINT NOT NULL,
    hits INT NOT NULL,
    INDEX rate_limit_window (`window`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin
