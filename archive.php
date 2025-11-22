<?php
session_start();
require_once 'Database.php';
require_once __DIR__ . '/classes/Property.php';

// ✅ Check if user is logged in and is a seller
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'seller') {
    header("Location: login_form.php");
    exit;
}

$db = new Database();
$seller_id = $_SESSION['user']['id'];

// ✅ Archive property logic
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['property_id'])) {
    $property_id = intval($_POST['property_id']);

    $stmt = $db->conn->prepare("UPDATE properties SET is_archived = 1 WHERE id = ? AND seller_id = ?");
    if ($stmt) {
        $stmt->bind_param("ii", $property_id, $seller_id);
        if ($stmt->execute()) {
            $_SESSION['success'] = "✅ Property archived successfully!";
            $_SESSION['just_archived'] = true;
        } else {
            $_SESSION['error'] = "❌ Failed to archive property.";
        }
        $stmt->close();
    } else {
        $_SESSION['error'] = "❌ Database query error: " . $db->conn->error;
    }
}

// ✅ Fetch archived properties
$stmt = $db->conn->prepare("SELECT * FROM properties WHERE seller_id = ? AND is_archived = 1 ORDER BY id DESC");
$stmt->bind_param("i", $seller_id);
$stmt->execute();
$archived = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Archived Properties | House System</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    .highlight { animation: fadeHighlight 2s ease-in-out; }
    @keyframes fadeHighlight {
      0% { background-color: #c3e6cb; }
      100% { background-color: transparent; }
    }
  </style>
</head>
<body class="bg-light">

<nav class="navbar navbar-expand-lg navbar-dark bg-secondary">
  <div class="container">
    <span class="navbar-brand fw-bold">📦 Archived Properties</span>
    <div class="d-flex">
      <a href="seller_dashboard.php" class="btn btn-outline-light btn-sm me-2">⬅ Back to Dashboard</a>
      <a href="logout.php" class="btn btn-outline-light btn-sm">Logout</a>
    </div>
  </div>
</nav>

<div class="container my-4">
  <h4 class="text-muted mb-3">Your Archived Properties</h4>

  <?php if (isset($_SESSION['success'])): ?>
    <div class="alert alert-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
  <?php elseif (isset($_SESSION['error'])): ?>
    <div class="alert alert-danger"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
  <?php endif; ?>

  <?php if ($archived->num_rows > 0): ?>
    <div class="row" id="archived-list">
      <?php while ($property = $archived->fetch_assoc()): ?>
        <?php
          // ✅ Safely handle image key (supports multiple possible names)
          $imageCol = $property['image'] ?? $property['image_path'] ?? $property['photo'] ?? '';
          $imagePath = !empty($imageCol) ? 'uploads/' . basename($imageCol) : '';
          $fullPath = __DIR__ . '/' . $imagePath;
        ?>
        <div class="col-md-6 col-lg-4 mb-4">
          <div class="card shadow-sm border-0 rounded-4 h-100 <?php echo isset($_SESSION['just_archived']) ? 'highlight' : ''; ?>">

            <?php if (!empty($imagePath) && file_exists($fullPath)): ?>
              <a href="<?php echo htmlspecialchars($imagePath); ?>" target="_blank">
                <img src="<?php echo htmlspecialchars($imagePath); ?>" class="card-img-top rounded-top-4" style="height:200px; object-fit:cover;">
              </a>
            <?php else: ?>
              <img src="https://via.placeholder.com/400x200?text=No+Image" class="card-img-top rounded-top-4">
            <?php endif; ?>

            <div class="card-body">
              <h5 class="card-title text-secondary fw-bold"><?php echo htmlspecialchars($property['title']); ?></h5>
              <p class="small text-muted mb-1"><?php echo htmlspecialchars($property['location']); ?></p>
              <p class="fw-bold text-success mb-2">₱<?php echo number_format($property['price'], 2); ?></p>
              <p class="text-truncate"><?php echo htmlspecialchars($property['description']); ?></p>

              <div class="d-flex justify-content-between align-items-center mt-3 flex-wrap gap-2">
                <a href="property_details.php?id=<?php echo $property['id']; ?>" class="btn btn-outline-primary btn-sm">👁️ View</a>

                <form method="post" action="restore_property.php" class="m-0">
                  <input type="hidden" name="property_id" value="<?php echo $property['id']; ?>">
                  <button type="submit" class="btn btn-success btn-sm">🔄 Restore</button>
                </form>

                <form method="post" action="delete_property.php" onsubmit="return confirm('Are you sure you want to permanently delete this property?');" class="m-0">
                  <input type="hidden" name="property_id" value="<?php echo $property['id']; ?>">
                  <button type="submit" class="btn btn-danger btn-sm">🗑️ Delete</button>
                </form>
              </div>
            </div>
          </div>
        </div>
      <?php endwhile; ?>
    </div>
  <?php else: ?>
    <div class="alert alert-info">You have no archived properties.</div>
  <?php endif; ?>
</div>

<?php if (isset($_SESSION['just_archived'])): ?>
<script>
  document.addEventListener("DOMContentLoaded", () => {
    const list = document.getElementById("archived-list");
    if (list) list.scrollIntoView({ behavior: "smooth" });
  });
</script>
<?php unset($_SESSION['just_archived']); endif; ?>

</body>
</html>
