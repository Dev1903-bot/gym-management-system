<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/functions.php';

if (!isAdmin()) {
    redirect('../../auth/login.php');
}

$errors = [];
$form_data = [];
$payment_methods = ['Cash', 'UPI', 'Card', 'Online'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $member_id = (int) ($_POST['member_id'] ?? 0);
    $plan_id = (int) ($_POST['plan_id'] ?? 0);
    $amount = (float) ($_POST['amount'] ?? 0);
    $discount = (float) ($_POST['discount'] ?? 0);
    $tax = (float) ($_POST['tax'] ?? 0);
    $payment_method = trim($_POST['payment_method'] ?? '');
    $transaction_id = trim($_POST['transaction_id'] ?? '');
    $remarks = trim($_POST['remarks'] ?? '');
    $form_data = compact('member_id', 'plan_id', 'amount', 'discount', 'tax', 'payment_method', 'transaction_id', 'remarks');

    if ($member_id < 1) $errors[] = 'Choose a member.';
    if ($plan_id < 1) $errors[] = 'Choose a plan.';
    if ($amount <= 0 || !is_finite($amount)) $errors[] = 'Enter an amount greater than zero.';
    if ($discount < 0 || $discount > $amount) $errors[] = 'The discount must be between zero and the amount.';
    if ($tax < 0 || !is_finite($tax)) $errors[] = 'Tax cannot be negative.';
    if (!in_array($payment_method, $payment_methods, true)) $errors[] = 'Choose a valid payment method.';

    if (!$errors) {
        $plan_lookup = $link->prepare("SELECT duration_days FROM membership_plans WHERE plan_id = ? AND status = 'Active'");
        $plan_lookup->bind_param('i', $plan_id);
        $plan_lookup->execute();
        $plan = $plan_lookup->get_result()->fetch_assoc();
        $member_lookup = $link->prepare('SELECT member_id FROM members WHERE member_id = ?');
        $member_lookup->bind_param('i', $member_id);
        $member_lookup->execute();
        $member_exists = $member_lookup->get_result()->num_rows === 1;

        if (!$plan || !$member_exists) {
            $errors[] = 'The selected member or plan is no longer available.';
        } else {
            $final_amount = $amount - $discount + $tax;
            $receipt_no = generateUniqueCode('REC', 'payments', 'receipt_no', 6, $link);
            $payment_date = date('Y-m-d');
            $membership_start = $payment_date;
            $membership_end = date('Y-m-d', strtotime('+' . (int) $plan['duration_days'] . ' days', strtotime($membership_start)));

            try {
                $link->begin_transaction();
                $insert = $link->prepare("INSERT INTO payments (receipt_no, member_id, plan_id, amount, discount, tax, final_amount, payment_method, transaction_id, payment_date, remarks) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NULLIF(?, ''), ?, ?)");
                $insert->bind_param('siiddddssss', $receipt_no, $member_id, $plan_id, $amount, $discount, $tax, $final_amount, $payment_method, $transaction_id, $payment_date, $remarks);
                if (!$insert->execute()) throw new RuntimeException('Payment could not be saved.');

                $activate = $link->prepare("UPDATE members SET plan_id = ?, membership_start = ?, membership_end = ?, status = 'Active' WHERE member_id = ?");
                $activate->bind_param('issi', $plan_id, $membership_start, $membership_end, $member_id);
                if (!$activate->execute()) throw new RuntimeException('Membership could not be activated.');
                $link->commit();
                showAlert('success', 'Payment added', 'Receipt: ' . $receipt_no . '. The selected membership is active.');
                redirect('payments_list.php');
            } catch (Throwable $error) {
                $link->rollback();
                $errors[] = 'The payment was not recorded and the membership was not changed. Please try again.';
            }
        }
    }
}

$members_result = $link->query("SELECT member_id, member_code, full_name FROM members ORDER BY full_name");
$plans_result = $link->query("SELECT plan_id, plan_name, price FROM membership_plans WHERE status = 'Active' ORDER BY plan_name");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Payment - Gym Management</title>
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
                    <h2>Add Payment</h2>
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
                                        <label for="member_id" class="form-label">Member *</label>
                                        <select class="form-select" id="member_id" name="member_id" required>
                                            <option value="">Select Member</option>
                                            <?php while ($member = mysqli_fetch_assoc($members_result)): ?>
                                                <option value="<?php echo $member['member_id']; ?>" <?php echo ($form_data['member_id'] ?? '') == $member['member_id'] ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($member['member_code'] . ' - ' . $member['full_name']); ?>
                                                </option>
                                            <?php endwhile; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="plan_id" class="form-label">Plan *</label>
                                        <select class="form-select" id="plan_id" name="plan_id" required onchange="updateAmount()">
                                            <option value="">Select Plan</option>
                                            <?php 
                                            mysqli_data_seek($plans_result, 0);
                                            while ($plan = mysqli_fetch_assoc($plans_result)): ?>
                                                <option value="<?php echo $plan['plan_id']; ?>" data-price="<?php echo $plan['price']; ?>" <?php echo ($form_data['plan_id'] ?? '') == $plan['plan_id'] ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($plan['plan_name'] . ' - ₹' . number_format($plan['price'], 2)); ?>
                                                </option>
                                            <?php endwhile; ?>
                                        </select>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-3 mb-3">
                                        <label for="amount" class="form-label">Amount (₹) *</label>
                                        <input type="number" class="form-control" id="amount" name="amount" step="0.01" value="<?php echo htmlspecialchars($form_data['amount'] ?? ''); ?>" required onchange="calculateFinal()">
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label for="discount" class="form-label">Discount (₹)</label>
                                        <input type="number" class="form-control" id="discount" name="discount" step="0.01" value="<?php echo htmlspecialchars($form_data['discount'] ?? '0'); ?>" onchange="calculateFinal()">
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label for="tax" class="form-label">Tax (₹)</label>
                                        <input type="number" class="form-control" id="tax" name="tax" step="0.01" value="<?php echo htmlspecialchars($form_data['tax'] ?? '0'); ?>" onchange="calculateFinal()">
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label for="final_amount" class="form-label">Final Amount (₹)</label>
                                        <div class="input-group"><span class="input-group-text">₹</span><input type="text" class="form-control" id="final_amount" disabled value="0.00"></div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="payment_method" class="form-label">Payment Method *</label>
                                        <select class="form-select" id="payment_method" name="payment_method" required>
                                            <option value="">Select Method</option>
                                            <option value="Cash" <?php echo ($form_data['payment_method'] ?? '') == 'Cash' ? 'selected' : ''; ?>>Cash</option>
                                            <option value="UPI" <?php echo ($form_data['payment_method'] ?? '') == 'UPI' ? 'selected' : ''; ?>>UPI</option>
                                            <option value="Card" <?php echo ($form_data['payment_method'] ?? '') == 'Card' ? 'selected' : ''; ?>>Card</option>
                                            <option value="Online" <?php echo ($form_data['payment_method'] ?? '') == 'Online' ? 'selected' : ''; ?>>Online</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="transaction_id" class="form-label">Transaction ID</label>
                                        <input type="text" class="form-control" id="transaction_id" name="transaction_id" value="<?php echo htmlspecialchars($form_data['transaction_id'] ?? ''); ?>">
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label for="remarks" class="form-label">Remarks</label>
                                    <textarea class="form-control" id="remarks" name="remarks" rows="3"><?php echo htmlspecialchars($form_data['remarks'] ?? ''); ?></textarea>
                                </div>

                                <div class="d-flex gap-2">
                                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Add Payment</button>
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
        function updateAmount() {
            const planSelect = document.getElementById('plan_id');
            const selectedOption = planSelect.options[planSelect.selectedIndex];
            const price = selectedOption.getAttribute('data-price');
            if (price) {
                document.getElementById('amount').value = price;
                calculateFinal();
            }
        }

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
