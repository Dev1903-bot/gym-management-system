<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!isMember()) {
    redirect('../auth/login.php');
}

$plans = $link->query("SELECT plan_id, plan_name, duration_type, duration_days, price, description FROM membership_plans WHERE status = 'Active' ORDER BY price");
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Choose a Membership | Iron District</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<header class="navbar-top d-flex justify-content-between align-items-center"><h1 class="h3 mb-0">Choose a membership</h1><a class="btn btn-outline-light" href="member_dashboard.php">Back to dashboard</a></header>
<main class="container py-5">
    <p class="text-muted mb-4">Choose a plan to review your order and continue to payment. Your membership will not start unless checkout succeeds.</p>
    <div class="row g-4">
        <?php if ($plans && $plans->num_rows > 0): ?>
            <?php while ($plan = $plans->fetch_assoc()): ?>
                <div class="col-md-6 col-lg-4"><article class="card plan-card h-100"><div class="card-body d-flex flex-column">
                    <p class="text-danger text-uppercase small fw-bold mb-2"><?= htmlspecialchars($plan['duration_type'], ENT_QUOTES, 'UTF-8') ?></p>
                    <h2 class="h4"><?= htmlspecialchars($plan['plan_name'], ENT_QUOTES, 'UTF-8') ?></h2>
                    <p class="display-6 fw-bold">₹<?= number_format((float) $plan['price'], 2) ?></p>
                    <p class="text-muted"><?= htmlspecialchars($plan['description'] ?: ($plan['duration_days'] . ' days of gym access'), ENT_QUOTES, 'UTF-8') ?></p>
                    <form class="mt-auto" method="get" action="add_payment.php"><input type="hidden" name="plan_id" value="<?= (int) $plan['plan_id'] ?>"><button class="btn btn-primary w-100" type="submit">Continue to payment</button></form>
                </div></article></div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="col-12"><div class="alert alert-secondary">There are no active membership plans right now.</div></div>
        <?php endif; ?>
    </div>
</main>
</body>
</html>
