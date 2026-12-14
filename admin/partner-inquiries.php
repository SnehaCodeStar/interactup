
<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

$adminId = (int)$_SESSION['admin_id'];

$check = $conn->prepare("SELECT id, status FROM admins WHERE id = ?");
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
$success = "";
$error = "";

$allowedStatuses = ['New', 'Contacted', 'In Progress', 'Approved', 'Rejected'];

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($csrf, $_POST['csrf_token'])
    ) {
        $error = "Invalid request. Please try again.";
    } else {

        $inquiryId = (int)($_POST['inquiry_id'] ?? 0);

        if (isset($_POST['update_status'])) {

            $newStatus = $_POST['status'] ?? '';

            if (!in_array($newStatus, $allowedStatuses, true)) {
                $error = "Invalid status selected.";
            } else {
                $update = $conn->prepare(
                    "UPDATE partner_inquiries SET status = ? WHERE id = ?"
                );
                $update->bind_param("si", $newStatus, $inquiryId);

                if ($update->execute() && $update->affected_rows >= 0) {
                    $success = "Inquiry status updated successfully.";
                } else {
                    $error = "Unable to update inquiry status.";
                }

                $update->close();
            }
        }

        if (isset($_POST['delete_inquiry'])) {
            $delete = $conn->prepare(
                "DELETE FROM partner_inquiries WHERE id = ?"
            );
            $delete->bind_param("i", $inquiryId);

            if ($delete->execute() && $delete->affected_rows > 0) {
                $success = "Inquiry deleted successfully.";
            } else {
                $error = "Unable to delete inquiry.";
            }

            $delete->close();
        }
    }
}

// Search
$search = trim($_GET['search'] ?? '');

if ($search !== '') {
    $term = "%".$search."%";

    $stmt = $conn->prepare("
        SELECT id, partner_name, organization, email, phone,
               website, partner_type, interest, message, status, created_at
        FROM partner_inquiries
        WHERE partner_name LIKE ?
           OR organization LIKE ?
           OR email LIKE ?
           OR partner_type LIKE ?
           OR interest LIKE ?
        ORDER BY created_at DESC
    ");

    $stmt->bind_param(
        "sssss",
        $term, $term, $term, $term, $term
    );
} else {
    $stmt = $conn->prepare("
        SELECT id, partner_name, organization, email, phone,
               website, partner_type, interest, message, status, created_at
        FROM partner_inquiries
        ORDER BY created_at DESC
    ");
}

$stmt->execute();
$inquiries = $stmt->get_result();

// Statistics
$total = (int)$conn->query(
    "SELECT COUNT(*) AS total FROM partner_inquiries"
)->fetch_assoc()['total'];

$newCount = (int)$conn->query(
    "SELECT COUNT(*) AS total FROM partner_inquiries WHERE status = 'New'"
)->fetch_assoc()['total'];

$progressCount = (int)$conn->query(
    "SELECT COUNT(*) AS total FROM partner_inquiries WHERE status = 'In Progress'"
)->fetch_assoc()['total'];

$approvedCount = (int)$conn->query(
    "SELECT COUNT(*) AS total FROM partner_inquiries WHERE status = 'Approved'"
)->fetch_assoc()['total'];

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function statusClass($status) {
    $classes = [
        'New' => 'inquiry-status-new',
        'Contacted' => 'inquiry-status-contacted',
        'In Progress' => 'inquiry-status-progress',
        'Approved' => 'inquiry-status-approved',
        'Rejected' => 'inquiry-status-rejected'
    ];

    return $classes[$status] ?? 'inquiry-status-new';
}

include 'includes/header.php';
?>

<div class="admin-page-header">
    <div>
        <span class="admin-page-eyebrow">COMMUNICATION</span>
        <h1>Partner Inquiries</h1>
        <p>Manage organizations and partnership requests.</p>
    </div>
</div>

<?php if ($success): ?>
    <div class="admin-alert admin-alert-success"><?= e($success) ?></div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="admin-alert admin-alert-error"><?= e($error) ?></div>
<?php endif; ?>

<!-- Statistics -->
<div class="inquiry-stats-grid">

    <div class="inquiry-stat-card">
        <span>Total Inquiries</span>
        <h2><?= $total ?></h2>
        <small>All partnership requests</small>
    </div>

    <div class="inquiry-stat-card">
        <span>New Requests</span>
        <h2><?= $newCount ?></h2>
        <small>Waiting for review</small>
    </div>

    <div class="inquiry-stat-card">
        <span>In Progress</span>
        <h2><?= $progressCount ?></h2>
        <small>Currently being handled</small>
    </div>

    <div class="inquiry-stat-card">
        <span>Approved</span>
        <h2><?= $approvedCount ?></h2>
        <small>Approved partnerships</small>
    </div>

</div>

<!-- Inquiry table -->
<div class="inquiry-management-panel">

    <div class="inquiry-panel-heading">
        <div>
            <h2>Partnership Requests</h2>
            <p>Review and manage incoming inquiries.</p>
        </div>

        <form method="GET" class="inquiry-search-form">
            <input
                type="text"
                name="search"
                placeholder="Search inquiries..."
                value="<?= e($search) ?>"
            >
            <button type="submit">Search</button>

            <?php if ($search !== ''): ?>
                <a href="partner-inquiries.php">Clear</a>
            <?php endif; ?>
        </form>
    </div>

    <div class="inquiry-table-wrap">
        <table class="inquiry-table">
            <thead>
                <tr>
                    <th>Partner</th>
                    <th>Organization</th>
                    <th>Partner Type</th>
                    <th>Date</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>

            <?php if ($inquiries->num_rows > 0): ?>

                <?php while ($row = $inquiries->fetch_assoc()): ?>

                    <tr>
                        <td>
                            <div class="inquiry-partner">
                                <strong><?= e($row['partner_name']) ?></strong>
                                <span><?= e($row['email']) ?></span>
                            </div>
                        </td>

                        <td><?= e($row['organization']) ?></td>

                        <td><?= e($row['partner_type']) ?></td>

                        <td>
                            <?= e(date('d M Y', strtotime($row['created_at']))) ?>
                        </td>

                        <td>
                            <span class="inquiry-status <?= e(statusClass($row['status'])) ?>">
                                <?= e($row['status']) ?>
                            </span>
                        </td>

                        <td>
                            <div class="inquiry-actions">

                                <button
                                    type="button"
                                    class="inquiry-view-btn"
                                    onclick='viewInquiry(<?= json_encode(
                                        $row,
                                        JSON_HEX_TAG | JSON_HEX_APOS |
                                        JSON_HEX_AMP | JSON_HEX_QUOT
                                    ) ?>)'
                                >
                                    View
                                </button>

                                <form method="POST"
                                      onsubmit="return confirm('Delete this partnership inquiry?');">
                                    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                                    <input type="hidden" name="inquiry_id" value="<?= (int)$row['id'] ?>">

                                    <button type="submit"
                                            name="delete_inquiry"
                                            class="inquiry-delete-btn">
                                        Delete
                                    </button>
                                </form>

                            </div>
                        </td>
                    </tr>

                <?php endwhile; ?>

            <?php else: ?>

                <tr>
                    <td colspan="6" class="inquiry-empty">
                        <strong>No inquiries found</strong>
                        <p>
                            <?= $search !== ''
                                ? 'Try another search keyword.'
                                : 'Partnership requests will appear here.' ?>
                        </p>
                    </td>
                </tr>

            <?php endif; ?>

            </tbody>
        </table>
    </div>
</div>

<!-- Inquiry details modal -->
<div class="inquiry-modal" id="inquiryModal">
    <div class="inquiry-modal-content">

        <div class="inquiry-modal-header">
            <div>
                <span>PARTNERSHIP DETAILS</span>
                <h2>Inquiry Overview</h2>
            </div>

            <button type="button"
                    class="inquiry-close"
                    onclick="closeInquiry()">×</button>
        </div>

        <div class="inquiry-details">

            <div class="inquiry-detail-grid">
                <div>
                    <label>Contact Person</label>
                    <p id="iName"></p>
                </div>

                <div>
                    <label>Organization</label>
                    <p id="iOrganization"></p>
                </div>

                <div>
                    <label>Email Address</label>
                    <p id="iEmail"></p>
                </div>

                <div>
                    <label>Phone Number</label>
                    <p id="iPhone"></p>
                </div>

                <div>
                    <label>Partner Type</label>
                    <p id="iType"></p>
                </div>

                <div>
                    <label>Area of Interest</label>
                    <p id="iInterest"></p>
                </div>

                <div>
                    <label>Website</label>
                    <p id="iWebsite"></p>
                </div>

                <div>
                    <label>Received On</label>
                    <p id="iDate"></p>
                </div>
            </div>

            <label>Message</label>
            <div class="inquiry-full-message" id="iMessage"></div>

            <form method="POST" class="inquiry-status-form">
                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                <input type="hidden" name="inquiry_id" id="iId">

                <label for="iStatus">Update Inquiry Status</label>

                <div class="inquiry-status-controls">
                    <select name="status" id="iStatus">
                        <?php foreach ($allowedStatuses as $status): ?>
                            <option value="<?= e($status) ?>"><?= e($status) ?></option>
                        <?php endforeach; ?>
                    </select>

                    <button type="submit" name="update_status">
                        Save Status
                    </button>
                </div>
            </form>

        </div>

        <div class="inquiry-modal-footer">
            <a id="iReply" href="#" class="inquiry-reply-btn">Reply via Email</a>
            <button type="button" onclick="closeInquiry()">Close</button>
        </div>

    </div>
</div>

<script>
function viewInquiry(data) {
    document.getElementById('iName').textContent = data.partner_name || '';
    document.getElementById('iOrganization').textContent = data.organization || '';
    document.getElementById('iEmail').textContent = data.email || '';
    document.getElementById('iPhone').textContent = data.phone || '';
    document.getElementById('iType').textContent = data.partner_type || '';
    document.getElementById('iInterest').textContent = data.interest || '';
    document.getElementById('iWebsite').textContent = data.website || 'Not provided';
    document.getElementById('iDate').textContent = data.created_at || '';
    document.getElementById('iMessage').textContent = data.message || '';

    document.getElementById('iId').value = data.id;
    document.getElementById('iStatus').value = data.status || 'New';
    document.getElementById('iReply').href =
        'mailto:' + encodeURIComponent(data.email || '');

    document.getElementById('inquiryModal').classList.add('show');
}

function closeInquiry() {
    document.getElementById('inquiryModal').classList.remove('show');
}

document.getElementById('inquiryModal').addEventListener('click', function(event) {
    if (event.target === this) {
        closeInquiry();
    }
});
</script>

<?php
$stmt->close();
include 'includes/footer.php';
?>
