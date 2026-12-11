# Entity-Relationship Diagram — DASP (Proposal Section 7.3)

Implemented in [dasp_schema.sql](file:///C:/xampp/htdocs/DASP/database/dasp_schema.sql).

```mermaid
erDiagram
    APPROVED_GRADUATE_RECORDS {
        varchar approved_graduate_id PK
        varchar full_name
        varchar program_name
        enum study_mode
        varchar department
        year graduation_year
        varchar gcr_reference
        varchar record_source
    }
    USER_ACCOUNTS {
        int user_id PK
        varchar full_name
        varchar graduate_identifier
        varchar program_details
        year graduation_year
        varchar phone
        varchar email
        varchar username
        varchar password_hash
        enum role
        enum account_status
        varchar approved_graduate_id FK
    }
    DOCUMENT_REQUESTS {
        int request_id PK
        int alumni_id FK
        enum requested_document_type
        datetime submission_date
        enum current_status
    }
    CLEARANCE_PROOFS {
        int request_id PK,FK
        text proof_description
        varchar file_reference
        datetime submission_date
        enum review_result
        int reviewing_staff_id FK
    }
    STAFF_DECISIONS {
        int staff_id PK,FK
        varchar decision_action
        datetime decision_date PK
        int related_request_id PK,FK
    }
    DOCUMENT_RELEASE_RECORDS {
        int request_id PK,FK
        enum release_status
        datetime release_date
        int authorized_staff_id FK
    }
    ALUMNI_STATUSES {
        int alumni_id PK,FK
        enum status_category
        text optional_details
        datetime last_updated_date
    }
    ALUMNI_ENGAGEMENTS {
        int engagement_id PK
        int alumni_id FK
        varchar activity_type
        text event_or_program_details
        enum contribution
        enum participation_status
    }

    APPROVED_GRADUATE_RECORDS ||--o| USER_ACCOUNTS : "checked against"
    USER_ACCOUNTS ||--o{ DOCUMENT_REQUESTS : "submits"
    DOCUMENT_REQUESTS ||--o| CLEARANCE_PROOFS : "has"
    USER_ACCOUNTS ||--o{ CLEARANCE_PROOFS : "reviewed by"
    DOCUMENT_REQUESTS ||--o{ STAFF_DECISIONS : "has"
    USER_ACCOUNTS ||--o{ STAFF_DECISIONS : "made by"
    DOCUMENT_REQUESTS ||--o| DOCUMENT_RELEASE_RECORDS : "has"
    USER_ACCOUNTS ||--o{ DOCUMENT_RELEASE_RECORDS : "recorded by"
    USER_ACCOUNTS ||--o| ALUMNI_STATUSES : "records"
    USER_ACCOUNTS ||--o{ ALUMNI_ENGAGEMENTS : "participates in"
```
