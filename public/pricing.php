<?php
require_once __DIR__ . '/../config/database.php';
$pageTitle = 'Pricing';
$eyebrow = 'Memberships';
$heading = 'Choose a plan that fits.';
$intro = 'Compare the gym’s currently available plans and durations. Sign in to choose a membership and continue to checkout.';
$plan_result = $link->query("SELECT plan_name, duration_type, duration_days, price, description FROM membership_plans WHERE status = 'Active' ORDER BY price ASC, duration_days ASC");
$plans = $plan_result ? $plan_result->fetch_all(MYSQLI_ASSOC) : [];
$sections = [
    ['See current prices', 'Plans and prices below are loaded from the active membership list, so the public page stays aligned with the choices available at checkout.'],
    ['Choose after signing in', 'A signed-in member selects a plan and is taken to the payment step. The membership is not activated if checkout is declined.'],
    ['Need help choosing?', 'Ask the gym team about plan access, duration and whether a particular option is right for your training routine.'],
];
require __DIR__ . '/marketing_detail.php';
