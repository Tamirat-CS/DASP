# Web-Based Digital Alumni Services Portal (DASP)

**Institution:** Wolkite University — College of Computing and Informatics, Department of Computer Science  
**Architecture:** Three-layer web architecture (Presentation, Application, Database) using PHP, MySQL (MariaDB), HTML5, CSS3, and JavaScript.

## Overview
The Digital Alumni Services Portal (DASP) supports Wolkite University alumni and the Registrar Office by providing:
- Alumni registration, login, and checking against university-approved graduate record references
- Online requests for **Original Degree Documents** and **Official Transcripts**
- Clearance proof submission and authorized registrar staff review
- Request-status tracking and document collection/release recording
- Alumni employment/education status tracking and university engagement activities

## Scope Boundaries (Version 1)
- Does **not** automatically approve clearance or academic documents; all official decisions remain with authorized registrar staff.
- Does **not** provide external degree verification, online payment, appointment scheduling, job placement, or online delivery of original degree documents.
- Uses sample records for testing and demonstration unless real university record access is approved.

## Setup Instructions (XAMPP)
1. Place this folder inside `C:\xampp\htdocs\DASP`.
2. Start **Apache** and **MySQL** from the XAMPP Control Panel.
3. Import `database/dasp_schema.sql` and `database/sample_data.sql` into MySQL (`dasp_db`).
4. Verify database credentials in `config/database.php` (default XAMPP: host `127.0.0.1`, database `dasp_db`, user `root`, empty password).
5. Open `http://localhost/DASP/` in your browser.

## Sample Test Accounts (Password: `Dasp@2026`)
- **Matched Alumnus:** `abebe.bikila` (or `abebe@alumni.wku.edu.et`)
- **Unmatched Alumnus:** `hana.tadesse` (or `hana@alumni.wku.edu.et`)
- **Authorized Registrar Staff:** `registrar.staff` (or `registrar@wku.edu.et`)
- **System Administrator:** `sys.admin` (or `admin@wku.edu.et`)
