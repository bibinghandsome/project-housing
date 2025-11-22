<?php
session_start();
require_once 'Database.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'seller') {
    header("Location: login_form.php");
    exit;
}

$db = new Database();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['offer_id'], $_POST['action'])) {
    $offer_id = intval($_POST['offer_id']);
    $action = $_POST['action'];

    // Determine status
    if ($action === 'accept') {
        $status = 'accepted';

        // ✅ When seller accepts one offer, reject all others for that property
        $get_property = $db->conn->prepare("SELECT property_id FROM offers WHERE id = ?");
        $get_property->bind_param("i", $offer_id);
        $get_property->execute();
        $property_result = $get_property->get_result();
        $property = $property_result->fetch_assoc();

        if ($property) {
            $property_id = $property['property_id'];

            // Accept the chosen offer
            $update_accepted = $db->conn->prepare("UPDATE offers SET status = 'accepted' WHERE id = ?");
            $update_accepted->bind_param("i", $offer_id);
            $update_accepted->execute();

            // Reject all others
            $reject_others = $db->conn->prepare("UPDATE offers SET status = 'rejected' WHERE property_id = ? AND id != ?");
            $reject_others->bind_param("ii", $property_id, $offer_id);
            $reject_others->execute();

            $_SESSION['success'] = "Offer accepted successfully!";
        }

    } elseif ($action === 'reject') {
        $status = 'rejected';

        $update = $db->conn->prepare("UPDATE offers SET status = ? WHERE id = ?");
        $update->bind_param("si", $status, $offer_id);
        $update->execute();

        $_SESSION['success'] = "Offer rejected successfully!";
    } else {
        $_SESSION['error'] = "Invalid action.";
    }
} else {
    $_SESSION['error'] = "Invalid request.";
}

header("Location: seller_dashboard.php");
exit;
