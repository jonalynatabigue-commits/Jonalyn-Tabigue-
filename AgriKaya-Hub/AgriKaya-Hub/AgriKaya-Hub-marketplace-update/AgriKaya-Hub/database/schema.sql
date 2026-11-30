
CREATE DATABASE IF NOT EXISTS agrikaya_db
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE agrikaya_db;

CREATE TABLE IF NOT EXISTS users (
    user_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(120) NOT NULL,
    mobile VARCHAR(30) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    category ENUM('Farmer', 'Buyer') NOT NULL,
    farm_location VARCHAR(255) DEFAULT NULL,
    business_name VARCHAR(150) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Shared farmer-to-buyer marketplace tables
CREATE TABLE IF NOT EXISTS crop_listings (
  listing_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  farmer_id INT UNSIGNED NOT NULL,
  crop_name VARCHAR(120) NOT NULL,
  quantity DECIMAL(12,2) NOT NULL,
  unit VARCHAR(20) NOT NULL DEFAULT 'kg',
  price_per_unit DECIMAL(12,2) NOT NULL,
  is_sold TINYINT(1) NOT NULL DEFAULT 0,
  buyer_name VARCHAR(120) DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_listing_farmer FOREIGN KEY (farmer_id) REFERENCES users(user_id) ON DELETE CASCADE,
  INDEX idx_listing_available (is_sold, created_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS purchase_inquiries (
  inquiry_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  listing_id BIGINT UNSIGNED NOT NULL,
  buyer_id INT UNSIGNED NOT NULL,
  farmer_id INT UNSIGNED NOT NULL,
  quantity DECIMAL(12,2) NOT NULL,
  message TEXT,
  status ENUM('Pending','Accepted','Declined','Completed') NOT NULL DEFAULT 'Pending',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_inquiry_listing FOREIGN KEY (listing_id) REFERENCES crop_listings(listing_id) ON DELETE CASCADE,
  CONSTRAINT fk_inquiry_buyer FOREIGN KEY (buyer_id) REFERENCES users(user_id) ON DELETE CASCADE,
  CONSTRAINT fk_inquiry_farmer FOREIGN KEY (farmer_id) REFERENCES users(user_id) ON DELETE CASCADE,
  INDEX idx_inquiry_buyer (buyer_id, created_at),
  INDEX idx_inquiry_farmer (farmer_id, created_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS buyer_ratings (
  rating_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  farmer_id INT UNSIGNED NOT NULL,
  buyer_id INT UNSIGNED DEFAULT NULL,
  buyer_name VARCHAR(120) NOT NULL,
  listing_id BIGINT UNSIGNED DEFAULT NULL,
  rating TINYINT UNSIGNED NOT NULL,
  comment VARCHAR(500) DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_rating_farmer FOREIGN KEY (farmer_id) REFERENCES users(user_id) ON DELETE CASCADE,
  CONSTRAINT fk_rating_buyer FOREIGN KEY (buyer_id) REFERENCES users(user_id) ON DELETE SET NULL,
  CONSTRAINT fk_rating_listing FOREIGN KEY (listing_id) REFERENCES crop_listings(listing_id) ON DELETE SET NULL,
  CHECK (rating BETWEEN 1 AND 5)
) ENGINE=InnoDB;
