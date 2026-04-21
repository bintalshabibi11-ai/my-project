<?php
/** Public homepage sections (hero, strip, features, CTA). Expects $data from header. */
declare(strict_types=1);
$p = $data['project'] ?? [];
$c = $data['copy'] ?? [];
$code = $p['module_code'] ?? 'EEC10212';
$headline = isset($p['hero_headline']) && $p['hero_headline'] !== ''
    ? (string) $p['hero_headline']
    : 'Plan your study time with confidence';
?>
<div class="home-hero-wrap">
    <section class="home-hero" aria-labelledby="home-hero-title">
        <div class="container">
            <div class="row align-items-center g-5 g-xl-5">
                <div class="col-lg-6">
                    <p class="home-hero__eyebrow"><?php echo htmlspecialchars($code); ?></p>
                    <h1 id="home-hero-title" class="home-hero__title"><?php echo htmlspecialchars($headline); ?></h1>
                    <p class="home-hero__lead"><?php echo htmlspecialchars($c['welcome_line'] ?? ''); ?></p>
                    <div class="home-hero__actions">
                        <a class="btn btn-lg btn-primary px-4 home-hero__btn-primary" href="register.php">Create account</a>
                        <a class="btn btn-lg btn-outline-secondary px-4 home-hero__btn-secondary" href="login.php">Log in</a>
                    </div>
                </div>
                <div class="col-lg-6 d-none d-lg-block">
                    <div class="home-visual" aria-hidden="true">
                        <svg class="home-visual__svg" viewBox="0 0 420 380" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <defs>
                                <linearGradient id="homeGradA" x1="0" y1="0" x2="420" y2="380" gradientUnits="userSpaceOnUse">
                                    <stop stop-color="#ccfbf1" stop-opacity="0.9"/>
                                    <stop offset="1" stop-color="#e0f2fe" stop-opacity="0.5"/>
                                </linearGradient>
                                <linearGradient id="homeGradB" x1="200" y1="40" x2="360" y2="280" gradientUnits="userSpaceOnUse">
                                    <stop stop-color="#0f766e" stop-opacity="0.12"/>
                                    <stop offset="1" stop-color="#0f766e" stop-opacity="0"/>
                                </linearGradient>
                            </defs>
                            <rect x="24" y="32" width="372" height="316" rx="28" fill="url(#homeGradA)" stroke="#e7e5e4" stroke-width="1"/>
                            <circle cx="210" cy="190" r="118" stroke="#0f766e" stroke-opacity="0.18" stroke-width="1.25"/>
                            <circle cx="210" cy="190" r="88" stroke="#0f766e" stroke-opacity="0.28" stroke-width="1.5"/>
                            <circle cx="210" cy="190" r="58" fill="url(#homeGradB)"/>
                            <path d="M210 132v76M174 170h72" stroke="#0f766e" stroke-opacity="0.35" stroke-width="1.5" stroke-linecap="round"/>
                            <rect x="72" y="268" width="276" height="44" rx="10" fill="#fff" stroke="#e7e5e4"/>
                            <rect x="88" y="282" width="120" height="16" rx="4" fill="#e7e5e4"/>
                            <rect x="220" y="282" width="112" height="16" rx="4" fill="#ccfbf1"/>
                        </svg>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<div class="home-strip">
    <div class="container">
        <ul class="home-strip__list">
            <li>Exam-aware priorities</li>
            <li>Weekly hour split</li>
            <li>Session timer &amp; log</li>
            <li>Stays private to you</li>
        </ul>
    </div>
</div>

<section class="home-features" aria-labelledby="home-features-title">
    <div class="container">
        <div class="row mb-5 mb-lg-5">
            <div class="col-lg-10">
                <p class="home-features__label" id="home-features-title">How it works</p>
                <h2 class="home-features__heading">Three calm steps between you and a clearer week.</h2>
                <p class="home-features__sub text-secondary mb-0"><?php echo htmlspecialchars($c['pitch'] ?? ''); ?></p>
            </div>
        </div>
        <div class="row g-4">
            <div class="col-md-4">
                <article class="home-feature">
                    <span class="home-feature__index" aria-hidden="true">01</span>
                    <h3 class="home-feature__title">Capture your modules</h3>
                    <p class="home-feature__text">Add codes, titles, exam dates, and difficulty so the planner has a truthful picture of your term.</p>
                </article>
            </div>
            <div class="col-md-4">
                <article class="home-feature">
                    <span class="home-feature__index" aria-hidden="true">02</span>
                    <h3 class="home-feature__title">See the ranked week</h3>
                    <p class="home-feature__text">Suggested hours follow urgency and difficulty—adjust any day, then save what works for you.</p>
                </article>
            </div>
            <div class="col-md-4">
                <article class="home-feature">
                    <span class="home-feature__index" aria-hidden="true">03</span>
                    <h3 class="home-feature__title">Study and record</h3>
                    <p class="home-feature__text">Use the built-in timer when you revise; logging keeps a honest trail next to your plan.</p>
                </article>
            </div>
        </div>
    </div>
</section>

<section class="home-cta" aria-labelledby="home-cta-title">
    <div class="container">
        <div class="home-cta__card">
            <div class="row align-items-center g-4">
                <div class="col-lg-8">
                    <h2 id="home-cta-title" class="home-cta__title mb-2">Start with your next exam in mind</h2>
                    <p class="home-cta__text mb-0">Create an account, add subjects once, and open the planner whenever your schedule shifts.</p>
                </div>
                <div class="col-lg-4 text-lg-end">
                    <a class="btn btn-light btn-lg px-4 me-2 mb-2 mb-lg-0" href="register.php">Register</a>
                    <a class="btn btn-outline-light btn-lg px-4 mb-2 mb-lg-0" href="login.php">Log in</a>
                </div>
            </div>
        </div>
    </div>
</section>
