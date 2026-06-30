# Azani Service Provider — ISP Enterprise Core System

## 1. Overview
Azani is a PHP/MySQL web application used by an Internet Service Provider (ISP) to manage school/institution onboarding, internet bandwidth subscriptions, billing, payments, and revenue reporting. It targets the Kenyan education-connectivity market (Primary, Junior, Senior, College institutions) and supports M-Pesa, Bank Transfer, and Cheque settlement channels.

## 2. Problem Statement
ISPs serving schools often track registrations, bandwidth tiers, invoices, discounts, fines, and payments manually. This causes billing errors, delayed collections, and no consolidated view of outstanding receivables. Azani consolidates institution onboarding, automated invoicing, payment reconciliation, and financial reporting into one web portal.

## 3. Core Features
- **Institution onboarding** — register schools with contact details, category, and bandwidth tier; auto-generates a registration invoice via a stored procedure. Duplicate institutions (same name + email) are blocked.
- **Billing engine** — bills carry a base amount, discount, and fine; `net_amount` is a MySQL generated column (`amount - discount_applied + fine_applied`).
- **Payment reconciliation** — payments are posted against a specific bill and update its status (Unpaid → Partially Paid/Paid).
- **Dashboard** — live counts of total/active institutions, total collected revenue, and total outstanding receivables.
- **Reporting** — category-wise aggregate ledger (gross billed, discounts, fines, net liability) with CSV export and print view.
- **Audit logging** — `audit_logs` table records system/user actions against an institution.

## 4. Technology Stack
| Layer | Technology |
|---|---|
| Backend | PHP 8 (PDO, prepared statements, stored procedures) |
| Database | MySQL/MariaDB (InnoDB, generated columns, transactions) |
| Frontend | Bootstrap 5, vanilla JS |
| Hosting target | Linux (Debian/Kali tested) or XAMPP, Apache or PHP built-in server |

## 5. Database Schema Summary
| Table | Purpose |
|---|---|
| `institutions` | Master record per school: category, contact info, bandwidth tier, registration status. Unique on (name, contact_email). |
| `infrastructure_assessments` | Site-readiness survey (computers/LAN nodes needed) per institution |
| `bills` | Invoice line items (Registration, Installation, Hardware, Monthly) with discount/fine and generated `net_amount` |
| `payments` | Settlement records linked to a bill and institution, unique gateway reference |
| `overdue_fines` | Fine history applied to a specific overdue bill |
| `audit_logs` | System/user action trail |

Three stored procedures drive the transactional logic:
- `RegisterInstitution(...)` — inserts the institution, returns its new ID, logs the action.
- `RecordRegistrationFee(institution_id)` — auto-bills the registration fee based on bandwidth tier.
- `ProcessMonthlyPayment(institution_id, bill_id, amount, method, reference)` — records a payment and updates the bill's status.

See `DIAGRAMS.md` for the full ERD and relationship diagram.

## 6. Application Workflow (high level)
1. Admin registers an institution → duplicate check runs first → `RegisterInstitution` stored procedure inserts the institution and returns its ID.
2. `RecordRegistrationFee` stored procedure auto-creates the first bill for that institution.
3. Page redirects (Post/Redirect/Get pattern) so refreshing never resubmits the registration form.
4. Admin records a payment against an outstanding bill via `ProcessMonthlyPayment`, which updates `bills.payment_status` and inserts into `payments`. This also redirects after success.
5. Dashboard and the Financial Ledger tab aggregate this data in real time; CSV export and print are available for finance/audit use.

## 7. Fixes Applied During Hardening
The following issues were found and corrected from the original draft:
- **Invalid PHP tag** — a stray `<?php endvalue; ?>` inside the payment bill-select loop caused a fatal error; removed.
- **Duplicate records on refresh** — registration and payment POST handlers now redirect after success (Post/Redirect/Get), so reloading the page no longer resubmits the form.
- **Duplicate institutions** — added a `UNIQUE KEY (name, contact_email)` at the database level, plus a friendly pre-check in PHP that shows "This institution is already registered" instead of a raw DB error.
- **Missing stored procedures** — the original SQL only had table definitions; `RegisterInstitution`, `RecordRegistrationFee`, and `ProcessMonthlyPayment` were written and added (`procedures.sql`).
- **Manual setup friction** — replaced the multi-step manual `sudo mysql` / `mysql -u` process with a single `install.sh` script (see `INSTALL.md`).

## 8. Remaining Known Gaps (not yet fixed — for awareness)
- No authentication/authorization layer — the portal is currently open to anyone who can reach the URL.
- Output is not escaped with `htmlspecialchars()` before being echoed (stored XSS risk on `name`, `category`, etc.).
- The default DB password in `install.sh` (`azani_pass123`) must be changed before deploying anywhere beyond local testing.
- No pagination on the institutions table; will not scale gracefully with thousands of records.

## 9. Document Index
- `README.md` — this file (project overview, schema, fixes applied)
- `USER_GUIDE.md` — step-by-step manual for portal users
- `INSTALL.md` — one-command setup instructions for a new machine
- `DIAGRAMS.md` — ERD, use case, class, sequence, activity, architecture, and state diagrams (Mermaid)
- `schema.sql` / `procedures.sql` / `install.sh` — the deployable database and setup artifacts
