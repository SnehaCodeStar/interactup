
<?php
session_start();
require_once '../config/db.php';

// ADMIN AUTHENTICATION
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}


$adminId = (int)$_SESSION['admin_id'];

$adminCheck = $conn->prepare(
    "SELECT id, full_name, role, status FROM admins WHERE id = ? LIMIT 1"
);
$adminCheck->bind_param("i", $adminId);
$adminCheck->execute();
$adminResult = $adminCheck->get_result();
$currentAdmin = $adminResult->fetch_assoc();

if (!$currentAdmin || $currentAdmin['status'] !== 'Active') {
    session_destroy();
    header("Location: login.php");
    exit;
}

// CSRF TOKEN
if (empty($_SESSION['events_csrf'])) {
    $_SESSION['events_csrf'] = bin2hex(random_bytes(32));
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function eventRedirect($message, $type = 'success') {
    $_SESSION['events_flash'] = [
        'message' => $message,
        'type' => $type
    ];
    header("Location: events.php");
    exit;
}

// HANDLE FORM ACTIONS
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['events_csrf'], $_POST['csrf_token'])
    ) {
        eventRedirect("Security validation failed. Please try again.", "error");
    }

    $action = $_POST['action'] ?? '';

    // ADD / UPDATE EVENT
    if ($action === 'save') {

        $id = (int)($_POST['id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $organizer = trim($_POST['organizer'] ?? '');
        $eventType = trim($_POST['event_type'] ?? '');
        $venue = trim($_POST['venue'] ?? '');
        $city = trim($_POST['city'] ?? '');
        $mode = $_POST['mode'] ?? 'Offline';
        $startDate = trim($_POST['start_date'] ?? '');
        $endDate = trim($_POST['end_date'] ?? '');
        $deadline = trim($_POST['registration_deadline'] ?? '');
        $registrationLink = trim($_POST['registration_link'] ?? '');
        $imageUrl = trim($_POST['image_url'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $status = $_POST['status'] ?? 'Active';

        $allowedModes = ['Online', 'Offline', 'Hybrid'];
        $allowedStatuses = ['Active', 'Inactive'];

        $startValid = DateTime::createFromFormat('Y-m-d\TH:i', $startDate);
        $endValid = ($endDate === '')
            ? true
            : (bool)DateTime::createFromFormat('Y-m-d\TH:i', $endDate);

        if ($title === '' || $startDate === '') {
            eventRedirect("Event title and start date are required.", "error");
        }

        if (!$startValid || !$endValid) {
            eventRedirect("Please enter valid event dates.", "error");
        }

        if (!in_array($mode, $allowedModes, true)) {
            eventRedirect("Invalid event mode.", "error");
        }

        if (!in_array($status, $allowedStatuses, true)) {
            eventRedirect("Invalid event status.", "error");
        }

        if ($endDate !== '' && strtotime($endDate) < strtotime($startDate)) {
            eventRedirect("End date cannot be before start date.", "error");
        }

        if ($deadline !== '' && !DateTime::createFromFormat('Y-m-d', $deadline)) {
            eventRedirect("Please enter a valid registration deadline.", "error");
        }

        foreach ([
            'Registration link' => $registrationLink,
            'Image URL' => $imageUrl
        ] as $field => $url) {
            if ($url !== '' && !filter_var($url, FILTER_VALIDATE_URL)) {
                eventRedirect("$field must be a valid URL.", "error");
            }
        }

        $startDate = str_replace('T', ' ', $startDate) . ':00';
        $endDate = $endDate !== ''
            ? str_replace('T', ' ', $endDate) . ':00'
            : null;
        $deadline = $deadline !== '' ? $deadline : null;
        $organizer = $organizer !== '' ? $organizer : null;
        $eventType = $eventType !== '' ? $eventType : null;
        $venue = $venue !== '' ? $venue : null;
        $city = $city !== '' ? $city : null;
        $registrationLink = $registrationLink !== '' ? $registrationLink : null;
        $imageUrl = $imageUrl !== '' ? $imageUrl : null;
        $description = $description !== '' ? $description : null;

        if ($id > 0) {
            $stmt = $conn->prepare(
                "UPDATE events SET
                    title=?, organizer=?, event_type=?, venue=?, city=?,
                    mode=?, start_date=?, end_date=?, registration_deadline=?,
                    registration_link=?, image_url=?, description=?, status=?
                 WHERE id=?"
            );

            $stmt->bind_param(
                "sssssssssssssi",
                $title, $organizer, $eventType, $venue, $city,
                $mode, $startDate, $endDate, $deadline,
                $registrationLink, $imageUrl, $description, $status, $id
            );

            if ($stmt->execute()) {
                eventRedirect("Event updated successfully.");
            }

            eventRedirect("Unable to update event. Please try again.", "error");

        } else {
            $stmt = $conn->prepare(
                "INSERT INTO events (
                    title, organizer, event_type, venue, city, mode,
                    start_date, end_date, registration_deadline,
                    registration_link, image_url, description, status
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );

            $stmt->bind_param(
                "sssssssssssss",
                $title, $organizer, $eventType, $venue, $city, $mode,
                $startDate, $endDate, $deadline,
                $registrationLink, $imageUrl, $description, $status
            );

            if ($stmt->execute()) {
                eventRedirect("New event added successfully.");
            }

            eventRedirect("Unable to add event. Please try again.", "error");
        }
    }

    // CHANGE STATUS
    if ($action === 'toggle') {
        $id = (int)($_POST['id'] ?? 0);

        $stmt = $conn->prepare(
            "UPDATE events
             SET status = IF(status='Active','Inactive','Active')
             WHERE id=?"
        );
        $stmt->bind_param("i", $id);

        if ($stmt->execute() && $stmt->affected_rows > 0) {
            eventRedirect("Event status updated.");
        }

        eventRedirect("Unable to update event status.", "error");
    }

    // DELETE EVENT
    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);

        $stmt = $conn->prepare("DELETE FROM events WHERE id=?");
        $stmt->bind_param("i", $id);

        if ($stmt->execute() && $stmt->affected_rows > 0) {
            eventRedirect("Event deleted successfully.");
        }

        eventRedirect("Event could not be deleted.", "error");
    }
}

// FLASH MESSAGE
$flash = $_SESSION['events_flash'] ?? null;
unset($_SESSION['events_flash']);

// EDIT EVENT
$editEvent = null;
if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];

    $stmt = $conn->prepare("SELECT * FROM events WHERE id=? LIMIT 1");
    $stmt->bind_param("i", $editId);
    $stmt->execute();
    $editEvent = $stmt->get_result()->fetch_assoc();
}

// SEARCH
$search = trim($_GET['search'] ?? '');

if ($search !== '') {
    $searchTerm = "%{$search}%";

    $stmt = $conn->prepare(
        "SELECT * FROM events
         WHERE title LIKE ? OR organizer LIKE ?
         OR event_type LIKE ? OR venue LIKE ? OR city LIKE ?
         ORDER BY start_date DESC"
    );
    $stmt->bind_param(
        "sssss",
        $searchTerm, $searchTerm, $searchTerm, $searchTerm, $searchTerm
    );
    $stmt->execute();
    $events = $stmt->get_result();

} else {
    $events = $conn->query("SELECT * FROM events ORDER BY start_date DESC");
}

// DASHBOARD COUNTS
$totalEvents = (int)$conn->query("SELECT COUNT(*) AS total FROM events")->fetch_assoc()['total'];
$activeEvents = (int)$conn->query("SELECT COUNT(*) AS total FROM events WHERE status='Active'")->fetch_assoc()['total'];
$inactiveEvents = (int)$conn->query("SELECT COUNT(*) AS total FROM events WHERE status='Inactive'")->fetch_assoc()['total'];
$upcomingEvents = (int)$conn->query("SELECT COUNT(*) AS total FROM events WHERE start_date >= NOW() AND status='Active'")->fetch_assoc()['total'];

include 'includes/header.php';
?>

<div class="events-page">

    <div class="events-heading">
        <div>
            <h1>Events Management</h1>
            <p>Manage events, programs, summits and registrations.</p>
        </div>

        <a href="events.php#eventForm" class="events-add-btn">
            + Add New Event
        </a>
    </div>

    <?php if ($flash): ?>
        <div class="events-alert <?= e($flash['type']) ?>">
            <?= e($flash['message']) ?>
        </div>
    <?php endif; ?>

    <div class="events-stats">
        <div class="events-stat-card">
            <span>Total Events</span>
            <strong><?= $totalEvents ?></strong>
        </div>
        <div class="events-stat-card">
            <span>Active Events</span>
            <strong><?= $activeEvents ?></strong>
        </div>
        <div class="events-stat-card">
            <span>Upcoming Events</span>
            <strong><?= $upcomingEvents ?></strong>
        </div>
        <div class="events-stat-card">
            <span>Inactive Events</span>
            <strong><?= $inactiveEvents ?></strong>
        </div>
    </div>

    <div class="events-form-card" id="eventForm">
        <div class="events-card-heading">
            <div>
                <h2><?= $editEvent ? 'Edit Event' : 'Add New Event' ?></h2>
                <p>Enter the event information below.</p>
            </div>

            <?php if ($editEvent): ?>
                <a href="events.php" class="events-cancel-link">Cancel Edit</a>
            <?php endif; ?>
        </div>

        <form method="POST" action="events.php" class="events-form">
            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['events_csrf']) ?>">
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?= (int)($editEvent['id'] ?? 0) ?>">

            <div class="events-form-grid">

                <div class="events-field events-full">
                    <label>Event Title *</label>
                    <input type="text" name="title" required maxlength="200"
                           placeholder="Enter event title"
                           value="<?= e($editEvent['title'] ?? '') ?>">
                </div>

                <div class="events-field">
                    <label>Organizer</label>
                    <input type="text" name="organizer" maxlength="180"
                           placeholder="Organization name"
                           value="<?= e($editEvent['organizer'] ?? '') ?>">
                </div>

                <div class="events-field">
                    <label>Event Type</label>
                    <input type="text" name="event_type" maxlength="100"
                           placeholder="Summit, Workshop, Conference..."
                           value="<?= e($editEvent['event_type'] ?? '') ?>">
                </div>

                <div class="events-field">
                    <label>Venue</label>
                    <input type="text" name="venue" maxlength="200"
                           placeholder="Event venue"
                           value="<?= e($editEvent['venue'] ?? '') ?>">
                </div>

                <div class="events-field">
                    <label>City</label>
                    <input type="text" name="city" maxlength="100"
                           placeholder="City"
                           value="<?= e($editEvent['city'] ?? '') ?>">
                </div>

                <div class="events-field">
                    <label>Event Mode</label>
                    <select name="mode">
                        <?php foreach (['Offline', 'Online', 'Hybrid'] as $mode): ?>
                            <option value="<?= e($mode) ?>"
                                <?= (($editEvent['mode'] ?? 'Offline') === $mode) ? 'selected' : '' ?>>
                                <?= e($mode) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="events-field">
                    <label>Start Date & Time *</label>
                    <input type="datetime-local" name="start_date" required
                           value="<?= !empty($editEvent['start_date']) ? e(date('Y-m-d\TH:i', strtotime($editEvent['start_date']))) : '' ?>">
                </div>

                <div class="events-field">
                    <label>End Date & Time</label>
                    <input type="datetime-local" name="end_date"
                           value="<?= !empty($editEvent['end_date']) ? e(date('Y-m-d\TH:i', strtotime($editEvent['end_date']))) : '' ?>">
                </div>

                <div class="events-field">
                    <label>Registration Deadline</label>
                    <input type="date" name="registration_deadline"
                           value="<?= e($editEvent['registration_deadline'] ?? '') ?>">
                </div>

                <div class="events-field">
                    <label>Registration Link</label>
                    <input type="url" name="registration_link"
                           placeholder="https://example.com/register"
                           value="<?= e($editEvent['registration_link'] ?? '') ?>">
                </div>

                <div class="events-field events-full">
                    <label>Event Image URL</label>
                    <input type="url" name="image_url"
                           placeholder="https://example.com/event-image.jpg"
                           value="<?= e($editEvent['image_url'] ?? '') ?>">
                </div>

                <div class="events-field">
                    <label>Status</label>
                    <select name="status">
                        <option value="Active" <?= (($editEvent['status'] ?? 'Active') === 'Active') ? 'selected' : '' ?>>Active</option>
                        <option value="Inactive" <?= (($editEvent['status'] ?? '') === 'Inactive') ? 'selected' : '' ?>>Inactive</option>
                    </select>
                </div>

                <div class="events-field events-full">
                    <label>Description</label>
                    <textarea name="description" rows="4"
                              placeholder="Write event details..."><?= e($editEvent['description'] ?? '') ?></textarea>
                </div>

            </div>

            <div class="events-form-actions">
                <button type="submit" class="events-save-btn">
                    <?= $editEvent ? 'Update Event' : 'Save Event' ?>
                </button>

                <?php if ($editEvent): ?>
                    <a href="events.php" class="events-cancel-btn">Cancel</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <div class="events-table-card">
        <div class="events-card-heading">
            <div>
                <h2>All Events</h2>
                <p><?= $totalEvents ?> events available in your database.</p>
            </div>

            <form method="GET" action="events.php" class="events-search">
                <input type="search" name="search"
                       placeholder="Search events..."
                       value="<?= e($search) ?>">
                <button type="submit">Search</button>
                <?php if ($search !== ''): ?>
                    <a href="events.php">Clear</a>
                <?php endif; ?>
            </form>
        </div>

        <div class="events-table-wrap">
            <table class="events-table">
                <thead>
                    <tr>
                        <th>Event</th>
                        <th>Organizer</th>
                        <th>Location</th>
                        <th>Event Date</th>
                        <th>Mode</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>
                <?php if ($events && $events->num_rows > 0): ?>
                    <?php while ($event = $events->fetch_assoc()): ?>
                        <tr>
                            <td>
                                <div class="events-name-cell">
                                    <?php if (!empty($event['image_url'])): ?>
                                        <img src="<?= e($event['image_url']) ?>" alt=""
                                             onerror="this.style.display='none'">
                                    <?php else: ?>
                                        <div class="events-image-placeholder">E</div>
                                    <?php endif; ?>

                                    <div>
                                        <strong><?= e($event['title']) ?></strong>
                                        <small><?= e($event['event_type'] ?: 'General Event') ?></small>
                                    </div>
                                </div>
                            </td>

                            <td><?= e($event['organizer'] ?: '—') ?></td>

                            <td>
                                <?= e($event['city'] ?: '—') ?>
                                <?php if (!empty($event['venue'])): ?>
                                    <small class="events-subtext"><?= e($event['venue']) ?></small>
                                <?php endif; ?>
                            </td>

                            <td><?= e(date('d M Y, h:i A', strtotime($event['start_date']))) ?></td>

                            <td><?= e($event['mode']) ?></td>

                            <td>
                                <span class="events-status <?= strtolower(e($event['status'])) ?>">
                                    <?= e($event['status']) ?>
                                </span>
                            </td>

                            <td>
                                <div class="events-actions">
                                    <a href="events.php?edit=<?= (int)$event['id'] ?>#eventForm"
                                       class="events-edit-btn">Edit</a>

                                    <form method="POST" action="events.php">
                                        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['events_csrf']) ?>">
                                        <input type="hidden" name="action" value="toggle">
                                        <input type="hidden" name="id" value="<?= (int)$event['id'] ?>">
                                        <button type="submit" class="events-toggle-btn">
                                            <?= $event['status'] === 'Active' ? 'Deactivate' : 'Activate' ?>
                                        </button>
                                    </form>

                                    <form method="POST" action="events.php"
                                          onsubmit="return confirm('Are you sure you want to delete this event?');">
                                        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['events_csrf']) ?>">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int)$event['id'] ?>">
                                        <button type="submit" class="events-delete-btn">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>

                <?php else: ?>
                    <tr>
                        <td colspan="7" class="events-empty">
                            <?= $search !== '' ? 'No matching events found.' : 'No events added yet. Add your first event above.' ?>
                        </td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<?php include 'includes/footer.php'; ?>
