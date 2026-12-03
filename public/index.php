<?php
$pageTitle = 'Iron District | Train with purpose';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Explore training, coaching and gym memberships at Iron District.">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
        <style>
        :root { --black: #000000; --panel: #111; --white: #f4f4f1; --muted: #aaa; --red: #ed2939; --line: #2a2a2a; }
        * { box-sizing: border-box; }
        body { margin: 0; background: var(--black); color: var(--white); font-family: Arial, Helvetica, sans-serif; }
        a { color: inherit; }
        .site-nav { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 1rem; padding: 1.25rem clamp(1rem, 5vw, 4rem); border-bottom: 1px solid var(--line); text-transform: uppercase; letter-spacing: .08em; font-size: .72rem; font-weight: 700; background: #000000; }
        .brand { display: flex; align-items: center; gap: .55rem; font-size: 1rem; line-height: .95; text-decoration: none; }
        .brand i, .brand span, .red, .eyebrow { color: var(--red); }
        .brand i { font-size: 1.4rem; }
        .nav-links { display: flex; flex-wrap: wrap; gap: 1.2rem; }
        .nav-links a { color: var(--muted); text-decoration: none; transition: color .2s; }
        .nav-links a:hover { color: var(--white); }
        .nav-links a.active { color: var(--white); border-bottom: 2px solid var(--red); padding-bottom: 4px; }
        .button-red { display: inline-block; padding: .85rem 1.4rem; background: var(--red); border: 1px solid var(--red); color: #fff; text-decoration: none; font-size: .75rem; font-weight: 800; letter-spacing: .1em; text-transform: uppercase; transition: background .2s; }
        .button-red:hover { background: #b91727; color: #fff; }

        /* hero section */
        .hero {
            min-height: 560px;
            background: #000000;
            border-bottom: 1px solid var(--red);
            display: flex;
            align-items: center;
            position: relative;
            overflow: hidden;
        }
        .hero-container {
            width: 100%;
            max-width: 1320px;
            margin: 0 auto;
            padding: clamp(2rem, 5vw, 4rem) clamp(1rem, 5vw, 4rem);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 2.5rem;
        }
        .hero-copy {
            flex: 1 1 480px;
            max-width: 580px;
            z-index: 2;
        }
        .eyebrow {
            font-size: .8rem;
            font-weight: 800;
            letter-spacing: .22em;
            text-transform: uppercase;
            color: var(--red);
        }
        .hero h1 {
            margin: 1.2rem 0 .5rem;
            font-size: clamp(3.2rem, 8vw, 6.5rem);
            font-weight: 900;
            letter-spacing: -.05em;
            line-height: .88;
            text-transform: uppercase;
        }
        .hero-divider {
            width: 110px;
            height: 4px;
            background: var(--red);
            margin: 1.2rem 0 1.5rem;
        }
        .hero p {
            max-width: 480px;
            color: #d0d0cc;
            line-height: 1.7;
            margin: 0 0 2rem;
            font-size: .98rem;
        }

        /* hero image */
        .hero-visual {
            flex: 1 1 520px;
            max-width: 620px;
            height: 380px;
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .hero-image {
            width: 100%;
            height: 100%;
            /* background image path */
            background-image: 
                radial-gradient(ellipse at center, rgba(0,0,0,0) 35%, rgba(0,0,0,0.5) 65%, #000000 95%),
                linear-gradient(to right, #000000 0%, rgba(0,0,0,0) 15%, rgba(0,0,0,0) 85%, #000000 100%),
                linear-gradient(to bottom, #000000 0%, rgba(0,0,0,0) 15%, rgba(0,0,0,0) 85%, #000000 100%),
                url('assets/images/FOCUS.jpeg');
            background-position: center center, center center, center center, 52% 48%;
            background-size: 100% 100%, 100% 100%, 100% 100%, 175% auto;
            background-repeat: no-repeat;
            -webkit-mask-image: radial-gradient(ellipse 80% 75% at 50% 50%, #000000 45%, transparent 96%);
            mask-image: radial-gradient(ellipse 80% 75% at 50% 50%, #000000 45%, transparent 96%);
        }

        .highlights { display: grid; grid-template-columns: repeat(3, 1fr); border-bottom: 1px solid var(--line); }
        .highlight { padding: 1.7rem clamp(1rem, 4vw, 3rem); border-right: 1px solid var(--line); }
        .highlight:last-child { border: 0; }
        .highlight strong { display: block; font-size: 1.7rem; }
        .highlight span { color: var(--red); font-size: .7rem; font-weight: 700; letter-spacing: .12em; text-transform: uppercase; }
        .section { padding: clamp(3rem, 7vw, 6rem) clamp(1rem, 6vw, 5rem); }
        .section-heading { max-width: 750px; margin-bottom: 2rem; }
        .section-heading h2 { margin: .75rem 0; font-size: clamp(2.3rem, 6vw, 4.5rem); font-weight: 900; line-height: .95; text-transform: uppercase; }
        .section-heading p, .info-card p { color: var(--muted); line-height: 1.75; }
        .info-card { height: 100%; padding: 1.7rem; background: var(--panel); border: 1px solid var(--line); border-top: 3px solid var(--red); }
        .info-card .icon { color: var(--red); font-size: 1.4rem; }
        .info-card h3 { margin: 1rem 0 .65rem; font-size: 1.2rem; text-transform: uppercase; }
        .split-section { background: #0b0b0b; border-top: 1px solid var(--line); border-bottom: 1px solid var(--line); }
        .steps { counter-reset: visit; }
        .step { position: relative; padding: 1.5rem 1.5rem 1.5rem 4.5rem; border-bottom: 1px solid var(--line); }
        .step::before { counter-increment: visit; content: counter(visit, decimal-leading-zero); position: absolute; left: .5rem; color: var(--red); font-weight: 900; font-size: 1.25rem; }
        .step h3 { font-size: 1.1rem; text-transform: uppercase; }
        .step p { margin-bottom: 0; color: var(--muted); line-height: 1.7; }
        .site-footer { padding: 2rem clamp(1rem, 5vw, 4rem); border-top: 1px solid var(--line); color: var(--muted); }
        
        @media (max-width: 900px) {
            .site-nav { align-items: flex-start; }
            .nav-links { order: 3; width: 100%; gap: .8rem 1rem; font-size: .68rem; }
            .site-nav > .button-red { margin-left: auto; }
            .hero { min-height: auto; }
            .hero-container {
                flex-direction: column;
                align-items: flex-start;
                padding: 3rem 1.5rem;
                gap: 2rem;
            }
            .hero-copy {
                width: 100%;
                max-width: 100%;
            }
            .hero-visual {
                width: 100%;
                max-width: 100%;
                height: 280px;
            }
            .hero-image {
                background-size: 100% 100%, 100% 100%, 100% 100%, 160% auto;
            }
            .highlights { grid-template-columns: 1fr; }
            .highlight { border-right: 0; border-bottom: 1px solid var(--line); }
            .highlight:last-child { border: 0; }
        }
    </style>
</head>
<body>
    <nav class="site-nav" aria-label="Main navigation">
        <a class="brand" href="index.php"><i class="fas fa-times me-1" aria-hidden="true"></i><span>IRON<br>DISTRICT</span></a>
        <div class="nav-links">
            <a href="index.php" class="active">Home</a>
            <a href="about.php">About</a>
            <a href="training.php">Training</a>
            <a href="coaches.php">Coaches</a>
            <a href="pricing.php">Pricing</a>
            <a href="contact.php">Contact</a>
        </div>
        <a class="button-red" href="pricing.php">Start Training <span aria-hidden="true">↗</span></a>
    </nav>

    <main>
        <section class="hero" id="top">
            <div class="hero-container">
                <div class="hero-copy">
                    <div class="eyebrow">Discipline today.</div>
                    <h1>Built<br><span class="red">Different.</span></h1>
                    <div class="hero-divider"></div>
                    <p>Your ultimate system for managing members, plans, attendance, and fees. Build the strongest version of your gym.</p>
                    <a class="button-red" href="pricing.php">Start Training <span aria-hidden="true">↗</span></a>
                </div>
                <div class="hero-visual" aria-hidden="true">
                    <div class="hero-image"></div>
                </div>
            </div>
        </section>

        <section class="highlights" aria-label="Gym approach">
            <div class="highlight"><strong>Strength</strong><span>Build a solid foundation</span></div>
            <div class="highlight"><strong>Coaching</strong><span>Get support for your goals</span></div>
            <div class="highlight"><strong>Consistency</strong><span>Keep your progress visible</span></div>
        </section>

        <section class="section" aria-labelledby="training-heading">
            <div class="section-heading"><div class="eyebrow">Find your starting point</div><h2 id="training-heading">Train with a plan.</h2><p>Explore different ways to move and choose a routine that fits your experience and schedule. Ask the gym team about current session availability.</p></div>
            <div class="row g-4">
                <div class="col-md-4"><article class="info-card"><i class="fas fa-dumbbell icon" aria-hidden="true"></i><h3>Strength training</h3><p>Work on technique and gradual progression with resistance training at a pace that suits you.</p><a class="red" href="training.php">Training details ↗</a></article></div>
                <div class="col-md-4"><article class="info-card"><i class="fas fa-heartbeat icon" aria-hidden="true"></i><h3>Conditioning</h3><p>Build stamina with structured movement and give yourself time to recover between sessions.</p><a class="red" href="training.php">Training details ↗</a></article></div>
                <div class="col-md-4"><article class="info-card"><i class="fas fa-user-tie icon" aria-hidden="true"></i><h3>Coaching</h3><p>See the trainers and their listed focus areas. Your member account can show an assigned coach.</p><a class="red" href="coaches.php">Meet the coaches ↗</a></article></div>
            </div>
        </section>

        <section class="section split-section" aria-labelledby="portal-heading">
            <div class="section-heading"><div class="eyebrow">Your member portal</div><h2 id="portal-heading">Your training, together.</h2><p>Once you have a member account, sign in to keep key details in one place.</p></div>
            <div class="row g-4">
                <div class="col-md-3"><article class="info-card"><h3>Membership</h3><p>Review your plan and dates. A selected plan is assigned after checkout succeeds.</p></article></div>
                <div class="col-md-3"><article class="info-card"><h3>Attendance</h3><p>Review recent check-ins and stay aware of your training routine.</p></article></div>
                <div class="col-md-3"><article class="info-card"><h3>Coach details</h3><p>See your assigned trainer’s specialization and contact details when available.</p></article></div>
                <div class="col-md-3"><article class="info-card"><h3>Payment history</h3><p>Keep your receipts and recorded payments close to your membership details.</p></article></div>
            </div>
        </section>

        <section class="section" aria-labelledby="first-visit-heading">
            <div class="section-heading"><div class="eyebrow">Getting started</div><h2 id="first-visit-heading">A simple first step.</h2></div>
            <div class="steps">
                <article class="step"><h3>Explore</h3><p>Read about the training approach and review the plans currently published by the gym.</p></article>
                <article class="step"><h3>Talk with the team</h3><p>Confirm local opening hours, visitor arrangements and plan details with the gym before visiting.</p></article>
                <article class="step"><h3>Sign in and begin</h3><p>Use your member ID and password to choose a plan, continue to checkout and view your dashboard.</p></article>
            </div>
            <a class="button-red mt-4" href="contact.php">Contact and visit information</a>
        </section>
    </main>

    <footer class="site-footer d-flex justify-content-between flex-wrap gap-2"><span><i class="fas fa-dumbbell me-1" aria-hidden="true"></i> Iron District Gym</span><span><a href="contact.php">Contact</a> · <a href="../auth/login.php">Member sign in</a></span></footer>
</body>
</html>
