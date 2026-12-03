<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!isMember()) {
    redirect('../auth/login.php');
}

$member_id = (int) $_SESSION['id'];
$plan_id = (int) ($_POST['plan_id'] ?? $_GET['plan_id'] ?? 0);
$errors = [];
$notice = '';

$plan_query = $link->prepare("SELECT plan_id, plan_name, duration_days, price, description FROM membership_plans WHERE plan_id = ? AND status = 'Active'");
$plan_query->bind_param('i', $plan_id);
$plan_query->execute();
$plan = $plan_query->get_result()->fetch_assoc();
if (!$plan) {
    showAlert('error', 'Plan unavailable', 'Choose one of the current membership plans.');
    redirect('purchase_membership.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfTokenIsValid($_POST['csrf_token'] ?? null)) {
        $errors[] = 'This checkout has expired. Reload the page and try again.';
    } elseif (($_POST['payment_action'] ?? '') === 'decline') {
        $notice = 'Payment was not successful. No payment record or membership change was made.';
    } elseif (($_POST['payment_action'] ?? '') !== 'success') {
        $errors[] = 'Choose a checkout action to continue.';
    } else {
        $receipt_no = generateUniqueCode('REC', 'payments', 'receipt_no', 6, $link);
        $transaction_id = 'DEMO-' . strtoupper(bin2hex(random_bytes(6)));
        $payment_date = date('Y-m-d');
        $amount = (string) $plan['price'];
        $duration_days = (int) $plan['duration_days'];
        $membership_start = $payment_date;
        $membership_end = date('Y-m-d', strtotime('+' . $duration_days . ' days', strtotime($membership_start)));

        try {
            $link->begin_transaction();
            $payment = $link->prepare("INSERT INTO payments (receipt_no, member_id, plan_id, amount, discount, tax, final_amount, payment_method, transaction_id, payment_date, remarks) VALUES (?, ?, ?, ?, 0, 0, ?, 'Online', ?, ?, 'Successful demo checkout; no real payment was processed.')");
            $payment->bind_param('siisdss', $receipt_no, $member_id, $plan_id, $amount, $amount, $transaction_id, $payment_date);
            if (!$payment->execute()) {
                throw new RuntimeException('The payment record could not be saved.');
            }

            $membership = $link->prepare("UPDATE members SET plan_id = ?, membership_start = ?, membership_end = ?, status = 'Active' WHERE member_id = ?");
            $membership->bind_param('issi', $plan_id, $membership_start, $membership_end, $member_id);
            if (!$membership->execute()) {
                throw new RuntimeException('The membership could not be activated.');
            }

            $link->commit();
            showAlert('success', 'Payment successful', 'Your membership is active. Receipt: ' . $receipt_no);
            redirect('member_dashboard.php');
        } catch (Throwable $error) {
            $link->rollback();
            $errors[] = 'Checkout could not be completed. No membership was activated. Please try again.';
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Payment | Iron District</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<header class="navbar-top d-flex justify-content-between align-items-center"><h1 class="h3 mb-0">Payment</h1><a class="btn btn-outline-light" href="purchase_membership.php">Change plan</a></header>
<main class="container py-5" style="max-width:760px">
    <?php foreach ($errors as $error): ?><div class="alert alert-danger"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div><?php endforeach; ?>
    <?php if ($notice !== ''): ?><div class="alert alert-warning"><?= htmlspecialchars($notice, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
    <section class="card"><div class="card-body p-4">
        <p class="text-danger text-uppercase small fw-bold">Order summary</p>
        <h2><?= htmlspecialchars($plan['plan_name'], ENT_QUOTES, 'UTF-8') ?></h2>
        <p class="text-muted"><?= htmlspecialchars($plan['description'] ?: ($plan['duration_days'] . ' days of gym access'), ENT_QUOTES, 'UTF-8') ?></p>
        <p class="display-6 fw-bold">₹<?= number_format((float) $plan['price'], 2) ?></p>
        <div class="alert alert-info">Demo payment simulation. Select an option below to proceed.</div>
        <form method="post" class="d-flex flex-wrap gap-2"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>"><input type="hidden" name="plan_id" value="<?= (int) $plan['plan_id'] ?>">
            <button class="btn btn-primary" type="submit" name="payment_action" value="success">Pay Now</button>
            <button class="btn btn-outline-danger" type="submit" name="payment_action" value="decline">Cancel</button>
        </form>
    </div></section>
</main>
</body>
</html>
