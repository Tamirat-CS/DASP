# UML Diagrams (OOSAD — Proposal Section 6.2 & 7.4)

## 1. Use-Case Overview
```mermaid
flowchart LR
    Alumnus((Alumnus))
    Staff((Authorized Registrar Staff))
    Admin((System Administrator))

    subgraph DASP["Web-Based Digital Alumni Services Portal (DASP)"]
        UC1["Register & Sign In (FR-01)"]
        UC2["Check Approved Graduate Record (FR-02)"]
        UC3["Request Original Degree / Transcript (FR-03, FR-04)"]
        UC4["Submit Clearance Proof (FR-05)"]
        UC5["Track Own Requests (FR-08)"]
        UC6["Update Alumni Status (FR-10)"]
        UC7["View Events & Engage (FR-11, FR-12)"]
        UC8["Review Requests & Proof (FR-06)"]
        UC9["Update Status & Record Decision (FR-07)"]
        UC10["Record Document Release (FR-09)"]
        UC11["Manage Status & Engagement"]
        UC12["Manage Technical Access & Accounts (Sec 7.2)"]
    end

    Alumnus --> UC1
    Alumnus --> UC2
    Alumnus --> UC3
    Alumnus --> UC4
    Alumnus --> UC5
    Alumnus --> UC6
    Alumnus --> UC7

    Staff --> UC1
    Staff --> UC2
    Staff --> UC8
    Staff --> UC9
    Staff --> UC10
    Staff --> UC11

    Admin --> UC1
    Admin --> UC12
```

## 2. Activity Diagram — Academic Document Request & Release Workflow (Section 7.4)
```mermaid
flowchart TD
    A["1. Alumnus registers or logs in"] --> B["2. System checks details against Approved Graduate Record"]
    B -->|Matched| C["3. Alumnus requests Original Degree or Official Transcript"]
    B -->|Unmatched| B2["Registrar Staff reviews unmatched record"]
    B2 -->|Confirmed & Linked| C
    C --> D["4. Alumnus submits Clearance Proof"]
    D --> E["5. Authorized Registrar Staff reviews record, request & proof"]
    E --> F["Staff updates request status & records Staff Decision"]
    F --> G["6. System displays latest status to Alumnus"]
    F --> H["7. Authorized Registrar Staff records Document Collection / Release"]
```

## 3. Class Diagram (8 Entity Classes in `classes/`)
```mermaid
classDiagram
    class User {
        +int user_id
        +string full_name
        +string username
        +string role
        +string account_status
        +registerAlumnus()
        +linkToApprovedRecord()
    }
    class GraduateRecord {
        +string approved_graduate_id
        +string program_name
        +string gcr_reference
        +string record_source
        +findMatchingUnclaimedRecord()
    }
    class DocumentRequest {
        +int request_id
        +int alumni_id
        +string requested_document_type
        +string current_status
        +create()
        +updateStatus()
    }
    class ClearanceProof {
        +int request_id
        +string proof_description
        +string file_reference
        +string review_result
        +submitProof()
        +recordReview()
    }
    class StaffDecision {
        +int staff_id
        +int related_request_id
        +string decision_action
        +string decision_date
        +record()
    }
    class DocumentRelease {
        +int request_id
        +string release_status
        +string release_date
        +int authorized_staff_id
        +upsertRelease()
    }
    class AlumniStatus {
        +int alumni_id
        +string status_category
        +string optional_details
        +upsertStatus()
    }
    class AlumniEngagement {
        +int engagement_id
        +int alumni_id
        +string activity_type
        +string contribution
        +string participation_status
        +createAlumniEngagement()
    }

    User "0..1" --> "0..1" GraduateRecord : checked against
    User "1" --> "0..*" DocumentRequest : submits
    DocumentRequest "1" --> "0..1" ClearanceProof : has
    DocumentRequest "1" --> "0..*" StaffDecision : has
    User "1" --> "0..*" StaffDecision : made by
    DocumentRequest "1" --> "0..1" DocumentRelease : has
    User "1" --> "0..1" AlumniStatus : records
    User "1" --> "0..*" AlumniEngagement : participates in
```
