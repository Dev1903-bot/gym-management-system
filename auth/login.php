<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';
$login_error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($username === '' || $password === '') {
        $login_error = 'Enter your ID and password.';
    } else {
        $accounts = [
            ['admin', 'SELECT admin_id AS id, username AS login_id, password, name FROM admins WHERE username = ?', '../admin/dashboard.php'],
            ['member', 'SELECT member_id AS id, member_code AS login_id, password, full_name AS name FROM members WHERE member_code = ?', '../members/member_dashboard.php'],
            ['trainer', "SELECT trainer_id AS id, trainer_code AS login_id, password, full_name AS name FROM trainers WHERE trainer_code = ? AND status = 'Active'", '../trainers/trainer_dashboard.php'],
        ];

        foreach ($accounts as [$role, $sql, $destination]) {
            $lookup = $link->prepare($sql);
            $login_id = $role === 'trainer' ? strtoupper($username) : $username;
            $lookup->bind_param('s', $login_id);
            $lookup->execute();
            $account = $lookup->get_result()->fetch_assoc();
            $lookup->close();

            if ($account && !empty($account['password']) && verifyPassword($password, $account['password'])) {
                session_regenerate_id(true);
                $_SESSION['loggedin'] = true;
                $_SESSION['id'] = (int) $account['id'];
                $_SESSION['username'] = $account['login_id'];
                $_SESSION['name'] = $account['name'];
                $_SESSION['user_type'] = $role;
                showAlert('success', 'Welcome!', 'You are signed in.');
                redirect($destination);
            }
        }
        $login_error = 'The ID or password is incorrect.';
    }
}

echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Login | Iron District</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet"><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css"><link rel="stylesheet" href="../assets/css/style.css"></head><body>';
?>

<style>
    :root {
        --iron-black: #050505;
        --iron-panel: #111111;
        --iron-white: #f4f4f1;
        --iron-muted: #a5a5a1;
        --iron-red: #ed2939;
        --iron-red-dark: #b91727;
        --iron-line: #2c2c2c;
    }

    body {
        background: var(--iron-black);
        color: var(--iron-white);
        font-family: Arial, Helvetica, sans-serif;
    }

    .iron-login-page {
        min-height: 100vh;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 3rem 1rem;
        background: radial-gradient(circle at 85% 15%, rgba(237, 41, 57, .12), transparent 30%), var(--iron-black);
    }

    .iron-login-shell {
        width: min(960px, 100%);
        display: grid;
        grid-template-columns: 1.05fr .95fr;
        overflow: hidden;
        background: var(--iron-panel);
        border: 1px solid var(--iron-line);
        box-shadow: 0 1.5rem 4rem rgba(0, 0, 0, .45);
    }

    .iron-login-visual {
        position: relative;
        min-height: 600px;
        display: flex;
        align-items: flex-end;
        padding: 2.5rem;
        background: linear-gradient(0deg, rgba(0,0,0,.97) 0%, rgba(0,0,0,.5) 48%, rgba(0,0,0,.18) 100%), url('../assets/images/getreddy.jpeg') center / cover no-repeat;
    }

    .iron-back-link {
        position: absolute;
        top: 1.5rem;
        left: 1.75rem;
        z-index: 2;
        padding: .6rem .85rem;
        border: 1px solid rgba(255,255,255,.35);
        background: rgba(0,0,0,.45);
        color: var(--iron-white);
        font-size: .68rem;
        font-weight: 800;
        letter-spacing: .1em;
        text-decoration: none;
        text-transform: uppercase;
        transition: background .2s ease, border-color .2s ease;
    }

    .iron-back-link:hover {
        background: var(--iron-red);
        border-color: var(--iron-red);
        color: #ffffff;
        text-decoration: none;
    }

    .iron-login-brand {
        color: var(--iron-white);
        font-size: 1.35rem;
        font-weight: 900;
        letter-spacing: .08em;
        line-height: .9;
        text-transform: uppercase;
    }

    .iron-login-brand span,
    .iron-login-kicker,
    .iron-login-visual h2 span {
        color: var(--iron-red);
    }

    .iron-login-visual h2 {
        margin: 1.25rem 0 0;
        color: var(--iron-white);
        font-size: clamp(2.8rem, 6vw, 5rem);
        font-weight: 900;
        letter-spacing: -.06em;
        line-height: .85;
        text-transform: uppercase;
    }

    .iron-login-form {
        padding: clamp(2rem, 5vw, 4.5rem);
        align-self: center;
    }

    .iron-login-kicker {
        margin-bottom: .8rem;
        font-size: .7rem;
        font-weight: 800;
        letter-spacing: .2em;
        text-transform: uppercase;
    }

    .iron-login-form h1 {
        margin-bottom: .7rem;
        color: var(--iron-white);
        font-size: 2.35rem;
        font-weight: 900;
        letter-spacing: -.04em;
        text-transform: uppercase;
    }

    .iron-login-copy {
        margin-bottom: 2rem;
        color: var(--iron-muted);
        line-height: 1.6;
    }

    .iron-login-form label {
        margin-bottom: .5rem;
        color: var(--iron-white);
        font-size: .72rem;
        font-weight: 800;
        letter-spacing: .08em;
        text-transform: uppercase;
    }

    .iron-login-form .form-control {
        height: 52px;
        background: #090909;
        border: 1px solid var(--iron-line);
        border-radius: 0;
        color: var(--iron-white);
    }

    .iron-login-form .form-control:focus {
        border-color: var(--iron-red);
        box-shadow: 0 0 0 .2rem rgba(237, 41, 57, .16);
    }

    .iron-login-form .form-control.is-invalid {
        border-color: var(--iron-red);
    }

    .iron-login-btn {
        width: 100%;
        padding: .95rem 1rem;
        background: var(--iron-red);
        border: 1px solid var(--iron-red);
        border-radius: 0;
        color: #ffffff;
        font-weight: 800;
        letter-spacing: .12em;
        text-transform: uppercase;
    }

    .iron-login-btn:hover,
    .iron-login-btn:focus {
        background: var(--iron-red-dark);
        border-color: var(--iron-red-dark);
        color: #ffffff;
    }

    .iron-login-alert {
        background: rgba(237, 41, 57, .12);
        border: 1px solid var(--iron-red);
        border-radius: 0;
        color: #ffb8bf;
    }

    .iron-login-form .invalid-feedback {
        color: #ff8d97;
    }

    @media (max-width: 768px) {
        .iron-login-shell { grid-template-columns: 1fr; }
        .iron-login-visual { min-height: 260px; padding: 2rem; }
    }
    .iron-login-visual {
        position: relative;
        min-height: 600px;
        display: flex;
        align-items: flex-end;
        padding: 2.5rem;
        background: linear-gradient(0deg, rgba(0,0,0,.97) 0%, rgba(0,0,0,.5) 48%, rgba(0,0,0,.18) 100%), url('../assets/images/getreddy.jpeg') center / cover no-repeat;
    }
</style>

<div class="iron-login-page">
    <div class="iron-login-shell">
        <section class="iron-login-visual" aria-label="Your Strongest Version fitness image">
            <a class="iron-back-link" href="../index.php">← Back to Home</a>
            <div>
                <div class="iron-login-brand"><span>✕</span> IRON<br><span>DISTRICT</span></div>
                <h2>Built<br><span>Different.</span></h2>
            </div>
           
        </section>

        <section class="iron-login-form">
            <div class="iron-login-kicker">Member and staff access</div>
            <h1>Welcome back.</h1>
            <p class="iron-login-copy">Sign in with your account ID and password to open the right dashboard. Member IDs look like <strong>MEM0001</strong>; trainer IDs look like <strong>TRN0001</strong>.</p>

            <?php if ($login_error !== ''): ?>
                <div class="alert iron-login-alert"><?php echo htmlspecialchars($login_error, ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>

            <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
                <div class="mb-3">
                    <label for="username">Admin username, member ID or trainer ID</label>
                    <input type="text" name="username" id="username" class="form-control" value="<?php echo htmlspecialchars($username, ENT_QUOTES, 'UTF-8'); ?>" autocomplete="username" required>
                </div>
                <div class="mb-4">
                    <label for="password">Password</label>
                    <input type="password" name="password" id="password" class="form-control" autocomplete="current-password" required>
                </div>
                <div class="d-grid">
                    <input type="submit" class="btn iron-login-btn" value="Enter the District ↗">
                </div>
            </form>
        </section>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script><script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script></body></html>

<?php if (isset($_SESSION["alert"])): ?>
<script>
    Swal.fire({
        icon: "<?php echo $_SESSION["alert"]["type"]; ?>",
        title: "<?php echo $_SESSION["alert"]["title"]; ?>",
        text: "<?php echo $_SESSION["alert"]["message"]; ?>"
    });
</script>
<?php unset($_SESSION["alert"]); endif; ?>
