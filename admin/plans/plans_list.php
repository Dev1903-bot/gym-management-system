<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/functions.php';

if (!isAdmin()) {
    redirect('../../auth/login.php');
}

$sql = "SELECT plan_id, plan_name, duration_type, duration_days, price, description, status, created_at FROM membership_plans ORDER BY created_at DESC";
$result = mysqli_query($link, $sql);

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Membership Plans - Gym Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../../assets/css/style.css">
    
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <?php $root_path = '../../'; $active_menu = 'plans'; include __DIR__ . '/../../includes/sidebar.php'; ?>

            <!-- Main Content -->
            <div class="col-md-9 p-0">
                <!-- Top Navigation -->
                <div class="navbar-top d-flex justify-content-between align-items-center">
                    <h2 class="mb-0">Membership Plans</h2>
                    <a href="add_plan.php" class="btn btn-light"><i class="fas fa-plus"></i> Add Plan</a>
                </div>

                <div class="container-fluid p-4">
                    <!-- Plans Grid -->
                    <div class="row">
                        <?php
                        if (mysqli_num_rows($result) > 0) {
                            while ($row = mysqli_fetch_assoc($result)) {
                                $status_badge = ($row['status'] == 'Active') ? '<span class="badge bg-success">Active</span>' : '<span class="badge bg-danger">Inactive</span>';
                                echo '<div class="col-md-6">';
                                echo '<div class="plan-card">';
                                echo '<div class="d-flex justify-content-between align-items-start mb-3">';
                                echo '<div>';
                                echo '<h5>' . htmlspecialchars($row['plan_name']) . '</h5>';
                                echo '<p class="mb-0">' . $status_badge . '</p>';
                                echo '</div>';
                                echo '<div class="text-end">';
                                echo '<h3 class="mb-0">₹' . number_format($row['price'], 2) . '</h3>';
                                echo '</div>';
                                echo '</div>';
                                echo '<p class="mb-2"><strong>Duration:</strong> ' . htmlspecialchars($row['duration_type']) . ' (' . $row['duration_days'] . ' days)</p>';
                                echo '<p class="mb-3"><strong>Description:</strong> ' . htmlspecialchars($row['description']) . '</p>';
                                echo '<div class="d-flex gap-2">';
                                echo '<a href="edit_plan.php?id=' . $row['plan_id'] . '" class="btn btn-sm btn-warning"><i class="fas fa-edit"></i> Edit</a>';
                                echo '<a href="delete_plan.php?id=' . $row['plan_id'] . '" class="btn btn-sm btn-danger" onclick="return confirm(\'Are you sure?\')"><i class="fas fa-trash"></i> Delete</a>';
                                echo '</div>';
                                echo '</div>';
                                echo '</div>';
                            }
                        } else {
                            echo '<div class="col-12"><p class="text-center">No plans found</p></div>';
                        }
                        ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
