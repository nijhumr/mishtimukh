<?php
session_start();
require_once __DIR__ . '/database.php';

// Get Query Parameters
$search_query = isset($_GET['q']) ? $_GET['q'] : '';
$division = isset($_GET['division']) ? $_GET['division'] : '';
$district = isset($_GET['district']) ? $_GET['district'] : '';
$min_price = isset($_GET['min_price']) ? $_GET['min_price'] : '';
$max_price = isset($_GET['max_price']) ? $_GET['max_price'] : '';

// Build Dynamic SQL Query
$sql = "SELECT p.*, s.shop_name, s.district as seller_district, s.division as seller_division 
        FROM products p 
        JOIN sellers s ON p.seller_id = s.id 
        WHERE p.name LIKE :search_query";

$params = [':search_query' => "%$search_query%"];

if (!empty($division)) {
    $sql .= " AND s.division = :division";
    $params[':division'] = $division;
}
if (!empty($district)) {
    $sql .= " AND s.district = :district";
    $params[':district'] = $district;
}
if (!empty($min_price) && is_numeric($min_price)) {
    $sql .= " AND p.price >= :min_price";
    $params[':min_price'] = $min_price;
}
if (!empty($max_price) && is_numeric($max_price)) {
    $sql .= " AND p.price <= :max_price";
    $params[':max_price'] = $max_price;
}

$sql .= " ORDER BY p.created_at DESC";

try {
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $search_results = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $search_results = [];
}

include '../templates/base.php';
?>

<section class="search-page-section">
    <div class="search-header">
        <?php if (!empty($search_query)): ?>
            <h2>সার্চ ফলাফল: <span class="text-theme">"<?= htmlspecialchars($search_query) ?>"</span></h2>
        <?php else: ?>
            <h2>আমাদের <span class="text-theme">সকল মিষ্টি</span></h2>
        <?php endif; ?>
        <p><?= count($search_results) ?> টি পণ্য পাওয়া গেছে</p>
    </div>

    <div class="search-layout">
        <aside class="search-sidebar">
            <div class="filter-card">
                <h3><i class="fa-solid fa-filter"></i> ফিল্টার করুন</h3>
                <form action="search_page.php" method="GET" id="searchFilterForm">
                    <input type="hidden" name="q" value="<?= htmlspecialchars($search_query) ?>">

                    <div class="form-group">
                        <label>বিভাগ</label>
                        <select name="division" id="searchDivision" class="filter-input">
                            <option value="">সকল বিভাগ</option>
                            <option value="dhaka" <?= $division == 'dhaka' ? 'selected' : '' ?>>ঢাকা</option>
                            <option value="chittagong" <?= $division == 'chittagong' ? 'selected' : '' ?>>চট্টগ্রাম
                            </option>
                            <option value="rajshahi" <?= $division == 'rajshahi' ? 'selected' : '' ?>>রাজশাহী</option>
                            <option value="khulna" <?= $division == 'khulna' ? 'selected' : '' ?>>খুলনা</option>
                            <option value="barishal" <?= $division == 'barishal' ? 'selected' : '' ?>>বরিশাল</option>
                            <option value="sylhet" <?= $division == 'sylhet' ? 'selected' : '' ?>>সিলেট</option>
                            <option value="rangpur" <?= $division == 'rangpur' ? 'selected' : '' ?>>রংপুর</option>
                            <option value="mymensingh" <?= $division == 'mymensingh' ? 'selected' : '' ?>>ময়মনসিংহ
                            </option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>জেলা</label>
                        <select name="district" id="searchDistrict" class="filter-input"
                            data-selected="<?= htmlspecialchars($district) ?>">
                            <option value="">প্রথমে বিভাগ নির্বাচন করুন</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>দামের রেঞ্জ (৳)</label>
                        <div class="price-range-inputs">
                            <input type="number" name="min_price" placeholder="সর্বনিম্ন" class="filter-input"
                                value="<?= htmlspecialchars($min_price) ?>">
                            <span>-</span>
                            <input type="number" name="max_price" placeholder="সর্বোচ্চ" class="filter-input"
                                value="<?= htmlspecialchars($max_price) ?>">
                        </div>
                    </div>

                    <button type="submit" class="btn btn-full">ফিল্টার অ্যাপ্লাই করুন</button>
                    <a href="search_page.php?q=<?= urlencode($search_query) ?>" class="btn-clear-filter">ফিল্টার রিসেট
                        করুন</a>
                </form>
            </div>
        </aside>

        <div class="search-results-area">
            <?php if (count($search_results) > 0): ?>
                <div class="products-grid">
                    <?php foreach ($search_results as $prod): ?>
                        <div class="itemBox">
                            <img src="/dessertslover/static/uploads/products/<?= htmlspecialchars($prod['image']) ?>"
                                alt="<?= htmlspecialchars($prod['name']) ?>">
                            <div class="itemContent">
                                <h3><?= htmlspecialchars($prod['name']) ?></h3>
                                <p class="store-info-small"><i class="fa-solid fa-store"></i>
                                    <?= htmlspecialchars($prod['shop_name']) ?>
                                    (<?= htmlspecialchars($prod['seller_district']) ?>)</p>
                                <div class="pricing">
                                    <h6>৳<?= $prod['price'] ?> /<span><?= $prod['unit'] ?></span></h6>
                                    <a href="/dessertslover/templates/productdetails.php?id=<?= $prod['id'] ?>"
                                        class="btn">কিনুন</a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="no-data-found">
                    <i class="fa-solid fa-magnifying-glass" style="font-size: 40px; color: #ccc; margin-bottom:15px;"></i>
                    <h3>কোনো পণ্য পাওয়া যায়নি!</h3>
                    <p>আপনার সার্চ করা কিওয়ার্ড বা ফিল্টারের সাথে মিলে এমন কোনো মিষ্টি পাওয়া যায়নি। অন্য কিছু লিখে খুঁজুন।
                    </p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php include '../templates/footer.php'; ?>