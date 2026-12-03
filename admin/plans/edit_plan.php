<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/functions.php';

if (!isAdmin()) {
    redirect('../../auth/login.php');
}

$plan_id = $_GET['id'] ?? null;
if (!$plan_id) {
    redirect('plans_list.php');
}

// Get plan data
$sql = "SELECT * FROM membership_plans WHERE plan_id = ?";
$stmt = $link->prepare($sql);
$stmt->bind_param("i", $plan_id);
$stmt->execute();
$result = $stmt->get_result();
$plan = $result->fetch_assoc();

if (!$plan) {
    redirect('plans_list.php');
}

$errors = [];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $plan_name = trim($_POST["plan_name"] ?? "");
    $duration_type = trim($_POST["duration_type"] ?? "");
    $duration_days = trim($_POST["duration_days"] ?? "");
    $price = trim($_POST["price"] ?? "");
    $description = trim($_POST["description"] ?? "");
    $status = trim($_POST["status"] ?? "Active");

    // Validation
    if (empty($plan_name)) $errors[] = "Plan name is required";
    if (empty($duration_type)) $errors[] = "Duration type is required";
    if (empty($duration_days) || !is_numeric($duration_days)) $errors[] = "Duration days must be a number";
    if (empty($price) || !is_numeric($price)) $errors[] = "Price must be a number";
    if (empty($description)) $errors[] = "Description is required";

    if (empty($errors)) {
        $plan_name_safe = mysqli_real_escape_string($link, $plan_name);
        $duration_type_safe = mysqli_real_escape_string($link, $duration_type);
        $duration_days_safe = mysqli_real_escape_string($link, $duration_days);
        $price_safe = mysqli_real_escape_string($link, $price);
        $description_safe = mysqli_real_escape_string($link, $description);
        $status_safe = mysqli_real_escape_string($link, $status);

        $sql = "UPDATE membership_plans SET plan_name = '$plan_name_safe', duration_type = '$duration_type_safe', duration_days = '$duration_days_safe', price = '$price_safe', description = '$description_safe', status = '$status_safe' WHERE plan_id = $plan_id";

        if (mysqli_query($link, $sql)) {
            showAlert("success", "Success!", "Plan updated successfully");
            redirect("plans_list.php");
        } else {
            $errors[] = "Error updating plan: " . mysqli_error($link);
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Plan - Gym Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../../assets/css/style.css">
    
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <?php $root_path = '../../'; $active_menu = 'plans'; include __DIR__ . '/../../includes/sidebar.php'; ?>

            <!-- Main Content -->
            <div class="col-md-9">
                <!-- Top Navigation -->
                <div class="navbar-top">
                    <h2>Edit Plan</h2>
                </div>

                <div class="container-fluid p-4">
                    <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <?php foreach ($errors as $error): ?>
                            <div><?php echo htmlspecialchars($error); ?></div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>

                    <div class="card">
                        <div class="card-body">
                            <form method="POST">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="plan_name" class="form-label">Plan Name *</label>
                                        <input type="text" class="form-control" id="plan_name" name="plan_name" value="<?php echo htmlspecialchars($plan['plan_name']); ?>" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="duration_type" class="form-label">Duration Type *</label>
                                        <select class="form-select" id="duration_type" name="duration_type" required>
                                            <option value="Weekly" <?php echo $plan['duration_type'] == 'Weekly' ? 'selected' : ''; ?>>Weekly</option>
                                            <option value="Monthly" <?php echo $plan['duration_type'] == 'Monthly' ? 'selected' : ''; ?>>Monthly</option>
                                            <option value="Yearly" <?php echo $plan['duration_type'] == 'Yearly' ? 'selected' : ''; ?>>Yearly</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="duration_days" class="form-label">Duration (Days) *</label>
                                        <input type="number" class="form-control" id="duration_days" name="duration_days" value="<?php echo $plan['duration_days']; ?>" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="price" class="form-label">Price (₹) *</label>
                                        <input type="number" class="form-control" id="price" name="price" step="0.01" value="<?php echo $plan['price']; ?>" required>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label for="description" class="form-label">Description *</label>
                                    <textarea class="form-control" id="description" name="description" rows="4" required><?php echo htmlspecialchars($plan['description']); ?></textarea>
                                </div>

                                <div class="mb-3">
                                    <label for="status" class="form-label">Status *</label>
                                    <select class="form-select" id="status" name="status" required>
                                        <option value="Active" <?php echo $plan['status'] == 'Active' ? 'selected' : ''; ?>>Active</option>
                                        <option value="Inactive" <?php echo $plan['status'] == 'Inactive' ? 'selected' : ''; ?>>Inactive</option>
                                    </select>
                                </div>

                                <div class="d-flex gap-2">
                                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Update Plan</button>
                                    <a href="plans_list.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back</a>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
