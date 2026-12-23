<?php
session_start();

if (empty($_SESSION['interactup_intro_seen'])) {
    header("Location: intro.php");
    exit;
}

require_once "config/db.php";
// Fetch programs from database
$programs = [];

$sql = "SELECT * FROM programs ORDER BY id DESC";
$result = $conn->query($sql);

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $programs[] = $row;
    }
}

$pageTitle = "InteractUp | Empowering Youth Through Opportunities";

include "includes/header.php";
?>

<!-- =====================================
     HERO SECTION
===================================== -->

<section class="home-hero">

    <div class="container hero-layout">

        <div class="hero-content reveal">

            <span class="hero-label">
                India's Youth Opportunity Ecosystem
            </span>

            <h1>
                Your Ambition.
                <span>Our Platform.</span>
                Endless Possibilities.
            </h1>

            <p>
                Connecting students, colleges, brands and entrepreneurs
                with opportunities that turn ideas into real-world impact.
            </p>

            <div class="hero-buttons">

                <a href="#opportunities" class="btn btn-primary">
                    Explore Opportunities
                    <i class="fa-solid fa-arrow-right"></i>
                </a>

                <a href="about.php" class="btn btn-outline">
                    Discover InteractUp
                </a>

            </div>

            <div class="hero-note">
                <i class="fa-solid fa-globe"></i>
                Connecting young minds across India
            </div>

        </div>

        <div class="hero-visual reveal">

            <div class="hero-main-card">

                <span class="hero-card-label">THE YOUTH ECOSYSTEM</span>

                <div class="hero-card-icon">
                    <i class="fa-solid fa-lightbulb"></i>
                </div>

                <h2>Ideas into Impact.</h2>

                <p>
                    Learn. Connect. Collaborate. Lead.
                </p>

                <div class="hero-card-bottom">
                    <span>Think Bigger</span>
                    <i class="fa-solid fa-arrow-up-right-from-square"></i>
                </div>

            </div>

            <div class="floating-card floating-one">
                <i class="fa-solid fa-users"></i>
                <span>Community</span>
            </div>

            <div class="floating-card floating-two">
                <i class="fa-solid fa-rocket"></i>
                <span>Innovation</span>
            </div>

        </div>

    </div>

</section>


<!-- =====================================
     INTRODUCTION
===================================== -->

<section class="intro-section">

    <div class="container intro-layout">

        <div class="intro-label reveal">
            <span class="section-label">WHO WE ARE</span>

            <h2>
                More Than A Network.
                <span>A Movement.</span>
            </h2>
        </div>

        <div class="intro-description reveal">

            <p>
                InteractUp is a youth-focused ecosystem designed to
                bring opportunities, people and possibilities together.
                We create meaningful connections between young talent,
                institutions, businesses and innovators.
            </p>

            <a href="about.php" class="text-link">
                Know Our Story
                <i class="fa-solid fa-arrow-right"></i>
            </a>

        </div>

    </div>

</section>


<!-- =====================================
     ECOSYSTEM SECTION
===================================== -->

<section class="ecosystem-section" id="ecosystem">

    <div class="container">

        <div class="section-heading reveal">

            <span class="section-label">OUR ECOSYSTEM</span>

            <h2>
                One Platform.
                <span>Four Possibilities.</span>
            </h2>

            <p>
                Different ambitions, one connected ecosystem.
                Find where you belong.
            </p>

        </div>

        <div class="ecosystem-grid">

            <div class="ecosystem-card reveal">

                <div class="ecosystem-icon">
                    <i class="fa-solid fa-user-graduate"></i>
                </div>

                <h3>For Students</h3>

                <p>
                    Discover internships, hackathons, mentorship,
                    leadership programs and career opportunities.
                </p>

                <a href="students.php" class="text-link">
                    Explore Student Opportunities
                    <i class="fa-solid fa-arrow-right"></i>
                </a>

            </div>


            <div class="ecosystem-card reveal">

                <div class="ecosystem-icon">
                    <i class="fa-solid fa-building-columns"></i>
                </div>

                <h3>For Colleges</h3>

                <p>
                    Build industry connections, host workshops
                    and create meaningful campus experiences.
                </p>

                <a href="colleges.php" class="text-link">
                    Explore College Programs
                    <i class="fa-solid fa-arrow-right"></i>
                </a>

            </div>


            <div class="ecosystem-card reveal">

                <div class="ecosystem-icon">
                    <i class="fa-solid fa-handshake"></i>
                </div>

                <h3>For Brands</h3>

                <p>
                    Connect with young audiences through
                    partnerships, campaigns and collaborations.
                </p>

                <a href="brands.php" class="text-link">
                    Explore Brand Partnerships
                    <i class="fa-solid fa-arrow-right"></i>
                </a>

            </div>


            <div class="ecosystem-card reveal">

                <div class="ecosystem-icon">
                    <i class="fa-solid fa-rocket"></i>
                </div>

                <h3>For Entrepreneurs</h3>

                <p>
                    Access networking, mentorship and opportunities
                    to develop your startup journey.
                </p>

                <a href="entrepreneurs.php" class="text-link">
                    Explore Startup Opportunities
                    <i class="fa-solid fa-arrow-right"></i>
                </a>

            </div>

        </div>

    </div>

</section>


<!-- =====================================
     OPPORTUNITIES FROM DATABASE
===================================== -->

<section class="opportunities-section" id="opportunities">

    <div class="container">

        <div class="section-heading reveal">

            <span class="section-label">EXPLORE & GROW</span>

            <h2>
                Opportunities That
                <span>Move You Forward.</span>
            </h2>

            <p>
                Discover programs, challenges and collaborations
                available through InteractUp.
            </p>

        </div>


        <!-- Category Filters -->

        <div class="opportunity-filters reveal" id="audienceTabs">

            <button class="filter-btn active" data-filter="All">
                All
            </button>

            <button class="filter-btn" data-filter="Students">
                Students
            </button>

            <button class="filter-btn" data-filter="Colleges">
                Colleges
            </button>

            <button class="filter-btn" data-filter="Brands">
                Brands
            </button>

            <button class="filter-btn" data-filter="Entrepreneurs">
                Entrepreneurs
            </button>

        </div>


        <!-- Dynamic Program Cards -->

        <div class="opportunities-grid" id="programsContainer">

            <?php if (!empty($programs)): ?>

                <?php foreach ($programs as $prog): ?>

                    <div class="opportunity-card reveal"
                         data-category="<?php echo htmlspecialchars($prog['category']); ?>">

                        <div class="opportunity-top">

                            <span class="opportunity-tag">
                                <?php echo htmlspecialchars($prog['tag'] ?? 'Opportunity'); ?>
                            </span>

                            <span class="opportunity-category">
                                <?php echo htmlspecialchars($prog['category']); ?>
                            </span>

                        </div>


                        <div class="opportunity-icon">
                            <i class="fa-solid <?php echo htmlspecialchars($prog['icon_class'] ?? 'fa-lightbulb'); ?>"></i>
                        </div>


                        <h3>
                            <?php echo htmlspecialchars($prog['title']); ?>
                        </h3>


                        <p>
                            <?php echo htmlspecialchars($prog['description'] ?? ''); ?>
                        </p>


                        <div class="opportunity-footer">

                            <span class="opportunity-deadline">

                                <i class="fa-regular fa-calendar"></i>

                                <?php
                                if (!empty($prog['deadline'])) {
                                    echo htmlspecialchars(date("d M Y", strtotime($prog['deadline'])));
                                } else {
                                    echo "Date to be announced";
                                }
                                ?>

                            </span>


                            <a href="join.php"
                               class="opportunity-link">

                                Apply Now
                                <i class="fa-solid fa-arrow-right"></i>

                            </a>

                        </div>

                    </div>

                <?php endforeach; ?>

            <?php else: ?>

                <div class="empty-opportunities">

                    <i class="fa-solid fa-compass"></i>

                    <h3>New Opportunities Coming Soon</h3>

                    <p>
                        We are preparing exciting opportunities.
                        Check back soon!
                    </p>

                </div>

            <?php endif; ?>

        </div>


        <div class="center-button">

            <a href="opportunities.php" class="btn btn-primary">
                View All Opportunities
                <i class="fa-solid fa-arrow-right"></i>
            </a>

        </div>

    </div>

</section>


<!-- =====================================
     IMPACT SECTION
===================================== -->

<section class="impact-section" id="impact">

    <div class="container impact-content">

        <div class="section-heading reveal">

            <span class="section-label">OUR PURPOSE</span>

            <h2>
                Creating Impact.
                <span>Inspiring Change.</span>
            </h2>

            <p>
                Every connection can create an opportunity.
                Every opportunity can create a difference.
            </p>

        </div>


        <div class="impact-grid">

            <div class="impact-card reveal">
                <i class="fa-solid fa-graduation-cap"></i>
                <h3>Empower Youth</h3>
                <p>
                    Help young people discover their potential
                    and develop essential skills.
                </p>
            </div>


            <div class="impact-card reveal">
                <i class="fa-solid fa-network-wired"></i>
                <h3>Build Connections</h3>
                <p>
                    Bring students, institutions and industries
                    closer together.
                </p>
            </div>


            <div class="impact-card reveal">
                <i class="fa-solid fa-lightbulb"></i>
                <h3>Encourage Innovation</h3>
                <p>
                    Create space for ideas, creativity
                    and entrepreneurial thinking.
                </p>
            </div>

        </div>

    </div>

</section>


<!-- =====================================
     JOIN MOVEMENT CTA
===================================== -->

<section class="home-cta-section">

    <div class="container">

        <div class="home-cta-box reveal">

            <span>YOUR NEXT CHAPTER STARTS HERE</span>

            <h2>
                Don't Just Watch The Future.
                <br>
                Be Part Of It.
            </h2>

            <p>
                Connect with opportunities, people and experiences
                that can shape your journey.
            </p>

            <a href="join.php" class="btn btn-light">
                Join InteractUp
                <i class="fa-solid fa-arrow-right"></i>
            </a>

        </div>

    </div>

</section>


<?php include "includes/footer.php"; ?>
