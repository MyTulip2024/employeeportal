<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['employee_no'])) {
    header("Location: Login.php");
    exit();
}

// Database configuration
$host = 'localhost';
$username = 'root';
$password = '';
$database = 'employee_managements';

// Create connection
$conn = new mysqli($host, $username, $password, $database);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$employee_no = $_SESSION['employee_no'];
$success_message = '';
$error_message = '';

// Handle profile picture upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_profile_picture'])) {
    try {
        // Check if image data was sent
        if (isset($_POST['image_data']) && !empty($_POST['image_data'])) {
            $image_data = $_POST['image_data'];
            
            // Remove the data URL prefix to get just the base64 data
            $image_data = str_replace('data:image/jpeg;base64,', '', $image_data);
            $image_data = str_replace('data:image/png;base64,', '', $image_data);
            $image_data = str_replace('data:image/gif;base64,', '', $image_data);
            
            // Decode base64 data
            $image_data = base64_decode($image_data);
            
            if ($image_data === false) {
                throw new Exception("Invalid image data");
            }
            
            // Create uploads directory if it doesn't exist
            $upload_dir = 'uploads/profile_pictures/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            // Generate unique filename
            $filename = $employee_no . '_' . time() . '.jpg';
            $filepath = $upload_dir . $filename;
            
            // Save the image file
            if (file_put_contents($filepath, $image_data) === false) {
                throw new Exception("Failed to save image file");
            }
            
            // Update database with new profile picture path
            $stmt = $conn->prepare("UPDATE employees SET profile_picture = ? WHERE employee_no = ?");
            $stmt->bind_param("ss", $filepath, $employee_no);
            
            if ($stmt->execute()) {
                $success_message = "Profile picture updated successfully!";
                
                // Update session with new profile picture
                $_SESSION['profile_picture'] = $filepath;
            } else {
                throw new Exception("Failed to update database");
            }
            
            $stmt->close();
        } else {
            throw new Exception("No image data received");
        }
    } catch (Exception $e) {
        $error_message = "Error: " . $e->getMessage();
    }
}

// Handle profile picture removal
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['remove_profile_picture'])) {
    try {
        // Get current profile picture path
        $stmt = $conn->prepare("SELECT profile_picture FROM employees WHERE employee_no = ?");
        $stmt->bind_param("s", $employee_no);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            $current_picture = $row['profile_picture'];
            
            // Delete the file if it exists
            if ($current_picture && file_exists($current_picture)) {
                unlink($current_picture);
            }
            
            // Update database to remove profile picture
            $stmt = $conn->prepare("UPDATE employees SET profile_picture = NULL WHERE employee_no = ?");
            $stmt->bind_param("s", $employee_no);
            
            if ($stmt->execute()) {
                $success_message = "Profile picture removed successfully!";
                unset($_SESSION['profile_picture']);
            } else {
                throw new Exception("Failed to update database");
            }
        }
        
        $stmt->close();
    } catch (Exception $e) {
        $error_message = "Error: " . $e->getMessage();
    }
}

// Get current profile picture
$current_profile_picture = null;
$stmt = $conn->prepare("SELECT profile_picture FROM employees WHERE employee_no = ?");
$stmt->bind_param("s", $employee_no);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    $current_profile_picture = $row['profile_picture'];
}

$stmt->close();
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no">
    <title>Change Profile Picture - Yazaki Torres</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background-color: #1e293b;
            color: #334155;
            line-height: 1.6;
            overflow-x: hidden;
        }

        .profile-container {
            width: 360px;
            max-width: 100vw;
            min-height: 735px;
            height: 735px;
            margin: 0 auto;
            padding: 0.75rem 0.25rem 1.35rem 0.25rem;
            background: #f8fafc;
            position: relative;
            box-shadow: 0 0 20px rgba(0,0,0,0.12);
            border-radius: 18px;
        }

        .close-btn {
            position: absolute;
            top: 0.75rem;
            right: 0.75rem;
            font-size: 1.25rem;
            color: #64748b;
            cursor: pointer;
            width: 28px;
            height: 28px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            transition: all 0.2s;
        }

        .close-btn:hover {
            background: #e2e8f0;
            color: #1e293b;
        }

        .profile-title {
            font-size: 1.375rem;
            color: #1e293b;
            text-align: center;
            margin-bottom: 0.85rem;
            font-weight: bold;
            margin-top: 10px;
            margin-bottom: 20px;
            padding: 20px;
        }

        .profile-pic-large {
            width: 150px;
            height: 150px;
            margin: 0 auto 0.5rem;
            border-radius: 50%;
            background: #e2e8f0;
            overflow: hidden;
            position: relative;
            border: 3px solid #3b82f6;
        }

        #image-preview {
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
        }

        .camera-icon {
            font-size: 2.5rem;
            color: #94a3b8;
        }

        .preview-text {
            text-align: center;
            color: #64748b;
            font-size: 0.875rem;
            margin-bottom: 0.85rem;
        }

        .upload-options {
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
            margin-bottom: 0.85rem;
        }

        .option-btn {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            padding: 0.75rem;
            border: none;
            border-radius: 16px;
            background: white;
            color: #1e293b;
            font-size: 0.875rem;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            border: 2px solid transparent;
            width: 95%;
            margin: 0 auto;
        }

        .option-btn:active {
            transform: scale(0.98);
        }

        .option-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.15);
        }

        .option-btn i {
            font-size: 1rem;
            color: #3b82f6;
        }

        .save-btn {
            width: 95%;
            padding: 0.75rem;
            border: none;
            border-radius: 16px;
            background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
            color: white;
            font-size: 0.875rem;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            transition: all 0.3s ease;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            margin: 0 auto;
        }

        .save-btn:hover {
            background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
            transform: translateY(-2px);
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.15);
        }

        .save-btn:active {
            transform: scale(0.98);
        }

        .save-btn:disabled {
            background: #94a3b8;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }

        #file-input {
            display: none;
        }

        /* Camera modal styles */
        .camera-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.9);
            z-index: 1000;
        }

        .camera-container {
            position: relative;
            width: 100%;
            height: 100%;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }

        #camera-preview {
            width: 100%;
            max-width: 500px;
            height: auto;
            background: #000;
        }

        .camera-controls {
            position: absolute;
            bottom: 2rem;
            left: 0;
            right: 0;
            display: flex;
            justify-content: center;
            gap: 1rem;
        }

        .camera-btn {
            width: 64px;
            height: 64px;
            border-radius: 50%;
            border: none;
            background: white;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s;
        }

        .camera-btn:hover {
            transform: scale(1.1);
        }

        .camera-btn.capture {
            background: #ef4444;
            width: 72px;
            height: 72px;
        }

        .camera-btn.capture:hover {
            background: #dc2626;
        }

        .camera-btn.close {
            background: #64748b;
            color: white;
        }

        .camera-btn.close:hover {
            background: #475569;
        }

        /* Loading indicator */
        .loading {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.7);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 2000;
        }

        .loading-spinner {
            width: 48px;
            height: 48px;
            border: 4px solid #f3f3f3;
            border-top: 4px solid #3b82f6;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        /* Alert messages */
        .alert {
            padding: 0.75rem;
            border-radius: 16px;
            margin-bottom: 0.5rem;
            font-size: 0.875rem;
            font-weight: 500;
            width: 95%;
            margin-left: auto;
            margin-right: auto;
        }

        .alert-success {
            background: #d1fae5;
            color: #065f46;
            border: 1px solid #a7f3d0;
        }

        .alert-error {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fecaca;
        }

        /* Mobile optimizations */
        @media (max-width: 480px) {
            .profile-container {
                width: 100%;
                max-width: 100vw;
                min-height: 100vh;
                height: auto;
                border-radius: 0;
                padding: 0.5rem;
            }
        }
    </style>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body data-has-picture="<?php echo $current_profile_picture ? 'true' : 'false'; ?>">
    <div class="profile-container">
        <span class="close-btn" onclick="window.location.href='Dashboard.php'">&times;</span>
        <h1 class="profile-title">Change Profile Picture</h1>
        
        <?php if ($success_message): ?>
            <div class="alert alert-success">
                <?php echo htmlspecialchars($success_message); ?>
            </div>
        <?php endif; ?>

        <?php if ($error_message): ?>
            <div class="alert alert-error">
                <?php echo htmlspecialchars($error_message); ?>
            </div>
        <?php endif; ?>
        
        <div class="profile-pic-large">
            <div id="image-preview" <?php if ($current_profile_picture): ?>style="background-image: url('<?php echo htmlspecialchars($current_profile_picture); ?>')"<?php endif; ?>>
                <?php if (!$current_profile_picture): ?>
                    <i class="fas fa-camera camera-icon"></i>
                <?php endif; ?>
            </div>
        </div>
        
        <p class="preview-text">Preview of your new profile picture</p>
        
        <div class="upload-options">
            <button class="option-btn" onclick="document.getElementById('file-input').click()">
                <i class="fas fa-folder-open"></i> Choose from Gallery
            </button>
            <button class="option-btn" onclick="openCamera()">
                <i class="fas fa-camera"></i> Take Photo
            </button>
            <button class="option-btn" onclick="removePhoto()">
                <i class="fas fa-trash-alt"></i> Remove Current Photo
            </button>
        </div>
        
        <input type="file" id="file-input" accept="image/*" onchange="handleFileSelect(event)">
        
        <button class="save-btn" id="saveBtn" onclick="saveProfilePicture()" disabled>
            <i class="fas fa-save"></i> Save Profile Picture
        </button>
    </div>

    <!-- Camera Modal -->
    <div class="camera-modal" id="cameraModal">
        <div class="camera-container">
            <video id="camera-preview" autoplay playsinline></video>
            <div class="camera-controls">
                <button class="camera-btn close" onclick="closeCamera()">
                    <i class="fas fa-times"></i>
                </button>
                <button class="camera-btn capture" onclick="capturePhoto()">
                    <i class="fas fa-camera"></i>
                </button>
            </div>
        </div>
    </div>

    <!-- Loading Indicator -->
    <div class="loading" id="loadingIndicator">
        <div class="loading-spinner"></div>
    </div>

    <script>
        let currentImage = null;
        let stream = null;
        const imagePreview = document.getElementById('image-preview');
        const saveBtn = document.getElementById('saveBtn');
        const cameraModal = document.getElementById('cameraModal');
        const cameraPreview = document.getElementById('camera-preview');
        const loadingIndicator = document.getElementById('loadingIndicator');

        // Handle file selection from gallery
        function handleFileSelect(event) {
            const file = event.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    updatePreview(e.target.result);
                };
                reader.readAsDataURL(file);
            }
        }

        // Open camera
        async function openCamera() {
            try {
                stream = await navigator.mediaDevices.getUserMedia({ 
                    video: { 
                        facingMode: 'user',
                        width: { ideal: 1280 },
                        height: { ideal: 720 }
                    } 
                });
                cameraPreview.srcObject = stream;
                cameraModal.style.display = 'block';
            } catch (err) {
                alert('Error accessing camera: ' + err.message);
            }
        }

        // Close camera
        function closeCamera() {
            if (stream) {
                stream.getTracks().forEach(track => track.stop());
                stream = null;
            }
            cameraModal.style.display = 'none';
        }

        // Capture photo from camera
        function capturePhoto() {
            const canvas = document.createElement('canvas');
            canvas.width = cameraPreview.videoWidth;
            canvas.height = cameraPreview.videoHeight;
            const ctx = canvas.getContext('2d');
            
            // Draw the video frame to the canvas
            ctx.drawImage(cameraPreview, 0, 0);
            
            // Convert to base64 and update preview
            const imageData = canvas.toDataURL('image/jpeg');
            updatePreview(imageData);
            
            // Close camera
            closeCamera();
        }

        // Update preview image
        function updatePreview(imageData) {
            currentImage = imageData;
            imagePreview.style.backgroundImage = `url(${imageData})`;
            imagePreview.innerHTML = ''; // Remove camera icon
            saveBtn.disabled = false;
        }

        // Remove current photo
        function removePhoto() {
            if (confirm('Are you sure you want to remove your profile picture?')) {
                // Submit form to remove profile picture
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = window.location.href;
                
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'remove_profile_picture';
                input.value = '1';
                
                form.appendChild(input);
                document.body.appendChild(form);
                form.submit();
            }
        }

        // Save profile picture
        async function saveProfilePicture() {
            if (!currentImage) return;

            try {
                showLoading();
                
                // Submit form with image data
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = window.location.href;
                
                const imageInput = document.createElement('input');
                imageInput.type = 'hidden';
                imageInput.name = 'image_data';
                imageInput.value = currentImage;
                
                const saveInput = document.createElement('input');
                saveInput.type = 'hidden';
                saveInput.name = 'save_profile_picture';
                saveInput.value = '1';
                
                form.appendChild(imageInput);
                form.appendChild(saveInput);
                document.body.appendChild(form);
                form.submit();
                
            } catch (error) {
                alert('Error saving profile picture: ' + error.message);
                hideLoading();
            }
        }

        // Show loading indicator
        function showLoading() {
            loadingIndicator.style.display = 'flex';
        }

        // Hide loading indicator
        function hideLoading() {
            loadingIndicator.style.display = 'none';
        }

        // Initialize
        document.addEventListener('DOMContentLoaded', function() {
            // If there's already a profile picture, enable save button
            const hasCurrentPicture = document.body.getAttribute('data-has-picture') === 'true';
            if (hasCurrentPicture) {
                saveBtn.disabled = false;
            }
        });
    </script>
</body>
</html>
