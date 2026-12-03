<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!isAdmin()) {
    redirect('../auth/login.php');
}

$trainer_id = (int)($_GET['trainer_id'] ?? $_POST['trainer_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $member_id = (int)$_POST['member_id'];
    $st = $link->prepare("UPDATE members SET trainer_id = ? WHERE member_id = ?");
    $st->bind_param("ii", $trainer_id, $member_id);
    $st->execute();
}

$t = $link->query("SELECT * FROM trainers WHERE trainer_id = " . $trainer_id)->fetch_assoc();
$members = $link->query("SELECT member_id, member_code, full_name, trainer_id FROM members ORDER BY full_name");
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Allot Trainer</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="admin-page trainer-page">
    <div class="container-fluid admin-shell">
        <div class="row">
            <?php $root_path = '../'; $active_menu = 'trainers'; include __DIR__ . '/../includes/sidebar.php'; ?>
            <main class="col-md-9 p-0">
                <div class="navbar-top d-flex justify-content-between">
                    <h2>Allot Trainer</h2>
                    <a href="add_trainer.php" class="btn btn-light"><i class="fas fa-plus"></i> Add Trainer</a>
                </div>
                <div class="p-4">
                    <div class="card mb-4">
                        <div class="card-body">
                            <h5><?php echo htmlspecialchars($t['full_name'] ?? 'Trainer'); ?></h5>
                            <p class="text-muted">Assign or reassign a member to this trainer.</p>
                            <form method="post">
                                <input type="hidden" name="trainer_id" value="<?php echo $trainer_id; ?>">
                                <div class="input-group">
                                    <select name="member_id" class="form-select" required>
                                        <option value="">Select member</option>
                                        <?php while ($m = $members->fetch_assoc()): ?>
                                            <option value="<?php echo $m['member_id']; ?>">
                                                <?php echo htmlspecialchars($m['full_name'] . ' (' . $m['member_code'] . ')'); ?>
                                            </option>
                                        <?php endwhile; ?>
                                    </select>
                                    <button class="btn btn-primary" type="submit">Assign Member</button>
                                </div>
                            </form>
                        </div>
                    </div>
                    <a class="btn btn-outline-light" href="trainer_list.php">Back to Trainers</a>
                </div>
            </main>
        </div>
    </div>
</body>
</html>
