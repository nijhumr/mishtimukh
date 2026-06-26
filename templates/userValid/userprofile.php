<?php
session_start();
require '../../templates/database.php';


if (!isset($_SESSION['email'])) {
    header("Location: login.php");
    exit();
}

$user_email = $_SESSION['email'];
$msg = "";
$err = "";


if (isset($_POST['update_profile'])) {
    $new_fullname = trim($_POST['fullname']);
    $new_address = trim($_POST['address']);
    $new_password = $_POST['password'];


    $profile_pic = null;
    if (!empty($_FILES['profile_pic']['name'])) {
        $target_dir = "../../static/uploads/users/";

        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }

        $file_name = time() . "_" . basename($_FILES['profile_pic']['name']);
        $target_file = $target_dir . $file_name;

        if (move_uploaded_file($_FILES['profile_pic']['tmp_name'], $target_file)) {
            $profile_pic = $file_name;
        } else {
            $err = "Failed to upload image.";
        }
    }

    try {

        $sql = "UPDATE users SET fullname = :name, address = :addr";
        $params = [
            ':name' => $new_fullname,
            ':addr' => $new_address,
            ':email' => $user_email
        ];


        if ($profile_pic) {
            $sql .= ", profile_pic = :pic";
            $params[':pic'] = $profile_pic;
        }


        if (!empty($new_password)) {
            $sql .= ", mypassword = :pass";
            $params[':pass'] = password_hash($new_password, PASSWORD_DEFAULT);
        }

        $sql .= " WHERE email = :email";

        $stmt = $conn->prepare($sql);
        $stmt->execute($params);


        $_SESSION['username'] = $new_fullname;
        $msg = "Profile updated successfully!";

    } catch (PDOException $e) {
        $err = "Database Error: " . $e->getMessage();
    }
}


$stmt = $conn->prepare("SELECT * FROM users WHERE email = :email");
$stmt->execute([':email' => $user_email]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// NEW: $user_id ডিফাইন করা হলো
$user_id = $user['id'];

$user_img = !empty($user['profile_pic'])
    ? "/dessertslover/static/uploads/users/" . htmlspecialchars($user['profile_pic'])
    : "https://api.dicebear.com/7.x/avataaars/svg?seed=" . htmlspecialchars($user['fullname']);


// FIXED: $user_email_id পরিবর্তন করে $user_id করা হয়েছে
if (isset($_POST['cancel_order'])) {
    $oid = $_POST['cancel_oid'];
    $conn->prepare("UPDATE orders SET status = 'cancelled' WHERE id = ? AND user_id = ? AND status IN ('pending', 'confirmed', 'in_progress')")->execute([$oid, $user_id]);
}

// Fetch user orders
$u_orders = $conn->prepare("SELECT * FROM orders WHERE user_id = (SELECT id FROM users WHERE email=?) ORDER BY created_at DESC");
$u_orders->execute([$user_email]);
$my_orders = $u_orders->fetchAll(PDO::FETCH_ASSOC);


// --- Handle Wishlist Remove Action ---
if (isset($_POST['remove_wishlist'])) {
    $wish_id = $_POST['wish_id'];
    $conn->prepare("DELETE FROM wishlist WHERE id = ? AND user_id = ?")->execute([$wish_id, $user_id]);
    header("Location: userprofile.php"); // Page Refresh
    exit();
}

// --- Fetch User Wishlist ---
$stmt_w = $conn->prepare("
    SELECT w.id as wish_id, p.id as product_id, p.name, p.price, p.image, p.unit, s.shop_name 
    FROM wishlist w 
    JOIN products p ON w.product_id = p.id 
    JOIN sellers s ON p.seller_id = s.id 
    WHERE w.user_id = ?
");
$stmt_w->execute([$user_id]);
$my_wishlist = $stmt_w->fetchAll(PDO::FETCH_ASSOC);


// --- Fetch User Reviews ---
$stmt_r = $conn->prepare("
    SELECT r.rating, r.comment, r.created_at, p.name as product_name, p.id as product_id 
    FROM reviews r 
    JOIN products p ON r.product_id = p.id 
    WHERE r.user_id = ? 
    ORDER BY r.created_at DESC
");
$stmt_r->execute([$user_id]);
$my_reviews = $stmt_r->fetchAll(PDO::FETCH_ASSOC);
?>

<?php include '../../templates/base.php'; ?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <link rel="shortcut icon" href="/static/images/desertloverlogo.png" type="img/png" />
    <title>প্রোফাইল</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/dessertslover/static/css/userprofile.css">
    <link rel="stylesheet" href="/dessertslover/static/css/style.css">

    <style>
        .tab-content {
            display: none;
        }

        .tab-content.active {
            display: block;
        }

        .sidebar .nav-menu li.active {
            background-color: #ffeaa7;
            border-right: 4px solid #d35400;
        }


        .edit-card {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }

        .form-label {
            font-weight: 600;
            color: #555;
        }

        .btn-save {
            background-color: #d35400;
            color: white;
            border: none;
            padding: 10px 25px;
            border-radius: 5px;
        }

        .btn-save:hover {
            background-color: #e67e22;
        }
    </style>
</head>

<body>

    <section class="dashboard-section">
        <div class="dashboard-container">

            <aside class="sidebar">
                <div class="profile-summary">
                    <img src="<?= $user_img ?>" alt="Profile" class="avatar-large" style="object-fit:cover;">
                    <h3 class="profile-name"><?= htmlspecialchars($user['fullname']) ?></h3>
                    <p class="text-muted" style="font-size:0.9em;">
                        <?= htmlspecialchars(isset($user['address']) ? $user['address'] : 'No Address Set') ?>
                    </p>
                </div>

                <nav class="nav-menu">
                    <ul>
                        <li class="profile-nav-item active" onclick="switchTab('edit_profile', this)">
                            <a href="javascript:void(0)"><i class="fa-solid fa-user-pen"></i> প্রোফাইল সম্পাদনা করুন</a>
                        </li>
                        <li class="profile-nav-item" onclick="switchTab('orders', this)">
                            <a href="javascript:void(0)"><i class="fa-solid fa-bag-shopping"></i> আমার অর্ডার</a>
                        </li>
                        <li class="profile-nav-item" onclick="switchTab('wishlist', this)">
                            <a href="javascript:void(0)"><i class="fa-solid fa-heart"></i> ইচ্ছেতালিকা</a>
                        </li>
                        <li class="profile-nav-item" onclick="switchTab('reviews', this)">
                            <a href="javascript:void(0)"><i class="fa-solid fa-comment-dots"></i> আমার মতামত</a>
                        </li>
                    </ul>
                </nav>
            </aside>

            <main class="main-content">
                <header class="dashboard-header">
                    <div class="header-left">
                        <img src="<?= $user_img ?>" alt="Profile" class="avatar-small" style="object-fit:cover;">
                        <div>
                            <h2><?= htmlspecialchars($user['fullname']) ?>'s ড্যাশবোর্ড</h2>
                            <span class="subtitle">আপনার অ্যাকাউন্ট পরিচালনা করুন</span>
                        </div>
                    </div>
                </header>

                <?php if ($msg): ?>
                    <div class="alert alert-success"><?= $msg ?></div>
                <?php endif; ?>
                <?php if ($err): ?>
                    <div class="alert alert-danger"><?= $err ?></div>
                <?php endif; ?>

                <div class="grid-container">

                    <div id="edit_profile" class="tab-content active">
                        <div class="edit-card">
                            <h3 class="mb-4">প্রোফাইলের বিবরণ আপডেট করুন</h3>
                            <form method="POST" enctype="multipart/form-data">

                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label">পূর্ণ নাম</label>
                                        <input type="text" name="fullname" class="form-control"
                                            value="<?= htmlspecialchars($user['fullname']) ?>" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">প্রোফাইল ছবি</label>
                                        <input type="file" name="profile_pic" class="form-control">
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">ডেলিভারির ঠিকানা <span class="text-muted">(Shown on
                                            Navbar)</span></label>
                                    <input type="text" name="address" class="form-control"
                                        value="<?= htmlspecialchars(isset($user['address']) ? $user['address'] : '') ?>"
                                        placeholder="রোড নং, এলাকা, শহর">
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">নতুন পাসওয়ার্ড <span class="text-muted">(বর্তমান রাখতে
                                            ফাঁকা রাখুন)</span></label>
                                    <input type="password" name="password" class="form-control" placeholder="********">
                                </div>

                                <button type="submit" name="update_profile" class="btn-save">পরিবর্তন সংরক্ষণ
                                    করুন</button>
                            </form>
                        </div>
                    </div>

                    <div id="orders" class="tab-content">
                        <div class="card">
                            <div class="card-header">
                                <h3>আমার অর্ডারসমূহ</h3>
                            </div>
                            <div class="order-list">
                                <?php foreach ($my_orders as $o): ?>
                                    <div class="order-item"
                                        style="display:flex; justify-content:space-between; padding:15px; border-bottom:1px solid #eee;">
                                        <div>
                                            <h4><?= $o['order_number'] ?> <span
                                                    class="status-badge status-<?= $o['status'] ?>"><?= $o['status'] ?></span>
                                            </h4>
                                            <p class="text-muted">Total: ৳<?= $o['grand_total'] ?> | Date:
                                                <?= date('d M Y', strtotime($o['created_at'])) ?>
                                            </p>
                                        </div>
                                        <?php if (in_array($o['status'], ['pending', 'confirmed', 'in_progress'])): ?>
                                            <form method="POST">
                                                <input type="hidden" name="cancel_oid" value="<?= $o['id'] ?>">
                                                <button type="submit" name="cancel_order" class="btn btn-outline"
                                                    style="color:red; border-color:red;"
                                                    onclick="return confirm('অর্ডার বাতিল করতে চান?')">Cancel Order</button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>

                    <div id="wishlist" class="tab-content">
                        <div class="card">
                            <div class="card-header">
                                <h3>আমার উইশলিস্ট</h3>
                            </div>

                            <div class="products-grid">
                                <?php if (count($my_wishlist) > 0): ?>
                                    <?php foreach ($my_wishlist as $wish): ?>
                                        <div class="itemBox">
                                            <img src="/dessertslover/static/uploads/products/<?= htmlspecialchars($wish['image']) ?>"
                                                alt="<?= htmlspecialchars($wish['name']) ?>">
                                            <div class="itemContent">
                                                <h3><?= htmlspecialchars($wish['name']) ?></h3>
                                                <p class="wishlist-store-name"><i class="fa-solid fa-store"></i>
                                                    <?= htmlspecialchars($wish['shop_name']) ?></p>

                                                <div class="pricing">
                                                    <h6>৳<?= $wish['price'] ?> /<span><?= $wish['unit'] ?></span></h6>
                                                </div>

                                                <div class="wishlist-actions">
                                                    <a href="/dessertslover/templates/productdetails.php?id=<?= $wish['product_id'] ?>"
                                                        class="btn">কিনুন</a>
                                                    <form method="POST" style="flex: 1; margin: 0;">
                                                        <input type="hidden" name="wish_id" value="<?= $wish['wish_id'] ?>">
                                                        <button type="submit" name="remove_wishlist"
                                                            class="btn btn-remove-wishlist" title="উইশলিস্ট থেকে মুছে ফেলুন"><i
                                                                class="fa-solid fa-trash"></i></button>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="no-data-found">
                                        <h3>উইশলিস্ট খালি!</h3>
                                        <p>আপনার উইশলিস্টে এখনো কোনো পণ্য যোগ করা হয়নি।</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <div id="reviews" class="tab-content">
                        <div class="card">
                            <div class="card-header">
                                <h3>আমার মতামত</h3>
                            </div>
                            <div class="review-list">
                                <?php if (count($my_reviews) > 0): ?>
                                    <?php foreach ($my_reviews as $rev): ?>
                                        <div class="review-item"
                                            style="border-bottom: 1px solid #eee; padding-bottom: 15px; margin-bottom: 15px;">
                                            <div class="review-top">
                                                <h4><?= htmlspecialchars($rev['product_name']) ?></h4>
                                                <div class="stars">
                                                    <?php
                                                    for ($i = 0; $i < 5; $i++) {
                                                        if ($i < $rev['rating']) {
                                                            echo '<i class="fa-solid fa-star"></i>';
                                                        } else {
                                                            echo '<i class="fa-regular fa-star" style="color:#ddd;"></i>';
                                                        }
                                                    }
                                                    ?>
                                                </div>
                                            </div>
                                            <p class="review-text">"<?= nl2br(htmlspecialchars($rev['comment'])) ?>"</p>
                                            <div class="reviewer-meta"
                                                style="display: flex; justify-content: space-between; align-items: center;">
                                                <span><?= date('d M Y, h:i A', strtotime($rev['created_at'])) ?></span>
                                                <a href="/dessertslover/templates/productdetails.php?id=<?= $rev['product_id'] ?>"
                                                    style="font-size: 1.2rem; color: #d35400; font-weight: 600; text-decoration: underline;">পণ্যটি
                                                    দেখুন</a>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="no-data-found" style="text-align: center; padding: 40px 20px;">
                                        <h3 style="color: #666; font-size: 1.5rem; margin-bottom: 10px;">কোনো মতামত নেই!
                                        </h3>
                                        <p style="color: #888;">আপনি এখনো কোনো পণ্যে মতামত প্রদান করেননি।</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                </div>
            </main>
        </div>
    </section>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
    <script src="/dessertslover/static/js/main.js"></script>

    <script>

        function switchTab(tabId, element) {

            document.querySelectorAll('.tab-content').forEach(content => {
                content.classList.remove('active');
            });


            document.querySelectorAll('.profile-nav-item').forEach(item => {
                item.classList.remove('active');
            });


            document.getElementById(tabId).classList.add('active');
            element.classList.add('active');
        }
    </script>

</body>

</html>