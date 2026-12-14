
<?php
session_start();
require_once '../config/db.php';

// Admin authentication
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

// CSRF
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$csrf = $_SESSION['csrf_token'];
$success = $_SESSION['college_success'] ?? '';
$error = $_SESSION['college_error'] ?? '';

unset($_SESSION['college_success'], $_SESSION['college_error']);

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function validOptionalUrl($url) {
    if ($url === '') {
        return true;
    }

    return filter_var($url, FILTER_VALIDATE_URL) !== false
        && in_array(strtolower(parse_url($url, PHP_URL_SCHEME) ?? ''), ['http', 'https'], true);
}

// Handle form actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($csrf, $_POST['csrf_token'])
    ) {
        $_SESSION['college_error'] = "Invalid request. Please try again.";
    } else {

        $action = $_POST['action'] ?? '';

        if ($action === 'save') {

            $id = (int)($_POST['college_id'] ?? 0);
            $name = trim($_POST['college_name'] ?? '');
            $city = trim($_POST['city'] ?? '');
            $state = trim($_POST['state'] ?? '');
            $type = trim($_POST['college_type'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $phone = trim($_POST['phone'] ?? '');
            $website = trim($_POST['website'] ?? '');
            $logo = trim($_POST['logo_url'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $status = $_POST['status'] ?? 'Active';

            if ($name === '' || $city === '' || $state === '') {
                $_SESSION['college_error'] = "College name, city and state are required.";
            } elseif (mb_strlen($name) > 180 || mb_strlen($city) > 100 || mb_strlen($state) > 100) {
                $_SESSION['college_error'] = "One or more fields exceed the allowed length.";
            } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $_SESSION['college_error'] = "Please enter a valid email address.";
            } elseif ($phone !== '' && mb_strlen($phone) > 20) {
                $_SESSION['college_error'] = "Phone number must be within 20 characters.";
            } elseif (!validOptionalUrl($website) || !validOptionalUrl($logo)) {
                $_SESSION['college_error'] = "Website and logo must be valid HTTP or HTTPS URLs.";
            } elseif (!in_array($status, ['Active', 'Inactive'], true)) {
                $_SESSION['college_error'] = "Invalid college status.";
            } else {

                if ($id > 0) {
                    $stmt = $conn->prepare("
                        UPDATE colleges
                        SET college_name=?, city=?, state=?, college_type=?,
                            email=?, phone=?, website=?, logo_url=?,
                            description=?, status=?
                        WHERE id=?
                    ");

                    $stmt->bind_param(
                        "ssssssssssi",
                        $name, $city, $state, $type, $email,
                        $phone, $website, $logo, $description, $status, $id
                    );
                } else {
                    $stmt = $conn->prepare("
                        INSERT INTO colleges
                        (college_name, city, state, college_type, email,
                         phone, website, logo_url, description, status)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ");

                    $stmt->bind_param(
                        "ssssssssss",
                        $name, $city, $state, $type, $email,
                        $phone, $website, $logo, $description, $status
                    );
                }

                if ($stmt->execute()) {
                    $_SESSION['college_success'] = $id > 0
                        ? "College updated successfully."
                        : "College added successfully.";
                } else {
                    $_SESSION['college_error'] = "Unable to save college. Please try again.";
                }

                $stmt->close();
            }
        }

        elseif ($action === 'delete') {

            $id = (int)($_POST['college_id'] ?? 0);

            if ($id > 0) {
                $stmt = $conn->prepare("DELETE FROM colleges WHERE id = ?");
                $stmt->bind_param("i", $id);

                if ($stmt->execute() && $stmt->affected_rows > 0) {
                    $_SESSION['college_success'] = "College deleted successfully.";
                } else {
                    $_SESSION['college_error'] = "College could not be deleted.";
                }

                $stmt->close();
            } else {
                $_SESSION['college_error'] = "Invalid college selected.";
            }
        }

        elseif ($action === 'toggle') {

            $id = (int)($_POST['college_id'] ?? 0);
            $newStatus = $_POST['new_status'] ?? '';

            if ($id > 0 && in_array($newStatus, ['Active', 'Inactive'], true)) {
                $stmt = $conn->prepare(
                    "UPDATE colleges SET status = ? WHERE id = ?"
                );
                $stmt->bind_param("si", $newStatus, $id);

                if ($stmt->execute()) {
                    $_SESSION['college_success'] = "College status updated.";
                } else {
                    $_SESSION['college_error'] = "Unable to update status.";
                }

                $stmt->close();
            } else {
                $_SESSION['college_error'] = "Invalid status request.";
            }
        }
    }

    $searchRedirect = trim($_POST['current_search'] ?? '');
    $url = 'colleges.php';

    if ($searchRedirect !== '') {
        $url .= '?search=' . urlencode($searchRedirect);
    }

    header("Location: " . $url);
    exit;
}

// Search and listing
$search = trim($_GET['search'] ?? '');

if ($search !== '') {
    $term = '%' . $search . '%';

    $stmt = $conn->prepare("
        SELECT *
        FROM colleges
        WHERE college_name LIKE ?
           OR city LIKE ?
           OR state LIKE ?
           OR college_type LIKE ?
        ORDER BY created_at DESC
    ");

    $stmt->bind_param("ssss", $term, $term, $term, $term);
} else {
    $stmt = $conn->prepare("
        SELECT *
        FROM colleges
        ORDER BY created_at DESC
    ");
}

$stmt->execute();
$colleges = $stmt->get_result();

// Statistics
$total = (int)$conn->query(
    "SELECT COUNT(*) AS total FROM colleges"
)->fetch_assoc()['total'];

$active = (int)$conn->query(
    "SELECT COUNT(*) AS total FROM colleges WHERE status='Active'"
)->fetch_assoc()['total'];

$inactive = (int)$conn->query(
    "SELECT COUNT(*) AS total FROM colleges WHERE status='Inactive'"
)->fetch_assoc()['total'];

include 'includes/header.php';
?>

<div class="admin-page-header">
    <div>
        <span class="admin-page-eyebrow">ECOSYSTEM MANAGEMENT</span>
        <h1>Colleges</h1>
        <p>Manage colleges and educational institutions in InteractUp.</p>
    </div>

    <button type="button" class="college-add-btn" onclick="openCollegeModal()">
        + Add College
    </button>
</div>

<?php if ($success): ?>
    <div class="admin-alert admin-alert-success"><?= e($success) ?></div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="admin-alert admin-alert-error"><?= e($error) ?></div>
<?php endif; ?>

<!-- Statistics -->
<div class="college-stats-grid">

    <div class="college-stat-card">
        <span>Total Colleges</span>
        <h2><?= $total ?></h2>
        <small>All registered institutions</small>
    </div>

    <div class="college-stat-card">
        <span>Active Colleges</span>
        <h2><?= $active ?></h2>
        <small>Currently active</small>
    </div>

    <div class="college-stat-card">
        <span>Inactive Colleges</span>
        <h2><?= $inactive ?></h2>
        <small>Currently inactive</small>
    </div>

</div>

<!-- College Directory -->
<div class="college-management-panel">

    <div class="college-panel-heading">
        <div>
            <h2>College Directory</h2>
            <p>Manage your registered educational institutions.</p>
        </div>

        <form method="GET" class="college-search-form">
            <input
                type="text"
                name="search"
                placeholder="Search college or city..."
                value="<?= e($search) ?>"
            >

            <button type="submit">Search</button>

            <?php if ($search !== ''): ?>
                <a href="colleges.php">Clear</a>
            <?php endif; ?>
        </form>
    </div>

    <div class="college-table-wrap">
        <table class="college-table">
            <thead>
                <tr>
                    <th>College</th>
                    <th>Location</th>
                    <th>Type</th>
                    <th>Contact</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>

            <?php if ($colleges->num_rows > 0): ?>

                <?php while ($row = $colleges->fetch_assoc()): ?>

                    <tr>
                        <td>
                            <div class="college-name-cell">

                                <?php if (!empty($row['logo_url'])): ?>
                                    <img
                                        src="<?= e($row['logo_url']) ?>"
                                        alt="College logo"
                                        class="college-logo"
                                        onerror="this.style.display='none';"
                                    >
                                <?php else: ?>
                                    <div class="college-logo-placeholder">
                                        <?= e(strtoupper(substr($row['college_name'], 0, 1))) ?>
                                    </div>
                                <?php endif; ?>

                                <div>
                                    <strong><?= e($row['college_name']) ?></strong>
                                    <span><?= e($row['email'] ?: 'No email added') ?></span>
                                </div>
                            </div>
                        </td>

                        <td>
                            <?= e($row['city']) ?>, <?= e($row['state']) ?>
                        </td>

                        <td><?= e($row['college_type'] ?: 'Not specified') ?></td>

                        <td><?= e($row['phone'] ?: 'Not provided') ?></td>

                        <td>
                            <span class="college-status <?= $row['status'] === 'Active' ? 'college-active' : 'college-inactive' ?>">
                                <?= e($row['status']) ?>
                            </span>
                        </td>

                        <td>
                            <div class="college-actions">

                                <button
                                    type="button"
                                    class="college-edit-btn"
                                    onclick='editCollege(<?= json_encode(
                                        $row,
                                        JSON_HEX_TAG | JSON_HEX_APOS |
                                        JSON_HEX_AMP | JSON_HEX_QUOT
                                    ) ?>)'
                                >Edit</button>

                                <form method="POST">
                                    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                                    <input type="hidden" name="college_id" value="<?= (int)$row['id'] ?>">
                                    <input type="hidden" name="current_search" value="<?= e($search) ?>">
                                    <input type="hidden" name="new_status" value="<?= $row['status'] === 'Active' ? 'Inactive' : 'Active' ?>">

                                    <button type="submit" name="action" value="toggle" class="college-toggle-btn">
                                        <?= $row['status'] === 'Active' ? 'Deactivate' : 'Activate' ?>
                                    </button>
                                </form>

                                <form method="POST"
                                      onsubmit="return confirm('Permanently delete this college?');">
                                    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                                    <input type="hidden" name="college_id" value="<?= (int)$row['id'] ?>">
                                    <input type="hidden" name="current_search" value="<?= e($search) ?>">

                                    <button type="submit" name="action" value="delete" class="college-delete-btn">
                                        Delete
                                    </button>
                                </form>

                            </div>
                        </td>
                    </tr>

                <?php endwhile; ?>

            <?php else: ?>

                <tr>
                    <td colspan="6" class="college-empty">
                        <strong>No colleges found</strong>
                        <p>
                            <?= $search !== ''
                                ? 'Try another search keyword.'
                                : 'Start by adding your first college.' ?>
                        </p>
                    </td>
                </tr>

            <?php endif; ?>

            </tbody>
        </table>
    </div>
</div>

<!-- Add/Edit College Modal -->
<div class="college-modal" id="collegeModal">
    <div class="college-modal-content">

        <div class="college-modal-header">
            <div>
                <span>COLLEGE MANAGEMENT</span>
                <h2 id="collegeModalTitle">Add New College</h2>
            </div>

            <button type="button" onclick="closeCollegeModal()" class="college-close">×</button>
        </div>

        <form method="POST" id="collegeForm">

            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="college_id" id="collegeId" value="0">
            <input type="hidden" name="current_search" value="<?= e($search) ?>">

            <div class="college-form-grid">

                <div class="college-form-group full">
                    <label>College Name *</label>
                    <input type="text" name="college_name" id="collegeName"
                           maxlength="180" required placeholder="Enter college name">
                </div>

                <div class="college-form-group">
                    <label>City *</label>
                    <input type="text" name="city" id="collegeCity"
                           maxlength="100" required placeholder="Enter city">
                </div>

                <div class="college-form-group">
                    <label>State *</label>
                    <input type="text" name="state" id="collegeState"
                           maxlength="100" value="Gujarat" required>
                </div>

                <div class="college-form-group full">
                    <label>College Type</label>
                    <select name="college_type" id="collegeType">
                        <option value="">Select type</option>
                        <option value="University">University</option>
                        <option value="Engineering">Engineering</option>
                        <option value="Management">Management</option>
                        <option value="Arts and Science">Arts and Science</option>
                        <option value="Medical">Medical</option>
                        <option value="Commerce">Commerce</option>
                        <option value="Other">Other</option>
                    </select>
                </div>

                <div class="college-form-group">
                    <label>Email Address</label>
                    <input type="email" name="email" id="collegeEmail"
                           maxlength="150" placeholder="college@example.com">
                </div>

                <div class="college-form-group">
                    <label>Phone Number</label>
                    <input type="text" name="phone" id="collegePhone"
                           maxlength="20" placeholder="Enter phone number">
                </div>

                <div class="college-form-group full">
                    <label>Official Website URL</label>
                    <input type="url" name="website" id="collegeWebsite"
                           maxlength="255" placeholder="https://example.com">
                </div>

                <div class="college-form-group full">
                    <label>College Logo URL</label>
                    <input type="url" name="logo_url" id="collegeLogo"
                           maxlength="500" placeholder="https://example.com/logo.png">
                </div>

                <div class="college-form-group full">
                    <label>Description</label>
                    <textarea name="description" id="collegeDescription"
                              rows="4" placeholder="Write a short college description..."></textarea>
                </div>

                <div class="college-form-group full">
                    <label>Account Status</label>
                    <select name="status" id="collegeStatus">
                        <option value="Active">Active</option>
                        <option value="Inactive">Inactive</option>
                    </select>
                </div>

            </div>

            <div class="college-form-footer">
                <button type="button" class="college-cancel-btn"
                        onclick="closeCollegeModal()">Cancel</button>

                <button type="submit" class="college-save-btn" id="collegeSaveButton">
                    Save College
                </button>
            </div>

        </form>
    </div>
</div>

<script>
function openCollegeModal() {
    document.getElementById('collegeForm').reset();
    document.getElementById('collegeId').value = 0;
    document.getElementById('collegeState').value = 'Gujarat';
    document.getElementById('collegeStatus').value = 'Active';
    document.getElementById('collegeModalTitle').textContent = 'Add New College';
    document.getElementById('collegeSaveButton').textContent = 'Save College';
    document.getElementById('collegeModal').classList.add('show');
}

function editCollege(data) {
    document.getElementById('collegeId').value = data.id;
    document.getElementById('collegeName').value = data.college_name || '';
    document.getElementById('collegeCity').value = data.city || '';
    document.getElementById('collegeState').value = data.state || '';
    document.getElementById('collegeType').value = data.college_type || '';
    document.getElementById('collegeEmail').value = data.email || '';
    document.getElementById('collegePhone').value = data.phone || '';
    document.getElementById('collegeWebsite').value = data.website || '';
    document.getElementById('collegeLogo').value = data.logo_url || '';
    document.getElementById('collegeDescription').value = data.description || '';
    document.getElementById('collegeStatus').value = data.status || 'Active';

    document.getElementById('collegeModalTitle').textContent = 'Edit College';
    document.getElementById('collegeSaveButton').textContent = 'Update College';
    document.getElementById('collegeModal').classList.add('show');
}

function closeCollegeModal() {
    document.getElementById('collegeModal').classList.remove('show');
}

document.getElementById('collegeModal').addEventListener('click', function(event) {
    if (event.target === this) {
        closeCollegeModal();
    }
});
</script>

<?php
$stmt->close();
include 'includes/footer.php';
?>
