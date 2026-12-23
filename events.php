<?php
require_once 'config/db.php';

$events = $conn->query("
    SELECT *
    FROM events
    WHERE status = 'Active'
    ORDER BY start_date ASC
");
?>
<?php include 'includes/header.php'; ?>
<?php
// LOAD UPCOMING EVENTS FROM DATABASE
$upcomingEvents = $conn->query("
    SELECT *
    FROM events
    WHERE status = 'Active'
    AND (
        CASE
            WHEN end_date IS NOT NULL THEN end_date
            ELSE start_date
        END
    ) >= NOW()
    ORDER BY start_date ASC
");
?>
<!-- Events Hero -->
<section class="events-hero">
    <div class="events-hero-content">
        <span class="events-tag">CONNECT • LEARN • EXPERIENCE</span>

        <h1>Where Ideas Meet<br>Inspiring Experiences.</h1>

        <p>
            Discover youth summits, leadership events, workshops
            and conferences that bring ambitious minds together
            to learn, connect and create impact.
        </p>

        <a href="#event-categories" class="events-btn">
            Explore Events
        </a>
    </div>
</section>

<!-- Introduction -->
<section class="events-intro">
    <span class="section-tag">EXPERIENCES THAT MATTER</span>

    <h2>Be Part of Something Inspiring</h2>

    <p>
        Every event is an opportunity to discover new ideas,
        meet inspiring people and take a step towards personal
        and professional growth.
    </p>
</section>

<!-- Event Categories -->
<section class="event-categories" id="event-categories">

    <div class="event-grid">

        <div class="event-card">
            <img src="assets/images/national-summit.jpg" alt="National Youth Summit">
            <div class="event-card-content">
                <span>01 / NATIONAL</span>
                <h3>National Youth Summits</h3>
                <p>
                    Bring young leaders from across the country
                    together to share ideas and perspectives.
                </p>
                <a href="contact.php">Know More →</a>
            </div>
        </div>

        <div class="event-card">
            <img src="assets/images/international-summit.jpg" alt="International Summit">
            <div class="event-card-content">
                <span>02 / INTERNATIONAL</span>
                <h3>International Summits</h3>
                <p>
                    Explore global perspectives, international
                    connections and cross-cultural experiences.
                </p>
                <a href="contact.php">Know More →</a>
            </div>
        </div>

        <div class="event-card">
            <img src="assets/images/workshops.jpg" alt="Workshops">
            <div class="event-card-content">
                <span>03 / LEARNING</span>
                <h3>Workshops</h3>
                <p>
                    Learn practical skills and gain knowledge
                    through interactive learning experiences.
                </p>
                <a href="contact.php">Know More →</a>
            </div>
        </div>

        <div class="event-card">
            <img src="assets/images/conferences.jpg" alt="Conferences">
            <div class="event-card-content">
                <span>04 / KNOWLEDGE</span>
                <h3>Conferences</h3>
                <p>
                    Exchange knowledge, discuss important topics
                    and learn from experienced speakers.
                </p>
                <a href="contact.php">Know More →</a>
            </div>
        </div>

        <div class="event-card">
            <img src="assets/images/leadership-events.jpg" alt="Leadership Events">
            <div class="event-card-content">
                <span>05 / LEADERSHIP</span>
                <h3>Leadership Events</h3>
                <p>
                    Develop confidence, teamwork and leadership
                    through meaningful experiences.
                </p>
                <a href="contact.php">Know More →</a>
            </div>
        </div>

        <div class="event-card">
            <img src="assets/images/networking-events.jpg" alt="Networking Events">
            <div class="event-card-content">
                <span>06 / CONNECTIONS</span>
                <h3>Networking Events</h3>
                <p>
                    Connect with students, professionals,
                    entrepreneurs and inspiring communities.
                </p>
                <a href="contact.php">Know More →</a>
            </div>
        </div>

    </div>
</section>


<!-- DYNAMIC UPCOMING EVENTS -->
<section class="upcoming-events-section">

    <div class="upcoming-events-heading">
        <span class="section-tag">WHAT'S HAPPENING NEXT</span>

        <h2>Upcoming Events & Experiences</h2>

        <p>
            Explore upcoming opportunities to connect,
            learn and experience something extraordinary.
        </p>
    </div>

    <div class="upcoming-events-grid">

        <?php if ($upcomingEvents && $upcomingEvents->num_rows > 0): ?>

            <?php while ($event = $upcomingEvents->fetch_assoc()): ?>

                <div class="upcoming-event-card">

                    <div class="upcoming-event-image">

                        <?php if (!empty($event['image_url'])): ?>

                            <img
                                src="<?= htmlspecialchars($event['image_url'], ENT_QUOTES, 'UTF-8') ?>"
                                alt="<?= htmlspecialchars($event['title'], ENT_QUOTES, 'UTF-8') ?>"
                            >

                        <?php else: ?>

                            <div class="upcoming-event-placeholder">
                                INTERACTUP EVENTS
                            </div>

                        <?php endif; ?>

                        <span class="upcoming-event-mode">
                            <?= htmlspecialchars($event['mode'], ENT_QUOTES, 'UTF-8') ?>
                        </span>

                    </div>

                    <div class="upcoming-event-content">

                        <span class="upcoming-event-type">
                            <?= htmlspecialchars($event['event_type'] ?: 'UPCOMING EVENT', ENT_QUOTES, 'UTF-8') ?>
                        </span>

                        <h3>
                            <?= htmlspecialchars($event['title'], ENT_QUOTES, 'UTF-8') ?>
                        </h3>

                        <?php if (!empty($event['organizer'])): ?>
                            <p class="upcoming-event-organizer">
                                Organized by
                                <?= htmlspecialchars($event['organizer'], ENT_QUOTES, 'UTF-8') ?>
                            </p>
                        <?php endif; ?>

                        <div class="upcoming-event-details">

                            <span>
                                Date:
                                <?= date('d M Y', strtotime($event['start_date'])) ?>
                            </span>

                            <?php if (!empty($event['city'])): ?>
                                <span>
                                    Location:
                                    <?= htmlspecialchars($event['city'], ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            <?php elseif (!empty($event['venue'])): ?>
                                <span>
                                    Venue:
                                    <?= htmlspecialchars($event['venue'], ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            <?php endif; ?>

                        </div>

                        <p class="upcoming-event-description">
                            <?= htmlspecialchars(
                                mb_strimwidth($event['description'] ?? '', 0, 145, '...'),
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>
                        </p>

                        <?php if (!empty($event['registration_link'])): ?>

                            <a
                                href="<?= htmlspecialchars($event['registration_link'], ENT_QUOTES, 'UTF-8') ?>"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="upcoming-event-btn"
                            >
                                Register Now →
                            </a>

                        <?php else: ?>

                            <a href="contact.php" class="upcoming-event-btn">
                                Know More →
                            </a>

                        <?php endif; ?>

                    </div>

                </div>

            <?php endwhile; ?>

        <?php else: ?>

            <div class="upcoming-events-empty">
                <h3>Something Exciting Is Coming!</h3>

                <p>
                    We are preparing new experiences and opportunities.
                    Stay connected with InteractUp.
                </p>

                <a href="contact.php" class="events-btn">
                    Connect With Us
                </a>
            </div>

        <?php endif; ?>

    </div>

</section>

<!-- Experience Section -->
<section class="events-experience">

    <div class="events-experience-image">
        <img src="assets/images/events-experience.jpg" alt="Young people attending an event">
    </div>

    <div class="events-experience-content">
        <span class="section-tag">MORE THAN JUST AN EVENT</span>

        <h2>Experiences That Stay With You.</h2>

        <p>
            The right experience can inspire a new idea,
            build a meaningful connection and open doors
            to exciting possibilities.
        </p>

        <div class="events-points">
            <div>
                <strong>Discover</strong>
                <span>Explore fresh ideas and perspectives.</span>
            </div>

            <div>
                <strong>Connect</strong>
                <span>Build relationships with inspiring people.</span>
            </div>

            <div>
                <strong>Experience</strong>
                <span>Learn through participation and collaboration.</span>
            </div>
        </div>
    </div>

</section>

<!-- CTA -->
<section class="events-cta">
    <span>YOUR NEXT EXPERIENCE STARTS HERE</span>

    <h2>Meet New People. Explore New Possibilities.</h2>

    <p>
        Be part of experiences that inspire learning,
        leadership and meaningful connections.
    </p>

    <a href="contact.php" class="events-btn">
        Connect With Us
    </a>
</section>

<?php include 'includes/footer.php'; ?>
