CREATE DATABASE IF NOT EXISTS courtside_ph CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE courtside_ph;

DROP TABLE IF EXISTS court_slots, registration_guests, open_play_registrations,
  open_play_sessions, blocked_periods, bookings, courts, venues, user_sports, sports, users;

CREATE TABLE users (
  user_id       INT AUTO_INCREMENT PRIMARY KEY,
  full_name     VARCHAR(100) NOT NULL,
  email         VARCHAR(150) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role          ENUM('player','manager') NOT NULL DEFAULT 'player',
  skill_level   ENUM('Beginner','Novice','Intermediate','Advanced','Pro') NOT NULL DEFAULT 'Beginner',
  avatar        VARCHAR(255) NULL,
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE sports (
  sport_id INT AUTO_INCREMENT PRIMARY KEY,
  name     VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE user_sports (
  user_id  INT NOT NULL,
  sport_id INT NOT NULL,
  PRIMARY KEY (user_id, sport_id),
  FOREIGN KEY (user_id)  REFERENCES users(user_id)   ON DELETE CASCADE,
  FOREIGN KEY (sport_id) REFERENCES sports(sport_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE venues (
  venue_id    INT AUTO_INCREMENT PRIMARY KEY,
  owner_id    INT NOT NULL,
  name        VARCHAR(100) NOT NULL,
  city        VARCHAR(80)  NOT NULL,
  address     VARCHAR(200) NOT NULL,
  description TEXT NULL,
  open_hour   TINYINT NOT NULL DEFAULT 6,
  close_hour  TINYINT NOT NULL DEFAULT 22,
  CHECK (open_hour >= 0 AND close_hour <= 24 AND open_hour < close_hour),
  FOREIGN KEY (owner_id) REFERENCES users(user_id) ON DELETE CASCADE,
  INDEX (city), INDEX (name)
) ENGINE=InnoDB;

CREATE TABLE courts (
  court_id    INT AUTO_INCREMENT PRIMARY KEY,
  venue_id    INT NOT NULL,
  name        VARCHAR(60) NOT NULL,
  court_type  ENUM('Indoor','Outdoor','Covered') NOT NULL DEFAULT 'Indoor',
  hourly_rate DECIMAL(8,2) NOT NULL,
  is_active   TINYINT(1) NOT NULL DEFAULT 1,
  UNIQUE (venue_id, name),
  FOREIGN KEY (venue_id) REFERENCES venues(venue_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE bookings (
  booking_id     INT AUTO_INCREMENT PRIMARY KEY,
  reference_code VARCHAR(20) NOT NULL UNIQUE,
  user_id        INT NOT NULL,
  court_id       INT NOT NULL,
  booking_date   DATE NOT NULL,
  start_hour     TINYINT NOT NULL,
  end_hour       TINYINT NOT NULL,
  total_amount   DECIMAL(10,2) NOT NULL,
  status         ENUM('confirmed','cancelled') NOT NULL DEFAULT 'confirmed',
  created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id)  REFERENCES users(user_id),
  FOREIGN KEY (court_id) REFERENCES courts(court_id),
  INDEX (user_id, booking_date)
) ENGINE=InnoDB;

CREATE TABLE open_play_sessions (
  session_id   INT AUTO_INCREMENT PRIMARY KEY,
  court_id     INT NOT NULL,
  title        VARCHAR(100) NOT NULL,
  description  TEXT NULL,
  skill_level  ENUM('All Levels','Beginner','Novice','Intermediate','Advanced','Pro') NOT NULL DEFAULT 'All Levels',
  session_date DATE NOT NULL,
  start_hour   TINYINT NOT NULL,
  end_hour     TINYINT NOT NULL,
  max_slots    INT NOT NULL,
  fee_per_slot DECIMAL(8,2) NOT NULL,
  status       ENUM('scheduled','cancelled') NOT NULL DEFAULT 'scheduled',
  FOREIGN KEY (court_id) REFERENCES courts(court_id),
  INDEX (session_date)
) ENGINE=InnoDB;

CREATE TABLE open_play_registrations (
  registration_id INT AUTO_INCREMENT PRIMARY KEY,
  reference_code  VARCHAR(20) NOT NULL UNIQUE,
  session_id      INT NOT NULL,
  user_id         INT NOT NULL,
  slots_reserved  INT NOT NULL,
  total_amount    DECIMAL(10,2) NOT NULL,
  status          ENUM('joined','left','cancelled') NOT NULL DEFAULT 'joined',
  created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (session_id) REFERENCES open_play_sessions(session_id) ON DELETE CASCADE,
  FOREIGN KEY (user_id)    REFERENCES users(user_id),
  INDEX (session_id, status)
) ENGINE=InnoDB;

CREATE TABLE registration_guests (
  guest_id        INT AUTO_INCREMENT PRIMARY KEY,
  registration_id INT NOT NULL,
  guest_name      VARCHAR(100) NOT NULL,
  FOREIGN KEY (registration_id) REFERENCES open_play_registrations(registration_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE blocked_periods (
  block_id   INT AUTO_INCREMENT PRIMARY KEY,
  court_id   INT NOT NULL,
  block_date DATE NOT NULL,
  start_hour TINYINT NOT NULL,
  end_hour   TINYINT NOT NULL,
  reason     ENUM('Maintenance','Holiday','Private Event','Other') NOT NULL,
  note       VARCHAR(200) NULL,
  FOREIGN KEY (court_id) REFERENCES courts(court_id) ON DELETE CASCADE
) ENGINE=InnoDB;


CREATE TABLE court_slots (
  court_id   INT NOT NULL,
  slot_date  DATE NOT NULL,
  slot_hour  TINYINT NOT NULL,
  booking_id INT NULL,
  session_id INT NULL,
  block_id   INT NULL,
  PRIMARY KEY (court_id, slot_date, slot_hour),
  FOREIGN KEY (court_id)   REFERENCES courts(court_id) ON DELETE CASCADE,
  FOREIGN KEY (booking_id) REFERENCES bookings(booking_id) ON DELETE CASCADE,
  FOREIGN KEY (session_id) REFERENCES open_play_sessions(session_id) ON DELETE CASCADE,
  FOREIGN KEY (block_id)   REFERENCES blocked_periods(block_id) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT INTO sports (name) VALUES ('Pickleball'),('Tennis'),('Badminton'),('Table Tennis'),('Padel');
INSERT INTO users (full_name,email,password_hash,role,skill_level) VALUES
 ('Maria Santos','manager@courtside.test','$2y$10$g8SjWd.icBiaM4aCyFxclOgqeM19TrGZr0GrehSscCVxyV3R/nbEG','manager','Advanced'),
 ('Juan Dela Cruz','player@courtside.test','$2y$10$g8SjWd.icBiaM4aCyFxclOgqeM19TrGZr0GrehSscCVxyV3R/nbEG','player','Beginner');
INSERT INTO user_sports VALUES (2,1),(2,3);
INSERT INTO venues (owner_id,name,city,address,description,open_hour,close_hour) VALUES
 (1,'Dink Central','Quezon City','12 Sample Avenue','Indoor courts with parking and paddle rental.',6,22),
 (1,'Baseline Pickle Park','Makati','45 Demo Street','Covered courts near the business district.',7,23);
INSERT INTO courts (venue_id,name,court_type,hourly_rate) VALUES
 (1,'Court 1','Indoor',400),(1,'Court 2','Indoor',400),(2,'Court A','Covered',500),(2,'Court B','Outdoor',350);
INSERT INTO open_play_sessions (court_id,title,description,skill_level,session_date,start_hour,end_hour,max_slots,fee_per_slot) VALUES
 (1,'Beginner Social','Friendly games, rotation every 15 minutes.','Beginner',CURDATE() + INTERVAL 2 DAY,18,20,8,150),
 (3,'Weekend Open Play','All players welcome.','All Levels',CURDATE() + INTERVAL 4 DAY,8,11,12,200);
INSERT INTO court_slots (court_id,slot_date,slot_hour,session_id) VALUES
 (1,CURDATE() + INTERVAL 2 DAY,18,1),(1,CURDATE() + INTERVAL 2 DAY,19,1),
 (3,CURDATE() + INTERVAL 4 DAY,8,2),(3,CURDATE() + INTERVAL 4 DAY,9,2),(3,CURDATE() + INTERVAL 4 DAY,10,2);
