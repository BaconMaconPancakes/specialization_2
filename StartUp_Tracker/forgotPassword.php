<?php
session_start();

// PREVENT BROWSER CACHING: Add cache control headers to prevent back button issues
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

// Database connection - XAMPP default settings
$host = 'localhost';
$dbname = 'startuptracker';
$username = 'root';  // Default XAMPP username
$password = '';      // Default XAMPP password (empty)

try {
    $conn = new mysqli($host, $username, $password, $dbname);
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }
} catch (Exception $e) {
    die("Database connection error: " . $e->getMessage());
}

$message = '';
$success = false;

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Handle password reset (changing password)
    $email = filter_var($_POST['email'] ?? '', FILTER_SANITIZE_EMAIL);
    $new_pass = $_POST['new_password'] ?? '';
    $re_pass = $_POST['re_password'] ?? '';

    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = 'Please enter a valid email address';
    } elseif (empty($new_pass) || empty($re_pass)) {
        $message = 'Please fill in all password fields';
    } elseif ($new_pass !== $re_pass) {
        $message = 'Passwords do not match!';
    } elseif (strlen($new_pass) < 6) {
        $message = 'Password must be at least 6 characters long';
    } else {
        try {
            // Check if email exists first
            $stmt = $conn->prepare("SELECT id FROM user_details WHERE email = ?");
            if (!$stmt) {
                throw new Exception("Database error: " . $conn->error);
            }
            
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                // Hash password for security
                $hashed_pass = password_hash($new_pass, PASSWORD_DEFAULT);

                // Update password in DB using prepared statement
                $update_stmt = $conn->prepare("UPDATE user_details SET password = ? WHERE email = ?");
                if (!$update_stmt) {
                    throw new Exception("Database error: " . $conn->error);
                }
                
                $update_stmt->bind_param("ss", $hashed_pass, $email);
                
                if ($update_stmt->execute()) {
                    $message = 'Password successfully updated!';
                    $success = true;
                    
                    // Add JavaScript for success toast and redirect
                    echo "<script>
                        document.addEventListener('DOMContentLoaded', function() {
                            const toast = document.createElement('div');
                            toast.innerText = 'Changed successfully!';
                            toast.style.position = 'fixed';
                            toast.style.bottom = '20px';
                            toast.style.right = '20px';
                            toast.style.background = '#4CAF50';
                            toast.style.color = 'white';
                            toast.style.padding = '10px 20px';
                            toast.style.borderRadius = '5px';
                            toast.style.boxShadow = '0 2px 8px rgba(0,0,0,0.3)';
                            toast.style.zIndex = '1000';
                            document.body.appendChild(toast);
                            
                            // Redirect after 2 seconds
                            setTimeout(() => {
                                window.location.href = 'login.php';
                            }, 2000);
                        });
                    </script>";
                } else {
                    $message = 'Error updating password. Please try again.';
                }
                $update_stmt->close();
            } else {
                $message = 'Email does not exist in our database. Please check your email address.';
            }
            $stmt->close();
        } catch (mysqli_sql_exception $e) {
            // Handle specific database errors
            if (strpos($e->getMessage(), "doesn't exist") !== false) {
                $message = 'System error: Database table not found. Please contact administrator.';
            } else {
                $message = 'Database error occurred. Please try again later.';
            }
            error_log("Database error in forgotPassword.php: " . $e->getMessage());
        } catch (Exception $e) {
            $message = 'An unexpected error occurred. Please try again.';
            error_log("Error in forgotPassword.php: " . $e->getMessage());
        }
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .container {
            background: white;
            padding: 2rem;
            border-radius: 10px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
            width: 100%;
            max-width: 400px;
            position: relative;
        }

        .header {
            text-align: center;
            margin-bottom: 2rem;
            margin-top: 1rem;
            color: #333;
        }

        .header h1 {
            margin-bottom: 0.5rem;
            font-size: 1.5rem;
        }

        .header p {
            color: #666;
            font-size: 0.9rem;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: #555;
            font-weight: 500;
        }

        .form-group input {
            width: 100%;
            padding: 0.75rem;
            border: 2px solid #ddd;
            border-radius: 5px;
            font-size: 1rem;
            transition: border-color 0.3s;
        }

        .form-group input:focus {
            outline: none;
            border-color: #667eea;
        }

        .btn {
            width: 100%;
            padding: 0.75rem;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 5px;
            font-size: 1rem;
            cursor: pointer;
            transition: transform 0.2s;
            margin-top: 1rem;
        }

        .btn:hover {
            transform: translateY(-2px);
        }

        .message {
            padding: 0.75rem;
            border-radius: 5px;
            margin-bottom: 1rem;
            text-align: center;
        }

        .message.success {
            color: #27ae60;
            background: #eafaf1;
            border: 1px solid #27ae60;
        }

        .message.error {
            color: #e74c3c;
            background: #ffeaea;
            border: 1px solid #e74c3c;
        }

        /* space between button and back link */
        .space-top {
            margin-top: 20px; /* adjust space as needed */
        }

        .space-top a {
            color: #667eea;
            text-decoration: none;
            font-size: 0.9rem;
            transition: color 0.3s;
        }

        .space-top a:hover {
            color: #764ba2;
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🔑 Reset Password</h1>
            <p>Enter your details to change password</p>
        </div>

        <?php if ($message): ?>
            <div class="message <?php echo $success ? 'success' : 'error'; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label for="email">Enter email address:</label>
                <input type="email" id="email" name="email" required>
            </div>
            
            <div class="form-group">
                <label for="new_password">Enter new password:</label>
                <input type="password" id="new_password" name="new_password" required minlength="6">
            </div>
            
            <div class="form-group">
                <label for="re_password">Re-type new password:</label>
                <input type="password" id="re_password" name="re_password" required minlength="6">
            </div>
            
            <button type="submit" class="btn">Change Password</button>
            <div class="space-top">
                <a href="javascript:history.back()">← Back</a>
            </div>
        </form>
    </div>

    <script>
        // PREVENT FORM RESUBMISSION: Clear form data after message display
        if (window.history.replaceState) {
            window.history.replaceState(null, null, window.location.href);
        }
    </script>
</body>
</html>