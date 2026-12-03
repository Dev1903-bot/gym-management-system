<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!isMember()) {
    redirect('../auth/login.php');
}

$member_id = $_SESSION["id"];


// Get member data
$sql = "SELECT m.*, p.plan_name, p.price, t.full_name AS trainer_name, t.specialization AS trainer_specialization, t.phone AS trainer_phone, t.email AS trainer_email, t.experience_years AS trainer_experience, t.bio AS trainer_bio FROM members m LEFT JOIN membership_plans p ON m.plan_id = p.plan_id LEFT JOIN trainers t ON m.trainer_id = t.trainer_id WHERE m.member_id = ?";
$stmt = $link->prepare($sql);
$stmt->bind_param("i", $member_id);
$stmt->execute();
$result = $stmt->get_result();
$member = $result->fetch_assoc();

// Calculate days until expiry
$days_until_expiry = 0;
if ($member['membership_end']) {
    $today = new DateTime();
    $expiry_date = new DateTime($member['membership_end']);
    $interval = $today->diff($expiry_date);
    $days_until_expiry = $interval->days;
}

// Get attendance statistics
$sql = "SELECT COUNT(*) as count FROM attendance WHERE member_id = ? AND status = 'Present'";
$stmt = $link->prepare($sql);
$stmt->bind_param("i", $member_id);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();
$total_attendance = $row['count'];

// Get recent attendance
$sql = "SELECT attendance_date, attendance_time, status FROM attendance WHERE member_id = ? ORDER BY attendance_date DESC LIMIT 5";
$stmt = $link->prepare($sql);
$stmt->bind_param("i", $member_id);
$stmt->execute();
$attendance_result = $stmt->get_result();

// Get payment history
$sql = "SELECT payment_id, receipt_no, final_amount, payment_date, payment_method FROM payments WHERE member_id = ? ORDER BY payment_date DESC LIMIT 5";
$stmt = $link->prepare($sql);
$stmt->bind_param("i", $member_id);
$stmt->execute();
$payments_result = $stmt->get_result();

// Get total spent
$sql = "SELECT SUM(final_amount) as total FROM payments WHERE member_id = ?";
$stmt = $link->prepare($sql);
$stmt->bind_param("i", $member_id);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();
$total_spent = $row['total'] ?? 0;

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Member Dashboard - Gym Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .member-header {
            background: #111111; border-left: 4px solid #ed2939;
            color: white;
            padding: 30px;
            border-radius: 10px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: #111111; border-left: 4px solid #ed2939;
            color: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s;
        }
        .stat-card:hover {
            transform: translateY(-5px);
        }
        .stat-card h6 {
            font-size: 12px;
            text-transform: uppercase;
            opacity: 0.9;
        }
        .stat-card h3 {
            font-size: 28px;
            font-weight: bold;
            margin-top: 10px;
        }
        .navbar-top {
            background: #111111; border-left: 4px solid #ed2939;
            color: white;
            padding: 15px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .profile-avatar {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background-color: rgba(255, 255, 255, 0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 30px;
        }
        .status-badge {
            display: inline-block;
            padding: 5px 15px;
            border-radius: 20px;
            font-weight: bold;
            margin-top: 10px;
        }
        .status-active {
            background-color: #43e97b;
            color: white;
        }
        .status-expired {
            background-color: #fa709a;
            color: white;
        }
    </style>
</head>
<body>
    <!-- Top Navigation -->
    <div class="navbar-top">
        <h2>Member Dashboard</h2>
        <a href="../auth/logout.php" class="btn btn-light"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </div>

    <div class="container mt-5">
        <!-- Member Profile Header -->
        <div class="member-header">
            <div class="row align-items-center">
                <div class="col-md-2">
                    <div class="profile-avatar">
                        <i class="fas fa-dumbbell"></i>
                    </div>
                </div>
                <div class="col-md-10">
                    <h2><?php echo htmlspecialchars($member['full_name']); ?></h2>
                    <p class="mb-1"><strong>Member ID:</strong> <?php echo htmlspecialchars($member['member_code']); ?></p>
                    <p class="mb-1"><strong>Email:</strong> <?php echo htmlspecialchars($member['email']); ?></p>
                    <p class="mb-0"><strong>Phone:</strong> <?php echo htmlspecialchars($member['phone']); ?></p>
                    <div class="status-badge <?php echo ($member['status'] == 'Active') ? 'status-active' : 'status-expired'; ?>">
                        <?php echo $member['status']; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="row">
            <div class="col-md-3">
                <div class="stat-card">
                    <h6>Membership Status</h6>
                    <h3><?php echo htmlspecialchars($member['status']); ?></h3>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card" style="background: #111111; border-left: 4px solid #ed2939;">
                    <h6>Total Attendance</h6>
                    <h3><?php echo $total_attendance; ?></h3>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card" style="background: #111111; border-left: 4px solid #ed2939;">
                    <h6>Days Until Expiry</h6>
                    <h3><?php echo $days_until_expiry; ?></h3>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card" style="background: #111111; border-left: 4px solid #ed2939;">
                    <h6>Total Spent</h6>
                    <h3>₹<?php echo number_format($total_spent, 0); ?></h3>
                </div>
            </div>
        </div>

        <!-- Membership Information -->
        <div class="row mt-4">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5>Membership Information</h5>
                    </div>
                    <div class="card-body">
                        <p><strong>Plan:</strong> <?php echo htmlspecialchars($member['plan_name'] ?? 'No membership selected', ENT_QUOTES, 'UTF-8'); ?></p>
                        <p><strong>Plan Price:</strong> <?php echo $member['price'] !== null ? '₹' . number_format((float) $member['price'], 2) : '—'; ?></p>
                        <p><strong>Join Date:</strong> <?php echo htmlspecialchars($member['join_date'], ENT_QUOTES, 'UTF-8'); ?></p>
                        <p><strong>Membership Start:</strong> <?php echo htmlspecialchars($member['membership_start'] ?? '—', ENT_QUOTES, 'UTF-8'); ?></p>
                        <p><strong>Membership End:</strong> <?php echo htmlspecialchars($member['membership_end'] ?? '—', ENT_QUOTES, 'UTF-8'); ?></p>
                        <p><strong>Days Remaining:</strong> <span class="badge bg-<?php echo ($days_until_expiry > 30) ? 'success' : (($days_until_expiry > 0) ? 'warning' : 'danger'); ?>"><?php echo $days_until_expiry; ?> days</span></p>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5>Personal Information</h5>
                    </div>
                    <div class="card-body">
                        <p><strong>Gender:</strong> <?php echo htmlspecialchars($member['gender']); ?></p>
                        <p><strong>Date of Birth:</strong> <?php echo $member['dob']; ?></p>
                        <p><strong>Address:</strong> <?php echo htmlspecialchars($member['address']); ?></p>
                        <p><strong>Emergency Contact:</strong> <?php echo htmlspecialchars($member['emergency_contact'] ?: 'Not provided', ENT_QUOTES, 'UTF-8'); ?></p>
                    </div>
                </div>
            </div>
        </div>


        <!-- Assigned trainer (read-only for members) -->
        <div class="row mt-4">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header"><h5><i class="fas fa-user-tie"></i> Assigned Trainer</h5></div>
                    <div class="card-body">
                    <?php if (!empty($member['trainer_name'])): ?>
                        <div class="row align-items-center">
                            <div class="col-md-8">
                                <h4><?php echo htmlspecialchars($member['trainer_name']); ?></h4>
                                <p class="mb-1"><strong>Specialization:</strong> <?php echo htmlspecialchars($member['trainer_specialization'] ?: 'General Fitness'); ?></p>
                                <p class="mb-1"><strong>Experience:</strong> <?php echo (int)$member['trainer_experience']; ?> years</p>
                                <p class="mb-1"><strong>Contact:</strong> <?php echo htmlspecialchars($member['trainer_phone'] ?: $member['trainer_email'] ?: 'Available through reception'); ?></p>
                                <p class="text-muted mb-0"><?php echo htmlspecialchars($member['trainer_bio'] ?: 'Your trainer will help you reach your fitness goals.'); ?></p>
                            </div>
                            <div class="col-md-4 text-md-end"><span class="badge bg-secondary">Assigned by Admin</span></div>
                        </div>
                    <?php else: ?>
                        <p class="text-muted mb-0">No trainer has been assigned yet. Please contact the gym administrator.</p>
                    <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        <!-- Recent Attendance -->
        <div class="row mt-4">
            <div class="col-md-6">
                <div class="card">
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
                                        echo "<tr><td colspan='3' class='text-center'>No attendance records</td></tr>";
                                    }
                                    ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recent Payments -->
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5>Payment History</h5>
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
                                        echo "<tr><td colspan='4' class='text-center'>No payment records</td></tr>";
                                    }
                                    ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="row mt-4 mb-4">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header">
                        <h5>Quick Actions</h5>
                    </div>
                    <div class="card-body">
                        <a href="purchase_membership.php" class="btn btn-success"><i class="fas fa-credit-card"></i> Choose / renew membership</a>
                        <a href="edit_profile.php" class="btn btn-primary"><i class="fas fa-edit"></i> Edit Profile</a>
                        <a href="change_password.php" class="btn btn-warning"><i class="fas fa-key"></i> Change Password</a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
