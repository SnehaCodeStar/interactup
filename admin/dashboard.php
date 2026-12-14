
<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

require_once '../config/db.php';

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function tableExists($conn, $table) {
    $stmt = $conn->prepare(
        "SELECT COUNT(*) AS total
         FROM information_schema.tables
         WHERE table_schema = DATABASE()
         AND table_name = ?"
    );

    $stmt->bind_param("s", $table);
    $stmt->execute();

    $result = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return (int)$result['total'] > 0;
}

function tableCount($conn, $table) {
    // Only fixed, internally defined table names are passed here.
    if (!in_array($table, ['admins', 'contact_messages', 'partner_inquiries'], true)) {
        return 0;
    }

    if (!tableExists($conn, $table)) {
        return 0;
    }

    $result = $conn->query("SELECT COUNT(*) AS total FROM `$table`");
    return (int)$result->fetch_assoc()['total'];
}

function dailyCounts($conn, $table) {
    $days = [];

    for ($i = 6; $i >= 0; $i--) {
        $date = date('Y-m-d', strtotime("-$i days"));
        $days[$date] = 0;
    }

    if (!in_array($table, ['contact_messages', 'partner_inquiries'], true)) {
        return $days;
    }

    if (!tableExists($conn, $table)) {
        return $days;
    }

    $sql = "SELECT DATE(created_at) AS activity_date, COUNT(*) AS total
            FROM `$table`
            WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
            GROUP BY DATE(created_at)";

    $result = $conn->query($sql);

    if ($result) {
        while ($row = $result->fetch_assoc()) {
            if (isset($days[$row['activity_date']])) {
                $days[$row['activity_date']] = (int)$row['total'];
            }
        }
    }

    return $days;
}

$adminName = $_SESSION['admin_name'] ?? 'Administrator';
$adminRole = $_SESSION['admin_role'] ?? 'admin';

$totalAdmins = tableCount($conn, 'admins');
$totalMessages = tableCount($conn, 'contact_messages');
$totalPartners = tableCount($conn, 'partner_inquiries');
$totalInquiries = $totalMessages + $totalPartners;

$today = date('Y-m-d');

$todayMessages = 0;
$todayPartners = 0;

if (tableExists($conn, 'contact_messages')) {
    $result = $conn->query(
        "SELECT COUNT(*) AS total FROM contact_messages
         WHERE DATE(created_at) = CURDATE()"
    );
    if ($result) {
        $todayMessages = (int)$result->fetch_assoc()['total'];
    }
}

if (tableExists($conn, 'partner_inquiries')) {
    $result = $conn->query(
        "SELECT COUNT(*) AS total FROM partner_inquiries
         WHERE DATE(created_at) = CURDATE()"
    );
    if ($result) {
        $todayPartners = (int)$result->fetch_assoc()['total'];
    }
}

$weeklyMessages = dailyCounts($conn, 'contact_messages');
$weeklyPartners = dailyCounts($conn, 'partner_inquiries');

$weeklyActivity = [];
foreach ($weeklyMessages as $date => $count) {
    $weeklyActivity[$date] = $count + ($weeklyPartners[$date] ?? 0);
}

$maxActivity = max(1, max($weeklyActivity));

$recentPartners = [];
if (tableExists($conn, 'partner_inquiries')) {
    $result = $conn->query(
        "SELECT id, partner_name, organization, email,
                partner_type, status, created_at
         FROM partner_inquiries
         ORDER BY id DESC
         LIMIT 5"
    );

    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $recentPartners[] = $row;
        }
    }
}

$recentMessages = [];
if (tableExists($conn, 'contact_messages')) {
    $result = $conn->query(
        "SELECT id, name, email, subject, created_at
         FROM contact_messages
         ORDER BY id DESC
         LIMIT 5"
    );

    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $recentMessages[] = $row;
        }
    }
}

include 'includes/header.php';
?>

<div class="dashboard-welcome">
    <div>
        <span class="dashboard-eyebrow">OVERVIEW</span>
        <h1>Dashboard</h1>
        <p>Welcome back, <?php echo e($adminName); ?>. Here's what's happening with InteractUp.</p>
    </div>

    <div class="dashboard-date">
        <span class="date-label">TODAY</span>
        <strong><?php echo date('d M Y'); ?></strong>
    </div>
</div>

<!-- STAT CARDS -->
<div class="dashboard-stats">

    <div class="stat-card stat-purple">
        <div class="stat-top">
            <div class="stat-icon"><i class="dash-symbol">A</i></div>
            <span class="stat-caption">ADMINISTRATION</span>
        </div>
        <h2><?php echo number_format($totalAdmins); ?></h2>
        <p>Total Admin Accounts</p>
        <div class="stat-bottom">Authorized administrators</div>
    </div>

    <div class="stat-card stat-blue">
        <div class="stat-top">
            <div class="stat-icon"><i class="dash-symbol">M</i></div>
            <span class="stat-caption">COMMUNICATION</span>
        </div>
        <h2><?php echo number_format($totalMessages); ?></h2>
        <p>Contact Messages</p>
        <div class="stat-bottom"><?php echo number_format($todayMessages); ?> received today</div>
    </div>

    <div class="stat-card stat-green">
        <div class="stat-top">
            <div class="stat-icon"><i class="dash-symbol">P</i></div>
            <span class="stat-caption">PARTNERSHIPS</span>
        </div>
        <h2><?php echo number_format($totalPartners); ?></h2>
        <p>Partner Inquiries</p>
        <div class="stat-bottom"><?php echo number_format($todayPartners); ?> received today</div>
    </div>

    <div class="stat-card stat-orange">
        <div class="stat-top">
            <div class="stat-icon"><i class="dash-symbol">T</i></div>
            <span class="stat-caption">TOTAL ACTIVITY</span>
        </div>
        <h2><?php echo number_format($totalInquiries); ?></h2>
        <p>Total Inquiries</p>
        <div class="stat-bottom">Messages + partnership requests</div>
    </div>

</div>

<!-- ACTIVITY + QUICK INFO -->
<div class="dashboard-main-grid">

    <section class="dashboard-panel activity-panel">
        <div class="panel-heading">
            <div>
                <span class="panel-eyebrow">WEBSITE ACTIVITY</span>
                <h3>Last 7 Days</h3>
            </div>
            <span class="live-indicator">Database data</span>
        </div>

        <div class="activity-chart">
            <?php foreach ($weeklyActivity as $date => $count): ?>
                <?php
                    $barHeight = $count > 0
                        ? max(8, ($count / $maxActivity) * 150)
                        : 4;
                ?>
                <div class="chart-column">
                    <div class="chart-value">
                        <?php echo $count > 0 ? number_format($count) : ''; ?>
                    </div>

                    <div class="chart-bar-area">
                        <div
                            class="chart-bar"
                            style="height: <?php echo $barHeight; ?>px;"
                            title="<?php echo e(date('d M', strtotime($date))); ?>: <?php echo $count; ?> inquiries"
                        ></div>
                    </div>

                    <span class="chart-day">
                        <?php echo date('D', strtotime($date)); ?>
                    </span>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="chart-legend">
            <span class="legend-dot"></span>
            <span>Contact messages + partner inquiries</span>
        </div>
    </section>

    <section class="dashboard-panel admin-profile-panel">
        <div class="panel-heading">
            <div>
                <span class="panel-eyebrow">YOUR ACCOUNT</span>
                <h3>Administrator</h3>
            </div>
            <span class="profile-shield">Secure</span>
        </div>

        <div class="profile-avatar">
            <?php echo e(strtoupper(substr($adminName, 0, 1))); ?>
        </div>

        <h3 class="profile-name"><?php echo e($adminName); ?></h3>
        <p class="profile-role">
            <?php echo $adminRole === 'super_admin' ? 'Super Administrator' : 'Administrator'; ?>
        </p>

        <div class="profile-detail">
            <span>Access Level</span>
            <strong><?php echo e(ucwords(str_replace('_', ' ', $adminRole))); ?></strong>
        </div>

        <div class="profile-detail">
            <span>Account Status</span>
            <strong class="active-status">Active</strong>
        </div>
    </section>

</div>

<!-- RECENT INQUIRIES -->
<div class="dashboard-section-heading">
    <div>
        <span class="panel-eyebrow">LATEST UPDATES</span>
        <h2>Recent Inquiries</h2>
    </div>
    <span class="section-subtitle">Latest records from your website forms</span>
</div>

<div class="dashboard-lower-grid">

    <section class="dashboard-panel">
        <div class="panel-heading">
            <div>
                <h3>Partner Inquiries</h3>
                <p>Latest partnership requests</p>
            </div>
            <span class="count-pill"><?php echo count($recentPartners); ?></span>
        </div>

        <?php if (count($recentPartners) > 0): ?>

            <div class="recent-list">
                <?php foreach ($recentPartners as $partner): ?>
                    <div class="recent-item">
                        <div class="recent-avatar">
                            <?php echo e(strtoupper(substr($partner['partner_name'], 0, 1))); ?>
                        </div>

                        <div class="recent-info">
                            <strong><?php echo e($partner['partner_name']); ?></strong>
                            <span><?php echo e($partner['organization']); ?></span>
                            <small><?php echo e($partner['partner_type']); ?></small>
                        </div>

                        <div class="recent-meta">
                            <span class="inquiry-status">
                                <?php echo e($partner['status']); ?>
                            </span>
                            <small><?php echo date('d M', strtotime($partner['created_at'])); ?></small>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

        <?php else: ?>

            <div class="empty-state">
                <div class="empty-state-icon">P</div>
                <strong>No partner inquiries yet</strong>
                <p>New partnership requests will appear here.</p>
            </div>

        <?php endif; ?>
    </section>

    <section class="dashboard-panel">
        <div class="panel-heading">
            <div>
                <h3>Contact Messages</h3>
                <p>Latest website messages</p>
            </div>
            <span class="count-pill"><?php echo count($recentMessages); ?></span>
        </div>

        <?php if (count($recentMessages) > 0): ?>

            <div class="recent-list">
                <?php foreach ($recentMessages as $message): ?>
                    <div class="recent-item">
                        <div class="recent-avatar message-avatar">
                            <?php echo e(strtoupper(substr($message['name'], 0, 1))); ?>
                        </div>

                        <div class="recent-info">
                            <strong><?php echo e($message['name']); ?></strong>
                            <span><?php echo e($message['email']); ?></span>
                            <small><?php echo e($message['subject']); ?></small>
                        </div>

                        <div class="recent-meta">
                            <small><?php echo date('d M', strtotime($message['created_at'])); ?></small>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

        <?php else: ?>

            <div class="empty-state">
                <div class="empty-state-icon">M</div>
                <strong>No messages yet</strong>
                <p>Messages submitted through Contact will appear here.</p>
            </div>

        <?php endif; ?>
    </section>

</div>

<div class="dashboard-footer-note">
    <span class="footer-note-dot"></span>
    Dashboard information is loaded from your InteractUp database when this page opens.
</div>

<?php include 'includes/footer.php'; ?>
