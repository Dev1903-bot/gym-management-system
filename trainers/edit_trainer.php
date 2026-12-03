<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!isAdmin()) {
    redirect('../auth/login.php');
}

$trainer_id = (int) ($_GET['id'] ?? 0);
$lookup = $link->prepare('SELECT * FROM trainers WHERE trainer_id = ?');
$lookup->bind_param('i', $trainer_id);
$lookup->execute();
$trainer = $lookup->get_result()->fetch_assoc();
if (!$trainer) {
    redirect('trainer_list.php');
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['full_name'] ?? '');
    $specialization = trim($_POST['specialization'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $experience_years = max(0, (int) ($_POST['experience_years'] ?? 0));
    $bio = trim($_POST['bio'] ?? '');
    $status = $_POST['status'] ?? '';
    $new_password = (string) ($_POST['new_password'] ?? '');

    if ($name === '') $errors[] = 'Enter the trainer’s name.';
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email address.';
    if (!in_array($status, ['Active', 'Inactive'], true)) $errors[] = 'Choose a valid status.';
    if ($new_password !== '' && strlen($new_password) < 8) $errors[] = 'A new password must contain at least 8 characters.';

    if (!$errors) {
        $update = $link->prepare("UPDATE trainers SET full_name = ?, specialization = ?, phone = ?, email = NULLIF(?, ''), experience_years = ?, bio = ?, status = ? WHERE trainer_id = ?");
        $update->bind_param('ssssissi', $name, $specialization, $phone, $email, $experience_years, $bio, $status, $trainer_id);
        if (!$update->execute()) {
            $errors[] = 'The trainer details could not be saved. Check that the email is not already in use.';
        } elseif ($new_password !== '') {
            $password_hash = hashPassword($new_password);
            $password_update = $link->prepare('UPDATE trainers SET password = ? WHERE trainer_id = ?');
            $password_update->bind_param('si', $password_hash, $trainer_id);
            if (!$password_update->execute()) $errors[] = 'The trainer details were saved, but the password could not be changed.';
        }

        if (!$errors) {
            showAlert('success', 'Trainer updated', 'The trainer profile has been saved.');
            redirect('trainer_list.php');
        }
        $trainer = array_merge($trainer, $_POST);
    }
}
?>
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Edit Trainer | Iron District</title><link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"><link rel="stylesheet" href="../assets/css/style.css"></head>
<body class="admin-page trainer-page"><div class="container-fluid"><div class="row">
<?php $root_path = '../'; $active_menu = 'trainers'; include __DIR__ . '/../includes/sidebar.php'; ?>
<main class="col-md-9 p-0"><header class="navbar-top"><h2>Edit Trainer</h2><a class="btn btn-light" href="trainer_list.php">Back to trainers</a></header><div class="p-4">
<?php foreach ($errors as $error): ?><div class="alert alert-danger"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div><?php endforeach; ?>
<section class="card"><div class="card-body"><form method="post" autocomplete="off"><div class="row">
<div class="col-md-6 mb-3"><label class="form-label" for="full_name">Full name *</label><input id="full_name" name="full_name" class="form-control" required value="<?= htmlspecialchars($trainer['full_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>"></div>
<div class="col-md-6 mb-3"><label class="form-label" for="specialization">Specialization</label><input id="specialization" name="specialization" class="form-control" value="<?= htmlspecialchars($trainer['specialization'] ?? '', ENT_QUOTES, 'UTF-8') ?>"></div>
<div class="col-md-6 mb-3"><label class="form-label" for="phone">Phone</label><input id="phone" name="phone" class="form-control" value="<?= htmlspecialchars($trainer['phone'] ?? '', ENT_QUOTES, 'UTF-8') ?>"></div>
<div class="col-md-6 mb-3"><label class="form-label" for="email">Email</label><input id="email" type="email" name="email" class="form-control" oninput="this.value=this.value.toLowerCase()" value="<?= htmlspecialchars($trainer['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>"></div>
<div class="col-md-4 mb-3"><label class="form-label" for="experience_years">Experience (years)</label><input id="experience_years" type="number" min="0" name="experience_years" class="form-control" value="<?= (int) ($trainer['experience_years'] ?? 0) ?>"></div>
<div class="col-md-4 mb-3"><label class="form-label" for="status">Status</label><select id="status" name="status" class="form-select"><option <?= ($trainer['status'] ?? '') === 'Active' ? 'selected' : '' ?>>Active</option><option <?= ($trainer['status'] ?? '') === 'Inactive' ? 'selected' : '' ?>>Inactive</option></select></div>
<div class="col-12 mb-3"><label class="form-label" for="bio">About</label><textarea id="bio" name="bio" class="form-control" rows="3"><?= htmlspecialchars($trainer['bio'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea></div>
<div class="col-md-6 mb-3"><label class="form-label" for="new_password">Set or reset password</label><input id="new_password" type="password" name="new_password" minlength="8" class="form-control" autocomplete="new-password"><div class="form-text">Leave blank to keep the current password. Existing trainer accounts need a password set before their first login.</div></div>
</div><button class="btn btn-primary" type="submit">Save trainer</button></form></div></section></div></main>
</div></div></body></html>
