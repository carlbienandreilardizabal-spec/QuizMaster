<?php session_start(); ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>QuizMaster — Gamified Learning</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:ital,wght@0,300;0,400;0,500;1,300&display=swap" rel="stylesheet">

    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --bg:         #06000f;
            --bg2:        #0e0020;
            --purple:     #7c3aed;
            --purple-mid: #5b21b6;
            --purple-dim: rgba(124,58,237,0.15);
            --gold:       #facc15;
            --gold-dim:   rgba(250,204,21,0.12);
            --text:       #f0e8ff;
            --muted:      #9f7aea;
            --card-bg:    rgba(255,255,255,0.035);
            --card-border:rgba(139,92,246,0.18);
        }

        html { scroll-behavior: smooth; }

        body {
            background: var(--bg);
            font-family: 'DM Sans', sans-serif;
            color: var(--text);
            overflow-x: hidden;
        }

        /* ── NOISE GRAIN OVERLAY ── */
        body::before {
            content:'';
            position:fixed; inset:0; z-index:0; pointer-events:none;
            background-image: url("data:image/svg+xml,%3Csvg viewBox='0 0 256 256' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='noise'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.9' numOctaves='4' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23noise)' opacity='0.04'/%3E%3C/svg%3E");
            opacity: 0.35;
        }

        /* ── ANIMATED BG ORBS ── */
        .orb {
            position: fixed; border-radius: 50%; filter: blur(90px);
            pointer-events: none; z-index: 0; animation: drift 18s ease-in-out infinite;
        }
        .orb-1 { width:600px;height:600px;background:radial-gradient(circle,rgba(124,58,237,0.28),transparent 70%); top:-200px;left:-200px; animation-delay:0s; }
        .orb-2 { width:500px;height:500px;background:radial-gradient(circle,rgba(168,85,247,0.18),transparent 70%); bottom:-150px;right:-150px; animation-delay:-6s; }
        .orb-3 { width:350px;height:350px;background:radial-gradient(circle,rgba(250,204,21,0.1),transparent 70%); top:50%;left:50%;transform:translate(-50%,-50%); animation-delay:-12s; }

        @keyframes drift {
            0%,100% { transform: translate(0,0) scale(1); }
            33%      { transform: translate(40px,-30px) scale(1.05); }
            66%      { transform: translate(-20px,20px) scale(0.97); }
        }

        section, nav, footer { position: relative; z-index: 1; }

        /* ── NAV ── */
        nav {
            display: flex; align-items: center; justify-content: space-between;
            padding: 22px 6vw;
            border-bottom: 1px solid rgba(139,92,246,0.1);
            backdrop-filter: blur(12px);
            position: sticky; top: 0; z-index: 100;
            background: rgba(6,0,15,0.6);
        }
        .nav-logo {
            display: flex; align-items: center; gap: 10px;
            font-family: 'Syne', sans-serif;
            font-size: 1.35rem; font-weight: 800;
            letter-spacing: -0.5px;
            background: linear-gradient(135deg, #fff 30%, var(--gold));
            -webkit-background-clip: text; -webkit-text-fill-color: transparent;
            text-decoration: none;
        }
        .nav-logo span { color: var(--gold); -webkit-text-fill-color: var(--gold); }
        .nav-logo img {
            height: 38px; width: auto;
            filter: drop-shadow(0 0 8px rgba(180,140,60,0.45));
            flex-shrink: 0;
        }
        .nav-links { display: flex; gap: 10px; }
        .btn { display: inline-flex; align-items: center; gap: 6px; padding: 10px 22px; border-radius: 10px; font-size: 0.9rem; font-weight: 600; cursor: pointer; text-decoration: none; border: none; transition: all 0.25s; font-family: 'DM Sans', sans-serif; }
        .btn-ghost { background: transparent; border: 1px solid var(--card-border); color: var(--muted); }
        .btn-ghost:hover { border-color: var(--purple); color: var(--text); background: var(--purple-dim); }
        .btn-primary { background: linear-gradient(135deg, var(--purple), var(--purple-mid)); color: #fff; box-shadow: 0 4px 18px rgba(124,58,237,0.4); }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 8px 28px rgba(124,58,237,0.55); }

        /* ── HERO ── */
        .hero {
            min-height: 100vh; display: flex; flex-direction: column;
            align-items: center; justify-content: center;
            text-align: center; padding: 80px 6vw 60px;
        }
        .hero-eyebrow {
            display: inline-flex; align-items: center; gap: 8px;
            background: var(--gold-dim); border: 1px solid rgba(250,204,21,0.25);
            border-radius: 40px; padding: 6px 18px;
            font-size: 0.78rem; font-weight: 600; letter-spacing: 1.5px;
            text-transform: uppercase; color: var(--gold);
            margin-bottom: 28px;
            animation: fadeUp 0.7s ease forwards; opacity: 0;
        }
        .hero-eyebrow::before { content:'✦'; font-size: 10px; }

        .hero-title {
            font-family: 'Syne', sans-serif;
            font-size: clamp(3rem, 8vw, 6.5rem);
            font-weight: 800; line-height: 1.0;
            letter-spacing: -2px;
            animation: fadeUp 0.7s 0.15s ease forwards; opacity: 0;
        }
        .hero-title .line2 {
            display: block;
            background: linear-gradient(135deg, var(--purple) 0%, #c084fc 50%, var(--gold) 100%);
            -webkit-background-clip: text; -webkit-text-fill-color: transparent;
        }

        .hero-sub {
            max-width: 560px; font-size: clamp(1rem, 2vw, 1.2rem);
            color: #b09fd0; line-height: 1.7; margin: 28px auto 0;
            font-weight: 300;
            animation: fadeUp 0.7s 0.3s ease forwards; opacity: 0;
        }

        .hero-cta {
            display: flex; gap: 14px; flex-wrap: wrap;
            justify-content: center; margin-top: 44px;
            animation: fadeUp 0.7s 0.45s ease forwards; opacity: 0;
        }
        .btn-hero {
            padding: 16px 38px; font-size: 1rem; border-radius: 14px;
        }
        .btn-hero-outline {
            background: transparent;
            border: 1px solid rgba(139,92,246,0.4);
            color: var(--muted);
            padding: 16px 38px; font-size: 1rem; border-radius: 14px;
        }
        .btn-hero-outline:hover { border-color: var(--purple); color: var(--text); background: var(--purple-dim); transform: translateY(-2px); }

        /* Stats row */
        .hero-stats {
            display: flex; gap: 48px; flex-wrap: wrap;
            justify-content: center; margin-top: 64px;
            padding-top: 48px;
            border-top: 1px solid rgba(139,92,246,0.12);
            animation: fadeUp 0.7s 0.6s ease forwards; opacity: 0;
            width: 100%; max-width: 700px;
        }
        .stat-item { text-align: center; }
        .stat-num {
            font-family: 'Syne', sans-serif;
            font-size: 2.4rem; font-weight: 800;
            background: linear-gradient(135deg, #fff, var(--muted));
            -webkit-background-clip: text; -webkit-text-fill-color: transparent;
        }
        .stat-label { font-size: 0.8rem; color: var(--muted); letter-spacing: 1px; text-transform: uppercase; margin-top: 4px; }

        /* ── SCROLL INDICATOR ── */
        .scroll-indicator {
            position: absolute; bottom: 36px; left: 50%; transform: translateX(-50%);
            display: flex; flex-direction: column; align-items: center; gap: 8px;
            color: var(--muted); font-size: 0.72rem; letter-spacing: 1.5px; text-transform: uppercase;
            animation: bounce 2.5s ease-in-out infinite;
        }
        .scroll-indicator svg { opacity: 0.5; }
        @keyframes bounce { 0%,100%{transform:translateX(-50%) translateY(0)} 50%{transform:translateX(-50%) translateY(8px)} }

        /* ── SECTION BASE ── */
        .section { padding: 110px 6vw; }
        .section-label {
            display: inline-flex; align-items: center; gap: 8px;
            font-size: 0.72rem; font-weight: 700; letter-spacing: 2px;
            text-transform: uppercase; color: var(--purple);
            margin-bottom: 18px;
        }
        .section-label::before { content:''; width:24px;height:2px;background:var(--purple);display:block; }
        .section-title {
            font-family: 'Syne', sans-serif;
            font-size: clamp(1.8rem, 4vw, 3rem);
            font-weight: 800; line-height: 1.1;
            letter-spacing: -1px; margin-bottom: 16px;
        }
        .section-sub { color: #9f85c0; font-size: 1.05rem; line-height: 1.7; max-width: 520px; font-weight: 300; }

        /* ── FEATURES ── */
        .features { text-align: center; }
        .features-header { margin-bottom: 64px; }
        .features-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px; max-width: 1100px; margin: 0 auto;
        }
        .feature-card {
            background: var(--card-bg);
            border: 1px solid var(--card-border);
            border-radius: 20px; padding: 36px 28px;
            text-align: left;
            transition: transform 0.3s, border-color 0.3s, box-shadow 0.3s;
            position: relative; overflow: hidden;
        }
        .feature-card::before {
            content:''; position:absolute; inset:0;
            background: radial-gradient(circle at 0% 0%, rgba(124,58,237,0.08), transparent 60%);
            opacity: 0; transition: opacity 0.3s;
        }
        .feature-card:hover { transform: translateY(-6px); border-color: rgba(139,92,246,0.4); box-shadow: 0 20px 48px rgba(0,0,0,0.4); }
        .feature-card:hover::before { opacity: 1; }

        .feature-icon {
            width: 52px; height: 52px; border-radius: 14px;
            display: flex; align-items: center; justify-content: center;
            font-size: 24px; margin-bottom: 20px;
            background: var(--purple-dim);
            border: 1px solid rgba(124,58,237,0.25);
        }
        .feature-title { font-family:'Syne',sans-serif; font-size:1.1rem; font-weight:700; margin-bottom:10px; }
        .feature-desc { font-size:0.9rem; color:#9f85c0; line-height:1.7; font-weight:300; }

        /* ── HOW IT WORKS ── */
        .how { background: linear-gradient(180deg, transparent, rgba(124,58,237,0.04), transparent); }
        .how-inner { display: grid; grid-template-columns: 1fr 1fr; gap: 80px; align-items: center; max-width: 1100px; margin: 0 auto; }
        .how-steps { display: flex; flex-direction: column; gap: 32px; }
        .step {
            display: flex; gap: 20px; align-items: flex-start;
            padding: 24px; border-radius: 16px;
            border: 1px solid transparent;
            transition: all 0.3s; cursor: default;
        }
        .step:hover { background: var(--card-bg); border-color: var(--card-border); }
        .step-num {
            font-family: 'Syne', sans-serif; font-size: 0.75rem; font-weight: 800;
            letter-spacing: 1px; color: var(--purple);
            background: var(--purple-dim); border: 1px solid rgba(124,58,237,0.25);
            width: 36px; height: 36px; border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            flex-shrink: 0;
        }
        .step-title { font-family:'Syne',sans-serif; font-weight:700; margin-bottom:6px; }
        .step-desc { font-size:0.88rem; color:#9f85c0; line-height:1.65; font-weight:300; }

        /* Visual panel */
        .how-visual {
            background: var(--card-bg);
            border: 1px solid var(--card-border);
            border-radius: 24px; padding: 36px;
            display: flex; flex-direction: column; gap: 16px;
        }
        .mock-bar { height: 10px; border-radius: 99px; background: var(--purple-dim); overflow: hidden; }
        .mock-bar-fill { height: 100%; border-radius: 99px; background: linear-gradient(90deg, var(--purple), #c084fc); animation: grow 2.5s ease-in-out infinite alternate; }
        @keyframes grow { from{width:20%} to{width:85%} }
        .mock-card {
            background: rgba(255,255,255,0.04); border: 1px solid var(--card-border);
            border-radius: 14px; padding: 20px;
        }
        .mock-title { font-family:'Syne',sans-serif; font-weight:700; font-size:0.9rem; margin-bottom:12px; color:#f0e8ff; }
        .mock-choice {
            padding: 10px 14px; border-radius: 9px; font-size: 0.8rem; margin-bottom: 8px;
            border: 1px solid rgba(139,92,246,0.2); color: #b09fd0; cursor: default;
            transition: 0.2s;
        }
        .mock-choice.selected { border-color: var(--purple); background: var(--purple-dim); color: #f0e8ff; }
        .mock-choice.correct { border-color: #4ade80; background: rgba(74,222,128,0.08); color: #86efac; }
        .mock-xp { display:flex;align-items:center;gap:8px;font-size:0.8rem;color:var(--gold);margin-top:8px; }

        /* ── ROLES ── */
        .roles { text-align: center; }
        .roles-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; max-width: 900px; margin: 56px auto 0; }
        .role-card {
            border-radius: 24px; padding: 48px 36px;
            border: 1px solid var(--card-border);
            position: relative; overflow: hidden;
            text-align: left; transition: transform 0.3s, box-shadow 0.3s;
        }
        .role-card:hover { transform: translateY(-6px); box-shadow: 0 24px 60px rgba(0,0,0,0.4); }
        .role-card.teacher { background: linear-gradient(145deg, #1e0040, #2c0340); }
        .role-card.student { background: linear-gradient(145deg, #0a1a40, #0e0030); }
        .role-card::after {
            content:''; position:absolute; top:-60px;right:-60px;
            width:200px;height:200px;border-radius:50%;
            filter:blur(60px); pointer-events:none;
        }
        .role-card.teacher::after { background:rgba(124,58,237,0.25); }
        .role-card.student::after  { background:rgba(56,189,248,0.15); }

        .role-emoji { font-size: 48px; margin-bottom: 20px; display: block; }
        .role-name { font-family:'Syne',sans-serif; font-size:1.5rem; font-weight:800; margin-bottom:12px; }
        .role-desc { font-size:0.9rem; color:#9f85c0; line-height:1.7; font-weight:300; margin-bottom:24px; }
        .role-perks { list-style:none; display:flex; flex-direction:column; gap:8px; margin-bottom:32px; }
        .role-perks li { display:flex; align-items:center; gap:10px; font-size:0.85rem; color:#c4b5fd; }
        .role-perks li::before { content:'✦'; color:var(--gold); font-size:9px; flex-shrink:0; }

        /* ── GAMIFICATION SECTION ── */
        .gamify { overflow: hidden; }
        .gamify-inner { max-width: 1100px; margin: 0 auto; display: grid; grid-template-columns: 1fr 1fr; gap: 80px; align-items: center; }
        .gamify-cards { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
        .gamify-card {
            background: var(--card-bg); border: 1px solid var(--card-border);
            border-radius: 16px; padding: 22px; text-align: center;
            transition: transform 0.3s, border-color 0.3s;
        }
        .gamify-card:hover { transform: scale(1.04); border-color: rgba(139,92,246,0.4); }
        .gamify-card-icon { font-size: 30px; margin-bottom: 10px; }
        .gamify-card-title { font-family:'Syne',sans-serif; font-size:0.85rem; font-weight:700; color:#f0e8ff; margin-bottom:4px; }
        .gamify-card-desc { font-size:0.76rem; color:#9f7aea; line-height:1.5; }

        /* ── CTA BANNER ── */
        .cta-banner {
            margin: 0 6vw 100px;
            border-radius: 28px;
            background: linear-gradient(135deg, #1e0040, #2c0050, #1a0035);
            border: 1px solid rgba(139,92,246,0.25);
            padding: 80px 60px;
            text-align: center;
            position: relative; overflow: hidden;
        }
        .cta-banner::before {
            content:''; position:absolute; top:-100px;left:50%;transform:translateX(-50%);
            width:500px;height:300px;border-radius:50%;
            background:radial-gradient(circle,rgba(124,58,237,0.25),transparent 70%);
            pointer-events:none;
        }
        .cta-title {
            font-family:'Syne',sans-serif; font-size:clamp(2rem,4vw,3.2rem);
            font-weight:800; letter-spacing:-1px; margin-bottom:16px;
        }
        .cta-sub { color:#b09fd0; font-size:1.05rem; margin-bottom:40px; font-weight:300; }
        .cta-btns { display:flex; gap:14px; justify-content:center; flex-wrap:wrap; }

        /* ── FOOTER ── */
        footer {
            border-top: 1px solid rgba(139,92,246,0.1);
            padding: 40px 6vw;
            display: flex; align-items: center; justify-content: space-between;
            flex-wrap: wrap; gap: 16px;
            color: #5a4a7a; font-size: 0.82rem;
        }
        .footer-logo { font-family:'Syne',sans-serif; font-weight:800; font-size:1rem; color:#3a2a5a; }

        /* ── ANIMATIONS ── */
        @keyframes fadeUp {
            from { opacity:0; transform:translateY(30px); }
            to   { opacity:1; transform:translateY(0); }
        }
        .reveal { opacity:0; transform:translateY(28px); transition:opacity 0.7s ease, transform 0.7s ease; }
        .reveal.visible { opacity:1; transform:translateY(0); }

        /* ── RESPONSIVE ── */
        @media(max-width:900px){
            .how-inner, .gamify-inner, .roles-grid { grid-template-columns:1fr; }
            .how-visual { display:none; }
            .cta-banner { padding:50px 24px; margin:0 4vw 60px; }
        }
        @media(max-width:600px){
            nav { padding:16px 5vw; }
            .section { padding:70px 5vw; }
            .gamify-cards { grid-template-columns:1fr; }
            .hero-stats { gap:28px; }
            footer { flex-direction:column; text-align:center; }
        }
    </style>
</head>

<body>

<div class="orb orb-1"></div>
<div class="orb orb-2"></div>
<div class="orb orb-3"></div>

<!-- NAV -->
<nav>
    <div class="nav-logo">
        <img src="logo.png" alt="QuizMaster Logo" onerror="this.style.display='none'">
        Quiz<span>Master</span>
    </div>
    <div class="nav-links">
        <a href="auth/login.php" class="btn btn-ghost">Log In</a>
        <a href="auth/signup.php" class="btn btn-primary">Sign Up Free</a>
    </div>
</nav>

<!-- HERO -->
<section class="hero">
    <div class="hero-eyebrow">Gamified Learning Platform</div>
    <h1 class="hero-title">
        Learn Smarter.<br>
        <span class="line2">Compete Harder.</span>
    </h1>
    <p class="hero-sub">QuizMaster transforms ordinary quizzes into an addictive learning adventure — earn XP, climb leaderboards, unlock badges, and actually enjoy studying.</p>
    <div class="hero-cta">
        <a href="auth/signup.php" class="btn btn-primary btn-hero">Get Started — It's Free</a>
        <a href="auth/login.php" class="btn btn-hero-outline">I Have an Account</a>
    </div>
    <div class="hero-stats">
        <div class="stat-item">
            <div class="stat-num">10×</div>
            <div class="stat-label">More Engaging</div>
        </div>
        <div class="stat-item">
            <div class="stat-num">XP</div>
            <div class="stat-label">Points System</div>
        </div>
        <div class="stat-item">
            <div class="stat-num">∞</div>
            <div class="stat-label">Quizzes & Classes</div>
        </div>
        <div class="stat-item">
            <div class="stat-num">🏆</div>
            <div class="stat-label">Badges & Rewards</div>
        </div>
    </div>

    <div class="scroll-indicator">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12l7 7 7-7"/></svg>
        Scroll
    </div>
</section>

<!-- FEATURES -->
<section class="section features">
    <div class="features-header reveal">
        <div class="section-label">What We Offer</div>
        <h2 class="section-title">Everything you need to<br>teach and learn better</h2>
    </div>
    <div class="features-grid">
        <div class="feature-card reveal">
            <div class="feature-icon">🎯</div>
            <div class="feature-title">Smart Quiz Builder</div>
            <div class="feature-desc">Teachers build quizzes in minutes with multiple choice, true/false, and essay questions. Set time limits, assign to classes, and publish instantly.</div>
        </div>
        <div class="feature-card reveal">
            <div class="feature-icon">📊</div>
            <div class="feature-title">Live Score Tracking</div>
            <div class="feature-desc">Watch results roll in as students complete quizzes. Detailed score breakdowns and per-student analytics help teachers identify who needs help.</div>
        </div>
        <div class="feature-card reveal">
            <div class="feature-icon">🏅</div>
            <div class="feature-title">Badges & Achievements</div>
            <div class="feature-desc">Students unlock badges as they earn XP. From "First Quiz" to "Top Scholar" — a badge system that rewards every milestone and keeps students motivated.</div>
        </div>
        <div class="feature-card reveal">
            <div class="feature-icon">🏆</div>
            <div class="feature-title">Class Leaderboards</div>
            <div class="feature-desc">Friendly competition drives results. Students see where they rank in the class, pushing them to study harder and score higher — all in good fun.</div>
        </div>
        <div class="feature-card reveal">
            <div class="feature-icon">⏱️</div>
            <div class="feature-title">Timed Quizzes</div>
            <div class="feature-desc">Add urgency with countdown timers. Visual warnings as time runs low keep students focused and simulate real exam conditions.</div>
        </div>
        <div class="feature-card reveal">
            <div class="feature-icon">🔒</div>
            <div class="feature-title">Privacy Controls</div>
            <div class="feature-desc">Students can hide their name on the leaderboard if they prefer. We respect every learner's comfort and create a safe competitive environment.</div>
        </div>
    </div>
</section>

<!-- HOW IT WORKS -->
<section class="section how">
    <div class="how-inner">
        <div>
            <div class="section-label reveal">How It Works</div>
            <h2 class="section-title reveal">Up and running<br>in minutes</h2>
            <p class="section-sub reveal" style="margin-bottom:40px;">No complicated setup. Just sign up, create your class, build your first quiz, and watch your students engage like never before.</p>
            <div class="how-steps">
                <div class="step reveal">
                    <div class="step-num">01</div>
                    <div>
                        <div class="step-title">Create Your Account</div>
                        <div class="step-desc">Sign up as a teacher or student in under 60 seconds. No credit card required, no complicated forms.</div>
                    </div>
                </div>
                <div class="step reveal">
                    <div class="step-num">02</div>
                    <div>
                        <div class="step-title">Set Up a Class</div>
                        <div class="step-desc">Teachers create a class and share the unique code. Students join instantly with just that code.</div>
                    </div>
                </div>
                <div class="step reveal">
                    <div class="step-num">03</div>
                    <div>
                        <div class="step-title">Build & Publish Quizzes</div>
                        <div class="step-desc">Use the 3-step quiz wizard to add questions, set a timer, and publish to your class with one click.</div>
                    </div>
                </div>
                <div class="step reveal">
                    <div class="step-num">04</div>
                    <div>
                        <div class="step-title">Students Earn XP & Badges</div>
                        <div class="step-desc">Every quiz completed earns experience points. Students level up, unlock achievements, and compete on the leaderboard.</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Mock UI visual -->
        <div class="how-visual reveal">
            <div style="font-size:0.72rem;color:#7a6b90;letter-spacing:1px;text-transform:uppercase;margin-bottom:16px;">Live Preview</div>
            <div class="mock-card">
                <div class="mock-title">📝 Science Quiz — Chapter 4</div>
                <div style="font-size:0.8rem;color:#9f85c0;margin-bottom:14px;">What is the powerhouse of the cell?</div>
                <div class="mock-choice">A. Nucleus</div>
                <div class="mock-choice">B. Ribosome</div>
                <div class="mock-choice correct">C. Mitochondria ✓</div>
                <div class="mock-choice">D. Golgi apparatus</div>
                <div class="mock-xp">✦ +10 XP earned!</div>
            </div>
            <div style="margin-top:16px;">
                <div style="display:flex;justify-content:space-between;font-size:0.78rem;color:#9f7aea;margin-bottom:8px;"><span>Progress</span><span>8/10</span></div>
                <div class="mock-bar"><div class="mock-bar-fill" style="width:80%;"></div></div>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-top:16px;">
                <div style="background:rgba(250,204,21,0.07);border:1px solid rgba(250,204,21,0.2);border-radius:10px;padding:14px;text-align:center;">
                    <div style="font-size:1.4rem;font-family:'Syne',sans-serif;font-weight:800;color:#facc15;">240</div>
                    <div style="font-size:0.7rem;color:#9f7aea;margin-top:2px;">Total XP</div>
                </div>
                <div style="background:rgba(124,58,237,0.07);border:1px solid rgba(124,58,237,0.2);border-radius:10px;padding:14px;text-align:center;">
                    <div style="font-size:1.4rem;font-family:'Syne',sans-serif;font-weight:800;color:#c084fc;">#2</div>
                    <div style="font-size:0.7rem;color:#9f7aea;margin-top:2px;">Class Rank</div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ROLES -->
<section class="section roles">
    <div class="reveal">
        <div class="section-label" style="justify-content:center;">Who It's For</div>
        <h2 class="section-title">Built for both sides<br>of the classroom</h2>
    </div>
    <div class="roles-grid">
        <div class="role-card teacher reveal">
            <span class="role-emoji">👩‍🏫</span>
            <div class="role-name">For Teachers</div>
            <div class="role-desc">Take control of your classroom's learning. Create quizzes, manage classes, and watch your students grow — all from one dashboard.</div>
            <ul class="role-perks">
                <li>Create unlimited quizzes with a 3-step wizard</li>
                <li>Manage multiple classes with unique join codes</li>
                <li>View detailed student scores and analytics</li>
                <li>Close or delete quizzes at any time</li>
                <li>Edit your profile and class rosters</li>
            </ul>
            <a href="auth/signup.php" class="btn btn-primary" style="width:100%;justify-content:center;">Start as Teacher →</a>
        </div>
        <div class="role-card student reveal">
            <span class="role-emoji">🎓</span>
            <div class="role-name">For Students</div>
            <div class="role-desc">Turn studying into a game. Take quizzes, earn XP, unlock badges, and compete with classmates on the leaderboard.</div>
            <ul class="role-perks">
                <li>Join classes instantly with a class code</li>
                <li>Take timed quizzes with instant results</li>
                <li>Earn XP and level up your profile</li>
                <li>Unlock achievement badges as you progress</li>
                <li>Compete on class leaderboards</li>
            </ul>
            <a href="auth/signup.php" class="btn btn-primary" style="width:100%;justify-content:center;background:linear-gradient(135deg,#1d4ed8,#1e40af);box-shadow:0 4px 18px rgba(29,78,216,0.35);">Start as Student →</a>
        </div>
    </div>
</section>

<!-- GAMIFICATION -->
<section class="section gamify">
    <div class="gamify-inner">
        <div>
            <div class="section-label reveal">Gamification</div>
            <h2 class="section-title reveal">Learning that feels<br>like playing</h2>
            <p class="section-sub reveal">We believe the best learning happens when students are genuinely engaged. QuizMaster's gamification layer makes every quiz feel rewarding.</p>
        </div>
        <div class="gamify-cards">
            <div class="gamify-card reveal">
                <div class="gamify-card-icon">⚡</div>
                <div class="gamify-card-title">XP Points</div>
                <div class="gamify-card-desc">Earn experience points for every quiz completed. Watch your total grow.</div>
            </div>
            <div class="gamify-card reveal">
                <div class="gamify-card-icon">🏆</div>
                <div class="gamify-card-title">Leaderboard</div>
                <div class="gamify-card-desc">See your class ranking in real time. Can you reach the top?</div>
            </div>
            <div class="gamify-card reveal">
                <div class="gamify-card-icon">🏅</div>
                <div class="gamify-card-title">Badges</div>
                <div class="gamify-card-desc">Unlock achievement badges as milestones are reached.</div>
            </div>
            <div class="gamify-card reveal">
                <div class="gamify-card-icon">⏱️</div>
                <div class="gamify-card-title">Timed Pressure</div>
                <div class="gamify-card-desc">Countdown timers add urgency and simulate real exam conditions.</div>
            </div>
            <div class="gamify-card reveal">
                <div class="gamify-card-icon">📈</div>
                <div class="gamify-card-title">Progress Bar</div>
                <div class="gamify-card-desc">Visual XP bars show how close you are to the next level.</div>
            </div>
            <div class="gamify-card reveal">
                <div class="gamify-card-icon">👁️</div>
                <div class="gamify-card-title">Privacy Mode</div>
                <div class="gamify-card-desc">Hide your name on the board if you prefer to compete anonymously.</div>
            </div>
        </div>
    </div>
</section>

<!-- CTA BANNER -->
<div class="cta-banner reveal">
    <div class="cta-title">Ready to transform<br>your classroom?</div>
    <div class="cta-sub">Join QuizMaster today — free for teachers and students alike.</div>
    <div class="cta-btns">
        <a href="auth/signup.php" class="btn btn-primary btn-hero">Create Free Account</a>
        <a href="auth/login.php" class="btn btn-hero-outline">Sign In</a>
    </div>
</div>

<!-- FOOTER -->
<footer>
    <div class="footer-logo">QuizMaster</div>
    <div>Gamified Learning Platform · Built for classrooms</div>
    <div>© <?= date('Y'); ?> QuizMaster. All rights reserved.</div>
</footer>

<script>
// Scroll reveal
const reveals = document.querySelectorAll('.reveal');
const observer = new IntersectionObserver((entries) => {
    entries.forEach((entry, i) => {
        if(entry.isIntersecting){
            setTimeout(() => entry.target.classList.add('visible'), i * 60);
            observer.unobserve(entry.target);
        }
    });
}, { threshold: 0.1 });
reveals.forEach(el => observer.observe(el));

// Stagger feature cards
document.querySelectorAll('.feature-card, .gamify-card').forEach((el, i) => {
    el.style.transitionDelay = (i * 0.07) + 's';
});
</script>

</body>
</html>