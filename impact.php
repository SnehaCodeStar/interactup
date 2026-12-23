
<?php
require_once __DIR__ . '/config/db.php';

$pageTitle = "Our Impact | InteractUp";

// LIVE IMPACT STATISTICS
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

$totalCommunity = $studentCount + $collegeCount + $brandCount + $entrepreneurCount;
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

<!-- IMPACT HERO -->
<section class="impact-hero">
    <div class="impact-hero-overlay"></div>

    <div class="impact-hero-content">
        <span class="impact-eyebrow">OUR IMPACT • OUR PURPOSE</span>

        <h1>
            Creating Impact.<br>
            <span>Inspiring Change.</span>
        </h1>

        <p>
            Every young mind carries the power to make a difference.
            InteractUp connects people, ideas and opportunities to
            create a stronger and more connected future.
        </p>

        <div class="impact-hero-buttons">
            <a href="#impact-areas" class="impact-primary-btn">
                Explore Our Impact
            </a>

            <a href="contact.php" class="impact-outline-btn">
                Be Part of the Change
            </a>
        </div>
    </div>

    <div class="impact-scroll-indicator">
        <span>SCROLL TO EXPLORE</span>
        <div></div>
    </div>
</section>

<!-- IMPACT INTRO -->
<section class="impact-intro reveal-impact">

    <div class="impact-intro-label">
        <span></span>
        WHY OUR IMPACT MATTERS
    </div>

    <h2>
        A Better Future Begins<br>
        With <span>Connected Minds.</span>
    </h2>

    <p>
        Impact is more than a number. It is a student discovering
        an opportunity, an entrepreneur finding support, a college
        building connections and a brand investing in young talent.
    </p>

    <p>
        At InteractUp, we aim to transform these connections into
        meaningful experiences and lasting possibilities.
    </p>

</section>

<!-- IMPACT HIGHLIGHTS -->
<section class="impact-highlights">

    <div class="impact-highlight-card reveal-impact">
        <div class="impact-highlight-icon">01</div>
        <h3>Connect</h3>
        <p>
            Bringing students, colleges, entrepreneurs and brands
            together in one growing ecosystem.
        </p>
    </div>

    <div class="impact-highlight-card reveal-impact">
        <div class="impact-highlight-icon">02</div>
        <h3>Discover</h3>
        <p>
            Helping young minds discover opportunities, experiences
            and new directions for growth.
        </p>
    </div>

    <div class="impact-highlight-card reveal-impact">
        <div class="impact-highlight-icon">03</div>
        <h3>Empower</h3>
        <p>
            Encouraging leadership, innovation, collaboration
            and entrepreneurial thinking.
        </p>
    </div>

    <div class="impact-highlight-card reveal-impact">
        <div class="impact-highlight-icon">04</div>
        <h3>Transform</h3>
        <p>
            Turning ideas and meaningful connections into
            positive action for the future.
        </p>
    </div>

</section>

<!-- LIVE IMPACT STATISTICS -->
<section class="impact-live-section">

    <div class="impact-live-heading reveal-impact">
        <span>OUR GROWING COMMUNITY</span>

        <h2>
            Our Community.<br>
            <span>Our Collective Impact.</span>
        </h2>

        <p>
            Every student, institution, brand and entrepreneur
            contributes to building a stronger ecosystem.
        </p>
    </div>

    <div class="impact-live-grid">

        <div class="impact-live-card reveal-impact">
            <span class="impact-live-number">
                <?php echo number_format($studentCount); ?>+
            </span>
            <h3>Active Students</h3>
            <p>Young minds discovering new possibilities.</p>
        </div>

        <div class="impact-live-card reveal-impact">
            <span class="impact-live-number">
                <?php echo number_format($collegeCount); ?>+
            </span>
            <h3>Partner Colleges</h3>
            <p>Institutions connecting education with opportunity.</p>
        </div>

        <div class="impact-live-card reveal-impact">
            <span class="impact-live-number">
                <?php echo number_format($brandCount); ?>+
            </span>
            <h3>Active Brands</h3>
            <p>Organizations supporting young talent.</p>
        </div>

        <div class="impact-live-card reveal-impact">
            <span class="impact-live-number">
                <?php echo number_format($entrepreneurCount); ?>+
            </span>
            <h3>Entrepreneurs</h3>
            <p>Innovators creating new possibilities.</p>
        </div>

    </div>

    <div class="impact-community-total">
        <span><?php echo number_format($totalCommunity); ?>+</span>
        <p>Active Community Records Across Our Ecosystem</p>
    </div>

</section>

<!-- IMPACT AREAS -->
<section class="impact-areas-section" id="impact-areas">

    <div class="impact-section-heading reveal-impact">
        <span>WHERE WE CREATE CHANGE</span>

        <h2>
            Our Impact Across <span>Different Areas.</span>
        </h2>

        <p>
            Explore the different ways InteractUp aims to create
            meaningful opportunities and connections.
        </p>
    </div>

    <div class="impact-filter-buttons">

        <button class="impact-filter active" data-filter="all">
            All Areas
        </button>

        <button class="impact-filter" data-filter="students">
            Students
        </button>

        <button class="impact-filter" data-filter="education">
            Education
        </button>

        <button class="impact-filter" data-filter="innovation">
            Innovation
        </button>

        <button class="impact-filter" data-filter="community">
            Community
        </button>

    </div>

    <div class="impact-area-grid">

        <!-- STUDENTS -->
        <article class="impact-area-card reveal-impact"
                 data-category="students">

            <div class="impact-area-image">
                <img src="assets/images/impact-students.jpg"
                     alt="Students collaborating">

                <span>01 / YOUTH EMPOWERMENT</span>
            </div>

            <div class="impact-area-content">
                <h3>Empowering Young Minds</h3>

                <p>
                    Creating pathways for students to explore their
                    interests, develop skills and discover new opportunities.
                </p>

                <a href="students.php">
                    Explore Student Ecosystem <span>→</span>
                </a>
            </div>

        </article>

        <!-- EDUCATION -->
        <article class="impact-area-card reveal-impact"
                 data-category="education">

            <div class="impact-area-image">
                <img src="assets/images/impact-education.jpg"
                     alt="College students learning together">

                <span>02 / EDUCATION</span>
            </div>

            <div class="impact-area-content">
                <h3>Strengthening Education</h3>

                <p>
                    Encouraging collaboration between educational
                    institutions and the wider youth ecosystem.
                </p>

                <a href="colleges.php">
                    Explore College Network <span>→</span>
                </a>
            </div>

        </article>

        <!-- INNOVATION -->
        <article class="impact-area-card reveal-impact"
                 data-category="innovation">

            <div class="impact-area-image">
                <img src="assets/images/impact-innovation.jpg"
                     alt="Young innovators working on an idea">

                <span>03 / INNOVATION</span>
            </div>

            <div class="impact-area-content">
                <h3>Inspiring Innovation</h3>

                <p>
                    Supporting creative thinking, entrepreneurship
                    and the courage to turn ideas into action.
                </p>

                <a href="entrepreneurs.php">
                    Explore Entrepreneurship <span>→</span>
                </a>
            </div>

        </article>

        <!-- COMMUNITY -->
        <article class="impact-area-card reveal-impact"
                 data-category="community">

            <div class="impact-area-image">
                <img src="assets/images/impact-community.jpg"
                     alt="Young people networking">

                <span>04 / COLLABORATION</span>
            </div>

            <div class="impact-area-content">
                <h3>Building Stronger Communities</h3>

                <p>
                    Connecting people, organisations and brands
                    to encourage collaboration and shared growth.
                </p>

                <a href="brands.php">
                    Explore Brand Connections <span>→</span>
                </a>
            </div>

        </article>

    </div>

</section>

<!-- OUR APPROACH -->
<section class="impact-approach">

    <div class="impact-approach-image reveal-impact">

        <img src="assets/images/impact-approach.jpg"
             alt="Young people working together">

        <div class="impact-image-caption">
            <span>ONE ECOSYSTEM</span>
            <h3>Many Possibilities.</h3>
        </div>

    </div>

    <div class="impact-approach-content reveal-impact">

        <span class="impact-section-label">OUR APPROACH</span>

        <h2>
            From Connections<br>
            to <span>Real Possibilities.</span>
        </h2>

        <p>
            Meaningful impact happens when the right people,
            ideas and opportunities come together.
        </p>

        <div class="impact-approach-step">
            <span>01</span>
            <div>
                <h3>Bring People Together</h3>
                <p>Build connections across the youth ecosystem.</p>
            </div>
        </div>

        <div class="impact-approach-step">
            <span>02</span>
            <div>
                <h3>Create Opportunities</h3>
                <p>Make room for learning, discovery and collaboration.</p>
            </div>
        </div>

        <div class="impact-approach-step">
            <span>03</span>
            <div>
                <h3>Encourage Action</h3>
                <p>Turn ideas, ambition and connections into action.</p>
            </div>
        </div>

        <div class="impact-approach-step">
            <span>04</span>
            <div>
                <h3>Grow Together</h3>
                <p>Build a community where everyone can contribute.</p>
            </div>
        </div>

    </div>

</section>

<!-- IMPACT STATEMENT -->
<section class="impact-statement reveal-impact">

    <span>THE CHANGE WE BELIEVE IN</span>

    <h2>
        When Young Minds Rise,<br>
        <span>Communities Move Forward.</span>
    </h2>

    <p>
        We are building an ecosystem where ambition meets opportunity
        and collaboration creates possibilities for everyone.
    </p>

</section>

<!-- FINAL CTA -->
<section class="impact-cta">

    <div class="impact-cta-content reveal-impact">

        <span>YOUR JOURNEY CAN CREATE CHANGE</span>

        <h2>
            Be a Part of Something<br>
            <span>Bigger.</span>
        </h2>

        <p>
            Whether you are a student, institution, entrepreneur or brand,
            there is a place for you in the InteractUp ecosystem.
        </p>

        <div class="impact-cta-buttons">

            <a href="ecosystem.php" class="impact-primary-btn">
                Explore Our Ecosystem
            </a>

            <a href="contact.php" class="impact-outline-btn">
                Connect With Us
            </a>

        </div>

    </div>

</section>

<?php include 'includes/footer.php'; ?>

</body>
</html>
