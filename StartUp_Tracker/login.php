<?php
session_start();
require_once 'db.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    
    if (empty($email) || empty($password)) {
        $error = 'Please fill in all fields';
    } else {
        $user = validateLogin($email, $password, $pdo);
        if ($user) {
            // ✅ Store all user info in one array for consistency
            $_SESSION['user_details'] = [
                'id'       => $user['id'],
                'username' => $user['username'],
                'email'    => $user['email'] ?? null
            ];
            
            // PREVENT BACK BUTTON ISSUES: Use POST-REDIRECT-GET pattern
            header('Location: home.php');
            exit();
        } else {
            $error = 'Invalid username or password';
        }
    }
}

// PREVENT BROWSER CACHING: Add cache control headers
// This prevents the browser from caching the page and showing stale data
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="css/login.css">
    <title>Login</title>
</head>
<body>
    <div class="login-container">
        <div class="login-header">
            <h1>Login</h1>
            <p>Welcome back! Please login to your account.</p>
        </div>

        <?php if ($error): ?>
            <div class="error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <!-- SHOW SUCCESS MESSAGE: Display success message when redirected from signup -->
        <?php if (isset($_GET['signup']) && $_GET['signup'] === 'success'): ?>
            <div class="success">Account created successfully! Please login with your credentials.</div>
        <?php endif; ?>

        <form method="POST" id="loginForm" >
            <div class="form-group">
                <label for="email">Email:</label>
                <input type="email" id="email" name="email" required>
            </div>

            <div class="form-group" >
                <label for="password">Password:</label>
                <input type="password" id="password" name="password" required>
            </div>

            <button type="submit" class="login-btn">Login</button>
        </form>

        <div class="links-container">
            <a href="forgotPassword.php">Forgot password?</a>
            <a href="signup.php">First time user? Click here to Signup.</a>
        </div>
    </div>

    <div id="toast" class="toast"></div>

    <script>
        // Show toast notification
        function showToast(message, type = 'success') {
            const toast = document.getElementById('toast');
            toast.textContent = message;
            toast.className = 'toast';
            
            if (type === 'success') {
                toast.style.background = '#4CAF50';
            } else {
                toast.style.background = '#f44336';
            }
            
            toast.classList.add('show');
            
            setTimeout(() => {
                toast.classList.remove('show');
            }, 3000);
        }

        // Check if login was successful and redirect
        // REMOVED: JavaScript redirect logic since we now use server-side redirect
        // SHOW SUCCESS TOAST: Display when redirected from signup
        <?php if (isset($_GET['signup']) && $_GET['signup'] === 'success'): ?>
            showToast('Account created successfully! Please login.', 'success');
        <?php endif; ?>

        <?php if ($error): ?>
            showToast('<?php echo addslashes($error); ?>', 'error');
        <?php endif; ?>

        // PREVENT FORM RESUBMISSION: Clear form data after error display
        // This prevents the form from being resubmitted when user goes back
        if (window.history.replaceState) {
            window.history.replaceState(null, null, window.location.href);
        }
    </script>
</body>
</html>