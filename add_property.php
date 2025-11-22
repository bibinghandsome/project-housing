<?php
session_start();
require_once 'Database.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'seller') {
    header("Location: login_form.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_property'])) {
    $db = new Database();
    $seller_id = $_SESSION['user']['id'];

    $title = $_POST['title'];
    $desc = $_POST['description'];
    $price = $_POST['price'];

    $stmt = $db->conn->prepare("INSERT INTO properties (seller_id, title, description, price) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("issd", $seller_id, $title, $desc, $price);

    if ($stmt->execute()) {
        $_SESSION['success'] = "✅ Property added successfully!";
    } else {
        $_SESSION['success'] = "⚠️ Failed to add property. Please try again.";
    }

    header("Location: seller_dashboard.php");
    exit;
} else {
    header("Location: seller_dashboard.php");
    exit;
}
?>
