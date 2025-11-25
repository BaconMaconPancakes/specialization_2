<?php
session_start();
require "db.php";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $password = trim($_POST['password']);

    // fetch hardcoded admin
    $stmt = $pdo->prepare("SELECT * FROM user_details WHERE email = 'lyndongopal@gmail.com'");
    $stmt->execute();
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($admin && password_verify($password, $admin['password'])) {
        $_SESSION['admin_logged_in'] = true;
            $_SESSION['user_details'] = [
                'id' => $admin['id'],
                'username' => $admin['username'],
                'email' => $admin['email']
            ];

        $_SESSION['admin_email'] = $admin['email'];
        header("Location: admin.php");

        var_dump($admin);
        var_dump(password_verify($password, $admin['password'] ?? ''));

        exit;
    } else {
        $login_error = "Invalid credentials!";
    }

}
?>
