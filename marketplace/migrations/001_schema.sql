CREATE TABLE IF NOT EXISTS listing (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(160) NOT NULL,
    city VARCHAR(80) NOT NULL,
    price INT UNSIGNED NOT NULL COMMENT 'nightly price in cents'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS booking (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    listing_id INT UNSIGNED NOT NULL,
    guest VARCHAR(120) NOT NULL,
    date_from DATE NOT NULL,
    date_to DATE NOT NULL,
    amount INT UNSIGNED NOT NULL COMMENT 'total in cents',
    status VARCHAR(20) NOT NULL DEFAULT 'confirmed',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_booking_listing FOREIGN KEY (listing_id) REFERENCES listing (id),
    INDEX idx_booking_listing (listing_id, date_from)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
