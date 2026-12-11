-- =============================================================================
-- Web-Based Digital Alumni Services Portal (DASP)
-- MySQL Database Schema - 8 Main Entities (Proposal Section 7.3 & ER Diagram)
-- Wolkite University | College of Computing and Informatics
-- =============================================================================

CREATE DATABASE IF NOT EXISTS `dasp_db`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `dasp_db`;

-- -----------------------------------------------------------------------------
-- 1. Approved Graduate Record Reference
-- Attributes (Sec 7.3): Approved graduate identifier, program information,
-- GCR-related reference, record source
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `approved_graduate_records` (
  `approved_graduate_id` VARCHAR(50) NOT NULL,
  `full_name` VARCHAR(150) NOT NULL,
  `program_name` VARCHAR(150) NOT NULL,
  `study_mode` ENUM('Regular', 'Distance', 'Other') NOT NULL DEFAULT 'Regular',
  `department` VARCHAR(150) NOT NULL,
  `graduation_year` YEAR NOT NULL,
  `cgpa` DECIMAL(3,2) NULL,
  `gcr_reference` VARCHAR(100) NOT NULL,
  `record_source` VARCHAR(120) NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`approved_graduate_id`),
  INDEX `idx_agr_name_year` (`full_name`, `graduation_year`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 2. Alumni / User Account
-- Attributes (Sec 7.3): User ID, alumni profile and contact details,
-- login information, role, account status
-- Relationship: checked against Approved Graduate Record Reference (0..1 to 0..1)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `user_accounts` (
  `user_id` INT NOT NULL AUTO_INCREMENT,
  `full_name` VARCHAR(150) NOT NULL,
  `gender` ENUM('Male', 'Female', 'Other') NULL,
  `nationality` VARCHAR(80) NULL DEFAULT 'Ethiopian',
  `national_id_number` VARCHAR(50) NULL,
  `national_id_pdf` VARCHAR(255) NULL,
  `nid_file_hash` CHAR(64) NULL,
  `photo_reference` VARCHAR(255) NULL,
  `photo_file_hash` CHAR(64) NULL,
  `graduate_identifier` VARCHAR(50) NULL,
  `department` VARCHAR(150) NULL,
  `program_details` VARCHAR(200) NULL,
  `study_mode` ENUM('Regular', 'Distance', 'Other') NULL DEFAULT 'Regular',
  `graduation_year` YEAR NULL,
  `cgpa` DECIMAL(3,2) NULL,
  `phone` VARCHAR(30) NULL,
  `email` VARCHAR(150) NOT NULL,
  `contact_address` VARCHAR(255) NULL,
  `has_disability` ENUM('No', 'Yes') NOT NULL DEFAULT 'No',
  `disability_description` VARCHAR(500) NULL,
  `ai_verification_report` TEXT NULL,
  `username` VARCHAR(80) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('Alumnus', 'Authorized Registrar Staff', 'System Administrator') NOT NULL DEFAULT 'Alumnus',
  `account_status` ENUM('Matched', 'Unmatched', 'Active', 'Suspended') NOT NULL DEFAULT 'Unmatched',
  `approved_graduate_id` VARCHAR(50) NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `uq_user_email` (`email`),
  UNIQUE KEY `uq_user_username` (`username`),
  UNIQUE KEY `uq_user_approved_graduate` (`approved_graduate_id`),
  INDEX `idx_user_role_status` (`role`, `account_status`),
  INDEX `idx_user_national_id` (`national_id_number`),
  CONSTRAINT `fk_user_approved_graduate`
    FOREIGN KEY (`approved_graduate_id`)
    REFERENCES `approved_graduate_records` (`approved_graduate_id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 3. Document Request
-- Attributes (Sec 7.3): Request ID, alumni ID, requested document type,
-- submission date, current status
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `document_requests` (
  `request_id` INT NOT NULL AUTO_INCREMENT,
  `alumni_id` INT NOT NULL,
  `requested_document_type` ENUM('Original Degree Document', 'Official Transcript') NOT NULL,
  `submission_date` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `current_status` ENUM('Pending', 'Under Review', 'Approved', 'Rejected', 'Ready for Collection', 'Released') NOT NULL DEFAULT 'Pending',
  `request_notes` TEXT NULL,
  PRIMARY KEY (`request_id`),
  INDEX `idx_dr_alumni_status` (`alumni_id`, `current_status`),
  CONSTRAINT `fk_request_alumni`
    FOREIGN KEY (`alumni_id`)
    REFERENCES `user_accounts` (`user_id`)
    ON UPDATE CASCADE
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 4. Clearance Proof
-- Attributes (Sec 7.3): Request ID, proof description or file reference,
-- submission date, review result, reviewing staff member
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `clearance_proofs` (
  `request_id` INT NOT NULL,
  `proof_category` ENUM(
    'Cost-Sharing Payment Receipt',
    'University Clearance Form',
    'Library & Dormitory Clearance',
    'Combined Clearance & Cost-Sharing Proof',
    'Other Official Clearance'
  ) NOT NULL DEFAULT 'Combined Clearance & Cost-Sharing Proof',
  `reference_number` VARCHAR(100) NULL,
  `proof_description` TEXT NOT NULL,
  `file_reference` VARCHAR(255) NULL,
  `original_filename` VARCHAR(255) NULL,
  `file_hash` CHAR(64) NULL,
  `ai_analysis_report` TEXT NULL,
  `submission_date` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `review_result` ENUM('Pending Review', 'Verified', 'Needs Resubmission', 'Rejected') NOT NULL DEFAULT 'Pending Review',
  `reviewing_staff_id` INT NULL,
  `reviewed_at` DATETIME NULL,
  PRIMARY KEY (`request_id`),
  CONSTRAINT `fk_proof_request`
    FOREIGN KEY (`request_id`)
    REFERENCES `document_requests` (`request_id`)
    ON UPDATE CASCADE
    ON DELETE CASCADE,
  CONSTRAINT `fk_proof_staff`
    FOREIGN KEY (`reviewing_staff_id`)
    REFERENCES `user_accounts` (`user_id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 5. Staff Decision
-- Attributes (Sec 7.3): Staff ID, decision or review action, date, related request
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `staff_decisions` (
  `staff_id` INT NOT NULL,
  `decision_action` VARCHAR(255) NOT NULL,
  `decision_date` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `related_request_id` INT NOT NULL,
  PRIMARY KEY (`staff_id`, `decision_date`, `related_request_id`),
  INDEX `idx_sd_request` (`related_request_id`, `decision_date`),
  CONSTRAINT `fk_decision_staff`
    FOREIGN KEY (`staff_id`)
    REFERENCES `user_accounts` (`user_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,
  CONSTRAINT `fk_decision_request`
    FOREIGN KEY (`related_request_id`)
    REFERENCES `document_requests` (`request_id`)
    ON UPDATE CASCADE
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 6. Document Release Record
-- Attributes (Sec 7.3): Request ID, release status, date, authorized staff member
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `document_release_records` (
  `request_id` INT NOT NULL,
  `release_status` ENUM('Ready for Collection', 'Collected / Released') NOT NULL DEFAULT 'Ready for Collection',
  `release_date` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `authorized_staff_id` INT NOT NULL,
  `release_notes` VARCHAR(255) NULL,
  PRIMARY KEY (`request_id`),
  CONSTRAINT `fk_release_request`
    FOREIGN KEY (`request_id`)
    REFERENCES `document_requests` (`request_id`)
    ON UPDATE CASCADE
    ON DELETE CASCADE,
  CONSTRAINT `fk_release_staff`
    FOREIGN KEY (`authorized_staff_id`)
    REFERENCES `user_accounts` (`user_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 7. Alumni Status
-- Attributes (Sec 7.3): Alumni ID, status category, optional details, last updated date
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `alumni_statuses` (
  `alumni_id` INT NOT NULL,
  `status_category` ENUM(
    'Employed',
    'Unemployed',
    'Self-Employed',
    'Continuing Education',
    'Looking for Job Opportunities'
  ) NOT NULL,
  `optional_details` TEXT NULL,
  `last_updated_date` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`alumni_id`),
  CONSTRAINT `fk_status_alumni`
    FOREIGN KEY (`alumni_id`)
    REFERENCES `user_accounts` (`user_id`)
    ON UPDATE CASCADE
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 8. Alumni Engagement
-- Attributes (Sec 7.3): Alumni ID, activity type, event or program details,
-- contribution, participation status
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `alumni_engagements` (
  `engagement_id` INT NOT NULL AUTO_INCREMENT,
  `alumni_id` INT NULL,
  `activity_type` VARCHAR(100) NOT NULL,
  `event_or_program_details` TEXT NOT NULL,
  `contribution` ENUM(
    'Talks',
    'Experience Sharing',
    'Career Advice',
    'Workshops',
    'Mentorship',
    'Event Participation'
  ) NOT NULL,
  `participation_status` ENUM('Published Event', 'Interested', 'Approved', 'Completed', 'Cancelled') NOT NULL DEFAULT 'Interested',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`engagement_id`),
  INDEX `idx_ae_alumni` (`alumni_id`),
  CONSTRAINT `fk_engagement_alumni`
    FOREIGN KEY (`alumni_id`)
    REFERENCES `user_accounts` (`user_id`)
    ON UPDATE CASCADE
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
