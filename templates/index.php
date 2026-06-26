<?php
include '../templates/base.php';
try {
  $stmt = $conn->prepare("SELECT * FROM products ORDER BY created_at DESC LIMIT 6");
  $stmt->execute();
  $latest_products = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
  $latest_products = [];
}

// --- NEW: Fetch Top 5 Rated Products for Hero Slider ---
try {
  $stmt_top = $conn->prepare("
        SELECT p.id, p.name, p.image, s.shop_name, s.business_address, s.district, 
               COALESCE(AVG(r.rating), 0) as avg_rating
        FROM products p
        JOIN sellers s ON p.seller_id = s.id
        LEFT JOIN reviews r ON p.id = r.product_id
        GROUP BY p.id, p.name, p.image, s.shop_name, s.business_address, s.district
        ORDER BY avg_rating DESC, p.created_at DESC
        LIMIT 5
    ");
  $stmt_top->execute();
  $top_rated_products = $stmt_top->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
  $top_rated_products = [];
}

// 2. Fetch Latest Reviews (with User Info)
try {
  $stmt = $conn->prepare("
        SELECT r.rating, r.comment, u.fullname, u.profile_pic 
        FROM reviews r 
        JOIN users u ON r.user_id = u.id 
        ORDER BY r.created_at DESC LIMIT 10
    ");
  $stmt->execute();
  $reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
  $reviews = [];
}

// 3. Fetch Approved Stores
try {
  $stmt = $conn->prepare("SELECT * FROM sellers WHERE status = 'approved' ORDER BY id DESC");
  $stmt->execute();
  $stores = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
  $stores = [];
}

// Helper for long text
function limitText($text, $limit)
{
  return (strlen($text) > $limit) ? substr($text, 0, $limit) . '...' : $text;
}

// 4. Fetch Random Products for Explore Section
try {
  $stmt_rand = $conn->prepare("
        SELECT p.*, s.shop_name, s.district as seller_district 
        FROM products p 
        JOIN sellers s ON p.seller_id = s.id 
        WHERE s.status = 'approved'
        ORDER BY RAND() 
        LIMIT 12
    ");
  $stmt_rand->execute();
  $random_products = $stmt_rand->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
  $random_products = [];
}


?>

<body>

  <section id="searchbar">
    <div class="searchFilterWrapper">

      <div class="locationFilter">
        <select id="divisionSelect" class="filterSelect" onchange="updateDistricts()">
          <option value="">বিভাগ</option>
          <option value="dhaka">ঢাকা</option>
          <option value="chittagong">চট্টগ্রাম</option>
          <option value="rajshahi">রাজশাহী</option>
          <option value="khulna">খুলনা</option>
          <option value="barishal">বরিশাল</option>
          <option value="sylhet">সিলেট</option>
          <option value="rangpur">রংপুর</option>
          <option value="mymensingh">ময়মনসিংহ</option>
        </select>

        <select id="districtSelect" class="filterSelect" disabled>
          <option value="">প্রথমে বিভাগ নির্বাচন করুন</option>
        </select>

        <button type="button" id="locationSearchBtn" class="btn filterBtn">
          <i class="fa-solid fa-location-crosshairs"></i> গল্প খুঁজুন
        </button>
      </div>

      <form action="/dessertslover/templates/search_page.php" method="GET" class="searchContainer">
        <input class="form-control me-auto" type="text" name="q"
          placeholder="পছন্দের মিষ্টি, ডেজার্ট বা কেক খুঁজে নিন..." required />
        <button type="submit" class="btn filterBtn"><i class="fa-solid fa-magnifying-glass"></i> খুঁজুন</button>
      </form>

    </div>
  </section>

  <section id="hero">
    <swiper-container class="mySwiper" loop="true" pagination="false" autoplay-delay="4000">

      <?php if (count($top_rated_products) > 0): ?>
        <?php foreach ($top_rated_products as $top_prod): ?>
          <?php
          $p_img = !empty($top_prod['image']) ? "/dessertslover/static/uploads/products/" . $top_prod['image'] : "/dessertslover/static/images/doicira.jpeg";
          // Format rating to show like 4.5 or 5.0
          $rating = number_format($top_prod['avg_rating'], 1);
          ?>
          <swiper-slide>
            <div class="heroContainer">
              <div class="left">

                <div class="hero-store-info">
                  <span class="hero-rating"><i class="fa-solid fa-star"></i> <?= $rating ?></span>
                  <span class="hero-store"><i class="fa-solid fa-store"></i>
                    <?= htmlspecialchars($top_prod['shop_name']) ?></span>
                </div>

                <h1><?= htmlspecialchars($top_prod['name']) ?></h1>

                <p class="hero-address">
                  <i class="fa-solid fa-location-dot"></i>
                  <?= htmlspecialchars($top_prod['business_address']) ?>, <?= htmlspecialchars($top_prod['district']) ?>
                </p>

                <a href="/dessertslover/templates/productdetails.php?id=<?= $top_prod['id'] ?>" class="btn">অর্ডার দিন
                  এখনই</a>
              </div>

              <div class="right">
                <img src="<?= $p_img ?>" alt="<?= htmlspecialchars($top_prod['name']) ?>">
              </div>
            </div>
          </swiper-slide>
        <?php endforeach; ?>
      <?php else: ?>
        <swiper-slide>
          <div class="heroContainer">
            <div class="left">
              <h1>ঐতিহ্যের মিষ্টি স্বাদ</h1>
              <a href="#" class="btn">অর্ডার দিন এখনই</a>
            </div>
            <div class="right">
              <img src="/dessertslover/static/images/doicira.jpeg" alt="Tradition">
            </div>
          </div>
        </swiper-slide>
      <?php endif; ?>

    </swiper-container>
  </section>

  <section id="traditionalBanner" class="traditional-banner-section">
    <div class="banner-wrapper">
      <div class="banner-content">
        <h4 class="sub-heading"><i class="fa-solid fa-leaf"></i> বাংলার ঐতিহ্যবাহী স্বাদ</h4>
        <h2 class="main-heading">মাটির হাঁড়ির খাঁটি মিষ্টি</h2>
        <p class="banner-text">বংশপরম্পরায় চলে আসা আমাদের কারিগরদের হাতের জাদুতে তৈরি একদম খাঁটি ও সুস্বাদু মিষ্টি। কোনো
          কৃত্রিমতা ছাড়া, খাঁটি দুধ ও ছানার তৈরি আমাদের মিষ্টিগুলো আপনাকে ফিরিয়ে নিয়ে যাবে আসল বাঙালি স্বাদে।</p>
        <a href="/dessertslover/templates/search_page.php" class="btn banner-btn">সকল মিষ্টি দেখুন <i
            class="fa-solid fa-arrow-right"></i></a>
      </div>
      <div class="banner-graphic">
        <div class="graphic-circle"></div>
        <img src="/dessertslover/static/images/rosmalai.jpeg" alt="Traditional Sweets" class="floating-img">
      </div>
    </div>
  </section>

  <section id="bannerProducts">
    <div class="bannerContainer">
      <div class="bannerItem">

        <?php if (count($latest_products) > 0): ?>
          <?php foreach ($latest_products as $prod): ?>
            <?php
            $p_img = !empty($prod['image']) ? "/dessertslover/static/uploads/products/" . $prod['image'] : "/dessertslover/static/images/LoginPageBg.png";
            ?>
            <div class="itemBox">
              <img src="<?= $p_img ?>" alt="<?= htmlspecialchars($prod['name']) ?>">
              <div class="itemContent">
                <h3><?= htmlspecialchars($prod['name']) ?></h3>
                <div class="pricing">
                  <h6>৳<?= $prod['price'] ?> /<span><?= $prod['unit'] ?></span></h6>
                  <a href="/dessertslover/templates/productdetails.php?id=<?= $prod['id'] ?>" class="btn">কিনুন</a>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        <?php else: ?>
          <p style="text-align:center; width:100%;">এখনও কোনো পণ্য যোগ করা হয়নি।</p>
        <?php endif; ?>

      </div>

      <div class="review">
        <h2>মিষ্টি কথা</h2>

        <swiper-container class="reviewSwiper" slides-per-view="3" space-between="20" free-mode="true" pagination="true"
          pagination-clickable="true">

          <?php if (count($reviews) > 0): ?>
            <?php foreach ($reviews as $rev): ?>
              <?php
              $u_img = !empty($rev['profile_pic'])
                ? "/dessertslover/static/uploads/users/" . $rev['profile_pic']
                : "/dessertslover/static/images/foodReveiw.jpg";
              ?>
              <swiper-slide>
                <div class="reviewBox">
                  <div class="reviewTop">
                    <div class="authorImg">
                      <img src="<?= $u_img ?>" alt="User">
                    </div>
                    <div class="rating">
                      <?php for ($i = 0; $i < 5; $i++): ?>
                        <?php if ($i < $rev['rating']): ?>
                          <i class="fa-solid fa-star"></i>
                        <?php else: ?>
                          <i class="fa-solid fa-star"></i>
                        <?php endif; ?>
                      <?php endfor; ?>
                    </div>
                  </div>
                  <div class="reviweContent">
                    <p title="<?= htmlspecialchars($rev['comment']) ?>">
                      <?= limitText(htmlspecialchars($rev['comment']), 60) ?>
                    </p>
                    <h4>- <?= htmlspecialchars($rev['fullname']) ?>.</h4>
                  </div>
                </div>
              </swiper-slide>
            <?php endforeach; ?>
          <?php else: ?>
            <p style="text-align:center;">No reviews yet.</p>
          <?php endif; ?>

        </swiper-container>
      </div>
    </div>
  </section>

  <section id="bestSellers">
    <div class="sectionTitle">
      <h1>সেরা বিক্রেতা</h1>
    </div>

    <div class="featureStore">
      <swiper-container class="bestSellerSwiper" pagination="true" pagination-clickable="true" slides-per-view="4"
        centered-slides="true" space-between="30" grab-cursor="true" loop="true">

        <?php if (count($stores) > 0): ?>
          <?php foreach ($stores as $store): ?>
            <?php
            $s_img = !empty($store['shop_image'])
              ? "/dessertslover/static/uploads/" . $store['shop_image']
              : "/dessertslover/static/images/sellerbannerimg.jpg";
            ?>
            <swiper-slide>
              <div class="sellersBox">
                <div class="featureImg">
                  <img src="<?= $s_img ?>" alt="<?= htmlspecialchars($store['shop_name']) ?>">
                </div>
                <div class="storeName">
                  <h3><?= htmlspecialchars($store['shop_name']) ?></h3>
                  <div class="rating">
                    <i class="fa-solid fa-star"></i>
                    <i class="fa-solid fa-star"></i>
                    <i class="fa-solid fa-star"></i>
                    <i class="fa-solid fa-star"></i>
                    <i class="fa-solid fa-star"></i>
                  </div>
                </div>
                <div class="storeInfo">
                  <p><?= limitText(htmlspecialchars($store['business_address']), 15) ?></p>
                  <a href="/dessertslover/templates/store_page.php?id=<?= $store['id'] ?>" class="btn">View Store</a>
                </div>
              </div>
            </swiper-slide>
          <?php endforeach; ?>
        <?php else: ?>
          <p style="text-align:center;">No stores available yet.</p>
        <?php endif; ?>

      </swiper-container>
    </div>
  </section>

  <section id="exploreProducts" class="explore-products-section">
    <div class="sectionTitle text-center">
      <h1>আমাদের সকল পণ্য</h1>
      <p class="explore-subtitle">প্রতিবার রিফ্রেশে নতুন কিছু আবিষ্কার করুন!</p>
    </div>

    <div class="products-grid">
      <?php if (count($random_products) > 0): ?>
        <?php foreach ($random_products as $prod): ?>
          <?php
          $p_img = !empty($prod['image']) ? "/dessertslover/static/uploads/products/" . $prod['image'] : "/dessertslover/static/images/doicira.jpeg";
          ?>
          <div class="itemBox">
            <img src="<?= $p_img ?>" alt="<?= htmlspecialchars($prod['name']) ?>">
            <div class="itemContent">
              <h3><?= htmlspecialchars($prod['name']) ?></h3>
              <p class="store-info-small"><i class="fa-solid fa-store"></i> <?= htmlspecialchars($prod['shop_name']) ?>
                (<?= htmlspecialchars($prod['seller_district']) ?>)</p>

              <div class="pricing">
                <h6>৳<?= $prod['price'] ?> /<span><?= $prod['unit'] ?></span></h6>
                <a href="/dessertslover/templates/productdetails.php?id=<?= $prod['id'] ?>" class="btn">কিনুন</a>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      <?php else: ?>
        <div class="no-data-found" style="grid-column: 1 / -1;">
          <p>কোনো পণ্য পাওয়া যায়নি।</p>
        </div>
      <?php endif; ?>
    </div>
  </section>

</body>

<?php include '../templates/footer.php'; ?>