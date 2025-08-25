<?php
session_start();
require_once "dbconnect.php";

// Check if user is logged in
if (!isset($_SESSION["logged_in"])) {
    header("Location: userlogin.php");
    exit();
}

$user_id = $_SESSION["user"];
$message = "";
$message_type = "";

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $document_type = $_POST["document_type"];
    $full_name = $_POST["full_name"];
    $document_number = $_POST["document_number"];
    
    // Check if file was uploaded
    if (isset($_FILES["document_file"]) && $_FILES["document_file"]["error"] == 0) {
        $allowed_types = ["image/jpeg", "image/jpg", "image/png", "application/pdf"];
        $file_type = $_FILES["document_file"]["type"];
        
        if (in_array($file_type, $allowed_types)) {
            $file_name = time() . "_" . $_FILES["document_file"]["name"];
            $upload_path = "../Uploads/documents/" . $file_name;
            
            // Create documents directory if it doesn't exist
            if (!file_exists("../Uploads/documents/")) {
                mkdir("../Uploads/documents/", 0777, true);
            }
            
            if (move_uploaded_file($_FILES["document_file"]["tmp_name"], $upload_path)) {
                // Check if user already has an authentication record
                $check_sql = "SELECT * FROM user_authentication WHERE user_id = ?";
                $check_stmt = mysqli_prepare($conn, $check_sql);
                mysqli_stmt_bind_param($check_stmt, "i", $user_id);
                mysqli_stmt_execute($check_stmt);
                $check_result = mysqli_stmt_get_result($check_stmt);
                
                if (mysqli_num_rows($check_result) > 0) {
                    // Update existing record
                    $update_sql = "UPDATE user_authentication SET document_type = ?, full_name = ?, document_number = ?, document_file = ?, status = 'pending', submitted_at = NOW() WHERE user_id = ?";
                    $update_stmt = mysqli_prepare($conn, $update_sql);
                    mysqli_stmt_bind_param($update_stmt, "ssssi", $document_type, $full_name, $document_number, $file_name, $user_id);
                    
                    if (mysqli_stmt_execute($update_stmt)) {
                        $message = "Authentication document updated successfully! Your document is under review.";
                        $message_type = "success";
                    } else {
                        $message = "Error updating authentication document.";
                        $message_type = "error";
                    }
                    mysqli_stmt_close($update_stmt);
                } else {
                    // Insert new record
                    $insert_sql = "INSERT INTO user_authentication (user_id, document_type, full_name, document_number, document_file, status, submitted_at) VALUES (?, ?, ?, ?, ?, 'pending', NOW())";
                    $insert_stmt = mysqli_prepare($conn, $insert_sql);
                    mysqli_stmt_bind_param($insert_stmt, "issss", $user_id, $document_type, $full_name, $document_number, $file_name);
                    
                    if (mysqli_stmt_execute($insert_stmt)) {
                        $message = "Authentication document submitted successfully! Your document is under review.";
                        $message_type = "success";
                    } else {
                        $message = "Error submitting authentication document.";
                        $message_type = "error";
                    }
                    mysqli_stmt_close($insert_stmt);
                }
            } else {
                $message = "Error uploading file.";
                $message_type = "error";
            }
        } else {
            $message = "Invalid file type. Please upload JPEG, PNG, or PDF files only.";
            $message_type = "error";
        }
    } else {
        $message = "Please select a document file.";
        $message_type = "error";
    }
}

// Get current authentication status
$status_sql = "SELECT * FROM user_authentication WHERE user_id = ? ORDER BY submitted_at DESC LIMIT 1";
$status_stmt = mysqli_prepare($conn, $status_sql);
if ($status_stmt === false) {
    die("Prepare failed: " . mysqli_error($conn));
}
mysqli_stmt_bind_param($status_stmt, "i", $user_id);
mysqli_stmt_execute($status_stmt);
$status_result = mysqli_stmt_get_result($status_stmt);
$auth_status = mysqli_fetch_assoc($status_result);
mysqli_stmt_close($status_stmt);

$user_id = $_SESSION['user'];
$auth_status = null;
$auth_sql = "SELECT status FROM user_authentication WHERE user_id = $user_id ORDER BY submitted_at DESC LIMIT 1";
$auth_result = mysqli_query($conn, $auth_sql);
if ($auth_result && $row = mysqli_fetch_assoc($auth_result)) {
    $auth_status = $row['status'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Authentication - AuctionHub</title>
    <link rel="stylesheet" href="../css/userstyle.css">
    <link rel="stylesheet" href="../css/userstyle1.css">
    <style>
        .auth-container {
            max-width: 800px;
            margin: 50px auto;
            padding: 30px;
            background: white;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
        }
        
        .auth-header {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .auth-header h1 {
            color: #333;
            margin-bottom: 10px;
        }
        
        .auth-form {
            display: grid;
            gap: 20px;
        }
        
        .form-group {
            display: flex;
            flex-direction: column;
        }
        
        .form-group label {
            font-weight: bold;
            margin-bottom: 5px;
            color: #555;
        }
        
        .form-group input, .form-group select {
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 16px;
        }
        
        .form-group input[type="file"] {
            padding: 8px;
        }
        
        .submit-btn {
            background: #007bff;
            color: white;
            padding: 15px 30px;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            cursor: pointer;
            transition: background 0.3s;
        }
        
        .submit-btn:hover {
            background: #0056b3;
        }
        
        .status-card {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 30px;
            border-left: 4px solid #007bff;
        }
        
        .status-pending {
            border-left-color: #ffc107;
        }
        
        .status-approved {
            border-left-color: #28a745;
        }
        
        .status-rejected {
            border-left-color: #dc3545;
        }
        
        .message {
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        
        .message.success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .message.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .navbar {
            background: #333;
            padding: 15px 0;
        }
        
        .navbar ul {
            list-style: none;
            display: flex;
            justify-content: center;
            gap: 30px;
            margin: 0;
            padding: 0;
        }
        
        .navbar a {
            color: white;
            text-decoration: none;
            font-weight: 500;
        }
        
        .navbar a:hover {
            color: #007bff;
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <ul>
            <li><a href="index.php">Home</a></li>
            <li><a href="bid.php">Lots</a></li>
            <li><a href="authentication.php">Authentication</a></li>
            <li><a href="cart.php">Cart</a></li>
            <li><a href="logout.php">Logout</a></li>
        </ul>
    </nav>

    <div class="auth-container">
        <div class="auth-header">
            <h1>User Authentication</h1>
            <p>Please upload a valid identity document to verify your account</p>
        </div>

        <?php if ($message): ?>
            <div class="message <?php echo $message_type; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <?php if ($auth_status): ?>
            <div class="status-card status-<?php echo $auth_status['status']; ?>">
                <h3>Current Status: <?php echo ucfirst($auth_status['status']); ?></h3>
                <p><strong>Document Type:</strong> <?php echo $auth_status['document_type']; ?></p>
                <p><strong>Full Name:</strong> <?php echo $auth_status['full_name']; ?></p>
                <p><strong>Submitted:</strong> <?php echo date('F j, Y g:i A', strtotime($auth_status['submitted_at'])); ?></p>
                <?php if ($auth_status['status'] == 'rejected' && $auth_status['admin_notes']): ?>
                    <p><strong>Reason for rejection:</strong> <?php echo $auth_status['admin_notes']; ?></p>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <form class="auth-form" method="POST" enctype="multipart/form-data">
            <div class="form-group">
                <label for="document_type">Document Type *</label>
                <select name="document_type" id="document_type" required>
                    <option value="">Select document type</option>
                    <option value="Driving License">Driving License</option>
                    <option value="Citizenship Card">Citizenship Card</option>
                    <option value="Passport">Passport</option>
                    <option value="National ID">National ID</option>
                    <option value="Other Government ID">Other Government ID</option>
                </select>
            </div>

            <div class="form-group">
                <label for="full_name">Full Name (as shown on document) *</label>
                <input type="text" name="full_name" id="full_name" required 
                       value="<?php echo $auth_status ? htmlspecialchars($auth_status['full_name']) : ''; ?>">
            </div>

            <div class="form-group">
                <label for="document_number">Document Number *</label>
                <input type="text" name="document_number" id="document_number" required
                       value="<?php echo $auth_status ? htmlspecialchars($auth_status['document_number']) : ''; ?>">
            </div>

            <div class="form-group">
                <label for="document_file">Upload Document *</label>
                <input type="file" name="document_file" id="document_file" required 
                       accept=".jpg,.jpeg,.png,.pdf">
                <small>Accepted formats: JPEG, PNG, PDF (Max size: 5MB)</small>
            </div>

            <button type="submit" class="submit-btn">
                <?php echo $auth_status ? 'Update Authentication' : 'Submit Authentication'; ?>
            </button>
        </form>

        <div style="margin-top: 30px; padding: 20px; background: #f8f9fa; border-radius: 8px;">
            <h3>Important Information:</h3>
            <ul>
                <li>Your document will be reviewed by our admin team within 24-48 hours</li>
                <li>Please ensure the document is clearly visible and all information is readable</li>
                <li>Only government-issued identification documents are accepted</li>
                <li>Your personal information is encrypted and securely stored</li>
            </ul>
        </div>
    </div>
</body>
</html> 