<?php
session_start();
require_once __DIR__ . '/database.php';

// বিক্রেতার আইডি চেক করা
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: index.php");
    exit();
}
$seller_id = intval($_GET['id']);

// বিক্রেতার তথ্য ফেচ করা
try {
    $stmt_seller = $conn->prepare("SELECT * FROM sellers WHERE id = :id AND status = 'approved'");
    $stmt_seller->execute([':id' => $seller_id]);
    $seller_info = $stmt_seller->fetch(PDO::FETCH_ASSOC);

    if (!$seller_info) {
        echo "<h2 style='text-align:center; margin-top:150px;'>দুঃখিত, এই স্টোরটি খুঁজে পাওয়া যায়নি বা অনুমোদিত নয়।</h2>";
        exit();
    }
} catch (PDOException $e) {
    die("Database Error");
}

// এই বিক্রেতার সমস্ত পণ্য এবং তাদের গড় রেটিং ফেচ করা
try {
    $stmt_prods = $conn->prepare("
        SELECT p.*, 
               COALESCE(AVG(r.rating), 0) as avg_rating, 
               COUNT(r.id) as review_count
        FROM products p
        LEFT JOIN reviews r ON p.id = r.product_id
        WHERE p.seller_id = :sid
        GROUP BY p.id
        ORDER BY p.created_at DESC
    ");
    $stmt_prods->execute([':sid' => $seller_id]);
    $store_products = $stmt_prods->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $store_products = [];
}

include '../templates/base.php';
?>

<section class="store-header-section">
    <div class="store-banner">
    </div>
    <div class="store-profile-container">
        <div class="store-profile-img">
            <?php
            $s_img = !empty($seller_info['shop_image'])
                ? "/dessertslover/static/uploads/" . $seller_info['shop_image']
                : "/dessertslover/static/images/sellerbannerimg.jpg";
            ?>
            <img src="<?= $s_img ?>" alt="<?= htmlspecialchars($seller_info['shop_name']) ?>">
        </div>
        <div class="store-info-box">
            <h1 class="store-title"><?= htmlspecialchars($seller_info['shop_name']) ?></h1>
            <p class="store-location">
                <i class="fa-solid fa-location-dot"></i>
                <?= htmlspecialchars($seller_info['business_address']) ?>,
                <?= htmlspecialchars($seller_info['district']) ?>,
                <?= htmlspecialchars($seller_info['division']) ?>
            </p>
            <div class="store-stats">
                <span><i class="fa-solid fa-box-open"></i> <?= count($store_products) ?> টি পণ্য</span>
                <span class="owner-name"><i class="fa-solid fa-user-tie"></i> প্রোপ্রাইটর:
                    <?= htmlspecialchars($seller_info['owner_firstname'] . ' ' . $seller_info['owner_lastname']) ?></span>
            </div>
        </div>
    </div>
</section>

<section class="store-products-section">
    <div class="section-heading">
        <h2>এই স্টোরের সকল পণ্য</h2>
    </div>

    <?php if (count($store_products) > 0): ?>
        <div class="products-grid">
            <?php foreach ($store_products as $prod): ?>
                <?php
                $p_img = !empty($prod['image']) ? "/dessertslover/static/uploads/products/" . $prod['image'] : "/dessertslover/static/images/doicira.jpeg";
                $rating = number_format($prod['avg_rating'], 1);
                ?>
                <div class="itemBox">
                    <img src="<?= $p_img ?>" alt="<?= htmlspecialchars($prod['name']) ?>">
                    <div class="itemContent">
                        <h3><?= htmlspecialchars($prod['name']) ?></h3>

                        <div class="store-prod-rating">
                            <i class="fa-solid fa-star"></i> <?= $rating ?>
                            <span class="review-count">(<?= $prod['review_count'] ?> মতামত)</span>
                        </div>

                        <div class="pricing">
                            <h6>৳<?= $prod['price'] ?> /<span><?= $prod['unit'] ?></span></h6>
                            <a href="/dessertslover/templates/productdetails.php?id=<?= $prod['id'] ?>" class="btn">কিনুন</a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="no-data-found">
            <i class="fa-solid fa-store-slash" style="font-size: 50px; color: #ccc; margin-bottom:15px;"></i>
            <h3>স্টোরটি এখনো ফাঁকা!</h3>
            <p>এই বিক্রেতা এখনো কোনো পণ্য আপলোড করেননি।</p>
        </div>
    <?php endif; ?>
</section>

<?php include '../templates/footer.php'; ?>