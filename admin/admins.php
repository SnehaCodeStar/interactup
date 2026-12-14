
<?php
session_start();
require_once '../config/db.php';

if (empty($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

$adminId = (int)$_SESSION['admin_id'];

// Verify current admin is active and is a Super Admin
$check = $conn->prepare(
    "SELECT id, full_name, email, role, status
     FROM admins
     WHERE id = ? LIMIT 1"
);
$check->bind_param("i", $adminId);
$check->execute();
$currentAdmin = $check->get_result()->fetch_assoc();
$check->close();

if (!$currentAdmin || $currentAdmin['status'] !== 'Active') {
    $_SESSION = [];
    session_destroy();
    header("Location: login.php");
    exit;
}

if ($currentAdmin['role'] !== 'super_admin') {
    http_response_code(403);
    exit("Access denied. Only the Super Admin can manage administrator accounts.");
}

function e($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

if (empty($_SESSION['admin_csrf'])) {
    $_SESSION['admin_csrf'] = bin2hex(random_bytes(32));
}

$message = '';
$messageType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['admin_csrf'], $token)) {
        $message = "Security verification failed. Please refresh and try again.";
        $messageType = 'error';
    } else {

        $action = $_POST['action'] ?? '';

        try {

            // ADD ADMIN
            if ($action === 'add') {
                $name = trim($_POST['full_name'] ?? '');
                $email = trim($_POST['email'] ?? '');
                $password = $_POST['password'] ?? '';
                $role = $_POST['role'] ?? 'admin';

                if ($name === '' || $email === '' || $password === '') {
                    throw new Exception("Please complete all required fields.");
                }

                if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    throw new Exception("Enter a valid email address.");
                }

                if (strlen($password) < 10) {
                    throw new Exception("Password must contain at least 10 characters.");
                }

                if (!in_array($role, ['admin', 'super_admin'], true)) {
                    throw new Exception("Invalid administrator role.");
                }

                $hash = password_hash($password, PASSWORD_DEFAULT);

                $stmt = $conn->prepare(
                    "INSERT INTO admins
                    (full_name, email, password, role, status)
                    VALUES (?, ?, ?, ?, 'Active')"
                );
                $stmt->bind_param("ssss", $name, $email, $hash, $role);
                $stmt->execute();
                $stmt->close();

                $message = "Administrator account created successfully.";
            }

            // EDIT ADMIN DETAILS
            elseif ($action === 'edit') {
                $id = (int)($_POST['id'] ?? 0);
                $name = trim($_POST['full_name'] ?? '');
                $email = trim($_POST['email'] ?? '');
                $role = $_POST['role'] ?? 'admin';

                if ($id <= 0 || $name === '' || $email === '') {
                    throw new Exception("Please provide valid administrator details.");
                }

                if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    throw new Exception("Enter a valid email address.");
                }

                if (!in_array($role, ['admin', 'super_admin'], true)) {
                    throw new Exception("Invalid administrator role.");
                }

                $targetStmt = $conn->prepare(
                    "SELECT id, role, status FROM admins WHERE id = ? LIMIT 1"
                );
                $targetStmt->bind_param("i", $id);
                $targetStmt->execute();
                $target = $targetStmt->get_result()->fetch_assoc();
                $targetStmt->close();

                if (!$target) {
                    throw new Exception("Administrator account not found.");
                }

                if (
                    $target['role'] === 'super_admin' &&
                    $role !== 'super_admin' &&
                    $target['status'] === 'Active'
                ) {
                    $countResult = $conn->query(
                        "SELECT COUNT(*) AS total
                         FROM admins
                         WHERE role = 'super_admin' AND status = 'Active'"
                    );
                    $activeSuperAdmins = (int)$countResult->fetch_assoc()['total'];

                    if ($activeSuperAdmins <= 1) {
                        throw new Exception("You cannot remove the role of the last active Super Admin.");
                    }
                }

                $stmt = $conn->prepare(
                    "UPDATE admins
                     SET full_name = ?, email = ?, role = ?
                     WHERE id = ?"
                );
                $stmt->bind_param("sssi", $name, $email, $role, $id);
                $stmt->execute();
                $stmt->close();

                if ($id === $adminId) {
                    $_SESSION['admin_name'] = $name;
                    $_SESSION['admin_email'] = $email;
                    $_SESSION['admin_role'] = $role;
                }

                $message = "Administrator details updated successfully.";
            }

            // ACTIVATE / DEACTIVATE
            elseif ($action === 'toggle') {
                $id = (int)($_POST['id'] ?? 0);

                if ($id <= 0) {
                    throw new Exception("Invalid administrator selected.");
                }

                if ($id === $adminId) {
                    throw new Exception("You cannot deactivate your own account.");
                }

                $stmt = $conn->prepare(
                    "SELECT id, role, status FROM admins WHERE id = ? LIMIT 1"
                );
                $stmt->bind_param("i", $id);
                $stmt->execute();
                $target = $stmt->get_result()->fetch_assoc();
                $stmt->close();

                if (!$target) {
                    throw new Exception("Administrator account not found.");
                }

                $newStatus = $target['status'] === 'Active'
                    ? 'Inactive'
                    : 'Active';

                if (
                    $newStatus === 'Inactive' &&
                    $target['role'] === 'super_admin'
                ) {
                    $result = $conn->query(
                        "SELECT COUNT(*) AS total
                         FROM admins
                         WHERE role = 'super_admin' AND status = 'Active'"
                    );
                    $activeSuperAdmins = (int)$result->fetch_assoc()['total'];

                    if ($activeSuperAdmins <= 1) {
                        throw new Exception("The last active Super Admin cannot be deactivated.");
                    }
                }

                $stmt = $conn->prepare(
                    "UPDATE admins SET status = ? WHERE id = ?"
                );
                $stmt->bind_param("si", $newStatus, $id);
                $stmt->execute();
                $stmt->close();

                $message = "Administrator status changed to " . $newStatus . ".";
            }

            // DELETE ADMIN
            elseif ($action === 'delete') {
                $id = (int)($_POST['id'] ?? 0);

                if ($id <= 0) {
                    throw new Exception("Invalid administrator selected.");
                }

                if ($id === $adminId) {
                    throw new Exception("You cannot delete your own account.");
                }

                $stmt = $conn->prepare(
                    "SELECT id, role, status FROM admins WHERE id = ? LIMIT 1"
                );
                $stmt->bind_param("i", $id);
                $stmt->execute();
                $target = $stmt->get_result()->fetch_assoc();
                $stmt->close();

                if (!$target) {
                    throw new Exception("Administrator account not found.");
                }

                if (
                    $target['role'] === 'super_admin' &&
                    $target['status'] === 'Active'
                ) {
                    $result = $conn->query(
                        "SELECT COUNT(*) AS total
                         FROM admins
                         WHERE role = 'super_admin' AND status = 'Active'"
                    );
                    $activeSuperAdmins = (int)$result->fetch_assoc()['total'];

                    if ($activeSuperAdmins <= 1) {
                        throw new Exception("The last active Super Admin cannot be deleted.");
                    }
                }

                $stmt = $conn->prepare("DELETE FROM admins WHERE id = ?");
                $stmt->bind_param("i", $id);
                $stmt->execute();
                $stmt->close();

                $message = "Administrator account deleted.";
            }

            else {
                throw new Exception("Invalid request.");
            }

        } catch (Throwable $error) {
            $message = $error instanceof mysqli_sql_exception
                ? "This operation could not be completed. Check whether the email already exists."
                : $error->getMessage();

            $messageType = 'error';
        }
    }

    // Rotate token after every POST request
    $_SESSION['admin_csrf'] = bin2hex(random_bytes(32));
}

// Fetch administrator accounts
$admins = [];

$result = $conn->query(
    "SELECT id, full_name, email, role, status, created_at
     FROM admins
     ORDER BY
        CASE WHEN role = 'super_admin' THEN 0 ELSE 1 END,
        id DESC"
);

while ($row = $result->fetch_assoc()) {
    $admins[] = $row;
}

$totalAdmins = count($admins);
$activeAdmins = 0;
$inactiveAdmins = 0;

foreach ($admins as $item) {
    if ($item['status'] === 'Active') {
        $activeAdmins++;
    } else {
        $inactiveAdmins++;
    }
}

include 'includes/header.php';
?>

<div class="dashboard-welcome">
    <div>
        <span class="dashboard-eyebrow">SYSTEM MANAGEMENT</span>
        <h1>Admin Management</h1>
        <p>Create, update and control administrator accounts.</p>
    </div>

    <div class="dashboard-date">
        <span class="date-label">YOUR ACCESS</span>
        <strong>Super Admin</strong>
    </div>
</div>

<?php if ($message !== ''): ?>
    <div class="admin-alert <?php echo $messageType === 'success' ? 'alert-success' : 'alert-error'; ?>">
        <?php echo e($message); ?>
    </div>
<?php endif; ?>

<div class="admin-management-stats">
    <div class="admin-management-stat">
        <span>Total Administrators</span>
        <strong><?php echo $totalAdmins; ?></strong>
    </div>
    <div class="admin-management-stat">
        <span>Active Accounts</span>
        <strong><?php echo $activeAdmins; ?></strong>
    </div>
    <div class="admin-management-stat">
        <span>Inactive Accounts</span>
        <strong><?php echo $inactiveAdmins; ?></strong>
    </div>
</div>

<div class="admin-management-grid">

    <section class="admin-management-panel">
        <div class="admin-management-heading">
            <div>
                <span class="dashboard-eyebrow">NEW ACCOUNT</span>
                <h2>Add Administrator</h2>
                <p>Create a secure account for your team.</p>
            </div>
        </div>

        <form method="POST" class="admin-management-form">
            <input type="hidden" name="csrf_token"
                   value="<?php echo e($_SESSION['admin_csrf']); ?>">
            <input type="hidden" name="action" value="add">

            <label>Full Name</label>
            <input type="text" name="full_name" maxlength="100"
                   placeholder="Enter full name" required>

            <label>Email Address</label>
            <input type="email" name="email" maxlength="150"
                   placeholder="admin@example.com" required>

            <label>Temporary Password</label>
            <input type="password" name="password" minlength="10"
                   placeholder="Minimum 10 characters" required>

            <label>Administrator Role</label>
            <select name="role" required>
                <option value="admin">Administrator</option>
                <option value="super_admin">Super Administrator</option>
            </select>

            <button type="submit" class="admin-primary-btn">
                Create Administrator
            </button>
        </form>
    </section>

    <section class="admin-management-panel">
        <div class="admin-management-heading">
            <div>
                <span class="dashboard-eyebrow">ACCESS CONTROL</span>
                <h2>Account Permissions</h2>
                <p>Keep administrator access under control.</p>
            </div>
        </div>

        <div class="admin-permission-note">
            <strong>Super Administrator</strong>
            <p>Can manage all administrator accounts and website modules.</p>
        </div>

        <div class="admin-permission-note regular-permission">
            <strong>Administrator</strong>
            <p>Can access regular management modules. Administrator account management remains restricted.</p>
        </div>

        <div class="admin-security-note">
            Passwords are stored using secure password hashing. Never share administrator passwords.
        </div>
    </section>

</div>

<section class="admin-management-panel admin-list-panel">

    <div class="admin-management-heading admin-list-heading">
        <div>
            <span class="dashboard-eyebrow">ALL ACCOUNTS</span>
            <h2>Administrator Directory</h2>
            <p><?php echo $totalAdmins; ?> administrator account(s) found.</p>
        </div>
    </div>

    <div class="admin-table-wrap">
        <table class="admin-directory-table">
            <thead>
                <tr>
                    <th>Administrator</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Created</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>
            <?php foreach ($admins as $item): ?>
                <tr>
                    <td>
                        <strong><?php echo e($item['full_name']); ?></strong>
                        <small><?php echo e($item['email']); ?></small>
                        <?php if ((int)$item['id'] === $adminId): ?>
                            <span class="you-label">YOU</span>
                        <?php endif; ?>
                    </td>

                    <td>
                        <span class="role-label <?php echo $item['role'] === 'super_admin' ? 'role-super' : 'role-admin'; ?>">
                            <?php echo $item['role'] === 'super_admin' ? 'Super Admin' : 'Admin'; ?>
                        </span>
                    </td>

                    <td>
                        <span class="status-label <?php echo $item['status'] === 'Active' ? 'status-active' : 'status-inactive'; ?>">
                            <?php echo e($item['status']); ?>
                        </span>
                    </td>

                    <td><?php echo e(date('d M Y', strtotime($item['created_at']))); ?></td>

                    <td>
                        <div class="admin-row-actions">

                            <button type="button" class="admin-small-btn edit-admin-btn"
                                data-id="<?php echo (int)$item['id']; ?>"
                                data-name="<?php echo e($item['full_name']); ?>"
                                data-email="<?php echo e($item['email']); ?>"
                                data-role="<?php echo e($item['role']); ?>">
                                Edit
                            </button>

                            <?php if ((int)$item['id'] !== $adminId): ?>

                                <form method="POST" class="inline-admin-form">
                                    <input type="hidden" name="csrf_token"
                                           value="<?php echo e($_SESSION['admin_csrf']); ?>">
                                    <input type="hidden" name="action" value="toggle">
                                    <input type="hidden" name="id" value="<?php echo (int)$item['id']; ?>">

                                    <button type="submit" class="admin-small-btn">
                                        <?php echo $item['status'] === 'Active' ? 'Deactivate' : 'Activate'; ?>
                                    </button>
                                </form>

                                <form method="POST" class="inline-admin-form delete-admin-form">
                                    <input type="hidden" name="csrf_token"
                                           value="<?php echo e($_SESSION['admin_csrf']); ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?php echo (int)$item['id']; ?>">

                                    <button type="submit" class="admin-small-btn delete-btn">
                                        Delete
                                    </button>
                                </form>

                            <?php else: ?>
                                <span class="self-account-label">Your account</span>
                            <?php endif; ?>

                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

</section>

<!-- EDIT ADMIN MODAL -->
<div class="admin-modal" id="editAdminModal">
    <div class="admin-modal-card">
        <button type="button" class="admin-modal-close" id="closeAdminModal">×</button>

        <span class="dashboard-eyebrow">UPDATE ACCOUNT</span>
        <h2>Edit Administrator</h2>

        <form method="POST" class="admin-management-form">
            <input type="hidden" name="csrf_token"
                   value="<?php echo e($_SESSION['admin_csrf']); ?>">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id" id="editAdminId">

            <label>Full Name</label>
            <input type="text" name="full_name" id="editAdminName"
                   maxlength="100" required>

            <label>Email Address</label>
            <input type="email" name="email" id="editAdminEmail"
                   maxlength="150" required>

            <label>Role</label>
            <select name="role" id="editAdminRole" required>
                <option value="admin">Administrator</option>
                <option value="super_admin">Super Administrator</option>
            </select>

            <button type="submit" class="admin-primary-btn">
                Save Changes
            </button>
        </form>
    </div>
</div>

<script>
(function () {
    const modal = document.getElementById('editAdminModal');
    const closeButton = document.getElementById('closeAdminModal');

    document.querySelectorAll('.edit-admin-btn').forEach(function (button) {
        button.addEventListener('click', function () {
            document.getElementById('editAdminId').value = this.dataset.id;
            document.getElementById('editAdminName').value = this.dataset.name;
            document.getElementById('editAdminEmail').value = this.dataset.email;
            document.getElementById('editAdminRole').value = this.dataset.role;

            modal.classList.add('modal-open');
        });
    });

    closeButton.addEventListener('click', function () {
        modal.classList.remove('modal-open');
    });

    modal.addEventListener('click', function (event) {
        if (event.target === modal) {
            modal.classList.remove('modal-open');
        }
    });

    document.querySelectorAll('.delete-admin-form').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!confirm('Are you sure you want to permanently delete this administrator?')) {
                event.preventDefault();
            }
        });
    });
})();
</script>

<?php include 'includes/footer.php'; ?>
