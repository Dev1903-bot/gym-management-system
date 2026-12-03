<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/functions.php';

if (!isAdmin()) {
    redirect('../../auth/login.php');
}

$payment_id = $_GET['id'] ?? null;
if (!$payment_id) {
    redirect('payments_list.php');
}

// Get payment data
$sql = "SELECT p.*, m.member_code, m.full_name, m.email, m.phone, pl.plan_name FROM payments p JOIN members m ON p.member_id = m.member_id JOIN membership_plans pl ON p.plan_id = pl.plan_id WHERE p.payment_id = ?";
$stmt = $link->prepare($sql);
$stmt->bind_param("i", $payment_id);
$stmt->execute();
$result = $stmt->get_result();
$payment = $result->fetch_assoc();

if (!$payment) {
    redirect('payments_list.php');
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Receipt - Gym Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../../assets/css/style.css">
    <style>
        .receipt {
            background: white;
            padding: 40px;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            max-width: 600px;
            margin: 20px auto;
        }
        .receipt-header {
            text-align: center;
            border-bottom: 2px solid #667eea;
            padding-bottom: 20px;
            margin-bottom: 20px;
        }
        .receipt-title {
            font-size: 24px;
            font-weight: bold;
            color: #667eea;
        }
        .receipt-row {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid #eee;
        }
        .receipt-row.total {
            border-bottom: 2px solid #667eea;
            font-weight: bold;
            font-size: 18px;
            padding: 15px 0;
        }
        .receipt-label {
            font-weight: bold;
            color: #333;
        }
        .receipt-value {
            color: #666;
        }
        @media print {
            body {
                margin: 0;
                padding: 0;
            }
            .no-print {
                display: none;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="receipt">
            <!-- Receipt Header -->
            <div class="receipt-header">
                <div class="receipt-title">GYM MANAGEMENT SYSTEM</div>
                <p style="margin: 5px 0; color: #666;">Payment Receipt</p>
            </div>

            <!-- Receipt Number and Date -->
            <div class="receipt-row">
                <span class="receipt-label">Receipt No:</span>
                <span class="receipt-value"><?php echo htmlspecialchars($payment['receipt_no']); ?></span>
            </div>
            <div class="receipt-row">
                <span class="receipt-label">Date:</span>
                <span class="receipt-value"><?php echo $payment['payment_date']; ?></span>
            </div>

            <hr>

            <!-- Member Information -->
            <div class="receipt-row">
                <span class="receipt-label">Member ID:</span>
                <span class="receipt-value"><?php echo htmlspecialchars($payment['member_code']); ?></span>
            </div>
            <div class="receipt-row">
                <span class="receipt-label">Member Name:</span>
                <span class="receipt-value"><?php echo htmlspecialchars($payment['full_name']); ?></span>
            </div>
            <div class="receipt-row">
                <span class="receipt-label">Email:</span>
                <span class="receipt-value"><?php echo htmlspecialchars($payment['email']); ?></span>
            </div>
            <div class="receipt-row">
                <span class="receipt-label">Phone:</span>
                <span class="receipt-value"><?php echo htmlspecialchars($payment['phone']); ?></span>
            </div>

            <hr>

            <!-- Payment Details -->
            <div class="receipt-row">
                <span class="receipt-label">Plan:</span>
                <span class="receipt-value"><?php echo htmlspecialchars($payment['plan_name']); ?></span>
            </div>
            <div class="receipt-row">
                <span class="receipt-label">Amount:</span>
                <span class="receipt-value">₹<?php echo number_format($payment['amount'], 2); ?></span>
            </div>
            <div class="receipt-row">
                <span class="receipt-label">Discount:</span>
                <span class="receipt-value">-₹<?php echo number_format($payment['discount'], 2); ?></span>
            </div>
            <div class="receipt-row">
                <span class="receipt-label">Tax:</span>
                <span class="receipt-value">+₹<?php echo number_format($payment['tax'], 2); ?></span>
            </div>
            <div class="receipt-row total">
                <span class="receipt-label">Final Amount:</span>
                <span class="receipt-value">₹<?php echo number_format($payment['final_amount'], 2); ?></span>
            </div>

            <hr>

            <!-- Payment Method -->
            <div class="receipt-row">
                <span class="receipt-label">Payment Method:</span>
                <span class="receipt-value"><?php echo htmlspecialchars($payment['payment_method']); ?></span>
            </div>
            <?php if (!empty($payment['transaction_id'])): ?>
            <div class="receipt-row">
                <span class="receipt-label">Transaction ID:</span>
                <span class="receipt-value"><?php echo htmlspecialchars($payment['transaction_id']); ?></span>
            </div>
            <?php endif; ?>
            <?php if (!empty($payment['remarks'])): ?>
            <div class="receipt-row">
                <span class="receipt-label">Remarks:</span>
                <span class="receipt-value"><?php echo htmlspecialchars($payment['remarks']); ?></span>
            </div>
            <?php endif; ?>

            <hr>

            <!-- Footer -->
            <div style="text-align: center; margin-top: 30px; color: #999; font-size: 12px;">
                <p>Thank you for your payment!</p>
                <p>This is a computer-generated receipt.</p>
            </div>
        </div>

        <!-- Action Buttons -->
        <div class="text-center mt-4 no-print">
            <button class="btn btn-primary" onclick="window.print()"><i class="fas fa-print"></i> Print</button>
            <a href="payments_list.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back</a>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
