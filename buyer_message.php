<?php
session_start();
require_once 'Chat.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'buyer') {
    header("Location: login_form.php");
    exit;
}

$chat = new Chat();
$buyer_id = $_SESSION['user']['id'];
$seller_id = $_GET['seller_id'] ?? null;
$property_id = $_GET['property_id'] ?? null;

if (!$seller_id || !$property_id) {
    die("Invalid chat session.");
}

// ✅ Handle message sending
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['message'])) {
    $chat->sendMessage($buyer_id, $seller_id, $property_id, trim($_POST['message']));
    header("Location: buyer_message.php?seller_id=$seller_id&property_id=$property_id");
    exit;
}

$messages = $chat->getMessages($buyer_id, $seller_id, $property_id);
$seller_name = $chat->getUserName($seller_id);
$property_title = $chat->getProperty($property_id);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Chat with Seller | House System</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-4">
  <a href="buyer_dashboard.php" class="btn btn-outline-secondary btn-sm mb-3">⬅ Back</a>

  <div class="card shadow-sm">
    <div class="card-header bg-success text-white">
      <h5 class="mb-0">Chat with <?php echo htmlspecialchars($seller_name); ?></h5>
      <small>Property: <?php echo htmlspecialchars($property_title); ?></small>
    </div>
    <div class="card-body" style="height: 400px; overflow-y: auto;">
      <?php while ($msg = $messages->fetch_assoc()): ?>
        <div class="mb-2">
          <div class="<?php echo $msg['sender_id'] == $buyer_id ? 'text-end' : 'text-start'; ?>">
            <span class="badge <?php echo $msg['sender_id'] == $buyer_id ? 'bg-success' : 'bg-secondary'; ?>">
              <?php echo htmlspecialchars($msg['message']); ?>
            </span>
          </div>
        </div>
      <?php endwhile; ?>
    </div>
    <div class="card-footer">
      <form method="post" class="d-flex">
        <input type="text" name="message" class="form-control me-2" placeholder="Type a message..." required>
        <button class="btn btn-success">Send</button>
      </form>
    </div>
  </div>
</div>
</body>
</html>
