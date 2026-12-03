<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!isAdmin()) {
    redirect('../auth/login.php');
}

$errors = [];
$form_data = [];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Validate and sanitize inputs
    $full_name = trim($_POST["full_name"] ?? "");
    $gender = trim($_POST["gender"] ?? "");
    $dob = trim($_POST["dob"] ?? "");
    $phone = trim($_POST["phone"] ?? "");
    $email = strtolower(trim($_POST["email"] ?? ""));
    $address = trim($_POST["address"] ?? "");
    $emergency_contact = trim($_POST["emergency_contact"] ?? "");
    $password = trim($_POST["password"] ?? "");
    $confirm_password = trim($_POST["confirm_password"] ?? "");

    $form_data = compact('full_name', 'gender', 'dob', 'phone', 'email', 'address', 'emergency_contact');

    // Validation
    if (empty($full_name)) $errors[] = "Full name is required";
    if (empty($gender)) $errors[] = "Gender is required";
    if (empty($dob)) $errors[] = "Date of birth is required";
    if (empty($phone)) $errors[] = "Phone is required";
    elseif (!preg_match('/^[0-9]{10,}$/', $phone)) $errors[] = "Phone must be at least 10 digits";
    if (empty($email)) $errors[] = "Email is required";
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Invalid email format";
    if (empty($address)) $errors[] = "Address is required";
    if (empty($password)) $errors[] = "Password is required";
    if ($password !== $confirm_password) $errors[] = "Passwords do not match";

    // Check for duplicate email and phone
    if (empty($errors)) {
        $duplicate_check = $link->prepare('SELECT member_id FROM members WHERE phone = ? OR email = ? LIMIT 1');
        $duplicate_check->bind_param('ss', $phone, $email);
        $duplicate_check->execute();
        $duplicate_check->store_result();
        if ($duplicate_check->num_rows > 0) {
            $errors[] = "Phone or email already exists";
        }
        $duplicate_check->close();
    }

    // If no errors, insert member
    if (empty($errors)) {
        $join_date = date('Y-m-d');
        $hashed_password = hashPassword($password);
        $pending_code = 'TMP-MEM-' . bin2hex(random_bytes(10));

        try {
            $link->begin_transaction();
            $insert = $link->prepare("INSERT INTO members (member_code, full_name, gender, dob, phone, email, address, emergency_contact, join_date, status, password) VALUES (?, ?, ?, ?, ?, ?, ?, NULLIF(?, ''), ?, 'Inactive', ?)");
            $insert->bind_param('ssssssssss', $pending_code, $full_name, $gender, $dob, $phone, $email, $address, $emergency_contact, $join_date, $hashed_password);
            if (!$insert->execute()) {
                throw new RuntimeException('Member record could not be saved.');
            }

            $member_id = (int) $link->insert_id;
            $member_code = formatAccountId('MEM', $member_id);
            $set_code = $link->prepare('UPDATE members SET member_code = ? WHERE member_id = ?');
            $set_code->bind_param('si', $member_code, $member_id);
            if (!$set_code->execute()) {
                throw new RuntimeException('Member ID could not be assigned.');
            }
            $link->commit();
            showAlert('success', 'Member added', 'Member ID: ' . $member_code . '. Share this ID and the chosen password with the member.');
            redirect("members_list.php");
        } catch (Throwable $error) {
            $link->rollback();
            $errors[] = 'The member account could not be created. Check the entered details and try again.';
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Member - Gym Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <?php $root_path = '../'; $active_menu = 'add_member'; include __DIR__ . '/../includes/sidebar.php'; ?>

            <!-- Main Content -->
            <div class="col-md-9">
                <!-- Top Navigation -->
                <div class="navbar-top">
                    <h2>Add New Member</h2>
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
                            <form method="POST" enctype="multipart/form-data">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="full_name" class="form-label">Full Name *</label>
                                        <input type="text" class="form-control" id="full_name" name="full_name" value="<?php echo htmlspecialchars($form_data['full_name'] ?? ''); ?>" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="gender" class="form-label">Gender *</label>
                                        <select class="form-select" id="gender" name="gender" required>
                                            <option value="">Select Gender</option>
                                            <option value="Male" <?php echo ($form_data['gender'] ?? '') == 'Male' ? 'selected' : ''; ?>>Male</option>
                                            <option value="Female" <?php echo ($form_data['gender'] ?? '') == 'Female' ? 'selected' : ''; ?>>Female</option>
                                            <option value="Other" <?php echo ($form_data['gender'] ?? '') == 'Other' ? 'selected' : ''; ?>>Other</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="dob" class="form-label">Date of Birth *</label>
                                        <input type="date" class="form-control" id="dob" name="dob" value="<?php echo htmlspecialchars($form_data['dob'] ?? ''); ?>" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="phone" class="form-label">Phone *</label>
                                        <input type="tel" class="form-control" id="phone" name="phone" value="<?php echo htmlspecialchars($form_data['phone'] ?? ''); ?>" required>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="email" class="form-label">Email *</label>
                                        <input type="email" class="form-control" id="email" name="email" value="<?php echo htmlspecialchars($form_data['email'] ?? ''); ?>" oninput="this.value = this.value.toLowerCase()" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="emergency_contact" class="form-label">Emergency Contact <span class="text-muted">(optional)</span></label>
                                        <input type="tel" class="form-control" id="emergency_contact" name="emergency_contact" value="<?php echo htmlspecialchars($form_data['emergency_contact'] ?? ''); ?>">
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label for="address" class="form-label">Address *</label>
                                    <textarea class="form-control" id="address" name="address" rows="3" required><?php echo htmlspecialchars($form_data['address'] ?? ''); ?></textarea>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="password" class="form-label">Password *</label>
                                        <input type="password" class="form-control" id="password" name="password" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="confirm_password" class="form-label">Confirm Password *</label>
                                        <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                                    </div>
                                </div>

                                <div class="d-flex gap-2">
                                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Add Member</button>
                                    <a href="members_list.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back</a>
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
