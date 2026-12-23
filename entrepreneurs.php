
<?php
require_once __DIR__ . '/config/db.php';

$entrepreneurs = $conn->query("
    SELECT *
    FROM entrepreneurs
    WHERE status = 'Active'
    ORDER BY created_at DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Entrepreneurs | InteractUp</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<?php include 'includes/header.php'; ?>

<main class="entrepreneurs-page">

    <!-- HERO -->
    <section class="entrepreneur-hero">
        <div class="entrepreneur-hero-content">
            <span>THE ENTREPRENEUR ECOSYSTEM</span>
            <h1>Ideas Today.<br>Impact Tomorrow.</h1>
            <p>
                Empowering young entrepreneurs to transform
                bold ideas into meaningful ventures through
                opportunities, mentorship and connections.
            </p>
            <a href="#entrepreneur-opportunities" class="entrepreneur-btn">
                Explore Opportunities
            </a>
        </div>
    </section>

    <!-- INTRO -->
    <section class="entrepreneur-intro">
        <span>BUILD. CONNECT. GROW.</span>
        <h2>Every Big Journey Starts With An Idea.</h2>
        <p>
            InteractUp creates a platform where aspiring
            entrepreneurs can discover opportunities, connect
            with industry leaders and turn their visions into reality.
        </p>
    </section>

    <!-- OFFERS -->
    <section class="entrepreneur-offers"
        id="entrepreneur-opportunities">

        <div class="entrepreneur-section-heading">
            <span>WHAT WE OFFER</span>
            <h2>Everything You Need To Grow</h2>
        </div>

        <div class="entrepreneur-grid">

            <div class="entrepreneur-card">
                <div class="entrepreneur-number">01</div>
                <h3>Startup Opportunities</h3>
                <p>Discover startup programs, competitions
                and entrepreneurial opportunities.</p>
            </div>

            <div class="entrepreneur-card">
                <div class="entrepreneur-number">02</div>
                <h3>Mentorship</h3>
                <p>Learn from experienced founders,
                professionals and industry experts.</p>
            </div>

            <div class="entrepreneur-card">
                <div class="entrepreneur-number">03</div>
                <h3>Networking</h3>
                <p>Build meaningful connections with
                founders and innovative thinkers.</p>
            </div>

            <div class="entrepreneur-card">
                <div class="entrepreneur-number">04</div>
                <h3>Global Exposure</h3>
                <p>Explore platforms that help your ideas
                reach a wider audience.</p>
            </div>

        </div>
    </section>

    <!-- DYNAMIC ENTREPRENEURS -->
    <section class="live-entrepreneurs">

        <div class="live-entrepreneurs-heading">
            <span>MEET THE INNOVATORS</span>
            <h2>Our Entrepreneur Community</h2>
            <p>
                Discover the founders, visionaries and
                changemakers growing within our ecosystem.
            </p>
        </div>

        <div class="live-entrepreneurs-grid">

            <?php if ($entrepreneurs && $entrepreneurs->num_rows > 0): ?>

                <?php while ($entrepreneur = $entrepreneurs->fetch_assoc()): ?>

                    <div class="live-entrepreneur-card">

                        <div class="live-entrepreneur-image">

                            <?php if (!empty($entrepreneur['profile_image'])): ?>

                                <img
                                    src="<?php echo htmlspecialchars($entrepreneur['profile_image'], ENT_QUOTES, 'UTF-8'); ?>"
                                    alt="<?php echo htmlspecialchars($entrepreneur['full_name'], ENT_QUOTES, 'UTF-8'); ?>"
                                    loading="lazy"
                                >

                            <?php else: ?>

                                <div class="entrepreneur-image-placeholder">
                                    <?php echo htmlspecialchars(strtoupper(substr($entrepreneur['full_name'], 0, 1))); ?>
                                </div>

                            <?php endif; ?>

                        </div>

                        <div class="live-entrepreneur-content">

                            <?php if (!empty($entrepreneur['industry'])): ?>
                                <span class="live-entrepreneur-industry">
                                    <?php echo htmlspecialchars($entrepreneur['industry'], ENT_QUOTES, 'UTF-8'); ?>
                                </span>
                            <?php endif; ?>

                            <h3>
                                <?php echo htmlspecialchars($entrepreneur['full_name'], ENT_QUOTES, 'UTF-8'); ?>
                            </h3>

                            <?php if (!empty($entrepreneur['startup_name'])): ?>
                                <h4>
                                    <?php echo htmlspecialchars($entrepreneur['startup_name'], ENT_QUOTES, 'UTF-8'); ?>
                                </h4>
                            <?php endif; ?>

                            <?php if (!empty($entrepreneur['city'])): ?>
                                <p class="live-entrepreneur-location">
                                    <?php echo htmlspecialchars($entrepreneur['city'], ENT_QUOTES, 'UTF-8'); ?>
                                    <?php if (!empty($entrepreneur['state'])): ?>
                                        , <?php echo htmlspecialchars($entrepreneur['state'], ENT_QUOTES, 'UTF-8'); ?>
                                    <?php endif; ?>
                                </p>
                            <?php endif; ?>

                            <?php if (!empty($entrepreneur['description'])): ?>
                                <p class="live-entrepreneur-description">
                                    <?php echo htmlspecialchars($entrepreneur['description'], ENT_QUOTES, 'UTF-8'); ?>
                                </p>
                            <?php endif; ?>

                            <?php if (!empty($entrepreneur['website'])): ?>

                                <?php
                                $website = trim($entrepreneur['website']);
                                $websiteUrl = preg_match('/^https?:\/\//i', $website)
                                    ? $website
                                    : 'https://' . $website;
                                ?>

                                <a
                                    href="<?php echo htmlspecialchars($websiteUrl, ENT_QUOTES, 'UTF-8'); ?>"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="live-entrepreneur-link"
                                >
                                    Explore Startup
                                </a>

                            <?php endif; ?>

                        </div>

                    </div>

                <?php endwhile; ?>

            <?php else: ?>

                <div class="live-entrepreneurs-empty">
                    <h3>Our Entrepreneur Community Is Growing</h3>
                    <p>
                        Inspiring founders and innovative ventures
                        will be featured here soon.
                    </p>
                </div>

            <?php endif; ?>

        </div>

    </section>

    <!-- COMMUNITY -->
    <section class="entrepreneur-community">
        <div>
            <span>GROW TOGETHER</span>
            <h2>Be Part Of A Community That Builds The Future.</h2>
            <p>
                Connect with ambitious minds, exchange ideas
                and create opportunities that make a difference.
            </p>
        </div>
    </section>

    <!-- CTA -->
    <section class="entrepreneur-cta">
        <span>YOUR JOURNEY STARTS HERE</span>
        <h2>Have An Idea? Let's Build Something Big.</h2>
        <p>Join the InteractUp ecosystem and take your first step.</p>
        <a href="contact.php" class="entrepreneur-btn">
            Connect With Us
        </a>
    </section>

</main>

<?php include 'includes/footer.php'; ?>

</body>
</html>
