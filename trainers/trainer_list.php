<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!isAdmin()) {
    redirect('../auth/login.php');
}

$search = trim($_GET['search'] ?? '');
$search_sql = '';
if ($search !== '') { 
    $safe_search = mysqli_real_escape_string($link, $search); 
    $search_sql = "WHERE t.full_name LIKE '%$safe_search%' OR t.trainer_code LIKE '%$safe_search%' OR t.specialization LIKE '%$safe_search%'"; 
}

$result = mysqli_query($link, "SELECT t.*, COUNT(m.member_id) assigned_members FROM trainers t LEFT JOIN members m ON m.trainer_id=t.trainer_id $search_sql GROUP BY t.trainer_id ORDER BY t.created_at DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Trainer Management - Gym Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <?php $root_path = '../'; $active_menu = 'trainers'; include __DIR__ . '/../includes/sidebar.php'; ?>

            <!-- Main Content -->
            <div class="col-md-9 p-0">
                <div class="navbar-top d-flex justify-content-between align-items-center">
                    <h2 class="mb-0">Trainer Management</h2>
                    <a href="add_trainer.php" class="btn btn-light"><i class="fas fa-plus"></i> Add Trainer</a>
                </div>

                <div class="container-fluid p-4">
                    <?php if (!empty($_SESSION['alert'])): $notice = $_SESSION['alert']; unset($_SESSION['alert']); ?>
                        <div class="alert alert-<?= ($notice['type'] ?? '') === 'error' ? 'danger' : 'success' ?>" role="status">
                            <strong><?= htmlspecialchars($notice['title'] ?? 'Trainer saved', ENT_QUOTES, 'UTF-8') ?>:</strong>
                            <?= htmlspecialchars($notice['message'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Search Box -->
                    <div class="card mb-4">
                        <div class="card-body">
                            <form method="get" class="row g-2">
                                <div class="col-md-9">
                                    <input type="search" name="search" class="form-control" placeholder="Search by trainer name, ID or specialization" value="<?php echo htmlspecialchars($search); ?>">
                                </div>
                                <div class="col-md-3">
                                    <button class="btn btn-primary w-100"><i class="fas fa-search"></i> Search</button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Trainers Table -->
                    <div class="card">
                        <div class="card-body table-responsive">
                            <table class="table align-middle">
                                <thead>
                                    <tr>
                                        <th>Trainer</th>
                                        <th>Specialization</th>
                                        <th>Contact</th>
                                        <th>Members</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (mysqli_num_rows($result) > 0): ?>
                                        <?php while($t = mysqli_fetch_assoc($result)): ?>
                                            <tr>
                                                <td>
                                                    <strong><?php echo htmlspecialchars($t['full_name']); ?></strong><br>
                                                    <small class="text-muted"><?php echo htmlspecialchars($t['trainer_code']); ?></small>
                                                </td>
                                                <td><?php echo htmlspecialchars($t['specialization'] ?: '—'); ?></td>
                                                <td>
                                                    <?php echo htmlspecialchars($t['phone'] ?: '—'); ?><br>
                                                    <small class="text-muted"><?php echo htmlspecialchars($t['email'] ?: '—'); ?></small>
                                                </td>
                                                <td><span class="badge bg-secondary"><?php echo $t['assigned_members']; ?></span></td>
                                                <td><span class="badge bg-<?php echo $t['status'] === 'Active' ? 'success' : 'secondary'; ?>"><?php echo $t['status']; ?></span></td>
                                                <td>
                                                    <a class="btn btn-sm btn-outline-primary" href="edit_trainer.php?id=<?php echo $t['trainer_id']; ?>">Edit</a>
                                                    <a class="btn btn-sm btn-outline-danger" href="delete_trainer.php?id=<?php echo $t['trainer_id']; ?>" onclick="return confirm('Delete this trainer? Existing member assignments will be cleared.')">Delete</a>
                                                    <a class="btn btn-sm btn-outline-warning" href="allot_trainer.php?trainer_id=<?php echo $t['trainer_id']; ?>">Allot</a>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="6" class="text-center py-3">No trainers found.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
