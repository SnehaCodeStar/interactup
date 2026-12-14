
<?php
$adminName = $_SESSION['admin_name'] ?? 'Administrator';
$adminRole = $_SESSION['admin_role'] ?? 'admin';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>InteractUp Admin</title>
    <link rel="stylesheet" href="css/admin-style.css">
</head>
<body class="admin-dashboard-page">

<div class="admin-layout">

    <?php include __DIR__ . '/sidebar.php'; ?>

    <div class="admin-main">

        <header class="admin-topbar">
            <div class="topbar-left">
                <button type="button" class="sidebar-toggle" id="sidebarToggle" aria-label="Toggle sidebar">
                    <span></span><span></span><span></span>
                </button>

                <div>
                    <span class="topbar-small">INTERACTUP CONTROL CENTER</span>
                    <strong>Administration</strong>
                </div>
            </div>

            <div class="topbar-right">
                <div class="topbar-user-avatar">
                    <?php echo htmlspecialchars(strtoupper(substr($adminName, 0, 1))); ?>
                </div>

                <div class="topbar-user-info">
                    <strong><?php echo htmlspecialchars($adminName); ?></strong>
                    <span><?php echo $adminRole === 'super_admin' ? 'Super Admin' : 'Admin'; ?></span>
                </div>
            </div>
        </header>

        <main class="admin-content">
