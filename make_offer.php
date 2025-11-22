<?php
session_start();
require_once 'Database.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'buyer') {
    header("Location: login_form.php");
    exit;
}

$db = new Database();
$buyer_id = $_SESSION['user']['id'];

// When buyer submits an offer
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['property_id'], $_POST['amount'])) {
    $property_id = intval($_POST['property_id']);
    $amount = floatval($_POST['amount']);

    // Prevent duplicate offers for the same property (optional)
    $check = $db->conn->prepare("SELECT id FROM offers WHERE property_id = ? AND buyer_id = ?");
    $check->bind_param("ii", $property_id, $buyer_id);
    $check->execute();
    $checkResult = $check->get_result();

    if ($checkResult->num_rows > 0) {
        $_SESSION['error'] = "You already made an offer for this property!";
    } else {
        $stmt = $db->conn->prepare("INSERT INTO offers (property_id, buyer_id, amount, status) VALUES (?, ?, ?, 'pending')");
        $stmt->bind_param("iid", $property_id, $buyer_id, $amount);
        $stmt->execute();

        $_SESSION['success'] = "Offer sent successfully!";
    }

    header("Location: buyer_dashboard.php");
    exit;
} else {
    header("Location: buyer_dashboard.php");
    exit;
}
?>
