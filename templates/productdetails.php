<?php
session_start();
require_once __DIR__ . '/database.php';

if (!isset($_GET['id'])) {
    echo "Product ID not found.";
    exit();
}
$product_id = $_GET['id'];
$user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;

$message = "";
$error = "";

// 1. পণ্য এবং বিক্রেতার (seller) তথ্য ফেচ করা (s.user_id যোগ করা হয়েছে)
$stmt = $conn->prepare("
    SELECT p.*, s.shop_name, s.business_address, s.district, s.user_id as seller_user_id, s.mobile as seller_mobile
    FROM products p 
    JOIN sellers s ON p.seller_id = s.id 
    WHERE p.id = :id
");
$stmt->execute([':id' => $product_id]);
$product = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$product) {
    echo "Product not found.";
    exit();
}

// 2. ফর্ম সাবমিট হ্যান্ডলিং
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$user_id) {
        header("Location: ../userValid/login.php");
        exit();
    }

    // --- Add to Cart Logic ---
    if (isset($_POST['add_to_cart'])) {
        if ($user_id == $product['seller_user_id']) {
            $error = "আপনি নিজের স্টোরের পণ্য কার্টে যোগ করতে পারবেন না!";
        } else {
            $qty = (int) $_POST['quantity'];
            $check_cart = $conn->prepare("SELECT id, quantity FROM cart WHERE user_id = :uid AND product_id = :pid");
            $check_cart->execute([':uid' => $user_id, ':pid' => $product_id]);
            $existing = $check_cart->fetch(PDO::FETCH_ASSOC);

            if ($existing) {
                $new_qty = $existing['quantity'] + $qty;
                $conn->prepare("UPDATE cart SET quantity = :q WHERE id = :id")->execute([':q' => $new_qty, ':id' => $existing['id']]);
            } else {
                $conn->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (:uid, :pid, :q)")->execute([':uid' => $user_id, ':pid' => $product_id, ':q' => $qty]);
            }
            $message = "পণ্যটি আপনার কার্টে যোগ করা হয়েছে!";
        }
    }

    // --- Add to Wishlist Logic ---
    if (isset($_POST['add_to_wishlist'])) {
        if ($user_id == $product['seller_user_id']) {
            $error = "আপনি নিজের স্টোরের পণ্য উইশলিস্টে যোগ করতে পারবেন না!";
        } else {
            $check_wish = $conn->prepare("SELECT id FROM wishlist WHERE user_id = :uid AND product_id = :pid");
            $check_wish->execute([':uid' => $user_id, ':pid' => $product_id]);
            if (!$check_wish->fetch()) {
                $conn->prepare("INSERT INTO wishlist (user_id, product_id) VALUES (:uid, :pid)")->execute([':uid' => $user_id, ':pid' => $product_id]);
                $message = "পণ্যটি উইশলিস্টে যোগ করা হয়েছে!";
            } else {
                $error = "পণ্যটি আগে থেকেই উইশলিস্টে আছে!";
            }
        }
    }

    // ... Review and History submit logic remains the same ...
    if (isset($_POST['submit_review'])) {
        $rating = isset($_POST['rating']) ? $_POST['rating'] : 0;
        $comment = trim($_POST['comment']);

        if ($rating && $comment) {
            try {
                $sql = "INSERT INTO reviews (product_id, user_id, rating, comment) VALUES (:pid, :uid, :rating, :comment)";
                $stmt_rev_insert = $conn->prepare($sql);
                $stmt_rev_insert->execute([':pid' => $product_id, ':uid' => $user_id, ':rating' => $rating, ':comment' => $comment]);
                $message = "Review submitted successfully!";
            } catch (PDOException $e) {
                $error = "Error submitting review.";
            }
        } else {
            $error = "Please select a rating and write a comment.";
        }
    }

    if (isset($_POST['submit_history'])) {
        $history_text = trim($_POST['history_text']);

        if (!empty($history_text)) {
            try {
                $sql = "INSERT INTO sweet_histories (product_id, user_id, history_text, status) VALUES (:pid, :uid, :text, 'pending')";
                $stmt_hist_insert = $conn->prepare($sql);
                $stmt_hist_insert->execute([':pid' => $product_id, ':uid' => $user_id, ':text' => $history_text]);
                $message = "History submitted! It will be visible after Admin approval.";
            } catch (PDOException $e) {
                $error = "Error submitting history.";
            }
        } else {
            $error = "History text cannot be empty.";
        }
    }
}

// Fetch Reviews and Related Products...
$stmt_rev = $conn->prepare("SELECT r.*, u.fullname, u.profile_pic FROM reviews r JOIN users u ON r.user_id = u.id WHERE r.product_id = :pid ORDER BY r.created_at DESC");
$stmt_rev->execute([':pid' => $product_id]);
$reviews = $stmt_rev->fetchAll(PDO::FETCH_ASSOC);

$stmt_rel = $conn->prepare("SELECT * FROM products WHERE seller_id = :sid AND id != :pid LIMIT 4");
$stmt_rel->execute([':sid' => $product['seller_id'], ':pid' => $product_id]);
$related_products = $stmt_rel->fetchAll(PDO::FETCH_ASSOC);
?>

<?php include '../templates/base.php'; ?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($product['name']) ?> - Details</title>
    <link href="https://unpkg.com/ionicons@5.5.2/dist/css/ionicons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/dessertslover/static/css/productdetails.css">
</head>

<body>

    <div class="breadcrumb-container">
        <a href="../index.php">Home</a> <ion-icon name="chevron-forward-outline"></ion-icon>
        <a href="#">Sweets</a> <ion-icon name="chevron-forward-outline"></ion-icon>
        <span><?= htmlspecialchars($product['name']) ?></span>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-success"><?= $message ?></div><?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-danger"><?= $error ?></div><?php endif; ?>

    <section class="product-hero">
        <div class="product-image-wrapper">
            <?php if ($product['old_price']): ?>
                <?php $discount = round((($product['old_price'] - $product['price']) / $product['old_price']) * 100); ?>
                <span class="discount-badge">-<?= $discount ?>% OFF</span>
            <?php endif; ?>
            <img src="/dessertslover/static/uploads/products/<?= htmlspecialchars($product['image']) ?>"
                alt="<?= htmlspecialchars($product['name']) ?>" class="main-img">
        </div>

        <div class="product-info-wrapper">
            <div class="store-meta">
                <span class="store-name"><ion-icon name="storefront-outline"></ion-icon>
                    <?= htmlspecialchars($product['shop_name']) ?></span>
                <span class="location"><ion-icon name="location-outline"></ion-icon>
                    <?= htmlspecialchars($product['business_address']) ?>,
                    <?= htmlspecialchars($product['district']) ?></span>
            </div>

            <h1 class="product-title"><?= htmlspecialchars($product['name']) ?></h1>

            <div class="rating-box">
                <?php
                $avg_rating = 0;
                if (count($reviews) > 0) {
                    $sum = 0;
                    foreach ($reviews as $r)
                        $sum += $r['rating'];
                    $avg_rating = round($sum / count($reviews), 1);
                }
                ?>
                <span class="star-filled">★ <?= $avg_rating ?></span>
                <span class="review-count">(<?= count($reviews) ?> Reviews)</span>
            </div>

            <div class="price-box">
                <span class="current-price">৳<?= $product['price'] ?></span>
                <?php if ($product['old_price']): ?>
                    <span class="old-price">৳<?= $product['old_price'] ?></span>
                <?php endif; ?>
                <span class="unit">/ per <?= $product['unit'] ?></span>
            </div>

            <p class="delivery-charge-text"
                style="color: #666; font-size: 1.5rem; margin-top: -10px; margin-bottom: 20px; font-weight: 500;">
                <i class="fa-solid fa-truck" style="color: var(--theme-color); margin-right:5px;"></i>
                ডেলিভারি চার্জ: ৳<?= htmlspecialchars(isset($product['delivery_charge']) ? $product['delivery_charge'] : 0) ?>
            </p>

            <p class="short-desc"><?= nl2br(htmlspecialchars($product['description'])) ?></p>

            <?php if ($user_id == $product['seller_user_id']): ?>
                <div class="own-product-warning">
                    <ion-icon name="information-circle-outline"></ion-icon>
                    <span>এটি আপনার নিজস্ব স্টোরের পণ্য, তাই আপনি এটি কিনতে পারবেন না।</span>
                </div>
            <?php else: ?>
                <div style="margin-bottom: 15px;">
                    <a href="tel:<?= htmlspecialchars($product['seller_mobile']) ?>" class="btn"
                        style="background: #28a745; display: inline-flex; align-items: center; gap: 8px; padding: 10px 20px; text-decoration: none;">
                        <ion-icon name="call-outline" style="font-size: 1.8rem;"></ion-icon>
                        বিক্রেতার সাথে কথা বলুন
                    </a>
                </div>
                <form method="POST" class="action-buttons-form">
                    <div class="action-buttons">
                        <div class="qty-selector">
                            <button type="button" onclick="updateQty(-1)">-</button>
                            <input type="text" id="qty" name="quantity" value="1" readonly>
                            <button type="button" onclick="updateQty(1)">+</button>
                        </div>
                        <button type="submit" name="add_to_cart" class="btn btn-cart"><ion-icon
                                name="cart-outline"></ion-icon> কার্টে যোগ করুন</button>
                        <button type="submit" name="add_to_wishlist" class="wishlist-btn"><ion-icon
                                name="heart-outline"></ion-icon></button>
                    </div>
                </form>
            <?php endif; ?>

            <div class="delivery-info">
                <div class="d-item">
                    <ion-icon name="bicycle-outline"></ion-icon>
                    <span>২৪ ঘন্টার মধ্যে ডেলিভারি</span>
                </div>
                <div class="d-item">
                    <ion-icon name="shield-checkmark-outline"></ion-icon>
                    <span>তাজার গ্যারান্টি</span>
                </div>
            </div>
        </div>
    </section>

    <section class="history-section">
        <?php if (!empty($product['history_text'])): ?>
            <div class="history-card">
                <div class="history-icon"><ion-icon name="book-outline"></ion-icon></div>
                <div class="history-content">
                    <h3>মিষ্টির পেছনের গল্প</h3>
                    <p><?= nl2br(htmlspecialchars($product['history_text'])) ?></p>
                </div>
            </div>
        <?php endif; ?>

        <div class="submit-history-container">
            <h3>এই মিষ্টির ইতিহাস জানতে চান?</h3>
            <p class="subtitle-text">সঠিক উৎপত্তির গল্প শেয়ার করুন। অ্যাডমিন দ্বারা অনুমোদন পেলে, এটি এখানে প্রদর্শিত
                হবে!</p>

            <?php if ($user_id): ?>
                <span class="toggle-link" onclick="toggleHistoryForm()">+ Submit History</span>

                <div id="historyForm" class="form-box hidden">
                    <form method="POST">
                        <textarea name="history_text" rows="5" placeholder="Write the history/legend of this sweet..."
                            required></textarea>
                        <button type="submit" name="submit_history" class="btn-submit">Submit for Approval</button>
                    </form>
                </div>
            <?php else: ?>
                <a href="../userValid/login.php" class="toggle-link">লগইন করে ইতিহাস জমা দিন</a>
            <?php endif; ?>
        </div>
    </section>

    <section class="engagement-section">
        <h2 class="section-heading">গ্রাহকের মতামত</h2>

        <div class="comments-container">
            <?php if (count($reviews) > 0): ?>
                <?php foreach ($reviews as $rev): ?>
                    <?php
                    $u_img = !empty($rev['profile_pic']) ? "/dessertslover/static/uploads/users/" . $rev['profile_pic'] : "https://api.dicebear.com/7.x/avataaars/svg?seed=" . $rev['fullname'];
                    ?>
                    <div class="comment-box">
                        <div class="user-avatar">
                            <img src="<?= $u_img ?>" alt="User" class="avatar-img">
                        </div>
                        <div class="comment-content">
                            <div class="comment-header">
                                <h4><?= htmlspecialchars($rev['fullname']) ?></h4>
                                <div class="stars-display">
                                    <?php for ($i = 0; $i < $rev['rating']; $i++)
                                        echo "★"; ?>
                                </div>
                                <span class="date"><?= date('M d, Y', strtotime($rev['created_at'])) ?></span>
                            </div>
                            <p><?= htmlspecialchars($rev['comment']) ?></p>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p>এখনো কোনো মতামত নেই। প্রথম লিখুন!</p>
            <?php endif; ?>
        </div>

        <div class="write-review">
            <h3>মতামত দিন</h3>
            <?php if ($user_id): ?>
                <div class="form-box">
                    <form method="POST">
                        <label>রেটিং:</label>
                        <div class="star-rating">
                            <input type="radio" id="5-stars" name="rating" value="5" /><label for="5-stars">★</label>
                            <input type="radio" id="4-stars" name="rating" value="4" /><label for="4-stars">★</label>
                            <input type="radio" id="3-stars" name="rating" value="3" /><label for="3-stars">★</label>
                            <input type="radio" id="2-stars" name="rating" value="2" /><label for="2-stars">★</label>
                            <input type="radio" id="1-star" name="rating" value="1" /><label for="1-star">★</label>
                        </div>

                        <textarea name="comment" rows="3" placeholder="এই মিষ্টি সম্পর্কে আপনার অভিজ্ঞতা শেয়ার করুন..."
                            required></textarea>
                        <button type="submit" name="submit_review" class="btn-submit">মতামত জমা দিন</button>
                    </form>
                </div>
            <?php else: ?>
                <p>মতামত লিখতে <a href="../userValid/login.php" class="login-link">লগইন</a> করুন।</p>
            <?php endif; ?>
        </div>
    </section>

    <section class="related-products">
        <h2 class="section-heading">আরও পণ্য <?= htmlspecialchars($product['shop_name']) ?></h2>
        <div class="products-grid">
            <?php foreach ($related_products as $rel): ?>
                <div class="itemBox">
                    <img src="/dessertslover/static/uploads/products/<?= htmlspecialchars($rel['image']) ?>"
                        alt="<?= htmlspecialchars($rel['name']) ?>">
                    <div class="itemContent">
                        <h3><?= htmlspecialchars($rel['name']) ?></h3>
                        <div class="pricing">
                            <h6>৳<?= $rel['price'] ?> /<span><?= $rel['unit'] ?></span></h6>
                            <a href="productdetails.php?id=<?= $rel['id'] ?>" class="btn">Buy Now</a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <script type="module" src="https://unpkg.com/ionicons@5.5.2/dist/ionicons/ionicons.esm.js"></script>
    <script nomodule src="https://unpkg.com/ionicons@5.5.2/dist/ionicons/ionicons.js"></script>
    <script>
        function updateQty(change) {
            let qtyInput = document.getElementById('qty');
            let currentQty = parseInt(qtyInput.value);
            if (currentQty + change >= 1) {
                qtyInput.value = currentQty + change;
            }
        }

        function toggleHistoryForm() {
            var form = document.getElementById('historyForm');
            if (form.classList.contains('hidden')) {
                form.classList.remove('hidden');
            } else {
                form.classList.add('hidden');
            }
        }
    </script>
</body>

</html>
<?php include '../templates/footer.php'; ?>