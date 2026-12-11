-- =============================================================================
-- Web-Based Digital Alumni Services Portal (DASP)
-- Made-up / University-Approved Sample Records for Testing (Proposal Sec. 5.3)
-- Password for all sample accounts: Dasp@2026
-- =============================================================================

USE `dasp_db`;

SET FOREIGN_KEY_CHECKS = 0;
TRUNCATE TABLE `alumni_engagements`;
TRUNCATE TABLE `alumni_statuses`;
TRUNCATE TABLE `document_release_records`;
TRUNCATE TABLE `staff_decisions`;
TRUNCATE TABLE `clearance_proofs`;
TRUNCATE TABLE `document_requests`;
TRUNCATE TABLE `user_accounts`;
TRUNCATE TABLE `approved_graduate_records`;
SET FOREIGN_KEY_CHECKS = 1;

-- 1. Sample Approved Graduate Record References
INSERT INTO `approved_graduate_records`
  (`approved_graduate_id`, `full_name`, `program_name`, `study_mode`, `department`, `graduation_year`, `cgpa`, `gcr_reference`, `record_source`)
VALUES
  ('WKU/CS/1001/15', 'Abebe Bikila', 'BSc in Computer Science', 'Regular', 'Computer Science', 2023, 3.74, 'GCR-2023-CCI-041', 'Sample University-Approved Record (Registrar Computer File)'),
  ('WKU/SE/1002/15', 'Dawit Mekonnen', 'BSc in Software Engineering', 'Regular', 'Software Engineering', 2023, 3.58, 'GCR-2023-CCI-078', 'Sample University-Approved Record (Registrar Computer File)'),
  ('WKU/IS/2003/14', 'Selamawit Bekele', 'BSc in Information Systems', 'Distance', 'Information Systems', 2022, 3.41, 'GCR-2022-CCI-112', 'Sample University-Approved Record (Registrar Paper Archive)'),
  ('WKU/CS/1004/16', 'Mulugeta Tesfaye', 'BSc in Computer Science', 'Regular', 'Computer Science', 2024, 3.85, 'GCR-2024-CCI-019', 'Sample University-Approved Record (Registrar Computer File)');

-- 2. Sample User Accounts (Alumni, Authorized Registrar Staff, System Administrator)
-- Password hash corresponds to: Dasp@2026
INSERT INTO `user_accounts`
  (`user_id`, `full_name`, `gender`, `nationality`, `national_id_number`, `national_id_pdf`, `photo_reference`,
   `graduate_identifier`, `department`, `program_details`, `study_mode`, `graduation_year`, `cgpa`,
   `phone`, `email`, `contact_address`, `has_disability`, `disability_description`,
   `username`, `password_hash`, `role`, `account_status`, `approved_graduate_id`)
VALUES
  (1, 'Abebe Bikila', 'Male', 'Ethiopian', 'ETH-NID-1002458901', NULL, NULL,
   'WKU/CS/1001/15', 'Computer Science', 'BSc in Computer Science', 'Regular', 2023, 3.74,
   '+251911000101', 'abebe@alumni.wku.edu.et', 'Wolkite, Ethiopia', 'No', NULL,
   'abebe.bikila', '$2y$12$ehI0WhaVYWXCNWwDJ.iiiO3EHLECzFNOmE4O6B2ASKEy1FRfaPUi2', 'Alumnus', 'Matched', 'WKU/CS/1001/15'),

  (2, 'Hana Tadesse', 'Female', 'Ethiopian', 'ETH-NID-2004891234', NULL, NULL,
   'WKU/CS/9999/14', 'Computer Science', 'BSc in Computer Science', 'Regular', 2022, 3.52,
   '+251911000102', 'hana@alumni.wku.edu.et', 'Addis Ababa, Ethiopia', 'Yes', 'Mild visual impairment; prefers large-print notices.',
   'hana.tadesse', '$2y$12$ehI0WhaVYWXCNWwDJ.iiiO3EHLECzFNOmE4O6B2ASKEy1FRfaPUi2', 'Alumnus', 'Unmatched', NULL),

  (3, 'Dawit Mekonnen', 'Male', 'Ethiopian', 'ETH-NID-3007812345', NULL, NULL,
   'WKU/SE/1002/15', 'Software Engineering', 'BSc in Software Engineering', 'Regular', 2023, 3.58,
   '+251911000103', 'dawit@alumni.wku.edu.et', 'Hawassa, Ethiopia', 'No', NULL,
   'dawit.mekonnen', '$2y$12$ehI0WhaVYWXCNWwDJ.iiiO3EHLECzFNOmE4O6B2ASKEy1FRfaPUi2', 'Alumnus', 'Matched', 'WKU/SE/1002/15'),

  (4, 'Kebede Lemma', 'Male', 'Ethiopian', NULL, NULL, NULL,
   NULL, 'Office of the University Registrar', 'Office of the University Registrar', NULL, NULL, NULL,
   '+251113300201', 'registrar@wku.edu.et', 'Wolkite University Main Campus', 'No', NULL,
   'registrar.staff', '$2y$12$ehI0WhaVYWXCNWwDJ.iiiO3EHLECzFNOmE4O6B2ASKEy1FRfaPUi2', 'Authorized Registrar Staff', 'Active', NULL),

  (5, 'Tigist Alemu', 'Female', 'Ethiopian', NULL, NULL, NULL,
   NULL, 'ICT Directorate', 'ICT System Administration', NULL, NULL, NULL,
   '+251113300301', 'admin@wku.edu.et', 'Wolkite University ICT Directorate', 'No', NULL,
   'sys.admin', '$2y$12$ehI0WhaVYWXCNWwDJ.iiiO3EHLECzFNOmE4O6B2ASKEy1FRfaPUi2', 'System Administrator', 'Active', NULL);

-- 3. Sample Document Requests
INSERT INTO `document_requests`
  (`request_id`, `alumni_id`, `requested_document_type`, `submission_date`, `current_status`, `request_notes`)
VALUES
  (1, 1, 'Official Transcript', '2026-11-20 10:15:00', 'Under Review', 'Needed for postgraduate scholarship application.'),
  (2, 3, 'Original Degree Document', '2026-11-18 14:30:00', 'Pending', 'Completed university clearance obligations.');

-- 4. Sample Clearance Proof (for Request #1)
INSERT INTO `clearance_proofs`
  (`request_id`, `proof_category`, `reference_number`, `proof_description`, `file_reference`, `original_filename`, `submission_date`, `review_result`, `reviewing_staff_id`, `reviewed_at`)
VALUES
  (1, 'Combined Clearance & Cost-Sharing Proof', 'WKU-CLR-2026-0041', 'Signed university library, dormitory, and cost-sharing clearance slip.', NULL, NULL, '2026-11-20 10:20:00', 'Pending Review', NULL, NULL);

-- 5. Sample Staff Decision
INSERT INTO `staff_decisions`
  (`staff_id`, `decision_action`, `decision_date`, `related_request_id`)
VALUES
  (4, 'Request received and moved to Under Review for clearance verification.', '2026-11-21 09:00:00.000000', 1);

-- 6. Sample Alumni Status
INSERT INTO `alumni_statuses`
  (`alumni_id`, `status_category`, `optional_details`, `last_updated_date`)
VALUES
  (1, 'Employed', 'Junior Software Developer at a technology firm in Addis Ababa.', '2026-11-15 11:00:00');

-- 7. Sample Alumni Engagements & Published University Events
INSERT INTO `alumni_engagements`
  (`engagement_id`, `alumni_id`, `activity_type`, `event_or_program_details`, `contribution`, `participation_status`, `created_at`)
VALUES
  (1, NULL, 'Technology Event', 'Wolkite University CCI Annual Software & Innovation Seminar - Dec 18, 2026, Main Auditorium.', 'Workshops', 'Published Event', '2026-11-10 08:30:00'),
  (2, NULL, 'Academic Program', 'Career Readiness & Industry Transition Talk for Graduating CS/SE Students - Jan 10, 2027.', 'Career Advice', 'Published Event', '2026-11-12 09:45:00'),
  (3, 1, 'Mentorship', 'Available to mentor final-year Computer Science students on web engineering projects.', 'Mentorship', 'Interested', '2026-11-16 15:20:00');
