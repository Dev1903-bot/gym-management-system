<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!isTrainer()) {
    redirect('../auth/login.php');
}

$trainer_id = (int) $_SESSION['id'];
$profile_query = $link->prepare("SELECT trainer_code, full_name, specialization, phone, email, experience_years, bio, status FROM trainers WHERE trainer_id = ? AND status = 'Active'");
$profile_query->bind_param('i', $trainer_id);
$profile_query->execute();
$trainer = $profile_query->get_result()->fetch_assoc();

if (!$trainer) {
    $_SESSION = [];
    session_destroy();
    redirect('../auth/login.php');
}

$member_query = $link->prepare("SELECT member_code, full_name, email, phone, status, membership_end FROM members WHERE trainer_id = ? ORDER BY full_name");
$member_query->bind_param("i", $trainer_id);
$member_query->execute();
$members = $member_query->get_result()->fetch_all(MYSQLI_ASSOC);

$assigned_members = count($members);
$active_members = 0;
foreach ($members as $m) {
    if ($m['status'] === 'Active') {
        $active_members++;
    }
}

$attendance_query = $link->prepare("SELECT COUNT(*) AS total FROM trainer_attendance WHERE trainer_id = ? AND status = 'Present'");
$attendance_query->bind_param("i", $trainer_id);
$attendance_query->execute();
$attendance_days = (int) $attendance_query->get_result()->fetch_assoc()['total'];

function escapeTrainerValue($value) {
    return htmlspecialchars($value ?? '');
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Trainer Dashboard | Iron District</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        :root {
            --iron-black: #050505;
            --iron-panel: #111111;
            --iron-white: #f4f4f1;
            --iron-muted: #b6b6b2;
            --iron-red: #ed2939;
            --iron-line: #2a2a2a;
        }
        body { min-height: 100vh; background: var(--iron-black); color: var(--iron-white); }
        .trainer-nav {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            padding: 1rem clamp(1rem, 4vw, 3rem);
            background: var(--iron-black);
            color: var(--iron-white);
            border-bottom: 4px solid var(--iron-red);
        }
        .trainer-brand { display: flex; align-items: center; gap: .75rem; color: var(--iron-white); text-decoration: none; font-weight: 800; letter-spacing: .06em; }
        .trainer-brand i { color: var(--iron-red); font-size: 1.7rem; }
        .trainer-header, .trainer-stat { background: var(--iron-panel); color: var(--iron-white); border: 1px solid var(--iron-line); border-left: 4px solid var(--iron-red); border-radius: 0; }
        .trainer-header { padding: 2rem; margin-bottom: 1.5rem; }
        .trainer-avatar { width: 84px; height: 84px; display: grid; place-items: center; border-radius: 50%; background: #262626; color: var(--iron-red); font-size: 2rem; }
        .trainer-stat { padding: 1.25rem; min-height: 128px; }
        .trainer-stat .stat-label { color: var(--iron-muted); font-size: .76rem; text-transform: uppercase; letter-spacing: .08em; }
        .trainer-stat .stat-value { margin: .45rem 0 0; color: var(--iron-white); font-size: 1.8rem; font-weight: 800; }
        .trainer-panel { background: var(--iron-panel) !important; color: var(--iron-white); border: 1px solid var(--iron-line); border-radius: 0; box-shadow: none; }
        .trainer-panel .card-header { background: #181818; color: var(--iron-white); border-bottom: 1px solid var(--iron-line); padding: 1rem 1.25rem; }
        .trainer-panel .card-header h2, .trainer-panel .card-body { color: var(--iron-white); }
        .trainer-panel .card-body { background: var(--iron-panel); }
        .trainer-panel a { color: var(--iron-white); text-decoration-color: var(--iron-red); text-underline-offset: .15em; }
        .trainer-panel a:hover { color: #fff; text-decoration-thickness: 2px; }
        .trainer-table { --bs-table-bg: transparent; --bs-table-color: var(--iron-white); --bs-table-border-color: var(--iron-line); margin-bottom: 0; }
        .trainer-table th, .trainer-table td { color: var(--iron-white); }
        .trainer-table th { white-space: nowrap; }
        @media (max-width: 575px) { .trainer-header { padding: 1.25rem; } .trainer-nav { flex-wrap: wrap; } }
    </style>
</head>
<body>
    <header class="trainer-nav">
        <a class="trainer-brand" href="trainer_dashboard.php"><i class="fas fa-dumbbell" aria-hidden="true"></i><span>IRON DISTRICT<br><small class="fw-normal">TRAINER PORTAL</small></span></a>
        <a href="../auth/logout.php" class="btn btn-outline-light"><i class="fas fa-sign-out-alt me-1" aria-hidden="true"></i> Log out</a>
    </header>

    <main class="container py-4 py-lg-5">
        <section class="trainer-header">
            <div class="row align-items-center g-3">
                <div class="col-auto"><div class="trainer-avatar" aria-label="Dumbbell logo"><i class="fas fa-dumbbell" aria-hidden="true"></i></div></div>
                <div class="col">
                    <p class="text-uppercase small fw-bold mb-1" style="color: var(--iron-red); letter-spacing: .12em;">Trainer dashboard</p>
                    <h1 class="h2 mb-2"><?= escapeTrainerValue($trainer['full_name']) ?></h1>
                    <p class="mb-1"><strong>Trainer ID:</strong> <span class="font-monospace"><?= escapeTrainerValue($trainer['trainer_code']) ?></span></p>
                    <p class="mb-0 text-light-emphasis"><?= escapeTrainerValue($trainer['specialization'] ?: 'General fitness') ?> · <?= (int) $trainer['experience_years'] ?> years of experience</p>
                </div>
            </div>
        </section>

        <section class="row g-3 mb-4" aria-label="Trainer statistics">
            <div class="col-6 col-lg-3"><article class="trainer-stat"><div class="stat-label">Assigned members</div><p class="stat-value"><?= $assigned_members ?></p></article></div>
            <div class="col-6 col-lg-3"><article class="trainer-stat"><div class="stat-label">Active members</div><p class="stat-value"><?= $active_members ?></p></article></div>
            <div class="col-6 col-lg-3"><article class="trainer-stat"><div class="stat-label">Experience</div><p class="stat-value"><?= (int) $trainer['experience_years'] ?> <small class="fs-6">years</small></p></article></div>
            <div class="col-6 col-lg-3"><article class="trainer-stat"><div class="stat-label">Attendance days</div><p class="stat-value"><?= $attendance_days ?></p></article></div>
        </section>

        <section class="row g-4 mb-4">
            <div class="col-lg-5">
                <article class="card trainer-panel h-100">
                    <div class="card-header"><h2 class="h5 mb-0"><i class="fas fa-id-card me-2 text-danger" aria-hidden="true"></i>My profile</h2></div>
                    <div class="card-body">
                        <p><strong>Specialization:</strong> <?= escapeTrainerValue($trainer['specialization'] ?: 'General fitness') ?></p>
                        <p><strong>Email:</strong> <?= escapeTrainerValue($trainer['email'] ?: 'Not provided') ?></p>
                        <p><strong>Phone:</strong> <?= escapeTrainerValue($trainer['phone'] ?: 'Not provided') ?></p>
                        <p class="mb-0"><strong>About:</strong><br><?= nl2br(escapeTrainerValue($trainer['bio'] ?: 'Your trainer profile is ready.')) ?></p>
                    </div>
                </article>
            </div>
            <div class="col-lg-7">
                <article class="card trainer-panel h-100">
                    <div class="card-header"><h2 class="h5 mb-0"><i class="fas fa-users me-2 text-danger" aria-hidden="true"></i>Assigned members</h2></div>
                    <div class="card-body table-responsive">
                        <table class="table trainer-table align-middle mb-0">
                            <thead><tr><th>Member ID</th><th>Name</th><th>Contact</th><th>Status</th><th>Ends</th></tr></thead>
                            <tbody>
                            <?php if ($members): ?>
                                <?php foreach ($members as $member): ?>
                                    <tr>
                                        <td class="font-monospace"><?= escapeTrainerValue($member['member_code']) ?></td>
                                        <td><?= escapeTrainerValue($member['full_name']) ?></td>
                                        <td><a href="mailto:<?= escapeTrainerValue($member['email']) ?>"><?= escapeTrainerValue($member['email']) ?></a><br><small><?= escapeTrainerValue($member['phone']) ?></small></td>
                                        <td><span class="badge text-bg-<?= $member['status'] === 'Active' ? 'success' : ($member['status'] === 'Expired' ? 'danger' : 'secondary') ?>"><?= escapeTrainerValue($member['status']) ?></span></td>
                                        <td><?= escapeTrainerValue($member['membership_end'] ?: '—') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="5" class="text-center text-muted py-4">No members have been assigned yet. Ask the gym administrator to assign your members.</td></tr>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </article>
            </div>
        </section>
    </main>
</body>
</html>
