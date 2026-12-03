<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!isAdmin()) {
    redirect('../auth/login.php');
}

$member_id = $_GET['id'] ?? null;
if (!$member_id) {
    redirect('members_list.php');
}

// Delete member
$sql = "DELETE FROM members WHERE member_id = ?";
$stmt = $link->prepare($sql);
$stmt->bind_param("i", $member_id);

if ($stmt->execute()) {
    showAlert("success", "Success!", "Member deleted successfully");
} else {
    showAlert("error", "Error!", "Failed to delete member");
}

redirect('members_list.php');
?>
