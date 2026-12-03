<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/functions.php';

if (!isAdmin()) {
    redirect('../../auth/login.php');
}

$today = date('Y-m-d');
$filter = $_GET["filter"] ?? $_POST["filter"] ?? "today";
$search = trim($_GET["search"] ?? $_POST["search"] ?? "");
$allowed_filters = ["today", "week", "month", "year"];
if (!in_array($filter, $allowed_filters, true)) { $filter = "today"; }

// Determine date range
$start_date = $today;
$end_date = $today;

if ($filter == "week") {
    $start_date = date('Y-m-d', strtotime('-7 days'));
} elseif ($filter == "month") {
    $start_date = date('Y-m-d', strtotime('-30 days'));
} elseif ($filter == "year") {
    $start_date = date('Y-m-d', strtotime('-365 days'));
}

// Get attendance records
$where_clause = "a.attendance_date BETWEEN '$start_date' AND '$end_date'";
if (!empty($search)) {
    $search_safe = mysqli_real_escape_string($link, $search);
    $where_clause .= " AND (m.full_name LIKE '%$search_safe%' OR m.member_code LIKE '%$search_safe%')";
}

$sql = "SELECT a.attendance_id, m.member_id, m.member_code, m.full_name, a.attendance_date, a.attendance_time, a.status FROM attendance a JOIN members m ON a.member_id = m.member_id WHERE $where_clause ORDER BY a.attendance_date DESC, a.attendance_time DESC";
$attendance_result = mysqli_query($link, $sql);

// Get statistics
$sql_stats = "SELECT status, COUNT(*) as count FROM attendance WHERE attendance_date BETWEEN '$start_date' AND '$end_date' GROUP BY status";
$stats_result = mysqli_query($link, $sql_stats);
$present_count = 0;
$absent_count = 0;
while ($row = mysqli_fetch_assoc($stats_result)) {
    if ($row['status'] == 'Present') {
        $present_count = $row['count'];
    } else {
        $absent_count = $row['count'];
    }
}

// Get all active members for marking attendance
$sql_members = "SELECT member_id, member_code, full_name FROM members WHERE status = 'Active' ORDER BY full_name";
$members_result = mysqli_query($link, $sql_members);

// Trainer attendance uses the same date filter and search controls as member attendance.
$sql_trainers = "SELECT trainer_id, trainer_code, full_name FROM trainers WHERE status = 'Active' ORDER BY full_name";
$trainers_result = mysqli_query($link, $sql_trainers);
$trainer_where = "ta.attendance_date BETWEEN '$start_date' AND '$end_date'";
if (!empty($search)) {
    $trainer_where .= " AND (t.full_name LIKE '%$search_safe%' OR t.trainer_code LIKE '%$search_safe%')";
}
$trainer_attendance_result = mysqli_query($link, "SELECT ta.trainer_attendance_id, t.trainer_code, t.full_name, ta.attendance_date, ta.attendance_time, ta.status FROM trainer_attendance ta JOIN trainers t ON ta.trainer_id = t.trainer_id WHERE $trainer_where ORDER BY ta.attendance_date DESC, ta.attendance_time DESC");
$trainer_stats_result = mysqli_query($link, "SELECT status, COUNT(*) AS count FROM trainer_attendance WHERE attendance_date BETWEEN '$start_date' AND '$end_date' GROUP BY status");
$trainer_present_count = 0;
$trainer_absent_count = 0;
while ($row = mysqli_fetch_assoc($trainer_stats_result)) {
    if ($row['status'] === 'Present') { $trainer_present_count = $row['count']; }
    else { $trainer_absent_count = $row['count']; }
}

// Handle trainer attendance.
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["mark_trainer_attendance"])) {
    $trainer_id = (int)($_POST["trainer_id"] ?? 0);
    $trainer_status = $_POST["trainer_attendance_status"] ?? "Present";
    if ($trainer_id > 0 && in_array($trainer_status, ['Present', 'Absent'], true)) {
        $check = $link->prepare("SELECT trainer_attendance_id FROM trainer_attendance WHERE trainer_id = ? AND attendance_date = ?");
        $check->bind_param("is", $trainer_id, $today);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $update = $link->prepare("UPDATE trainer_attendance SET status = ?, attendance_time = NOW() WHERE trainer_id = ? AND attendance_date = ?");
            $update->bind_param("sis", $trainer_status, $trainer_id, $today);
            $update->execute();
        } else {
            $insert = $link->prepare("INSERT INTO trainer_attendance (trainer_id, attendance_date, attendance_time, status) VALUES (?, ?, NOW(), ?)");
            $insert->bind_param("iss", $trainer_id, $today, $trainer_status);
            $insert->execute();
        }
        showAlert("success", "Success!", "Trainer attendance marked successfully");
    }
    redirect("attendance.php?filter=" . urlencode($filter) . "&search=" . urlencode($search));
}

// Handle member attendance.
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["mark_attendance"])) {
    $member_id = $_POST["member_id"] ?? null;
    $attendance_status = $_POST["attendance_status"] ?? "Present";
    
    if ($member_id) {
        // Check if attendance already exists for today
        $check_sql = "SELECT attendance_id FROM attendance WHERE member_id = ? AND attendance_date = ?";
        $stmt = $link->prepare($check_sql);
        $stmt->bind_param("is", $member_id, $today);
        $stmt->execute();
        $check_result = $stmt->get_result();
        
        if ($check_result->num_rows > 0) {
            // Update existing attendance
            $update_sql = "UPDATE attendance SET status = ?, attendance_time = NOW() WHERE member_id = ? AND attendance_date = ?";
            $stmt = $link->prepare($update_sql);
            $stmt->bind_param("sis", $attendance_status, $member_id, $today);
            $stmt->execute();
        } else {
            // Insert new attendance
            $insert_sql = "INSERT INTO attendance (member_id, attendance_date, attendance_time, status) VALUES (?, ?, NOW(), ?)";
            $stmt = $link->prepare($insert_sql);
            $stmt->bind_param("iss", $member_id, $today, $attendance_status);
            $stmt->execute();
        }
        
        showAlert("success", "Success!", "Attendance marked successfully");
        redirect("attendance.php");
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance - Gym Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../../assets/css/style.css">
    
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <?php $root_path = '../../'; $active_menu = 'attendance'; include __DIR__ . '/../../includes/sidebar.php'; ?>

            <!-- Main Content -->
            <div class="col-md-9 p-0">
                <!-- Top Navigation -->
                <div class="navbar-top">
                    <h2>Attendance Management</h2>
                </div>

                <div class="container-fluid p-4">
                    <!-- Statistics -->
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <div class="stat-card" style="background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);">
                                <h6>Present in Selected Period</h6>
                                <h3><?php echo $present_count; ?></h3>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="stat-card" style="background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);">
                                <h6>Absent in Selected Period</h6>
                                <h3><?php echo $absent_count; ?></h3>
                            </div>
                        </div>
                    </div>

                    <!-- Mark Attendance Form -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5>Mark Attendance</h5>
                        </div>
                        <div class="card-body">
                            <form method="POST" class="row g-3">
                                <div class="col-md-6">
                                    <label for="member_id" class="form-label">Select Member *</label>
                                    <select class="form-select" id="member_id" name="member_id" required>
                                        <option value="">Choose a member...</option>
                                        <?php
                                        mysqli_data_seek($members_result, 0);
                                        while ($member = mysqli_fetch_assoc($members_result)) {
                                            echo '<option value="' . $member['member_id'] . '">' . htmlspecialchars($member['member_code'] . ' - ' . $member['full_name']) . '</option>';
                                        }
                                        ?>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label for="attendance_status" class="form-label">Status *</label>
                                    <select class="form-select" id="attendance_status" name="attendance_status" required>
                                        <option value="Present">Present</option>
                                        <option value="Absent">Absent</option>
                                    </select>
                                </div>
                                <div class="col-md-2 d-flex align-items-end">
                                    <button type="submit" name="mark_attendance" class="btn btn-primary w-100"><i class="fas fa-check"></i> Mark</button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Mark Trainer Attendance -->
                    <div class="card mb-4">
                        <div class="card-header"><h5>Mark Trainer Attendance</h5></div>
                        <div class="card-body">
                            <form method="POST" class="row g-3">
                                <div class="col-md-6">
                                    <label for="trainer_id" class="form-label">Select Trainer *</label>
                                    <select class="form-select" id="trainer_id" name="trainer_id" required>
                                        <option value="">Choose a trainer...</option>
                                        <?php while ($trainer = mysqli_fetch_assoc($trainers_result)): ?>
                                            <option value="<?php echo $trainer['trainer_id']; ?>"><?php echo htmlspecialchars($trainer['trainer_code'] . ' - ' . $trainer['full_name']); ?></option>
                                        <?php endwhile; ?>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label for="trainer_attendance_status" class="form-label">Status *</label>
                                    <select class="form-select" id="trainer_attendance_status" name="trainer_attendance_status" required>
                                        <option value="Present">Present</option><option value="Absent">Absent</option>
                                    </select>
                                </div>
                                <div class="col-md-2 d-flex align-items-end"><button type="submit" name="mark_trainer_attendance" class="btn btn-primary w-100"><i class="fas fa-check"></i> Mark</button></div>
                            </form>
                        </div>
                    </div>

                    <!-- Filter and Search -->
                    <div class="card mb-4">
                        <div class="card-body">
                            <form method="GET" class="row g-3">
                                <div class="col-md-6">
                                    <input type="text" name="search" class="form-control" placeholder="Search by name or member ID" value="<?php echo htmlspecialchars($search); ?>">
                                </div>
                                <div class="col-md-3">
                                    <select name="filter" class="form-select">
                                        <option value="today" <?php echo $filter == 'today' ? 'selected' : ''; ?>>Today</option>
                                        <option value="week" <?php echo $filter == 'week' ? 'selected' : ''; ?>>Last 7 Days</option>
                                        <option value="month" <?php echo $filter == 'month' ? 'selected' : ''; ?>>Last 30 Days</option>
                                        <option value="year" <?php echo $filter == 'year' ? 'selected' : ''; ?>>Last Year</option>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <button type="submit" class="btn btn-primary w-100"><i class="fas fa-search"></i> Filter</button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Attendance Records -->
                    <div class="card">
                        <div class="card-header">
                            <h5>Attendance Records</h5>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Member ID</th>
                                            <th>Name</th>
                                            <th>Date</th>
                                            <th>Time</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        if (mysqli_num_rows($attendance_result) > 0) {
                                            while ($row = mysqli_fetch_assoc($attendance_result)) {
                                                $status_badge = ($row['status'] == 'Present') ? '<span class="badge bg-success">Present</span>' : '<span class="badge bg-danger">Absent</span>';
                                                echo "<tr>";
                                                echo "<td>" . htmlspecialchars($row['member_code']) . "</td>";
                                                echo "<td>" . htmlspecialchars($row['full_name']) . "</td>";
                                                echo "<td>" . $row['attendance_date'] . "</td>";
                                                echo "<td>" . $row['attendance_time'] . "</td>";
                                                echo "<td>" . $status_badge . "</td>";
                                                echo "</tr>";
                                            }
                                        } else {
                                            echo "<tr><td colspan='5' class='text-center'>No attendance records found</td></tr>";
                                        }
                                        ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Trainer Attendance Records -->
                    <div class="card mt-4">
                        <div class="card-header"><h5>Trainer Attendance Records</h5></div>
                        <div class="card-body">
                            <p class="text-muted">Present: <?php echo $trainer_present_count; ?> &nbsp;|&nbsp; Absent: <?php echo $trainer_absent_count; ?></p>
                            <div class="table-responsive"><table class="table table-hover"><thead><tr><th>Trainer ID</th><th>Name</th><th>Date</th><th>Time</th><th>Status</th></tr></thead><tbody>
                            <?php if (mysqli_num_rows($trainer_attendance_result) > 0): while ($row = mysqli_fetch_assoc($trainer_attendance_result)): ?>
                                <tr><td><?php echo htmlspecialchars($row['trainer_code']); ?></td><td><?php echo htmlspecialchars($row['full_name']); ?></td><td><?php echo $row['attendance_date']; ?></td><td><?php echo $row['attendance_time']; ?></td><td><span class="badge bg-<?php echo $row['status'] === 'Present' ? 'success' : 'danger'; ?>"><?php echo $row['status']; ?></span></td></tr>
                            <?php endwhile; else: ?><tr><td colspan="5" class="text-center">No trainer attendance records found</td></tr><?php endif; ?></tbody></table></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
