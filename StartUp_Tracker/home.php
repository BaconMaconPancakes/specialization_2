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
    <title>Home - Business Directory</title>
    <style>
        /* Reset and base styles */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: Arial, sans-serif;
            /* Background image can be changed here - uncomment and modify the line below */
            /* background-image: url('your-background-image.jpg'); */
            background-color: #f5f5f5;
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
            padding: 20px;
            overflow-x: hidden;
        }
        
        /* Pure CSS Hamburger Menu Icon */
        .hamburger {
            display: inline-block;
            cursor: pointer;
            transition: all 0.3s ease;
            width: 30px;
            height: 22px;
            position: relative;
        }
        
        .hamburger span {
            display: block;
            position: absolute;
            height: 3px;
            width: 100%;
            background: #333;
            border-radius: 3px;
            opacity: 1;
            left: 0;
            transform: rotate(0deg);
            transition: .25s ease-in-out;
        }
        
        .hamburger span:nth-child(1) {
            top: 0px;
        }
        
        .hamburger span:nth-child(2) {
            top: 9px;
        }
        
        .hamburger span:nth-child(3) {
            top: 18px;
        }
        
        /* Hamburger animation for open state */
        .hamburger.open span:nth-child(1) {
            top: 9px;
            transform: rotate(135deg);
        }
        
        .hamburger.open span:nth-child(2) {
            opacity: 0;
            left: -60px;
        }
        
        .hamburger.open span:nth-child(3) {
            top: 9px;
            transform: rotate(-135deg);
        }
        
        /* Side panel overlay */
        .overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 999;
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s ease;
        }
        
        .overlay.active {
            opacity: 1;
            visibility: visible;
        }
        
        /* Side panel styles */
        .side-panel {
            position: fixed;
            top: 0;
            left: -300px;
            width: 300px;
            height: 100vh;
            /* Side panel background image can be changed here - uncomment and modify the line below */
            /* background-image: url('your-sidepanel-background.jpg'); */
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            background-size: cover;
            background-position: center;
            z-index: 1000;
            transition: left 0.3s ease;
            box-shadow: 2px 0 15px rgba(0,0,0,0.3);
            display: flex;
            flex-direction: column;
        }
        
        .side-panel.active {
            left: 0;
        }
        
        /* Side panel header with close button */
        .side-panel-header {
            padding: 20px;
            border-bottom: 1px solid rgba(255,255,255,0.2);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .side-panel-title {
            color: white;
            font-size: 18px;
            font-weight: bold;
        }
        
        .close-btn {
            background: none;
            border: none;
            color: white;
            cursor: pointer;
            padding: 5px;
        }
        
        .close-btn .hamburger span {
            background: white;
        }
        
        /* Side panel navigation */
        .side-nav {
            flex: 1;
            padding: 20px 0;
        }
        
        .side-nav-item {
            display: block;
            padding: 15px 20px;
            color: white;
            text-decoration: none;
            font-size: 16px;
            font-weight: 500;
            transition: all 0.3s ease;
            border-left: 4px solid transparent;
        }
        
        /* Hover effect for navigation items */
        .side-nav-item:hover {
            background: rgba(0, 0, 0, 0.3);
            border-left-color: white;
            padding-left: 30px;
        }
        
        /* Special styling for logout button */
        .side-nav-item.logout:hover {
            background: rgba(220, 53, 69, 0.3);
            border-left-color: #dc3545;
        }
        
        /* Main header styles */
        .header {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 30px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
            text-align: center;
            position: relative;
            animation: slideInDown 0.5s ease;
        }
        
        /* Toggle button positioned in upper left of header */
        .toggle-btn {
            position: absolute;
            top: 20px;
            left: 20px;
            background: none;
            border: none;
            cursor: pointer;
            z-index: 10;
        }
        
        .header h1 {
            color: #333;
            margin-bottom: 10px;
            font-size: 2.5rem;
        }
        
        .header p {
            color: #666;
            font-size: 1.1rem;
        }
        
        /* Business grid - 3 columns layout */
        .business-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 25px;
            max-width: 1200px;
            margin: 0 auto;
        }
        
        /* Responsive grid for smaller screens */
        @media (max-width: 1024px) {
            .business-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        
        @media (max-width: 768px) {
            .business-grid {
                grid-template-columns: 1fr;
            }
        }
        
        /* Business card styles with animations */
        .business-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            cursor: pointer;
            opacity: 0;
            transform: translateY(50px);
            animation: fadeInUp 0.6s ease forwards;
        }
        
        /* Staggered animation delay for cards */
        .business-card:nth-child(1) { animation-delay: 0.1s; }
        .business-card:nth-child(2) { animation-delay: 0.2s; }
        .business-card:nth-child(3) { animation-delay: 0.3s; }
        .business-card:nth-child(4) { animation-delay: 0.4s; }
        .business-card:nth-child(5) { animation-delay: 0.5s; }
        .business-card:nth-child(6) { animation-delay: 0.6s; }
        .business-card:nth-child(n+7) { animation-delay: 0.7s; }
        
        /* Card hover effects */
        .business-card:hover {
            transform: translateY(-10px) scale(1.02);
            box-shadow: 0 15px 35px rgba(0,0,0,0.2);
        }
        
        /* Card click animation */
        .business-card:active {
            transform: translateY(-5px) scale(0.98);
        }
        
        .business-image {
            width: 100%;
            height: 200px;
            object-fit: cover;
            background: #f0f0f0;
            transition: transform 0.3s ease;
        }
        
        .business-card:hover .business-image {
            transform: scale(1.05);
        }
        
        .business-content {
            padding: 20px;
        }
        
        .business-name {
            font-size: 20px;
            font-weight: bold;
            color: #333;
            margin-bottom: 10px;
            transition: color 0.3s ease;
        }
        
        .business-card:hover .business-name {
            color: #007bff;
        }
        
        .business-description {
            color: #666;
            line-height: 1.5;
            margin-bottom: 15px;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        
        .business-owner {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid #eee;
        }
        
        .owner-image {
            width: 35px;
            height: 35px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #ddd;
            transition: border-color 0.3s ease;
        }
        
        .business-card:hover .owner-image {
            border-color: #007bff;
        }
        
        .owner-image.placeholder {
            background: #f0f0f0;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #999;
            font-size: 12px;
        }
        
        .owner-name {
            font-size: 14px;
            color: #666;
        }
        
        .no-businesses {
            grid-column: 1 / -1;
            text-align: center;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            padding: 40px;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
            animation: fadeIn 0.5s ease;
        }
        
        .no-businesses h3 {
            color: #666;
            margin-bottom: 10px;
        }
        
        .no-businesses p {
            color: #999;
        }
        
        .image-count-badge {
            position: absolute;
            top: 10px;
            right: 10px;
            background: rgba(0,0,0,0.7);
            color: white;
            padding: 5px 10px;
            border-radius: 15px;
            font-size: 12px;
            backdrop-filter: blur(5px);
        }
        
        .business-image-container {
            position: relative;
            overflow: hidden;
        }
        
        /* Toast notification styles */
        .toast {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.3);
            z-index: 2000;
            text-align: center;
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s ease;
        }
        
        .toast.show {
            opacity: 1;
            visibility: visible;
        }
        
        .toast h3 {
            margin-bottom: 20px;
            color: #333;
        }
        
        .toast-buttons {
            display: flex;
            gap: 15px;
            justify-content: center;
        }
        
        .toast-btn {
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .toast-btn.yes {
            background: #dc3545;
            color: white;
        }
        
        .toast-btn.yes:hover {
            background: #c82333;
        }
        
        .toast-btn.no {
            background: #6c757d;
            color: white;
        }
        
        .toast-btn.no:hover {
            background: #5a6268;
        }
        
        /* Animation keyframes */
        @keyframes fadeInUp {
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        @keyframes slideInDown {
            from {
                opacity: 0;
                transform: translateY(-50px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        /* Responsive design adjustments */
        @media (max-width: 768px) {
            .side-panel {
                width: 280px;
            }
            
            .header h1 {
                font-size: 2rem;
            }
            
            .business-card {
                margin: 0 10px;
            }
        }
    </style>
</head>
<body>
    <!-- Overlay for side panel -->
    <div class="overlay" id="overlay"></div>
    
    <!-- Side Panel -->
    <div class="side-panel" id="sidePanel">
        <div class="side-panel-header">
            <div class="side-panel-title">Menu</div>
            <!-- Close button with hamburger icon inside side panel -->
            <button class="close-btn" id="closePanelBtn">
                <div class="hamburger open">
                    <span></span>
                    <span></span>
                    <span></span>
                </div>
            </button>
        </div>
        <nav class="side-nav">
            <?php if (isset($_SESSION['user_id'])): ?>
                <!-- Profile navigation item -->
                <a href="profile.php" class="side-nav-item">
                    📱 Profile
                </a>
                <!-- Your Business navigation item -->
                <a href="businessDescription.php" class="side-nav-item">
                    🏢 Your Business
                </a>
                <!-- Logout navigation item with special styling -->
                <a href="#" class="side-nav-item logout" id="logoutBtn">
                    🚪 Logout
                </a>
            <?php else: ?>
                <!-- redirect to profile page  -->
                <a href="profile.php" class="side-nav-item">
                    👤 Profile
                </a>
                <a href="businessDescription.php" class="side-nav-item">
                    📝 Your Business
                </a>
            <?php endif; ?>
        </nav>
    </div>
    
    <!-- Main Header Section -->
    <div class="header">
        <!-- Toggle button positioned in upper left of header -->
        <button class="toggle-btn" id="toggleBtn">
            <div class="hamburger">
                <span></span>
                <span></span>
                <span></span>
            </div>
        </button>
        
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
            initializeSidePanel();
            initializeBusinessCards();
            initializeLogoutFunction();
        });
        
        /**
         * Initialize side panel toggle functionality
         */
        function initializeSidePanel() {
            const toggleBtn = document.getElementById('toggleBtn');
            const closePanelBtn = document.getElementById('closePanelBtn');
            const sidePanel = document.getElementById('sidePanel');
            const overlay = document.getElementById('overlay');
            const hamburger = toggleBtn.querySelector('.hamburger');
            
            // Open side panel when toggle button is clicked
            toggleBtn.addEventListener('click', function() {
                openSidePanel();
            });
            
            // Close side panel when close button is clicked
            closePanelBtn.addEventListener('click', function() {
                closeSidePanel();
            });
            
            // Close side panel when overlay is clicked
            overlay.addEventListener('click', function() {
                closeSidePanel();
            });
            
            /**
             * Open the side panel with animations
             */
            function openSidePanel() {
                sidePanel.classList.add('active');
                overlay.classList.add('active');
                hamburger.classList.add('open');
                document.body.style.overflow = 'hidden';
            }
            
            /**
             * Close the side panel with animations
             */
            function closeSidePanel() {
                sidePanel.classList.remove('active');
                overlay.classList.remove('active');
                hamburger.classList.remove('open');
                document.body.style.overflow = '';
            }
        }
        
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
            
            if (logoutBtn) {
                // Show logout confirmation toast
                logoutBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    showLogoutToast();
                });
                
                // Confirm logout and redirect to login page
                confirmLogout.addEventListener('click', function() {
                    window.location.href = 'login.php';
                });
                
                // Cancel logout and hide toast
                cancelLogout.addEventListener('click', function() {
                    hideLogoutToast();
                });
            }
            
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