
<?php
require_once 'config/db.php';

// Fetch active opportunities added from Admin Panel
$opportunities = $conn->query("
    SELECT *
    FROM opportunities
    WHERE status = 'Active'
    ORDER BY
        CASE WHEN deadline IS NULL THEN 1 ELSE 0 END,
        deadline ASC,
        created_at DESC
");

include 'includes/header.php';
?>

<!-- Opportunities Hero -->
<section class="opportunities-hero">
    <div class="opportunities-hero-content">
        <span class="opportunities-tag">DISCOVER WHAT'S POSSIBLE</span>

        <h1>Find Opportunities.<br>Build Your Future.</h1>

        <p>
            Explore exciting opportunities designed to help you
            learn new skills, gain experience, connect with people
            and take your next big step.
        </p>

        <a href="#opportunity-list" class="opportunities-btn">
            Explore Opportunities
        </a>
    </div>
</section>

<!-- Introduction -->
<section class="opportunities-intro">
    <span class="section-tag">YOUR NEXT CHAPTER STARTS HERE</span>

    <h2>Opportunities That Move You Forward</h2>

    <p>
        Whether you are looking to start your career, develop your
        skills or explore something new, discover opportunities
        that help turn your ambitions into achievements.
    </p>
</section>

<!-- Opportunity Categories -->
<section class="opportunity-list" id="opportunity-list">

    <div class="opportunity-grid">

        <div class="opportunity-card">
            <div class="opportunity-number">01</div>
            <div class="opportunity-icon">01</div>
            <h3>Internships</h3>
            <p>
                Gain practical experience, explore industries
                and develop professional skills.
            </p>
            <a href="contact.php">Explore More →</a>
        </div>

        <div class="opportunity-card">
            <div class="opportunity-number">02</div>
            <div class="opportunity-icon">02</div>
            <h3>Scholarships</h3>
            <p>
                Discover financial support and educational
                opportunities to achieve your goals.
            </p>
            <a href="contact.php">Explore More →</a>
        </div>

        <div class="opportunity-card">
            <div class="opportunity-number">03</div>
            <div class="opportunity-icon">03</div>
            <h3>Competitions</h3>
            <p>
                Challenge yourself, showcase your talent
                and turn creative ideas into reality.
            </p>
            <a href="contact.php">Explore More →</a>
        </div>

        <div class="opportunity-card">
            <div class="opportunity-number">04</div>
            <div class="opportunity-icon">04</div>
            <h3>Fellowships</h3>
            <p>
                Join meaningful programs that encourage
                learning, leadership and social impact.
            </p>
            <a href="contact.php">Explore More →</a>
        </div>

        <div class="opportunity-card">
            <div class="opportunity-number">05</div>
            <div class="opportunity-icon">05</div>
            <h3>Events & Summits</h3>
            <p>
                Meet inspiring people, exchange ideas
                and experience new perspectives.
            </p>
            <a href="contact.php">Explore More →</a>
        </div>

        <div class="opportunity-card">
            <div class="opportunity-number">06</div>
            <div class="opportunity-icon">06</div>
            <h3>Leadership Programs</h3>
            <p>
                Build confidence, develop leadership skills
                and create positive change.
            </p>
            <a href="contact.php">Explore More →</a>
        </div>

    </div>
</section>

<!-- LIVE OPPORTUNITIES FROM ADMIN PANEL -->
<section class="live-opportunities">

    <div class="live-opportunities-heading">
        <span class="section-tag">EXPLORE WHAT'S NEW</span>
        <h2>Latest Opportunities</h2>
        <p>
            Discover opportunities shared by our team
            and take your next step towards growth.
        </p>
    </div>

    <div class="live-opportunity-grid">

        <?php if ($opportunities && $opportunities->num_rows > 0): ?>

            <?php while ($item = $opportunities->fetch_assoc()): ?>

                <div class="live-opportunity-card">

                    <?php if (!empty($item['image_url'])): ?>
                        <div class="live-opportunity-image">
                            <img
                                src="<?= htmlspecialchars($item['image_url'], ENT_QUOTES, 'UTF-8') ?>"
                                alt="<?= htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8') ?>"
                                loading="lazy"
                            >
                        </div>
                    <?php endif; ?>

                    <div class="live-opportunity-content">

                        <span class="live-opportunity-type">
                            <?= htmlspecialchars($item['opportunity_type'] ?: 'Opportunity', ENT_QUOTES, 'UTF-8') ?>
                        </span>

                        <h3>
                            <?= htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8') ?>
                        </h3>

                        <?php if (!empty($item['organization'])): ?>
                            <p class="live-opportunity-org">
                                <?= htmlspecialchars($item['organization'], ENT_QUOTES, 'UTF-8') ?>
                            </p>
                        <?php endif; ?>

                        <?php if (!empty($item['description'])): ?>
                            <p class="live-opportunity-description">
                                <?= nl2br(htmlspecialchars($item['description'], ENT_QUOTES, 'UTF-8')) ?>
                            </p>
                        <?php endif; ?>

                        <div class="live-opportunity-details">

                            <?php if (!empty($item['location'])): ?>
                                <span>
                                    Location:
                                    <?= htmlspecialchars($item['location'], ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            <?php endif; ?>

                            <span>
                                Mode:
                                <?= htmlspecialchars($item['mode'], ENT_QUOTES, 'UTF-8') ?>
                            </span>

                            <?php if (!empty($item['deadline'])): ?>
                                <span>
                                    Deadline:
                                    <?= date('d M Y', strtotime($item['deadline'])) ?>
                                </span>
                            <?php endif; ?>

                        </div>

                        <?php if (!empty($item['application_link'])): ?>
                            <a
                                href="<?= htmlspecialchars($item['application_link'], ENT_QUOTES, 'UTF-8') ?>"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="live-opportunity-btn"
                            >
                                Apply Now →
                            </a>
                        <?php else: ?>
                            <a href="contact.php" class="live-opportunity-btn">
                                Know More →
                            </a>
                        <?php endif; ?>

                    </div>
                </div>

            <?php endwhile; ?>

        <?php else: ?>

            <div class="live-opportunity-empty">
                <h3>New Opportunities Coming Soon</h3>
                <p>
                    We are working on bringing exciting opportunities
                    your way. Stay connected with us!
                </p>
            </div>

        <?php endif; ?>

    </div>

</section>

<!-- Why Opportunities -->
<section class="opportunity-benefits">
    <div class="opportunity-benefits-content">
        <span class="section-tag">GROW BEYOND LIMITS</span>

        <h2>Every Opportunity Can Be a New Beginning.</h2>

        <p>
            Sometimes one opportunity is all it takes to discover
            your potential. InteractUp helps young minds explore
            possibilities and move closer to their dreams.
        </p>

        <div class="opportunity-benefit-points">
            <div>
                <strong>Learn</strong>
                <span>Develop new skills and knowledge.</span>
            </div>

            <div>
                <strong>Connect</strong>
                <span>Meet people who inspire and support you.</span>
            </div>

            <div>
                <strong>Grow</strong>
                <span>Turn experiences into future possibilities.</span>
            </div>
        </div>
    </div>

    <div class="opportunity-benefits-image">
        <img src="assets/images/opportunities-growth.jpg" alt="Young people learning and growing">
    </div>
</section>

<!-- CTA -->
<section class="opportunities-cta">
    <span>YOUR FUTURE IS WAITING</span>

    <h2>Don't Just Dream About It. Make It Happen.</h2>

    <p>
        Start exploring opportunities and take the next step
        towards your future.
    </p>

    <a href="contact.php" class="opportunities-btn">
        Get In Touch
    </a>
</section>

<?php include 'includes/footer.php'; ?>
