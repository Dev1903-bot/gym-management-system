<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/functions.php';

if (!isAdmin()) {
    redirect('../../auth/login.php');
}

$plan_id = $_GET['id'] ?? null;
if (!$plan_id) {
    redirect('plans_list.php');
}

// Delete plan
$sql = "DELETE FROM membership_plans WHERE plan_id = ?";
$stmt = $link->prepare($sql);
$stmt->bind_param("i", $plan_id);

if ($stmt->execute()) {
    showAlert("success", "Success!", "Plan deleted successfully");
} else {
    showAlert("error", "Error!", "Failed to delete plan");
}

redirect('plans_list.php');
?>
