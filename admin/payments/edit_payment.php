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
$sql = "SELECT * FROM payments WHERE payment_id = ?";
$stmt = $link->prepare($sql);
$stmt->bind_param("i", $payment_id);
$stmt->execute();
$result = $stmt->get_result();
$payment = $result->fetch_assoc();

if (!$payment) {
    redirect('payments_list.php');
}

$errors = [];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $amount = trim($_POST["amount"] ?? "");
    $discount = trim($_POST["discount"] ?? "0");
    $tax = trim($_POST["tax"] ?? "0");
    $payment_method = trim($_POST["payment_method"] ?? "");
    $transaction_id = trim($_POST["transaction_id"] ?? "");
    $remarks = trim($_POST["remarks"] ?? "");

    // Validation
    if (!is_numeric($amount) || (float) $amount <= 0) $errors[] = "Amount must be greater than zero";
    if (!is_numeric($discount) || (float) $discount < 0 || (float) $discount > (float) $amount) $errors[] = "Discount must be between zero and the amount";
    if (!is_numeric($tax) || (float) $tax < 0) $errors[] = "Tax cannot be negative";
    if (!in_array($payment_method, ['Cash', 'UPI', 'Card', 'Online'], true)) $errors[] = "Choose a valid payment method";

    if (empty($errors)) {
        $final_amount = $amount - $discount + $tax;
        
        $amount_safe = mysqli_real_escape_string($link, $amount);
        $discount_safe = mysqli_real_escape_string($link, $discount);
        $tax_safe = mysqli_real_escape_string($link, $tax);
        $final_amount_safe = mysqli_real_escape_string($link, $final_amount);
        $payment_method_safe = mysqli_real_escape_string($link, $payment_method);
        $transaction_id_safe = mysqli_real_escape_string($link, $transaction_id);
        $remarks_safe = mysqli_real_escape_string($link, $remarks);

        $sql = "UPDATE payments SET amount = '$amount_safe', discount = '$discount_safe', tax = '$tax_safe', final_amount = '$final_amount_safe', payment_method = '$payment_method_safe', transaction_id = '$transaction_id_safe', remarks = '$remarks_safe' WHERE payment_id = $payment_id";

        if (mysqli_query($link, $sql)) {
            showAlert("success", "Success!", "Payment updated successfully");
            redirect("payments_list.php");
        } else {
            $errors[] = "Error updating payment: " . mysqli_error($link);
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Payment - Gym Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../../assets/css/style.css">
    
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <?php $root_path = '../../'; $active_menu = 'payments'; include __DIR__ . '/../../includes/sidebar.php'; ?>

            <!-- Main Content -->
            <div class="col-md-9">
                <!-- Top Navigation -->
                <div class="navbar-top">
                    <h2>Edit Payment</h2>
                </div>

                <div class="container-fluid p-4">
                    <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <?php foreach ($errors as $error): ?>
                            <div><?php echo htmlspecialchars($error); ?></div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>

                    <div class="card">
                        <div class="card-body">
                            <form method="POST" id="paymentForm">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Receipt No</label>
                                        <input type="text" class="form-control" value="<?php echo htmlspecialchars($payment['receipt_no']); ?>" disabled>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Payment Date</label>
                                        <input type="text" class="form-control" value="<?php echo $payment['payment_date']; ?>" disabled>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-3 mb-3">
                                        <label for="amount" class="form-label">Amount (₹) *</label>
                                        <input type="number" class="form-control" id="amount" name="amount" step="0.01" value="<?php echo $payment['amount']; ?>" required onchange="calculateFinal()">
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label for="discount" class="form-label">Discount (₹)</label>
                                        <input type="number" class="form-control" id="discount" name="discount" step="0.01" value="<?php echo $payment['discount']; ?>" onchange="calculateFinal()">
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label for="tax" class="form-label">Tax (₹)</label>
                                        <input type="number" class="form-control" id="tax" name="tax" step="0.01" value="<?php echo $payment['tax']; ?>" onchange="calculateFinal()">
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label for="final_amount" class="form-label">Final Amount (₹)</label>
                                        <div class="input-group"><span class="input-group-text">₹</span><input type="text" class="form-control" id="final_amount" disabled value="<?php echo number_format($payment['final_amount'], 2); ?>"></div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="payment_method" class="form-label">Payment Method *</label>
                                        <select class="form-select" id="payment_method" name="payment_method" required>
                                            <option value="Cash" <?php echo $payment['payment_method'] == 'Cash' ? 'selected' : ''; ?>>Cash</option>
                                            <option value="UPI" <?php echo $payment['payment_method'] == 'UPI' ? 'selected' : ''; ?>>UPI</option>
                                            <option value="Card" <?php echo $payment['payment_method'] == 'Card' ? 'selected' : ''; ?>>Card</option>
                                            <option value="Online" <?php echo $payment['payment_method'] == 'Online' ? 'selected' : ''; ?>>Online</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="transaction_id" class="form-label">Transaction ID</label>
                                        <input type="text" class="form-control" id="transaction_id" name="transaction_id" value="<?php echo htmlspecialchars($payment['transaction_id']); ?>">
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label for="remarks" class="form-label">Remarks</label>
                                    <textarea class="form-control" id="remarks" name="remarks" rows="3"><?php echo htmlspecialchars($payment['remarks']); ?></textarea>
                                </div>

                                <div class="d-flex gap-2">
                                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Update Payment</button>
                                    <a href="payments_list.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back</a>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function calculateFinal() {
            const amount = parseFloat(document.getElementById('amount').value) || 0;
            const discount = parseFloat(document.getElementById('discount').value) || 0;
            const tax = parseFloat(document.getElementById('tax').value) || 0;
            const final = amount - discount + tax;
            document.getElementById('final_amount').value = final.toFixed(2);
        }
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
