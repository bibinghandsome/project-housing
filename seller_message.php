<?php
session_start();
require_once 'Chat.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'seller') {
    header("Location: login_form.php");
    exit;
}

$chat = new Chat();
$seller_id = $_SESSION['user']['id'];
$buyer_id = $_GET['buyer_id'] ?? null;
$property_id = $_GET['property_id'] ?? null;

if (!$buyer_id || !$property_id) {
    die("Invalid chat session.");
}

// ✅ Handle message sending
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['message'])) {
    $chat->sendMessage($seller_id, $buyer_id, $property_id, trim($_POST['message']));
    header("Location: seller_message.php?buyer_id=$buyer_id&property_id=$property_id");
    exit;
}

$messages = $chat->getMessages($seller_id, $buyer_id, $property_id);
$buyer_name = $chat->getUserName($buyer_id);
$property_title = $chat->getProperty($property_id);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Chat with Buyer | House System</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-4">
  <a href="seller_dashboard.php" class="btn btn-outline-secondary btn-sm mb-3">⬅ Back</a>

  <div class="card shadow-sm border-0 rounded-4">
    <div class="card-header bg-primary text-white">
      <h5 class="mb-0">💬 Chat with <?php echo htmlspecialchars($buyer_name); ?></h5>
      <small>🏡 Property: <?php echo htmlspecialchars($property_title); ?></small>
    </div>

    <div class="card-body" style="height: 400px; overflow-y: auto;">
      <?php if ($messages->num_rows > 0): ?>
        <?php while ($msg = $messages->fetch_assoc()): ?>
          <div class="mb-3">
            <?php if ($msg['sender_id'] == $seller_id): ?>
              <div class="text-end">
                <span class="badge bg-primary text-white p-2">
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
      <form method="post" class="d-flex gap-2">
        <input type="text" name="message" class="form-control" placeholder="Type a message..." required>
        <button class="btn btn-primary">Send</button>
      </form>
    </div>
  </div>
</div>
</body>
</html>
