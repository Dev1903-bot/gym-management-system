<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/functions.php';

if (!isAdmin()) {
    redirect('../../auth/login.php');
}

$today = date('Y-m-d');
$current_month = date('Y-m');
$current_year = date('Y');
$attendance_period = $_GET['attendance_period'] ?? 'monthly';
if (!in_array($attendance_period, ['weekly', 'monthly'], true)) { $attendance_period = 'monthly'; }
$attendance_days = $attendance_period === 'weekly' ? 7 : 30;
$attendance_period_label = $attendance_period === 'weekly' ? 'Last 7 Days' : 'Last 30 Days';
$attendance_start_days = $attendance_days - 1;

// Dashboard Statistics
$sql = "SELECT COUNT(*) as count FROM members";
$result = mysqli_query($link, $sql);
$row = mysqli_fetch_assoc($result);
$total_members = $row['count'];

$sql = "SELECT COUNT(*) as count FROM members WHERE status = 'Active'";
$result = mysqli_query($link, $sql);
$row = mysqli_fetch_assoc($result);
$active_members = $row['count'];

$sql = "SELECT COUNT(*) as count FROM members WHERE status = 'Expired'";
$result = mysqli_query($link, $sql);
$row = mysqli_fetch_assoc($result);
$expired_members = $row['count'];

// Today's Attendance
$sql = "SELECT COUNT(*) as count FROM attendance WHERE attendance_date = '$today' AND status = 'Present'";
$result = mysqli_query($link, $sql);
$row = mysqli_fetch_assoc($result);
$today_attendance = $row['count'];

// Monthly Income
$sql = "SELECT SUM(final_amount) as total FROM payments WHERE DATE_FORMAT(payment_date, '%Y-%m') = '$current_month'";
$result = mysqli_query($link, $sql);
$row = mysqli_fetch_assoc($result);
$monthly_income = $row['total'] ?? 0;

// Yearly Income
$sql = "SELECT SUM(final_amount) as total FROM payments WHERE YEAR(payment_date) = '$current_year'";
$result = mysqli_query($link, $sql);
$row = mysqli_fetch_assoc($result);
$yearly_income = $row['total'] ?? 0;

// Fill in zero-attendance days so the chart always covers the full period.
$attendance_start = date('Y-m-d', strtotime('-' . $attendance_start_days . ' days'));
$attendance_end = date('Y-m-d');
$attendance_query = $link->prepare("SELECT attendance_date, COUNT(*) AS count FROM attendance WHERE status = 'Present' AND attendance_date BETWEEN ? AND ? GROUP BY attendance_date ORDER BY attendance_date");
$attendance_query->bind_param('ss', $attendance_start, $attendance_end);
$attendance_query->execute();
$attendance_chart = $attendance_query->get_result();
$attendance_by_date = [];
while ($row = $attendance_chart->fetch_assoc()) {
    $attendance_by_date[$row['attendance_date']] = (int) $row['count'];
}

$attendance_dates = [];
$attendance_counts = [];
for ($days_ago = $attendance_start_days; $days_ago >= 0; $days_ago--) {
    $chart_date = date('Y-m-d', strtotime('-' . $days_ago . ' days'));
    $attendance_dates[] = $chart_date;
    $attendance_counts[] = $attendance_by_date[$chart_date] ?? 0;
}
$attendance_total = array_sum($attendance_counts);

// Income Chart Data (This Year)
$sql = "SELECT DATE_FORMAT(payment_date, '%Y-%m') as month, SUM(final_amount) as total FROM payments WHERE YEAR(payment_date) = '$current_year' GROUP BY DATE_FORMAT(payment_date, '%Y-%m') ORDER BY payment_date";
$income_chart = mysqli_query($link, $sql);
$income_months = [];
$income_amounts = [];
while ($row = mysqli_fetch_assoc($income_chart)) {
    $income_months[] = $row['month'];
    $income_amounts[] = $row['total'];
}

// Member Status Distribution
$sql = "SELECT status, COUNT(*) as count FROM members GROUP BY status";
$member_status = mysqli_query($link, $sql);
$member_statuses = [];
$member_counts = [];
while ($row = mysqli_fetch_assoc($member_status)) {
    $member_statuses[] = $row['status'];
    $member_counts[] = $row['count'];
}

// Payment Method Distribution
$sql = "SELECT payment_method, COUNT(*) as count FROM payments GROUP BY payment_method";
$payment_methods = mysqli_query($link, $sql);
$methods = [];
$method_counts = [];
while ($row = mysqli_fetch_assoc($payment_methods)) {
    $methods[] = $row['payment_method'];
    $method_counts[] = $row['count'];
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - Gym Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../../assets/css/style.css">
    <style>
        .chart-container { position: relative; height: 220px; }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <?php $root_path = '../../'; $active_menu = 'reports'; include __DIR__ . '/../../includes/sidebar.php'; ?>

            <!-- Main Content -->
            <div class="col-md-9 p-0">
                <!-- Top Navigation -->
                <div class="navbar-top d-flex justify-content-between align-items-center">
                        <h2>Reports & Analytics</h2>
                        
                    </div>
                </div>

                <div class="container-fluid p-4">
                    <!-- Statistics Cards -->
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
                                <h3>₹<?php echo number_format($monthly_income, 0); ?></h3>
                            </div>
                        </div>
                    </div>

                    <!-- Charts Section -->
                    <div class="row mt-4">
                        <!-- Attendance Chart -->
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">
                                    <div class="d-flex justify-content-between align-items-center gap-2 flex-wrap">
                                        <h5 class="mb-0">Attendance Trend (<?php echo $attendance_period_label; ?>)</h5>
                                        <form method="get" class="d-flex gap-2">
                                            <select name="attendance_period" class="form-select form-select-sm" onchange="this.form.submit()" aria-label="Attendance trend period">
                                                <option value="weekly" <?php echo $attendance_period === 'weekly' ? 'selected' : ''; ?>>Weekly</option>
                                                <option value="monthly" <?php echo $attendance_period === 'monthly' ? 'selected' : ''; ?>>Monthly</option>
                                            </select>
                                        </form>
                                    </div>
                                </div>
                                <div class="card-body">
                                    <div class="chart-container">
                                        <canvas id="attendanceChart" aria-label="Member attendance trend for the selected period" role="img"></canvas>
                                    </div>
                                    <?php if ($attendance_total === 0): ?>
                                        <p id="attendanceChartStatus" class="text-muted mb-0">No member check-ins have been recorded in the <?php echo strtolower($attendance_period_label); ?>.</p>
                                    <?php else: ?>
                                        <p id="attendanceChartStatus" class="visually-hidden"></p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <!-- Income Chart -->
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">
                                    <h5>Monthly Income (This Year)</h5>
                                </div>
                                <div class="card-body">
                                    <div class="chart-container">
                                        <canvas id="incomeChart"></canvas>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Member Status & Payment Methods -->
                    <div class="row mt-4">
                        <!-- Member Status Pie Chart -->
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">
                                    <h5>Member Status Distribution</h5>
                                </div>
                                <div class="card-body">
                                    <div class="chart-container">
                                        <canvas id="memberStatusChart"></canvas>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Payment Methods Pie Chart -->
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">
                                    <h5>Payment Methods</h5>
                                </div>
                                <div class="card-body">
                                    <div class="chart-container">
                                        <canvas id="paymentMethodChart"></canvas>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Summary Section -->
                    <div class="row mt-4">
                        <div class="col-md-12">
                            <div class="card">
                                <div class="card-header">
                                    <h5>Summary Report</h5>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <p><strong>Total Members:</strong> <?php echo $total_members; ?></p>
                                            <p><strong>Active Members:</strong> <?php echo $active_members; ?></p>
                                            <p><strong>Expired Members:</strong> <?php echo $expired_members; ?></p>
                                            <p><strong>Inactive Members:</strong> <?php echo $total_members - $active_members - $expired_members; ?></p>
                                        </div>
                                        <div class="col-md-6">
                                            <p><strong>Today's Attendance:</strong> <?php echo $today_attendance; ?></p>
                                            <p><strong>Monthly Income:</strong> ₹<?php echo number_format($monthly_income, 2); ?></p>
                                            <p><strong>Yearly Income:</strong> ₹<?php echo number_format($yearly_income, 2); ?></p>
                                            <p><strong>Current Month:</strong> <?php echo date('F Y'); ?></p>
                                        </div>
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
        const textColor = '#f4f4f1';
        const gridColor = 'rgba(244, 244, 241, 0.12)';

        function drawChart(id, type, labels, values, colors, label, wholeNumbers = false) {
            const canvas = document.getElementById(id);
            if (!canvas || !window.Chart) return;

            const dataset = {
                label: label,
                data: values,
                backgroundColor: colors,
                borderColor: type === 'line' ? '#ed2939' : colors,
                borderWidth: type === 'line' ? 2 : 1
            };

            if (type === 'line') {
                dataset.fill = true;
                dataset.tension = 0.25;
                dataset.pointRadius = 4;
                dataset.pointBackgroundColor = '#ed2939';
            }

            const options = {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: type === 'pie' || type === 'doughnut',
                        labels: { color: textColor }
                    }
                }
            };

            const yTicks = { color: textColor };
            if (wholeNumbers) {
                yTicks.precision = 0;
                yTicks.stepSize = 1;
            }

            if (type === 'line' || type === 'bar') {
                options.scales = {
                    x: { ticks: { color: textColor, maxRotation: 0 }, grid: { color: gridColor } },
                    y: {
                        beginAtZero: true,
                        ticks: yTicks,
                        grid: { color: gridColor }
                    }
                };
            }

            new Chart(canvas, { type: type, data: { labels: labels, datasets: [dataset] }, options: options });
        }

        if (!window.Chart) {
            const status = document.getElementById('attendanceChartStatus');
            status.classList.remove('visually-hidden');
            status.classList.add('text-warning');
            status.textContent = 'The chart library could not load. Refresh the page to try again.';
        } else {
            drawChart('attendanceChart', 'line', <?= json_encode($attendance_dates, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>, <?= json_encode($attendance_counts) ?>, 'rgba(237, 41, 57, 0.16)', 'Member check-ins', true);
            drawChart('incomeChart', 'bar', <?= json_encode($income_months, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>, <?= json_encode($income_amounts) ?>, '#ed2939', 'Monthly income');
            drawChart('memberStatusChart', 'doughnut', <?= json_encode($member_statuses, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>, <?= json_encode($member_counts) ?>, ['#ed2939', '#f4f4f1', '#8e8e8a'], 'Members');
            drawChart('paymentMethodChart', 'pie', <?= json_encode($methods, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>, <?= json_encode($method_counts) ?>, ['#ed2939', '#f4f4f1', '#8e8e8a', '#686865'], 'Payments');
        }
    </script>
</body>
</html>
