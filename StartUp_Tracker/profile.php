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
    <title>User Profile</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

body {
    font-family: Arial, sans-serif;
    background-color: #f5f5f5;
    margin: 0;
    padding: 20px;
    display: flex;
    justify-content: center;
    align-items: center;
    min-height: 100vh;
}

.container {
    background: white;
    border-radius: 10px;
    padding: 30px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    margin-bottom: 20px;
    position: relative;
    transition: transform 0.5s ease;
    z-index: 2;
    width: 400px; /* Fixed width for consistency */
    flex-shrink: 0; /* Prevent shrinking */
    transform: translateX(215px); /* Start offset to the center */

}
        
        .profile-header {
            display: flex;
            flex-direction: column; /* stack vertically */
            align-items: center;   /* center horizontally */
            text-align: center;    /* center text inside */
            margin-top: 20px;
        }
        
        .profile-image-container {
            position: relative;
            display: flex;
            justify-content: center; /* centers image horizontally */
            align-items: center;     /* centers image vertically (inside container height) */
            margin: 20px;       /* centers the container itself */
            width: auto; 
        }
        
        .profile-image {
            width: 200px;
            height: 200px;
            border-radius: 10px;
            border: 3px solid #ddd;
            object-fit: cover;
            cursor: pointer;
        }
        
        .profile-image.placeholder {
            background: #f0f0f0;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #999;
            font-size: 14px;
        }
        
        .profile-info h2 {
            color: #333;
            margin-bottom: 10px;
            font-size: 28px;
        }
        
        .profile-info p {
            color: #666;
            font-size: 16px;
        }

        /* Description Container. The big box where to type */
        .description-container {
            margin: 20px auto;
            margin-top: 15px;
            text-align: center;
            display: flex;
            flex-direction: column; /* stack vertically */
            align-items: center;
        }
        
        .description-container textarea {
            width: 100%;
            padding: 15px;
            border: 2px solid #ddd;
            border-radius: 8px;
            resize: vertical;
            font-family: inherit;
            font-size: 28px;
        }
        
        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 16px;
            font-weight: bold;
            transition: background-color 0.3s;
        }
        
        .btn-blue {
            display: inline-block;
    width: 200px;         /* make all buttons the same width */
    padding: 10px;        /* same height */
    background-color: #007bff;
    color: white;
    border: none;
    border-radius: 5px;
    cursor: pointer;
        }
        
        .btn-blue:hover {
            background-color: #0056b3;
        }
        
        .btn-green {
            background-color: #28a745;
            color: white;
        }
        
        .btn-green:hover {
            background-color: #1e7e34;
        }
        
        .business-container {
            display: flex;
    flex-direction: column;
    justify-content: space-evenly;
    position: relative; /* Changed from absolute */
    background: #fff;
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    padding: 30px;
    overflow-y: auto;
    width: 400px;
    flex-shrink: 0;
    
    /* Animation properties */
    transform: translateX(-50px); /* Start offset to the left */
    opacity: 0;
    pointer-events: none;
    transition: transform 0.5s ease, opacity 0.5s ease;
}

/* When toggled on */
.business-container.show {
    opacity: 1;
    transform: translateX(0);
    pointer-events: auto;
}
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
            color: #333;
        }
        
        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 12px;
            border: 2px solid #ddd;
            border-radius: 6px;
            font-size: 14px;
        }
        
        .image-upload-container {
            border: 2px dashed #ddd;
            border-radius: 6px;
            padding: 20px;
            text-align: center;
            cursor: pointer;
            transition: border-color 0.3s;
        }
        
        .image-upload-container:hover {
            border-color: #007bff;
        }
        
        .image-preview-container {
            display: none;
            margin-top: 15px;
            position: relative;
        }
        
        .image-preview {
            width: 100%;
            height: 200px;
            object-fit: cover;
            border-radius: 6px;
        }
        
        .image-nav {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            background: rgba(0,0,0,0.7);
            color: white;
            border: none;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            cursor: pointer;
            font-size: 18px;
        }
        
        .image-nav.prev {
            left: 10px;
        }
        
        .image-nav.next {
            right: 10px;
        }
        
        .image-counter {
            position: absolute;
            bottom: 10px;
            right: 10px;
            background: rgba(0,0,0,0.7);
            color: white;
            padding: 5px 10px;
            border-radius: 15px;
            font-size: 12px;
        }
        
        .toast {
            position: fixed;
            top: 20px;
            right: 20px;
            background: #28a745;
            color: white;
            padding: 15px 20px;
            border-radius: 6px;
            display: none;
            z-index: 1000;
            box-shadow: 0 2px 10px rgba(0,0,0,0.2);
        }
        
        .hidden {
            display: none;
        }
        
        .business-display {
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 20px;
            margin: 15px 0;
            cursor: pointer;
            transition: box-shadow 0.3s;
        }
        
        .business-display:hover {
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        
        .business-images {
            width: 100%;
            height: 200px;
            object-fit: cover;
            border-radius: 6px;
            margin-bottom: 10px;
        }

        /* Wrapper: so .business-container positions relative to .container */
        .container-wrapper {
            display: flex;
            align-items: stretch;
            gap: 40px;
            transition: all 0.5s ease;
            justify-content: center; /* Center the entire wrapper */
        }

/* When showing second container, shift the first one left */
.container-wrapper.show-second .container {
    transform: translateX(30px); /* Shift first container left */
}

.container-wrapper.show-second .business-container {
    opacity: 1;
    transform: translateX(0);
    pointer-events: auto;
}

.form-actions {
    text-align: center; /* centers inline elements like button */
    font-size: 43px;
}

form textarea {
    margin-bottom: 12px; /* adjust as needed */
    width: 100%;         /* optional: makes it align nicely */
    max-width: 400px;    /* optional: keep it from being too wide */
    padding: 8px;        /* optional: nicer look */
    border: 1px solid #ccc;
    border-radius: 5px;
}

    </style>
</head>
<body>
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
                <h3>Advertise Your Business</h3>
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