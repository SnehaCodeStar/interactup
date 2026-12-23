
<?php
require_once __DIR__ . '/config/db.php';

$pageTitle = "Students | InteractUp";

// FETCH ACTIVE STUDENT OPPORTUNITIES
$studentOpportunities = $conn->query("
    SELECT *
    FROM opportunities
    WHERE status = 'Active'
    AND (deadline IS NULL OR deadline >= CURDATE())
    ORDER BY
        CASE WHEN deadline IS NULL THEN 1 ELSE 0 END,
        deadline ASC,
        created_at DESC
");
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

<main class="students-page">

    <!-- HERO SECTION -->
    <section class="students-hero">
        <div class="students-hero-content">

            <span>THE STUDENT ECOSYSTEM</span>

            <h1>
                Your Potential.<br>
                Your Possibilities.<br>
                Your Future.
            </h1>

            <p>
                Discover opportunities, develop new skills,
                connect with inspiring people and take your
                first step towards a brighter future.
            </p>

            <a href="#student-opportunities" class="students-btn">
                Explore Opportunities
            </a>

        </div>
    </section>

    <!-- INTRO SECTION -->
    <section class="students-intro">

        <span>MORE THAN JUST LEARNING</span>

        <h2>Your Journey Begins Beyond The Classroom.</h2>

        <p>
            We believe every student has the potential to create
            something extraordinary. InteractUp connects students
            with opportunities, experiences and communities that
            help them learn, grow and lead.
        </p>

    </section>

    <!-- OPPORTUNITIES SECTION -->
    <section class="students-opportunities"
        id="student-opportunities">

        <div class="students-heading">
            <span>EXPLORE YOUR POSSIBILITIES</span>
            <h2>Opportunities That Shape Your Future</h2>
            <p>
                Step outside your comfort zone and discover
                experiences that help you move forward.
            </p>
        </div>

        <div class="students-grid">

            <div class="students-card">
                <div class="students-card-number">01</div>
                <h3>Internships</h3>
                <p>
                    Gain practical experience and explore
                    professional opportunities to begin
                    your career journey.
                </p>
            </div>

            <div class="students-card">
                <div class="students-card-number">02</div>
                <h3>Competitions</h3>
                <p>
                    Challenge yourself, showcase your
                    talent and turn your creative ideas
                    into achievements.
                </p>
            </div>

            <div class="students-card">
                <div class="students-card-number">03</div>
                <h3>Scholarships</h3>
                <p>
                    Discover educational opportunities
                    that support your learning and
                    academic ambitions.
                </p>
            </div>

            <div class="students-card">
                <div class="students-card-number">04</div>
                <h3>Leadership Programs</h3>
                <p>
                    Build confidence, develop leadership
                    abilities and inspire positive change.
                </p>
            </div>

        </div>

    </section>

    <!-- LIVE DATABASE OPPORTUNITIES -->
    <section class="student-live-opportunities">

        <div class="students-heading">
            <span>FRESH OPPORTUNITIES</span>
            <h2>Discover What's Waiting For You</h2>
            <p>
                Explore the latest opportunities shared
                by organizations on InteractUp.
            </p>
        </div>

        <div class="student-live-grid">

            <?php if ($studentOpportunities && $studentOpportunities->num_rows > 0): ?>

                <?php while ($opportunity = $studentOpportunities->fetch_assoc()): ?>

                    <div class="student-live-card">

                        <?php if (!empty($opportunity['image_url'])): ?>
                            <div class="student-live-image">
                                <img
                                    src="<?php echo htmlspecialchars($opportunity['image_url'], ENT_QUOTES, 'UTF-8'); ?>"
                                    alt="<?php echo htmlspecialchars($opportunity['title'], ENT_QUOTES, 'UTF-8'); ?>"
                                    loading="lazy">
                            </div>
                        <?php endif; ?>

                        <div class="student-live-content">

                            <span class="student-live-type">
                                <?php echo htmlspecialchars($opportunity['opportunity_type'] ?: 'Opportunity'); ?>
                            </span>

                            <h3>
                                <?php echo htmlspecialchars($opportunity['title']); ?>
                            </h3>

                            <?php if (!empty($opportunity['organization'])): ?>
                                <p class="student-live-organization">
                                    <?php echo htmlspecialchars($opportunity['organization']); ?>
                                </p>
                            <?php endif; ?>

                            <p class="student-live-description">
                                <?php
                                $description = $opportunity['description'] ?? '';
                                echo htmlspecialchars(
                                    strlen($description) > 150
                                        ? substr($description, 0, 150) . '...'
                                        : $description
                                );
                                ?>
                            </p>

                            <div class="student-live-details">

                                <?php if (!empty($opportunity['location'])): ?>
                                    <span>
                                        <?php echo htmlspecialchars($opportunity['location']); ?>
                                    </span>
                                <?php endif; ?>

                                <?php if (!empty($opportunity['mode'])): ?>
                                    <span>
                                        <?php echo htmlspecialchars($opportunity['mode']); ?>
                                    </span>
                                <?php endif; ?>

                            </div>

                            <?php if (!empty($opportunity['deadline'])): ?>
                                <p class="student-live-deadline">
                                    Deadline:
                                    <?php echo date('d M Y', strtotime($opportunity['deadline'])); ?>
                                </p>
                            <?php endif; ?>

                            <?php if (!empty($opportunity['application_link'])): ?>
                                <a
                                    href="<?php echo htmlspecialchars($opportunity['application_link'], ENT_QUOTES, 'UTF-8'); ?>"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="student-live-btn">
                                    Apply Now
                                </a>
                            <?php else: ?>
                                <a href="contact.php" class="student-live-btn">
                                    Contact Us
                                </a>
                            <?php endif; ?>

                        </div>

                    </div>

                <?php endwhile; ?>

            <?php else: ?>

                <div class="student-no-opportunities">
                    <h3>New Opportunities Coming Soon!</h3>
                    <p>
                        We are working on bringing exciting opportunities
                        for students. Check back soon.
                    </p>
                </div>

            <?php endif; ?>

        </div>

    </section>

    <!-- GROWTH SECTION -->
    <section class="students-growth">

        <div class="students-growth-content">

            <span>LEARN. EXPERIENCE. EVOLVE.</span>

            <h2>Build Skills That Go Beyond The Classroom.</h2>

            <p>
                Develop communication, creativity, teamwork
                and problem-solving skills through real-world
                experiences and meaningful connections.
            </p>

        </div>

        <div class="students-growth-points">

            <div class="growth-point">
                <h3>01</h3>
                <div>
                    <h4>Skill Development</h4>
                    <p>Learn skills that prepare you for tomorrow.</p>
                </div>
            </div>

            <div class="growth-point">
                <h3>02</h3>
                <div>
                    <h4>Global Exposure</h4>
                    <p>Explore international experiences and perspectives.</p>
                </div>
            </div>

            <div class="growth-point">
                <h3>03</h3>
                <div>
                    <h4>Networking</h4>
                    <p>Connect with ambitious minds and inspiring mentors.</p>
                </div>
            </div>

        </div>

    </section>

    <!-- COMMUNITY SECTION -->
    <section class="students-community">

        <span>YOU BELONG HERE</span>

        <h2>Big Dreams Begin With Small Steps.</h2>

        <p>
            Be part of a community that encourages curiosity,
            celebrates ideas and believes in the power of youth.
        </p>

        <a href="contact.php" class="students-btn">
            Join Our Community
        </a>

    </section>

</main>

<?php include 'includes/footer.php'; ?>

</body>
</html>
