
<?php
session_start();
require_once '../config/db.php';

// Authentication
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

$adminId = (int)$_SESSION['admin_id'];

$check = $conn->prepare("SELECT id, status FROM admins WHERE id = ?");
$check->bind_param("i", $adminId);
$check->execute();
$currentAdmin = $check->get_result()->fetch_assoc();

if (!$currentAdmin || $currentAdmin['status'] !== 'Active') {
    session_destroy();
    header("Location: login.php");
    exit;
}

// CSRF protection
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$csrf = $_SESSION['csrf_token'];
$allowedStatuses = ['Active', 'Inactive', 'Blocked'];

// Flash messages
$success = $_SESSION['users_success'] ?? '';
$error = $_SESSION['users_error'] ?? '';

unset($_SESSION['users_success'], $_SESSION['users_error']);

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($csrf, $_POST['csrf_token'])
    ) {
        $_SESSION['users_error'] = "Invalid request. Please try again.";
    } else {

        $userId = (int)($_POST['user_id'] ?? 0);

        if (isset($_POST['update_status'])) {

            $newStatus = $_POST['status'] ?? '';

            if ($userId <= 0 || !in_array($newStatus, $allowedStatuses, true)) {
                $_SESSION['users_error'] = "Invalid user or status.";
            } else {
                $update = $conn->prepare(
                    "UPDATE users SET status = ? WHERE id = ?"
                );
                $update->bind_param("si", $newStatus, $userId);

                if ($update->execute() && $update->affected_rows >= 0) {
                    $_SESSION['users_success'] = "User status updated successfully.";
                } else {
                    $_SESSION['users_error'] = "Unable to update user status.";
                }

                $update->close();
            }
        }

        if (isset($_POST['delete_user'])) {

            if ($userId <= 0) {
                $_SESSION['users_error'] = "Invalid user selected.";
            } else {
                $delete = $conn->prepare("DELETE FROM users WHERE id = ?");
                $delete->bind_param("i", $userId);

                if ($delete->execute() && $delete->affected_rows > 0) {
                    $_SESSION['users_success'] = "User deleted successfully.";
                } else {
                    $_SESSION['users_error'] = "User could not be deleted.";
                }

                $delete->close();
            }
        }
    }

    $redirectSearch = trim($_POST['current_search'] ?? '');
    $redirectUrl = 'users.php';

    if ($redirectSearch !== '') {
        $redirectUrl .= '?search=' . urlencode($redirectSearch);
    }

    header("Location: " . $redirectUrl);
    exit;
}

// Search
$search = trim($_GET['search'] ?? '');

if ($search !== '') {
    $term = '%' . $search . '%';

    $stmt = $conn->prepare("
        SELECT id, full_name, email, phone, user_type, status, created_at
        FROM users
        WHERE full_name LIKE ?
           OR email LIKE ?
           OR phone LIKE ?
           OR user_type LIKE ?
        ORDER BY created_at DESC
    ");

    $stmt->bind_param("ssss", $term, $term, $term, $term);
} else {
    $stmt = $conn->prepare("
        SELECT id, full_name, email, phone, user_type, status, created_at
        FROM users
        ORDER BY created_at DESC
    ");
}

$stmt->execute();
$users = $stmt->get_result();

// Statistics
$totalUsers = (int)$conn->query(
    "SELECT COUNT(*) AS total FROM users"
)->fetch_assoc()['total'];

$activeUsers = (int)$conn->query(
    "SELECT COUNT(*) AS total FROM users WHERE status = 'Active'"
)->fetch_assoc()['total'];

$inactiveUsers = (int)$conn->query(
    "SELECT COUNT(*) AS total FROM users WHERE status = 'Inactive'"
)->fetch_assoc()['total'];

$blockedUsers = (int)$conn->query(
    "SELECT COUNT(*) AS total FROM users WHERE status = 'Blocked'"
)->fetch_assoc()['total'];

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function userStatusClass($status) {
    $classes = [
        'Active' => 'user-status-active',
        'Inactive' => 'user-status-inactive',
        'Blocked' => 'user-status-blocked'
    ];

    return $classes[$status] ?? 'user-status-inactive';
}

include 'includes/header.php';
?>

<div class="admin-page-header">
    <div>
        <span class="admin-page-eyebrow">USER MANAGEMENT</span>
        <h1>Users</h1>
        <p>Manage registered members of the InteractUp community.</p>
    </div>
</div>

<?php if ($success): ?>
    <div class="admin-alert admin-alert-success"><?= e($success) ?></div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="admin-alert admin-alert-error"><?= e($error) ?></div>
<?php endif; ?>

<!-- User Statistics -->
<div class="users-stats-grid">

    <div class="users-stat-card">
        <span>Total Users</span>
        <h2><?= $totalUsers ?></h2>
        <small>All registered members</small>
    </div>

    <div class="users-stat-card">
        <span>Active Users</span>
        <h2><?= $activeUsers ?></h2>
        <small>Accounts currently active</small>
    </div>

    <div class="users-stat-card">
        <span>Inactive Users</span>
        <h2><?= $inactiveUsers ?></h2>
        <small>Inactive accounts</small>
    </div>

    <div class="users-stat-card">
        <span>Blocked Users</span>
        <h2><?= $blockedUsers ?></h2>
        <small>Restricted accounts</small>
    </div>

</div>

<!-- Users Directory -->
<div class="users-management-panel">

    <div class="users-panel-heading">
        <div>
            <h2>Community Members</h2>
            <p>View and manage registered user accounts.</p>
        </div>

        <form method="GET" class="users-search-form">
            <input
                type="text"
                name="search"
                placeholder="Search name, email, phone..."
                value="<?= e($search) ?>"
            >

            <button type="submit">Search</button>

            <?php if ($search !== ''): ?>
                <a href="users.php">Clear</a>
            <?php endif; ?>
        </form>
    </div>

    <div class="users-table-wrap">
        <table class="users-table">
            <thead>
                <tr>
                    <th>User</th>
                    <th>Phone</th>
                    <th>User Type</th>
                    <th>Joined</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>

            <?php if ($users->num_rows > 0): ?>

                <?php while ($row = $users->fetch_assoc()): ?>

                    <tr>
                        <td>
                            <div class="user-info">
                                <div class="user-avatar">
                                    <?= e(strtoupper(substr($row['full_name'], 0, 1))) ?>
                                </div>

                                <div class="user-info-text">
                                    <strong><?= e($row['full_name']) ?></strong>
                                    <span><?= e($row['email']) ?></span>
                                </div>
                            </div>
                        </td>

                        <td><?= e($row['phone'] ?: 'Not provided') ?></td>

                        <td>
                            <span class="user-type-label">
                                <?= e($row['user_type']) ?>
                            </span>
                        </td>

                        <td>
                            <?= e(date('d M Y', strtotime($row['created_at']))) ?>
                        </td>

                        <td>
                            <span class="user-status <?= e(userStatusClass($row['status'])) ?>">
                                <?= e($row['status']) ?>
                            </span>
                        </td>

                        <td>
                            <div class="users-actions">

                                <button
                                    type="button"
                                    class="user-view-btn"
                                    onclick='viewUser(<?= json_encode(
                                        $row,
                                        JSON_HEX_TAG | JSON_HEX_APOS |
                                        JSON_HEX_AMP | JSON_HEX_QUOT
                                    ) ?>)'
                                >
                                    View
                                </button>

                                <form method="POST"
                                      onsubmit="return confirm('Permanently delete this user?');">

                                    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                                    <input type="hidden" name="user_id" value="<?= (int)$row['id'] ?>">
                                    <input type="hidden" name="current_search" value="<?= e($search) ?>">

                                    <button type="submit"
                                            name="delete_user"
                                            class="user-delete-btn">
                                        Delete
                                    </button>
                                </form>

                            </div>
                        </td>
                    </tr>

                <?php endwhile; ?>

            <?php else: ?>

                <tr>
                    <td colspan="6" class="users-empty">
                        <strong>No users found</strong>
                        <p>
                            <?= $search !== ''
                                ? 'Try searching with another keyword.'
                                : 'Registered users will appear here.' ?>
                        </p>
                    </td>
                </tr>

            <?php endif; ?>

            </tbody>
        </table>
    </div>
</div>

<!-- User Details Modal -->
<div class="user-modal" id="userModal">

    <div class="user-modal-content">

        <div class="user-modal-header">
            <div>
                <span>MEMBER PROFILE</span>
                <h2>User Details</h2>
            </div>

            <button type="button"
                    class="user-modal-close"
                    onclick="closeUser()">×</button>
        </div>

        <div class="user-profile-top">
            <div class="user-profile-avatar" id="profileAvatar">U</div>
            <div>
                <h3 id="profileName"></h3>
                <p id="profileEmail"></p>
            </div>
        </div>

        <div class="user-details-grid">

            <div>
                <label>Phone Number</label>
                <p id="profilePhone"></p>
            </div>

            <div>
                <label>User Type</label>
                <p id="profileType"></p>
            </div>

            <div>
                <label>Account Status</label>
                <p id="profileStatus"></p>
            </div>

            <div>
                <label>Joined On</label>
                <p id="profileDate"></p>
            </div>

        </div>

        <form method="POST" class="user-status-form">

            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
            <input type="hidden" name="user_id" id="profileId">
            <input type="hidden" name="current_search" value="<?= e($search) ?>">

            <label for="profileStatusSelect">Manage Account Status</label>

            <div class="user-status-controls">
                <select name="status" id="profileStatusSelect">
                    <?php foreach ($allowedStatuses as $status): ?>
                        <option value="<?= e($status) ?>">
                            <?= e($status) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <button type="submit" name="update_status">
                    Update Status
                </button>
            </div>

        </form>

        <div class="user-modal-footer">
            <button type="button" onclick="closeUser()">Close</button>
        </div>

    </div>
</div>

<script>
function viewUser(data) {

    document.getElementById('profileName').textContent = data.full_name || '';
    document.getElementById('profileEmail').textContent = data.email || '';
    document.getElementById('profilePhone').textContent = data.phone || 'Not provided';
    document.getElementById('profileType').textContent = data.user_type || '';
    document.getElementById('profileStatus').textContent = data.status || '';
    document.getElementById('profileDate').textContent = data.created_at || '';

    document.getElementById('profileAvatar').textContent =
        (data.full_name || 'U').charAt(0).toUpperCase();

    document.getElementById('profileId').value = data.id;
    document.getElementById('profileStatusSelect').value = data.status;

    document.getElementById('userModal').classList.add('show');
}

function closeUser() {
    document.getElementById('userModal').classList.remove('show');
}

document.getElementById('userModal').addEventListener('click', function(event) {
    if (event.target === this) {
        closeUser();
    }
});
</script>

<?php
$stmt->close();
include 'includes/footer.php';
?>
