<?php
session_start();
require_once "dbconnect.php";

// Handle approve/reject actions
if (isset($_POST['action']) && isset($_POST['auth_id'])) {
    $auth_id = intval($_POST['auth_id']);
    $admin_id = isset($_SESSION['admin_id']) ? $_SESSION['admin_id'] : null; // Set this if you track admin logins
    if ($_POST['action'] === 'approve') {
        $sql = "UPDATE user_authentication SET status='approved', admin_notes='', reviewed_at=NOW(), reviewed_by=? WHERE id=?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "ii", $admin_id, $auth_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    } elseif ($_POST['action'] === 'reject' && isset($_POST['reason'])) {
        $reason = $_POST['reason'];
        $sql = "UPDATE user_authentication SET status='rejected', admin_notes=?, reviewed_at=NOW(), reviewed_by=? WHERE id=?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "sii", $reason, $admin_id, $auth_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
    // Redirect to avoid resubmission
    header("Location: verify_authentication.php");
    exit();
}

// Fetch all authentication requests (latest first)
$sql = "SELECT ua.*, u.username, u.email FROM user_authentication ua JOIN users u ON ua.user_id = u.id ORDER BY ua.status='pending' DESC, ua.submitted_at DESC";
$result = mysqli_query($conn, $sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify User</title>
    <link rel="stylesheet" href="../css/adminstyle.css">
    <link rel="stylesheet" href="../css/userstyle1.css">
    <style>
        body {
            background: url('../images/auction.jpg') center/cover no-repeat fixed;
            margin: 0;
            font-family: Arial, sans-serif;
        }
        .verify-container {
            max-width: 1100px;
            margin: 40px auto 0 auto;
            background: rgba(20, 20, 20, 0.92);
            border-radius: 18px;
            box-shadow: 0 8px 40px rgba(0,0,0,0.25);
            padding: 32px 28px 38px 28px;
        }
        .verify-title {
            text-align: center;
            color: #fff;
            font-size: 2.1rem;
            font-weight: bold;
            margin-bottom: 28px;
            letter-spacing: 1px;
        }
        .verify-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            background: transparent;
            color: #fff;
            font-size: 1.08rem;
            box-shadow: 0 2px 16px rgba(0,0,0,0.10);
        }
        .verify-table th, .verify-table td {
            padding: 14px 10px;
            border-bottom: 1.5px solid #333;
            text-align: center;
        }
        .verify-table th {
            background: rgba(30,30,30,0.98);
            color: #ffb700;
            font-size: 1.13rem;
            font-weight: bold;
            border-top: 2.5px solid #ffb700;
        }
        .verify-table tr:hover {
            background: rgba(255,255,255,0.04);
        }
        .status-badge {
            padding: 5px 14px;
            border-radius: 7px;
            font-weight: bold;
            font-size: 1rem;
            display: inline-block;
        }
        .status-pending { background: #ffb700; color: #222; }
        .status-approved { background: #28a745; color: #fff; }
        .status-rejected { background: #dc3545; color: #fff; }
        .doc-link-btn {
            display: inline-block;
            background: #007bff;
            color: #fff !important;
            padding: 6px 16px;
            border-radius: 5px;
            text-decoration: none;
            font-weight: 500;
            transition: background 0.18s;
        }
        .doc-link-btn:hover { background: #0056b3; }
        .action-form {
            display: flex;
            flex-direction: column;
            gap: 7px;
            align-items: center;
        }
        .action-form textarea {
            width: 140px;
            height: 40px;
            resize: vertical;
            border-radius: 5px;
            border: 1px solid #888;
            padding: 6px;
            font-size: 1rem;
        }
        .action-form button {
            padding: 7px 18px;
            border: none;
            border-radius: 5px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            margin-top: 2px;
        }
        .action-form button[type="submit"][value="approve"] {
            background: #28a745;
            color: #fff;
        }
        .action-form button[type="submit"][value="approve"]:hover {
            background: #1e7e34;
        }
        .action-form button[type="submit"][value="reject"] {
            background: #dc3545;
            color: #fff;
        }
        .action-form button[type="submit"][value="reject"]:hover {
            background: #a71d2a;
        }
        @media (max-width: 900px) {
            .verify-container { padding: 10px 2px; }
            .verify-table th, .verify-table td { padding: 7px 2px; font-size: 0.95rem; }
        }
        @media (max-width: 600px) {
            .verify-container { padding: 2px 0; }
            .verify-title { font-size: 1.2rem; }
            .verify-table { font-size: 0.85rem; }
        }
    </style>
</head>
<body>
    <section id="header">
        <a href="#"><img id="logo" src="../images/logo.png" class="logo" alt=""></a>
        <div>
            <ul id="navbar">
                <li><a href="index.php">Home</a></li>
                <li><a href="products.php">Products</a></li>
                <li class="active"><a href="verify_authentication.php">Verify User</a></li>
                <li><a href="manageuser.php">Manage Users</a></li>
                <li><a href="logout.php">Logout</a></li>
            </ul>
        </div>
    </section>
    <div class="verify-container">
        <div class="verify-title">User Authentication Requests</div>
        <table class="verify-table">
            <tr>
                <th>User</th>
                <th>Email</th>
                <th>Document Type</th>
                <th>Full Name</th>
                <th>Document Number</th>
                <th>Document File</th>
                <th>Status</th>
                <th>Submitted At</th>
                <th>Admin Notes</th>
                <th>Action</th>
            </tr>
            <?php while($row = mysqli_fetch_assoc($result)): ?>
            <tr>
                <td><?php echo htmlspecialchars($row['username']); ?></td>
                <td><?php echo htmlspecialchars($row['email']); ?></td>
                <td><?php echo htmlspecialchars($row['document_type']); ?></td>
                <td><?php echo htmlspecialchars($row['full_name']); ?></td>
                <td><?php echo htmlspecialchars($row['document_number']); ?></td>
                <td>
                    <?php if ($row['document_file']): ?>
                        <a class="doc-link-btn" href="../Uploads/documents/<?php echo urlencode($row['document_file']); ?>" target="_blank">View</a>
                    <?php else: ?>
                        <span style="color:#ccc;">N/A</span>
                    <?php endif; ?>
                </td>
                <td>
                    <span class="status-badge status-<?php echo $row['status']; ?>">
                        <?php echo ucfirst($row['status']); ?>
                    </span>
                </td>
                <td><?php echo date('Y-m-d H:i', strtotime($row['submitted_at'])); ?></td>
                <td><?php echo htmlspecialchars($row['admin_notes']); ?></td>
                <td>
                    <?php if ($row['status'] == 'pending'): ?>
                        <form class="action-form" method="post">
                            <input type="hidden" name="auth_id" value="<?php echo $row['id']; ?>">
                            <button type="submit" name="action" value="approve">Approve</button>
                            <textarea name="reason" placeholder="Reason (if rejected)"></textarea>
                            <button type="submit" name="action" value="reject">Reject</button>
                        </form>
                    <?php else: ?>
                        -
                    <?php endif; ?>
                </td>
            </tr>
            <?php endwhile; ?>
        </table>
    </div>
</body>
</html> 