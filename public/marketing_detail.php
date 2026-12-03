<?php
$pageTitle = $pageTitle ?? 'Iron District';
$eyebrow = $eyebrow ?? 'Iron District';
$heading = $heading ?? 'Built different.';
$intro = $intro ?? '';
$sections = $sections ?? [];
$plans = $plans ?? [];
$coaches = $coaches ?? [];
$actionLabel = $actionLabel ?? 'Member sign in';
$actionHref = $actionHref ?? '../auth/login.php';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?> | Iron District</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        :root { --black: #050505; --panel: #111; --white: #f4f4f1; --muted: #aaa; --red: #ed2939; --line: #2a2a2a; }
        * { box-sizing: border-box; }
        body { margin: 0; background: var(--black); color: var(--white); font-family: Arial, Helvetica, sans-serif; }
        a { color: inherit; }
        .site-nav { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 1rem; padding: 1.3rem clamp(1rem, 5vw, 5rem); border-bottom: 1px solid var(--line); font-size: .75rem; text-transform: uppercase; letter-spacing: .08em; }
        .brand { font-weight: 900; line-height: .9; text-decoration: none; }
        .brand-mark, .red, .eyebrow { color: var(--red); }
        .nav-links { display: flex; flex-wrap: wrap; gap: 1.1rem; }
        .nav-links a { color: var(--muted); text-decoration: none; }
        .nav-links a:hover, .nav-links a[aria-current="page"] { color: var(--white); }
        .button-red { display: inline-block; padding: .85rem 1.2rem; background: var(--red); color: #fff; text-decoration: none; font-weight: 800; }
        .button-red:hover { background: #b91727; color: #fff; }
        .detail-hero { padding: clamp(4rem, 10vw, 8rem) clamp(1rem, 8vw, 8rem); border-bottom: 1px solid var(--line); background: radial-gradient(circle at 80% 20%, rgba(237,41,57,.15), transparent 35%); }
        .eyebrow { font-size: .75rem; font-weight: 800; letter-spacing: .2em; text-transform: uppercase; }
        .detail-hero h1 { max-width: 900px; margin: 1rem 0; font-size: clamp(3rem, 8vw, 7rem); line-height: .9; letter-spacing: -.06em; text-transform: uppercase; }
        .detail-hero p { max-width: 720px; color: var(--muted); font-size: 1.1rem; line-height: 1.7; }
        .detail-content { padding: clamp(3rem, 7vw, 6rem) clamp(1rem, 8vw, 8rem); }
        .section-title { margin-bottom: 1.5rem; font-size: clamp(1.8rem, 4vw, 3rem); font-weight: 800; text-transform: uppercase; }
        .detail-card { height: 100%; padding: 1.7rem; background: var(--panel); border: 1px solid var(--line); border-top: 3px solid var(--red); }
        .detail-card h2 { font-size: 1.25rem; text-transform: uppercase; }
        .detail-card p { color: var(--muted); line-height: 1.7; }
        .plan-price { margin: .75rem 0; font-size: 2rem; font-weight: 800; }
        .detail-note { padding: 1rem 1.25rem; border-left: 3px solid var(--red); background: var(--panel); color: var(--muted); }
        .back { display: inline-block; margin-top: 2rem; color: var(--muted); text-decoration: none; }
        .back:hover { color: var(--white); }
        .site-footer { padding: 1.5rem clamp(1rem, 5vw, 5rem); border-top: 1px solid var(--line); color: var(--muted); }
        @media (max-width: 700px) { .site-nav { align-items: flex-start; } .nav-links { order: 3; width: 100%; gap: .8rem 1rem; font-size: .68rem; } .site-nav > .button-red { margin-left: auto; } }
    </style>
</head>
<body>
    <nav class="site-nav" aria-label="Main navigation">
        <a class="brand" href="index.php"><span class="brand-mark"><i class="fas fa-dumbbell" aria-hidden="true"></i></span> IRON<br><span class="red">DISTRICT</span></a>
        <div class="nav-links"><a href="about.php">About</a><a href="training.php">Training</a><a href="coaches.php">Coaches</a><a href="pricing.php">Pricing</a><a href="contact.php">Contact</a></div>
        <a class="button-red" href="<?= htmlspecialchars($actionHref, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($actionLabel, ENT_QUOTES, 'UTF-8') ?></a>
    </nav>

    <main>
        <section class="detail-hero">
            <div class="eyebrow"><?= htmlspecialchars($eyebrow, ENT_QUOTES, 'UTF-8') ?></div>
            <h1><?= htmlspecialchars($heading, ENT_QUOTES, 'UTF-8') ?></h1>
            <p><?= htmlspecialchars($intro, ENT_QUOTES, 'UTF-8') ?></p>
            <a class="button-red" href="<?= htmlspecialchars($actionHref, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($actionLabel, ENT_QUOTES, 'UTF-8') ?> <span aria-hidden="true">↗</span></a>
        </section>

        <?php if ($plans): ?>
            <section class="detail-content" aria-labelledby="plan-heading">
                <div class="eyebrow">Current options</div>
                <h2 class="section-title" id="plan-heading">Membership plans</h2>
                <div class="row g-4">
                    <?php foreach ($plans as $plan): ?>
                        <div class="col-md-6 col-xl-4"><article class="detail-card">
                            <h3 class="h5 text-uppercase"><?= htmlspecialchars($plan['plan_name'], ENT_QUOTES, 'UTF-8') ?></h3>
                            <div class="plan-price">₹<?= number_format((float) $plan['price'], 2) ?></div>
                            <p class="text-white mb-2"><?= htmlspecialchars($plan['duration_type'], ENT_QUOTES, 'UTF-8') ?> · <?= (int) $plan['duration_days'] ?> days</p>
                            <p><?= htmlspecialchars($plan['description'] ?: 'Membership access as described by the gym team.', ENT_QUOTES, 'UTF-8') ?></p>
                            <a class="button-red" href="../auth/login.php">Sign in to choose this plan</a>
                        </article></div>
                    <?php endforeach; ?>
                </div>
                <p class="detail-note mt-4 mb-0">Plan information is read from the gym’s active membership list. A member’s plan activates only after checkout succeeds.</p>
            </section>
        <?php endif; ?>

        <?php if ($coaches): ?>
            <section class="detail-content pt-0" aria-labelledby="coach-heading">
                <div class="eyebrow">Meet the team</div>
                <h2 class="section-title" id="coach-heading">Our coaches</h2>
                <div class="row g-4">
                    <?php foreach ($coaches as $coach): ?>
                        <div class="col-md-6 col-xl-4"><article class="detail-card">
                            <h3 class="h5 text-uppercase"><?= htmlspecialchars($coach['full_name'], ENT_QUOTES, 'UTF-8') ?></h3>
                            <p class="text-white mb-2"><?= htmlspecialchars($coach['specialization'] ?: 'General fitness', ENT_QUOTES, 'UTF-8') ?> · <?= (int) $coach['experience_years'] ?> years</p>
                            <p><?= htmlspecialchars($coach['bio'] ?: 'Ask the gym team about this coach’s approach and availability.', ENT_QUOTES, 'UTF-8') ?></p>
                        </article></div>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

        <?php if ($sections): ?>
            <section class="detail-content <?= ($plans || $coaches) ? 'pt-0' : '' ?>" aria-label="More information">
                <div class="row g-4">
                    <?php foreach ($sections as $section): ?>
                        <div class="col-md-6 col-xl-4"><article class="detail-card"><h2><?= htmlspecialchars($section[0], ENT_QUOTES, 'UTF-8') ?></h2><p class="mb-0"><?= htmlspecialchars($section[1], ENT_QUOTES, 'UTF-8') ?></p></article></div>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>
    </main>

    <footer class="site-footer d-flex justify-content-between flex-wrap gap-2"><span><i class="fas fa-dumbbell me-1" aria-hidden="true"></i> Iron District Gym</span><span><a href="contact.php">Contact</a> · <a href="../auth/login.php">Member sign in</a></span></footer>
</body>
</html>
