
<?php
require_once 'config/db.php';

$success = "";
$error = "";

$name = "";
$email = "";
$subject = "";
$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $name = trim($_POST["name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $subject = trim($_POST["subject"] ?? "");
    $message = trim($_POST["message"] ?? "");

    if ($name === "" || $email === "" || $subject === "" || $message === "") {

        $error = "Please fill in all fields.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $error = "Please enter a valid email address.";

    } else {

        $stmt = $conn->prepare(
            "INSERT INTO contact_messages (name, email, subject, message)
             VALUES (?, ?, ?, ?)"
        );

        if ($stmt) {

            $stmt->bind_param("ssss", $name, $email, $subject, $message);

            if ($stmt->execute()) {

                $success = "Thank you! Your message has been submitted successfully.";

                $name = "";
                $email = "";
                $subject = "";
                $message = "";

            } else {

                $error = "Something went wrong. Please try again.";

            }

            $stmt->close();

        } else {

            $error = "Unable to process your request right now.";

        }
    }
}

include 'includes/header.php';
?>

<!-- CONTACT HERO -->
<section class="contact-hero">

    <div class="contact-hero-content">

        <span class="contact-tag">
            WE WOULD LOVE TO HEAR FROM YOU
        </span>

        <h1>Let's Start a<br>Conversation.</h1>

        <p>
            Have a question, an idea or a collaboration in mind?
            Reach out to us. We would love to connect with you.
        </p>

        <a href="#contact-form-section" class="contact-btn">
            Get In Touch
        </a>

    </div>

</section>


<!-- CONTACT INTRODUCTION -->
<section class="contact-intro">

    <span class="contact-section-tag">
        CONTACT INTERACTUP
    </span>

    <h2>Every Great Connection Starts With a Hello.</h2>

    <p>
        Whether you are a student, entrepreneur, college or brand,
        we are here to listen, collaborate and explore possibilities.
    </p>

</section>


<!-- CONTACT MAIN -->
<section class="contact-main" id="contact-form-section">

    <!-- CONTACT INFORMATION -->
    <div class="contact-info">

        <span class="contact-section-tag">
            LET'S CONNECT
        </span>

        <h2>How Can We Help You?</h2>

        <p>
            Send us your message using the form. Share your questions,
            suggestions or partnership ideas with our team.
        </p>

        <div class="contact-info-item">

            <div class="contact-info-number">01</div>

            <div>
                <h3>General Enquiries</h3>
                <p>Questions about InteractUp and our ecosystem.</p>
            </div>

        </div>

        <div class="contact-info-item">

            <div class="contact-info-number">02</div>

            <div>
                <h3>Partnerships</h3>
                <p>Interested in collaborating with our community?</p>
            </div>

        </div>

        <div class="contact-info-item">

            <div class="contact-info-number">03</div>

            <div>
                <h3>Opportunities</h3>
                <p>Want to share an opportunity or get involved?</p>
            </div>

        </div>

    </div>


    <!-- CONTACT FORM -->
    <div class="contact-form-box">

        <h2>Send Us a Message</h2>

        <p>Fill in the details below and we will receive your message.</p>


        <!-- SUCCESS MESSAGE -->
        <?php if ($success !== ""): ?>

            <div class="contact-success">
                <?php echo htmlspecialchars($success); ?>
            </div>

        <?php endif; ?>


        <!-- ERROR MESSAGE -->
        <?php if ($error !== ""): ?>

            <div class="contact-error">
                <?php echo htmlspecialchars($error); ?>
            </div>

        <?php endif; ?>


        <form
            method="POST"
            action="contact.php#contact-form-section"
            class="contact-form"
            id="contactForm"
        >

            <!-- NAME -->
            <div class="contact-form-group">

                <label for="name">Full Name</label>

                <input
                    type="text"
                    id="name"
                    name="name"
                    placeholder="Enter your full name"
                    maxlength="100"
                    value="<?php echo htmlspecialchars($name); ?>"
                    required
                >

            </div>


            <!-- EMAIL -->
            <div class="contact-form-group">

                <label for="email">Email Address</label>

                <input
                    type="email"
                    id="email"
                    name="email"
                    placeholder="Enter your email"
                    maxlength="150"
                    value="<?php echo htmlspecialchars($email); ?>"
                    required
                >

            </div>


            <!-- SUBJECT -->
            <div class="contact-form-group">

                <label for="subject">Subject</label>

                <input
                    type="text"
                    id="subject"
                    name="subject"
                    placeholder="What is your message about?"
                    maxlength="200"
                    value="<?php echo htmlspecialchars($subject); ?>"
                    required
                >

            </div>


            <!-- MESSAGE -->
            <div class="contact-form-group">

                <label for="message">Your Message</label>

                <textarea
                    id="message"
                    name="message"
                    rows="5"
                    placeholder="Write your message here..."
                    required
                ><?php echo htmlspecialchars($message); ?></textarea>

            </div>


            <!-- SUBMIT BUTTON -->
            <button
                type="submit"
                class="contact-submit-btn"
                id="contactSubmitBtn"
            >
                Submit Message
            </button>

        </form>

    </div>

</section>


<!-- CONTACT CTA -->
<section class="contact-bottom">

    <span>LET'S BUILD SOMETHING MEANINGFUL</span>

    <h2>Have an Idea? We'd Love to Hear It.</h2>

    <p>
        Your next connection could lead to something extraordinary.
        Let's make it happen together.
    </p>

    <a href="ecosystem.php" class="contact-btn">
        Explore Our Ecosystem
    </a>

</section>


<?php include 'includes/footer.php'; ?>


<!-- CONTACT PAGE JAVASCRIPT -->
<script>

document.addEventListener("DOMContentLoaded", function () {

    const contactForm = document.getElementById("contactForm");

    if (!contactForm) return;

    const submitBtn = document.getElementById("contactSubmitBtn");

    contactForm.addEventListener("submit", function (event) {

        const name = document.getElementById("name").value.trim();

        const email = document.getElementById("email").value.trim();

        const subject = document.getElementById("subject").value.trim();

        const message = document.getElementById("message").value.trim();

        const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;


        if (!name || !email || !subject || !message) {

            event.preventDefault();

            alert("Please fill in all fields.");

            return;

        }


        if (!emailPattern.test(email)) {

            event.preventDefault();

            alert("Please enter a valid email address.");

            document.getElementById("email").focus();

            return;

        }


        submitBtn.disabled = true;

        submitBtn.textContent = "Sending...";

    });

});

</script>
