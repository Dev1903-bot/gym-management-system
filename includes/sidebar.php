<?php
// admin sidebar
$root_path   = $root_path ?? '../';
$active_menu = $active_menu ?? '';
?>
<div class="col-md-3 sidebar">
    <h4 class="sidebar-brand">
        <i class="fas fa-dumbbell"></i> Gym Admin
    </h4>
    <a href="<?= $root_path ?>admin/dashboard.php" class="<?= $active_menu === 'dashboard' ? 'active' : '' ?>">
        <i class="fas fa-chart-line"></i> Dashboard
    </a>
    <a href="<?= $root_path ?>members/members_list.php" class="<?= $active_menu === 'members' ? 'active' : '' ?>">
        <i class="fas fa-users"></i> Members
    </a>
    <a href="<?= $root_path ?>members/add_member.php" class="<?= $active_menu === 'add_member' ? 'active' : '' ?>">
        <i class="fas fa-user-plus"></i> Add Member
    </a>
    <a href="<?= $root_path ?>admin/plans/plans_list.php" class="<?= $active_menu === 'plans' ? 'active' : '' ?>">
        <i class="fas fa-list"></i> Membership Plans
    </a>
    <a href="<?= $root_path ?>admin/attendance/attendance.php" class="<?= $active_menu === 'attendance' ? 'active' : '' ?>">
        <i class="fas fa-calendar-check"></i> Attendance
    </a>
    <a href="<?= $root_path ?>trainers/trainer_list.php" class="<?= $active_menu === 'trainers' ? 'active' : '' ?>">
        <i class="fas fa-user-tie"></i> Trainers
    </a>
    <a href="<?= $root_path ?>admin/payments/payments_list.php" class="<?= $active_menu === 'payments' ? 'active' : '' ?>">
        <i class="fas fa-money-bill"></i> Payments
    </a>
    <a href="<?= $root_path ?>admin/reports/reports.php" class="<?= $active_menu === 'reports' ? 'active' : '' ?>">
        <i class="fas fa-file-alt"></i> Reports
    </a>
    <hr>
    <a href="<?= $root_path ?>auth/logout.php">
        <i class="fas fa-sign-out-alt"></i> Logout
    </a>
</div>
