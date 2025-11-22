<?php
session_start();
require_once 'Database.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'seller') {
    header("Location: login_form.php");
    exit;
}

$db = new Database();
$seller_id = $_SESSION['user']['id'];

// ✅ Fetch the property to edit
if (!isset($_GET['id'])) {
    header("Location: seller_dashboard.php");
    exit;
}

$property_id = intval($_GET['id']);
$stmt = $db->conn->prepare("SELECT * FROM properties WHERE id = ? AND seller_id = ?");
$stmt->bind_param("ii", $property_id, $seller_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $_SESSION['error'] = "Property not found or unauthorized access.";
    header("Location: seller_dashboard.php");
    exit;
}

$property = $result->fetch_assoc();

// ✅ Handle Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_property'])) {
    $title = $_POST['title'];
    $desc = $_POST['description'];
    $price = $_POST['price'];
    $location = $_POST['location'];
    $imagePath = $property['image_path']; // default to existing image

    // ✅ If a new image was uploaded
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $targetDir = "uploads/";
        $fileName = time() . "_" . basename($_FILES["image"]["name"]);
        $targetFile = $targetDir . $fileName;

        $allowedTypes = ['jpg', 'jpeg', 'png', 'gif'];
        $fileType = strtolower(pathinfo($targetFile, PATHINFO_EXTENSION));

        if (in_array($fileType, $allowedTypes)) {
            // Delete old image if exists
            if (!empty($property['image_path']) && file_exists($property['image_path'])) {
                unlink($property['image_path']);
            }

            if (move_uploaded_file($_FILES["image"]["tmp_name"], $targetFile)) {
                $imagePath = $targetFile;
            }
        }
    }

    // ✅ Update property including image
    $update = $db->conn->prepare("
        UPDATE properties 
        SET title = ?, description = ?, price = ?, location = ?, image_path = ?
        WHERE id = ? AND seller_id = ?
    ");
    $update->bind_param("ssdssii", $title, $desc, $price, $location, $imagePath, $property_id, $seller_id);

    if ($update->execute()) {
        $_SESSION['success'] = "Property updated successfully!";
        header("Location: seller_dashboard.php");
        exit;
    } else {
        $error = "Failed to update property. Please try again.";
    }
}
?>

<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Edit Property | House System</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <!-- ✅ Bootstrap CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<nav class="navbar navbar-expand-lg navbar-dark bg-success">
  <div class="container">
    <span class="navbar-brand fw-bold">🏠 Edit Property</span>
    <div class="d-flex">
      <a href="seller_dashboard.php" class="btn btn-outline-light btn-sm">⬅ Back to Dashboard</a>
    </div>
  </div>
</nav>

<div class="container my-4">
  <div class="card shadow-sm border-0 rounded-4">
    <div class="card-body">
      <h4 class="text-success fw-bold mb-3">Edit Property Details</h4>

      <?php if (isset($error)): ?>
        <div class="alert alert-danger"><?php echo $error; ?></div>
      <?php endif; ?>

      <form method="post" action="" enctype="multipart/form-data" class="row g-3">
        <div class="col-md-6">
          <label class="form-label fw-semibold">Property Title</label>
          <input type="text" name="title" value="<?php echo htmlspecialchars($property['title']); ?>" class="form-control" required>
        </div>

        <div class="col-md-6">
          <label class="form-label fw-semibold">Price (₱)</label>
          <input type="number" step="0.01" name="price" value="<?php echo htmlspecialchars($property['price']); ?>" class="form-control" required>
        </div>

        <div class="col-md-12">
          <label class="form-label fw-semibold">Location</label>
          <input type="text" name="location" value="<?php echo htmlspecialchars($property['location']); ?>" class="form-control" required>
        </div>

        <div class="col-12">
          <label class="form-label fw-semibold">Description</label>
          <textarea name="description" class="form-control" rows="4" required><?php echo htmlspecialchars($property['description']); ?></textarea>
        </div>

        <div class="col-md-12">
          <label class="form-label fw-semibold">Current Image</label><br>
          <?php if (!empty($property['image_path']) && file_exists($property['image_path'])): ?>
            <img src="<?php echo htmlspecialchars($property['image_path']); ?>" alt="Property Image" class="img-thumbnail mb-2" style="width: 300px; height: 200px; object-fit: cover;">
          <?php else: ?>
            <img src="https://via.placeholder.com/300x200?text=No+Image" alt="No Image" class="img-thumbnail mb-2">
          <?php endif; ?>
        </div>

        <div class="col-md-12">
          <label class="form-label fw-semibold">Upload New Image (optional)</label>
          <input type="file" name="image" class="form-control" accept="image/*">
          <small class="text-muted">Leave blank to keep the current image.</small>
        </div>

        <div class="col-12 text-end">
          <button type="submit" name="update_property" class="btn btn-success px-4">💾 Save Changes</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- ✅ Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
