<?php
session_start();
require_once 'Database.php';

$db = new Database();

$user_id = $_GET['id'] ?? null;

if (!$user_id) {
    die("Invalid profile request.");
}

$stmt = $db->conn->prepare("SELECT name, email, contact, bio, profile_pic, role FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

if (!$user) {
    die("User not found.");
}

// 🧭 Determine back link based on logged-in role
$backLink = "#"; // default fallback
if (isset($_SESSION['user'])) {
    if ($_SESSION['user']['role'] === 'buyer') {
        $backLink = "buyer_dashboard.php";
    } elseif ($_SESSION['user']['role'] === 'seller') {
        $backLink = "seller_dashboard.php";
    } elseif ($_SESSION['user']['role'] === 'admin') {
        $backLink = "admin_dashboard.php";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title><?php echo htmlspecialchars($user['name']); ?>'s Profile</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body {
      background: linear-gradient(135deg, #e0f7e9, #c8e6c9);
      min-height: 100vh;
    }
    .profile-card {
      border: none;
      border-radius: 15px;
      overflow: hidden;
    }
    .profile-header {
      background: #198754;
      color: white;
      padding: 40px 0 60px;
      position: relative;
    }
    .profile-header img {
      border: 5px solid white;
      position: absolute;
      bottom: -60px;
      left: 50%;
      transform: translateX(-50%);
    }
    .profile-body {
      padding-top: 80px;
    }
  </style>
</head>
<body>
  <div class="container py-5">
    <!-- 👇 Back button now redirects properly -->
    <a href="<?php echo $backLink; ?>" class="btn btn-outline-secondary btn-sm mb-4">⬅ Back to Dashboard</a>

    <!-- Only show Edit button if viewing own profile -->
    <?php if (isset($_SESSION['user']) && $_SESSION['user']['id'] == $user_id): ?>
      <a href="edit_profile.php" class="btn btn-success btn-sm mb-3">✏️ Edit Profile</a>
    <?php endif; ?>

    <div class="card shadow-lg mx-auto profile-card" style="max-width: 600px;">
      <div class="profile-header text-center">
        <h2><?php echo htmlspecialchars($user['name']); ?></h2>
        <p class="mb-0"><?php echo ucfirst($user['role']); ?></p>
        <img src="uploads/<?php echo htmlspecialchars($user['profile_pic']); ?>" 
             alt="Profile Picture"
             width="120" height="120"
             class="rounded-circle"
             onerror="this.src='uploads/default.png';">
      </div>

      <div class="card-body text-center profile-body">
        <p><strong>Email:</strong> <?php echo htmlspecialchars($user['email']); ?></p>
        <p><strong>Contact:</strong> 
          <?php echo !empty($user['contact']) ? htmlspecialchars($user['contact']) : '<em>No contact info</em>'; ?>
        </p>
        <hr>
        <h5>About</h5>
        <p><?php echo !empty($user['bio']) ? nl2br(htmlspecialchars($user['bio'])) : '<em>No bio provided</em>'; ?></p>
      </div>
    </div>
  </div>
</body>
</html>
