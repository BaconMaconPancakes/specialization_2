<?php
session_start();
require "db.php"; // loads $pdo

// Check if the form was submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $comment = trim($_POST['comment']);
    $user_id = $_SESSION['user_details']['id'];
    $username  = $_SESSION['user_details']['username'];
    $email     = $_SESSION['user_details']['email'];

    // simple sentiment word lists
    $positiveWords = ["good","great","excellent","nice","amazing","happy","love"];
    $negativeWords = ["bad","poor","terrible","sad","hate","awful","worst"];

    $lower = strtolower($comment);
    $score = 0;

    // lexical scan
    foreach ($positiveWords as $p) {
        if (strpos($lower, $p) !== false) $score++;
    }
    foreach ($negativeWords as $n) {
        if (strpos($lower, $n) !== false) $score--;
    }

    // determine sentiment
    $sentiment = "neutral";
    if ($score > 0) $sentiment = "positive";
    if ($score < 0) $sentiment = "negative";

    // save to database (PDO)
    $stmt = $pdo->prepare("
        INSERT INTO feedback (user_id, username, email, comment, sentiment)
        VALUES (?, ?, ?, ?, ?)
    ");

    $stmt->execute([$user_id, $username, $email, $comment, $sentiment]);

    $success = true; // notify user
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Submit Feedback</title>
    <link rel="stylesheet" href="css/feedback.css">
    <link rel="stylesheet" href="css/sidepanel.css">
</head>
<body>
    <?php include 'sidepanel.php';?>

    <div class="feedback-container">
        <div class="feedback-header">
            <h2>Submit Your Feedback</h2>
        </div>

        <?php if (!empty($success)): ?>
            <p style="color: green;">Feedback submitted successfully!</p>
        <?php endif; ?>

        <div class="feedback-form">
            <form method="POST">
                <textarea name="comment" maxlength="255" required placeholder="Write your comments here"></textarea><br><br>
                <button type="submit" class="feedback-btn">Submit</button>
            </form>
        </div>
    </div>
    
</body>
</html>
