<?php
session_start();
@include 'nav.php';
require_once "dbconnect.php";

// Admin-only: Toggle bid action
if (isset($_POST['toggle_bid']) && !empty($_SESSION['is_admin'])) {
    $productId = $_POST['product_id'];
    $bid_action = ($_POST['current_action'] == 'StartBid') ? 'StopBid' : 'StartBid';

    $sqlupdate = "UPDATE products SET bid_action = ? WHERE id = ?";
    $stmt = mysqli_stmt_init($conn);
    if (mysqli_stmt_prepare($stmt, $sqlupdate)) {
        mysqli_stmt_bind_param($stmt, "si", $bid_action, $productId);
        mysqli_stmt_execute($stmt);
        echo "<div class='alert alert-success'>Bid action updated successfully.</div>";
    } else {
        echo "<div class='alert alert-danger'>Failed to update bid action.</div>";
    }
}

// Winner assignment for closed auctions
$sql = "SELECT id FROM products WHERE auction_end < NOW() AND winner_id IS NULL";
$res = mysqli_query($conn, $sql);

if ($res && mysqli_num_rows($res) > 0) {
    while ($row = mysqli_fetch_assoc($res)) {
        $productId = $row['id'];
        $bidRes = mysqli_query($conn, "SELECT userid, MAX(bidamount) AS maxbid FROM bids WHERE productid = $productId GROUP BY productid");
        if ($bidRes) {
            $bidRow = mysqli_fetch_assoc($bidRes);
            if ($bidRow && $bidRow['userid']) {
                $winnerId = $bidRow['userid'];
                mysqli_query($conn, "UPDATE products SET winner_id = $winnerId WHERE id = $productId");
            }
        }
    }
    echo "<p style='color:green;'>Auctions closed and winners assigned.</p>";
}

// Handle sorting filter
$sort = $_GET['sort'] ?? '';
$orderBy = "";

switch ($sort) {
    case 'price_asc': $orderBy = "ORDER BY productPrice ASC"; break;
    case 'price_desc': $orderBy = "ORDER BY productPrice DESC"; break;
    case 'name_asc': $orderBy = "ORDER BY productName ASC"; break;
    case 'name_desc': $orderBy = "ORDER BY productName DESC"; break;
}

// Join with users table to get winner's username as winner_name
$query = "
    SELECT products.*, users.username AS winner_name 
    FROM products 
    LEFT JOIN users ON products.winner_id = users.id
    $orderBy
";
$select = mysqli_query($conn, $query);

if (!$select) {
    die("<p style='color:red;'>Error fetching products: " . mysqli_error($conn) . "</p>");
}

// Fetch user authentication status
$auth_status = null;
if (isset($_SESSION['user'])) {
    $user_id = $_SESSION['user'];
    $auth_sql = "SELECT status FROM user_authentication WHERE user_id = $user_id ORDER BY submitted_at DESC LIMIT 1";
    $auth_result = mysqli_query($conn, $auth_sql);
    if ($auth_result && $row_auth = mysqli_fetch_assoc($auth_result)) {
        $auth_status = $row_auth['status'];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>All Lots</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../css/userstyle.css">
    <link rel="stylesheet" href="../css/userstyle1.css">
    <link rel="stylesheet" href="../css/item-container.css">
    <style>
        .status-badge {
            padding: 4px 10px;
            border-radius: 10px;
            font-weight: bold;
            color: white;
            margin-left: 10px;
        }
        .status-badge.open { background-color: green; }
        .status-badge.closed { background-color: red; }
        .sort-form {
            margin: 20px;
            text-align: center;
        }
        .sort-form select, .sort-form button {
            padding: 6px 10px;
            font-size: 14px;
        }
    </style>
</head>
<body>
    <section id="header">
        <a href="#"><img id="logo" src="../images/logo.png" class="logo" alt="Logo"></a>
        <div>
            <ul id="navbar">
                <li><a href="index.php">Home</a></li>
                <li class="active"><a href="bid.php">Lots</a></li>
                <li><a href="mailto:subodhbadal111@gmail.com">Contact Us</a></li>
                <li>
                    <?php
                    if (!isset($_SESSION["user"])) {
                        echo '<a href="userlogin.php"><img id="icon" src="../images/bidding.png" alt=""></a>';
                    } else {
                        echo '<a href="cart.php"><img id="icon" src="../images/bidding.png" alt=""></a>';
                    }
                    ?>
                </li>
                <?php
                if (!isset($_SESSION["user"])) {
                    echo '<li><a href="userlogin.php">Login</a></li>';
                } else {
                    echo '<li><a href="logout.php">Logout</a></li>';
                }
                ?>
            </ul>
        </div>
    </section>

    <section id="lots">
        <h1 class="lots">Lots</h1>

        <!-- Sorting form -->
        <form method="GET" class="sort-form">
            <label for="sort">Sort by:</label>
            <select name="sort" id="sort">
                <option value="">-- Select --</option>
                <option value="price_asc" <?php if ($sort == 'price_asc') echo 'selected'; ?>>Price Low → High</option>
                <option value="price_desc" <?php if ($sort == 'price_desc') echo 'selected'; ?>>Price High → Low</option>
                <option value="name_asc" <?php if ($sort == 'name_asc') echo 'selected'; ?>>Name A → Z</option>
                <option value="name_desc" <?php if ($sort == 'name_desc') echo 'selected'; ?>>Name Z → A</option>
            </select>
            <button type="submit">Apply</button>
        </form>

        <?php
        while ($row = mysqli_fetch_assoc($select)) {
        ?>
            <div class="bigcontainer">
                <div class="item-container">
                    <img src="../Uploads/<?php echo htmlspecialchars($row['productImage']); ?>" alt="Item Image" class="item-image">
                    <div class="item-details">
                        <div class="item-name"><?php echo htmlspecialchars($row['productName']); ?></div>
                        <div class="item-price-condition">
                            <div class="item-price-container">Current Price <span class="price">$<?php echo htmlspecialchars($row['productPrice']); ?>/-</span></div>
                            <div class="item-condition">Condition <span class="condition">New</span></div>
                            <div class="item-status-container">
                                Status
                                <?php if ($row['bid_action'] == "StopBid"): ?>
                                    <span class="status-badge open">Open</span>
                                <?php else: ?>
                                    <span class="status-badge closed">Closed</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <textarea class="item-description" readonly><?php echo htmlspecialchars($row['productDescription']); ?></textarea>

                        <?php
                        // Check if the user is logged in
                        if (isset($_SESSION["user"])) {
                            if ($auth_status === 'approved') {
                                // If authenticated, show the "Place Your Bid" button
                                echo '<a href="placebid.php?productId=' . $row['id'] . '" class="item-button">Place Your Bid</a>';
                            } else {
                                // If not authenticated, show authentication required message
                                echo '<a href="authentication.php" class="item-button" style="background:#dc3545;">Authenticate to Bid</a>';
                            }
                        } else {
                            // If not logged in, redirect to userlogin.php when the button is clicked
                            echo '<a href="userlogin.php" class="item-button">Login to Bid</a>';
                        }
                        ?>

                        <!-- Admin-only toggle bid action button -->
                        <?php if (!empty($_SESSION["is_admin"])): ?>
                            <form method="POST" style="margin-top: 10px;">
                                <input type="hidden" name="product_id" value="<?php echo $row['id']; ?>">
                                <input type="hidden" name="current_action" value="<?php echo $row['bid_action']; ?>">
                                <button type="submit" name="toggle_bid" class="item-button">
                                    <?php echo ($row['bid_action'] == "StopBid") ? "Close Bidding" : "Open Bidding"; ?>
                                </button>
                            </form>
                        <?php endif; ?>

                        <?php if (!empty($row['winner_name'])) { ?>
                            <div style="color:#ffb700; font-weight:bold; margin:8px 0 0 0;">Winner: <?php echo htmlspecialchars($row['winner_name']); ?></div>
                        <?php } else { ?>
                            <div style="color:#aaa; font-weight:bold; margin:8px 0 0 0;">No winner yet</div>
                        <?php } ?>
                    </div>
                </div>
            </div>
        <?php } ?>
    </section>
</body>
</html>
