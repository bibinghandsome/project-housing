<?php
require_once 'Database.php';

$db = new Database();
$conn = $db->conn;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $contact = trim($_POST['contact']);
    $bio = trim($_POST['bio']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role = $_POST['role'];

    // ✅ Handle profile picture upload
    $profile_pic = 'default.png';
    if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] === UPLOAD_ERR_OK) {
        $ext = pathinfo($_FILES['profile_pic']['name'], PATHINFO_EXTENSION);
        $newName = uniqid('user_') . '.' . $ext;
        $uploadPath = 'uploads/' . $newName;

        if (move_uploaded_file($_FILES['profile_pic']['tmp_name'], $uploadPath)) {
            $profile_pic = $newName;
        }
    }

    // ✅ Insert into database
    $stmt = $conn->prepare("INSERT INTO users (name, email, contact, bio, password, role, profile_pic) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssssss", $name, $email, $contact, $bio, $password, $role, $profile_pic);

    if ($stmt->execute()) {
        echo "<script>alert('Registration successful! You can now log in.'); window.location='login_form.php';</script>";
    } else {
        echo "<script>alert('Error: Email may already exist.'); window.location='register_form.php';</script>";
    }

    $stmt->close();
}
?>
