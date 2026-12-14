
<?php
$currentPage = basename($_SERVER['PHP_SELF']);
?>

<header class="main-header">

    <div class="navbar-container">

        <!-- Logo -->
        <a href="index.php" class="brand-logo">
            <span class="logo-icon">I</span>
            <span>Interact<span class="logo-highlight">Up</span></span>
        </a>

        <!-- Mobile Menu Button -->
        <button class="menu-toggle"
                id="menuToggle"
                aria-label="Toggle navigation"
                aria-expanded="false">

            <i class="fa-solid fa-bars"></i>

        </button>

        <!-- Navigation -->
        <nav class="main-nav" id="mainNav">

            <a href="index.php"
               class="<?php echo $currentPage == 'index.php' ? 'active' : ''; ?>">
                Home
            </a>

            <a href="about.php"
               class="<?php echo $currentPage == 'about.php' ? 'active' : ''; ?>">
                About
            </a>

            <a href="ecosystem.php"
               class="<?php echo $currentPage == 'ecosystem.php' ? 'active' : ''; ?>">
                Ecosystem
            </a>

            <a href="opportunities.php"
               class="<?php echo $currentPage == 'opportunities.php' ? 'active' : ''; ?>">
                Opportunities
            </a>

            <a href="events.php"
               class="<?php echo $currentPage == 'events.php' ? 'active' : ''; ?>">
                Events
            </a>

            <a href="impact.php"
               class="<?php echo $currentPage == 'impact.php' ? 'active' : ''; ?>">
                Our Impact
            </a>

            <a href="contact.php"
               class="<?php echo $currentPage == 'contact.php' ? 'active' : ''; ?>">
                Contact
            </a>

            <a href="join.php" class="nav-cta">
                Join Movement
                <i class="fa-solid fa-arrow-right"></i>
            </a>

        </nav>

    </div>

</header>
