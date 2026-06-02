CREATE TABLE IF NOT EXISTS coin_categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    slug VARCHAR(80) NOT NULL UNIQUE,
    name VARCHAR(80) NOT NULL UNIQUE,
    icon VARCHAR(12) NOT NULL DEFAULT 'CN',
    description VARCHAR(255) NOT NULL DEFAULT '',
    source_file VARCHAR(120) DEFAULT NULL,
    sort_order INT NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS coins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT NOT NULL,
    name VARCHAR(180) NOT NULL,
    period VARCHAR(180) NOT NULL DEFAULT '',
    country VARCHAR(180) NOT NULL DEFAULT '',
    origin VARCHAR(180) NOT NULL DEFAULT '',
    material VARCHAR(120) NOT NULL DEFAULT '',
    year_label VARCHAR(80) NOT NULL DEFAULT '',
    estimated_value VARCHAR(120) NOT NULL DEFAULT '',
    description TEXT,
    significance TEXT,
    image VARCHAR(255) NOT NULL DEFAULT '',
    image_source VARCHAR(255) NOT NULL DEFAULT '',
    image_license VARCHAR(120) NOT NULL DEFAULT '',
    image_attribution VARCHAR(255) NOT NULL DEFAULT '',
    image_verified TINYINT(1) NOT NULL DEFAULT 0,
    source_name VARCHAR(180) NOT NULL DEFAULT '',
    source_url VARCHAR(255) NOT NULL DEFAULT '',
    source_ref_id VARCHAR(120) NOT NULL DEFAULT '',
    data_quality ENUM('verified','community','draft') NOT NULL DEFAULT 'community',
    uniqueness_hash CHAR(40) NOT NULL DEFAULT '',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_category_id (category_id),
    INDEX idx_name (name),
    INDEX idx_country (country),
    INDEX idx_year_label (year_label),
    UNIQUE KEY uniq_coins_fingerprint (uniqueness_hash),
    CONSTRAINT fk_coins_category FOREIGN KEY (category_id) REFERENCES coin_categories(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS coin_source_imports (
    id INT AUTO_INCREMENT PRIMARY KEY,
    source_file VARCHAR(120) NOT NULL UNIQUE,
    checksum CHAR(32) NOT NULL DEFAULT '',
    imported_rows INT NOT NULL DEFAULT 0,
    last_imported_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
