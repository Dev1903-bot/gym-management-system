<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!isAdmin()) {
    redirect('../auth/login.php');
}

$search = $filter = "";
$where_clause = "1=1";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (!empty($_POST["search"])) {
        $search = mysqli_real_escape_string($link, $_POST["search"]);
        $where_clause .= " AND (full_name LIKE '%$search%' OR member_code LIKE '%$search%' OR email LIKE '%$search%' OR phone LIKE '%$search%')";
    }
    if (!empty($_POST["filter"]) && $_POST["filter"] != "all") {
        $filter = mysqli_real_escape_string($link, $_POST["filter"]);
        $where_clause .= " AND status = '$filter'";
    }
}

$sql = "SELECT member_id, member_code, full_name, email, phone, status, membership_end FROM members WHERE $where_clause ORDER BY join_date DESC";
$result = mysqli_query($link, $sql);

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Members - Gym Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <?php $root_path = '../'; $active_menu = 'members'; include __DIR__ . '/../includes/sidebar.php'; ?>

            <!-- Main Content -->
            <div class="col-md-9 p-0">
                <!-- Top Navigation -->
                <div class="navbar-top d-flex justify-content-between align-items-center">
                    <h2 class="mb-0">Members</h2>
                    <a href="add_member.php" class="btn btn-light"><i class="fas fa-plus"></i> Add Member</a>
                </div>

                <div class="container-fluid p-4">
                    <?php if (!empty($_SESSION['alert'])): $notice = $_SESSION['alert']; unset($_SESSION['alert']); ?>
                        <div class="alert alert-<?= ($notice['type'] ?? '') === 'error' ? 'danger' : 'success' ?>" role="status">
                            <strong><?= htmlspecialchars($notice['title'] ?? 'Member saved', ENT_QUOTES, 'UTF-8') ?>:</strong>
                            <?= htmlspecialchars($notice['message'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                        </div>
                    <?php endif; ?>
                    <!-- Search and Filter -->
                    <div class="card mb-4">
                        <div class="card-body">
                            <form method="POST" class="row g-3">
                                <div class="col-md-6">
                                    <input type="text" name="search" class="form-control" placeholder="Search by name, ID, email, or phone" value="<?php echo htmlspecialchars($search); ?>">
                                </div>
                                <div class="col-md-3">
                                    <select name="filter" class="form-select">
                                        <option value="all">All Status</option>
                                        <option value="Active" <?php echo ($filter == 'Active') ? 'selected' : ''; ?>>Active</option>
                                        <option value="Expired" <?php echo ($filter == 'Expired') ? 'selected' : ''; ?>>Expired</option>
                                        <option value="Inactive" <?php echo ($filter == 'Inactive') ? 'selected' : ''; ?>>Inactive</option>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <button type="submit" class="btn btn-primary w-100"><i class="fas fa-search"></i> Search</button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Members Table -->
                    <div class="card">
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Member ID</th>
                                            <th>Full Name</th>
                                            <th>Email</th>
                                            <th>Phone</th>
                                            <th>Status</th>
                                            <th>Membership End</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        if (mysqli_num_rows($result) > 0) {
                                            while ($row = mysqli_fetch_assoc($result)) {
                                                $status_badge = "";
                                                if ($row['status'] == 'Active') {
                                                    $status_badge = '<span class="badge bg-success">Active</span>';
                                                } elseif ($row['status'] == 'Expired') {
                                                    $status_badge = '<span class="badge bg-danger">Expired</span>';
                                                } else {
                                                    $status_badge = '<span class="badge bg-warning">Inactive</span>';
                                                }
                                                echo "<tr>";
                                                echo "<td>" . htmlspecialchars($row['member_code']) . "</td>";
                                                echo "<td>" . htmlspecialchars($row['full_name']) . "</td>";
                                                echo "<td>" . htmlspecialchars($row['email']) . "</td>";
                                                echo "<td>" . htmlspecialchars($row['phone']) . "</td>";
                                                echo "<td>" . $status_badge . "</td>";
                                                echo "<td>" . $row['membership_end'] . "</td>";
                                                echo "<td>";
                                                echo '<a href="view_member.php?id=' . $row['member_id'] . '" class="btn btn-sm btn-info"><i class="fas fa-eye"></i></a> ';
                                                echo '<a href="edit_member.php?id=' . $row['member_id'] . '" class="btn btn-sm btn-warning"><i class="fas fa-edit"></i></a> ';
                                                echo '<a href="delete_member.php?id=' . $row['member_id'] . '" class="btn btn-sm btn-danger" onclick="return confirm(\'Are you sure?\')"><i class="fas fa-trash"></i></a>';
                                                echo "</td>";
                                                echo "</tr>";
                                            }
                                        } else {
                                            echo "<tr><td colspan='7' class='text-center'>No members found</td></tr>";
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
