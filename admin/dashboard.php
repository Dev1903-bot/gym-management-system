<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Check if user is admin
if (!isAdmin()) {
    redirect('../auth/login.php');
}

// Get dashboard statistics
$total_members = 0;
$active_members = 0;
$expired_members = 0;
$today_attendance = 0;
$monthly_income = 0;
$yearly_income = 0;
$today_collection = 0;
$upcoming_expiry = 0;
$total_trainers = 0;

// Total Trainers
$sql = "SELECT COUNT(*) as count FROM trainers WHERE status = 'Active'";
$result = mysqli_query($link, $sql);
$row = mysqli_fetch_assoc($result);
$total_trainers = $row['count'];

// Total Members
$sql = "SELECT COUNT(*) as count FROM members";
$result = mysqli_query($link, $sql);
$row = mysqli_fetch_assoc($result);
$total_members = $row['count'];

// Active Members
$sql = "SELECT COUNT(*) as count FROM members WHERE status = 'Active'";
$result = mysqli_query($link, $sql);
$row = mysqli_fetch_assoc($result);
$active_members = $row['count'];

// Expired Members
$sql = "SELECT COUNT(*) as count FROM members WHERE status = 'Expired'";
$result = mysqli_query($link, $sql);
$row = mysqli_fetch_assoc($result);
$expired_members = $row['count'];

// Today's Attendance
$today = date('Y-m-d');
$sql = "SELECT COUNT(*) as count FROM attendance WHERE attendance_date = '$today' AND status = 'Present'";
$result = mysqli_query($link, $sql);
$row = mysqli_fetch_assoc($result);
$today_attendance = $row['count'];

// Monthly Income
$current_month = date('Y-m');
$sql = "SELECT SUM(final_amount) as total FROM payments WHERE DATE_FORMAT(payment_date, '%Y-%m') = '$current_month'";
$result = mysqli_query($link, $sql);
$row = mysqli_fetch_assoc($result);
$monthly_income = $row['total'] ?? 0;

// Yearly Income
$current_year = date('Y');
$sql = "SELECT SUM(final_amount) as total FROM payments WHERE YEAR(payment_date) = '$current_year'";
$result = mysqli_query($link, $sql);
$row = mysqli_fetch_assoc($result);
$yearly_income = $row['total'] ?? 0;

// Today's Collection
$sql = "SELECT SUM(final_amount) as total FROM payments WHERE payment_date = '$today'";
$result = mysqli_query($link, $sql);
$row = mysqli_fetch_assoc($result);
$today_collection = $row['total'] ?? 0;

// Upcoming Expiry (within 7 days)
$future_date = date('Y-m-d', strtotime('+7 days'));
$sql = "SELECT COUNT(*) as count FROM members WHERE membership_end BETWEEN '$today' AND '$future_date' AND status = 'Active'";
$result = mysqli_query($link, $sql);
$row = mysqli_fetch_assoc($result);
$upcoming_expiry = $row['count'];

// Recent Payments
$sql = "SELECT p.payment_id, p.receipt_no, m.full_name, p.final_amount, p.payment_date FROM payments p JOIN members m ON p.member_id = m.member_id ORDER BY p.payment_date DESC LIMIT 5";
$recent_payments = mysqli_query($link, $sql);

// Recent Members
$sql = "SELECT member_id, member_code, full_name, join_date, status FROM members ORDER BY join_date DESC LIMIT 5";
$recent_members = mysqli_query($link, $sql);

// Attendance chart: include every date so quiet days show as zero.
$attendance_start = date('Y-m-d', strtotime('-6 days'));
$attendance_end = date('Y-m-d');
$attendance_chart_query = $link->prepare("SELECT attendance_date, COUNT(*) AS count FROM attendance WHERE status = 'Present' AND attendance_date BETWEEN ? AND ? GROUP BY attendance_date ORDER BY attendance_date");
$attendance_chart_query->bind_param('ss', $attendance_start, $attendance_end);
$attendance_chart_query->execute();
$attendance_chart = $attendance_chart_query->get_result();
$attendance_by_date = [];
while ($row = $attendance_chart->fetch_assoc()) {
    $attendance_by_date[$row['attendance_date']] = (int) $row['count'];
}

$attendance_dates = [];
$attendance_counts = [];
for ($days_ago = 6; $days_ago >= 0; $days_ago--) {
    $date = date('Y-m-d', strtotime("-$days_ago days"));
    $attendance_dates[] = date('M j', strtotime($date));
    $attendance_counts[] = $attendance_by_date[$date] ?? 0;
}
$attendance_total = array_sum($attendance_counts);

// Income Chart Data
$sql = "SELECT DATE_FORMAT(payment_date, '%Y-%m') as month, SUM(final_amount) as total FROM payments WHERE YEAR(payment_date) = '$current_year' GROUP BY DATE_FORMAT(payment_date, '%Y-%m') ORDER BY payment_date";
$income_chart = mysqli_query($link, $sql);
$income_months = [];
$income_amounts = [];
while ($row = mysqli_fetch_assoc($income_chart)) {
    $income_months[] = $row['month'];
    $income_amounts[] = $row['total'];
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Gym Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .chart-container { position: relative; height: 300px; }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <?php $root_path = '../'; $active_menu = 'dashboard'; include __DIR__ . '/../includes/sidebar.php'; ?>

            <!-- Main Content -->
            <div class="col-md-9 p-0">
                <!-- Top Navigation -->
                <div class="navbar-top d-flex justify-content-between align-items-center">
                    <h2>Dashboard</h2>
                    <span>Welcome, <?php echo htmlspecialchars($_SESSION["name"]); ?></span>
                </div>

                <!-- Statistics Cards -->
                <div class="container-fluid p-4">
                    <div class="row">
                        <div class="col-md-3">
                            <div class="stat-card">
                                <h6>Total Members</h6>
                                <h3><?php echo $total_members; ?></h3>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="stat-card">
                                <h6>Active Members</h6>
                                <h3><?php echo $active_members; ?></h3>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="stat-card">
                                <h6>Today's Attendance</h6>
                                <h3><?php echo $today_attendance; ?></h3>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="stat-card">
                                <h6>Monthly Income</h6>
                                <h3>₹<?php echo number_format($monthly_income, 2); ?></h3>
                            </div>
                        </div>
                    </div>

                    <div class="row mt-4">
                        <div class="col-md-3">
                            <div class="stat-card">
                                <h6>Yearly Income</h6>
                                <h3>₹<?php echo number_format($yearly_income, 2); ?></h3>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="stat-card">
                                <h6>Today's Collection</h6>
                                <h3>₹<?php echo number_format($today_collection, 2); ?></h3>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="stat-card">
                                <h6>Expired Members</h6>
                                <h3><?php echo $expired_members; ?></h3>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="stat-card">
                                <h6>Expiring Within 7 Days</h6>
                                <small>Active memberships ending soon</small>
                                <h3><?php echo $upcoming_expiry; ?></h3>
                            </div>
                        </div>
                    </div>

                    <!-- Charts -->
                    <div class="row mt-5">
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">
                                    <h5>Attendance Chart (Last 7 Days)</h5>
                                </div>
                                <div class="card-body">
                                    <div class="chart-container">
                                        <canvas id="attendanceChart" aria-label="Present member check-ins for the last seven days" role="img"></canvas>
                                    </div>
                                    <?php if ($attendance_total === 0): ?>
                                        <p id="attendanceChartStatus" class="text-muted mb-0">No member check-ins have been recorded in the last seven days.</p>
                                    <?php else: ?>
                                        <p id="attendanceChartStatus" class="visually-hidden"></p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">
                                    <h5>Income Chart (This Year)</h5>
                                </div>
                                <div class="card-body">
                                    <div class="chart-container">
                                        <canvas id="incomeChart"></canvas>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Recent Payments -->
                    <div class="row mt-5">
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">
                                    <h5>Recent Payments</h5>
                                </div>
                                <div class="card-body">
                                    <div class="table-responsive">
                                        <table class="table table-sm">
                                            <thead>
                                                <tr>
                                                    <th>Receipt No</th>
                                                    <th>Member</th>
                                                    <th>Amount</th>
                                                    <th>Date</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php while ($row = mysqli_fetch_assoc($recent_payments)): ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($row['receipt_no']); ?></td>
                                                    <td><?php echo htmlspecialchars($row['full_name']); ?></td>
                                                    <td>₹<?php echo number_format($row['final_amount'], 2); ?></td>
                                                    <td><?php echo $row['payment_date']; ?></td>
                                                </tr>
                                                <?php endwhile; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Recent Members -->
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">
                                    <h5>Recent Members</h5>
                                </div>
                                <div class="card-body">
                                    <div class="table-responsive">
                                        <table class="table table-sm">
                                            <thead>
                                                <tr>
                                                    <th>Member ID</th>
                                                    <th>Name</th>
                                                    <th>Join Date</th>
                                                    <th>Status</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php while ($row = mysqli_fetch_assoc($recent_members)): ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($row['member_code']); ?></td>
                                                    <td><?php echo htmlspecialchars($row['full_name']); ?></td>
                                                    <td><?php echo $row['join_date']; ?></td>
                                                    <td><span class="badge bg-<?php echo ($row['status'] == 'Active') ? 'success' : (($row['status'] == 'Expired') ? 'danger' : 'warning'); ?>"><?php echo $row['status']; ?></span></td>
                                                </tr>
                                                <?php endwhile; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
    <script>
        const chartText = '#f4f4f1';
        const chartGrid = 'rgba(244, 244, 241, 0.12)';

        function chartOptions(counts = false) {
            const yTicks = { color: chartText };
            if (counts) {
                yTicks.precision = 0;
                yTicks.stepSize = 1;
            }

            return {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    x: { ticks: { color: chartText, maxRotation: 0 }, grid: { color: chartGrid } },
                    y: {
                        beginAtZero: true,
                        ticks: yTicks,
                        grid: { color: chartGrid }
                    }
                }
            };
        }

        const attendanceCanvas = document.getElementById('attendanceChart');
        if (window.Chart && attendanceCanvas) {
            new Chart(attendanceCanvas, {
                type: 'line',
                data: {
                    labels: <?= json_encode($attendance_dates, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>,
                    datasets: [{
                        label: 'Member check-ins',
                        data: <?= json_encode($attendance_counts) ?>,
                        borderColor: '#ed2939',
                        backgroundColor: 'rgba(237, 41, 57, 0.16)',
                        pointBackgroundColor: '#ed2939',
                        pointRadius: 4,
                        tension: 0.25,
                        fill: true
                    }]
                },
                options: chartOptions(true)
            });
        } else if (!window.Chart) {
            const status = document.getElementById('attendanceChartStatus');
            status.classList.remove('visually-hidden');
            status.classList.add('text-warning');
            status.textContent = 'The chart library could not load. Refresh the page to try again.';
        }

        const incomeCanvas = document.getElementById('incomeChart');
        if (window.Chart && incomeCanvas) new Chart(incomeCanvas, {
            type: 'bar',
            data: {
                labels: <?= json_encode($income_months, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>,
                datasets: [{
                    label: 'Income',
                    data: <?= json_encode($income_amounts) ?>,
                    backgroundColor: '#ed2939',
                    borderColor: '#ed2939',
                    borderWidth: 1
                }]
            },
            options: chartOptions()
        });
    </script>
</body>
</html>
