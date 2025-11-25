<!-- Overlay for side panel -->
    <div class="overlay" id="overlay"></div>
    
    <!-- Side Panel -->
    <div class="side-panel" id="sidePanel">
        <div class="side-panel-header">
            <a href="home.php" class="side-panel-title">
                Menu
            </a>
            <!-- Close button with hamburger icon inside side panel -->
            <button class="close-btn" id="closePanelBtn">
                <img src="./resources/x-icon.png" alt="Close Menu" width="24" height="24">
            </button>

        </div>
        <nav class="side-nav">
                <!-- Profile navigation item -->
                <a href="profile.php" class="side-nav-item">
                    📱 Profile
                </a>
                <!-- Your Business navigation item -->
                <a href="businessDescription.php" class="side-nav-item">
                    🏢 Your Business
                </a>
                <a href="feedback.php" class="side-nav-item">
                    💬 Feedback
                </a>

                <!--hardcoded for now-->
                <?php if (isset($_SESSION['user_details']) && $_SESSION['user_details']['email'] === 'lyndongopal@gmail.com'): ?>       
                    <a href="admin.php" class="side-nav-item">🤫 Admin</a>
                <?php endif; ?>

                     
                <!-- Show admin link only if logged in as admin -->
                <?php if (isset($_SESSION['admin_logged_in'])): ?>
                    <a href="admin.php" class="side-nav-item">
                        🤫 Admin
                    </a>
                <?php endif; ?>

                <!-- Logout navigation item with special styling -->
                <a href="#" class="side-nav-item logout" id="logoutBtn">
                    🚪 Logout
                </a>
                
        </nav>
    </div>

    <!-- Toggle button positioned in upper left of header -->
        <button class="toggle-btn" id="toggleBtn">
            <div class="hamburger">
                <span></span>
                <span></span>
                <span></span>
            </div>
        </button>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
        const sidePanel = document.getElementById('sidePanel');
        const toggleBtn = document.getElementById('toggleBtn');
        const closePanelBtn = document.getElementById('closePanelBtn');
        const overlay = document.getElementById('overlay');
        const logoutBtn = document.getElementById('logoutBtn');

        function openPanel() {
            sidePanel.classList.add('active');
            overlay.classList.add('active');
        }

        function closePanel() {
            sidePanel.classList.remove('active');
            overlay.classList.remove('active');
        }

        toggleBtn.addEventListener('click', openPanel);
        closePanelBtn.addEventListener('click', closePanel);
        overlay.addEventListener('click', closePanel);

        // Logout
        if (logoutBtn) {
            logoutBtn.addEventListener('click', () => {
                if (confirm("Are you sure you want to logout?")) {
                    window.location.href = "logout.php";
                }
            });
        }
    });

    </script>