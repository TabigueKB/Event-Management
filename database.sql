-- ==========================================================
-- Events Registration System - Database Schema
-- Import this file in phpMyAdmin (XAMPP) before running the app.
-- ==========================================================

CREATE DATABASE IF NOT EXISTS events_registration_db;
USE events_registration_db;

-- ----------------------------------------------------------
-- Events Table
-- ----------------------------------------------------------
CREATE TABLE IF NOT EXISTS events (
    evCode      INT AUTO_INCREMENT PRIMARY KEY,   -- Event's Code
    evName      VARCHAR(150) NOT NULL,            -- Event's Name
    evDate      DATE NOT NULL,                    -- Event's Date
    evVenue     VARCHAR(150) NOT NULL,             -- Event's Venue
    evRFee      DECIMAL(10,2) NOT NULL             -- Event's Registration Fee
);

-- ----------------------------------------------------------
-- Participants Table
-- ----------------------------------------------------------
CREATE TABLE IF NOT EXISTS participants (
    partID      INT AUTO_INCREMENT PRIMARY KEY,   -- Participant's ID Number
    evCode      INT NOT NULL,                     -- Participant's Event Code (FK)
    partFName   VARCHAR(100) NOT NULL,            -- Participant's First Name
    partLName   VARCHAR(100) NOT NULL,            -- Participant's Last Name
    partDRate   DECIMAL(10,2) NOT NULL DEFAULT 0, -- Participant's Discount Rate (amount deducted)
    CONSTRAINT fk_part_event FOREIGN KEY (evCode)
        REFERENCES events(evCode) ON DELETE CASCADE
);

-- ----------------------------------------------------------
-- Registration Table
-- ----------------------------------------------------------
CREATE TABLE IF NOT EXISTS registration (
    regCode     INT AUTO_INCREMENT PRIMARY KEY,   -- Registration Code
    partID      INT NOT NULL,                     -- Participant's ID Number (FK)
    regDate     DATE NOT NULL,                    -- Registration Date
    regFPaid    DECIMAL(10,2) NOT NULL,            -- Registration Fee Paid (evRFee - partDRate)
    regPMode    ENUM('Card','Cash') NOT NULL,      -- Registration Payment Mode
    CONSTRAINT fk_reg_participant FOREIGN KEY (partID)
        REFERENCES participants(partID) ON DELETE CASCADE
);

-- ----------------------------------------------------------
-- Sample data (optional - safe to delete if you want to start empty)
-- ----------------------------------------------------------
INSERT INTO events (evName, evDate, evVenue, evRFee) VALUES
('Tech Innovators Summit', '2026-08-15', 'UC Main Gymnasium', 500.00),
('Cebu IT Bootcamp', '2026-09-02', 'UC LM Auditorium', 350.00);

INSERT INTO participants (evCode, partFName, partLName, partDRate) VALUES
(1, 'Juan', 'Dela Cruz', 50.00),
(1, 'Maria', 'Santos', 0.00),
(2, 'Pedro', 'Reyes', 25.00);

INSERT INTO registration (partID, regDate, regFPaid, regPMode) VALUES
(1, '2026-07-01', 450.00, 'Cash'),
(2, '2026-07-02', 500.00, 'Card'),
(3, '2026-07-03', 325.00, 'Cash');
