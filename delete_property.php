<?php
session_start();
require_once 'Database.php';

// ✅ Ensure only sellers can access
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'seller') {
    header("Location: login_form.php");
    exit;
}

$db = new Database();
$seller_id = $_SESSION['user']['id'];

// ✅ Proceed only if POST request with property_id
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['property_id'])) {
    $property_id = intval($_POST['property_id']);

    // ✅ Fetch property to get image path
    $query = "SELECT image_path FROM properties WHERE id = ? AND seller_id = ?";
    $stmt = $db->conn->prepare($query);

    if (!$stmt) {
        die("SQL Error (fetch): " . $db->conn->error); // 🔥 helps debug why prepare() failed
    }

    $stmt->bind_param("ii", $property_id, $seller_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result && $result->num_rows > 0) {
        $property = $result->fetch_assoc();
        $imagePath = $property['image'];

        // ✅ Delete property record
        $delete = $db->conn->prepare("DELETE FROM properties WHERE id = ? AND seller_id = ?");
        if (!$delete) {
            die("SQL Error (delete): " . $db->conn->error);
        }

        $delete->bind_param("ii", $property_id, $seller_id);
        if ($delete->execute()) {

            // ✅ Remove image file if it exists
            if (!empty($imagePath) && file_exists($imagePath)) {
                unlink($imagePath);
            }

            $_SESSION['success'] = "Property deleted successfully!";
        } else {
            $_SESSION['error'] = "Failed to delete property. Please try again.";
        }

    } else {
        $_SESSION['error'] = "Property not found or unauthorized access.";
    }
}

header("Location: seller_dashboard.php");
exit;
?>
