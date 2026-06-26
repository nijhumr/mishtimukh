<?php
include '../templates/base.php';

if (!isset($_GET['id'])) {
    echo "<h2 style='text-align:center; margin-top:100px;'>গল্পটি পাওয়া যায়নি।</h2>";
    exit();
}

$story_id = $_GET['id'];

try {
    // স্টোরি এবং ইউজারের তথ্য ফেচ করা
    $stmt = $conn->prepare("
        SELECT s.*, u.fullname, u.profile_pic, u.address 
        FROM user_stories s 
        JOIN users u ON s.user_id = u.id 
        WHERE s.id = :id AND s.status = 'approved'
    ");
    $stmt->execute([':id' => $story_id]);
    $story = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$story) {
        echo "<h2 style='text-align:center; margin-top:100px;'>গল্পটি পাওয়া যায়নি বা অনুমোদিত নয়।</h2>";
        exit();
    }

    // গ্যালারির ছবিগুলো ফেচ করা
    $img_stmt = $conn->prepare("SELECT image_path FROM story_images WHERE story_id = :id");
    $img_stmt->execute([':id' => $story_id]);
    $images = $img_stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    echo "Error loading story.";
}

$u_img = !empty($story['profile_pic'])
    ? "/dessertslover/static/uploads/users/" . htmlspecialchars($story['profile_pic'])
    : "https://api.dicebear.com/7.x/avataaars/svg?seed=" . htmlspecialchars($story['fullname']);
?>

<!DOCTYPE html>
<html lang="bn">

<head>
    <link href="https://cdn.quilljs.com/1.3.6/quill.snow.css" rel="stylesheet">
</head>

<body>
    <section class="story-details-wrapper">
        <div class="story-details-container">

            <div class="story-header-flex">
                <div class="author-meta-box">
                    <img src="<?= $u_img ?>" alt="<?= htmlspecialchars($story['fullname']) ?>" class="author-avatar">
                    <div class="author-info">
                        <h2><?= htmlspecialchars($story['fullname']) ?></h2>
                        <p><i class="fa-solid fa-location-dot"></i>
                            <?= htmlspecialchars($story['address'] ? $story['address'] : 'ঠিকানা দেওয়া নেই') ?></p>
                        <p class="post-date"><i class="fa-regular fa-clock"></i>
                            <?= date('d M, Y', strtotime($story['created_at'])) ?></p>
                    </div>
                </div>

                <?php if (count($images) > 0): ?>
                    <div class="story-gallery">
                        <div class="gallery-grid <?= count($images) == 1 ? 'single-img-layout' : 'multi-img-layout' ?>">
                            <?php foreach ($images as $img): ?>
                                <div class="gallery-item">
                                    <img src="/dessertslover/static/uploads/stories/<?= htmlspecialchars($img['image_path']) ?>"
                                        alt="Story Image" class="zoomable-image">
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
            <hr class="story-divider">

            <div class="story-main-content">
                <h1 class="story-store-title"><?= htmlspecialchars($story['store_name']) ?></h1>
                <p class="story-location-badge"><i class="fa-solid fa-map-pin"></i>
                    <?= htmlspecialchars($story['district']) ?>, <?= htmlspecialchars($story['division']) ?></p>

                <div class="ql-snow">
                    <div class="ql-editor story-body-text">
                        <?= $story['story_content'] ?>
                    </div>
                </div>
            </div>

        </div>
    </section>

    <div id="imageModal" class="image-modal">
        <span class="close-modal">&times;</span>
        <img class="modal-content" id="expandedImg">
    </div>

</body>
<?php include '../templates/footer.php'; ?>

</html>