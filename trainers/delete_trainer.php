<?php
// delete trainer
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!isAdmin()) {
    redirect('../auth/login.php');
}

$id = (int)($_GET['id'] ?? 0);

if ($id > 0) {
    $stmt = $link->prepare("DELETE FROM trainers WHERE trainer_id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
}

redirect('trainer_list.php');
?>
