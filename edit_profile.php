<?php
session_start();
require_once 'Database.php';

// Check login
if (!isset($_SESSION['user'])) {
    header("Location: login_form.php");
    exit;
}

$db = new Database();
$user_id = $_SESSION['user']['id'];

// Fetch user info
$stmt = $db->conn->prepare("SELECT name, email, contact, bio, profile_pic FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

if (!$user) {
    die("User not found.");
}

// ✅ Update profile
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $contact = trim($_POST['contact']);
    $bio = trim($_POST['bio']);
    $profile_pic = $user['profile_pic']; // Keep old picture if not changed

    // Handle file upload
    if (!empty($_FILES['profile_pic']['name'])) {
        $targetDir = "uploads/";
        $fileName = time() . "_" . basename($_FILES["profile_pic"]["name"]);
        $targetFilePath = $targetDir . $fileName;

        $allowedTypes = ['jpg', 'jpeg', 'png', 'gif'];
        $fileType = strtolower(pathinfo($targetFilePath, PATHINFO_EXTENSION));

        if (in_array($fileType, $allowedTypes)) {
            if (move_uploaded_file($_FILES["profile_pic"]["tmp_name"], $targetFilePath)) {
                // Remove old pic if not default
                if ($user['profile_pic'] !== 'default.png' && file_exists("uploads/" . $user['profile_pic'])) {
                    unlink("uploads/" . $user['profile_pic']);
                }
                $profile_pic = $fileName;
            }
        }
    }

    // Update database
    $update = $db->conn->prepare("UPDATE users SET name=?, email=?, contact=?, bio=?, profile_pic=? WHERE id=?");
    $update->bind_param("sssssi", $name, $email, $contact, $bio, $profile_pic, $user_id);
    $update->execute();

    $_SESSION['success'] = "Profile updated successfully!";
    header("Location: profile.php?id=$user_id");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Edit Profile</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-5">
  <a href="profile.php?id=<?php echo $user_id; ?>" class="btn btn-outline-secondary btn-sm mb-3">⬅ Back to Profile</a>

  <div class="card shadow-lg mx-auto" style="max-width: 600px;">
    <div class="card-header bg-success text-white text-center">
      <h4>Edit Profile</h4>
    </div>
    <div class="card-body">
      <form method="POST" enctype="multipart/form-data">
        <div class="mb-3 text-center">
          <img src="uploads/<?php echo htmlspecialchars($user['profile_pic']); ?>" 
               alt="Profile Picture" 
               class="rounded-circle mb-2" 
               width="120" height="120"
               onerror="this.src='uploads/default.png';">
          <input type="file" name="profile_pic" class="form-control mt-2" accept="image/*">
        </div>

        <div class="mb-3">
          <label class="form-label">Full Name</label>
          <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($user['name']); ?>" required>
        </div>

        <div class="mb-3">
          <label class="form-label">Email</label>
          <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($user['email']); ?>" required>
        </div>

        <div class="mb-3">
          <label class="form-label">Contact</label>
          <input type="text" name="contact" class="form-control" value="<?php echo htmlspecialchars($user['contact']); ?>">
        </div>

        <div class="mb-3">
          <label class="form-label">Bio</label>
          <textarea name="bio" rows="3" class="form-control" placeholder="Write something about yourself..."><?php echo htmlspecialchars($user['bio']); ?></textarea>
        </div>

        <button type="submit" class="btn btn-success w-100">Save Changes</button>
      </form>
    </div>
  </div>
</div>
</body>
</html>
