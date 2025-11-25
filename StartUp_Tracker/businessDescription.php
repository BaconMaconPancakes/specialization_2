<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_details'])) {
    header("Location: login.php");
    exit();
}

// Database connection using MySQLi
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "startuptracker";

$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Get business ID from URL parameter
$business_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Check if user has created a business (for fallback)
$stmt = $conn->prepare("SELECT * FROM businesses WHERE user_id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
$user_business = $result->fetch_assoc();
$stmt->close();

// If no business ID provided, try to use user's own business
if ($business_id === 0) {
    if ($user_business) {
        $business_id = $user_business['id'];
        $business = $user_business;
    } else {
        // User doesn't have a business yet, show message
        $no_business = true;
    }
} else {
    // Fetch business details using provided ID
    $stmt = $conn->prepare("SELECT * FROM businesses WHERE id = ?");
    $stmt->bind_param("i", $business_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $business = $result->fetch_assoc();
    $stmt->close();

    if (!$business) {
        die("Business not found");
    }
}

// Only process business data if we have a business to show
if (!isset($no_business)) {
    // Process images (assuming comma-separated values)
    $images = !empty($business['images']) ? explode(',', $business['images']) : [];

    // Calculate average rating
    $stmt = $conn->prepare("SELECT AVG(rating) as avg_rating, COUNT(*) as total_ratings FROM business_ratings WHERE business_id = ?");
    $stmt->bind_param("i", $business_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $rating_data = $result->fetch_assoc();
    $avg_rating = round($rating_data['avg_rating'], 1);
    $total_ratings = $rating_data['total_ratings'];
    $stmt->close();

    // Check if current user has already rated this business
    $stmt = $conn->prepare("SELECT rating FROM business_ratings WHERE business_id = ? AND user_id = ?");
    $stmt->bind_param("ii", $business_id, $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    $user_rating = $result->fetch_assoc();
    $stmt->close();

    // Check if current user is the creator of this business
    $is_creator = ($business['user_id'] == $_SESSION['user_id']);

    // Fetch comments with user details
    $stmt = $conn->prepare("
        SELECT c.*, u.username, u.profile_image,
               COALESCE(br.rating, 0) as user_rating
        FROM comments c 
        JOIN users u ON c.user_id = u.id 
        LEFT JOIN business_ratings br ON c.user_id = br.user_id AND br.business_id = c.business_id
        WHERE c.business_id = ? 
        ORDER BY c.created_at DESC
    ");
    $stmt->bind_param("i", $business_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $comments = [];
    while ($row = $result->fetch_assoc()) {
        $comments[] = $row;
    }
    $stmt->close();
} else {
    // Default values for users without business
    $images = [];
    $avg_rating = 0;
    $total_ratings = 0;
    $user_rating = null;
    $is_creator = false;
    $comments = [];
}

// Handle comment submission (only if we have a valid business)
if ($_POST && isset($_POST['comment']) && !isset($no_business)) {
    $comment = trim($_POST['comment']);
    if (!empty($comment)) {
        $stmt = $conn->prepare("INSERT INTO comments (business_id, user_id, comment, created_at) VALUES (?, ?, ?, NOW())");
        $stmt->bind_param("iis", $business_id, $_SESSION['user_id'], $comment);
        $stmt->execute();
        $stmt->close();
        header("Location: businessDescription.php?id=" . $business_id);
        exit();
    }
}

// Handle rating submission (only if we have a valid business)
if ($_POST && isset($_POST['rating']) && !isset($no_business)) {
    $rating = intval($_POST['rating']);
    if ($rating >= 1 && $rating <= 5 && !$is_creator) {
        if ($user_rating) {
            // Update existing rating
            $stmt = $conn->prepare("UPDATE business_ratings SET rating = ? WHERE business_id = ? AND user_id = ?");
            $stmt->bind_param("iii", $rating, $business_id, $_SESSION['user_id']);
            $stmt->execute();
            $stmt->close();
        } else {
            // Insert new rating
            $stmt = $conn->prepare("INSERT INTO business_ratings (business_id, user_id, rating, created_at) VALUES (?, ?, ?, NOW())");
            $stmt->bind_param("iii", $business_id, $_SESSION['user_id'], $rating);
            $stmt->execute();
            $stmt->close();
        }
        header("Location: businessDescription.php?id=" . $business_id);
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="css/BsDescStyle.css" rel="stylesheet">
    <link rel="stylesheet" href="./css/sidepanel.css">
    <title><?php echo htmlspecialchars($business['business_name']); ?> - Business Details</title>

</head>
<body>
    <?php include 'sidepanel.php';?>

    <div class="container">
        <?php if (isset($no_business)): ?>
            <!-- Message for users without business -->
            <div class="no-business-message">
                <h2>🚀 You Haven't Created a Business Yet!</h2>
                <p>To view business details, you need to either create your own business or visit a specific business page from the home page.</p>
                <p>Start your entrepreneurial journey today!</p>
                <a href="profile.php" class="create-business-btn">Create Your Business</a>
            </div>
        <?php else: ?>
            <!-- Business Title -->
            <h1 class="business-title"><?php echo htmlspecialchars($business['business_name']); ?></h1>

            <!-- Image Gallery -->
            <div class="image-gallery">
                <?php if (!empty($images) && !empty($images[0])): ?>
                    <div class="image-container">
                        <?php foreach ($images as $index => $image): ?>
                            <img src="<?php echo htmlspecialchars(trim($image)); ?>" 
                                 alt="Business Image" 
                                 class="gallery-image" 
                                 id="image-<?php echo $index; ?>"
                                 style="<?php echo $index === 0 ? 'display: block;' : 'display: none;'; ?>">
                        <?php endforeach; ?>
                        
                        <?php if (count($images) > 1): ?>
                            <button class="nav-button prev" onclick="previousImage()">❮</button>
                            <button class="nav-button next" onclick="nextImage()">❯</button>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="no-images">
                        <p>No images available for this business</p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Business Description -->
            <div class="description">
                <h3>About This Business</h3>
                <p><?php echo nl2br(htmlspecialchars($business['description'])); ?></p>
            </div>

            <!-- Rating Section -->
            <div class="rating-section">
                <div class="rating-display">
                    <div class="stars">
                        <?php
                        // Display average rating stars
                        for ($i = 1; $i <= 5; $i++) {
                            if ($i <= $avg_rating) {
                                echo '★';
                            } elseif ($i - 0.5 <= $avg_rating) {
                                echo '☆';
                            } else {
                                echo '☆';
                            }
                        }
                        ?>
                    </div>
                    <div class="rating-text">
                        <?php echo $avg_rating ? $avg_rating . ' out of 5 (' . $total_ratings . ' reviews)' : 'No ratings yet'; ?>
                    </div>
                </div>

                <!-- Rating Form (only show if user is not the creator) -->
                <?php if (!$is_creator): ?>
                    <form class="rating-form" method="POST">
                        <p><?php echo $user_rating ? 'Update your rating:' : 'Rate this business:'; ?></p>
                        <div class="star-rating">
                            <input type="radio" name="rating" value="5" id="5-stars" <?php echo ($user_rating && $user_rating['rating'] == 5) ? 'checked' : ''; ?>>
                            <label for="5-stars">★</label>
                            <input type="radio" name="rating" value="4" id="4-stars" <?php echo ($user_rating && $user_rating['rating'] == 4) ? 'checked' : ''; ?>>
                            <label for="4-stars">★</label>
                            <input type="radio" name="rating" value="3" id="3-stars" <?php echo ($user_rating && $user_rating['rating'] == 3) ? 'checked' : ''; ?>>
                            <label for="3-stars">★</label>
                            <input type="radio" name="rating" value="2" id="2-stars" <?php echo ($user_rating && $user_rating['rating'] == 2) ? 'checked' : ''; ?>>
                            <label for="2-stars">★</label>
                            <input type="radio" name="rating" value="1" id="1-stars" <?php echo ($user_rating && $user_rating['rating'] == 1) ? 'checked' : ''; ?>>
                            <label for="1-stars">★</label>
                        </div>
                        <button type="submit" class="submit-rating">Submit Rating</button>
                    </form>
                <?php else: ?>
                    <p style="text-align: center; color: #666; font-style: italic;">You cannot rate your own business</p>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Comments Section (Outside Container) - Only show if we have a business -->
    <?php if (!isset($no_business)): ?>
        <div class="divider"></div>
        
        <div style="max-width: 1200px; margin: 0 auto; padding: 0 20px;">
            <h2 class="comments-title">Comments</h2>

            <!-- Comment Form -->
            <div class="comment-form">
                <form method="POST">
                    <textarea name="comment" class="comment-textarea" placeholder="Write your comment here..." required></textarea>
                    <button type="submit" class="comment-submit">Post Comment</button>
                </form>
            </div>

            <!-- Comments List -->
            <?php if (!empty($comments)): ?>
                <?php foreach ($comments as $comment): ?>
                    <div class="comment">
                        <div class="comment-header">
                            <?php if (!empty($comment['profile_image'])): ?>
                                <img src="<?php echo htmlspecialchars($comment['profile_image']); ?>" alt="Profile" class="profile-image">
                            <?php else: ?>
                                <div class="default-avatar">
                                    <?php echo strtoupper(substr($comment['username'], 0, 1)); ?>
                                </div>
                            <?php endif; ?>
                            
                            <div class="user-info">
                                <h4><?php echo htmlspecialchars($comment['username']); ?></h4>
                                <?php if ($comment['user_rating'] > 0): ?>
                                    <div class="user-rating">
                                        <?php
                                        for ($i = 1; $i <= 5; $i++) {
                                            echo ($i <= $comment['user_rating']) ? '★' : '☆';
                                        }
                                        ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="comment-content">
                            <?php echo nl2br(htmlspecialchars($comment['comment'])); ?>
                        </div>
                        
                        <div class="comment-date">
                            <?php echo date('M j, Y g:i A', strtotime($comment['created_at'])); ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="no-comments">
                    <p>No comments yet. Be the first to share your thoughts!</p>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <script>
        // Image gallery navigation functionality
        let currentImageIndex = 0;
        const images = document.querySelectorAll('.gallery-image');
        const totalImages = images.length;

        function showImage(index) {
            // Hide all images
            images.forEach(img => img.style.display = 'none');
            
            // Show current image
            if (images[index]) {
                images[index].style.display = 'block';
            }
        }

        function nextImage() {
            currentImageIndex = (currentImageIndex + 1) % totalImages;
            showImage(currentImageIndex);
        }

        function previousImage() {
            currentImageIndex = (currentImageIndex - 1 + totalImages) % totalImages;
            showImage(currentImageIndex);
        }

        // Auto-rotate images every 5 seconds (optional)
        if (totalImages > 1) {
            setInterval(nextImage, 5000);
        }

        // Add smooth scrolling to comments section
        document.addEventListener('DOMContentLoaded', function() {
            const comments = document.querySelectorAll('.comment');
            
            // Animate comments on scroll
            const observerOptions = {
                threshold: 0.1,
                rootMargin: '0px 0px -50px 0px'
            };

            const observer = new IntersectionObserver(function(entries) {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.style.opacity = '1';
                        entry.target.style.transform = 'translateY(0)';
                    }
                });
            }, observerOptions);

            comments.forEach(comment => {
                comment.style.opacity = '0';
                comment.style.transform = 'translateY(20px)';
                comment.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
                observer.observe(comment);
            });
        });

        // Form validation and animation
        document.querySelector('form[method="POST"]').addEventListener('submit', function(e) {
            const textarea = this.querySelector('textarea[name="comment"]');
            if (textarea && textarea.value.trim() === '') {
                e.preventDefault();
                textarea.style.borderColor = '#ff6b6b';
                textarea.focus();
                setTimeout(() => {
                    textarea.style.borderColor = '#e0e0e0';
                }, 2000);
            }
        });
    </script>
</body>
</html>

<?php
// Close database connection
$conn->close();
?>