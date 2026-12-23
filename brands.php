
<?php
require_once 'config/db.php';

$brands = $conn->query("
    SELECT *
    FROM brands
    WHERE status = 'Active'
    ORDER BY brand_name ASC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Brands | InteractUp</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<?php include 'includes/header.php'; ?>

<main class="brands-page">

    <!-- HERO SECTION -->
    <section class="brands-hero">
        <div class="brands-hero-content">

            <span>THE BRAND ECOSYSTEM</span>

            <h1>
                Together,<br>
                We Create Greater Impact.
            </h1>

            <p>
                Connect your brand with the next generation
                through meaningful collaborations, youth
                engagement and impactful experiences.
            </p>

            <a href="#brand-opportunities" class="brands-btn">
                Explore Partnerships
            </a>

        </div>
    </section>

    <!-- INTRO -->
    <section class="brands-intro">

        <span>CONNECT WITH THE FUTURE</span>

        <h2>Where Brands Meet Young Minds.</h2>

        <p>
            InteractUp brings brands and young communities
            together to create meaningful connections,
            discover new possibilities and build lasting impact.
        </p>

    </section>

    <!-- OPPORTUNITIES -->
    <section class="brands-opportunities"
        id="brand-opportunities">

        <div class="brands-heading">
            <span>COLLABORATE WITH US</span>
            <h2>Opportunities To Make An Impact</h2>
            <p>
                Create experiences that connect your brand
                with ambitious and passionate young people.
            </p>
        </div>

        <div class="brands-grid">

            <div class="brand-card">
                <span>01</span>
                <h3>Brand Partnerships</h3>
                <p>
                    Build meaningful collaborations that
                    connect your brand with youth communities.
                </p>
            </div>

            <div class="brand-card">
                <span>02</span>
                <h3>Sponsorships</h3>
                <p>
                    Support impactful programs, events
                    and initiatives while building brand visibility.
                </p>
            </div>

            <div class="brand-card">
                <span>03</span>
                <h3>Youth Engagement</h3>
                <p>
                    Connect directly with young audiences
                    through creative campaigns and activities.
                </p>
            </div>

            <div class="brand-card">
                <span>04</span>
                <h3>Event Collaborations</h3>
                <p>
                    Collaborate on summits, events and
                    experiences that inspire the next generation.
                </p>
            </div>

        </div>

    </section>

    <!-- LIVE BRANDS FROM ADMIN PANEL -->
    <section class="live-brands">

        <div class="live-brands-heading">
            <span>OUR BRAND NETWORK</span>
            <h2>Brands We Connect With</h2>
            <p>
                Meet the brands that are part of the
                InteractUp ecosystem.
            </p>
        </div>

        <div class="live-brands-grid">

            <?php if ($brands && $brands->num_rows > 0): ?>

                <?php while ($brand = $brands->fetch_assoc()): ?>

                    <div class="live-brand-card">

                        <div class="live-brand-logo">

                            <?php if (!empty($brand['logo_url'])): ?>

                                <img
                                    src="<?php echo htmlspecialchars($brand['logo_url'], ENT_QUOTES, 'UTF-8'); ?>"
                                    alt="<?php echo htmlspecialchars($brand['brand_name'], ENT_QUOTES, 'UTF-8'); ?>"
                                    loading="lazy"
                                >

                            <?php else: ?>

                                <div class="brand-logo-placeholder">
                                    <?php echo htmlspecialchars(strtoupper(substr($brand['brand_name'], 0, 1))); ?>
                                </div>

                            <?php endif; ?>

                        </div>

                        <div class="live-brand-content">

                            <?php if (!empty($brand['industry'])): ?>
                                <span class="live-brand-industry">
                                    <?php echo htmlspecialchars($brand['industry'], ENT_QUOTES, 'UTF-8'); ?>
                                </span>
                            <?php endif; ?>

                            <h3>
                                <?php echo htmlspecialchars($brand['brand_name'], ENT_QUOTES, 'UTF-8'); ?>
                            </h3>

                            <?php if (!empty($brand['city'])): ?>
                                <p class="live-brand-location">
                                    <?php echo htmlspecialchars($brand['city'], ENT_QUOTES, 'UTF-8'); ?>
                                    <?php if (!empty($brand['state'])): ?>
                                        , <?php echo htmlspecialchars($brand['state'], ENT_QUOTES, 'UTF-8'); ?>
                                    <?php endif; ?>
                                </p>
                            <?php endif; ?>

                            <?php if (!empty($brand['description'])): ?>
                                <p class="live-brand-description">
                                    <?php echo htmlspecialchars($brand['description'], ENT_QUOTES, 'UTF-8'); ?>
                                </p>
                            <?php endif; ?>

                            <?php if (!empty($brand['website'])): ?>

                                <?php
                                $website = trim($brand['website']);
                                $websiteUrl = preg_match('/^https?:\/\//i', $website)
                                    ? $website
                                    : 'https://' . $website;
                                ?>

                                <a
                                    href="<?php echo htmlspecialchars($websiteUrl, ENT_QUOTES, 'UTF-8'); ?>"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="live-brand-link"
                                >
                                    Visit Website
                                </a>

                            <?php endif; ?>

                        </div>

                    </div>

                <?php endwhile; ?>

            <?php else: ?>

                <div class="live-brands-empty">
                    <h3>Our Brand Network Is Growing</h3>
                    <p>
                        Exciting brand collaborations are coming soon.
                        Stay connected with InteractUp.
                    </p>
                </div>

            <?php endif; ?>

        </div>

    </section>

    <!-- WHY INTERACTUP -->
    <section class="brands-why">

        <div class="brands-why-content">

            <span>WHY PARTNER WITH INTERACTUP</span>

            <h2>Turn Connections Into Opportunities.</h2>

            <p>
                We create a bridge between brands and the
                youth ecosystem, helping organizations
                participate in meaningful initiatives
                and build stronger relationships.
            </p>

        </div>

        <div class="brands-benefits">

            <div class="brand-benefit">
                <span>01</span>
                <div>
                    <h3>Reach Young Audiences</h3>
                    <p>Connect with emerging talent and youth communities.</p>
                </div>
            </div>

            <div class="brand-benefit">
                <span>02</span>
                <div>
                    <h3>Create Experiences</h3>
                    <p>Bring your brand closer to young innovators.</p>
                </div>
            </div>

            <div class="brand-benefit">
                <span>03</span>
                <div>
                    <h3>Build Lasting Connections</h3>
                    <p>Develop relationships through meaningful collaborations.</p>
                </div>
            </div>

        </div>

    </section>

    <!-- CTA -->
    <section class="brands-cta">

        <span>LET'S PARTNER TOGETHER</span>

        <h2>Your Brand. Our Community. Shared Impact.</h2>

        <p>
            Have a collaboration idea? Let's work together
            to create opportunities and inspire the future.
        </p>

        <a href="contact.php" class="brands-btn">
            Become A Partner
        </a>

    </section>

</main>

<?php include 'includes/footer.php'; ?>

</body>
</html>
