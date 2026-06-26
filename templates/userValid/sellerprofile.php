<?php
session_start();
require '../database.php';


if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$message = "";
$error = "";


$stmt = $conn->prepare("SELECT * FROM sellers WHERE user_id = :uid AND status = 'approved'");
$stmt->execute([':uid' => $user_id]);
$seller = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$seller) {
    echo "You are not an approved seller yet.";
    exit();
}
$seller_id = $seller['id'];


if (isset($_POST['add_product'])) {
    $p_name = $_POST['p_name'];
    $p_price = $_POST['p_price'];
    $p_old_price = !empty($_POST['p_old_price']) ? $_POST['p_old_price'] : NULL;
    $p_delivery_charge = !empty($_POST['p_delivery_charge']) ? $_POST['p_delivery_charge'] : 0; // NEW FIELD
    $p_desc = $_POST['p_desc'];
    $p_history = $_POST['p_history'];
    $p_unit = $_POST['p_unit'];


    $target_dir = "../../static/uploads/products/";
    if (!file_exists($target_dir))
        mkdir($target_dir, 0777, true);

    $file_name = time() . "_" . basename($_FILES["p_image"]["name"]);
    $target_file = $target_dir . $file_name;

    if (move_uploaded_file($_FILES["p_image"]["tmp_name"], $target_file)) {
        try {
            // UPDATED SQL TO INCLUDE delivery_charge
            $sql = "INSERT INTO products (seller_id, name, price, old_price, delivery_charge, description, history_text, image, unit) 
                    VALUES (:sid, :name, :price, :old, :del_charge, :desc, :hist, :img, :unit)";
            $stmt = $conn->prepare($sql);
            $stmt->execute([
                ':sid' => $seller_id,
                ':name' => $p_name,
                ':price' => $p_price,
                ':old' => $p_old_price,
                ':del_charge' => $p_delivery_charge, // NEW FIELD BINDING
                ':desc' => $p_desc,
                ':hist' => $p_history,
                ':img' => $file_name,
                ':unit' => $p_unit
            ]);
            $message = "Product Added Successfully!";
        } catch (PDOException $e) {
            $error = "Error: " . $e->getMessage();
        }
    } else {
        $error = "Failed to upload image.";
    }
}




$prod_count = $conn->prepare("SELECT COUNT(*) FROM products WHERE seller_id = :sid");
$prod_count->execute([':sid' => $seller_id]);
$total_products = $prod_count->fetchColumn();


$my_products = $conn->prepare("SELECT * FROM products WHERE seller_id = :sid ORDER BY created_at DESC");
$my_products->execute([':sid' => $seller_id]);
$products_list = $my_products->fetchAll(PDO::FETCH_ASSOC);


$rev_count_stmt = $conn->prepare("
    SELECT COUNT(*) 
    FROM reviews r 
    JOIN products p ON r.product_id = p.id 
    WHERE p.seller_id = :sid
");
$rev_count_stmt->execute([':sid' => $seller_id]);
$total_reviews = $rev_count_stmt->fetchColumn();


$reviews_stmt = $conn->prepare("
    SELECT r.*, p.name as product_name, u.fullname, u.profile_pic 
    FROM reviews r 
    JOIN products p ON r.product_id = p.id 
    JOIN users u ON r.user_id = u.id 
    WHERE p.seller_id = :sid 
    ORDER BY r.created_at DESC
");
$reviews_stmt->execute([':sid' => $seller_id]);
$seller_reviews = $reviews_stmt->fetchAll(PDO::FETCH_ASSOC);


// --- Handle Order Status Update ---
if (isset($_POST['update_order_status'])) {
    $o_id = $_POST['order_id'];
    $new_status = $_POST['order_status'];
    $conn->prepare("UPDATE orders SET status = ? WHERE id = ? AND seller_id = ?")->execute([$new_status, $o_id, $seller_id]);

    // Notify Buyer
    $get_buyer = $conn->prepare("SELECT user_id, order_number FROM orders WHERE id = ?");
    $get_buyer->execute([$o_id]);
    $b = $get_buyer->fetch(PDO::FETCH_ASSOC);
    if ($b) {
        $conn->prepare("INSERT INTO notifications (user_id, role, title, message) VALUES (?, 'buyer', ?, ?)")->execute([$b['user_id'], "অর্ডার আপডেট", "আপনার অর্ডার ({$b['order_number']}) এর স্ট্যাটাস: $new_status"]);
    }
}

// Fetch Seller Orders
$stmt_orders = $conn->prepare("SELECT * FROM orders WHERE seller_id = ? ORDER BY created_at DESC");
$stmt_orders->execute([$seller_id]);
$seller_orders = $stmt_orders->fetchAll(PDO::FETCH_ASSOC);

// Fetch Completed Count
$comp_count = $conn->prepare("SELECT COUNT(*) FROM orders WHERE seller_id = ? AND status = 'completed'");
$comp_count->execute([$seller_id]);
$total_completed = $comp_count->fetchColumn();

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>বিক্রেতা ড্যাশবোর্ড</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://unpkg.com/ionicons@5.5.2/dist/css/ionicons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/dessertslover/static/css/sellerprofile.css">
</head>

<body>

    <button class="mobile-toggle" onclick="toggleSidebar()">
        <ion-icon name="menu-outline" style="font-size:1.5rem;"></ion-icon>
    </button>

    <aside class="dash-sidebar" id="sidebar">
        <div class="user-profile">
            <h3 class="user-name">স্বাগতম, <?= htmlspecialchars($seller['owner_firstname']) ?></h3>
            <p>বিক্রেতা অ্যাকাউন্ট</p>
        </div>
        <ul class="dash-menu">
            <li>
                <a href="#" class="dash-link dash-active" data-target="dashboard">
                    <ion-icon name="grid-outline"></ion-icon> <span>ড্যাশবোর্ড</span>
                </a>
            </li>
            <li>
                <a href="#" class="dash-link" data-target="add_product_sec">
                    <ion-icon name="add-circle-outline"></ion-icon> <span>পণ্য যোগ করুন</span>
                </a>
            </li>
            <li>
                <a href="#" class="dash-link" data-target="my_products">
                    <ion-icon name="list-outline"></ion-icon> <span>আমার পণ্য</span>
                </a>
            </li>

            <li>
                <a href="#" class="dash-link" data-target="manage_orders">
                    <ion-icon name="cart-outline"></ion-icon> <span>অর্ডার ম্যানেজমেন্ট</span>
                </a>
            </li>

            <li>
                <a href="#" class="dash-link" data-target="reviews">
                    <ion-icon name="chatbubbles-outline"></ion-icon> <span>মতামত / রিভিউ</span>
                </a>
            </li>
            <li class="back-feed-item">
                <a href="/dessertslover/templates/index.php">
                    <ion-icon name="arrow-back-outline"></ion-icon> <span>ফিডে ফিরে যান</span>
                </a>
            </li>
        </ul>
    </aside>

    <main class="main-content">

        <?php if ($message): ?>
            <div class="alert alert-success"><?= $message ?></div><?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-danger"><?= $error ?></div><?php endif; ?>

        <section id="dashboard" class="content-section active-section">
            <h2 class="section-title">ওভারভিউ</h2>
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-card-inner">
                        <span>সক্রিয় পণ্য</span>
                        <ion-icon name="cube-outline"></ion-icon>
                    </div>
                    <h3 class="stat-value"><?= $total_products ?></h3>
                </div>
                <div class="stat-card">
                    <div class="stat-card-inner">
                        <span>মোট রিভিউ</span>
                        <ion-icon name="star-outline"></ion-icon>
                    </div>
                    <h3 class="stat-value"><?= $total_reviews ?></h3>
                </div>
                <div class="stat-card">
                    <div class="stat-card-inner"><span>সফল অর্ডার</span><ion-icon
                            name="checkmark-done-circle-outline"></ion-icon></div>
                    <h3 class="stat-value"><?= $total_completed ?></h3>
                </div>
            </div>
        </section>

        <section id="add_product_sec" class="content-section">
            <h2 class="section-title">নতুন পণ্য যোগ করুন</h2>
            <div class="form-box">
                <form method="POST" enctype="multipart/form-data">
                    <div class="form-row">
                        <div class="form-col">
                            <label>পণ্যের নাম</label>
                            <input type="text" name="p_name" required placeholder="e.g. প্রিমিয়াম কাচোগোলতা">
                        </div>
                        <div class="form-col">
                            <label>একক</label>
                            <select name="p_unit">
                                <option value="kg">প্রতি কেজি</option>
                                <option value="pc">প্রতি পিস</option>
                                <option value="box">প্রতি বাক্স</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-col">
                            <label>মূল্য (৳)</label>
                            <input type="number" name="p_price" required placeholder="450">
                        </div>
                        <div class="form-col">
                            <label>পুরানো মূল্য (ঐচ্ছিক)</label>
                            <input type="number" name="p_old_price" placeholder="530">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-col">
                            <label>সংক্ষিপ্ত বিবরণ</label>
                            <textarea name="p_desc" rows="3" required placeholder="প্রামাণিক স্বাদ..."></textarea>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-col">
                            <label>ইতিহাস / গল্প (ঐচ্ছিক)</label>
                            <textarea name="p_history" rows="3" placeholder="নাটোর থেকে উদ্ভূত..."></textarea>
                        </div>
                    </div>
                    <!-- NEW FIELD ADDED HERE -->
                    <div class="form-row">
                        <div class="form-col">
                            <label>সারা বাংলাদেশের জন্য ডেলিভারি চার্জ (৳)</label>
                            <input type="number" name="p_delivery_charge" required placeholder="যেমন: ১২০">
                        </div>
                        <div class="form-col">
                            <label>পণ্যের ছবি</label>
                            <input type="file" name="p_image" required>
                        </div>
                    </div>
                    <button type="submit" name="add_product" class="btn-submit">পণ্য আপলোড করুন</button>
                </form>
            </div>
        </section>

        <section id="my_products" class="content-section">
            <h2 class="section-title">আমার পণ্য</h2>
            <div class="orders-grid">
                <?php foreach ($products_list as $prod): ?>
                    <div class="order-card">
                        <div class="order-header">
                            <span class="order-id">#PROD-<?= $prod['id'] ?></span>
                            <span class="status-badge status-completed">সক্রিয়</span>
                        </div>
                        <div class="order-body">
                            <img src="/dessertslover/static/uploads/products/<?= htmlspecialchars($prod['image']) ?>"
                                style="width:50px; height:50px; object-fit:cover; border-radius:5px; float:left; margin-right:10px;">
                            <p><strong><?= htmlspecialchars($prod['name']) ?></strong></p>
                            <p>মূল্য: ৳<?= $prod['price'] ?> / <?= $prod['unit'] ?></p>
                            <!-- Optional: Show delivery charge in the list -->
                            <p style="font-size: 12px; color: #666;">ডেলিভারি:
                                ৳<?= htmlspecialchars($prod['delivery_charge']) ?></p>
                        </div>
                        <div class="order-footer">
                            <a href="/dessertslover/templates/productdetails.php?id=<?= $prod['id'] ?>"
                                class="btn-action btn-outline">দেখুন</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <section id="reviews" class="content-section">
            <h2 class="section-title">গ্রাহকের মতামত</h2>

            <?php if (count($seller_reviews) > 0): ?>
                <div class="reviews-container">
                    <?php foreach ($seller_reviews as $rev): ?>
                        <?php

                        $user_img = !empty($rev['profile_pic'])
                            ? "/dessertslover/static/uploads/users/" . $rev['profile_pic']
                            : "https://api.dicebear.com/7.x/avataaars/svg?seed=" . $rev['fullname'];
                        ?>
                        <div class="stat-card review-card">
                            <div class="review-avatar">
                                <img src="<?= $user_img ?>" alt="User">
                            </div>
                            <div class="review-content">
                                <h4 class="review-title"><?= htmlspecialchars($rev['fullname']) ?></h4>
                                <div class="review-stars">
                                    <?php

                                    for ($i = 0; $i < 5; $i++) {
                                        if ($i < $rev['rating'])
                                            echo "★";
                                        else
                                            echo "☆";
                                    }
                                    ?>
                                </div>
                                <p class="review-text">"<?= htmlspecialchars($rev['comment']) ?>"</p>
                                <p class="review-product">পণ্যে: <?= htmlspecialchars($rev['product_name']) ?></p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p style="padding: 20px; color: #666;">এখনো কোনো মতামত নেই।</p>
            <?php endif; ?>
        </section>

        <section id="manage_orders" class="content-section">
            <h2 class="section-title">অর্ডার ম্যানেজমেন্ট</h2>
            <div class="orders-grid">
                <?php foreach ($seller_orders as $ord): ?>
                    <div class="seller-order-card">
                        <div class="order-header">
                            <span class="order-id"><?= $ord['order_number'] ?></span>
                            <span class="status-badge status-<?= $ord['status'] ?>"><?= ucfirst($ord['status']) ?></span>
                        </div>
                        <div class="order-body">
                            <p><strong>গ্রাহক:</strong> <?= htmlspecialchars($ord['customer_name']) ?></p>
                            <p><strong>ঠিকানা:</strong> <?= htmlspecialchars($ord['detailed_address']) ?>,
                                <?= htmlspecialchars($ord['district']) ?>
                            </p>
                            <p><strong>পেমেন্ট (<?= strtoupper($ord['payment_method']) ?>):</strong>
                                ৳<?= $ord['grand_total'] ?> (Trx: <?= $ord['trx_id'] ?>)</p>
                        </div>
                        <div class="order-footer" style="display:flex; justify-content:space-between; align-items:center;">
                            <a href="tel:<?= $ord['contact_number'] ?>" class="btn btn-call"><ion-icon
                                    name="call"></ion-icon> কল করুন</a>

                            <form method="POST" style="display:flex; gap:10px;">
                                <input type="hidden" name="order_id" value="<?= $ord['id'] ?>">
                                <select name="order_status" class="status-select">
                                    <option value="pending" <?= $ord['status'] == 'pending' ? 'selected' : '' ?>>Pending
                                    </option>
                                    <option value="confirmed" <?= $ord['status'] == 'confirmed' ? 'selected' : '' ?>>Confirm
                                    </option>
                                    <option value="in_progress" <?= $ord['status'] == 'in_progress' ? 'selected' : '' ?>>In
                                        Progress</option>
                                    <option value="shipped" <?= $ord['status'] == 'shipped' ? 'selected' : '' ?>>Shipped
                                    </option>
                                    <option value="completed" <?= $ord['status'] == 'completed' ? 'selected' : '' ?>>Completed
                                    </option>
                                    <option value="cancelled" <?= $ord['status'] == 'cancelled' ? 'selected' : '' ?>>Cancel
                                    </option>
                                </select>
                                <button type="submit" name="update_order_status" class="btn btn-sm">আপডেট</button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

    </main>

    <script type="module" src="https://unpkg.com/ionicons@5.5.2/dist/ionicons/ionicons.esm.js"></script>
    <script nomodule src="https://unpkg.com/ionicons@5.5.2/dist/ionicons/ionicons.js"></script>

    <script>
        const links = document.querySelectorAll('.dash-link');
        const sections = document.querySelectorAll('.content-section');

        links.forEach(link => {
            link.addEventListener('click', function (e) {
                e.preventDefault();
                links.forEach(l => l.classList.remove('dash-active'));
                this.classList.add('dash-active');

                sections.forEach(sec => sec.classList.remove('active-section'));
                const targetId = this.getAttribute('data-target');
                document.getElementById(targetId).classList.add('active-section');

                if (window.innerWidth <= 768) toggleSidebar();
            });
        });

        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('open');
        }
    </script>
</body>

</html>