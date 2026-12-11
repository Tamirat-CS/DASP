# Test Cases and Test Results — DASP (Proposal Section 6.5 & 9.2)

**Environment:** XAMPP (`PHP 8.5.12`, `MariaDB 10.11.16`, `Apache httpd` at `http://localhost/DASP/`)

## 1. PHP Syntax Check (`php -l`)
- **Scope:** All 42 PHP files in `DASP/`
- **Result:** Passed (`No syntax errors detected` on every file)

## 2. Automated Test Suite Results

| Test Suite | Script | Result |
|---|---|---|
| Unit Tests | [UnitTests.php](file:///C:/xampp/htdocs/DASP/tests/unit/UnitTests.php) | **32 passed, 0 failed** |
| Integration Tests | [IntegrationTests.php](file:///C:/xampp/htdocs/DASP/tests/integration/IntegrationTests.php) | **7 passed, 0 failed** |
| System Tests | [SystemWorkflowTest.php](file:///C:/xampp/htdocs/DASP/tests/system/SystemWorkflowTest.php) | **21 passed, 0 failed** |
| Access Control Tests | [AccessControlTest.php](file:///C:/xampp/htdocs/DASP/tests/access_control/AccessControlTest.php) | **20 passed, 0 failed** |
| **Total Automated Checks** | | **80 passed, 0 failed** |

## 3. Usability Evaluation
- Checklist prepared in [usability_checklist.md](file:///C:/xampp/htdocs/DASP/tests/usability/usability_checklist.md) for testing with alumni and university staff if permission is granted (Proposal Section 6.5).
