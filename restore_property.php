<?php
session_start();
require_once 'Database.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'seller') {
    header("Location: login_form.php");
    exit;
}

$db = new Database();
$seller_id = $_SESSION['user']['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['property_id'])) {
    $property_id = $_POST['property_id'];

    $stmt = $db->conn->prepare("UPDATE properties SET is_archived = 0 WHERE id = ? AND seller_id = ?");
    $stmt->bind_param("ii", $property_id, $seller_id);
    $stmt->execute();

    $_SESSION['success'] = "Property restored successfully!";
}

header("Location: archive.php");
exit;
?>
