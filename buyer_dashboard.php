<?php
session_start();
require_once 'Database.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'buyer') {
    header("Location: login_form.php");
    exit;
}

$db = new Database();
$buyer_id = $_SESSION['user']['id'];

// 🔍 Handle search & filter input
$search = $_GET['search'] ?? '';
$location = $_GET['location'] ?? '';
$price_range = $_GET['price_range'] ?? '';

// Build dynamic query
$where = "WHERE properties.is_archived = 0";
if (!empty($search)) {
    $safeSearch = $db->conn->real_escape_string($search);
    $where .= " AND (properties.title LIKE '%$safeSearch%' OR properties.description LIKE '%$safeSearch%')";
}
if (!empty($location)) {
    $safeLocation = $db->conn->real_escape_string($location);
    $where .= " AND properties.location LIKE '%$safeLocation%'";
}
if (!empty($price_range)) {
    if ($price_range == 1) $where .= " AND properties.price < 1000000";
    elseif ($price_range == 2) $where .= " AND properties.price BETWEEN 1000000 AND 10000000";
    elseif ($price_range == 3) $where .= " AND properties.price BETWEEN 10000000 AND 20000000";
    elseif ($price_range == 4) $where .= " AND properties.price BETWEEN 20000000 AND 30000000";
    elseif ($price_range == 5) $where .= " AND properties.price BETWEEN 30000000 AND 40000000";
    elseif ($price_range == 6) $where .= " AND properties.price BETWEEN 40000000 AND 50000000";
    elseif ($price_range == 7) $where .= " AND properties.price > 50000000";
}

// Fetch filtered properties with seller info
$properties = $db->conn->query("
    SELECT properties.*, users.name AS seller_name
    FROM properties
    JOIN users ON users.id = properties.seller_id
    $where
");

// 📨 Check if the buyer has any chats
$chatCheck = $db->conn->prepare("
    SELECT COUNT(*) AS total 
    FROM messages 
    WHERE sender_id = ? OR receiver_id = ?
");
$chatCheck->bind_param("ii", $buyer_id, $buyer_id);
$chatCheck->execute();
$chatResult = $chatCheck->get_result()->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Buyer Dashboard | House System</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<nav class="navbar navbar-expand-lg navbar-dark bg-success">
  <div class="container">
    <!-- Left side: Dashboard title + Profile -->
    <div class="d-flex align-items-center">
      <span class="navbar-brand fw-bold me-3">🏡 Buyer Dashboard</span>
      <a href="profile.php?id=<?php echo $_SESSION['user']['id']; ?>" class="btn btn-outline-light btn-sm">
        👤 View Profile
      </a>
    </div>

    <!-- Right side: Welcome + Logout -->
    <div class="d-flex align-items-center">
      <span class="navbar-text text-white me-3">
        Welcome, <b><?php echo $_SESSION['user']['name']; ?></b>
      </span>
      <a href="logout.php" class="btn btn-outline-light btn-sm">Logout</a>
    </div>
  </div>
</nav>


<div class="container my-4">

  <?php if (!empty($_SESSION['success'])): ?>
    <div class="alert alert-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
  <?php endif; ?>

  <?php if (!empty($_SESSION['error'])): ?>
    <div class="alert alert-danger"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
  <?php endif; ?>

  <h3 class="text-success fw-bold mb-3">Available Properties</h3>

  <!-- 🔍 Search & Filter Form -->
  <form method="get" class="row g-2 mb-4">
    <div class="col-md-4">
      <input type="text" name="search" class="form-control" 
             placeholder="Search by title or description" 
             value="<?php echo htmlspecialchars($search); ?>">
    </div>
    <div class="col-md-3">
      <input type="text" name="location" class="form-control" 
             placeholder="Search by location" 
             value="<?php echo htmlspecialchars($location); ?>">
    </div>
    <div class="col-md-3">
      <select name="price_range" class="form-select">
        <option value="">Filter by Price</option>
        <option value="1" <?php if($price_range=="1") echo "selected"; ?>>Below ₱1,000,000</option>
        <option value="2" <?php if($price_range=="2") echo "selected"; ?>>₱1,000,000 - ₱10,000,000</option>
        <option value="3" <?php if($price_range=="3") echo "selected"; ?>>₱10,000,000 - ₱20,000,000</option>
        <option value="4" <?php if($price_range=="4") echo "selected"; ?>>₱20,000,000 - ₱30,000,000</option>
        <option value="5" <?php if($price_range=="5") echo "selected"; ?>>₱30,000,000 - ₱40,000,000</option>
        <option value="6" <?php if($price_range=="6") echo "selected"; ?>>₱40,000,000 - ₱50,000,000</option>
        <option value="7" <?php if($price_range=="7") echo "selected"; ?>>Above ₱50,000,000</option>
      </select>
    </div>
    <div class="col-md-2 d-flex gap-2">
      <button type="submit" class="btn btn-success w-100">Search</button>
      <a href="buyer_dashboard.php" class="btn btn-outline-secondary w-100">Reset</a>
    </div>
  </form>

  <!-- 🏡 Property Listings -->
  <div class="row">
    <?php if ($properties->num_rows > 0): ?>
      <?php while ($property = $properties->fetch_assoc()): ?>
        <?php
          $pid = $property['id'];
          $checkOffer = $db->conn->prepare("SELECT * FROM offers WHERE property_id = ? AND buyer_id = ?");
          $checkOffer->bind_param("ii", $pid, $buyer_id);
          $checkOffer->execute();
          $offerResult = $checkOffer->get_result();
          $existingOffer = $offerResult->fetch_assoc();

          // Check if buyer already has chat for this property
          $chatCheck = $db->conn->prepare("
            SELECT COUNT(*) AS total 
            FROM messages 
            WHERE property_id = ? AND ((sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?))
          ");
          $chatCheck->bind_param("iiiii", $pid, $buyer_id, $property['seller_id'], $property['seller_id'], $buyer_id);
          $chatCheck->execute();
          $chatExist = $chatCheck->get_result()->fetch_assoc()['total'] > 0;
        ?>

        <div class="col-md-6 mb-4">
          <div class="card shadow-sm border-0 rounded-4 h-100">
            <?php if (!empty($property['image_path']) && file_exists($property['image_path'])): ?>
              <img src="<?php echo htmlspecialchars($property['image_path']); ?>" 
                   class="card-img-top" alt="Property Image" 
                   style="height: 250px; object-fit: cover;">
            <?php else: ?>
              <img src="https://via.placeholder.com/400x250?text=No+Image" 
                   class="card-img-top" alt="No Image">
            <?php endif; ?>
            <div class="card-body">
              <h5 class="card-title text-success fw-bold"><?php echo htmlspecialchars($property['title']); ?></h5>
              <p><?php echo htmlspecialchars($property['description']); ?></p>
              <p class="fw-bold text-primary">₱<?php echo number_format($property['price'], 2); ?></p>
              <p class="mb-1"><b>📍 Location:</b> <?php echo htmlspecialchars($property['location']); ?></p>
              <p><small>Seller: <?php echo htmlspecialchars($property['seller_name']); ?></small></p>

              <!-- 💬 Message Seller (linked to property) -->
              <a href="message.php?user_id=<?php echo $property['seller_id']; ?>&property_id=<?php echo $property['id']; ?>" 
   class="btn btn-outline-success btn-sm mt-2">💬 Message Seller</a>



              <?php if ($existingOffer): ?>
                <div class="mt-2">
                  <?php if ($existingOffer['status'] === 'pending'): ?>
                    <span class="badge bg-warning text-dark">⏳ Offer Pending</span>
                  <?php elseif ($existingOffer['status'] === 'accepted'): ?>
                    <span class="badge bg-success">✅ Offer Accepted</span>
                  <?php elseif ($existingOffer['status'] === 'rejected'): ?>
                    <span class="badge bg-danger">❌ Offer Rejected</span>
                  <?php endif; ?>
                </div>
              <?php else: ?>
                <!-- ✅ Make Offer Form -->
                <form method="post" action="make_offer.php" class="d-flex align-items-center gap-2 mt-2">
                  <input type="hidden" name="property_id" value="<?php echo $property['id']; ?>">
                  <input type="number" step="0.01" name="amount" class="form-control w-50" placeholder="Enter offer" required>
                  <button type="submit" class="btn btn-primary btn-sm">Make Offer</button>
                </form>
              <?php endif; ?>

              <!-- 💬 Show active chat info -->
              <div class="mt-3 text-center">
                <?php if ($chatExist): ?>
                  <p class="text-success small mb-0">You have an active chat with this seller.</p>
                <?php else: ?>
                  <p class="text-muted small mb-0">No chats yet for this property.</p>
                <?php endif; ?>
              </div>

            </div>
          </div>
        </div>
      <?php endwhile; ?>
    <?php else: ?>
      <p class="text-muted text-center">No properties found matching your search or filter criteria.</p>
    <?php endif; ?>
  </div>
</div>
</body>
</html>
