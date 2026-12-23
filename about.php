
<?php
require_once __DIR__ . '/config/db.php';

$pageTitle = "About Us | InteractUp";

// LIVE COMMUNITY STATISTICS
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

<!-- About Hero -->
<section class="about-hero">
    <div class="about-hero-content">
        <span class="about-tag">GET TO KNOW INTERACTUP</span>

        <h1>Connecting Young Minds.<br>Creating Bigger Possibilities.</h1>

        <p>
            We believe every young person deserves the opportunity
            to learn, lead, innovate and make a difference.
            InteractUp brings people and possibilities together.
        </p>

        <a href="#who-we-are" class="about-btn">Discover Our Story</a>
    </div>
</section>

<!-- Who We Are -->
<section class="about-who" id="who-we-are">
    <div class="about-who-image">
        <img src="assets/images/about-community.jpg" alt="Young people working together">
    </div>

    <div class="about-who-content">
        <span class="about-section-tag">WHO WE ARE</span>

        <h2>A Platform Where Potential Meets Opportunity.</h2>

        <p>
            InteractUp is a youth-focused platform built to connect
            young people with opportunities, communities and
            experiences that support their growth.
        </p>

        <p>
            From entrepreneurship and education to leadership and
            global exposure, we aim to create an environment where
            young minds can explore their interests, build connections
            and turn ideas into action.
        </p>

        <a href="ecosystem.php" class="about-text-link">
            Explore Our Ecosystem →
        </a>
    </div>
</section>

<!-- Mission and Vision -->
<section class="about-mission">
    <div class="about-mission-heading">
        <span class="about-section-tag">OUR PURPOSE</span>
        <h2>Driven by Purpose. Inspired by Possibilities.</h2>
    </div>

    <div class="about-mission-grid">
        <div class="about-purpose-card">
            <span class="about-purpose-number">01</span>
            <h3>Our Mission</h3>
            <p>
                To empower young people by connecting them with
                meaningful opportunities, learning experiences,
                networks and platforms that help them grow.
            </p>
        </div>

        <div class="about-purpose-card">
            <span class="about-purpose-number">02</span>
            <h3>Our Vision</h3>
            <p>
                To build a connected youth ecosystem where ideas
                are encouraged, leadership is developed and young
                people can create positive change.
            </p>
        </div>
    </div>
</section>

<!-- What We Do -->
<section class="about-work">
    <div class="about-work-heading">
        <span class="about-section-tag">WHAT WE DO</span>
        <h2>Creating Opportunities That Matter.</h2>
        <p>
            We bring different communities together to make
            learning, collaboration and growth more accessible.
        </p>
    </div>

    <div class="about-work-grid">
        <a href="students.php" class="about-work-card">
            <span>01</span>
            <h3>Empower Students</h3>
            <p>Connect students with learning and career opportunities.</p>
            <b>Explore →</b>
        </a>

        <a href="entrepreneurs.php" class="about-work-card">
            <span>02</span>
            <h3>Support Entrepreneurs</h3>
            <p>Encourage innovation, ideas and entrepreneurial growth.</p>
            <b>Explore →</b>
        </a>

        <a href="colleges.php" class="about-work-card">
            <span>03</span>
            <h3>Connect Colleges</h3>
            <p>Encourage campus engagement and institutional collaboration.</p>
            <b>Explore →</b>
        </a>

        <a href="brands.php" class="about-work-card">
            <span>04</span>
            <h3>Partner With Brands</h3>
            <p>Build meaningful connections between brands and young people.</p>
            <b>Explore →</b>
        </a>
    </div>
</section>

<!-- LIVE COMMUNITY IMPACT -->
<section class="about-live-impact">

    <div class="about-live-heading">
        <span class="about-section-tag">OUR GROWING COMMUNITY</span>

        <h2>Growing Together. Creating Impact.</h2>

        <p>
            Every connection makes our ecosystem stronger.
            Here's a snapshot of our active community.
        </p>
    </div>

    <div class="about-live-grid">

        <div class="about-live-card">
            <h3><?php echo number_format($studentCount); ?>+</h3>
            <p>Active Students</p>
        </div>

        <div class="about-live-card">
            <h3><?php echo number_format($collegeCount); ?>+</h3>
            <p>Partner Colleges</p>
        </div>

        <div class="about-live-card">
            <h3><?php echo number_format($brandCount); ?>+</h3>
            <p>Active Brands</p>
        </div>

        <div class="about-live-card">
            <h3><?php echo number_format($entrepreneurCount); ?>+</h3>
            <p>Entrepreneurs</p>
        </div>

    </div>

</section>

<!-- Core Values -->
<section class="about-values">
    <div class="about-values-heading">
        <span class="about-section-tag">WHAT GUIDES US</span>
        <h2>The Values Behind Everything We Do.</h2>
    </div>

    <div class="about-values-grid">
        <div class="about-value-item">
            <h3>Opportunity</h3>
            <p>Making possibilities more accessible to young minds.</p>
        </div>

        <div class="about-value-item">
            <h3>Innovation</h3>
            <p>Encouraging fresh ideas and creative thinking.</p>
        </div>

        <div class="about-value-item">
            <h3>Collaboration</h3>
            <p>Building stronger communities through connection.</p>
        </div>

        <div class="about-value-item">
            <h3>Leadership</h3>
            <p>Inspiring young people to take initiative and lead.</p>
        </div>
    </div>
</section>

<!-- About CTA -->
<section class="about-cta">
    <span>BE PART OF THE JOURNEY</span>

    <h2>The Future Is Better When We Build It Together.</h2>

    <p>
        Discover opportunities, connect with communities
        and become part of the InteractUp ecosystem.
    </p>

    <a href="contact.php" class="about-btn">Connect With Us</a>
</section>

<?php include 'includes/footer.php'; ?>

</body>
</html>
