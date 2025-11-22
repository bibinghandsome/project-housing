<?php
session_start();
require_once 'Database.php';
require_once 'chat.php'; // your Chat class

if (!isset($_SESSION['user'])) {
    header("Location: login_form.php");
    exit;
}

$db = new Database();
$chat = new Chat();

$current_id = $_SESSION['user']['id'];
$current_role = $_SESSION['user']['role'];

// ✅ Get user_id and property_id from URL
$user_id = $_GET['user_id'] ?? null;
$property_id = $_GET['property_id'] ?? null;

// Validate
if (!$user_id || !$property_id) {
    die("Invalid chat session.");
}

// ✅ Get names for header
$partner_name = $chat->getUserName($user_id);
$property_title = $chat->getProperty($property_id);

// ✅ Handle new message
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['message'])) {
    $msg = trim($_POST['message']);
    if ($msg !== '') {
        $chat->sendMessage($current_id, $user_id, $property_id, $msg);
    }
    header("Location: message.php?user_id=$user_id&property_id=$property_id");
    exit;
}

// ✅ Fetch all messages for this chat
$messages = $chat->getMessages($current_id, $user_id, $property_id);
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Chat - <?php echo htmlspecialchars($partner_name); ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container mt-4">
  <div class="card shadow-sm border-0 rounded-4">
    <div class="card-header bg-success text-white d-flex justify-content-between align-items-center">
      <h5 class="mb-0">💬 Chat with <?php echo htmlspecialchars($partner_name); ?></h5>
      <a href="<?php echo $current_role === 'buyer' ? 'buyer_dashboard.php' : 'seller_dashboard.php'; ?>" 
         class="btn btn-outline-light btn-sm">⬅ Back to Dashboard</a>
    </div>

    <div class="card-body" style="height: 400px; overflow-y: auto;">
      <p class="text-center text-muted mb-2"><b>🏡 <?php echo htmlspecialchars($property_title); ?></b></p>
      <hr>
      <?php if ($messages->num_rows > 0): ?>
        <?php while ($msg = $messages->fetch_assoc()): ?>
  <div class="mb-3">
    <?php if ($msg['sender_id'] == $current_id): ?>
      <div class="text-end">
        <span class="badge bg-success text-white p-2">
          <?php echo htmlspecialchars($msg['message']); ?>
        </span><br>
        <small class="text-muted d-block text-end">
          <?php echo date('M d, Y h:i A', strtotime($msg['created_at'])); ?>
        </small>
      </div>
    <?php else: ?>
      <div class="text-start">
        <span class="badge bg-secondary text-white p-2">
          <?php echo htmlspecialchars($msg['message']); ?>
        </span><br>
        <small class="text-muted d-block text-start">
          <?php echo date('M d, Y h:i A', strtotime($msg['created_at'])); ?>
        </small>
      </div>
    <?php endif; ?>
  </div>
<?php endwhile; ?>

      <?php else: ?>
        <p class="text-center text-muted">No messages yet. Start the conversation!</p>
      <?php endif; ?>
    </div>

    <div class="card-footer bg-white">
      <form method="POST" class="d-flex gap-2">
        <input type="text" name="message" class="form-control" placeholder="Type your message..." required>
        <button type="submit" class="btn btn-success">Send</button>
      </form>
    </div>
  </div>
</div>

</body>
</html>
