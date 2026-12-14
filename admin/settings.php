
<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

$adminId = (int)$_SESSION['admin_id'];

$check = $conn->prepare("SELECT id, status FROM admins WHERE id=? LIMIT 1");
$check->bind_param("i", $adminId);
$check->execute();
$admin = $check->get_result()->fetch_assoc();

if (!$admin || $admin['status'] !== 'Active') {
    session_destroy();
    header("Location: login.php");
    exit;
}

if (empty($_SESSION['settings_csrf'])) {
    $_SESSION['settings_csrf'] = bin2hex(random_bytes(32));
}

function settingEscape($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$allowedSettings = [
    'site_name',
    'site_tagline',
    'contact_email',
    'contact_phone',
    'office_address',
    'website_url',
    'facebook_url',
    'instagram_url',
    'linkedin_url',
    'youtube_url'
];

$flash = $_SESSION['settings_flash'] ?? null;
unset($_SESSION['settings_flash']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['settings_csrf'], $_POST['csrf_token'])
    ) {
        $_SESSION['settings_flash'] = [
            'type' => 'error',
            'message' => 'Security validation failed.'
        ];
        header("Location: settings.php");
        exit;
    }

    $values = [];
    foreach ($allowedSettings as $key) {
        $values[$key] = trim($_POST[$key] ?? '');
    }

    if ($values['site_name'] === '') {
        $_SESSION['settings_flash'] = [
            'type' => 'error',
            'message' => 'Website name is required.'
        ];
        header("Location: settings.php");
        exit;
    }

    if (
        $values['contact_email'] !== '' &&
        !filter_var($values['contact_email'], FILTER_VALIDATE_EMAIL)
    ) {
        $_SESSION['settings_flash'] = [
            'type' => 'error',
            'message' => 'Please enter a valid contact email.'
        ];
        header("Location: settings.php");
        exit;
    }

    $urlFields = [
        'website_url',
        'facebook_url',
        'instagram_url',
        'linkedin_url',
        'youtube_url'
    ];

    foreach ($urlFields as $field) {
        if (
            $values[$field] !== '' &&
            (
                !filter_var($values[$field], FILTER_VALIDATE_URL) ||
                !in_array(
                    strtolower(parse_url($values[$field], PHP_URL_SCHEME) ?? ''),
                    ['http', 'https'],
                    true
                )
            )
        ) {
            $_SESSION['settings_flash'] = [
                'type' => 'error',
                'message' => 'Please enter valid HTTP or HTTPS URLs.'
            ];
            header("Location: settings.php");
            exit;
        }
    }

    $conn->begin_transaction();

    try {
        $stmt = $conn->prepare(
            "INSERT INTO site_settings (setting_key, setting_value)
             VALUES (?, ?)
             ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)"
        );

        foreach ($values as $key => $value) {
            $stmt->bind_param("ss", $key, $value);

            if (!$stmt->execute()) {
                throw new Exception("Settings could not be saved.");
            }
        }

        $conn->commit();

        $_SESSION['settings_flash'] = [
            'type' => 'success',
            'message' => 'Website settings saved successfully.'
        ];

    } catch (Throwable $e) {
        $conn->rollback();

        $_SESSION['settings_flash'] = [
            'type' => 'error',
            'message' => 'Unable to save settings. Please try again.'
        ];
    }

    header("Location: settings.php");
    exit;
}

// LOAD SETTINGS
$settings = [];

$result = $conn->query("SELECT setting_key, setting_value FROM site_settings");

while ($row = $result->fetch_assoc()) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

function settingValue($settings, $key) {
    return settingEscape($settings[$key] ?? '');
}

include 'includes/header.php';
?>

<div class="settings-page">

    <div class="settings-heading">
        <div>
            <h1>Website Settings</h1>
            <p>Manage your website information and social media details.</p>
        </div>

        <div class="settings-heading-tag">GENERAL CONFIGURATION</div>
    </div>

    <?php if ($flash): ?>
        <div class="settings-alert <?= settingEscape($flash['type']) ?>">
            <?= settingEscape($flash['message']) ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="settings.php">

        <input type="hidden" name="csrf_token"
               value="<?= settingEscape($_SESSION['settings_csrf']) ?>">

        <div class="settings-layout">

            <!-- GENERAL SETTINGS -->
            <section class="settings-card">

                <div class="settings-card-heading">
                    <div class="settings-card-icon">01</div>
                    <div>
                        <h2>General Information</h2>
                        <p>Basic identity of your website.</p>
                    </div>
                </div>

                <div class="settings-fields">

                    <div class="settings-field">
                        <label>Website Name *</label>
                        <input type="text" name="site_name" required
                               maxlength="100"
                               value="<?= settingValue($settings, 'site_name') ?>">
                    </div>

                    <div class="settings-field">
                        <label>Website Tagline</label>
                        <input type="text" name="site_tagline"
                               value="<?= settingValue($settings, 'site_tagline') ?>">
                    </div>

                    <div class="settings-field settings-wide">
                        <label>Website URL</label>
                        <input type="url" name="website_url"
                               placeholder="https://example.com"
                               value="<?= settingValue($settings, 'website_url') ?>">
                    </div>

                </div>

            </section>

            <!-- CONTACT SETTINGS -->
            <section class="settings-card">

                <div class="settings-card-heading">
                    <div class="settings-card-icon">02</div>
                    <div>
                        <h2>Contact Information</h2>
                        <p>Public contact information for visitors.</p>
                    </div>
                </div>

                <div class="settings-fields">

                    <div class="settings-field">
                        <label>Contact Email</label>
                        <input type="email" name="contact_email"
                               value="<?= settingValue($settings, 'contact_email') ?>">
                    </div>

                    <div class="settings-field">
                        <label>Contact Phone</label>
                        <input type="text" name="contact_phone"
                               maxlength="20"
                               value="<?= settingValue($settings, 'contact_phone') ?>">
                    </div>

                    <div class="settings-field settings-wide">
                        <label>Office Address</label>
                        <textarea name="office_address" rows="3"><?= settingValue($settings, 'office_address') ?></textarea>
                    </div>

                </div>

            </section>

            <!-- SOCIAL MEDIA -->
            <section class="settings-card">

                <div class="settings-card-heading">
                    <div class="settings-card-icon">03</div>
                    <div>
                        <h2>Social Media Links</h2>
                        <p>Connect your official social media profiles.</p>
                    </div>
                </div>

                <div class="settings-fields">

                    <div class="settings-field">
                        <label>Facebook URL</label>
                        <input type="url" name="facebook_url"
                               placeholder="https://facebook.com/..."
                               value="<?= settingValue($settings, 'facebook_url') ?>">
                    </div>

                    <div class="settings-field">
                        <label>Instagram URL</label>
                        <input type="url" name="instagram_url"
                               placeholder="https://instagram.com/..."
                               value="<?= settingValue($settings, 'instagram_url') ?>">
                    </div>

                    <div class="settings-field">
                        <label>LinkedIn URL</label>
                        <input type="url" name="linkedin_url"
                               placeholder="https://linkedin.com/..."
                               value="<?= settingValue($settings, 'linkedin_url') ?>">
                    </div>

                    <div class="settings-field">
                        <label>YouTube URL</label>
                        <input type="url" name="youtube_url"
                               placeholder="https://youtube.com/..."
                               value="<?= settingValue($settings, 'youtube_url') ?>">
                    </div>

                </div>

            </section>

        </div>

        <div class="settings-save-area">
            <div>
                <strong>Save your changes</strong>
                <p>Updated information will be stored in your website database.</p>
            </div>

            <button type="submit" class="settings-save-btn">
                Save All Settings
            </button>
        </div>

    </form>

</div>

<?php include 'includes/footer.php'; ?>
