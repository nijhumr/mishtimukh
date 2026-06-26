<?php
include '../templates/base.php';

// URL থেকে বিভাগ এবং জেলা সংগ্রহ
$search_division = isset($_GET['division']) ? trim($_GET['division']) : '';
$search_district = isset($_GET['district']) ? trim($_GET['district']) : '';

// বেসিক কুয়েরি
$sql = "SELECT s.*, u.fullname, 
        (SELECT image_path FROM story_images WHERE story_id = s.id LIMIT 1) as thumbnail 
        FROM user_stories s 
        JOIN users u ON s.user_id = u.id 
        WHERE s.status = 'approved'";
$params = [];

if (!empty($search_division)) {
    $sql .= " AND s.division = :div";
    $params[':div'] = $search_division;
}
if (!empty($search_district)) {
    $sql .= " AND s.district = :dist";
    $params[':dist'] = $search_district;
}

$sql .= " ORDER BY s.created_at DESC";

try {
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $stories = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $stories = [];
}
?>

<body>
    <section class="district-sweets-header">
        <div class="header-content">
            <h1 id="selectedDistrictTitle">
                <?= !empty($search_district) ? htmlspecialchars($search_district) . " এর ঐতিহ্যবাহী মিষ্টি" : "সকল ঐতিহ্যবাহী মিষ্টির গল্প" ?>
            </h1>
            <p>সেরা মানের এবং আসল স্বাদের নিশ্চয়তা, ব্যবহারকারীদের নিজস্ব অভিজ্ঞতা থেকে।</p>
        </div>
    </section>

    <section class="district-sweets-grid">
        <div class="sweet-cards-container">
            <?php if (count($stories) > 0): ?>
                <?php foreach ($stories as $story): ?>
                    <?php 
                        $thumb = !empty($story['thumbnail']) 
                            ? "/dessertslover/static/uploads/stories/" . htmlspecialchars($story['thumbnail']) 
                            : "/dessertslover/static/images/Kachogolta.jfif"; // Fallback image
                    ?>
                    <div class="sweet-card">
                        <img src="<?= $thumb ?>" alt="<?= htmlspecialchars($story['store_name']) ?>">
                        <div class="sweet-card-body">
                            <h3><?= htmlspecialchars($story['store_name']) ?></h3>
                            <p class="sweet-desc"><?= mb_strimwidth(strip_tags($story['story_content']), 0, 100, "...") ?></p>
                            <div class="sweet-meta">
                                <span><i class="fa-solid fa-location-dot"></i> <?= htmlspecialchars($story['district']) ?>, <?= htmlspecialchars($story['division']) ?></span>
                                <span><i class="fa-solid fa-user"></i> <?= htmlspecialchars($story['fullname']) ?></span>
                            </div>
                            <div class="card-action">
                                <a href="/dessertslover/templates/story_details.php?id=<?= $story['id'] ?>" class="btn btn-outline">বিস্তারিত পড়ুন</a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="no-data-found">
                    <h3>দুঃখিত! এই এলাকার কোনো মিষ্টির গল্প এখনো শেয়ার করা হয়নি।</h3>
                    <p>আপনিই প্রথম হতে পারেন আপনার গল্পটি শেয়ার করে!</p>
                </div>
            <?php endif; ?>
        </div>
    </section>
</body>
<?php include '../templates/footer.php'; ?>