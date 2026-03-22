CREATE DATABASE IF NOT EXISTS voteguard CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE voteguard;

CREATE TABLE IF NOT EXISTS voter_records (
  voter_id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  age INT NOT NULL,
  address VARCHAR(255) NOT NULL,
  city VARCHAR(100) NOT NULL,
  state VARCHAR(100) NOT NULL,
  gender VARCHAR(20) NOT NULL,
  full_id VARCHAR(30) NOT NULL,
  partial_id VARCHAR(30) NOT NULL,
  last_updated DATE NOT NULL,
  rfid_uid VARCHAR(32) NOT NULL UNIQUE,
  photo_url VARCHAR(255) DEFAULT NULL,
  is_verified TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_city_state_gender (city, state, gender),
  INDEX idx_last_updated (last_updated)
);

CREATE TABLE IF NOT EXISTS scan_logs (
  scan_id BIGINT AUTO_INCREMENT PRIMARY KEY,
  voter_id INT NULL,
  rfid_uid VARCHAR(32) NOT NULL,
  risk_score INT NOT NULL,
  risk_level VARCHAR(10) NOT NULL,
  risk_issues_json TEXT NOT NULL,
  already_verified TINYINT(1) NOT NULL DEFAULT 0,
  scanned_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_uid_time (rfid_uid, scanned_at),
  INDEX idx_risk_level (risk_level),
  CONSTRAINT fk_scan_voter FOREIGN KEY (voter_id) REFERENCES voter_records(voter_id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS candidates (
  candidate_id INT AUTO_INCREMENT PRIMARY KEY,
  candidate_name VARCHAR(120) NOT NULL,
  party_name VARCHAR(120) NOT NULL,
  symbol_name VARCHAR(80) NOT NULL,
  symbol_icon VARCHAR(80) DEFAULT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS votes (
  vote_id BIGINT AUTO_INCREMENT PRIMARY KEY,
  voter_id INT NOT NULL,
  candidate_id INT NOT NULL,
  voted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT uq_vote_voter UNIQUE (voter_id),
  CONSTRAINT fk_vote_voter FOREIGN KEY (voter_id) REFERENCES voter_records(voter_id) ON DELETE CASCADE,
  CONSTRAINT fk_vote_candidate FOREIGN KEY (candidate_id) REFERENCES candidates(candidate_id) ON DELETE RESTRICT
);

INSERT INTO voter_records
(name, age, address, city, state, gender, full_id, partial_id, last_updated, rfid_uid, photo_url, is_verified)
VALUES
('Anita Raj', 29, '14, Lake Road', 'Chennai', 'Tamil Nadu', 'Female', '678912341234', 'XXXXXXXX1234', '2023-07-19', 'A1B2C3D4', 'https://images.unsplash.com/photo-1544005313-94ddf0286df2?w=300&q=80', 1),
('Raghav Menon', 45, '22, Green Park', 'Bengaluru', 'Karnataka', 'Male', '778912341234', 'XXXXXXXX1234', '2009-05-10', 'AB12CD34', 'https://images.unsplash.com/photo-1500648767791-00dcc994a43e?w=300&q=80', 1),
('Meera Nair', 17, '9, River View', 'Kochi', 'Kerala', 'Female', '998812341234', 'XXXXXXXX1234', '2017-08-01', 'C0FFEE12', 'https://images.unsplash.com/photo-1488426862026-3ee34a7d66df?w=300&q=80', 0),
('Raghava Menen', 45, '22, Green Park', 'Bengaluru', 'Karnataka', 'Male', '778912341234', 'XXXXXXXX1234', '2024-01-02', 'DADAFACE', 'https://images.unsplash.com/photo-1568602471122-7832951cc4c5?w=300&q=80', 0)
ON DUPLICATE KEY UPDATE name = VALUES(name);

INSERT INTO candidates
(candidate_name, party_name, symbol_name, symbol_icon)
VALUES
('Arun Prakash', 'National Progress Party', 'Lotus', 'bi-flower1'),
('Meena Krishnan', 'People Unity Front', 'Hand', 'bi-hand-index-thumb'),
('Ravi Kumar', 'Democratic Reform League', 'Bicycle', 'bi-bicycle'),
('Sahana Devi', 'Green India Movement', 'Leaf', 'bi-tree')
ON DUPLICATE KEY UPDATE candidate_name = VALUES(candidate_name);
