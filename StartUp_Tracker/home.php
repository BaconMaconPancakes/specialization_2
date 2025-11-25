<?php
session_start();

// Database connection
$conn = new mysqli("localhost", "root", "", "startuptracker");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Fetch all businesses with user information
$stmt = $conn->prepare("
    SELECT b.*, u.username, u.profile_image 
    FROM businesses b 
    LEFT JOIN user_details u ON b.user_id = u.id 
    ORDER BY b.created_at DESC
");
$stmt->execute();
$businesses = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="./css/home.css">
    <link rel="stylesheet" href="./css/sidepanel.css">
    <title>Home - Business Directory</title>
    
</head>
<body>
    
    <!--Sidepanel-->
    <?php include 'sidepanel.php';?>

    <!-- Main Header Section -->
    <div class="header">
        <h1>Discover Local Businesses</h1>
        <p>Find amazing businesses in your community</p>
    </div>
    
    <!-- Business Grid Display (3x3 layout) -->
    <div class="business-grid">
        <?php if ($businesses->num_rows > 0): ?>
            <?php while ($business = $businesses->fetch_assoc()): ?>
                <!-- Each business card redirects to businessDescription.php -->
                <div class="business-card" onclick="navigateToBusiness(<?php echo $business['user_id']; ?>)">
                    <div class="business-image-container">
                        <?php 
                        // Decode JSON array of business images
                        $images = json_decode($business['images'], true);
                        $image_count = is_array($images) ? count($images) : 0;
                        ?>
                        
                        <!-- Display first business image or placeholder -->
                        <?php if (!empty($images) && isset($images[0])): ?>
                            <img src="<?php echo htmlspecialchars($images[0]); ?>" alt="<?php echo htmlspecialchars($business['business_name']); ?>" class="business-image">
                            <!-- Show image count badge if more than 1 image -->
                            <?php if ($image_count > 1): ?>
                                <div class="image-count-badge">+<?php echo $image_count - 1; ?> more</div>
                            <?php endif; ?>
                        <?php else: ?>
                            <div class="business-image" style="background: #f0f0f0; display: flex; align-items: center; justify-content: center; color: #999;">
                                No Image Available
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="business-content">
                        <!-- Business name display -->
                        <div class="business-name"><?php echo htmlspecialchars($business['business_name']); ?></div>
                        
                        <!-- Business description (truncated to 3 lines) -->
                        <div class="business-description">
                            <?php echo htmlspecialchars($business['description']); ?>
                        </div>
                        
                        <!-- Business owner information -->
                        <div class="business-owner">
                            <?php if ($business['profile_image']): ?>
                                <img src="<?php echo htmlspecialchars($business['profile_image']); ?>" alt="Owner" class="owner-image">
                            <?php else: ?>
                                <div class="owner-image placeholder">?</div>
                            <?php endif; ?>
                            <span class="owner-name">By <?php echo htmlspecialchars($business['username']); ?></span>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <!-- Display message when no businesses are found -->
            <div class="no-businesses">
                <h3>No businesses found</h3>
                <p>Be the first to advertise your business!</p>
            </div>
        <?php endif; ?>
    </div>

    <!-- Logout Confirmation Toast -->
    <div class="toast" id="logoutToast">
        <h3>Do you want to log out?</h3>
        <div class="toast-buttons">
            <button class="toast-btn yes" id="confirmLogout">Yes</button>
            <button class="toast-btn no" id="cancelLogout">No</button>
        </div>
    </div>

    <script>
        /**
         * Initialize all event listeners when DOM is loaded
         */
        document.addEventListener('DOMContentLoaded', function() {
            initializeBusinessCards();
            initializeLogoutFunction();
        });
        
        /**
         * Initialize business card click animations and effects
         */
        function initializeBusinessCards() {
            const businessCards = document.querySelectorAll('.business-card');
            
            businessCards.forEach((card, index) => {
                // Add staggered fade-in animation
                card.style.animationDelay = `${(index % 9) * 0.1}s`;
                
                // Add click ripple effect
                card.addEventListener('click', function(e) {
                    addRippleEffect(this, e);
                });
            });
        }
        
        /**
         * Add ripple effect to clicked business card
         * @param {Element} element - The clicked card element
         * @param {Event} event - The click event
         */
        function addRippleEffect(element, event) {
            const ripple = document.createElement('div');
            const rect = element.getBoundingClientRect();
            const size = Math.max(rect.width, rect.height);
            const x = event.clientX - rect.left - size / 2;
            const y = event.clientY - rect.top - size / 2;
            
            ripple.style.cssText = `
                position: absolute;
                border-radius: 50%;
                background: rgba(0,123,255,0.3);
                pointer-events: none;
                transform: scale(0);
                animation: ripple 0.6s ease-out;
                width: ${size}px;
                height: ${size}px;
                left: ${x}px;
                top: ${y}px;
            `;
            
            element.style.position = 'relative';
            element.style.overflow = 'hidden';
            element.appendChild(ripple);
            
            // Remove ripple after animation
            setTimeout(() => {
                ripple.remove();
            }, 600);
        }
        
        /**
         * Navigate to business description page with smooth transition
         * @param {number} businessId - The ID of the business to navigate to
         */
        function navigateToBusiness(businessId) {
            // Add a small delay for visual feedback
            setTimeout(() => {
                window.location.href = `businessDescription.php?id=${businessId}`;
            }, 150);
        }
        
        /**
         * Initialize logout confirmation functionality
         */
        function initializeLogoutFunction() {
            const logoutBtn = document.getElementById('logoutBtn');
            const logoutToast = document.getElementById('logoutToast');
            const confirmLogout = document.getElementById('confirmLogout');
            const cancelLogout = document.getElementById('cancelLogout');
            
            /**
             * Show the logout confirmation toast with animation
             */
            function showLogoutToast() {
                logoutToast.classList.add('show');
                document.body.style.overflow = 'hidden';
            }
            
            /**
             * Hide the logout confirmation toast with animation
             */
            function hideLogoutToast() {
                logoutToast.classList.remove('show');
                document.body.style.overflow = '';
            }
        }
        
        // Add ripple animation keyframes dynamically
        const rippleStyle = document.createElement('style');
        rippleStyle.textContent = `
            @keyframes ripple {
                to {
                    transform: scale(2);
                    opacity: 0;
                }
            }
        `;
        document.head.appendChild(rippleStyle);
    </script>
</body>
</html>