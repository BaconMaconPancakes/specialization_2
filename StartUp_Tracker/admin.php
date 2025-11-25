<?php
session_start();
require "db.php"; // loads $pdo

// Handle admin login
if (isset($_POST['login'])) {
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);

    // Query the database for admin user
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND username = ?");
    $stmt->execute([$email, 'admin']); // username must be 'admin'
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($admin && $email === 'lyndongopal@gmail.com' && $password === '123') {
        // login successful
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_email'] = $email;
    } else {
        $login_error = "Invalid credentials!";
    }
}


?>


<?php

// Fetch feedback and statistics
try {
    $stmt = $pdo->query("SELECT * FROM feedback ORDER BY id DESC");
    $feedbacks = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $totalComments = count($feedbacks);
    $totalPositive = 0;
    $totalNegative = 0;
    foreach ($feedbacks as $f) {
        if ($f['sentiment'] === 'positive') $totalPositive++;
        if ($f['sentiment'] === 'negative') $totalNegative++;
    }
} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <link rel="stylesheet" href="css/admin.css">
    <link rel="stylesheet" href="css/sidepanel.css">
</head>
<body>
    <?php include 'sidepanel.php';?>

    <div class="admin-header">
        <h2>Admin Dashboard</h2>
    </div> 
    <div class="admin-container">
        <div class="first-title">
            <h2>Overview:</h2>
        </div>
            <ul>
                <li>Total Comments: <?= $totalComments ?></li>
                <li>Total Positive Feedback: <?= $totalPositive ?></li>
                <li>Total Negative Feedback: <?= $totalNegative ?></li>
            </ul>

        <div class="title">
            <h3>All Feedback</h3>
        </div>
        <div class="feedback-list">
        <table border="1" cellpadding="5" cellspacing="0">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>User</th>
                    <th>Email</th>
                    <th>Comment</th>
                    <th>Sentiment</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($feedbacks as $f): ?>
                    <tr>
                        <td><?= htmlspecialchars($f['id']) ?></td>
                        <td><?= htmlspecialchars($f['username']) ?></td>
                        <td><?= htmlspecialchars($f['email']) ?></td>
                        <td><?= htmlspecialchars($f['comment']) ?></td>
                        <td><?= ucfirst($f['sentiment']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        </div>

        <h3>Positive Feedback</h3>
        <ul>
            <?php foreach ($feedbacks as $f) {
                if ($f['sentiment'] === 'positive') echo "<li>".htmlspecialchars($f['comment'])."</li>";
            } ?>
        </ul>

        <h3>Negative Feedback</h3>
        <ul>
            <?php foreach ($feedbacks as $f) {
                if ($f['sentiment'] === 'negative') echo "<li>".htmlspecialchars($f['comment'])."</li>";
            } ?>
        </ul>
    </div>
</body>
</html>
