<?php
session_start();
require_once 'Database.php';

class Auth extends Database {
    public function login($email, $password) {
        $stmt = $this->conn->prepare("SELECT id, name, password, role FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($user = $result->fetch_assoc()) {
            if (password_verify($password, $user['password'])) {
                $_SESSION['user'] = $user;
                return true;
            }
        }
        return false;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $auth = new Auth();
    if ($auth->login($_POST['email'], $_POST['password'])) {
        $role = $_SESSION['user']['role'];
        if ($role === 'seller') header("Location: seller_dashboard.php");
        else header("Location: buyer_dashboard.php");
    } else {
        $_SESSION['error'] = "Invalid credentials!";
        header("Location: login_form.php");
    }
    exit;
}
?>
