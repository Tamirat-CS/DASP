# System Requirements Specification — DASP

**Project:** Web-Based Digital Alumni Services Portal (DASP)  
**Institution:** Wolkite University | College of Computing and Informatics | Department of Computer Science

## 1. Functional Requirements (Proposal Section 7.5)
| ID | Functional Requirement | Implemented File(s) |
|---|---|---|
| FR-01 | The system shall allow alumni to create an account and sign in. | `auth/register.php`, `auth/login.php`, `auth/logout.php` |
| FR-02 | The system shall support checking alumni details against approved graduate records, subject to university permission. | `auth/register.php`, `alumni/account_status.php`, `staff/check_alumni_records.php` |
| FR-03 | The system shall allow confirmed alumni to request an original degree document. | `alumni/request_document.php` |
| FR-04 | The system shall allow confirmed alumni to request an official transcript. | `alumni/request_document.php` |
| FR-05 | The system shall allow alumni to submit the clearance proof required for a request. | `alumni/submit_proof.php` |
| FR-06 | The system shall allow authorized registrar staff to review requests and submitted proof. | `staff/review_requests.php`, `staff/review_proof.php` |
| FR-07 | The system shall allow authorized staff to update request status and record review decisions. | `staff/update_request_status.php` |
| FR-08 | The system shall allow alumni to view the status of their own requests. | `alumni/track_requests.php` |
| FR-09 | The system shall allow authorized staff to record document collection or release. | `staff/record_release.php` |
| FR-10 | The system shall allow alumni to record and update their status as employed, unemployed, self-employed, continuing their education, or looking for job opportunities. | `alumni/update_status.php`, `staff/manage_alumni_status.php` |
| FR-11 | The system shall allow alumni to view university events and academic programs, including workshops, seminars, and technology events, and express interest in participating. | `alumni/events_programs.php`, `staff/manage_engagement.php` |
| FR-12 | The system shall support alumni engagement activities, including motivational talks, professional experience sharing, career advice, and mentorship for current students. | `alumni/engagement.php`, `staff/manage_engagement.php` |

## 2. Nonfunctional Requirements (Proposal Section 7.6)
- **Security:** `password_hash`/`password_verify`, controlled PHP sessions (`httponly`, strict mode, inactivity timeout), CSRF tokens, server-side input validation, and role-based access (`Alumnus`, `Authorized Registrar Staff`, `System Administrator`).
- **Privacy:** Alumni view only their own requests; `uploads/clearance_proof/` is denied via `.htaccess` and streamed only to Authorized Registrar Staff through `staff/review_proof.php`.
- **Usability:** Responsive CSS3 layout (`assets/css/style.css`) for desktop and mobile devices.
- **Reliability:** Atomic PDO database transactions for multi-table updates (`StaffDecision`, `ClearanceProof`, `DocumentRelease`, `DocumentRequest`).
- **Maintainability:** Three-layer separation (`includes/`, `classes/`, `config/`, `database/`), Git `.gitignore`, and documented code.

## 3. Out of Scope (Proposal Section 5.2)
- Job placement, recruitment, or employment-guarantee services.
- External degree-verification services.
- Appointment scheduling.
- Online payment or payment-gateway integration.
- Automatic approval of clearance or academic documents.
- Public searching or viewing of graduate records.
- Online delivery or mailing of original degree documents.
- Replacement of the university's existing student information or academic record system.
