<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/functions.php';

if (!isAdmin()) {
    redirect('../../auth/login.php');
}

$payment_id = (int) ($_GET['id'] ?? 0);
if ($payment_id < 1) {
    redirect('payments_list.php');
}

try {
    $link->begin_transaction();
    $lookup = $link->prepare('SELECT member_id FROM payments WHERE payment_id = ?');
    $lookup->bind_param('i', $payment_id);
    $lookup->execute();
    $payment = $lookup->get_result()->fetch_assoc();
    if (!$payment) {
        throw new RuntimeException('The payment no longer exists.');
    }

    $remove = $link->prepare('DELETE FROM payments WHERE payment_id = ?');
    $remove->bind_param('i', $payment_id);
    if (!$remove->execute()) {
        throw new RuntimeException('The payment could not be deleted.');
    }

    $member_id = (int) $payment['member_id'];
    $latest_query = $link->prepare('SELECT p.plan_id, p.payment_date, pl.duration_days FROM payments p JOIN membership_plans pl ON pl.plan_id = p.plan_id WHERE p.member_id = ? ORDER BY p.payment_date DESC, p.payment_id DESC LIMIT 1');
    $latest_query->bind_param('i', $member_id);
    $latest_query->execute();
    $latest = $latest_query->get_result()->fetch_assoc();

    if ($latest) {
        $membership_start = $latest['payment_date'];
        $membership_end = date('Y-m-d', strtotime('+' . (int) $latest['duration_days'] . ' days', strtotime($membership_start)));
        $status = $membership_end < date('Y-m-d') ? 'Expired' : 'Active';
        $update = $link->prepare('UPDATE members SET plan_id = ?, membership_start = ?, membership_end = ?, status = ? WHERE member_id = ?');
        $update->bind_param('isssi', $latest['plan_id'], $membership_start, $membership_end, $status, $member_id);
    } else {
        $update = $link->prepare("UPDATE members SET plan_id = NULL, membership_start = NULL, membership_end = NULL, status = 'Inactive' WHERE member_id = ?");
        $update->bind_param('i', $member_id);
    }
    if (!$update->execute()) {
        throw new RuntimeException('The membership could not be reconciled.');
    }
    $link->commit();
    showAlert('success', 'Payment deleted', 'The member’s plan was reconciled with the remaining payment history.');
} catch (Throwable $error) {
    $link->rollback();
    showAlert('error', 'Payment not deleted', 'The payment and membership were left unchanged. Try again.');
}

redirect('payments_list.php');
