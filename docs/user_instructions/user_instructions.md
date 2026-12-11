# User Instructions — Web-Based Digital Alumni Services Portal (DASP)

## Accessing the Portal
1. Ensure **Apache** and **MySQL** are running in XAMPP.
2. Open your browser and navigate to `http://localhost/DASP/`.

## 1. Alumnus Guide
1. **Register (`auth/register.php`):** Enter your full name, graduate/student ID, program details, graduation year, contact details, username, and password.
2. **Account Check (`alumni/account_status.php`):** Check whether your details matched an approved graduate record. If `Unmatched`, wait for Authorized Registrar Staff review.
3. **Request Document (`alumni/request_document.php`):** Confirmed (`Matched`) alumni can select **Original Degree Document** or **Official Transcript** and submit a request.
4. **Submit Clearance Proof (`alumni/submit_proof.php`):** Select your request, describe your completed clearance obligations, and optionally upload scanned proof (`PDF`, `JPG`, `PNG`, up to 5 MB).
5. **Track Requests (`alumni/track_requests.php`):** View the current status, proof review result, staff decisions, and document release status for your own requests.
6. **Update Status (`alumni/update_status.php`):** Keep your status updated (`Employed`, `Unemployed`, `Self-Employed`, `Continuing Education`, or `Looking for Job Opportunities`).
7. **Events & Engagement (`alumni/events_programs.php`, `alumni/engagement.php`):** View published university events/workshops/seminars, express interest, or offer talks, experience sharing, career advice, and mentorship.

## 2. Authorized Registrar Staff Guide
1. **Check Records (`staff/check_alumni_records.php`):** Review unmatched alumni registrations and verify/link them to approved graduate records.
2. **Review Requests (`staff/review_requests.php`):** Filter and inspect incoming document requests.
3. **Review Clearance Proof (`staff/review_proof.php`):** Inspect proof descriptions and open protected uploaded files (`View Protected File`), then record `Verified`, `Needs Resubmission`, or `Rejected`.
4. **Update Status (`staff/update_request_status.php`):** Update request status (`Under Review`, `Approved`, `Rejected`, `Ready for Collection`, `Released`) with a logged review decision.
5. **Record Release (`staff/record_release.php`):** Record when a document is `Ready for Collection` or `Collected / Released`.
6. **Manage Status & Engagement (`staff/manage_alumni_status.php`, `staff/manage_engagement.php`):** View alumni status statistics, publish events/programs, and coordinate alumni engagement submissions.

## 3. System Administrator Guide
1. **Dashboard & Access Management (`admin/dashboard.php`, `admin/manage_access.php`):** Provision `Authorized Registrar Staff` or `System Administrator` accounts, suspend/restore account access, and reset passwords. Academic approval decisions remain solely with Authorized Registrar Staff.
