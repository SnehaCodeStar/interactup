
<?php
session_start();
require_once '../config/db.php';

// Admin authentication
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

$adminId = (int) $_SESSION['admin_id'];

$check = $conn->prepare("SELECT id, role, status FROM admins WHERE id = ?");
$check->bind_param("i", $adminId);
$check->execute();
$currentAdmin = $check->get_result()->fetch_assoc();

if (!$currentAdmin || $currentAdmin['status'] !== 'Active') {
    session_destroy();
    header("Location: login.php");
    exit;
}

// CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION['csrf_token'];
$success = "";
$error = "";

// Delete message
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_message'])) {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($csrfToken, $_POST['csrf_token'])
    ) {
        $error = "Invalid request. Please try again.";
    } else {
        $messageId = (int) $_POST['message_id'];

        $delete = $conn->prepare("DELETE FROM contact_messages WHERE id = ?");
        $delete->bind_param("i", $messageId);

        if ($delete->execute() && $delete->affected_rows > 0) {
            $success = "Message deleted successfully.";
        } else {
            $error = "Message could not be deleted.";
        }

        $delete->close();
    }
}

// Search messages
$search = trim($_GET['search'] ?? '');

if ($search !== '') {
    $term = "%".$search."%";

    $stmt = $conn->prepare("
        SELECT id, name, email, subject, message, created_at
        FROM contact_messages
        WHERE name LIKE ?
           OR email LIKE ?
           OR subject LIKE ?
           OR message LIKE ?
        ORDER BY created_at DESC
    ");

    $stmt->bind_param("ssss", $term, $term, $term, $term);
} else {
    $stmt = $conn->prepare("
        SELECT id, name, email, subject, message, created_at
        FROM contact_messages
        ORDER BY created_at DESC
    ");
}

$stmt->execute();
$messages = $stmt->get_result();

// Total messages
$countResult = $conn->query("SELECT COUNT(*) AS total FROM contact_messages");
$totalMessages = (int) $countResult->fetch_assoc()['total'];

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

include 'includes/header.php';
?>

<div class="admin-page-header">
    <div>
        <span class="admin-page-eyebrow">COMMUNICATION</span>
        <h1>Contact Messages</h1>
        <p>Manage and review messages received from your website.</p>
    </div>
</div>

<?php if ($success): ?>
    <div class="admin-alert admin-alert-success">
        <?= e($success) ?>
    </div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="admin-alert admin-alert-error">
        <?= e($error) ?>
    </div>
<?php endif; ?>

<div class="message-overview-card">
    <div>
        <span>Total Messages</span>
        <h2><?= $totalMessages ?></h2>
        <p>Messages received through the contact form</p>
    </div>
    <div class="message-overview-icon">M</div>
</div>

<div class="message-management-panel">

    <div class="message-panel-heading">
        <div>
            <h2>Message Inbox</h2>
            <p>View and manage website enquiries.</p>
        </div>

        <form method="GET" class="message-search-form">
            <input
                type="text"
                name="search"
                placeholder="Search messages..."
                value="<?= e($search) ?>"
            >
            <button type="submit">Search</button>

            <?php if ($search !== ''): ?>
                <a href="messages.php">Clear</a>
            <?php endif; ?>
        </form>
    </div>

    <div class="message-table-wrap">
        <table class="message-table">
            <thead>
                <tr>
                    <th>Sender</th>
                    <th>Subject</th>
                    <th>Received</th>
                    <th>Message</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>
            <?php if ($messages->num_rows > 0): ?>

                <?php while ($row = $messages->fetch_assoc()): ?>
                    <tr>
                        <td>
                            <div class="message-sender">
                                <strong><?= e($row['name']) ?></strong>
                                <span><?= e($row['email']) ?></span>
                            </div>
                        </td>

                        <td>
                            <strong><?= e($row['subject']) ?></strong>
                        </td>

                        <td>
                            <?= e(date('d M Y', strtotime($row['created_at']))) ?>
                            <small class="message-time">
                                <?= e(date('h:i A', strtotime($row['created_at']))) ?>
                            </small>
                        </td>

                        <td>
                            <span class="message-preview">
                                <?= e(mb_strimwidth($row['message'], 0, 55, '...')) ?>
                            </span>
                        </td>

                        <td>
                            <div class="message-actions">
                                <button
                                    type="button"
                                    class="message-view-btn"
                                    onclick="viewMessage(
                                        <?= htmlspecialchars(json_encode($row['name']), ENT_QUOTES, 'UTF-8') ?>,
                                        <?= htmlspecialchars(json_encode($row['email']), ENT_QUOTES, 'UTF-8') ?>,
                                        <?= htmlspecialchars(json_encode($row['subject']), ENT_QUOTES, 'UTF-8') ?>,
                                        <?= htmlspecialchars(json_encode($row['message']), ENT_QUOTES, 'UTF-8') ?>,
                                        <?= htmlspecialchars(json_encode(date('d M Y, h:i A', strtotime($row['created_at']))), ENT_QUOTES, 'UTF-8') ?>
                                    )"
                                >View</button>

                                <form method="POST"
                                      onsubmit="return confirm('Are you sure you want to delete this message?');">
                                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                    <input type="hidden" name="message_id" value="<?= (int)$row['id'] ?>">
                                    <button type="submit" name="delete_message"
                                            class="message-delete-btn">
                                        Delete
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endwhile; ?>

            <?php else: ?>
                <tr>
                    <td colspan="5" class="message-empty">
                        <strong>No messages found</strong>
                        <p>
                            <?= $search !== ''
                                ? 'Try another search keyword.'
                                : 'Messages submitted through your website will appear here.' ?>
                        </p>
                    </td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Message Detail Modal -->
<div class="message-modal" id="messageModal">
    <div class="message-modal-content">

        <div class="message-modal-header">
            <div>
                <span>MESSAGE DETAILS</span>
                <h2>Contact Enquiry</h2>
            </div>
            <button type="button" onclick="closeMessage()" class="message-modal-close">×</button>
        </div>

        <div class="message-detail">
            <label>Sender Name</label>
            <p id="detailName"></p>

            <label>Email Address</label>
            <p id="detailEmail"></p>

            <label>Subject</label>
            <p id="detailSubject"></p>

            <label>Received On</label>
            <p id="detailDate"></p>

            <label>Message</label>
            <div id="detailMessage" class="message-full-text"></div>
        </div>

        <div class="message-modal-footer">
            <a id="replyEmail" href="#" class="message-reply-btn">Reply via Email</a>
            <button type="button" onclick="closeMessage()">Close</button>
        </div>

    </div>
</div>

<script>
function viewMessage(name, email, subject, message, date) {
    document.getElementById('detailName').textContent = name;
    document.getElementById('detailEmail').textContent = email;
    document.getElementById('detailSubject').textContent = subject;
    document.getElementById('detailDate').textContent = date;
    document.getElementById('detailMessage').textContent = message;

    document.getElementById('replyEmail').href =
        'mailto:' + encodeURIComponent(email);

    document.getElementById('messageModal').classList.add('show');
}

function closeMessage() {
    document.getElementById('messageModal').classList.remove('show');
}

document.getElementById('messageModal').addEventListener('click', function(event) {
    if (event.target === this) {
        closeMessage();
    }
});
</script>

<?php
$stmt->close();
include 'includes/footer.php';
?>
