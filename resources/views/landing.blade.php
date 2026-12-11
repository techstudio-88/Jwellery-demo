<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#fffdfa">
    <meta name="description" content="A calmer, clearer way to manage jewellery inventory, billing, metal rates and customer relationships.">
    <title>{{ $businessName ?? 'JewelERP' }} — Jewellery, beautifully in balance</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="site-landing">
    <header class="landing-wrap landing-nav">
        <a class="landing-brand" href="{{ route('home') }}" aria-label="{{ $businessName ?? 'JewelERP' }} home">
            <span class="landing-brand-mark" aria-hidden="true">✦</span>
            <span class="landing-brand-copy"><strong>{{ $businessName ?? 'JewelERP' }}</strong><small>{{ strtoupper($businessTagline ?? 'Jewellery Suite') }}</small></span>
        </a>

        <nav class="landing-nav-links" aria-label="Main navigation">
            <a href="#features">The suite</a>
            <a href="#workflow">How it works</a>
            <a href="#about">Made for jewellers</a>
        </nav>

        <div class="landing-nav-actions">
            <a class="landing-signin" href="{{ route('login') }}">Sign in</a>
            <a class="landing-button landing-button-primary" href="{{ route('trial.create') }}">
                Start 3-day trial
                <svg viewBox="0 0 20 20" width="16" height="16" fill="none" aria-hidden="true"><path d="M4 10h11m-4-4 4 4-4 4" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </a>
        </div>
    </header>

    <main>
        <section class="landing-wrap landing-hero" aria-labelledby="hero-heading">
            <div class="hero-copy">
                <div class="hero-kicker"><span></span> A more thoughtful showroom workspace</div>
                <h1 id="hero-heading" class="hero-title">The craft is yours.<em>We’ll mind the details.</em></h1>
                <p class="hero-lead">Bring your stock, sales, metal rates and customer care into one beautifully clear workspace—so you can spend more time with the people and pieces that matter.</p>
                <div class="hero-actions">
                    <a class="landing-button landing-button-gold" href="{{ route('trial.create') }}">
                        Start your 3-day trial
                        <svg viewBox="0 0 20 20" width="16" height="16" fill="none" aria-hidden="true"><path d="M4 10h11m-4-4 4 4-4 4" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </a>
                    <a class="landing-button landing-button-primary" href="{{ route('login') }}">I already have an account</a>
                </div>
                <div class="hero-proof">
                    <span class="hero-proof-dots" aria-hidden="true"><span>✦</span><span>◈</span><span>◇</span></span>
                    <span>Made for the rhythm of jewellery retail</span>
                </div>
            </div>

            <div class="hero-visual" aria-label="A fine gold ring floating over a deep blue display">
                <div class="jewel-stage">
                    <span class="stage-glow"></span>
                    <span class="stage-spark one" aria-hidden="true">✧</span>
                    <span class="stage-spark two" aria-hidden="true">✦</span>
                    <span class="stage-spark three" aria-hidden="true">✧</span>
                    <svg class="jewel-art" viewBox="0 0 360 340" role="img" aria-labelledby="ring-title">
                        <title id="ring-title">Illustration of a gold and sapphire ring</title>
                        <defs>
                            <linearGradient id="goldBand" x1="0" y1="0" x2="1" y2="1">
                                <stop offset="0" stop-color="#fff0b7"/>
                                <stop offset=".28" stop-color="#c48a2d"/>
                                <stop offset=".52" stop-color="#ffe4a1"/>
                                <stop offset=".78" stop-color="#9d641e"/>
                                <stop offset="1" stop-color="#f6d477"/>
                            </linearGradient>
                            <linearGradient id="stone" x1="0" y1="0" x2=".9" y2="1">
                                <stop offset="0" stop-color="#e4f3ff"/>
                                <stop offset=".25" stop-color="#638bb6"/>
                                <stop offset=".7" stop-color="#172d58"/>
                                <stop offset="1" stop-color="#adc9e7"/>
                            </linearGradient>
                            <radialGradient id="stoneLight" cx="35%" cy="25%">
                                <stop offset="0" stop-color="#fff" stop-opacity=".9"/>
                                <stop offset="1" stop-color="#9dc6ec" stop-opacity="0"/>
                            </radialGradient>
                        </defs>
                        <ellipse cx="178" cy="243" rx="118" ry="37" fill="none" stroke="url(#goldBand)" stroke-width="21" transform="rotate(-16 178 243)"/>
                        <ellipse cx="178" cy="241" rx="118" ry="37" fill="none" stroke="#fff1bd" stroke-opacity=".55" stroke-width="3" transform="rotate(-16 178 243)"/>
                        <path d="M133 177 150 146 206 135 232 169 217 202 148 205Z" fill="url(#goldBand)" stroke="#ffeab1" stroke-width="3"/>
                        <path d="M137 159 108 151M226 157l31-9M139 177l-31 13M224 176l29 16" stroke="url(#goldBand)" stroke-width="9" stroke-linecap="round"/>
                        <path d="m151 123 29-37 37 36-11 42-48 0Z" fill="url(#stone)" stroke="#e9d39e" stroke-width="4"/>
                        <path d="m180 86 0 78m-29-41h66m-55-28 40 60m-21-69-30 70" fill="none" stroke="#d7e9fa" stroke-opacity=".58" stroke-width="2"/>
                        <path d="m151 123 29-37 37 36-11 42-48 0Z" fill="url(#stoneLight)" opacity=".8"/>
                        <circle cx="179" cy="84" r="7" fill="#fff5d4"/>
                        <circle cx="149" cy="122" r="6" fill="#f3d487"/>
                        <circle cx="217" cy="122" r="6" fill="#f3d487"/>
                        <circle cx="162" cy="165" r="5" fill="#f3d487"/>
                        <circle cx="207" cy="165" r="5" fill="#f3d487"/>
                    </svg>
                    <div class="stage-chip top">
                        <span class="stage-chip-icon">◇</span>
                        <span><strong>Every piece, accounted for</strong><small>Stock and tags in one view</small></span>
                    </div>
                    <div class="stage-chip bottom">
                        <span class="stage-chip-icon">₹</span>
                        <span><strong>A smoother counter</strong><small>From rate to receipt</small></span>
                    </div>
                </div>
            </div>
        </section>

        <section class="landing-strip" aria-label="JewelERP capabilities">
            <div class="landing-wrap strip-inner">
                <span class="strip-label">One connected workspace</span>
                <div class="strip-items"><span>Inventory</span><span>Billing</span><span>Metal rates</span><span>Customer care</span></div>
            </div>
        </section>

        <section id="features" class="landing-wrap landing-section">
            <div class="section-heading">
                <span class="section-eyebrow">A suite that fits your day</span>
                <h2>Less juggling.<br>More jewellery.</h2>
                <p>Keep the everyday work of your showroom close at hand—from the first stock tag to the final receipt.</p>
            </div>
            <div class="feature-grid">
                <article class="feature-card">
                    <span class="feature-icon" aria-hidden="true">◇</span>
                    <h3>Your stock, in focus</h3>
                    <p>Organise pieces, weights, purity, stones and hallmark details with item-level inventory and clear movement history.</p>
                </article>
                <article class="feature-card">
                    <span class="feature-icon" aria-hidden="true">₹</span>
                    <h3>A more graceful checkout</h3>
                    <p>Bring metal rates, making charges, tax and payment together for a considered counter-to-invoice flow.</p>
                </article>
                <article class="feature-card">
                    <span class="feature-icon" aria-hidden="true">✧</span>
                    <h3>Relationships that last</h3>
                    <p>Keep customer notes, loyalty, savings plans, custom orders and repairs connected to the showroom journey.</p>
                </article>
            </div>
        </section>

        <section class="landing-wrap showroom-day" aria-labelledby="showroom-day-heading">
            <div class="showroom-day-intro">
                <span class="section-eyebrow">A day in your showroom</span>
                <h2 id="showroom-day-heading">Every detail has its place.</h2>
                <p>Keep the work behind every piece connected—from the moment it arrives to the care that brings a customer back.</p>
            </div>
            <div class="showroom-day-steps">
                <article class="showroom-day-step">
                    <span class="showroom-day-number">01</span>
                    <div>
                        <h3>Receive and record</h3>
                        <p>Capture product details, weight, purity, supplier and hallmark information in one clear record.</p>
                    </div>
                </article>
                <article class="showroom-day-step">
                    <span class="showroom-day-number">02</span>
                    <div>
                        <h3>Price and sell</h3>
                        <p>Bring live metal rates, making charges, tax and payments into the counter workflow.</p>
                    </div>
                </article>
                <article class="showroom-day-step">
                    <span class="showroom-day-number">03</span>
                    <div>
                        <h3>Stay connected</h3>
                        <p>Keep customer plans, custom orders, repairs and follow-up close to the original sale.</p>
                    </div>
                </article>
            </div>
        </section>

        <section id="workflow" class="workflow-section">
            <div class="landing-wrap workflow-grid">
                <div class="workflow-copy">
                    <span class="section-eyebrow">Clarity at every step</span>
                    <h2>From the vault to the front counter.</h2>
                    <p>JewelERP brings the moving parts of a jewellery business into a shared view—without losing the detail each piece deserves.</p>
                    <ul class="workflow-list">
                        <li><span>✓</span> Track pieces by weight, purity and hallmark</li>
                        <li><span>✓</span> Keep rates and billing in the same workflow</li>
                        <li><span>✓</span> Follow orders, repairs and customer plans</li>
                    </ul>
                    <a class="landing-button landing-button-primary" href="{{ route('trial.create') }}">Start 3-day trial <span aria-hidden="true">→</span></a>
                </div>

                <div class="workflow-preview" aria-label="Illustrative JewelERP dashboard preview">
                    <div class="preview-head"><span>Showroom overview</span><span class="preview-status">Workspace preview</span></div>
                    <div class="preview-kpis">
                        <div class="preview-kpi"><small>Inventory</small><strong>In view</strong></div>
                        <div class="preview-kpi"><small>Metal rates</small><strong>At hand</strong></div>
                        <div class="preview-kpi"><small>Customer care</small><strong>Connected</strong></div>
                    </div>
                    <div class="preview-chart">
                        <svg viewBox="0 0 560 150" preserveAspectRatio="none" aria-hidden="true">
                            <defs><linearGradient id="chartFill" x1="0" x2="0" y1="0" y2="1"><stop offset="0" stop-color="#d6ad68" stop-opacity=".26"/><stop offset="1" stop-color="#d6ad68" stop-opacity="0"/></linearGradient></defs>
                            <path d="M0 118 C38 112 54 100 84 105 S137 89 164 96 203 66 235 78 277 55 305 66 350 42 382 57 427 32 456 49 512 20 560 24 V150 H0Z" fill="url(#chartFill)" stroke="none"/>
                            <path d="M0 118 C38 112 54 100 84 105 S137 89 164 96 203 66 235 78 277 55 305 66 350 42 382 57 427 32 456 49 512 20 560 24" fill="none" stroke="#b78a49" stroke-width="3" stroke-linecap="round"/>
                        </svg>
                    </div>
                </div>
            </div>
        </section>

        <section id="about" class="landing-wrap landing-cta">
            <div>
                <span class="section-eyebrow" style="color:#e6c687">A calmer showroom day</span>
                <h2>Give your craft a workspace that keeps up.</h2>
                <p>Start with a clearer view of the business behind every beautiful piece.</p>
            </div>
            <a class="landing-button landing-button-gold" href="{{ route('trial.create') }}">Start your 3-day trial <span aria-hidden="true">→</span></a>
        </section>
    </main>

    <footer class="landing-wrap landing-footer">
        <a class="landing-brand" href="{{ route('home') }}"><span class="landing-brand-mark" aria-hidden="true">✦</span><span class="landing-brand-copy"><strong>{{ $businessName ?? 'JewelERP' }}</strong><small>{{ strtoupper($businessTagline ?? 'Jewellery Suite') }}</small></span></a>
        <span>Built for the people behind every piece.</span>
        <a href="{{ route('login') }}">Sign in to your workspace&nbsp; →</a>
    </footer>
</body>
</html>
