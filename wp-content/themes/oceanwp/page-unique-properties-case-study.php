<?php
/**
 * Template Name: Unique Properties SEO Case Study (Theme Based)
 * Template Post Type: page
 * Description: Responsive seven-section SEO case study using the active WordPress theme header and footer.
 */

defined( 'ABSPATH' ) || exit;
get_header();
?>

<style>
/* All styles are scoped to .updf to help prevent conflicts with the active theme. */
.updf {
    --updf-navy: #111d49;
    --updf-blue: #182d72;
    --updf-orange: #ff4b16;
    --updf-ink: #172344;
    --updf-muted: #78839a;
    --updf-pale: #f3f6fc;
    --updf-line: #e5eaf3;
    color: var(--updf-ink);
    width: 100%;
    font-family: inherit;
    font-size: 16px;
    line-height: 1.55;
    overflow: hidden;
}
.updf *, .updf *::before, .updf *::after { box-sizing: border-box; }
.updf img { max-width: 100%; height: auto; }
.updf h1, .updf h2, .updf h3, .updf p { margin-top: 0; }
.updf h1 { font-size: clamp(36px, 5vw, 62px); line-height: 1.04; letter-spacing: -2px; margin: 16px 0; font-weight: 800; }
.updf h2 { font-size: clamp(28px, 3.3vw, 42px); line-height: 1.12; letter-spacing: -1.2px; color: var(--updf-navy); margin: 10px 0 22px; font-weight: 800; }
.updf h3 { font-weight: 750; }
.updf p { color: var(--updf-muted); font-size: 14px; margin-bottom: 0; }
.updf .updf-container { width: min(1120px, calc(100% - 48px)); margin-inline: auto; }
.updf .updf-eyebrow { color: var(--updf-orange); font-size: 10px; line-height: 1.5; font-weight: 800; letter-spacing: 1.5px; text-transform: uppercase; }
.updf .updf-hero { background: var(--updf-navy); color: #fff; padding: 100px 0 0; }
.updf .updf-hero-grid { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); gap: 36px; align-items: center; padding: 38px 0 42px; }
.updf .updf-hero h1 { color: #fff; max-width: 700px; }
.updf .updf-hero h1 span { color: var(--updf-orange); }
.updf .updf-hero .updf-sub { color: #cbd4ed; font-size: 15px; max-width: 610px; }
.updf .updf-hero-image { display: block; width: 100%; height: 340px; object-fit: cover; object-position: center; border-radius: 12px; }
.updf .updf-hero-stats { border-top: 1px solid #ffffff24; background: #ffffff08; }
.updf .updf-stats-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); padding-top: 24px; padding-bottom: 24px; }
.updf .updf-stat { text-align: center; padding: 4px 12px; border-right: 1px solid #ffffff20; }
.updf .updf-stat:last-child { border-right: 0; }
.updf .updf-stat strong { display: block; color: #fff; font-size: 34px; line-height: 1.2; font-weight: 800; }
.updf .updf-stat strong em { color: var(--updf-orange); font-style: normal; }
.updf .updf-stat span { display: block; color: #cbd4ed; font-size: 11px; margin-top: 5px; }
.updf .updf-section { padding: 76px 0; }
.updf .updf-soft { background: var(--updf-pale); }
.updf .updf-section-head { max-width: 740px; margin: 0 auto 36px; text-align: center; }
.updf .updf-section-head > p { max-width: 680px; margin: 0 auto 10px; }
.updf .updf-grid { display: grid; gap: 16px; }
.updf .updf-grid-2 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
.updf .updf-grid-3 { grid-template-columns: repeat(3, minmax(0, 1fr)); }
.updf .updf-grid-4 { grid-template-columns: repeat(4, minmax(0, 1fr)); }
.updf .updf-overview-card { min-height: 170px; background: #fff; border: 1px solid var(--updf-line); border-radius: 15px; padding: 26px; }
.updf .updf-overview-card h3 { font-size: 17px; color: var(--updf-navy); margin: 0 0 12px; }
.updf .updf-card { height: 100%; min-height: 150px; background: #fff; border: 1px solid var(--updf-line); border-radius: 13px; padding: 22px; }
.updf .updf-icon { display: grid; place-items: center; width: 36px; height: 36px; border-radius: 9px; background: #fff0eb; color: var(--updf-orange); font-weight: 900; font-size: 18px; margin-bottom: 14px; }
.updf .updf-card h3 { color: var(--updf-navy); font-size: 15px; line-height: 1.35; margin: 0 0 8px; }
.updf .updf-card p { font-size: 12px; }
.updf .updf-step { height: 100%; background: #fff; border: 1px solid var(--updf-line); border-radius: 12px; padding: 19px 16px; }
.updf .updf-step-number { display: block; color: var(--updf-orange); font-size: 28px; line-height: 1; font-weight: 800; }
.updf .updf-step h3 { color: var(--updf-navy); font-size: 14px; line-height: 1.4; margin: 12px 0 8px; }
.updf .updf-step p { font-size: 12px; }
.updf .updf-table-wrap { overflow-x: auto; border: 1px solid var(--updf-line); border-radius: 13px; background: #fff; }
.updf .updf-table { width: 100%; min-width: 590px; border-collapse: collapse; text-align: left; margin: 0; }
.updf .updf-table th, .updf .updf-table td { padding: 17px 20px; border-bottom: 1px solid var(--updf-line); font-size: 13px; }
.updf .updf-table th { background: #f8faff; color: var(--updf-muted); font-size: 11px; font-weight: 800; letter-spacing: .6px; text-transform: uppercase; }
.updf .updf-table tbody tr:last-child td { border-bottom: 0; }
.updf .updf-table td:last-child { color: var(--updf-orange); font-weight: 800; }
.updf .updf-note { font-size: 11px; margin-top: 12px; }
.updf .updf-metric { height: 100%; min-height: 120px; background: #fff; border: 1px solid var(--updf-line); border-radius: 13px; text-align: center; padding: 23px 12px; }
.updf .updf-metric strong { display: block; color: var(--updf-navy); font-size: 32px; line-height: 1.15; letter-spacing: -1px; font-weight: 800; }
.updf .updf-metric p { font-size: 11px; margin: 8px 0 0; }
.updf .updf-ai-band { margin-top: 28px; border-radius: 16px; padding: 28px; background: var(--updf-navy); color: #fff; }
.updf .updf-ai-band h3 { color: #fff; font-size: 22px; margin: 8px 0 18px; }
.updf .updf-ai-band .updf-eyebrow { color: #ff9678; }
.updf .updf-ai-item { height: 100%; padding: 17px; border: 1px solid #ffffff22; border-radius: 10px; }
.updf .updf-ai-item strong { display: block; color: #fff; font-size: 25px; line-height: 1.2; }
.updf .updf-ai-item span { display: block; color: #cbd4ed; font-size: 11px; margin-top: 5px; }
.updf .updf-ai-audience { color: #cbd4ed; font-size: 12px; margin-top: 18px; }
.updf .updf-conclusion { max-width: 820px; margin: 0 auto; text-align: center; }
.updf .updf-next-card { min-height: 170px; }
@media (max-width: 900px) {
    .updf .updf-grid-4 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .updf .updf-hero-grid { gap: 24px; }
    .updf .updf-hero-image { height: 300px; }
}
@media (max-width: 640px) {
    .updf .updf-container { width: min(100% - 32px, 1120px); }
    .updf .updf-hero { padding-top: 28px; }
    .updf .updf-hero-grid { grid-template-columns: 1fr; padding: 22px 0 28px; }
    .updf h1 { font-size: clamp(34px, 9vw, 44px); letter-spacing: -1.2px; }
    .updf h2 { letter-spacing: -.7px; }
    .updf .updf-hero-image { height: 240px; min-height: 0; }
    .updf .updf-stats-grid { padding-top: 18px; padding-bottom: 18px; }
    .updf .updf-stat { padding: 4px 5px; }
    .updf .updf-stat strong { font-size: 27px; }
    .updf .updf-stat span { font-size: 9px; }
    .updf .updf-section { padding: 54px 0; }
    .updf .updf-grid-2, .updf .updf-grid-3, .updf .updf-grid-4 { grid-template-columns: 1fr; }
    .updf .updf-ai-band { padding: 20px; }
    .updf .updf-ai-band .updf-grid-4 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .updf .updf-overview-card { min-height: 0; padding: 21px; }
}


.page-id-10295 header{
    
    position:absolute!Important;
    left:0;
    right:0;
}
.upcs-page .upcs-hero h1{
    color:#fff!Important;
}

.upcs-page .upcs-hero{
    
    padding-top:100px!important
}
</style>

<main class="updf" id="unique-properties-seo-case-study">
    <!-- PAGE 1: HERO -->
    <section class="updf-hero">
        <div class="updf-container">
            <div class="updf-hero-grid">
                <div>
                    <div class="updf-eyebrow">SEO Case Study | UniqueProperties.ae</div>
                    <h1>Scaling Organic Visibility for a <span>Dubai Real Estate Brokerage</span></h1>
                    <p class="updf-sub">Two years of SEO and content strategy, July 2024 to October 2026</p>
                </div>
                <div>
                    <img class="updf-hero-image" src="https://a2zcreatorz.com/wp-content/uploads/2026/10/unique-Picsart-AiImageEnhancer.jpg" alt="Dubai waterfront skyline" loading="eager">
                </div>
            </div>
        </div>
        <div class="updf-hero-stats">
            <div class="updf-container updf-stats-grid">
                <div class="updf-stat"><strong>8<em>x</em></strong><span>organic traffic</span></div>
                <div class="updf-stat"><strong>3.8<em>x</em></strong><span>ranking keywords</span></div>
                <div class="updf-stat"><strong>357</strong><span>AI-cited pages, up from 0</span></div>
            </div>
        </div>
    </section>

    <!-- PAGE 2: CLIENT OVERVIEW -->
    <section class="updf-section" id="client-overview">
        <div class="updf-container">
            <div class="updf-section-head"><div class="updf-eyebrow">Client Overview</div><h2>Client Overview</h2></div>
            <div class="updf-grid updf-grid-2">
                <article class="updf-overview-card"><h3>Who they are</h3><p>Unique Properties is a RERA-licensed real estate brokerage in Dubai. Its services cover off-plan and secondary sales, leasing, community guides, investment content and careers.</p></article>
                <article class="updf-overview-card"><h3>The goal</h3><p>Turn the website into the main channel for reaching investors and buyers by growing organic search visibility, authority and presence in AI search.</p></article>
            </div>
        </div>
    </section>

    <!-- PAGE 3: THE STARTING POINT -->
    <section class="updf-section updf-soft" id="starting-point">
        <div class="updf-container">
            <div class="updf-section-head"><div class="updf-eyebrow">The Starting Point, June 2024</div><h2>The Starting Point, June 2024</h2></div>
            <div class="updf-grid updf-grid-2">
                <article class="updf-card"><div class="updf-icon" aria-hidden="true">↗</div><h3>Low visibility</h3><p>About 1.5K estimated monthly organic visits and 755 ranking keywords.</p></article>
                <article class="updf-card"><div class="updf-icon" aria-hidden="true">◎</div><h3>Thin authority</h3><p>150 referring domains and 575 backlinks.</p></article>
                <article class="updf-card"><div class="updf-icon" aria-hidden="true">✦</div><h3>No AI presence</h3><p>Zero mentions and zero cited pages across ChatGPT, AI Overviews, AI Mode and Gemini.</p></article>
                <article class="updf-card"><div class="updf-icon" aria-hidden="true">⌘</div><h3>Page-level gaps</h3><p>Duplicate meta title suffixes, irrelevant meta keywords, thin copy and no FAQ schema.</p></article>
            </div>
        </div>
    </section>

    <!-- PAGE 4: OUR APPROACH -->
    <section class="updf-section" id="our-approach">
        <div class="updf-container">
            <div class="updf-section-head"><div class="updf-eyebrow">Our Approach</div><h2>Our Approach</h2></div>
            <div class="updf-grid updf-grid-4">
                <article class="updf-step"><span class="updf-step-number">01</span><h3>Page audits</h3><p>Every priority page audited for content and metadata gaps.</p></article>
                <article class="updf-step"><span class="updf-step-number">02</span><h3>Rewrites</h3><p>New metadata and page copy built on E-E-A-T and current Dubai market data.</p></article>
                <article class="updf-step"><span class="updf-step-number">03</span><h3>FAQs and schema</h3><p>Citable answers with FAQPage schema for Google and AI assistants.</p></article>
                <article class="updf-step"><span class="updf-step-number">04</span><h3>Keyword banks</h3><p>Target keywords per page, handed to the dev and content teams.</p></article>
                <article class="updf-step"><span class="updf-step-number">05</span><h3>Authority</h3><p>Steady growth in referring domains and backlinks.</p></article>
            </div>
        </div>
    </section>

    <!-- PAGE 5: BEFORE AND AFTER -->
    <section class="updf-section updf-soft" id="before-after">
        <div class="updf-container">
            <div class="updf-section-head"><div class="updf-eyebrow">Before and After</div><h2>Before and After</h2></div>
            <div class="updf-table-wrap">
                <table class="updf-table">
                    <thead><tr><th scope="col">Metric</th><th scope="col">June 2024</th><th scope="col">November 2025</th><th scope="col">Change</th></tr></thead>
                    <tbody>
                        <tr><td>Organic traffic (est.)</td><td>1.5K</td><td>12K</td><td>about 8x</td></tr>
                        <tr><td>Organic keywords</td><td>755</td><td>2.9K</td><td>about 3.8x</td></tr>
                        <tr><td>Referring domains</td><td>150</td><td>591</td><td>about 3.9x</td></tr>
                        <tr><td>Backlinks</td><td>575</td><td>1.6K</td><td>about 2.8x</td></tr>
                        <tr><td>AI visibility score</td><td>0</td><td>21</td><td>from zero</td></tr>
                    </tbody>
                </table>
            </div>
            <p class="updf-note">Source: Semrush. June 2024 figures cover the /en/ path; November 2025 covers the full domain.</p>
        </div>
    </section>

    <!-- PAGE 6: REACH AND AI SEARCH -->
    <section class="updf-section" id="reach-ai-search">
        <div class="updf-container">
            <div class="updf-section-head"><div class="updf-eyebrow">Reach and AI Search</div><h2>Reach and AI Search</h2></div>
            <div class="updf-grid updf-grid-4">
                <div class="updf-metric"><strong>357</strong><p>AI-cited pages</p></div>
                <div class="updf-metric"><strong>42</strong><p>AI mentions</p></div>
                <div class="updf-metric"><strong>5.36M</strong><p>Google impressions, Jun 2025 to Oct 2026</p></div>
                <div class="updf-metric"><strong>1.2K</strong><p>UAE keywords ranking</p></div>
            </div>
            <div class="updf-ai-band">
                <div class="updf-eyebrow">AI platform citations</div>
                <h3>Citations by platform</h3>
                <div class="updf-grid updf-grid-4">
                    <div class="updf-ai-item"><strong>183</strong><span>Google AI Mode</span></div>
                    <div class="updf-ai-item"><strong>144</strong><span>ChatGPT</span></div>
                    <div class="updf-ai-item"><strong>47</strong><span>Google AI Overviews</span></div>
                    <div class="updf-ai-item"><strong>9</strong><span>Gemini</span></div>
                </div>
                <p class="updf-ai-audience">The UAE is the largest audience, with 53K active users from July 2024 to July 2026.</p>
            </div>
        </div>
    </section>

    <!-- PAGE 7: CONCLUSION AND WHAT'S NEXT -->
    <section class="updf-section updf-soft" id="conclusion-next">
        <div class="updf-container">
            <div class="updf-conclusion updf-section-head">
                <div class="updf-eyebrow">Conclusion and What's Next</div>
                <h2>Conclusion and What's Next</h2>
                <p>A repeatable page-by-page process took a thinly ranked site to thousands of keywords and its first AI citations.</p>
                <p><strong>The next phase targets clicks.</strong></p>
            </div>
            <div class="updf-grid updf-grid-3">
                <article class="updf-card updf-next-card"><div class="updf-icon" aria-hidden="true">↗</div><h3>Lift CTR</h3><p>Rewrite titles and descriptions on pages with high impressions and a 0.5% click-through rate.</p></article>
                <article class="updf-card updf-next-card"><div class="updf-icon" aria-hidden="true">↑</div><h3>Reach page one</h3><p>Push keywords ranking between positions 11 and 50 into the top 10.</p></article>
                <article class="updf-card updf-next-card"><div class="updf-icon" aria-hidden="true">✦</div><h3>Grow Gemini</h3><p>Expand AI visibility where citations are still low.</p></article>
            </div>
        </div>
    </section>
</main>

<?php get_footer(); ?>