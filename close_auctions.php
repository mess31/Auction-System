<?php
require_once "../User/dbconnect.php";

// Find products whose auction ended and no winner assigned
$sql = "SELECT id, productName FROM products WHERE auction_end < NOW() AND winner_id IS NULL";
$res = mysqli_query($conn, $sql);

if (!$res) {
    die("Error fetching products: " . mysqli_error($conn));
}

$closed = 0;

while ($row = mysqli_fetch_assoc($res)) {
    $productId = (int)$row['id'];
    $productName = htmlspecialchars($row['productName']);

    // Find highest bid for this product
    $bidSql = "SELECT userid, MAX(bidamount) AS maxbid FROM bids WHERE productid = $productId GROUP BY productid";
    $bidRes = mysqli_query($conn, $bidSql);

    if (!$bidRes) {
        echo "<p>Error fetching bids for $productName: " . mysqli_error($conn) . "</p>";
        continue;
    }

    $bidRow = mysqli_fetch_assoc($bidRes);

    if ($bidRow && !empty($bidRow['userid'])) {
        $winnerId = (int)$bidRow['userid'];

        // Update product with winner
        $updateSql = "UPDATE products SET winner_id = $winnerId WHERE id = $productId";
        if (mysqli_query($conn, $updateSql)) {
            // Fetch winner email
            $emailRes = mysqli_query($conn, "SELECT email FROM users WHERE id = $winnerId");
            $emailRow = mysqli_fetch_assoc($emailRes);
            if ($emailRow && $emailRow['email']) {
                $to = $emailRow['email'];
                $subject = "Congratulations! You won the auction for $productName";
                $message = "Dear user,\n\nYou are the highest bidder and have won the auction for: $productName.\n\nPlease log in to your account for more details.";
                $headers = "From: no-reply@auctionhub.com";
                mail($to, $subject, $message, $headers);
            }
            echo "<p>Auction closed for <b>$productName</b>. Winner user ID: $winnerId</p>";
            $closed++;
        } else {
            echo "<p>Failed to update winner for <b>$productName</b>: " . mysqli_error($conn) . "</p>";
        }
    } else {
        echo "<p>Auction closed for <b>$productName</b>. No bids placed.</p>";
    }
}

if ($closed === 0) {
    echo "<p>No auctions to close at this time.</p>";
}
?>
