# Azani ISP Portal — System Diagrams

## 1. Entity Relationship Diagram (ERD)
```mermaid
erDiagram
    INSTITUTIONS ||--o{ BILLS : "has"
    INSTITUTIONS ||--o{ PAYMENTS : "makes"
    INSTITUTIONS ||--o| INFRASTRUCTURE_ASSESSMENTS : "assessed by"
    INSTITUTIONS ||--o{ AUDIT_LOGS : "logged for"
    BILLS ||--o{ PAYMENTS : "settled by"
    BILLS ||--o| OVERDUE_FINES : "fined via"

    INSTITUTIONS {
        int id PK
        varchar name
        enum category
        varchar contact_name
        varchar contact_position
        varchar contact_phone
        varchar contact_email
        enum registration_status
        enum current_bandwidth
        date registration_date
        unique uniq_school "name + contact_email"
    }
    INFRASTRUCTURE_ASSESSMENTS {
        int id PK
        int institution_id FK
        int computers_needed
        int lan_nodes_needed
        tinyint is_ready_for_connectivity
        date assessment_date
    }
    BILLS {
        int id PK
        int institution_id FK
        enum bill_type
        decimal amount
        decimal discount_applied
        decimal fine_applied
        decimal net_amount
        date billing_date
        date due_date
        enum payment_status
    }
    PAYMENTS {
        int id PK
        int institution_id FK
        int bill_id FK
        decimal amount_paid
        date payment_date
        enum payment_method
        varchar reference_number
    }
    OVERDUE_FINES {
        int id PK
        int bill_id FK
        decimal fine_amount
        date date_applied
    }
    AUDIT_LOGS {
        int id PK
        int institution_id FK
        varchar action_performed
        varchar performed_by
        timestamp timestamp
    }
```

## 2. Use Case Diagram
```mermaid
flowchart LR
    Admin([ISP Admin / Finance Officer])
    Admin --> UC1[Register Institution]
    Admin --> UC2[Record Payment]
    Admin --> UC3[View Dashboard Metrics]
    Admin --> UC4[Export CSV Ledger]
    Admin --> UC5[Print Ledger Report]
    Admin --> UC6[View Outstanding Bills]

    UC1 --> CHK[Duplicate Check: name + email]
    CHK --> SP1[(RegisterInstitution SP)]
    UC1 --> SP2[(RecordRegistrationFee SP)]
    UC2 --> SP3[(ProcessMonthlyPayment SP)]
```

## 3. Class / Data-Object Diagram
```mermaid
classDiagram
    class Institution {
        +int id
        +string name
        +string category
        +string contactEmail
        +string bandwidth
        +string status
        +register()
    }
    class Bill {
        +int id
        +int institutionId
        +string billType
        +decimal amount
        +decimal discount
        +decimal fine
        +decimal netAmount
        +string paymentStatus
        +calculateNet()
    }
    class Payment {
        +int id
        +int billId
        +int institutionId
        +decimal amountPaid
        +string method
        +string reference
        +reconcile()
    }
    class InfrastructureAssessment {
        +int institutionId
        +int computersNeeded
        +int lanNodesNeeded
        +bool isReady
    }
    Institution "1" --> "many" Bill
    Institution "1" --> "many" Payment
    Institution "1" --> "0..1" InfrastructureAssessment
    Bill "1" --> "many" Payment
```

## 4. Sequence Diagram — Institution Registration (with duplicate check + redirect)
```mermaid
sequenceDiagram
    actor A as Admin
    participant UI as index.php (Register Tab)
    participant DB as MySQL (PDO)
    participant SP1 as RegisterInstitution()
    participant SP2 as RecordRegistrationFee()

    A->>UI: Submit registration form
    UI->>UI: filter_input() validation
    UI->>DB: SELECT id WHERE name=? AND contact_email=?
    alt Already exists
        DB-->>UI: row found
        UI-->>A: "Already registered" message
    else New institution
        UI->>DB: beginTransaction()
        UI->>SP1: CALL RegisterInstitution(...)
        SP1-->>UI: @new_id
        UI->>SP2: CALL RecordRegistrationFee(new_id)
        SP2-->>UI: Bill row inserted
        UI->>DB: commit()
        UI-->>A: HTTP redirect to ?registered=1
        A->>UI: GET ?registered=1 (browser follows redirect)
        UI-->>A: "Institution Successfully Registered" (safe to refresh)
    end
```

## 5. Sequence Diagram — Payment Reconciliation (with redirect)
```mermaid
sequenceDiagram
    actor A as Admin
    participant UI as index.php (Receive Payment Tab)
    participant DB as MySQL (PDO)
    participant SP as ProcessMonthlyPayment()

    A->>UI: Select bill, enter amount/method/reference
    UI->>UI: filter_input() validation
    UI->>SP: CALL ProcessMonthlyPayment(inst_id, bill_id, amount, method, ref)
    SP->>DB: INSERT INTO payments
    SP->>DB: UPDATE bills SET payment_status
    SP-->>UI: success
    UI-->>A: HTTP redirect to ?paid=1
    A->>UI: GET ?paid=1 (browser follows redirect)
    UI-->>A: "Payment Receipted and Cleared" (safe to refresh)
```

## 6. Activity Diagram — Billing & Collection Cycle
```mermaid
flowchart TD
    Start([Institution Registered]) --> Bill1[Registration Bill Generated]
    Bill1 --> Pay{Paid before due date?}
    Pay -- Yes --> Settled[Status: Paid]
    Pay -- No --> Overdue[Status: Overdue]
    Overdue --> Fine[Apply Overdue Fine]
    Fine --> Notify[Generate Defaulter / Disconnection Warning]
    Notify --> Pay2{Payment Received?}
    Pay2 -- Yes --> Settled
    Pay2 -- No --> Suspend[Suspend Institution Service]
    Settled --> Cycle[Next Monthly Bill Generated]
    Cycle --> Pay
```

## 7. Activity Diagram — Institution Onboarding (current logic)
```mermaid
flowchart TD
    A([Start]) --> B[Admin fills Registration Form]
    B --> C{All required fields valid?}
    C -- No --> D[Show validation error]
    D --> B
    C -- Yes --> E{Name + email already exists?}
    E -- Yes --> F[Show 'Already registered' message]
    F --> B
    E -- No --> G[BEGIN TRANSACTION]
    G --> H[CALL RegisterInstitution]
    H --> I[CALL RecordRegistrationFee]
    I --> J{Any DB error?}
    J -- Yes --> K[ROLLBACK + show error]
    J -- No --> L[COMMIT]
    L --> M[Redirect to ?registered=1]
    M --> N[Institution + first invoice created]
    N --> O([End])
    K --> O
```

## 8. System Architecture Diagram
```mermaid
flowchart TB
    subgraph Client
        Browser[Web Browser - Bootstrap 5 UI]
    end
    subgraph Server
        PHP[PHP 8 Runtime - php -S or Apache]
        IndexPHP[index.php - Controllers + Views]
    end
    subgraph Database
        MySQL[(MariaDB / MySQL)]
        SPs[Stored Procedures:\nRegisterInstitution,\nRecordRegistrationFee,\nProcessMonthlyPayment]
    end
    subgraph Setup
        InstallSh[install.sh] -->|provisions| MySQL
        InstallSh -->|patches credentials| IndexPHP
    end
    subgraph Ops
        Cron[Cron Job] --> Backup[backup_azani.sh]
        Backup --> Dump[(Compressed .sql.gz backups)]
    end

    Browser <--> PHP
    PHP --> IndexPHP
    IndexPHP <--> MySQL
    MySQL --- SPs
    Cron -.nightly.-> MySQL
```

## 9. State Machine Diagram — Bill Lifecycle
```mermaid
stateDiagram-v2
    [*] --> Unpaid
    Unpaid --> PartiallyPaid: partial payment posted
    Unpaid --> Overdue: due date passed, no payment
    PartiallyPaid --> Paid: balance settled
    PartiallyPaid --> Overdue: due date passed
    Overdue --> Paid: full payment posted
    Overdue --> Disputed: institution disputes charge
    Disputed --> Paid: resolved, paid
    Disputed --> Unpaid: resolved, reopened
    Paid --> [*]
```

## 10. State Machine Diagram — Institution Status
```mermaid
stateDiagram-v2
    [*] --> Pending
    Pending --> Registered: onboarding form submitted
    Registered --> Active: installation complete & first bill paid
    Active --> Suspended: non-payment / disconnection
    Suspended --> Active: arrears cleared
    Active --> [*]
```
