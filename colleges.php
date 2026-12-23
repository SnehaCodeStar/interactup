
<?php
require_once 'config/db.php';

$colleges = $conn->query("
    SELECT *
    FROM colleges
    WHERE status = 'Active'
    ORDER BY college_name ASC
");

include 'includes/header.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Colleges | InteractUp</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<main class="colleges-page">

    <!-- HERO -->
    <section class="colleges-hero">
        <div class="colleges-hero-content">
            <span>THE INSTITUTIONAL ECOSYSTEM</span>

            <h1>
                Empowering Campuses.<br>
                Inspiring Futures.
            </h1>

            <p>
                Connecting educational institutions with
                opportunities, collaborations and experiences
                that empower the next generation of leaders.
            </p>

            <a href="#college-partnerships" class="colleges-btn">
                Explore Partnerships
            </a>
        </div>
    </section>

    <!-- INTRO -->
    <section class="colleges-intro">
        <span>BUILDING STRONGER CAMPUSES</span>

        <h2>Where Education Meets Opportunity.</h2>

        <p>
            We believe colleges are more than places of learning.
            They are spaces where ideas grow, leaders emerge
            and communities transform. InteractUp works with
            institutions to create meaningful experiences for students.
        </p>
    </section>

    <!-- COLLABORATIONS -->
    <section class="colleges-collaborations">

        <div class="colleges-heading">
            <span>HOW WE COLLABORATE</span>
            <h2>Creating Impact Together</h2>
            <p>
                Bringing institutions and opportunities together
                to create a stronger student ecosystem.
            </p>
        </div>

        <div class="colleges-grid">

            <div class="college-card">
                <span>01</span>
                <h3>Campus Programs</h3>
                <p>
                    Introduce students to meaningful programs,
                    activities and experiences beyond academics.
                </p>
            </div>

            <div class="college-card">
                <span>02</span>
                <h3>Student Leadership</h3>
                <p>
                    Encourage students to develop leadership,
                    teamwork and decision-making abilities.
                </p>
            </div>

            <div class="college-card">
                <span>03</span>
                <h3>Global Opportunities</h3>
                <p>
                    Connect students with international
                    experiences, summits and collaborations.
                </p>
            </div>

            <div class="college-card">
                <span>04</span>
                <h3>Institutional Partnerships</h3>
                <p>
                    Build long-term relationships with
                    educational institutions and campus communities.
                </p>
            </div>

        </div>
    </section>

    <!-- LIVE COLLEGES FROM ADMIN PANEL -->
    <section class="live-colleges">

        <div class="live-colleges-heading">
            <span>OUR INSTITUTIONAL NETWORK</span>
            <h2>Our Partner Colleges</h2>
            <p>
                Discover the educational institutions connected
                with the InteractUp ecosystem.
            </p>
        </div>

        <div class="live-colleges-grid">

            <?php if ($colleges && $colleges->num_rows > 0): ?>

                <?php while ($college = $colleges->fetch_assoc()): ?>

                    <div class="live-college-card">

                        <div class="live-college-logo">

                            <?php if (!empty($college['logo_url'])): ?>

                                <img
                                    src="<?php echo htmlspecialchars($college['logo_url']); ?>"
                                    alt="<?php echo htmlspecialchars($college['college_name']); ?>"
                                    loading="lazy"
                                >

                            <?php else: ?>

                                <div class="college-logo-placeholder">
                                    <?php echo htmlspecialchars(substr($college['college_name'], 0, 1)); ?>
                                </div>

                            <?php endif; ?>

                        </div>

                        <div class="live-college-content">

                            <?php if (!empty($college['college_type'])): ?>
                                <span class="live-college-type">
                                    <?php echo htmlspecialchars($college['college_type']); ?>
                                </span>
                            <?php endif; ?>

                            <h3>
                                <?php echo htmlspecialchars($college['college_name']); ?>
                            </h3>

                            <p class="live-college-location">
                                <?php echo htmlspecialchars($college['city']); ?>,
                                <?php echo htmlspecialchars($college['state']); ?>
                            </p>

                            <?php if (!empty($college['description'])): ?>
                                <p class="live-college-description">
                                    <?php echo htmlspecialchars($college['description']); ?>
                                </p>
                            <?php endif; ?>

                            <?php if (!empty($college['website'])): ?>
                                <a
                                    href="<?php echo htmlspecialchars($college['website']); ?>"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="live-college-link"
                                >
                                    Visit Website
                                </a>
                            <?php endif; ?>

                        </div>

                    </div>

                <?php endwhile; ?>

            <?php else: ?>

                <div class="live-colleges-empty">
                    <h3>Our Network Is Growing</h3>
                    <p>
                        Partner colleges will be showcased here soon.
                        Stay connected with InteractUp.
                    </p>
                </div>

            <?php endif; ?>

        </div>

    </section>

    <!-- CAMPUS IMPACT -->
    <section class="colleges-impact">

        <div class="colleges-impact-content">

            <span>BEYOND THE CLASSROOM</span>

            <h2>Turning Campuses Into Hubs Of Opportunity.</h2>

            <p>
                Together, we can create an environment where
                students discover their strengths, explore new
                possibilities and become active contributors
                to society.
            </p>

        </div>

        <div class="colleges-impact-list">

            <div class="college-impact-item">
                <span>01</span>
                <div>
                    <h3>Engage</h3>
                    <p>Bring students together through meaningful experiences.</p>
                </div>
            </div>

            <div class="college-impact-item">
                <span>02</span>
                <div>
                    <h3>Empower</h3>
                    <p>Encourage creativity, innovation and leadership.</p>
                </div>
            </div>

            <div class="college-impact-item">
                <span>03</span>
                <div>
                    <h3>Elevate</h3>
                    <p>Connect campus talent with wider opportunities.</p>
                </div>
            </div>

        </div>

    </section>

    <!-- PARTNERSHIP CTA -->
    <section class="colleges-cta" id="college-partnerships">

        <span>LET'S CREATE AN IMPACT</span>

        <h2>Let's Build A Stronger Future Together.</h2>

        <p>
            Is your institution ready to create new possibilities
            for its students? Let's collaborate and make it happen.
        </p>

        <a href="contact.php" class="colleges-btn">
            Become A Partner
        </a>

    </section>

</main>

<?php include 'includes/footer.php'; ?>

</body>
</html>
