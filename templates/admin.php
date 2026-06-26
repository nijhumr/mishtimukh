<?php
session_start();
require 'database.php'; 


if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: userValid/login.php");
    exit();
}

$message = "";
$error = "";


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    

    if (isset($_POST['action']) && isset($_POST['seller_id'])) {
        $seller_id = $_POST['seller_id'];
        $action = $_POST['action'];

        if ($action === 'approve') {
            try {
                $stmt = $conn->prepare("SELECT user_id FROM sellers WHERE id = :id");
                $stmt->execute([':id' => $seller_id]);
                $seller_row = $stmt->fetch(PDO::FETCH_ASSOC);

                if ($seller_row) {
                    $user_id = $seller_row['user_id'];
                    $conn->beginTransaction();
                    $updateSeller = $conn->prepare("UPDATE sellers SET status = 'approved' WHERE id = :id");
                    $updateSeller->execute([':id' => $seller_id]);
                    $updateUser = $conn->prepare("UPDATE users SET role = 'seller' WHERE id = :uid");
                    $updateUser->execute([':uid' => $user_id]);
                    $conn->commit();
                    $message = "Seller Approved Successfully!";
                }
            } catch (PDOException $e) {
                $conn->rollBack();
                $error = "Error: " . $e->getMessage();
            }
        } elseif ($action === 'reject') {
            try {
                $updateSeller = $conn->prepare("UPDATE sellers SET status = 'rejected' WHERE id = :id");
                $updateSeller->execute([':id' => $seller_id]);
                $message = "Seller Request Rejected.";
            } catch (PDOException $e) { $error = "Error: " . $e->getMessage(); }
        }
    }


    if (isset($_POST['history_action']) && isset($_POST['history_id'])) {
        $hist_id = $_POST['history_id'];
        $action = $_POST['history_action'];

        if ($action === 'approve_history') {
            try {

                $stmt = $conn->prepare("SELECT product_id, history_text FROM sweet_histories WHERE id = :id");
                $stmt->execute([':id' => $hist_id]);
                $hist_row = $stmt->fetch(PDO::FETCH_ASSOC);

                if ($hist_row) {
                    $conn->beginTransaction();


                    $updateHist = $conn->prepare("UPDATE sweet_histories SET status = 'approved' WHERE id = :id");
                    $updateHist->execute([':id' => $hist_id]);


                    $updateProd = $conn->prepare("UPDATE products SET history_text = :text WHERE id = :pid");
                    $updateProd->execute([
                        ':text' => $hist_row['history_text'],
                        ':pid' => $hist_row['product_id']
                    ]);

                    $conn->commit();
                    $message = "History Published Successfully!";
                }
            } catch (PDOException $e) {
                $conn->rollBack();
                $error = "Error publishing history: " . $e->getMessage();
            }
        } elseif ($action === 'reject_history') {
            try {
                $stmt = $conn->prepare("UPDATE sweet_histories SET status = 'rejected' WHERE id = :id");
                $stmt->execute([':id' => $hist_id]);
                $message = "History Rejected.";
            } catch (PDOException $e) { $error = "Error: " . $e->getMessage(); }
        }
    }

    // --- USER STORY ACTIONS (NEW) ---
    if (isset($_POST['user_story_action']) && isset($_POST['story_id'])) {
        $story_id = $_POST['story_id'];
        $action = $_POST['user_story_action'];

        if ($action === 'approve_story') {
            try {
                $stmt = $conn->prepare("UPDATE user_stories SET status = 'approved' WHERE id = :id");
                $stmt->execute([':id' => $story_id]);
                $message = "ব্যবহারকারীর গল্প সফলভাবে অনুমোদিত হয়েছে!";
            } catch (PDOException $e) {
                $error = "ত্রুটি: " . $e->getMessage();
            }
        } elseif ($action === 'reject_story') {
            try {
                $stmt = $conn->prepare("UPDATE user_stories SET status = 'rejected' WHERE id = :id");
                $stmt->execute([':id' => $story_id]);
                $message = "গল্প বাতিল করা হয়েছে।";
            } catch (PDOException $e) {
                $error = "ত্রুটি: " . $e->getMessage();
            }
        }
    }
}


try {

    $stmt = $conn->prepare("SELECT * FROM sellers WHERE status = 'pending' ORDER BY created_at DESC");
    $stmt->execute();
    $pending_sellers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $pending_count = count($pending_sellers);


    $stmt_h = $conn->prepare("
        SELECT h.*, u.fullname, p.name as product_name 
        FROM sweet_histories h 
        JOIN users u ON h.user_id = u.id 
        JOIN products p ON h.product_id = p.id 
        WHERE h.status = 'pending' 
        ORDER BY h.created_at DESC
    ");
    $stmt_h->execute();
    $pending_histories = $stmt_h->fetchAll(PDO::FETCH_ASSOC);
    $history_count = count($pending_histories);

    // Fetch Pending User Stories (NEW)
    $stmt_us = $conn->prepare("
        SELECT s.*, u.fullname 
        FROM user_stories s 
        JOIN users u ON s.user_id = u.id 
        WHERE s.status = 'pending' 
        ORDER BY s.created_at DESC
    ");
    $stmt_us->execute();
    $pending_user_stories = $stmt_us->fetchAll(PDO::FETCH_ASSOC);
    $user_story_count = count($pending_user_stories);

} catch (PDOException $e) {
    $error = "Database Error: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Control Panel - DessertLover</title>
    <link href="https://unpkg.com/ionicons@5.5.2/dist/css/ionicons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/dessertslover/static/css/admin.css">
    <style>
        .alert-box { padding: 15px; margin-bottom: 20px; border-radius: 5px; font-weight: 500; }
        .alert-success { background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .alert-danger { background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        
        .req-header img { width: 80px; height: 80px; object-fit: cover; border-radius: 10px; margin-right: 15px; border: 2px solid #eee; }
        .req-body p { margin-bottom: 8px; font-size: 0.95em; color: #555; }
        .req-body strong { color: #333; min-width: 100px; display: inline-block; }
        .id-badge { background: #e9ecef; padding: 2px 6px; border-radius: 4px; font-size: 0.8em; color: #495057; }
        .story-review-card { background: white; padding: 20px; border-radius: 10px; margin-bottom: 20px; box-shadow: 0 2px 5px rgba(0,0,0,0.05); }
        .story-meta { display: flex; justify-content: space-between; margin-bottom: 15px; font-size: 0.9em; color: #666; }
        .story-content { background: #f9f9f9; padding: 15px; border-radius: 5px; font-style: italic; margin-bottom: 15px; border-left: 4px solid #ff9f43; }
        .story-controls { display: flex; gap: 10px; }
    </style>
</head>
<body>

    <button class="mobile-toggle" onclick="toggleSidebar()">
        <ion-icon name="menu-outline"></ion-icon>
    </button>

    <aside class="admin-sidebar" id="sidebar">
        <div class="admin-profile">
            <div class="admin-avatar">
                <a href="/dessertslover/templates/index.php"><ion-icon name="shield-checkmark"></ion-icon></a>
            </div>
            <h3 class="admin-name">অ্যাডমিন</h3>
            <span class="role-badge">সিস্টেম নিয়ন্ত্রণ</span>
        </div>

        <ul class="admin-menu">
            <li>
                <a href="#" class="menu-link active" data-target="dashboard">
                    <ion-icon name="speedometer-outline"></ion-icon> <span>ওভারভিউ / সংক্ষিপ্ত পর্যালোচনা</span>
                </a>
            </li>
            <li>
                <a href="#" class="menu-link" data-target="sellers">
                    <ion-icon name="storefront-outline"></ion-icon> <span>বিক্রেতা অনুমোদন</span>
                    <?php if($pending_count > 0): ?>
                        <span class="notification-dot"><?= $pending_count ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <li>
                <a href="#" class="menu-link" data-target="stories">
                    <ion-icon name="book-outline"></ion-icon> <span>মিষ্টির ইতিহাস</span>
                    <?php if($history_count > 0): ?>
                        <span class="notification-dot"><?= $history_count ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <li>
                <a href="#" class="menu-link" data-target="user_stories">
                    <ion-icon name="chatbubbles-outline"></ion-icon> <span>ব্যবহারকারীর গল্প</span>
                    <?php if($user_story_count > 0): ?>
                        <span class="notification-dot"><?= $user_story_count ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <li class="mt-auto">
                <a href="logout.php" class="menu-link logout-link">
                    <ion-icon name="log-out-outline"></ion-icon> <span>লগআউট</span>
                </a>
            </li>
        </ul>
    </aside>

    <main class="main-content">

        <?php if ($message): ?>
            <div class="alert-box alert-success"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert-box alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <section id="dashboard" class="content-section active-section">
            <h2 class="page-title">ড্যাশবোর্ড সংক্ষিপ্ত পর্যালোচনা</h2>
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="icon-box green"><ion-icon name="cash-outline"></ion-icon></div>
                    <div><h3>৳ 1,24,500</h3><p>রাজস্ব / আয়</p></div>
                </div>
                <div class="stat-card">
                    <div class="icon-box blue"><ion-icon name="people-outline"></ion-icon></div>
                    <div><h3>1,450</h3><p>সক্রিয় ব্যবহারকারী</p></div>
                </div>
                <div class="stat-card">
                    <div class="icon-box orange"><ion-icon name="storefront-outline"></ion-icon></div>
                    <div><h3><?= $pending_count ?></h3><p>অপেক্ষারত বিক্রেতা</p></div>
                </div>
                <div class="stat-card">
                    <div class="icon-box red"><ion-icon name="book-outline"></ion-icon></div>
                    <div><h3><?= $history_count ?></h3><p>অনুমোদনের অপেক্ষায় ইতিহাস</p></div>
                </div>
                <div class="stat-card">
                    <div class="icon-box blue"><ion-icon name="chatbubbles-outline"></ion-icon></div>
                    <div><h3><?= $user_story_count ?></h3><p>নতুন গল্প জমা</p></div>
                </div>
            </div>
        </section>

        <section id="sellers" class="content-section">
            <h2 class="page-title">বিক্রেতা অনুরোধ</h2>
            <p class="section-desc">তথ্য যাচাই করুন এবং নতুন পার্টনারদের অনুমোদন করুন।</p>

            <div class="approval-grid">
                <?php if ($pending_count > 0): ?>
                    <?php foreach ($pending_sellers as $seller): ?>
                        <div class="request-card">
                            <div class="req-header">
                                <?php $img_path = "/dessertslover/static/uploads/" . htmlspecialchars($seller['shop_image']); ?>
                                <img src="<?= $img_path ?>" alt="Shop Image" onerror="this.src='https://via.placeholder.com/80?text=No+Img'">
                                <div>
                                    <h4><?= htmlspecialchars($seller['shop_name']) ?></h4>
                                    <p class="text-muted">Applied: <?= date('M d, Y', strtotime($seller['created_at'])) ?></p>
                                </div>
                            </div>
                            <div class="req-body">
                                <hr style="border: 0; border-top: 1px solid #eee; margin: 10px 0;">
                                <p><strong>মালিক:</strong> <?= htmlspecialchars($seller['owner_firstname'] . ' ' . $seller['owner_lastname']) ?></p>
                                <p><strong>ইমেইল:</strong> <?= htmlspecialchars($seller['business_email']) ?></p>
                                <p><strong>ঠিকানা:</strong> <?= htmlspecialchars($seller['business_address']) ?></p>
                                <p><strong>ট্রেড লাইসেন্স:</strong> <?= htmlspecialchars($seller['trade_license']) ?></p>
                            </div>
                            <div class="req-actions">
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="seller_id" value="<?= $seller['id'] ?>">
                                    <input type="hidden" name="action" value="approve">
                                    <button type="submit" class="btn btn-approve">অনুমোদন করুন</button>
                                </form>
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="seller_id" value="<?= $seller['id'] ?>">
                                    <input type="hidden" name="action" value="reject">
                                    <button type="submit" class="btn btn-reject">বাতিল করুন</button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p style="text-align:center; grid-column: 1/-1; padding: 20px; color: #666;">অপেক্ষমাণ কোনো বিক্রেতার অনুরোধ নেই।</p>
                <?php endif; ?>
            </div>
        </section>

        <section id="stories" class="content-section">
             <h2 class="page-title">মিষ্টির ইতিহাস জমা</h2>
             <p class="section-desc">ব্যবহারকারীর গল্প পর্যালোচনা করুন। অনুমোদিত গল্প পণ্য পাতায় দেখাবে।</p>

             <?php if ($history_count > 0): ?>
                <?php foreach ($pending_histories as $hist): ?>
                    <div class="story-review-card">
                        <div class="story-meta">
                            <span class="badge warning">For Product: <strong><?= htmlspecialchars($hist['product_name']) ?></strong></span>
                            <span>জমা দিয়েছেন <strong><?= htmlspecialchars($hist['fullname']) ?></strong> on <?= date('M d, Y', strtotime($hist['created_at'])) ?></span>
                        </div>
                        
                        <h3 class="story-title">ইতিহাস জমা</h3>
                        <div class="story-content">
                            <p>"<?= nl2br(htmlspecialchars($hist['history_text'])) ?>"</p>
                        </div>
                        
                        <div class="story-controls">
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="history_id" value="<?= $hist['id'] ?>">
                                <input type="hidden" name="history_action" value="approve_history">
                                <button type="submit" class="btn btn-approve"><ion-icon name="checkmark-circle"></ion-icon> লাইভ প্রকাশ করুন</button>
                            </form>

                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="history_id" value="<?= $hist['id'] ?>">
                                <input type="hidden" name="history_action" value="reject_history">
                                <button type="submit" class="btn btn-reject"><ion-icon name="trash"></ion-icon> প্রত্যাখ্যান করুন</button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
             <?php else: ?>
                <div class="story-review-card">
                    <div class="story-meta"><span class="badge success">সব পরিষ্কার</span></div>
                    <h3 class="story-title" style="text-align:center; color:#666;">অপেক্ষমাণ কোনো ইতিহাস জমা নেই।</h3>
                </div>
             <?php endif; ?>
        </section>

        <section id="support" class="content-section">
            <h2 class="page-title">Support Tickets</h2>
            <p>No new tickets.</p>
        </section>

        <section id="user_stories" class="content-section">
             <h2 class="page-title">ব্যবহারকারীদের মিষ্টির গল্প</h2>
             <p class="section-desc">ব্যবহারকারীদের শেয়ার করা নতুন অভিজ্ঞতা বা গল্প পড়ে অনুমোদন করুন।</p>

             <?php if ($user_story_count > 0): ?>
                <?php foreach ($pending_user_stories as $story): ?>
                    <div class="story-review-card">
                        <div class="story-meta">
                            <span class="badge warning">দোকান: <strong><?= htmlspecialchars($story['store_name']) ?></strong> (<?= htmlspecialchars($story['district']) ?>, <?= htmlspecialchars($story['division']) ?>)</span>
                            <span>জমা দিয়েছেন <strong><?= htmlspecialchars($story['fullname']) ?></strong> on <?= date('M d, Y', strtotime($story['created_at'])) ?></span>
                        </div>
                        
                        <h3 class="story-title">ব্যবহারকারীর অভিজ্ঞতা</h3>
                        <div class="story-content">
                            <?= $story['story_content'] ?>
                        </div>
                        
                        <div class="story-controls">
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="story_id" value="<?= $story['id'] ?>">
                                <input type="hidden" name="user_story_action" value="approve_story">
                                <button type="submit" class="btn btn-approve"><ion-icon name="checkmark-circle"></ion-icon> অনুমোদন করুন</button>
                            </form>

                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="story_id" value="<?= $story['id'] ?>">
                                <input type="hidden" name="user_story_action" value="reject_story">
                                <button type="submit" class="btn btn-reject"><ion-icon name="trash"></ion-icon> বাতিল করুন</button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
             <?php else: ?>
                <div class="story-review-card">
                    <div class="story-meta"><span class="badge success">সব পরিষ্কার</span></div>
                    <h3 class="story-title" style="text-align:center; color:#666;">অপেক্ষমাণ কোনো গল্প নেই।</h3>
                </div>
             <?php endif; ?>
        </section>

    </main>

    <script type="module" src="https://unpkg.com/ionicons@5.5.2/dist/ionicons/ionicons.esm.js"></script>
    <script nomodule src="https://unpkg.com/ionicons@5.5.2/dist/ionicons/ionicons.js"></script>
    <script>
        const links = document.querySelectorAll('.menu-link:not(.logout-link)');
        const sections = document.querySelectorAll('.content-section');

        links.forEach(link => {
            link.addEventListener('click', function(e) {
                e.preventDefault();
                links.forEach(l => l.classList.remove('active'));
                this.classList.add('active');
                sections.forEach(sec => sec.classList.remove('active-section'));
                const targetId = this.getAttribute('data-target');
                document.getElementById(targetId).classList.add('active-section');
            });
        });
        function toggleSidebar() { document.getElementById('sidebar').classList.toggle('open'); }
    </script>
</body>
</html>