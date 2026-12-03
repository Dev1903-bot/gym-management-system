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

// Get member data
$sql = "SELECT m.*, p.plan_name, p.price FROM members m LEFT JOIN membership_plans p ON m.plan_id = p.plan_id WHERE m.member_id = ?";
$stmt = $link->prepare($sql);
$stmt->bind_param("i", $member_id);
$stmt->execute();
$result = $stmt->get_result();
$member = $result->fetch_assoc();

if (!$member) {
    redirect('members_list.php');
}

// Get recent payments
$sql = "SELECT payment_id, receipt_no, final_amount, payment_date, payment_method FROM payments WHERE member_id = ? ORDER BY payment_date DESC LIMIT 5";
$stmt = $link->prepare($sql);
$stmt->bind_param("i", $member_id);
$stmt->execute();
$payments_result = $stmt->get_result();

// Get recent attendance
$sql = "SELECT attendance_id, attendance_date, attendance_time, status FROM attendance WHERE member_id = ? ORDER BY attendance_date DESC LIMIT 5";
$stmt = $link->prepare($sql);
$stmt->bind_param("i", $member_id);
$stmt->execute();
$attendance_result = $stmt->get_result();

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Member Profile - Gym Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .profile-header {
            padding: 30px;
            margin-bottom: 30px;
            background: #111;
            color: #f4f4f1;
            border: 1px solid #2a2a2a;
            border-left: 4px solid #ed2939;
        }
        .profile-header h2 { color: #f4f4f1; }
        .profile-avatar {
            width: 90px;
            height: 90px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: #262626;
            color: #ed2939;
            font-size: 34px;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <?php $root_path = '../'; $active_menu = 'members'; include __DIR__ . '/../includes/sidebar.php'; ?>

            <!-- Main Content -->
            <div class="col-md-9">
                <!-- Top Navigation -->
                <div class="navbar-top">
                    <h2>Member Profile</h2>
                </div>

                <div class="container-fluid p-4">
                    <!-- Profile Header -->
                    <div class="profile-header">
                        <div class="row align-items-center">
                            <div class="col-md-2">
                                <div class="profile-avatar">
                                    <i class="fas fa-dumbbell" aria-hidden="true"></i>
                                </div>
                            </div>
                            <div class="col-md-10">
                                <h2><?php echo htmlspecialchars($member['full_name']); ?></h2>
                                <p class="mb-1"><strong>Member ID:</strong> <?php echo htmlspecialchars($member['member_code']); ?></p>
                                <p class="mb-0"><span class="badge bg-<?php echo ($member['status'] == 'Active') ? 'success' : (($member['status'] == 'Expired') ? 'danger' : 'warning'); ?>"><?php echo $member['status']; ?></span></p>
                            </div>
                        </div>
                    </div>

                    <!-- Personal Information -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5>Personal Information</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <p><strong>Email:</strong> <?php echo htmlspecialchars($member['email']); ?></p>
                                    <p><strong>Phone:</strong> <?php echo htmlspecialchars($member['phone']); ?></p>
                                    <p><strong>Gender:</strong> <?php echo htmlspecialchars($member['gender']); ?></p>
                                    <p><strong>Date of Birth:</strong> <?php echo $member['dob']; ?></p>
                                </div>
                                <div class="col-md-6">
                                    <p><strong>Address:</strong> <?php echo htmlspecialchars($member['address']); ?></p>
                                    <p><strong>Emergency Contact:</strong> <?php echo htmlspecialchars($member['emergency_contact'] ?: 'Not provided', ENT_QUOTES, 'UTF-8'); ?></p>
                                    <p><strong>Join Date:</strong> <?php echo $member['join_date']; ?></p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Membership Information -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5>Membership Information</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <p><strong>Plan:</strong> <?php echo htmlspecialchars($member['plan_name'] ?? 'No membership selected', ENT_QUOTES, 'UTF-8'); ?></p>
                                    <p><strong>Plan Price:</strong> <?php echo $member['price'] !== null ? '₹' . number_format((float) $member['price'], 2) : '—'; ?></p>
                                </div>
                                <div class="col-md-6">
                                    <p><strong>Membership Start:</strong> <?php echo htmlspecialchars($member['membership_start'] ?? '—', ENT_QUOTES, 'UTF-8'); ?></p>
                                    <p><strong>Membership End:</strong> <?php echo htmlspecialchars($member['membership_end'] ?? '—', ENT_QUOTES, 'UTF-8'); ?></p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Recent Payments -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5>Recent Payments</h5>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th>Receipt No</th>
                                            <th>Amount</th>
                                            <th>Method</th>
                                            <th>Date</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        if ($payments_result->num_rows > 0) {
                                            while ($payment = $payments_result->fetch_assoc()) {
                                                echo "<tr>";
                                                echo "<td>" . htmlspecialchars($payment['receipt_no']) . "</td>";
                                                echo "<td>₹" . number_format($payment['final_amount'], 2) . "</td>";
                                                echo "<td>" . htmlspecialchars($payment['payment_method']) . "</td>";
                                                echo "<td>" . $payment['payment_date'] . "</td>";
                                                echo "</tr>";
                                            }
                                        } else {
                                            echo "<tr><td colspan='4' class='text-center'>No payments found</td></tr>";
                                        }
                                        ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Recent Attendance -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5>Recent Attendance</h5>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th>Date</th>
                                            <th>Time</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        if ($attendance_result->num_rows > 0) {
                                            while ($attendance = $attendance_result->fetch_assoc()) {
                                                $status_badge = ($attendance['status'] == 'Present') ? '<span class="badge bg-success">Present</span>' : '<span class="badge bg-danger">Absent</span>';
                                                echo "<tr>";
                                                echo "<td>" . $attendance['attendance_date'] . "</td>";
                                                echo "<td>" . $attendance['attendance_time'] . "</td>";
                                                echo "<td>" . $status_badge . "</td>";
                                                echo "</tr>";
                                            }
                                        } else {
                                            echo "<tr><td colspan='3' class='text-center'>No attendance records found</td></tr>";
                                        }
                                        ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="d-flex gap-2">
                        <a href="edit_member.php?id=<?php echo $member['member_id']; ?>" class="btn btn-warning"><i class="fas fa-edit"></i> Edit</a>
                        <a href="members_list.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back</a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
