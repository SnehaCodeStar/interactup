<?php
header('Content-Type: application/json');
include 'config/db.php';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $role_type = trim($_POST['role_type'] ?? '');
    $organization = trim($_POST['organization'] ?? '');
    $message = trim($_POST['message'] ?? '');

    if (empty($full_name) || empty($email) || empty($phone)) {
        echo json_encode(['status' => 'error', 'message' => 'Please fill all required fields.']);
        exit;
    }

    $stmt = $conn->prepare("INSERT INTO applications (full_name, email, phone, role_type, organization, message) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssss", $full_name, $email, $phone, $role_type, $organization, $message);

    if ($stmt->execute()) {
        echo json_encode([
            'status' => 'success', 
            'message' => 'Thank you, ' . htmlspecialchars($full_name) . '! Your application is recorded in our system.'
        ]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Database error. Please try again.']);
    }

    $stmt->close();
    $conn->close();
}
?>