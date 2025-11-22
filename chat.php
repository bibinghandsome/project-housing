<?php
require_once 'Database.php';

class Chat extends Database {
    // ✅ Fetch all messages between two users for a property
    public function getMessages($user1, $user2, $property_id) {
        $stmt = $this->conn->prepare("
            SELECT * FROM messages 
            WHERE ((sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?))
              AND property_id = ?
            ORDER BY created_at ASC
        ");
        $stmt->bind_param("iiiii", $user1, $user2, $user2, $user1, $property_id);
        $stmt->execute();
        return $stmt->get_result();
    }

    // ✅ Send a message
    public function sendMessage($sender_id, $receiver_id, $property_id, $message) {
        $stmt = $this->conn->prepare("
            INSERT INTO messages (sender_id, receiver_id, property_id, message, created_at)
            VALUES (?, ?, ?, ?, NOW())
        ");
        $stmt->bind_param("iiis", $sender_id, $receiver_id, $property_id, $message);
        return $stmt->execute();
    }

    // ✅ Get partner name
    public function getUserName($id) {
        $stmt = $this->conn->prepare("SELECT name FROM users WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $res = $stmt->get_result()->fetch_assoc();
        return $res ? $res['name'] : "Unknown";
    }

    // ✅ Get property info
    public function getProperty($id) {
        $stmt = $this->conn->prepare("SELECT title FROM properties WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $res = $stmt->get_result()->fetch_assoc();
        return $res ? $res['title'] : "Unknown Property";
    }
}
?>
