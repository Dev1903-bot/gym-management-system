<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/functions.php';

if (!isAdmin()) {
    redirect('../../auth/login.php');
}

$search = $filter = "";
$where_clause = "1=1";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (!empty($_POST["search"])) {
        $search = mysqli_real_escape_string($link, $_POST["search"]);
        $where_clause .= " AND (p.receipt_no LIKE '%$search%' OR m.full_name LIKE '%$search%' OR m.member_code LIKE '%$search%')";
    }
    if (!empty($_POST["filter"]) && $_POST["filter"] != "all") {
        $filter = mysqli_real_escape_string($link, $_POST["filter"]);
        $where_clause .= " AND DATE_FORMAT(p.payment_date, '%Y-%m') = '$filter'";
    }
}

$sql = "SELECT p.payment_id, p.receipt_no, m.member_code, m.full_name, p.amount, p.discount, p.tax, p.final_amount, p.payment_method, p.payment_date FROM payments p JOIN members m ON p.member_id = m.member_id WHERE $where_clause ORDER BY p.payment_date DESC";
$result = mysqli_query($link, $sql);

// Get months for filter
$sql_months = "SELECT DISTINCT DATE_FORMAT(payment_date, '%Y-%m') as month FROM payments ORDER BY month DESC";
$months_result = mysqli_query($link, $sql_months);

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payments - Gym Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../../assets/css/style.css">
    
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <?php $root_path = '../../'; $active_menu = 'payments'; include __DIR__ . '/../../includes/sidebar.php'; ?>

            <!-- Main Content -->
            <div class="col-md-9 p-0">
                <!-- Top Navigation -->
                <div class="navbar-top d-flex justify-content-between align-items-center">
                    <h2 class="mb-0">Payments</h2>
                    <a href="add_payment.php" class="btn btn-light"><i class="fas fa-plus"></i> Add Payment</a>
                </div>

                <div class="container-fluid p-4">
                    <!-- Search and Filter -->
                    <div class="card mb-4">
                        <div class="card-body">
                            <form method="POST" class="row g-3">
                                <div class="col-md-6">
                                    <input type="text" name="search" class="form-control" placeholder="Search by receipt, member name, or ID" value="<?php echo htmlspecialchars($search); ?>">
                                </div>
                                <div class="col-md-3">
                                    <select name="filter" class="form-select">
                                        <option value="all">All Months</option>
                                        <?php
                                        while ($month = mysqli_fetch_assoc($months_result)) {
                                            echo '<option value="' . $month['month'] . '" ' . ($filter == $month['month'] ? 'selected' : '') . '>' . $month['month'] . '</option>';
                                        }
                                        ?>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <button type="submit" class="btn btn-primary w-100"><i class="fas fa-search"></i> Search</button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Payments Table -->
                    <div class="card">
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Receipt No</th>
                                            <th>Member ID</th>
                                            <th>Member Name</th>
                                            <th>Amount</th>
                                            <th>Discount</th>
                                            <th>Tax</th>
                                            <th>Final Amount</th>
                                            <th>Method</th>
                                            <th>Date</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        if (mysqli_num_rows($result) > 0) {
                                            while ($row = mysqli_fetch_assoc($result)) {
                                                echo "<tr>";
                                                echo "<td>" . htmlspecialchars($row['receipt_no']) . "</td>";
                                                echo "<td>" . htmlspecialchars($row['member_code']) . "</td>";
                                                echo "<td>" . htmlspecialchars($row['full_name']) . "</td>";
                                                echo "<td>₹" . number_format($row['amount'], 2) . "</td>";
                                                echo "<td>₹" . number_format($row['discount'], 2) . "</td>";
                                                echo "<td>₹" . number_format($row['tax'], 2) . "</td>";
                                                echo "<td><strong>₹" . number_format($row['final_amount'], 2) . "</strong></td>";
                                                echo "<td>" . htmlspecialchars($row['payment_method']) . "</td>";
                                                echo "<td>" . $row['payment_date'] . "</td>";
                                                echo "<td>";
                                                echo '<a href="view_payment.php?id=' . $row['payment_id'] . '" class="btn btn-sm btn-info"><i class="fas fa-eye"></i></a> ';
                                                echo '<a href="edit_payment.php?id=' . $row['payment_id'] . '" class="btn btn-sm btn-warning"><i class="fas fa-edit"></i></a> ';
                                                echo '<a href="delete_payment.php?id=' . $row['payment_id'] . '" class="btn btn-sm btn-danger" onclick="return confirm(\'Are you sure?\')"><i class="fas fa-trash"></i></a>';
                                                echo "</td>";
                                                echo "</tr>";
                                            }
                                        } else {
                                            echo "<tr><td colspan='10' class='text-center'>No payments found</td></tr>";
                                        }
                                        ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
