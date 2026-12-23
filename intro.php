
<?php
session_start();

if (!empty($_SESSION['interactup_intro_seen'])) {
    header("Location: index.php");
    exit;
}

$_SESSION['interactup_intro_seen'] = true;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#17152B">
    <title>InteractUp | Welcome</title>
    <link rel="stylesheet" href="css/intro.css">
</head>
<body>

<div class="intro-screen" id="introScreen">

    <div class="intro-grid"></div>
    <div class="intro-glow glow-one"></div>
    <div class="intro-glow glow-two"></div>

    <div class="particles">
        <span></span><span></span><span></span>
        <span></span><span></span><span></span>
        <span></span><span></span><span></span>
        <span></span><span></span><span></span>
        <span></span><span></span><span></span>
    </div>

    <main class="intro-content">

        <div class="intro-eyebrow">
            <span></span>
            WELCOME TO A NEW GENERATION
            <span></span>
        </div>

        <div class="intro-logo">
            <span class="logo-main">INTERACT</span><span class="logo-accent">UP</span>
            <div class="logo-line"></div>
        </div>

        <div class="intro-heading">
            <h1>Connecting Young Minds.</h1>
            <h2>Creating Bigger Possibilities.</h2>
        </div>

        <p class="intro-description">
            Where ambition meets opportunity, ideas become action,
            and young minds come together to shape the future.
        </p>

        <div class="intro-words">
            <span>LEARN</span>
            <i></i>
            <span>CONNECT</span>
            <i></i>
            <span>COLLABORATE</span>
            <i></i>
            <span>GROW</span>
        </div>

        <div class="intro-bottom">
            <span class="bottom-line"></span>
            YOUR JOURNEY STARTS HERE
            <span class="bottom-line"></span>
        </div>

    </main>

    <div class="intro-loader">
        <span></span>
    </div>

</div>

<script>
window.addEventListener("load", function () {

    setTimeout(function () {

        document.getElementById("introScreen").classList.add("intro-exit");

        setTimeout(function () {
            window.location.replace("index.php");
        }, 900);

    }, 4800);

});
</script>

</body>
</html>
