<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!isAdmin()) {
    redirect('../auth/login.php');
}

$errors = [];
$form = ['full_name' => '', 'specialization' => '', 'phone' => '', 'email' => '', 'experience_years' => '0', 'bio' => '', 'status' => 'Active'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($form as $field => $default) {
        $form[$field] = trim((string) ($_POST[$field] ?? $default));
    }
    $form['email'] = strtolower($form['email']);
    $password = (string) ($_POST['password'] ?? '');

    if ($form['full_name'] === '') $errors[] = 'Enter the trainer’s name.';
    if ($form['email'] !== '' && !filter_var($form['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email address.';
    if ($password === '') $errors[] = 'Set an initial password for the trainer account.';
    elseif (strlen($password) < 8) $errors[] = 'The password must contain at least 8 characters.';
    if (!in_array($form['status'], ['Active', 'Inactive'], true)) $errors[] = 'Choose a valid account status.';

    if (!$errors) {
        $password_hash = hashPassword($password);
        $experience_years = max(0, (int) $form['experience_years']);
        $pending_code = 'TMP-TRN-' . bin2hex(random_bytes(10));

        try {
            $link->begin_transaction();
            $insert = $link->prepare('INSERT INTO trainers (trainer_code, full_name, specialization, phone, email, password, experience_years, bio, status) VALUES (?, ?, ?, ?, NULLIF(?, \'\'), ?, ?, ?, ?)');
            $insert->bind_param('ssssssiss', $pending_code, $form['full_name'], $form['specialization'], $form['phone'], $form['email'], $password_hash, $experience_years, $form['bio'], $form['status']);
            if (!$insert->execute()) {
                throw new RuntimeException('Trainer record could not be saved.');
            }

            $trainer_id = (int) $link->insert_id;
            $trainer_code = formatAccountId('TRN', $trainer_id);
            $set_code = $link->prepare('UPDATE trainers SET trainer_code = ? WHERE trainer_id = ?');
            $set_code->bind_param('si', $trainer_code, $trainer_id);
            if (!$set_code->execute()) {
                throw new RuntimeException('Trainer ID could not be assigned.');
            }
            $link->commit();
            showAlert('success', 'Trainer added', 'Trainer ID: ' . $trainer_code . '. Share this ID and the chosen password with the trainer.');
            redirect('trainer_list.php');
        } catch (Throwable $error) {
            $link->rollback();
            $errors[] = 'Unable to create the trainer account. Check that the email is not already in use.';
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Add Trainer | Iron District</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="admin-page trainer-page">
<div class="container-fluid"><div class="row">
    <?php $root_path = '../'; $active_menu = 'trainers'; include __DIR__ . '/../includes/sidebar.php'; ?>
    <main class="col-md-9 p-0"><header class="navbar-top"><h2>Add Trainer</h2><a class="btn btn-light" href="trainer_list.php">Back to trainers</a></header><div class="p-4">
        <?php foreach ($errors as $error): ?><div class="alert alert-danger"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div><?php endforeach; ?>
        <section class="card"><div class="card-body"><form method="post" autocomplete="off"><div class="row">
            <div class="col-md-6 mb-3"><label class="form-label" for="full_name">Full name *</label><input id="full_name" name="full_name" class="form-control" required value="<?= htmlspecialchars($form['full_name'], ENT_QUOTES, 'UTF-8') ?>"></div>
            <div class="col-md-6 mb-3"><label class="form-label" for="specialization">Specialization</label><input id="specialization" name="specialization" class="form-control" value="<?= htmlspecialchars($form['specialization'], ENT_QUOTES, 'UTF-8') ?>"></div>
            <div class="col-md-6 mb-3"><label class="form-label" for="phone">Phone</label><input id="phone" name="phone" class="form-control" value="<?= htmlspecialchars($form['phone'], ENT_QUOTES, 'UTF-8') ?>"></div>
            <div class="col-md-6 mb-3"><label class="form-label" for="email">Email</label><input id="email" type="email" name="email" class="form-control" oninput="this.value=this.value.toLowerCase()" value="<?= htmlspecialchars($form['email'], ENT_QUOTES, 'UTF-8') ?>"></div>
            <div class="col-md-4 mb-3"><label class="form-label" for="experience_years">Experience (years)</label><input id="experience_years" type="number" min="0" name="experience_years" class="form-control" value="<?= (int) $form['experience_years'] ?>"></div>
            <div class="col-md-4 mb-3"><label class="form-label" for="status">Status</label><select id="status" name="status" class="form-select"><option <?= $form['status'] === 'Active' ? 'selected' : '' ?>>Active</option><option <?= $form['status'] === 'Inactive' ? 'selected' : '' ?>>Inactive</option></select></div>
            <div class="col-12 mb-3"><label class="form-label" for="bio">About</label><textarea id="bio" name="bio" class="form-control" rows="3"><?= htmlspecialchars($form['bio'], ENT_QUOTES, 'UTF-8') ?></textarea></div>
            <div class="col-md-6 mb-3"><label class="form-label" for="password">Initial password *</label><input id="password" type="password" name="password" minlength="8" class="form-control" autocomplete="new-password" required><div class="form-text">The trainer signs in with the generated trainer ID and this password.</div></div>
        </div><button class="btn btn-primary" type="submit">Create trainer account</button></form></div></section>
    </div></main>
</div></div>
</body>
</html>
