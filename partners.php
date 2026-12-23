
<?php
require_once __DIR__ . '/config/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// CSRF protection
if (empty($_SESSION['partner_csrf'])) {
    $_SESSION['partner_csrf'] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION['partner_csrf'];

function partnerEscape($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// LIVE ECOSYSTEM COUNTS
$studentCount = 0;
$collegeCount = 0;
$brandCount = 0;
$entrepreneurCount = 0;

$countResult = $conn->query("
    SELECT
        (SELECT COUNT(*) FROM users
         WHERE status = 'Active' AND user_type = 'Student') AS students,

        (SELECT COUNT(*) FROM colleges
         WHERE status = 'Active') AS colleges,

        (SELECT COUNT(*) FROM brands
         WHERE status = 'Active') AS brands,

        (SELECT COUNT(*) FROM entrepreneurs
         WHERE status = 'Active') AS entrepreneurs
");

if ($countResult) {
    $counts = $countResult->fetch_assoc();

    $studentCount = (int)$counts['students'];
    $collegeCount = (int)$counts['colleges'];
    $brandCount = (int)$counts['brands'];
    $entrepreneurCount = (int)$counts['entrepreneurs'];
}

$successMessage = "";
$errorMessage = "";

$partnerName = "";
$organization = "";
$email = "";
$phone = "";
$website = "";
$partnerType = "";
$interest = "";
$message = "";

$partnerOptions = [
    "College / University",
    "Brand / Corporate",
    "Startup / Entrepreneur",
    "NGO / Community",
    "Other"
];

$interestOptions = [
    "Campus Chapters & Student Engagement",
    "Brand Activations & Youth Outreach",
    "Live Projects & Market Research",
    "Events, Summits & Competitions",
    "Internships & Career Opportunities",
    "Social Impact & Community Initiatives",
    "Mentorship & Startup Collaboration",
    "Other Collaboration"
];

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $partnerName = trim($_POST["partner_name"] ?? "");
    $organization = trim($_POST["organization"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $phone = trim($_POST["phone"] ?? "");
    $website = trim($_POST["website"] ?? "");
    $partnerType = trim($_POST["partner_type"] ?? "");
    $interest = trim($_POST["interest"] ?? "");
    $message = trim($_POST["message"] ?? "");

    $submittedToken = $_POST['csrf_token'] ?? '';

    if (!hash_equals($csrfToken, $submittedToken)) {
        $errorMessage = "Your session has expired. Please refresh the page and try again.";
    } elseif (
        $partnerName === "" ||
        $organization === "" ||
        $email === "" ||
        $phone === "" ||
        $partnerType === "" ||
        $interest === "" ||
        $message === ""
    ) {
        $errorMessage = "Please complete all required fields.";
    } elseif (
        mb_strlen($partnerName) > 100 ||
        mb_strlen($organization) > 150 ||
        mb_strlen($email) > 150 ||
        mb_strlen($phone) > 20 ||
        mb_strlen($website) > 255 ||
        mb_strlen($message) > 2000
    ) {
        $errorMessage = "One or more fields exceed the allowed length.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errorMessage = "Please enter a valid email address.";
    } elseif ($website !== "" && (
        !filter_var($website, FILTER_VALIDATE_URL) ||
        !in_array(
            strtolower(parse_url($website, PHP_URL_SCHEME) ?? ''),
            ['http', 'https'],
            true
        )
    )) {
        $errorMessage = "Please enter a valid website URL starting with https:// or http://.";
    } elseif (!in_array($partnerType, $partnerOptions, true)) {
        $errorMessage = "Please select a valid partnership type.";
    } elseif (!in_array($interest, $interestOptions, true)) {
        $errorMessage = "Please select a valid collaboration interest.";
    } else {

        $stmt = $conn->prepare("
            INSERT INTO partner_inquiries
            (
                partner_name,
                organization,
                email,
                phone,
                website,
                partner_type,
                interest,
                message
            )
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");

        if ($stmt) {
            $stmt->bind_param(
                "ssssssss",
                $partnerName,
                $organization,
                $email,
                $phone,
                $website,
                $partnerType,
                $interest,
                $message
            );

            if ($stmt->execute()) {
                $successMessage = "Thank you for your interest! Your partnership inquiry has been submitted successfully.";

                $partnerName = "";
                $organization = "";
                $email = "";
                $phone = "";
                $website = "";
                $partnerType = "";
                $interest = "";
                $message = "";

                // Generate a fresh token after successful submission
                $_SESSION['partner_csrf'] = bin2hex(random_bytes(32));
                $csrfToken = $_SESSION['partner_csrf'];
            } else {
                $errorMessage = "Something went wrong while submitting your inquiry. Please try again.";
            }

            $stmt->close();
        } else {
            $errorMessage = "Unable to process your inquiry right now. Please try again later.";
        }
    }
}

include 'includes/header.php';
?>

<main class="partners-page">

<!-- PARTNER HERO -->
<section class="partner-hero">
    <div class="partner-hero-overlay"></div>

    <div class="partner-hero-content">

        <span class="partner-eyebrow">
            BUILD TOGETHER • GROW TOGETHER
        </span>

        <h1>
            Let's Create<br>
            <span>Something Bigger.</span>
        </h1>

        <p>
            Great partnerships create meaningful possibilities.
            Join InteractUp in connecting institutions, brands,
            entrepreneurs and communities with the next generation
            of talent and ideas.
        </p>

        <div class="partner-hero-buttons">
            <a href="#partner-types" class="partner-primary-btn">
                Explore Partnerships
            </a>

            <a href="#partner-form" class="partner-outline-btn">
                Become a Partner
            </a>
        </div>

        <div class="partner-hero-note">
            <span></span>
            OPEN TO COLLABORATIONS ACROSS INDIA AND BEYOND
        </div>

    </div>

    <div class="partner-hero-bottom">
        <span>PARTNERSHIPS THAT MOVE IDEAS FORWARD</span>
        <span>01 — 04</span>
    </div>
</section>


<!-- INTRO SECTION -->
<section class="partner-intro reveal-partner">

    <div class="partner-intro-label">
        <span></span>
        THE POWER OF COLLABORATION
    </div>

    <h2>
        Different Strengths.<br>
        <span>One Shared Purpose.</span>
    </h2>

    <p>
        InteractUp brings together students, educational institutions,
        companies, founders and community organisations. Through
        meaningful collaborations, we aim to create opportunities
        for learning, innovation, exposure and real-world execution.
    </p>

</section>


<!-- LIVE ECOSYSTEM STATS -->
<section class="partner-live-stats">

    <div class="partner-live-stats-heading">
        <span>OUR GROWING NETWORK</span>
        <h2>A Connected Ecosystem. <span>Greater Possibilities.</span></h2>
        <p>
            Our growing community brings together people and organisations
            ready to learn, collaborate and create impact.
        </p>
    </div>

    <div class="partner-live-stats-grid">

        <div class="partner-live-stat">
            <span class="partner-live-stat-number">
                <?= number_format($studentCount) ?>+
            </span>
            <span class="partner-live-stat-label">Active Students</span>
        </div>

        <div class="partner-live-stat">
            <span class="partner-live-stat-number">
                <?= number_format($collegeCount) ?>+
            </span>
            <span class="partner-live-stat-label">Colleges</span>
        </div>

        <div class="partner-live-stat">
            <span class="partner-live-stat-number">
                <?= number_format($brandCount) ?>+
            </span>
            <span class="partner-live-stat-label">Brands</span>
        </div>

        <div class="partner-live-stat">
            <span class="partner-live-stat-number">
                <?= number_format($entrepreneurCount) ?>+
            </span>
            <span class="partner-live-stat-label">Entrepreneurs</span>
        </div>

    </div>

</section>


<!-- PARTNERSHIP TYPES -->
<section class="partner-types-section" id="partner-types">

    <div class="partner-section-heading reveal-partner">
        <span>FIND YOUR PARTNERSHIP PATH</span>

        <h2>
            Let's Build Something<br>
            <span>Meaningful Together.</span>
        </h2>

        <p>
            Whether you represent an institution, organisation,
            business or growing idea, there is room to collaborate.
        </p>
    </div>


    <div class="partner-types-grid">

        <!-- COLLEGE -->
        <article class="partner-type-card reveal-partner">

            <div class="partner-type-image">
                <img src="assets/images/partner-college.jpg"
                     alt="College students collaborating">

                <span>01 / EDUCATION</span>
            </div>

            <div class="partner-type-content">
                <span class="partner-type-tag">FOR INSTITUTIONS</span>

                <h3>College & University Partners</h3>

                <p>
                    Bring student development, leadership activities
                    and industry exposure closer to your campus.
                </p>

                <ul>
                    <li>Official InteractUp Campus Chapters</li>
                    <li>Student competitions and workshops</li>
                    <li>Live projects and research collaboration</li>
                    <li>Internship and career pathways</li>
                    <li>National and international exposure</li>
                </ul>

                <a href="#partner-form"
                   class="partner-card-link"
                   data-partner="College / University">
                    Partner With Us <span>→</span>
                </a>
            </div>

        </article>


        <!-- CORPORATE -->
        <article class="partner-type-card reveal-partner">

            <div class="partner-type-image">
                <img src="assets/images/partner-corporate.jpg"
                     alt="Corporate professionals in a meeting">

                <span>02 / INDUSTRY</span>
            </div>

            <div class="partner-type-content">
                <span class="partner-type-tag">FOR BRANDS & BUSINESSES</span>

                <h3>Brand & Corporate Partners</h3>

                <p>
                    Connect your organisation with young audiences
                    through structured engagement and collaborative
                    initiatives.
                </p>

                <ul>
                    <li>Campus and youth brand activations</li>
                    <li>Market research and youth insights</li>
                    <li>Live industry projects and audits</li>
                    <li>Event and competition collaborations</li>
                    <li>Corporate outreach initiatives</li>
                </ul>

                <a href="#partner-form"
                   class="partner-card-link"
                   data-partner="Brand / Corporate">
                    Partner With Us <span>→</span>
                </a>
            </div>

        </article>


        <!-- STARTUP -->
        <article class="partner-type-card reveal-partner">

            <div class="partner-type-image">
                <img src="assets/images/partner-startup.jpg"
                     alt="Startup founders brainstorming">

                <span>03 / INNOVATION</span>
            </div>

            <div class="partner-type-content">
                <span class="partner-type-tag">FOR FOUNDERS & BUILDERS</span>

                <h3>Startup & Entrepreneur Partners</h3>

                <p>
                    Bring ambitious ideas and emerging talent together
                    to explore innovation, entrepreneurship and
                    collaborative execution.
                </p>

                <ul>
                    <li>Startup idea collaboration</li>
                    <li>Co-creation and innovation projects</li>
                    <li>Mentorship and knowledge sharing</li>
                    <li>Pitching and networking opportunities</li>
                    <li>Student talent collaboration</li>
                </ul>

                <a href="#partner-form"
                   class="partner-card-link"
                   data-partner="Startup / Entrepreneur">
                    Partner With Us <span>→</span>
                </a>
            </div>

        </article>


        <!-- NGO -->
        <article class="partner-type-card reveal-partner">

            <div class="partner-type-image">
                <img src="assets/images/partner-community.jpg"
                     alt="Volunteers working together">

                <span>04 / COMMUNITY</span>
            </div>

            <div class="partner-type-content">
                <span class="partner-type-tag">FOR SOCIAL ORGANISATIONS</span>

                <h3>NGO & Community Partners</h3>

                <p>
                    Collaborate on initiatives that encourage
                    volunteering, social awareness, education
                    and community participation.
                </p>

                <ul>
                    <li>Community outreach programmes</li>
                    <li>Student volunteering initiatives</li>
                    <li>Social awareness campaigns</li>
                    <li>Educational support activities</li>
                    <li>Collaborative impact events</li>
                </ul>

                <a href="#partner-form"
                   class="partner-card-link"
                   data-partner="NGO / Community">
                    Partner With Us <span>→</span>
                </a>
            </div>

        </article>

    </div>

</section>


<!-- WHY PARTNER -->
<section class="partner-benefits-section">

    <div class="partner-benefits-image reveal-partner">
        <img src="assets/images/partner-benefits.jpg"
             alt="Young people and professionals collaborating">

        <div class="partner-image-caption">
            <span>SHARED VISION</span>
            <h3>Better Together.</h3>
        </div>
    </div>

    <div class="partner-benefits-content reveal-partner">

        <span class="partner-section-label">
            WHY COLLABORATE WITH INTERACTUP?
        </span>

        <h2>
            More Than a Partnership.<br>
            <span>A Shared Journey.</span>
        </h2>

        <p>
            We believe strong collaborations are built on shared
            goals, transparent communication and meaningful
            contributions.
        </p>

        <div class="partner-benefit-item">
            <span>01</span>
            <div>
                <h3>Connect With Emerging Talent</h3>
                <p>Engage with students, young professionals and future builders.</p>
            </div>
        </div>

        <div class="partner-benefit-item">
            <span>02</span>
            <div>
                <h3>Create Real-World Experiences</h3>
                <p>Explore projects, activities and initiatives beyond traditional learning.</p>
            </div>
        </div>

        <div class="partner-benefit-item">
            <span>03</span>
            <div>
                <h3>Expand Your Reach</h3>
                <p>Explore opportunities to connect with communities and institutions.</p>
            </div>
        </div>

        <div class="partner-benefit-item">
            <span>04</span>
            <div>
                <h3>Build Long-Term Collaboration</h3>
                <p>Develop partnerships around shared interests and goals.</p>
            </div>
        </div>

    </div>

</section>


<!-- HOW IT WORKS -->
<section class="partner-process-section">

    <div class="partner-section-heading reveal-partner">
        <span>HOW WE WORK TOGETHER</span>

        <h2>
            From First Conversation<br>
            to <span>Shared Action.</span>
        </h2>

        <p>
            A simple and transparent process to explore
            the right collaboration.
        </p>
    </div>

    <div class="partner-process-grid">

        <div class="partner-process-card reveal-partner">
            <span>01</span>
            <h3>Share Your Interest</h3>
            <p>Tell us about your organisation and the kind of collaboration you have in mind.</p>
        </div>

        <div class="partner-process-card reveal-partner">
            <span>02</span>
            <h3>Let's Connect</h3>
            <p>Our team can review your inquiry and connect to understand your objectives.</p>
        </div>

        <div class="partner-process-card reveal-partner">
            <span>03</span>
            <h3>Explore Possibilities</h3>
            <p>Discuss suitable ideas, expectations, responsibilities and collaboration scope.</p>
        </div>

        <div class="partner-process-card reveal-partner">
            <span>04</span>
            <h3>Build Together</h3>
            <p>Move forward with mutually agreed plans and meaningful initiatives.</p>
        </div>

    </div>

</section>


<!-- PARTNER INQUIRY FORM -->
<section class="partner-form-section" id="partner-form">

    <div class="partner-form-container">

        <div class="partner-form-info reveal-partner">

            <span class="partner-section-label">
                LET'S START A CONVERSATION
            </span>

            <h2>
                Your Next<br>
                <span>Partnership Starts Here.</span>
            </h2>

            <p>
                Have an idea, an initiative or a collaboration
                opportunity? Tell us a little about it. We would
                love to explore how we can work together.
            </p>

            <div class="partner-contact-detail">
                <span>01</span>
                <div>
                    <h3>Tell Us About You</h3>
                    <p>Share your organisation and contact details.</p>
                </div>
            </div>

            <div class="partner-contact-detail">
                <span>02</span>
                <div>
                    <h3>Share Your Vision</h3>
                    <p>Explain what kind of partnership you are looking for.</p>
                </div>
            </div>

            <div class="partner-contact-detail">
                <span>03</span>
                <div>
                    <h3>Let's Explore Together</h3>
                    <p>Our team can review your inquiry and follow up.</p>
                </div>
            </div>

            <div class="partner-form-note">
                Every inquiry is an opportunity to start a meaningful conversation.
            </div>

        </div>


        <div class="partner-form-card reveal-partner">

            <div class="partner-form-heading">
                <span>PARTNERSHIP INQUIRY</span>
                <h3>Tell Us About Your Collaboration</h3>
                <p>Fields marked with * are required.</p>
            </div>

            <?php if ($successMessage !== ""): ?>
                <div class="partner-alert partner-success">
                    <?= partnerEscape($successMessage) ?>
                </div>
            <?php endif; ?>

            <?php if ($errorMessage !== ""): ?>
                <div class="partner-alert partner-error">
                    <?= partnerEscape($errorMessage) ?>
                </div>
            <?php endif; ?>

            <form method="POST"
                  action="partners.php#partner-form"
                  id="partnerInquiryForm"
                  class="partner-inquiry-form">

                <input type="hidden"
                       name="csrf_token"
                       value="<?= partnerEscape($csrfToken) ?>">

                <div class="partner-form-row">

                    <div class="partner-field">
                        <label for="partner_name">Your Name *</label>

                        <input type="text"
                               id="partner_name"
                               name="partner_name"
                               placeholder="Enter your full name"
                               maxlength="100"
                               value="<?= partnerEscape($partnerName) ?>"
                               required>
                    </div>

                    <div class="partner-field">
                        <label for="organization">Organisation Name *</label>

                        <input type="text"
                               id="organization"
                               name="organization"
                               placeholder="Company / Institution name"
                               maxlength="150"
                               value="<?= partnerEscape($organization) ?>"
                               required>
                    </div>

                </div>


                <div class="partner-form-row">

                    <div class="partner-field">
                        <label for="email">Email Address *</label>

                        <input type="email"
                               id="email"
                               name="email"
                               placeholder="you@example.com"
                               maxlength="150"
                               value="<?= partnerEscape($email) ?>"
                               required>
                    </div>

                    <div class="partner-field">
                        <label for="phone">Phone Number *</label>

                        <input type="tel"
                               id="phone"
                               name="phone"
                               placeholder="Enter contact number"
                               maxlength="20"
                               value="<?= partnerEscape($phone) ?>"
                               required>
                    </div>

                </div>


                <div class="partner-field">
                    <label for="website">Website / LinkedIn (Optional)</label>

                    <input type="url"
                           id="website"
                           name="website"
                           placeholder="https://yourorganisation.com"
                           maxlength="255"
                           value="<?= partnerEscape($website) ?>">
                </div>


                <div class="partner-field">
                    <label for="partner_type">Partnership Category *</label>

                    <select name="partner_type"
                            id="partner_type"
                            required>

                        <option value="">Select partnership category</option>

                        <?php foreach ($partnerOptions as $option): ?>
                            <option value="<?= partnerEscape($option) ?>"
                                <?= $partnerType === $option ? "selected" : "" ?>>
                                <?= partnerEscape($option) ?>
                            </option>
                        <?php endforeach; ?>

                    </select>
                </div>


                <div class="partner-field">
                    <label for="interest">Area of Collaboration *</label>

                    <select name="interest"
                            id="interest"
                            required>

                        <option value="">Choose your area of interest</option>

                        <?php foreach ($interestOptions as $option): ?>
                            <option value="<?= partnerEscape($option) ?>"
                                <?= $interest === $option ? "selected" : "" ?>>
                                <?= partnerEscape($option) ?>
                            </option>
                        <?php endforeach; ?>

                    </select>
                </div>


                <div class="partner-field">
                    <label for="message">Tell Us About Your Idea *</label>

                    <textarea name="message"
                              id="message"
                              rows="5"
                              maxlength="2000"
                              placeholder="Describe your organisation and the collaboration you have in mind..."
                              required><?= partnerEscape($message) ?></textarea>
                </div>


                <button type="submit"
                        class="partner-submit-btn"
                        id="partnerSubmitBtn">

                    Submit Partnership Inquiry
                    <span>→</span>

                </button>

                <p class="partner-form-privacy">
                    By submitting this form, you agree to be contacted
                    regarding your partnership inquiry.
                </p>

            </form>

        </div>

    </div>

</section>


<!-- FAQ -->
<section class="partner-faq-section">

    <div class="partner-section-heading reveal-partner">
        <span>GOOD TO KNOW</span>

        <h2>
            Partnership <span>FAQs.</span>
        </h2>

        <p>
            A few helpful answers before we begin working together.
        </p>
    </div>


    <div class="partner-faq-list">

        <details class="partner-faq-item reveal-partner">
            <summary>
                Who can become an InteractUp partner?
                <span>+</span>
            </summary>

            <p>
                Educational institutions, companies, brands, startups,
                entrepreneurs, NGOs and community organisations can
                submit a partnership inquiry.
            </p>
        </details>


        <details class="partner-faq-item reveal-partner">
            <summary>
                What types of collaborations are possible?
                <span>+</span>
            </summary>

            <p>
                Possible areas include campus chapters, events,
                competitions, internships, brand activations,
                market research, live projects and community initiatives.
                The final scope depends on mutual discussion and agreement.
            </p>
        </details>


        <details class="partner-faq-item reveal-partner">
            <summary>
                Is there a fixed partnership fee?
                <span>+</span>
            </summary>

            <p>
                Partnership requirements and any associated costs
                depend on the nature and scope of each collaboration.
                These can be discussed during the initial conversation.
            </p>
        </details>


        <details class="partner-faq-item reveal-partner">
            <summary>
                How do I get started?
                <span>+</span>
            </summary>

            <p>
                Complete the partnership inquiry form on this page.
                Share your organisation details and collaboration idea.
                The team can then review your inquiry and follow up.
            </p>
        </details>


        <details class="partner-faq-item reveal-partner">
            <summary>
                Can we propose a customised collaboration?
                <span>+</span>
            </summary>

            <p>
                Yes. You can describe your specific idea in the inquiry
                form. Custom collaborations can be explored based on
                shared objectives, available resources and feasibility.
            </p>
        </details>

    </div>

</section>


<!-- FINAL CTA -->
<section class="partner-final-cta">

    <div class="partner-final-content reveal-partner">

        <span>LET'S MAKE IT HAPPEN</span>

        <h2>
            Great Things Happen<br>
            When We <span>Work Together.</span>
        </h2>

        <p>
            Bring your vision, experience and ideas.
            Let's explore what we can create together.
        </p>

        <a href="#partner-form" class="partner-primary-btn">
            Start a Partnership <span>→</span>
        </a>

    </div>

</section>

</main>


<script>
document.addEventListener("DOMContentLoaded", function () {

    // SELECT PARTNERSHIP CATEGORY FROM CARDS
    const partnerLinks = document.querySelectorAll(".partner-card-link");
    const partnerSelect = document.getElementById("partner_type");

    partnerLinks.forEach(function (link) {

        link.addEventListener("click", function () {

            const selectedPartner = link.getAttribute("data-partner");

            if (partnerSelect) {
                partnerSelect.value = selectedPartner;
            }

        });

    });


    // FORM SUBMIT BUTTON
    const partnerForm = document.getElementById("partnerInquiryForm");
    const submitButton = document.getElementById("partnerSubmitBtn");

    if (partnerForm && submitButton) {

        partnerForm.addEventListener("submit", function () {

            if (partnerForm.checkValidity()) {
                submitButton.disabled = true;
                submitButton.innerHTML = "Submitting Inquiry...";
            }

        });

    }


    // SCROLL REVEAL
    const revealElements = document.querySelectorAll(".reveal-partner");

    if ("IntersectionObserver" in window) {

        const observer = new IntersectionObserver(function (entries) {

            entries.forEach(function (entry) {

                if (entry.isIntersecting) {
                    entry.target.classList.add("show-partner");
                    observer.unobserve(entry.target);
                }

            });

        }, {
            threshold: 0.12
        });

        revealElements.forEach(function (element) {
            observer.observe(element);
        });

    } else {

        revealElements.forEach(function (element) {
            element.classList.add("show-partner");
        });

    }

});
</script>

<?php include 'includes/footer.php'; ?>

</body>
</html>
