
<?php
$pageTitle = "Join Us | InteractUp";
include "includes/header.php";
?>

<main>

    <!-- JOIN HERO -->
    <section class="join-hero">
        <div class="container">
            <span class="section-label">BE PART OF THE MOVEMENT</span>
            <h1>Your Journey Starts <span>Here.</span></h1>
            <p>
                Connect with opportunities, meet inspiring people,
                and become part of a community that creates real impact.
            </p>
        </div>
    </section>

    <!-- APPLICATION FORM -->
    <section class="join-section">
        <div class="container join-layout">

            <div class="join-content">
                <span class="section-label">LET'S CONNECT</span>

                <h2>Make Your Next Move With InteractUp.</h2>

                <p>
                    Whether you are a student, college representative,
                    entrepreneur, or brand, there is a place for you
                    in the InteractUp ecosystem.
                </p>

                <div class="join-benefit">
                    <h3>Discover Opportunities</h3>
                    <p>Explore programs, events, and experiences.</p>
                </div>

                <div class="join-benefit">
                    <h3>Build Connections</h3>
                    <p>Connect with people who share your ambitions.</p>
                </div>

                <div class="join-benefit">
                    <h3>Create Real Impact</h3>
                    <p>Turn your ideas into meaningful action.</p>
                </div>
            </div>

            <div class="join-form-card">

                <h2>Join InteractUp</h2>
                <p>Fill in your details to get started.</p>

                <form id="interactForm" action="submit_form.php" method="POST">

                    <div class="form-group">
                        <label for="full_name">Full Name *</label>
                        <input
                            type="text"
                            id="full_name"
                            name="full_name"
                            placeholder="Enter your full name"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="email">Email Address *</label>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            placeholder="Enter your email"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="phone">Phone Number *</label>
                        <input
                            type="tel"
                            id="phone"
                            name="phone"
                            placeholder="Enter your phone number"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="role_type">I am a *</label>
                        <select id="role_type" name="role_type" required>
                            <option value="">Select your category</option>
                            <option value="Student">Student</option>
                            <option value="College">College Representative</option>
                            <option value="Brand">Brand</option>
                            <option value="Entrepreneur">Entrepreneur</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="organization">Organization / College</label>
                        <input
                            type="text"
                            id="organization"
                            name="organization"
                            placeholder="Enter organization name"
                        >
                    </div>

                    <div class="form-group">
                        <label for="message">Tell us about yourself</label>
                        <textarea
                            id="message"
                            name="message"
                            rows="4"
                            placeholder="Write something about yourself..."
                        ></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary join-submit">
                        Submit Application
                    </button>

                    <div id="formMessage" role="status" aria-live="polite"></div>

                </form>

            </div>

        </div>
    </section>

</main>

<?php include "includes/footer.php"; ?>
