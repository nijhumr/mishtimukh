<?php
session_start();
require 'database.php'; 

// ব্যবহারকারী লগইন না থাকলে লগইন পেজে পাঠান
if (!isset($_SESSION['user_id'])) {
    header("Location: /dessertslover/templates/userValid/login.php");
    exit();
}

$message = "";
$error = "";

if (isset($_POST['submit_story'])) {
    $user_id = $_SESSION['user_id'];
    $store_name = trim($_POST['store_name']);
    $division = trim($_POST['division']);
    $district = trim($_POST['district']);
    $story_content = trim($_POST['story_content']); // Quill editor content

    if (empty($store_name) || empty($division) || empty($district) || empty($story_content)) {
        $error = "দয়া করে সব প্রয়োজনীয় ঘর পূরণ করুন।";
    } else {
        try {
            $conn->beginTransaction();

            // 1. Insert Story
            $sql = "INSERT INTO user_stories (user_id, store_name, division, district, story_content) 
                    VALUES (:uid, :store, :div, :dist, :content)";
            $stmt = $conn->prepare($sql);
            $stmt->execute([
                ':uid' => $user_id,
                ':store' => $store_name,
                ':div' => $division,
                ':dist' => $district,
                ':content' => $story_content
            ]);
            
            $story_id = $conn->lastInsertId();

            // 2. Handle Multiple Images
            $target_dir = "../static/uploads/stories/";
            if (!file_exists($target_dir)) {
                mkdir($target_dir, 0777, true);
            }

            if (!empty($_FILES['story_images']['name'][0])) {
                $imageCount = count($_FILES['story_images']['name']);
                for ($i = 0; $i < $imageCount; $i++) {
                    $tmp_name = $_FILES['story_images']['tmp_name'][$i];
                    $file_name = time() . "_" . uniqid() . "_" . basename($_FILES['story_images']['name'][$i]);
                    $target_file = $target_dir . $file_name;

                    if (move_uploaded_file($tmp_name, $target_file)) {
                        $img_sql = "INSERT INTO story_images (story_id, image_path) VALUES (:sid, :path)";
                        $img_stmt = $conn->prepare($img_sql);
                        $img_stmt->execute([
                            ':sid' => $story_id,
                            ':path' => $file_name
                        ]);
                    }
                }
            }

            $conn->commit();
            $message = "আপনার গল্প সফলভাবে জমা দেওয়া হয়েছে! অ্যাডমিন অনুমোদনের পর এটি প্রকাশিত হবে।";
        } catch (PDOException $e) {
            $conn->rollBack();
            $error = "ডেটাবেস ত্রুটি: " . $e->getMessage();
        }
    }
}
?>

<?php include '../templates/base.php'; ?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <!-- Include Quill Theme -->
    <link href="https://cdn.quilljs.com/1.3.6/quill.snow.css" rel="stylesheet">
</head>
<body>

<section class="story-form-section">
    <div class="story-form-container">
        <div class="story-header">
            <h2>আপনার মিষ্টির গল্প শেয়ার করুন</h2>
            <p>বাংলাদেশের কোনো বিখ্যাত বা ঐতিহ্যবাহী জায়গার মিষ্টি খেয়েছেন? আপনার অভিজ্ঞতা শেয়ার করে অন্যদের উৎসাহিত করুন!</p>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-success"><?= $message ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-danger"><?= $error ?></div>
        <?php endif; ?>

        <form action="user_story_form.php" method="POST" enctype="multipart/form-data" id="storyForm">
            <div class="form-group">
                <label>দোকানের নাম <span class="required">*</span></label>
                <input type="text" name="store_name" placeholder="যেমন: মাতৃভান্ডার" required>
            </div>

            <div class="form-row">
                <div class="form-group half-width">
                    <label>বিভাগ <span class="required">*</span></label>
                    <select id="storyDivisionSelect" name="division" required>
                        <option value="">বিভাগ নির্বাচন করুন</option>
                        <option value="dhaka">ঢাকা</option>
                        <option value="chittagong">চট্টগ্রাম</option>
                        <option value="rajshahi">রাজশাহী</option>
                        <option value="khulna">খুলনা</option>
                        <option value="barishal">বরিশাল</option>
                        <option value="sylhet">সিলেট</option>
                        <option value="rangpur">রংপুর</option>
                        <option value="mymensingh">ময়মনসিংহ</option>
                    </select>
                </div>
                <div class="form-group half-width">
                    <label>জেলা <span class="required">*</span></label>
                    <select id="storyDistrictSelect" name="district" required disabled>
                        <option value="">প্রথমে বিভাগ নির্বাচন করুন</option>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label>আপনার গল্প <span class="required">*</span></label>
                <!-- Quill Editor Container -->
                <div id="quill-editor"></div>
                <!-- Hidden input to store Quill HTML content for PHP -->
                <input type="hidden" name="story_content" id="story_content" required>
            </div>

            <div class="form-group">
                <label>ছবি যুক্ত করুন (একাধিক ছবি নির্বাচন করতে পারেন)</label>
                <div class="file-upload-wrapper">
                    <input type="file" name="story_images[]" id="story_images" multiple accept="image/*">
                </div>
            </div>

            <button type="submit" name="submit_story" class="btn btn-submit-story">গল্প জমা দিন</button>
        </form>
    </div>
</section>

<!-- Quill JS Core -->
<script src="https://cdn.quilljs.com/1.3.6/quill.min.js"></script>
<?php include '../templates/footer.php'; ?>
</body>
</html>