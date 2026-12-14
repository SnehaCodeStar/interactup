
<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

$adminId = (int)$_SESSION['admin_id'];

$check = $conn->prepare("SELECT id, status FROM admins WHERE id=?");
$check->bind_param("i", $adminId);
$check->execute();
$admin = $check->get_result()->fetch_assoc();

if (!$admin || $admin['status'] !== 'Active') {
    session_destroy();
    header("Location: login.php");
    exit;
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$csrf = $_SESSION['csrf_token'];

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function validOpportunityUrl($url) {
    if ($url === '') return true;

    return filter_var($url, FILTER_VALIDATE_URL) !== false
        && in_array(
            strtolower(parse_url($url, PHP_URL_SCHEME) ?? ''),
            ['http', 'https'],
            true
        );
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($csrf, $_POST['csrf_token'])
    ) {
        $_SESSION['opportunity_error'] = "Invalid request. Please try again.";
    } else {

        $action = $_POST['action'] ?? '';
        $searchRedirect = trim($_POST['current_search'] ?? '');

        if ($action === 'save') {

            $id = (int)($_POST['opportunity_id'] ?? 0);
            $title = trim($_POST['title'] ?? '');
            $organization = trim($_POST['organization'] ?? '');
            $type = trim($_POST['opportunity_type'] ?? '');
            $location = trim($_POST['location'] ?? '');
            $mode = $_POST['mode'] ?? 'Online';
            $deadline = trim($_POST['deadline'] ?? '');
            $application = trim($_POST['application_link'] ?? '');
            $image = trim($_POST['image_url'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $status = $_POST['status'] ?? 'Active';

            if ($title === '' || mb_strlen($title) > 200) {
                $_SESSION['opportunity_error'] = "Please enter a valid opportunity title.";
            } elseif (
                mb_strlen($organization) > 180 ||
                mb_strlen($type) > 100 ||
                mb_strlen($location) > 150
            ) {
                $_SESSION['opportunity_error'] = "One or more fields exceed the allowed length.";
            } elseif (!in_array($mode, ['Online', 'Offline', 'Hybrid'], true)) {
                $_SESSION['opportunity_error'] = "Invalid opportunity mode.";
            } elseif (
                $deadline !== '' &&
                !DateTime::createFromFormat('Y-m-d', $deadline)
            ) {
                $_SESSION['opportunity_error'] = "Please enter a valid deadline.";
            } elseif (
                $deadline !== '' &&
                DateTime::createFromFormat('Y-m-d', $deadline)->format('Y-m-d') !== $deadline
            ) {
                $_SESSION['opportunity_error'] = "Please enter a valid deadline.";
            } elseif (
                !validOpportunityUrl($application) ||
                !validOpportunityUrl($image)
            ) {
                $_SESSION['opportunity_error'] = "Enter valid HTTP or HTTPS URLs.";
            } elseif (!in_array($status, ['Active', 'Inactive'], true)) {
                $_SESSION['opportunity_error'] = "Invalid status selected.";
            } else {

                $deadlineValue = $deadline !== '' ? $deadline : null;

                if ($id > 0) {
                    $stmt = $conn->prepare("
                        UPDATE opportunities
                        SET title=?, organization=?, opportunity_type=?,
                            location=?, mode=?, deadline=?, application_link=?,
                            image_url=?, description=?, status=?
                        WHERE id=?
                    ");

                    $stmt->bind_param(
                        "ssssssssssi",
                        $title, $organization, $type, $location,
                        $mode, $deadlineValue, $application,
                        $image, $description, $status, $id
                    );
                } else {
                    $stmt = $conn->prepare("
                        INSERT INTO opportunities
                        (title, organization, opportunity_type, location,
                         mode, deadline, application_link, image_url,
                         description, status)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ");

                    $stmt->bind_param(
                        "ssssssssss",
                        $title, $organization, $type, $location,
                        $mode, $deadlineValue, $application,
                        $image, $description, $status
                    );
                }

                if ($stmt->execute()) {
                    $_SESSION['opportunity_success'] = $id > 0
                        ? "Opportunity updated successfully."
                        : "Opportunity added successfully.";
                } else {
                    $_SESSION['opportunity_error'] = "Unable to save opportunity.";
                }

                $stmt->close();
            }
        }

        elseif ($action === 'toggle') {

            $id = (int)($_POST['opportunity_id'] ?? 0);
            $newStatus = $_POST['new_status'] ?? '';

            if ($id > 0 && in_array($newStatus, ['Active', 'Inactive'], true)) {
                $stmt = $conn->prepare(
                    "UPDATE opportunities SET status=? WHERE id=?"
                );
                $stmt->bind_param("si", $newStatus, $id);

                if ($stmt->execute()) {
                    $_SESSION['opportunity_success'] = "Opportunity status updated.";
                } else {
                    $_SESSION['opportunity_error'] = "Unable to update status.";
                }

                $stmt->close();
            } else {
                $_SESSION['opportunity_error'] = "Invalid status request.";
            }
        }

        elseif ($action === 'delete') {

            $id = (int)($_POST['opportunity_id'] ?? 0);

            if ($id > 0) {
                $stmt = $conn->prepare(
                    "DELETE FROM opportunities WHERE id=?"
                );
                $stmt->bind_param("i", $id);

                if ($stmt->execute() && $stmt->affected_rows > 0) {
                    $_SESSION['opportunity_success'] = "Opportunity deleted successfully.";
                } else {
                    $_SESSION['opportunity_error'] = "Unable to delete opportunity.";
                }

                $stmt->close();
            }
        }
    }

    $url = 'opportunities.php';
    if ($searchRedirect !== '') {
        $url .= '?search=' . urlencode($searchRedirect);
    }

    header("Location: " . $url);
    exit;
}

$search = trim($_GET['search'] ?? '');

if ($search !== '') {
    $term = '%' . $search . '%';

    $stmt = $conn->prepare("
        SELECT * FROM opportunities
        WHERE title LIKE ?
           OR organization LIKE ?
           OR opportunity_type LIKE ?
           OR location LIKE ?
        ORDER BY created_at DESC
    ");

    $stmt->bind_param("ssss", $term, $term, $term, $term);
} else {
    $stmt = $conn->prepare("
        SELECT * FROM opportunities ORDER BY created_at DESC
    ");
}

$stmt->execute();
$opportunities = $stmt->get_result();

$total = (int)$conn->query(
    "SELECT COUNT(*) AS total FROM opportunities"
)->fetch_assoc()['total'];

$active = (int)$conn->query(
    "SELECT COUNT(*) AS total FROM opportunities WHERE status='Active'"
)->fetch_assoc()['total'];

$inactive = (int)$conn->query(
    "SELECT COUNT(*) AS total FROM opportunities WHERE status='Inactive'"
)->fetch_assoc()['total'];

$success = $_SESSION['opportunity_success'] ?? '';
$error = $_SESSION['opportunity_error'] ?? '';

unset($_SESSION['opportunity_success'], $_SESSION['opportunity_error']);

include 'includes/header.php';
?>

<div class="admin-page-header">
    <div>
        <span class="admin-page-eyebrow">ECOSYSTEM MANAGEMENT</span>
        <h1>Opportunities</h1>
        <p>Manage opportunities, programs, internships and applications.</p>
    </div>

    <button type="button" class="opp-add-btn" onclick="openOppModal()">
        + Add Opportunity
    </button>
</div>

<?php if ($success): ?>
    <div class="admin-alert admin-alert-success"><?= e($success) ?></div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="admin-alert admin-alert-error"><?= e($error) ?></div>
<?php endif; ?>

<div class="opp-stats-grid">

    <div class="opp-stat-card">
        <span>Total Opportunities</span>
        <h2><?= $total ?></h2>
        <small>All listed opportunities</small>
    </div>

    <div class="opp-stat-card">
        <span>Active Opportunities</span>
        <h2><?= $active ?></h2>
        <small>Currently active</small>
    </div>

    <div class="opp-stat-card">
        <span>Inactive Opportunities</span>
        <h2><?= $inactive ?></h2>
        <small>Currently inactive</small>
    </div>

</div>

<div class="opp-panel">

    <div class="opp-panel-heading">
        <div>
            <h2>Opportunity Directory</h2>
            <p>Manage all opportunities from one place.</p>
        </div>

        <form method="GET" class="opp-search">
            <input type="text" name="search"
                   value="<?= e($search) ?>"
                   placeholder="Search title, organization, type...">

            <button type="submit">Search</button>

            <?php if ($search !== ''): ?>
                <a href="opportunities.php">Clear</a>
            <?php endif; ?>
        </form>
    </div>

    <div class="opp-table-wrap">
        <table class="opp-table">
            <thead>
                <tr>
                    <th>Opportunity</th>
                    <th>Type</th>
                    <th>Location</th>
                    <th>Mode</th>
                    <th>Deadline</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>

            <?php if ($opportunities->num_rows > 0): ?>

                <?php while ($row = $opportunities->fetch_assoc()): ?>

                    <tr>
                        <td>
                            <div class="opp-name-cell">

                                <?php if (!empty($row['image_url'])): ?>
                                    <img src="<?= e($row['image_url']) ?>"
                                         alt="Opportunity"
                                         class="opp-image"
                                         onerror="this.style.display='none';">
                                <?php else: ?>
                                    <div class="opp-image-placeholder">
                                        <?= e(strtoupper(substr($row['title'], 0, 1))) ?>
                                    </div>
                                <?php endif; ?>

                                <div>
                                    <strong><?= e($row['title']) ?></strong>
                                    <span><?= e($row['organization'] ?: 'Independent opportunity') ?></span>
                                </div>
                            </div>
                        </td>

                        <td><?= e($row['opportunity_type'] ?: 'Not specified') ?></td>

                        <td><?= e($row['location'] ?: 'Not specified') ?></td>

                        <td><?= e($row['mode']) ?></td>

                        <td>
                            <?= $row['deadline']
                                ? e(date('d M Y', strtotime($row['deadline'])))
                                : 'No deadline' ?>
                        </td>

                        <td>
                            <span class="opp-status <?= $row['status'] === 'Active' ? 'opp-active' : 'opp-inactive' ?>">
                                <?= e($row['status']) ?>
                            </span>
                        </td>

                        <td>
                            <div class="opp-actions">

                                <button type="button" class="opp-edit-btn"
                                    onclick='editOpportunity(<?= json_encode(
                                        $row,
                                        JSON_HEX_TAG | JSON_HEX_APOS |
                                        JSON_HEX_AMP | JSON_HEX_QUOT
                                    ) ?>)'>Edit</button>

                                <form method="POST">
                                    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                                    <input type="hidden" name="opportunity_id" value="<?= (int)$row['id'] ?>">
                                    <input type="hidden" name="current_search" value="<?= e($search) ?>">
                                    <input type="hidden" name="new_status"
                                        value="<?= $row['status'] === 'Active' ? 'Inactive' : 'Active' ?>">

                                    <button type="submit" name="action" value="toggle"
                                            class="opp-toggle-btn">
                                        <?= $row['status'] === 'Active' ? 'Deactivate' : 'Activate' ?>
                                    </button>
                                </form>

                                <form method="POST"
                                      onsubmit="return confirm('Permanently delete this opportunity?');">
                                    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                                    <input type="hidden" name="opportunity_id" value="<?= (int)$row['id'] ?>">
                                    <input type="hidden" name="current_search" value="<?= e($search) ?>">

                                    <button type="submit" name="action" value="delete"
                                            class="opp-delete-btn">Delete</button>
                                </form>

                            </div>
                        </td>
                    </tr>

                <?php endwhile; ?>

            <?php else: ?>

                <tr>
                    <td colspan="7" class="opp-empty">
                        <strong>No opportunities found</strong>
                        <p>
                            <?= $search !== ''
                                ? 'Try another search keyword.'
                                : 'Add your first opportunity to get started.' ?>
                        </p>
                    </td>
                </tr>

            <?php endif; ?>

            </tbody>
        </table>
    </div>
</div>

<!-- Add / Edit Modal -->
<div class="opp-modal" id="oppModal">
    <div class="opp-modal-content">

        <div class="opp-modal-header">
            <div>
                <span>OPPORTUNITY MANAGEMENT</span>
                <h2 id="oppModalTitle">Add Opportunity</h2>
            </div>

            <button type="button" class="opp-close"
                    onclick="closeOppModal()">×</button>
        </div>

        <form method="POST" id="oppForm">

            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="opportunity_id" id="oppId" value="0">
            <input type="hidden" name="current_search" value="<?= e($search) ?>">

            <div class="opp-form-grid">

                <div class="opp-form-group full">
                    <label>Opportunity Title *</label>
                    <input type="text" name="title" id="oppTitle"
                           maxlength="200" required placeholder="Enter opportunity title">
                </div>

                <div class="opp-form-group full">
                    <label>Organization</label>
                    <input type="text" name="organization" id="oppOrganization"
                           maxlength="180" placeholder="Enter organization name">
                </div>

                <div class="opp-form-group">
                    <label>Opportunity Type</label>
                    <select name="opportunity_type" id="oppType">
                        <option value="">Select type</option>
                        <option value="Internship">Internship</option>
                        <option value="Scholarship">Scholarship</option>
                        <option value="Competition">Competition</option>
                        <option value="Fellowship">Fellowship</option>
                        <option value="Job">Job</option>
                        <option value="Grant">Grant</option>
                        <option value="Training">Training</option>
                        <option value="Other">Other</option>
                    </select>
                </div>

                <div class="opp-form-group">
                    <label>Mode</label>
                    <select name="mode" id="oppMode">
                        <option value="Online">Online</option>
                        <option value="Offline">Offline</option>
                        <option value="Hybrid">Hybrid</option>
                    </select>
                </div>

                <div class="opp-form-group full">
                    <label>Location</label>
                    <input type="text" name="location" id="oppLocation"
                           maxlength="150" placeholder="City or Online">
                </div>

                <div class="opp-form-group">
                    <label>Application Deadline</label>
                    <input type="date" name="deadline" id="oppDeadline">
                </div>

                <div class="opp-form-group">
                    <label>Status</label>
                    <select name="status" id="oppStatus">
                        <option value="Active">Active</option>
                        <option value="Inactive">Inactive</option>
                    </select>
                </div>

                <div class="opp-form-group full">
                    <label>Application Link</label>
                    <input type="url" name="application_link" id="oppApplication"
                           maxlength="500" placeholder="https://example.com/apply">
                </div>

                <div class="opp-form-group full">
                    <label>Image URL</label>
                    <input type="url" name="image_url" id="oppImage"
                           maxlength="500" placeholder="https://example.com/image.jpg">
                </div>

                <div class="opp-form-group full">
                    <label>Description</label>
                    <textarea name="description" id="oppDescription"
                              rows="4" placeholder="Describe this opportunity..."></textarea>
                </div>

            </div>

            <div class="opp-form-footer">
                <button type="button" class="opp-cancel-btn"
                        onclick="closeOppModal()">Cancel</button>

                <button type="submit" class="opp-save-btn" id="oppSaveBtn">
                    Save Opportunity
                </button>
            </div>

        </form>
    </div>
</div>

<script>
function openOppModal() {
    document.getElementById('oppForm').reset();
    document.getElementById('oppId').value = 0;
    document.getElementById('oppMode').value = 'Online';
    document.getElementById('oppStatus').value = 'Active';
    document.getElementById('oppModalTitle').textContent = 'Add Opportunity';
    document.getElementById('oppSaveBtn').textContent = 'Save Opportunity';
    document.getElementById('oppModal').classList.add('show');
}

function editOpportunity(data) {
    document.getElementById('oppId').value = data.id;
    document.getElementById('oppTitle').value = data.title || '';
    document.getElementById('oppOrganization').value = data.organization || '';
    document.getElementById('oppType').value = data.opportunity_type || '';
    document.getElementById('oppMode').value = data.mode || 'Online';
    document.getElementById('oppLocation').value = data.location || '';
    document.getElementById('oppDeadline').value = data.deadline || '';
    document.getElementById('oppApplication').value = data.application_link || '';
    document.getElementById('oppImage').value = data.image_url || '';
    document.getElementById('oppDescription').value = data.description || '';
    document.getElementById('oppStatus').value = data.status || 'Active';

    document.getElementById('oppModalTitle').textContent = 'Edit Opportunity';
    document.getElementById('oppSaveBtn').textContent = 'Update Opportunity';
    document.getElementById('oppModal').classList.add('show');
}

function closeOppModal() {
    document.getElementById('oppModal').classList.remove('show');
}

document.getElementById('oppModal').addEventListener('click', function(event) {
    if (event.target === this) closeOppModal();
});
</script>

<?php
$stmt->close();
include 'includes/footer.php';
?>
