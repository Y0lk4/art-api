CREATE TABLE IF NOT EXISTS ws_rate_limits (
    limit_key VARCHAR(255) NOT NULL,
    window_start INT UNSIGNED NOT NULL,
    request_count INT UNSIGNED NOT NULL,
    PRIMARY KEY (limit_key, window_start),
    KEY ws_rate_limits_window_start (window_start)
) ENGINE=InnoDB;
