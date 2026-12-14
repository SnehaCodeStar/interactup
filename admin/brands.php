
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

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function validBrandUrl($url) {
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
        $_SESSION['brand_error'] = "Invalid request. Please try again.";
    } else {

        $action = $_POST['action'] ?? '';
        $searchRedirect = trim($_POST['current_search'] ?? '');

        if ($action === 'save') {

            $id = (int)($_POST['brand_id'] ?? 0);
            $name = trim($_POST['brand_name'] ?? '');
            $industry = trim($_POST['industry'] ?? '');
            $city = trim($_POST['city'] ?? '');
            $state = trim($_POST['state'] ?? 'Gujarat');
            $email = trim($_POST['email'] ?? '');
            $phone = trim($_POST['phone'] ?? '');
            $website = trim($_POST['website'] ?? '');
            $logo = trim($_POST['logo_url'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $status = $_POST['status'] ?? 'Active';

            if ($name === '' || mb_strlen($name) > 180) {
                $_SESSION['brand_error'] = "Please enter a valid brand name.";
            } elseif (
                mb_strlen($industry) > 120 ||
                mb_strlen($city) > 100 ||
                mb_strlen($state) > 100
            ) {
                $_SESSION['brand_error'] = "One or more fields exceed the allowed length.";
            } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $_SESSION['brand_error'] = "Please enter a valid email address.";
            } elseif (mb_strlen($phone) > 20) {
                $_SESSION['brand_error'] = "Phone number is too long.";
            } elseif (!validBrandUrl($website) || !validBrandUrl($logo)) {
                $_SESSION['brand_error'] = "Enter valid HTTP or HTTPS URLs.";
            } elseif (!in_array($status, ['Active', 'Inactive'], true)) {
                $_SESSION['brand_error'] = "Invalid brand status.";
            } else {

                if ($id > 0) {
                    $stmt = $conn->prepare("
                        UPDATE brands
                        SET brand_name=?, industry=?, city=?, state=?,
                            email=?, phone=?, website=?, logo_url=?,
                            description=?, status=?
                        WHERE id=?
                    ");

                    $stmt->bind_param(
                        "ssssssssssi",
                        $name, $industry, $city, $state,
                        $email, $phone, $website, $logo,
                        $description, $status, $id
                    );
                } else {
                    $stmt = $conn->prepare("
                        INSERT INTO brands
                        (brand_name, industry, city, state, email,
                         phone, website, logo_url, description, status)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ");

                    $stmt->bind_param(
                        "ssssssssss",
                        $name, $industry, $city, $state,
                        $email, $phone, $website, $logo,
                        $description, $status
                    );
                }

                if ($stmt->execute()) {
                    $_SESSION['brand_success'] = $id > 0
                        ? "Brand updated successfully."
                        : "New brand added successfully.";
                } else {
                    $_SESSION['brand_error'] = "Unable to save brand. Please try again.";
                }

                $stmt->close();
            }
        }

        elseif ($action === 'toggle') {

            $id = (int)($_POST['brand_id'] ?? 0);
            $newStatus = $_POST['new_status'] ?? '';

            if ($id > 0 && in_array($newStatus, ['Active', 'Inactive'], true)) {
                $stmt = $conn->prepare(
                    "UPDATE brands SET status=? WHERE id=?"
                );
                $stmt->bind_param("si", $newStatus, $id);

                if ($stmt->execute()) {
                    $_SESSION['brand_success'] = "Brand status updated.";
                } else {
                    $_SESSION['brand_error'] = "Unable to update brand status.";
                }

                $stmt->close();
            } else {
                $_SESSION['brand_error'] = "Invalid status request.";
            }
        }

        elseif ($action === 'delete') {

            $id = (int)($_POST['brand_id'] ?? 0);

            if ($id > 0) {
                $stmt = $conn->prepare("DELETE FROM brands WHERE id=?");
                $stmt->bind_param("i", $id);

                if ($stmt->execute() && $stmt->affected_rows > 0) {
                    $_SESSION['brand_success'] = "Brand deleted successfully.";
                } else {
                    $_SESSION['brand_error'] = "Brand could not be deleted.";
                }

                $stmt->close();
            }
        }
    }

    $url = 'brands.php';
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
        SELECT * FROM brands
        WHERE brand_name LIKE ?
           OR industry LIKE ?
           OR city LIKE ?
           OR state LIKE ?
        ORDER BY created_at DESC
    ");

    $stmt->bind_param("ssss", $term, $term, $term, $term);
} else {
    $stmt = $conn->prepare("
        SELECT * FROM brands ORDER BY created_at DESC
    ");
}

$stmt->execute();
$brands = $stmt->get_result();

$total = (int)$conn->query(
    "SELECT COUNT(*) AS total FROM brands"
)->fetch_assoc()['total'];

$active = (int)$conn->query(
    "SELECT COUNT(*) AS total FROM brands WHERE status='Active'"
)->fetch_assoc()['total'];

$inactive = (int)$conn->query(
    "SELECT COUNT(*) AS total FROM brands WHERE status='Inactive'"
)->fetch_assoc()['total'];

$success = $_SESSION['brand_success'] ?? '';
$error = $_SESSION['brand_error'] ?? '';

unset($_SESSION['brand_success'], $_SESSION['brand_error']);

include 'includes/header.php';
?>

<div class="admin-page-header">
    <div>
        <span class="admin-page-eyebrow">ECOSYSTEM MANAGEMENT</span>
        <h1>Brands</h1>
        <p>Manage brands and business partners across InteractUp.</p>
    </div>

    <button class="brand-add-btn" onclick="openBrandModal()" type="button">
        + Add Brand
    </button>
</div>

<?php if ($success): ?>
    <div class="admin-alert admin-alert-success"><?= e($success) ?></div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="admin-alert admin-alert-error"><?= e($error) ?></div>
<?php endif; ?>

<!-- Statistics -->
<div class="brand-stats-grid">

    <div class="brand-stat-card">
        <span>Total Brands</span>
        <h2><?= $total ?></h2>
        <small>All registered brands</small>
    </div>

    <div class="brand-stat-card">
        <span>Active Brands</span>
        <h2><?= $active ?></h2>
        <small>Currently active</small>
    </div>

    <div class="brand-stat-card">
        <span>Inactive Brands</span>
        <h2><?= $inactive ?></h2>
        <small>Currently inactive</small>
    </div>

</div>

<!-- Brand Directory -->
<div class="brand-panel">

    <div class="brand-panel-heading">
        <div>
            <h2>Brand Directory</h2>
            <p>View and manage all registered brands.</p>
        </div>

        <form method="GET" class="brand-search">
            <input
                type="text"
                name="search"
                value="<?= e($search) ?>"
                placeholder="Search brand, industry, city..."
            >
            <button type="submit">Search</button>

            <?php if ($search !== ''): ?>
                <a href="brands.php">Clear</a>
            <?php endif; ?>
        </form>
    </div>

    <div class="brand-table-wrap">
        <table class="brand-table">
            <thead>
                <tr>
                    <th>Brand</th>
                    <th>Industry</th>
                    <th>Location</th>
                    <th>Contact</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>

            <?php if ($brands->num_rows > 0): ?>

                <?php while ($row = $brands->fetch_assoc()): ?>

                    <tr>
                        <td>
                            <div class="brand-name-cell">
                                <?php if (!empty($row['logo_url'])): ?>
                                    <img
                                        src="<?= e($row['logo_url']) ?>"
                                        alt="Brand logo"
                                        class="brand-logo"
                                        onerror="this.style.display='none';"
                                    >
                                <?php else: ?>
                                    <div class="brand-logo-placeholder">
                                        <?= e(strtoupper(substr($row['brand_name'], 0, 1))) ?>
                                    </div>
                                <?php endif; ?>

                                <div>
                                    <strong><?= e($row['brand_name']) ?></strong>
                                    <span><?= e($row['email'] ?: 'No email added') ?></span>
                                </div>
                            </div>
                        </td>

                        <td><?= e($row['industry'] ?: 'Not specified') ?></td>

                        <td>
                            <?= e($row['city'] ?: 'Not specified') ?>,
                            <?= e($row['state'] ?: '') ?>
                        </td>

                        <td><?= e($row['phone'] ?: 'Not provided') ?></td>

                        <td>
                            <span class="brand-status <?= $row['status'] === 'Active' ? 'brand-active' : 'brand-inactive' ?>">
                                <?= e($row['status']) ?>
                            </span>
                        </td>

                        <td>
                            <div class="brand-actions">

                                <button
                                    type="button"
                                    class="brand-edit-btn"
                                    onclick='editBrand(<?= json_encode(
                                        $row,
                                        JSON_HEX_TAG | JSON_HEX_APOS |
                                        JSON_HEX_AMP | JSON_HEX_QUOT
                                    ) ?>)'
                                >Edit</button>

                                <form method="POST">
                                    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                                    <input type="hidden" name="brand_id" value="<?= (int)$row['id'] ?>">
                                    <input type="hidden" name="current_search" value="<?= e($search) ?>">
                                    <input type="hidden" name="new_status" value="<?= $row['status'] === 'Active' ? 'Inactive' : 'Active' ?>">

                                    <button type="submit" name="action" value="toggle" class="brand-toggle-btn">
                                        <?= $row['status'] === 'Active' ? 'Deactivate' : 'Activate' ?>
                                    </button>
                                </form>

                                <form method="POST"
                                      onsubmit="return confirm('Permanently delete this brand?');">
                                    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                                    <input type="hidden" name="brand_id" value="<?= (int)$row['id'] ?>">
                                    <input type="hidden" name="current_search" value="<?= e($search) ?>">

                                    <button type="submit" name="action" value="delete" class="brand-delete-btn">
                                        Delete
                                    </button>
                                </form>

                            </div>
                        </td>
                    </tr>

                <?php endwhile; ?>

            <?php else: ?>

                <tr>
                    <td colspan="6" class="brand-empty">
                        <strong>No brands found</strong>
                        <p>
                            <?= $search !== ''
                                ? 'Try another search keyword.'
                                : 'Add your first brand to get started.' ?>
                        </p>
                    </td>
                </tr>

            <?php endif; ?>

            </tbody>
        </table>
    </div>
</div>

<!-- Add / Edit Modal -->
<div class="brand-modal" id="brandModal">
    <div class="brand-modal-content">

        <div class="brand-modal-header">
            <div>
                <span>BRAND MANAGEMENT</span>
                <h2 id="brandModalTitle">Add New Brand</h2>
            </div>

            <button type="button" class="brand-close"
                    onclick="closeBrandModal()">×</button>
        </div>

        <form method="POST" id="brandForm">

            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="brand_id" id="brandId" value="0">
            <input type="hidden" name="current_search" value="<?= e($search) ?>">

            <div class="brand-form-grid">

                <div class="brand-form-group full">
                    <label>Brand Name *</label>
                    <input type="text" name="brand_name" id="brandName"
                           maxlength="180" required placeholder="Enter brand name">
                </div>

                <div class="brand-form-group">
                    <label>Industry</label>
                    <input type="text" name="industry" id="brandIndustry"
                           maxlength="120" placeholder="e.g. Technology">
                </div>

                <div class="brand-form-group">
                    <label>City</label>
                    <input type="text" name="city" id="brandCity"
                           maxlength="100" placeholder="Enter city">
                </div>

                <div class="brand-form-group">
                    <label>State</label>
                    <input type="text" name="state" id="brandState"
                           maxlength="100" value="Gujarat">
                </div>

                <div class="brand-form-group">
                    <label>Email Address</label>
                    <input type="email" name="email" id="brandEmail"
                           maxlength="150" placeholder="brand@example.com">
                </div>

                <div class="brand-form-group">
                    <label>Phone Number</label>
                    <input type="text" name="phone" id="brandPhone"
                           maxlength="20" placeholder="Enter phone number">
                </div>

                <div class="brand-form-group full">
                    <label>Official Website</label>
                    <input type="url" name="website" id="brandWebsite"
                           maxlength="255" placeholder="https://example.com">
                </div>

                <div class="brand-form-group full">
                    <label>Brand Logo URL</label>
                    <input type="url" name="logo_url" id="brandLogo"
                           maxlength="500" placeholder="https://example.com/logo.png">
                </div>

                <div class="brand-form-group full">
                    <label>Description</label>
                    <textarea name="description" id="brandDescription"
                              rows="4" placeholder="Write about this brand..."></textarea>
                </div>

                <div class="brand-form-group full">
                    <label>Status</label>
                    <select name="status" id="brandStatus">
                        <option value="Active">Active</option>
                        <option value="Inactive">Inactive</option>
                    </select>
                </div>

            </div>

            <div class="brand-form-footer">
                <button type="button" class="brand-cancel-btn"
                        onclick="closeBrandModal()">Cancel</button>

                <button type="submit" class="brand-save-btn" id="brandSaveBtn">
                    Save Brand
                </button>
            </div>

        </form>
    </div>
</div>

<script>
function openBrandModal() {
    document.getElementById('brandForm').reset();
    document.getElementById('brandId').value = 0;
    document.getElementById('brandState').value = 'Gujarat';
    document.getElementById('brandStatus').value = 'Active';
    document.getElementById('brandModalTitle').textContent = 'Add New Brand';
    document.getElementById('brandSaveBtn').textContent = 'Save Brand';
    document.getElementById('brandModal').classList.add('show');
}

function editBrand(data) {
    document.getElementById('brandId').value = data.id;
    document.getElementById('brandName').value = data.brand_name || '';
    document.getElementById('brandIndustry').value = data.industry || '';
    document.getElementById('brandCity').value = data.city || '';
    document.getElementById('brandState').value = data.state || '';
    document.getElementById('brandEmail').value = data.email || '';
    document.getElementById('brandPhone').value = data.phone || '';
    document.getElementById('brandWebsite').value = data.website || '';
    document.getElementById('brandLogo').value = data.logo_url || '';
    document.getElementById('brandDescription').value = data.description || '';
    document.getElementById('brandStatus').value = data.status || 'Active';

    document.getElementById('brandModalTitle').textContent = 'Edit Brand';
    document.getElementById('brandSaveBtn').textContent = 'Update Brand';
    document.getElementById('brandModal').classList.add('show');
}

function closeBrandModal() {
    document.getElementById('brandModal').classList.remove('show');
}

document.getElementById('brandModal').addEventListener('click', function(event) {
    if (event.target === this) closeBrandModal();
});
</script>

<?php
$stmt->close();
include 'includes/footer.php';
?>
