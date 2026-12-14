
<?php
session_start();

require_once '../config/db.php';

// Already logged in admin
if (isset($_SESSION['admin_id'])) {
    header("Location: dashboard.php");
    exit;
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = "Please enter your email and password.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } else {

        $stmt = $conn->prepare(
            "SELECT id, full_name, email, password, role, status
             FROM admins
             WHERE email = ?
             LIMIT 1"
        );

        $stmt->bind_param("s", $email);
        $stmt->execute();

        $result = $stmt->get_result();
        $admin = $result->fetch_assoc();

        if (
            $admin &&
            $admin['status'] === 'Active' &&
            password_verify($password, $admin['password'])
        ) {

            session_regenerate_id(true);

            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['admin_name'] = $admin['full_name'];
            $_SESSION['admin_email'] = $admin['email'];
            $_SESSION['admin_role'] = $admin['role'];

            header("Location: dashboard.php");
            exit;

        } else {
            $error = "Invalid email or password, or your account is inactive.";
        }

        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin Login | InteractUp</title>

    <link rel="stylesheet" href="css/admin-style.css">
</head>

<body class="admin-login-page">

    <div class="login-background-shape shape-one"></div>
    <div class="login-background-shape shape-two"></div>

    <div class="admin-login-wrapper">

        <div class="admin-login-card">

            <div class="login-brand">
                <div class="login-logo">I</div>

                <h1>Interact<span>Up</span></h1>

                <p>ADMINISTRATION PORTAL</p>
            </div>

            <div class="login-heading">
                <h2>Welcome Back!</h2>
                <p>Sign in to manage your ecosystem.</p>
            </div>

            <?php if (!empty($error)): ?>
                <div class="login-error">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="login.php">

                <div class="login-form-group">
                    <label for="email">Email Address</label>

                    <input
                        type="email"
                        id="email"
                        name="email"
                        placeholder="Enter your email"
                        value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                        autocomplete="username"
                        required
                    >
                </div>

                <div class="login-form-group">
                    <label for="password">Password</label>

                    <div class="password-field">
                        <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder="Enter your password"
                            autocomplete="current-password"
                            required
                        >

                        <button
                            type="button"
                            class="password-toggle"
                            id="togglePassword"
                        >
                            Show
                        </button>
                    </div>
                </div>

                <button type="submit" class="admin-login-btn">
                    Sign In to Dashboard
                </button>

            </form>

            <div class="login-footer">
                <span>Secure Admin Access</span>
                <a href="../index.php">Back to Website</a>
            </div>

        </div>

        <p class="login-copyright">
            © <?php echo date("Y"); ?> InteractUp. All rights reserved.
        </p>

    </div>

    <script src="js/admin-script.js"></script>

</body>
</html>
