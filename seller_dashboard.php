<?php
session_start();
require_once 'Database.php';
// 🟢 Encapsulation & Abstraction:
// The Database class hides the connection details (host, username, password) 
// inside the class. The user (this page) only accesses its public methods (like $db->conn),
// not its inner logic. That’s encapsulation in action.
// Abstraction is used because you don’t see *how* connection works — only that it connects.

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'seller') {
    header("Location: login_form.php");
    exit;
}

$db = new Database();
$seller_id = $_SESSION['user']['id'];

// ✅ Add new property
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_property'])) {
    $title = $_POST['title'];
    $desc = $_POST['description'];
    $price = $_POST['price'];
    $location = $_POST['location'];
    $imagePath = null;


      // 🟢 Encapsulation in file upload process
    // The actual file data ($_FILES) is processed internally — 
    // users don’t directly interact with low-level file handling logic.
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $targetDir = "uploads/";
        $fileName = time() . "_" . basename($_FILES["image"]["name"]);
        $targetFile = $targetDir . $fileName;

        $allowedTypes = ['jpg', 'jpeg', 'png', 'gif'];
        $fileType = strtolower(pathinfo($targetFile, PATHINFO_EXTENSION));

        if (in_array($fileType, $allowedTypes)) {
            if (move_uploaded_file($_FILES["image"]["tmp_name"], $targetFile)) {
                $imagePath = $targetFile;
            }
        }
    }


      // 🟢 Abstraction through Database interaction
    // You only need to call prepare() and bind_param(), 
    // without worrying about how SQL is executed internally.
    $stmt = $db->conn->prepare("INSERT INTO properties (seller_id, title, description, price, location, image_path) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("issdss", $seller_id, $title, $desc, $price, $location, $imagePath);
    $stmt->execute();

    $_SESSION['success'] = "Property added successfully!";
    header("Location: seller_dashboard.php");
    exit;
}

// ✅ Fetch only active (not archived) properties
$properties = $db->conn->query("SELECT * FROM properties WHERE seller_id = $seller_id AND is_archived = 0 ORDER BY id DESC");
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Seller Dashboard | House System</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<!-- ✅ Navbar -->
<nav class="navbar navbar-expand-lg navbar-dark bg-success">
  <div class="container">
    <span class="navbar-brand fw-bold">🏡 Seller Dashboard</span>
    <div class="d-flex align-items-center">
      <span class="navbar-text text-white me-3">
        Welcome, <b><?php echo $_SESSION['user']['name']; ?></b>
      </span>

      <!-- 👤 View Profile Button -->
      <a href="profile.php?id=<?php echo $_SESSION['user']['id']; ?>" class="btn btn-outline-light btn-sm me-2">👤 View Profile</a>

      <!-- 📦 View Archived Properties -->
      <a href="archive.php" class="btn btn-outline-light btn-sm me-2">📦 Archived</a>

      <a href="logout.php" class="btn btn-outline-light btn-sm">Logout</a>
    </div>
  </div>
</nav>

<div class="container my-4">
  <?php if (!empty($_SESSION['success'])): ?>
    <div class="alert alert-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
  <?php endif; ?>

  <!-- ✅ Add Property Form -->
  <div class="card shadow-sm border-0 rounded-4 mb-4">
    <div class="card-body">
      <h4 class="text-success fw-bold mb-3">Add New Property</h4>
      <form method="post" action="seller_dashboard.php" enctype="multipart/form-data" class="row g-3">
        <div class="col-md-6">
          <input type="text" name="title" class="form-control" placeholder="Property Title" required>
        </div>
        <div class="col-md-6">
          <input type="number" step="0.01" name="price" class="form-control" placeholder="Price" required>
        </div>
        <div class="col-md-12">
          <input type="text" name="location" class="form-control" placeholder="Location (e.g. Ormoc City, Leyte)" required>
        </div>
        <div class="col-12">
          <textarea name="description" class="form-control" placeholder="Description..." required></textarea>
        </div>
        <div class="col-12">
          <input type="file" name="image" class="form-control" accept="image/*" required>
        </div>
        <div class="col-12 text-end">
          <button type="submit" name="add_property" class="btn btn-success">Add Property</button>
        </div>
      </form>
    </div>
  </div>

  <!-- ✅ Display Active Properties -->
  <h4 class="mb-3 text-primary">Your Properties</h4>
  <?php if ($properties->num_rows > 0): ?>
    <div class="row">
      <?php while ($property = $properties->fetch_assoc()): ?>
        <div class="col-md-6 mb-4">
          <div class="card shadow-sm border-0 rounded-4 h-100">
            <?php if (!empty($property['image_path']) && file_exists($property['image_path'])): ?>
              <img src="<?php echo htmlspecialchars($property['image_path']); ?>" class="card-img-top" alt="Property Image" style="height: 250px; object-fit: cover;">
            <?php else: ?>
              <img src="https://via.placeholder.com/400x250?text=No+Image" class="card-img-top" alt="No Image">
            <?php endif; ?>

            <div class="card-body">
              <h5 class="card-title text-success fw-bold"><?php echo htmlspecialchars($property['title']); ?></h5>
              <p class="card-text"><?php echo htmlspecialchars($property['description']); ?></p>
              <p class="mb-1"><b>📍 Location:</b> <?php echo htmlspecialchars($property['location']); ?></p>
              <p class="fw-bold text-primary">₱<?php echo number_format($property['price'], 2); ?></p>

              <div class="d-flex justify-content-between">
                <a href="edit_property.php?id=<?php echo $property['id']; ?>" class="btn btn-sm btn-outline-primary">✏️ Edit</a>
                
                <!-- ✅ Correct Archive Button -->
                <form method="post" action="archive.php" class="m-0">
                  <input type="hidden" name="property_id" value="<?php echo $property['id']; ?>">
                  <button type="submit" class="btn btn-warning btn-sm">📦 Archive</button>
                </form>

              </div>

              <hr>

              <!-- Offers Section (unchanged) -->
              <h6 class="text-muted">Offers:</h6>
              <?php
                $pid = $property['id'];
                $offers = $db->conn->query("
                  SELECT offers.*, users.name AS buyer_name 
                  FROM offers 
                  JOIN users ON users.id = offers.buyer_id 
                  WHERE offers.property_id = $pid
                ");
              ?>

              <?php if ($offers->num_rows > 0): ?>
                <ul class="list-group">
                  <?php while ($offer = $offers->fetch_assoc()): ?>
                    <li class="list-group-item d-flex justify-content-between align-items-center flex-wrap">
                      <div>
                        💬 <b><?php echo $offer['buyer_name']; ?></b> offered 
                        <span class="text-primary fw-bold">₱<?php echo number_format($offer['amount'], 2); ?></span><br>
                        <small>Status: 
                          <span class="fw-bold text-<?php 
                            echo $offer['status'] === 'accepted' ? 'success' : 
                                ($offer['status'] === 'rejected' ? 'danger' : 'secondary'); ?>">
                            <?php echo ucfirst($offer['status']); ?>
                          </span>
                        </small><br>

                        <a href="seller_message.php?buyer_id=<?php echo $offer['buyer_id']; ?>&property_id=<?php echo $property['id']; ?>" 
                           class="btn btn-outline-primary btn-sm mt-2">💬 Message Buyer</a>

                        <a href="profile.php?id=<?php echo $offer['buyer_id']; ?>" 
                           class="btn btn-outline-secondary btn-sm mt-2">👤 View Profile</a>
                      </div>

                      <?php if ($offer['status'] === 'pending'): ?>
                        <div>
                          <form method="post" action="offer_action.php" class="d-inline">
                            <input type="hidden" name="offer_id" value="<?php echo $offer['id']; ?>">
                            <input type="hidden" name="action" value="accept">
                            <button type="submit" class="btn btn-sm btn-success">Accept</button>
                          </form>
                          <form method="post" action="offer_action.php" class="d-inline">
                            <input type="hidden" name="offer_id" value="<?php echo $offer['id']; ?>">
                            <input type="hidden" name="action" value="reject">
                            <button type="submit" class="btn btn-sm btn-danger">Reject</button>
                          </form>
                        </div>
                      <?php endif; ?>
                    </li>
                  <?php endwhile; ?>
                </ul>
              <?php else: ?>
                <p class="text-muted small">No offers yet.</p>
              <?php endif; ?>

              <!-- ✅ Active Chats -->
              <div class="mt-3 text-center">
                <?php
                  $chatCheck = $db->conn->prepare("
                    SELECT DISTINCT 
                      CASE 
                        WHEN sender_id = ? THEN receiver_id 
                        ELSE sender_id 
                      END AS chat_partner
                    FROM messages
                    WHERE (sender_id = ? OR receiver_id = ?)
                      AND property_id = ?
                  ");
                  $chatCheck->bind_param("iiii", $seller_id, $seller_id, $seller_id, $pid);
                  $chatCheck->execute();
                  $chatResult = $chatCheck->get_result();

                  if ($chatResult->num_rows > 0):
                    echo '<h6 class="text-muted mb-2">Active Chats:</h6>';
                    while ($chat = $chatResult->fetch_assoc()):
                      $chat_partner_id = $chat['chat_partner'];
                      $buyerNameQuery = $db->conn->prepare("SELECT name FROM users WHERE id = ?");
                      $buyerNameQuery->bind_param("i", $chat_partner_id);
                      $buyerNameQuery->execute();
                      $buyerNameRes = $buyerNameQuery->get_result()->fetch_assoc();
                      $buyerName = $buyerNameRes ? $buyerNameRes['name'] : "Unknown User";
                      ?>
                        <a href="seller_message.php?buyer_id=<?php echo $chat_partner_id; ?>&property_id=<?php echo $property['id']; ?>" 
                           class="btn btn-outline-success btn-sm mb-2 w-100 text-start">
                           💬 Chat with <?php echo htmlspecialchars($buyerName); ?>
                        </a>
                      <?php
                    endwhile;
                  else:
                    echo '<p class="text-muted small mb-0">No chats yet for this property.</p>';
                  endif;
                ?>
              </div>
            </div>
          </div>
        </div>
      <?php endwhile; ?>
    </div>
  <?php else: ?>
    <p class="text-muted">You haven’t added any properties yet.</p>
  <?php endif; ?>
</div>
</body>
</html>
