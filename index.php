<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);

$host = '127.0.0.1';
$db   = 'azani_isp';
$user = 'azani_app';
$pass = 'azani_pass123';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
    die("Database Connection Failure: " . $e->getMessage());
}

if (isset($_GET['action']) && $_GET['action'] == 'export_csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=Azani_Financial_Aggregates_Report.csv');
    $output = fopen('php://output', 'w');
    fputcsv($output, ['Institution Name', 'Category', 'Bandwidth', 'Total Base Billed (Ksh)', 'Total Discounts (Ksh)', 'Total Fines (Ksh)', 'Net Revenue Liability (Ksh)']);
    
    $stmt = $pdo->query("SELECT i.name, i.category, i.current_bandwidth, SUM(b.amount) as gross, SUM(b.discount_applied) as discount, SUM(b.fine_applied) as fines, SUM(b.amount - b.discount_applied + b.fine_applied) as net FROM institutions i JOIN bills b ON i.id = b.institution_id GROUP BY i.id");
    while ($row = $stmt->fetch()) {
        fputcsv($output, [$row['name'], $row['category'], $row['current_bandwidth'], number_format($row['gross'], 2), number_format($row['discount'], 2), number_format($row['fines'], 2), number_format($row['net'], 2)]);
    }
    fclose($output);
    exit();
}

$message = "";
$status_type = "success";

if (isset($_GET['registered'])) {
    $message = "Institution Successfully Registered! Invoice Generation Dispatched.";
    $status_type = "success";
}
if (isset($_GET['paid'])) {
    $message = "Payment Receipted and Cleared successfully against Invoice Reference Key.";
    $status_type = "success";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] == 'register_school') {
        $name     = filter_input(INPUT_POST, 'name', FILTER_SANITIZE_SPECIAL_CHARS);
        $category = filter_input(INPUT_POST, 'category', FILTER_SANITIZE_SPECIAL_CHARS);
        $c_name   = filter_input(INPUT_POST, 'contact_name', FILTER_SANITIZE_SPECIAL_CHARS);
        $c_pos    = filter_input(INPUT_POST, 'contact_position', FILTER_SANITIZE_SPECIAL_CHARS);
        $c_phone  = filter_input(INPUT_POST, 'contact_phone', FILTER_SANITIZE_SPECIAL_CHARS);
        $c_email  = filter_input(INPUT_POST, 'contact_email', FILTER_VALIDATE_EMAIL);
        $bandwidth= filter_input(INPUT_POST, 'bandwidth', FILTER_SANITIZE_SPECIAL_CHARS);
        
        if($name && $category && $c_name && $c_email && $bandwidth) {
            try {
                $pdo->beginTransaction();
                
                $stmt = $pdo->prepare("CALL RegisterInstitution(?, ?, ?, ?, ?, ?, ?, @new_id)");
                $stmt->execute([$name, $category, $c_name, $c_pos, $c_phone, $c_email, $bandwidth]);
                
                $res = $pdo->query("SELECT @new_id AS institution_id")->fetch();
                $new_inst_id = $res['institution_id'];
                
                // Auto post registration invoicing ledger line item
                $stmtBill = $pdo->prepare("CALL RecordRegistrationFee(?)");
                $stmtBill->execute([$new_inst_id]);
                
                $pdo->commit();

                header("Location: " . $_SERVER['PHP_SELF'] . "?registered=1");
                exit();
            } catch(Exception $e) {
                $pdo->rollBack();
                $message = "Transactional Core Failure: " . $e->getMessage();
                $status_type = "danger";
            }
        } else {
            $message = "Invalid or incomplete inputs provided. Validation rejected.";
            $status_type = "danger";
        }
    }
    
    if (isset($_POST['action']) && $_POST['action'] == 'post_payment') {
        $inst_id = filter_input(INPUT_POST, 'institution_id', FILTER_VALIDATE_INT);
        $bill_id = filter_input(INPUT_POST, 'bill_id', FILTER_VALIDATE_INT);
        $amount  = filter_input(INPUT_POST, 'amount_paid', FILTER_VALIDATE_FLOAT);
        $method  = filter_input(INPUT_POST, 'payment_method', FILTER_SANITIZE_SPECIAL_CHARS);
        $ref     = filter_input(INPUT_POST, 'reference_number', FILTER_SANITIZE_SPECIAL_CHARS);
        
        if($inst_id && $bill_id && $amount && $method && $ref) {
            try {
                $stmt = $pdo->prepare("CALL ProcessMonthlyPayment(?, ?, ?, ?, ?)");
                $stmt->execute([$inst_id, $bill_id, $amount, $method, $ref]);

                // Redirect so a page refresh doesn't resubmit the form and duplicate the payment
                header("Location: " . $_SERVER['PHP_SELF'] . "?paid=1");
                exit();
            } catch (Exception $e) {
                $message = "Payment Storage Execution Error: " . $e->getMessage();
                $status_type = "danger";
            }
        } else {
            $message = "Payment parameters verification failed.";
            $status_type = "danger";
        }
    }
}

// --- 4. DATA METRIC RETRIEVAL MATRIX ---
$stats = $pdo->query("SELECT COUNT(*) as total_schools, SUM(CASE WHEN registration_status='Active' THEN 1 ELSE 0 END) as active_schools FROM institutions")->fetch();
$revenue = $pdo->query("SELECT SUM(amount_paid) as total_collected FROM payments")->fetch();
$outstanding = $pdo->query("SELECT SUM(amount - discount_applied + fine_applied) as net_receivable FROM bills WHERE payment_status IN ('Unpaid', 'Overdue')")->fetch();

$schools = $pdo->query("SELECT * FROM institutions ORDER BY id DESC")->fetchAll();
$unpaid_bills = $pdo->query("SELECT b.*, i.name as institution_name FROM bills b JOIN institutions i ON b.institution_id = i.id WHERE b.payment_status IN ('Unpaid', 'Overdue')")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Azani Service Provider ISP Control Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root { --azani-blue: #0f4c81; --azani-gold: #f5a623; }
        body { background-color: #f4f6f9; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        .navbar { background-color: var(--azani-blue) !important; color: white; }
        .card-counter { box-shadow: 0 4px 8px rgba(0,0,0,0.05); border-radius: 8px; padding: 20px; color: white; }
        .bg-azani { background-color: var(--azani-blue); }
        .bg-gold { background-color: var(--azani-gold); }
        .badge-active { background-color: #2ecc71; }
        .badge-pending { background-color: #f1c40f; }
        .badge-suspended { background-color: #e74c3c; }
        .nav-tabs .nav-link.active { background-color: var(--azani-blue); color: white; border-color: var(--azani-blue); }
        @media print { .no-print { display: none; } .print-layout { width: 100%; border: 1px solid #ccc; } }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark mb-4">
    <div class="container-fluid">
        <a class="navbar-brand font-weight-bold" href="#">AZANI COMPANY NETWORK OPERATIONS CENTER</a>
    </div>
</nav>

<div class="container">
    <?php if(!empty($message)): ?>
        <div class="alert alert-<?= $status_type ?> alert-dismissible fade show" role="alert">
            <?= $message ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <!-- STATS INTERACTIVE ROW -->
    <div class="row mb-4 no-print">
        <div class="col-md-3">
            <div class="card-counter bg-azani">
                <h5>Total Institutions</h5>
                <h2><?= $stats['total_schools'] ?></h2>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card-counter bg-success">
                <h5>Active Nodes</h5>
                <h2><?= $stats['active_schools'] ?></h2>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card-counter bg-gold">
                <h5>Collected Revenue</h5>
                <h2>Ksh <?= number_format($revenue['total_collected'] ?? 0, 2) ?></h2>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card-counter bg-danger">
                <h5>Total Outstanding</h5>
                <h2>Ksh <?= number_format($outstanding['net_receivable'] ?? 0, 2) ?></h2>
            </div>
        </div>
    </div>

    <!-- MAIN VIEWWORK CONTROLLER LAYER TABS -->
    <ul class="nav nav-tabs mb-3 no-print" id="enterpriseTabs" role="tablist">
        <li class="nav-item"><button class="nav-link active" id="dash-tab" data-bs-toggle="tab" data-bs-target="#dash" type="button">Dashboard</button></li>
        <li class="nav-item"><button class="nav-link" id="reg-tab" data-bs-toggle="tab" data-bs-target="#reg" type="button">Register Client</button></li>
        <li class="nav-item"><button class="nav-link" id="pay-tab" data-bs-toggle="tab" data-bs-target="#pay" type="button">Receive Payment</button></li>
        <li class="nav-item"><button class="nav-link" id="rep-tab" data-bs-toggle="tab" data-bs-target="#rep" type="button">Financial Ledger & Reports</button></li>
    </ul>

    <div class="tab-content bg-white p-4 rounded shadow-sm print-layout" id="enterpriseTabsContent">
        
        <!-- DASHBOARD CONTAINER -->
        <div class="tab-pane fade show active" id="dash" role="tabpanel">
            <h3>Registered Core Educational Campuses</h3>
            <div class="table-responsive">
                <table class="table table-striped align-middle">
                    <thead>
                        <tr>
                            <th>ID</th><th>Campus Name</th><th>Category</th><th>Bandwidth</th><th>Contact Email</th><th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($schools as $s): ?>
                            <tr>
                                <td><?= $s['id'] ?></td>
                                <td><strong><?= $s['name'] ?></strong></td>
                                <td><?= $s['category'] ?></td>
                                <td><span class="badge bg-secondary"><?= $s['current_bandwidth'] ?></span></td>
                                <td><?= $s['contact_email'] ?></td>
                                <td>
                                    <span class="badge <?= ($s['registration_status'] == 'Active') ? 'badge-active' : (($s['registration_status'] == 'Pending') ? 'badge-pending' : 'badge-suspended') ?>">
                                        <?= $s['registration_status'] ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- NEW CLIENT PROVISIONING FORM -->
        <div class="tab-pane fade" id="reg" role="tabpanel">
            <h3>Onboard New Academic Institution</h3>
            <form action="" method="POST" class="row g-3">
                <input type="hidden" name="action" value="register_school">
                <div class="col-md-6">
                    <label class="form-label">Institution Name</label>
                    <input type="text" name="name" class="form-control" required placeholder="e.g. Kakamega High School">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Category</label>
                    <select name="category" class="form-select">
                        <option value="Primary">Primary</option>
                        <option value="Junior">Junior</option>
                        <option value="Senior">Senior</option>
                        <option value="College">College</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Contact Person Name</label>
                    <input type="text" name="contact_name" class="form-control" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Position</label>
                    <input type="text" name="contact_position" class="form-control" required placeholder="e.g., Principal">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Mobile Contact Line</label>
                    <input type="text" name="contact_phone" class="form-control" required placeholder="07xxxxxxxx">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Email Interface Address</label>
                    <input type="email" name="contact_email" class="form-control" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Target Internet Bandwidth Choice</label>
                    <select name="bandwidth" class="form-select">
                        <option value="4MBPS">4 MBPS - Ksh 15,000</option>
                        <option value="10MBPS">10 MBPS - Ksh 32,000</option>
                        <option value="20MBPS">20 MBPS - Ksh 55,000</option>
                        <option value="25MBPS">25 MBPS - Ksh 68,000</option>
                        <option value="50MBPS">50 MBPS - Ksh 950,000</option>
                    </select>
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-primary bg-azani border-0 px-4">Save and Invoice Onboarding Node</button>
                </div>
            </form>
        </div>

        <!-- PAYMENT RECORDING CONTROLLER PANEL -->
        <div class="tab-pane fade" id="pay" role="tabpanel">
            <h3>Post Transactional Clearing Settlement</h3>
            <form action="" method="POST" class="row g-3">
                <input type="hidden" name="action" value="post_payment">
                <div class="col-md-6">
                    <label class="form-label">Target Ledger Account Bill</label>
                    <select name="bill_id" class="form-select" id="bill_select" onchange="updatePaymentFields()" required>
                        <option value="">-- Choose Outstanding Invoice --</option>
                        <?php foreach($unpaid_bills as $ub): ?>
                            <option value="<?= $ub['id'] ?>" data-inst="<?= $ub['institution_id'] ?>" data-amt="<?= $ub['net_amount'] ?>">
                                INV#<?= $ub['id'] ?> - <?= $ub['institution_name'] ?> (Net: Ksh <?= number_format($ub['net_amount'], 2) ?>) [<?= $ub['bill_type'] ?>]
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <input type="hidden" name="institution_id" id="hidden_inst_id">
                <div class="col-md-6">
                    <label class="form-label">Settlement Clearing Amount (Ksh)</label>
                    <input type="number" step="0.01" name="amount_paid" id="amount_paid" class="form-control" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Payment Processing Channel</label>
                    <select name="payment_method" class="form-select">
                        <option value="M-Pesa">M-Pesa Mobile Money Ledger</option>
                        <option value="Bank Transfer">RTGS Bank Swift Wire</option>
                        <option value="Cheque">Banker's Clearing Cheque Asset</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">External Gateway Reference Key Number</label>
                    <input type="text" name="reference_number" class="form-control" required placeholder="e.g. KQA71829HB / EFT_REF_99">
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-success px-4">Execute Payment Reconciliation</button>
                </div>
            </form>
        </div>

        <!-- REVENUE MANAGEMENT AUDIT REPORT & LEDGER CONSOLE -->
        <div class="tab-pane fade" id="rep" role="tabpanel">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h3>System Performance & Aggregated Revenues</h3>
                <div class="no-print">
                    <a href="?action=export_csv" class="btn btn-secondary btn-sm">Export CSV Ledger Data</a>
                    <button onclick="window.print()" class="btn btn-dark btn-sm">Print Ledger Record Sheet</button>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-bordered align-middle">
                    <thead class="table-dark">
                        <tr>
                            <th>Institution Group</th><th>Total Invoiced Gross</th><th>Discounts Subtracted</th><th>Penalties Addendum</th><th>Net Liability Asset Base</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $rpt = $pdo->query("SELECT i.category, SUM(b.amount) as gross, SUM(b.discount_applied) as discount, SUM(b.fine_applied) as fines, SUM(b.amount - b.discount_applied + b.fine_applied) as net FROM institutions i JOIN bills b ON i.id = b.institution_id GROUP BY i.category")->fetchAll();
                        foreach($rpt as $r):
                        ?>
                        <tr>
                            <td><strong><?= $r['category'] ?> Schools Sector</strong></td>
                            <td>Ksh <?= number_format($r['gross'], 2) ?></td>
                            <td class="text-success">- Ksh <?= number_format($r['discount'], 2) ?></td>
                            <td class="text-danger">+ Ksh <?= number_format($r['fines'], 2) ?></td>
                            <td><strong>Ksh <?= number_format($r['net'], 2) ?></strong></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</div>

<script>
function updatePaymentFields() {
    var select = document.getElementById('bill_select');
    var selectedOption = select.options[select.selectedIndex];
    if(selectedOption.value !== "") {
        document.getElementById('hidden_inst_id').value = selectedOption.getAttribute('data-inst');
        document.getElementById('amount_paid').value = selectedOption.getAttribute('data-amt');
    }
}
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>