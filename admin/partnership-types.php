
<?php
session_start();
require_once '../config/db.php';

/* ADMIN AUTHENTICATION */
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

$adminId = (int)$_SESSION['admin_id'];

$check = $conn->prepare("SELECT id, status FROM admins WHERE id=?");
$check->bind_param("i", $adminId);
$check->execute();
$admin = $check->get_result()->fetch_assoc();
$check->close();

if (!$admin || $admin['status'] !== 'Active') {
    session_destroy();
    header("Location: login.php");
    exit;
}

/* CSRF */
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$csrf = $_SESSION['csrf_token'];

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function validPartnershipUrl($url) {
    if ($url === '') return true;

    return filter_var($url, FILTER_VALIDATE_URL) !== false
        && in_array(
            strtolower(parse_url($url, PHP_URL_SCHEME) ?? ''),
            ['http', 'https'],
            true
        );
}

/* POST ACTIONS */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $searchRedirect = trim($_POST['current_search'] ?? '');

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($csrf, $_POST['csrf_token'])
    ) {
        $_SESSION['ptype_error'] = "Invalid request. Please try again.";
    } else {

        $action = $_POST['action'] ?? '';

        /* ADD / EDIT */
        if ($action === 'save') {

            $id = (int)($_POST['partnership_id'] ?? 0);
            $partnerType = trim($_POST['partner_type'] ?? '');
            $categoryLabel = trim($_POST['category_label'] ?? '');
            $title = trim($_POST['title'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $imageUrl = trim($_POST['image_url'] ?? '');
            $benefits = trim($_POST['benefits'] ?? '');
            $sortOrder = filter_var(
                $_POST['sort_order'] ?? 0,
                FILTER_VALIDATE_INT
            );
            $status = $_POST['status'] ?? 'Active';

            if ($partnerType === '' || mb_strlen($partnerType) > 100) {
                $_SESSION['ptype_error'] = "Enter a valid partnership category.";
            } elseif (mb_strlen($categoryLabel) > 120) {
                $_SESSION['ptype_error'] = "Category label is too long.";
            } elseif ($title === '' || mb_strlen($title) > 180) {
                $_SESSION['ptype_error'] = "Enter a valid partnership title.";
            } elseif (mb_strlen($description) > 10000 || mb_strlen($benefits) > 10000) {
                $_SESSION['ptype_error'] = "Description or benefits are too long.";
            } elseif (!validPartnershipUrl($imageUrl)) {
                $_SESSION['ptype_error'] = "Enter a valid HTTP or HTTPS image URL.";
            } elseif ($sortOrder === false || $sortOrder < 0) {
                $_SESSION['ptype_error'] = "Enter a valid sort order.";
            } elseif (!in_array($status, ['Active', 'Inactive'], true)) {
                $_SESSION['ptype_error'] = "Invalid status selected.";
            } else {

                if ($id > 0) {

                    $stmt = $conn->prepare("
                        UPDATE partnership_types
                        SET partner_type=?, category_label=?, title=?,
                            description=?, image_url=?, benefits=?,
                            sort_order=?, status=?
                        WHERE id=?
                    ");

                    $stmt->bind_param(
                        "ssssssisi",
                        $partnerType,
                        $categoryLabel,
                        $title,
                        $description,
                        $imageUrl,
                        $benefits,
                        $sortOrder,
                        $status,
                        $id
                    );

                } else {

                    $stmt = $conn->prepare("
                        INSERT INTO partnership_types
                        (partner_type, category_label, title, description,
                         image_url, benefits, sort_order, status)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                    ");

                    $stmt->bind_param(
                        "ssssssis",
                        $partnerType,
                        $categoryLabel,
                        $title,
                        $description,
                        $imageUrl,
                        $benefits,
                        $sortOrder,
                        $status
                    );
                }

                if ($stmt && $stmt->execute()) {
                    $_SESSION['ptype_success'] = $id > 0
                        ? "Partnership type updated successfully."
                        : "Partnership type added successfully.";
                } else {
                    $_SESSION['ptype_error'] = "Unable to save partnership type.";
                }

                if ($stmt) {
                    $stmt->close();
                }
            }
        }

        /* ACTIVATE / DEACTIVATE */
        elseif ($action === 'toggle') {

            $id = (int)($_POST['partnership_id'] ?? 0);
            $newStatus = $_POST['new_status'] ?? '';

            if ($id > 0 && in_array($newStatus, ['Active', 'Inactive'], true)) {

                $stmt = $conn->prepare("
                    UPDATE partnership_types SET status=? WHERE id=?
                ");
                $stmt->bind_param("si", $newStatus, $id);

                if ($stmt->execute() && $stmt->affected_rows >= 0) {
                    $_SESSION['ptype_success'] = "Partnership type status updated.";
                } else {
                    $_SESSION['ptype_error'] = "Unable to update status.";
                }

                $stmt->close();

            } else {
                $_SESSION['ptype_error'] = "Invalid status request.";
            }
        }

        /* DELETE */
        elseif ($action === 'delete') {

            $id = (int)($_POST['partnership_id'] ?? 0);

            if ($id > 0) {

                $stmt = $conn->prepare("
                    DELETE FROM partnership_types WHERE id=?
                ");
                $stmt->bind_param("i", $id);

                if ($stmt->execute() && $stmt->affected_rows > 0) {
                    $_SESSION['ptype_success'] = "Partnership type deleted successfully.";
                } else {
                    $_SESSION['ptype_error'] = "Unable to delete partnership type.";
                }

                $stmt->close();

            } else {
                $_SESSION['ptype_error'] = "Invalid delete request.";
            }
        }
    }

    $url = 'partnership-types.php';

    if ($searchRedirect !== '') {
        $url .= '?search=' . urlencode($searchRedirect);
    }

    header("Location: " . $url);
    exit;
}

/* SEARCH */
$search = trim($_GET['search'] ?? '');

if ($search !== '') {

    $term = '%' . $search . '%';

    $stmt = $conn->prepare("
        SELECT *
        FROM partnership_types
        WHERE partner_type LIKE ?
           OR category_label LIKE ?
           OR title LIKE ?
           OR description LIKE ?
        ORDER BY sort_order ASC, created_at DESC
    ");

    $stmt->bind_param("ssss", $term, $term, $term, $term);

} else {

    $stmt = $conn->prepare("
        SELECT *
        FROM partnership_types
        ORDER BY sort_order ASC, created_at DESC
    ");
}

$stmt->execute();
$partnershipTypes = $stmt->get_result();

/* STATISTICS */
$total = (int)$conn->query("
    SELECT COUNT(*) AS total FROM partnership_types
")->fetch_assoc()['total'];

$active = (int)$conn->query("
    SELECT COUNT(*) AS total
    FROM partnership_types WHERE status='Active'
")->fetch_assoc()['total'];

$inactive = (int)$conn->query("
    SELECT COUNT(*) AS total
    FROM partnership_types WHERE status='Inactive'
")->fetch_assoc()['total'];

/* FLASH MESSAGES */
$success = $_SESSION['ptype_success'] ?? '';
$error = $_SESSION['ptype_error'] ?? '';

unset($_SESSION['ptype_success'], $_SESSION['ptype_error']);

include 'includes/header.php';
?>

<div class="admin-page-header">
    <div>
        <span class="admin-page-eyebrow">WEBSITE CONTENT MANAGEMENT</span>
        <h1>Partnership Types</h1>
        <p>Manage the partnership categories displayed on the public website.</p>
    </div>

    <button type="button" class="ptype-add-btn" onclick="openPtypeModal()">
        + Add Partnership Type
    </button>
</div>

<?php if ($success): ?>
    <div class="admin-alert admin-alert-success"><?= e($success) ?></div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="admin-alert admin-alert-error"><?= e($error) ?></div>
<?php endif; ?>

<!-- STATISTICS -->
<div class="ptype-stats-grid">

    <div class="ptype-stat-card">
        <span>Total Partnership Types</span>
        <h2><?= $total ?></h2>
        <small>All categories</small>
    </div>

    <div class="ptype-stat-card">
        <span>Active Types</span>
        <h2><?= $active ?></h2>
        <small>Visible on website</small>
    </div>

    <div class="ptype-stat-card">
        <span>Inactive Types</span>
        <h2><?= $inactive ?></h2>
        <small>Hidden from website</small>
    </div>

</div>

<!-- DIRECTORY -->
<div class="ptype-panel">

    <div class="ptype-panel-heading">
        <div>
            <h2>Partnership Directory</h2>
            <p>Manage titles, images, descriptions and benefits.</p>
        </div>

        <form method="GET" class="ptype-search">
            <input
                type="text"
                name="search"
                value="<?= e($search) ?>"
                placeholder="Search partnership types..."
            >

            <button type="submit">Search</button>

            <?php if ($search !== ''): ?>
                <a href="partnership-types.php">Clear</a>
            <?php endif; ?>
        </form>
    </div>

    <div class="ptype-table-wrap">
        <table class="ptype-table">

            <thead>
                <tr>
                    <th>Partnership</th>
                    <th>Category</th>
                    <th>Sort Order</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>

            <?php if ($partnershipTypes->num_rows > 0): ?>

                <?php while ($row = $partnershipTypes->fetch_assoc()): ?>

                    <tr>
                        <td>
                            <div class="ptype-name-cell">

                                <?php if (!empty($row['image_url'])): ?>
                                    <img
                                        src="<?= e($row['image_url']) ?>"
                                        alt="Partnership"
                                        class="ptype-image"
                                        onerror="this.style.display='none';"
                                    >
                                <?php else: ?>
                                    <div class="ptype-image-placeholder">P</div>
                                <?php endif; ?>

                                <div>
                                    <strong><?= e($row['title']) ?></strong>
                                    <span><?= e($row['category_label'] ?: 'No label') ?></span>
                                </div>
                            </div>
                        </td>

                        <td><?= e($row['partner_type']) ?></td>

                        <td><?= (int)$row['sort_order'] ?></td>

                        <td>
                            <span class="ptype-status <?= $row['status'] === 'Active' ? 'ptype-active' : 'ptype-inactive' ?>">
                                <?= e($row['status']) ?>
                            </span>
                        </td>

                        <td>
                            <div class="ptype-actions">

                                <button
                                    type="button"
                                    class="ptype-edit-btn"
                                    onclick='editPtype(<?= json_encode(
                                        $row,
                                        JSON_HEX_TAG | JSON_HEX_APOS |
                                        JSON_HEX_AMP | JSON_HEX_QUOT
                                    ) ?>)'
                                >Edit</button>

                                <form method="POST">
                                    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                                    <input type="hidden" name="partnership_id" value="<?= (int)$row['id'] ?>">
                                    <input type="hidden" name="current_search" value="<?= e($search) ?>">
                                    <input
                                        type="hidden"
                                        name="new_status"
                                        value="<?= $row['status'] === 'Active' ? 'Inactive' : 'Active' ?>"
                                    >

                                    <button type="submit" name="action" value="toggle" class="ptype-toggle-btn">
                                        <?= $row['status'] === 'Active' ? 'Deactivate' : 'Activate' ?>
                                    </button>
                                </form>

                                <form
                                    method="POST"
                                    onsubmit="return confirm('Permanently delete this partnership type?');"
                                >
                                    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                                    <input type="hidden" name="partnership_id" value="<?= (int)$row['id'] ?>">
                                    <input type="hidden" name="current_search" value="<?= e($search) ?>">

                                    <button type="submit" name="action" value="delete" class="ptype-delete-btn">
                                        Delete
                                    </button>
                                </form>

                            </div>
                        </td>
                    </tr>

                <?php endwhile; ?>

            <?php else: ?>

                <tr>
                    <td colspan="5" class="ptype-empty">
                        <strong>No partnership types found</strong>
                        <p>
                            <?= $search !== ''
                                ? 'Try another search keyword.'
                                : 'Add your first partnership type to get started.' ?>
                        </p>
                    </td>
                </tr>

            <?php endif; ?>

            </tbody>
        </table>
    </div>
</div>

<!-- ADD / EDIT MODAL -->
<div class="ptype-modal" id="ptypeModal">

    <div class="ptype-modal-content">

        <div class="ptype-modal-header">
            <div>
                <span>PARTNERSHIP MANAGEMENT</span>
                <h2 id="ptypeModalTitle">Add Partnership Type</h2>
            </div>

            <button type="button" class="ptype-close" onclick="closePtypeModal()">×</button>
        </div>

        <form method="POST" id="ptypeForm">

            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="partnership_id" id="ptypeId" value="0">
            <input type="hidden" name="current_search" value="<?= e($search) ?>">

            <div class="ptype-form-grid">

                <div class="ptype-form-group">
                    <label>Partnership Category *</label>
                    <input
                        type="text"
                        name="partner_type"
                        id="ptypeCategory"
                        maxlength="100"
                        required
                        placeholder="e.g. College / University"
                    >
                </div>

                <div class="ptype-form-group">
                    <label>Category Label</label>
                    <input
                        type="text"
                        name="category_label"
                        id="ptypeLabel"
                        maxlength="120"
                        placeholder="e.g. FOR INSTITUTIONS"
                    >
                </div>

                <div class="ptype-form-group full">
                    <label>Card Title *</label>
                    <input
                        type="text"
                        name="title"
                        id="ptypeTitle"
                        maxlength="180"
                        required
                        placeholder="Enter partnership title"
                    >
                </div>

                <div class="ptype-form-group full">
                    <label>Description</label>
                    <textarea
                        name="description"
                        id="ptypeDescription"
                        rows="4"
                        placeholder="Describe this partnership..."
                    ></textarea>
                </div>

                <div class="ptype-form-group full">
                    <label>Image URL</label>
                    <input
                        type="url"
                        name="image_url"
                        id="ptypeImage"
                        maxlength="500"
                        placeholder="https://example.com/image.jpg"
                    >
                </div>

                <div class="ptype-form-group full">
                    <label>Benefits / Points</label>
                    <textarea
                        name="benefits"
                        id="ptypeBenefits"
                        rows="6"
                        placeholder="Enter one benefit per line&#10;Campus chapters&#10;Student competitions&#10;Internship opportunities"
                    ></textarea>
                    <small>Enter each benefit on a separate line.</small>
                </div>

                <div class="ptype-form-group">
                    <label>Display Order</label>
                    <input
                        type="number"
                        name="sort_order"
                        id="ptypeSort"
                        min="0"
                        value="0"
                    >
                </div>

                <div class="ptype-form-group">
                    <label>Status</label>
                    <select name="status" id="ptypeStatus">
                        <option value="Active">Active</option>
                        <option value="Inactive">Inactive</option>
                    </select>
                </div>

            </div>

            <div class="ptype-form-footer">
                <button type="button" class="ptype-cancel-btn" onclick="closePtypeModal()">
                    Cancel
                </button>

                <button type="submit" class="ptype-save-btn" id="ptypeSaveBtn">
                    Save Partnership Type
                </button>
            </div>

        </form>
    </div>
</div>

<script>
function openPtypeModal() {
    document.getElementById('ptypeForm').reset();
    document.getElementById('ptypeId').value = 0;
    document.getElementById('ptypeSort').value = 0;
    document.getElementById('ptypeStatus').value = 'Active';

    document.getElementById('ptypeModalTitle').textContent = 'Add Partnership Type';
    document.getElementById('ptypeSaveBtn').textContent = 'Save Partnership Type';

    document.getElementById('ptypeModal').classList.add('show');
}

function editPtype(data) {
    document.getElementById('ptypeId').value = data.id;
    document.getElementById('ptypeCategory').value = data.partner_type || '';
    document.getElementById('ptypeLabel').value = data.category_label || '';
    document.getElementById('ptypeTitle').value = data.title || '';
    document.getElementById('ptypeDescription').value = data.description || '';
    document.getElementById('ptypeImage').value = data.image_url || '';
    document.getElementById('ptypeBenefits').value = data.benefits || '';
    document.getElementById('ptypeSort').value = data.sort_order || 0;
    document.getElementById('ptypeStatus').value = data.status || 'Active';

    document.getElementById('ptypeModalTitle').textContent = 'Edit Partnership Type';
    document.getElementById('ptypeSaveBtn').textContent = 'Update Partnership Type';

    document.getElementById('ptypeModal').classList.add('show');
}

function closePtypeModal() {
    document.getElementById('ptypeModal').classList.remove('show');
}

document.getElementById('ptypeModal').addEventListener('click', function(event) {
    if (event.target === this) {
        closePtypeModal();
    }
});
</script>

<?php
$stmt->close();
include 'includes/footer.php';
?>
