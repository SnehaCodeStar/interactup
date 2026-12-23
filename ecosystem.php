
<?php
require_once __DIR__ . '/config/db.php';

$pageTitle = "Our Ecosystem | InteractUp";

// LIVE ECOSYSTEM STATISTICS
$studentResult = $conn->query("
    SELECT COUNT(*) AS total
    FROM users
    WHERE status = 'Active'
    AND user_type = 'Student'
");

$collegeResult = $conn->query("
    SELECT COUNT(*) AS total
    FROM colleges
    WHERE status = 'Active'
");

$brandResult = $conn->query("
    SELECT COUNT(*) AS total
    FROM brands
    WHERE status = 'Active'
");

$entrepreneurResult = $conn->query("
    SELECT COUNT(*) AS total
    FROM entrepreneurs
    WHERE status = 'Active'
");

$studentCount = $studentResult ? (int)$studentResult->fetch_assoc()['total'] : 0;
$collegeCount = $collegeResult ? (int)$collegeResult->fetch_assoc()['total'] : 0;
$brandCount = $brandResult ? (int)$brandResult->fetch_assoc()['total'] : 0;
$entrepreneurCount = $entrepreneurResult ? (int)$entrepreneurResult->fetch_assoc()['total'] : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?php echo htmlspecialchars($pageTitle); ?></title>

    <link rel="stylesheet" href="css/style.css">
</head>

<body>

<?php include 'includes/header.php'; ?>

<main class="ecosystem-page">

    <!-- HERO SECTION -->
    <section class="ecosystem-hero">

        <div class="ecosystem-hero-content">

            <span class="section-tag">THE INTERACTUP ECOSYSTEM</span>

            <h1>
                One Ecosystem.<br>
                <span>Endless Possibilities.</span>
            </h1>

            <p>
                A connected ecosystem where students, institutions,
                brands and entrepreneurs come together to learn,
                collaborate, innovate and create meaningful impact.
            </p>

            <a href="#ecosystem-pillars" class="ecosystem-btn">
                Explore Our Ecosystem
            </a>

        </div>

        <div class="ecosystem-hero-visual">
            <div class="ecosystem-orbit orbit-one"></div>
            <div class="ecosystem-orbit orbit-two"></div>

            <div class="ecosystem-center">
                <span>INTERACT</span>
                <strong>UP</strong>
            </div>

            <div class="orbit-node node-one">Students</div>
            <div class="orbit-node node-two">Colleges</div>
            <div class="orbit-node node-three">Brands</div>
            <div class="orbit-node node-four">Entrepreneurs</div>
        </div>

    </section>

    <!-- INTRODUCTION -->
    <section class="ecosystem-intro">

        <span class="section-tag">MORE THAN A NETWORK</span>

        <h2>
            Building Connections.<br>
            <span>Creating Opportunities.</span>
        </h2>

        <p>
            InteractUp brings different parts of the youth ecosystem
            together on one platform. We connect talent with
            opportunities and ideas with the people who can
            turn them into reality.
        </p>

    </section>

    <!-- LIVE ECOSYSTEM STATISTICS -->
    <section class="ecosystem-live-stats">

        <div class="ecosystem-stats-heading">
            <span class="section-tag">OUR GROWING COMMUNITY</span>
            <h2>A Connected Network. Real Growth.</h2>
            <p>
                Our ecosystem grows with every student,
                institution, brand and entrepreneur joining us.
            </p>
        </div>

        <div class="ecosystem-stats-grid">

            <div class="ecosystem-stat-card">
                <div class="ecosystem-stat-number">
                    <?php echo number_format($studentCount); ?>+
                </div>
                <h3>Students</h3>
                <p>Young minds building their future.</p>
            </div>

            <div class="ecosystem-stat-card">
                <div class="ecosystem-stat-number">
                    <?php echo number_format($collegeCount); ?>+
                </div>
                <h3>Colleges</h3>
                <p>Institutions creating opportunities.</p>
            </div>

            <div class="ecosystem-stat-card">
                <div class="ecosystem-stat-number">
                    <?php echo number_format($brandCount); ?>+
                </div>
                <h3>Brands</h3>
                <p>Organizations building connections.</p>
            </div>

            <div class="ecosystem-stat-card">
                <div class="ecosystem-stat-number">
                    <?php echo number_format($entrepreneurCount); ?>+
                </div>
                <h3>Entrepreneurs</h3>
                <p>Innovators turning ideas into action.</p>
            </div>

        </div>

    </section>

    <!-- ECOSYSTEM PILLARS -->
    <section class="ecosystem-pillars" id="ecosystem-pillars">

        <div class="section-heading">

            <span class="section-tag">OUR CONNECTED COMMUNITY</span>

            <h2>
                Four Pillars.<br>
                <span>One Powerful Ecosystem.</span>
            </h2>

            <p>
                Every stakeholder has a role in creating a stronger
                and more connected youth community.
            </p>

        </div>

        <div class="ecosystem-grid">

            <!-- STUDENTS -->
            <div class="ecosystem-card students-card">

                <span class="card-number">01</span>

                <div class="card-content">

                    <span class="card-label">FOR THE NEXT GENERATION</span>

                    <h3>Students</h3>

                    <p>
                        Discover opportunities, develop skills,
                        build connections and turn your ambitions
                        into achievements.
                    </p>

                    <a href="students.php">
                        Explore Student Opportunities →
                    </a>

                </div>

            </div>

            <!-- COLLEGES -->
            <div class="ecosystem-card colleges-card">

                <span class="card-number">02</span>

                <div class="card-content">

                    <span class="card-label">FOR INSTITUTIONS</span>

                    <h3>Colleges</h3>

                    <p>
                        Connect students with meaningful experiences,
                        industry exposure, collaborations and
                        leadership opportunities.
                    </p>

                    <a href="colleges.php">
                        Explore College Partnerships →
                    </a>

                </div>

            </div>

            <!-- BRANDS -->
            <div class="ecosystem-card brands-card">

                <span class="card-number">03</span>

                <div class="card-content">

                    <span class="card-label">FOR BRANDS & ORGANIZATIONS</span>

                    <h3>Brands</h3>

                    <p>
                        Connect with emerging talent, engage with
                        young communities and build impactful
                        partnerships.
                    </p>

                    <a href="brands.php">
                        Explore Brand Collaborations →
                    </a>

                </div>

            </div>

            <!-- ENTREPRENEURS -->
            <div class="ecosystem-card entrepreneurs-card">

                <span class="card-number">04</span>

                <div class="card-content">

                    <span class="card-label">FOR INNOVATORS</span>

                    <h3>Entrepreneurs</h3>

                    <p>
                        Transform ideas into action through
                        mentorship, networking, collaboration
                        and growth opportunities.
                    </p>

                    <a href="entrepreneurs.php">
                        Explore Entrepreneur Network →
                    </a>

                </div>

            </div>

        </div>

    </section>

    <!-- FINAL CTA -->
    <section class="ecosystem-cta">

        <span class="section-tag">BE PART OF SOMETHING BIGGER</span>

        <h2>
            Your Place in the<br>
            <span>Ecosystem Starts Here.</span>
        </h2>

        <p>
            Connect with the right people, discover new possibilities
            and become part of a community that moves ideas forward.
        </p>

        <a href="contact.php" class="ecosystem-btn">
            Connect With Us
        </a>

    </section>

</main>

<?php include 'includes/footer.php'; ?>

</body>
</html>
