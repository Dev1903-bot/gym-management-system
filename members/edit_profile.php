<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!isMember()) {
    redirect('../auth/login.php');
}

$member_id = $_SESSION["id"];
$errors = [];

// Get member data
$sql = "SELECT * FROM members WHERE member_id = ?";
$stmt = $link->prepare($sql);
$stmt->bind_param("i", $member_id);
$stmt->execute();
$result = $stmt->get_result();
$member = $result->fetch_assoc();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $full_name = trim($_POST["full_name"] ?? "");
    $phone = trim($_POST["phone"] ?? "");
    $email = strtolower(trim($_POST["email"] ?? ""));
    $address = trim($_POST["address"] ?? "");
    $emergency_contact = trim($_POST["emergency_contact"] ?? "");

    // Validation
    if (empty($full_name)) $errors[] = "Full name is required";
    if (empty($phone)) $errors[] = "Phone is required";
    if (empty($email)) $errors[] = "Email is required";
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Enter a valid email address";
    if (empty($address)) $errors[] = "Address is required";

    // Check for duplicate email and phone (excluding current member)
    if (empty($errors)) {
        $phone_check = mysqli_real_escape_string($link, $phone);
        $email_check = mysqli_real_escape_string($link, $email);
        
        $sql = "SELECT member_id FROM members WHERE (phone = '$phone_check' OR email = '$email_check') AND member_id != $member_id";
        $result = mysqli_query($link, $sql);
        if (mysqli_num_rows($result) > 0) {
            $errors[] = "Phone or email already exists";
        }
    }

    if (empty($errors)) {
        $full_name_safe = mysqli_real_escape_string($link, $full_name);
        $phone_safe = mysqli_real_escape_string($link, $phone);
        $email_safe = mysqli_real_escape_string($link, $email);
        $address_safe = mysqli_real_escape_string($link, $address);
        $emergency_contact_safe = mysqli_real_escape_string($link, $emergency_contact);

        $sql = "UPDATE members SET full_name = '$full_name_safe', phone = '$phone_safe', email = '$email_safe', address = '$address_safe', emergency_contact = NULLIF('$emergency_contact_safe', '') WHERE member_id = $member_id";

        if (mysqli_query($link, $sql)) {
            // Update session
            $_SESSION["name"] = $full_name;
            showAlert("success", "Success!", "Profile updated successfully");
            redirect("member_dashboard.php");
        } else {
            $errors[] = "Error updating profile: " . mysqli_error($link);
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Profile - Gym Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .navbar-top {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 15px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
    </style>
</head>
<body>
    <!-- Top Navigation -->
    <div class="navbar-top">
        <h2>Edit Profile</h2>
        <a href="../auth/logout.php" class="btn btn-light"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </div>

    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-8">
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
                            <div class="mb-3">
                                <label for="full_name" class="form-label">Full Name *</label>
                                <input type="text" class="form-control" id="full_name" name="full_name" value="<?php echo htmlspecialchars($member['full_name']); ?>" required>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="phone" class="form-label">Phone *</label>
                                    <input type="tel" class="form-control" id="phone" name="phone" value="<?php echo htmlspecialchars($member['phone']); ?>" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="email" class="form-label">Email *</label>
                                    <input type="email" class="form-control" id="email" name="email" value="<?php echo htmlspecialchars($member['email']); ?>" oninput="this.value = this.value.toLowerCase()" required>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="address" class="form-label">Address *</label>
                                <textarea class="form-control" id="address" name="address" rows="3" required><?php echo htmlspecialchars($member['address']); ?></textarea>
                            </div>

                            <div class="mb-3">
                                <label for="emergency_contact" class="form-label">Emergency Contact <span class="text-muted">(optional)</span></label>
                                <input type="tel" class="form-control" id="emergency_contact" name="emergency_contact" value="<?php echo htmlspecialchars($member['emergency_contact'] ?? ''); ?>">
                            </div>

                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Update Profile</button>
                                <a href="member_dashboard.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back</a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
