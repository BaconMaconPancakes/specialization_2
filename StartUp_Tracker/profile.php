<?php
session_start();
// Check if user is logged in
if (!isset($_SESSION['user_details'])) {
    header("Location: login.php");
    exit();
}

// Database connection
$conn = new mysqli("localhost", "root", "", "startuptracker");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$user_id = $_SESSION['user_details']['id'];
$username  = $_SESSION['user_details']['username'];
$email     = $_SESSION['user_details']['email'];

// Fetch user details from database
$stmt = $conn->prepare("SELECT username, email, profile_image FROM user_details WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

// Handle profile description update
if (isset($_POST['action']) && $_POST['action'] == 'update_description') {
    $description = $_POST['description'];
    $stmt = $conn->prepare("UPDATE user_details SET profile_description = ? WHERE id = ?");
    $stmt->bind_param("si", $description, $user_id);
    $stmt->execute();
    $user['profile_description'] = $description; // Update local variable
}

// Handle profile image upload
if (isset($_POST['action']) && $_POST['action'] == 'upload_image' && $_FILES['profile_image']['error'] == 0) {
    $target_dir = "uploads/profile_images/";
    // Create directory if it doesn't exist
    if (!file_exists($target_dir)) {
        mkdir($target_dir, 0777, true);
    }
    
    $file_extension = pathinfo($_FILES["profile_image"]["name"], PATHINFO_EXTENSION);
    $new_filename = $user_id . "_" . time() . "." . $file_extension;
    $target_file = $target_dir . $new_filename;
    
    // Check if image file is valid
    $check = getimagesize($_FILES["profile_image"]["tmp_name"]);
    if($check !== false) {
        if (move_uploaded_file($_FILES["profile_image"]["tmp_name"], $target_file)) {
            // Update database with new image path
            $stmt = $conn->prepare("UPDATE user_details SET profile_image = ? WHERE id = ?");
            $stmt->bind_param("si", $target_file, $user_id);
            $stmt->execute();
            $user['profile_image'] = $target_file; // Update local variable
        }
    }
}

// Handle business advertisement submission
if (isset($_POST['action']) && $_POST['action'] == 'submit_business') {
    $business_name = $_POST['business_name'];
    $business_description = $_POST['business_description'];
    
    // Handle multiple business image uploads
    $business_images = [];
    if (!empty($_FILES['business_images']['name'][0])) {
        $business_dir = "uploads/business_images/";
        if (!file_exists($business_dir)) {
            mkdir($business_dir, 0777, true);
        }
        
        for ($i = 0; $i < count($_FILES['business_images']['name']); $i++) {
            if ($_FILES['business_images']['error'][$i] == 0) {
                $file_extension = pathinfo($_FILES['business_images']['name'][$i], PATHINFO_EXTENSION);
                $new_filename = $user_id . "_business_" . time() . "_" . $i . "." . $file_extension;
                $target_file = $business_dir . $new_filename;
                
                if (move_uploaded_file($_FILES['business_images']['tmp_name'][$i], $target_file)) {
                    $business_images[] = $target_file;
                }
            }
        }
    }
    
    // Insert business into database
    $images_json = json_encode($business_images);
    $stmt = $conn->prepare("INSERT INTO businesses (id, business_name, description, images) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("isss", $user_id, $business_name, $business_description, $images_json);
    $stmt->execute();
    
    echo "<script>showToast('Successfully published! All users can now view your business');</script>";
}

// Fetch user's businesses
$stmt = $conn->prepare("SELECT * FROM businesses WHERE id = ? ORDER BY created_at DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$businesses = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="./css/profile.css">
    <link rel="stylesheet" href="./css/sidepanel.css">
    <title>User Profile</title>
    
</head>
<body>

    <!--Sidepanel-->
    <?php include 'sidepanel.php';?>

    <!-- Main Profile Container -->
    <div class="container-wrapper">
        <div class="container">
            <div class="profile-header">
                <!-- Profile Image Section -->
                <div class="profile-image-container">
                    <?php if ($user['profile_image']): ?>
                        <img src="<?php echo htmlspecialchars($user['profile_image']); ?>" alt="Profile Image" class="profile-image" onclick="document.getElementById('profileImageInput').click();">
                    <?php else: ?>
                        <div class="profile-image placeholder" onclick="document.getElementById('profileImageInput').click();">
                            Click to add photo
                        </div>
                    <?php endif; ?>
                    <!-- Hidden file input for profile image upload -->
                    <form method="post" enctype="multipart/form-data" class="hidden">
                        <input type="hidden" name="action" value="upload_image">
                        <input type="file" id="profileImageInput" name="profile_image" accept="image/*" onchange="this.form.submit();">
                    </form>
                </div>
            
                <!-- User Information Display -->
                <div class="profile-info">
                    <h2><?php echo htmlspecialchars($user['username']); ?></h2>
                    <p><?php echo htmlspecialchars($user['email']); ?></p>
                </div>
            </div>
        
            <!-- Profile Description Section -->
            <div class="description-container">
                <form method="post">
                <input type="hidden" name="action" value="update_description">
                <textarea name="description" rows="4" placeholder="Write something about yourself..."><?php echo htmlspecialchars($user['profile_description'] ?? ''); ?></textarea>
                <button type="submit" class="btn btn-blue">Update Description</button>
                </form>
            </div>

            <div class="description-container">
            <button class="btn btn-blue" onclick="toggleBusinessContainer()">Advertise Business</button>
            </div>

            <div class="description-container">
                <button class="btn btn-blue" onclick="window.location.href='businessDescription.php'">Your Business</button>
            </div>
        </div>


        <!-- Business Advertisement Container (Initially Hidden) -->
        <div class="container business-container" id="businessContainer">
            <div class="form-actions">
                <h4>Advertise Your Business</h4>
            </div>
            <form method="post" enctype="multipart/form-data">
                <input type="hidden" name="action" value="submit_business">
            
                <!-- Business Name Input -->
                <div class="form-group">
                    <label for="businessName">Enter Business Name:</label>
                    <input type="text" id="businessName" name="business_name" required>
                </div>
            
                <!-- Business Description Input -->
                <div class="form-group">
                    <label for="businessDescription">Enter Description:</label>
                    <textarea id="businessDescription" name="business_description" rows="5" required></textarea>
                </div>
            
                <!-- Business Images Upload -->
                <div class="form-group">
                    <label>Add at least 5 images:</label>
                    <div class="image-upload-container" onclick="document.getElementById('businessImages').click();">
                        <p>Click here to select images (minimum 5 required)</p>
                        <input type="file" id="businessImages" name="business_images[]" multiple accept="image/*" class="hidden" onchange="previewImages(this)" required>
                    </div>
                
                    <!-- Image Preview Section with Navigation -->
                    <div class="image-preview-container" id="imagePreview">
                        <img id="currentImage" class="image-preview" src="" alt="Preview">
                        <button type="button" class="image-nav prev" onclick="previousImage()">‹</button>
                        <button type="button" class="image-nav next" onclick="nextImage()">›</button>
                        <div class="image-counter" id="imageCounter">1 / 1</div>
                    </div>
                </div>
            
                <!-- Publish Button -->
                <div class="form-actions">
                    <button type="submit" class="btn btn-green">Publish</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Toast Notification -->
    <div class="toast" id="toast"></div>

    <script>
        let selectedImages = []; // Array to store selected image files
        let currentImageIndex = 0; // Current image being displayed
        
        /**
         * Toggle the visibility of business advertisement container
         */
        function toggleBusinessContainer() {
            const container = document.getElementById('businessContainer');
            container.classList.toggle('show');
        }
        
        /**
         * Preview uploaded images and setup navigation
         */
        function previewImages(input) {
            const files = Array.from(input.files);
            
            // Validate minimum image requirement
            if (files.length < 5) {
                alert('Please select at least 5 images.');
                input.value = '';
                return;
            }
            
            selectedImages = files;
            currentImageIndex = 0;
            
            // Show preview container
            const previewContainer = document.getElementById('imagePreview');
            previewContainer.style.display = 'block';
            
            // Load first image
            loadImage(0);
        }
        
        /**
         * Load and display image at specified index
         */
        function loadImage(index) {
            if (selectedImages.length === 0) return;
            
            const file = selectedImages[index];
            const reader = new FileReader();
            
            reader.onload = function(e) {
                document.getElementById('currentImage').src = e.target.result;
                document.getElementById('imageCounter').textContent = `${index + 1} / ${selectedImages.length}`;
            };
            
            reader.readAsDataURL(file);
        }
        
        /**
         * Navigate to previous image
         */
        function previousImage() {
            currentImageIndex = (currentImageIndex - 1 + selectedImages.length) % selectedImages.length;
            loadImage(currentImageIndex);
        }
        
        /**
         * Navigate to next image
         */
        function nextImage() {
            currentImageIndex = (currentImageIndex + 1) % selectedImages.length;
            loadImage(currentImageIndex);
        }
        
        /**
         * Display success toast notification
         */
        function showToast(message) {
            const toast = document.getElementById('toast');
            toast.textContent = message;
            toast.style.display = 'block';
            
            // Hide toast after 3 seconds
            setTimeout(() => {
                toast.style.display = 'none';
            }, 3000);
        }

        function toggleBusinessContainer() {
            const wrapper = document.querySelector('.container-wrapper');
            wrapper.classList.toggle('show-second');
        }
    </script>
</body>
</html>