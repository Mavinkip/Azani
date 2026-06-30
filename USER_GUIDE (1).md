# Azani ISP Portal — User Guide

## 1. Accessing the Portal
Open the portal URL in a browser (e.g. `http://localhost:8000/index.php`). The system currently has no login screen — anyone with the URL can access it (see README §8).

## 2. Dashboard Tab
The top row shows four live counters:
- **Total Institutions** — count of all registered schools.
- **Active Nodes** — institutions with `registration_status = Active`.
- **Collected Revenue** — sum of all `payments.amount_paid`.
- **Total Outstanding** — sum of `net_amount` for bills still `Unpaid` or `Overdue`.

Below the counters, the **Dashboard** tab lists every registered institution with ID, name, category, bandwidth tier, contact email, and a colour-coded status badge (green = Active, yellow = Pending, red = Suspended).

## 3. Registering a New Institution
1. Click the **Register Client** tab.
2. Fill in: Institution Name, Category (Primary/Junior/Senior/College), Contact Person Name, Position, Mobile Number, Email, and target Bandwidth tier.
3. Click **Save and Invoice Onboarding Node**.
4. On success, you'll be redirected back to the Dashboard with a confirmation banner, and a registration invoice is posted automatically.
5. If the same institution name + email combination already exists, you'll see "This institution is already registered in the system" instead — no duplicate is created. Refreshing the page after a successful registration is also safe and will not create a second copy.

**Bandwidth pricing reference:**
| Tier | Monthly Price (Ksh) |
|---|---|
| 4 MBPS | 15,000 |
| 10 MBPS | 32,000 |
| 20 MBPS | 55,000 |
| 25 MBPS | 68,000 |
| 50 MBPS | 950,000 |

## 4. Receiving a Payment
1. Click the **Receive Payment** tab.
2. Select the outstanding invoice from the **Target Ledger Account Bill** dropdown — this auto-fills the institution and suggested net amount.
3. Confirm or adjust the **Settlement Clearing Amount**.
4. Choose the **Payment Processing Channel**: M-Pesa, Bank Transfer (RTGS), or Cheque.
5. Enter the **External Gateway Reference Key** (e.g. M-Pesa code or bank EFT reference) — this must be unique per payment.
6. Click **Execute Payment Reconciliation**. You'll be redirected back with a confirmation banner; refreshing afterward will not duplicate the payment.

## 5. Financial Ledger & Reports Tab
Shows a category-wise breakdown: gross billed, discounts subtracted, fines added, and net liability, for Primary/Junior/Senior/College sectors.
- **Export CSV Ledger Data** — downloads a full per-institution financial CSV.
- **Print Ledger Record Sheet** — opens the browser print dialog with a print-optimized layout (navigation and buttons hidden).

## 6. Status Definitions
| Status | Meaning |
|---|---|
| Pending | Registered but not yet activated |
| Registered | Onboarding complete, awaiting installation |
| Active | Service is live and billable |
| Suspended | Service paused (e.g. for non-payment) |

| Bill Status | Meaning |
|---|---|
| Unpaid | No payment received yet |
| Partially Paid | Some but not full payment received |
| Paid | Fully settled |
| Overdue | Past due date, unpaid |
| Disputed | Under review |

## 7. Troubleshooting
- **"This institution is already registered in the system"** — a school with the same name and email is already on file; check the Dashboard tab.
- **"Invalid or incomplete inputs provided"** — a required field on the registration form was empty or failed validation (e.g. malformed email).
- **"Payment parameters verification failed"** — bill, institution, amount, method, or reference number was missing.
- **"Transactional Core Failure"** — a database error occurred mid-transaction; the registration was rolled back and nothing was saved. Check that the stored procedures exist (`mysql -u azani_app -p azani_isp -e "SHOW PROCEDURE STATUS WHERE Db='azani_isp';"`).
- **Tabs not switching when clicked** — usually means the Bootstrap JS bundle failed to load from the CDN (no internet access on the machine). Check with `curl -I https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js`.
