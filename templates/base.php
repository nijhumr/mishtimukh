<?php
if (session_status() === PHP_SESSION_NONE) {
  session_start();
}
require_once __DIR__ . '/database.php';

$user_location = "রোড নং ৭১, ঢাকা, বাংলাদেশ";

if (isset($_SESSION['email'])) {
  try {
    $stmt_loc = $conn->prepare("SELECT address FROM users WHERE email = :email");
    $stmt_loc->execute([':email' => $_SESSION['email']]);
    $loc_row = $stmt_loc->fetch(PDO::FETCH_ASSOC);

    if (!empty($loc_row['address'])) {
      $user_location = htmlspecialchars($loc_row['address']);
    }
  } catch (PDOException $e) {

  }

  $cart_count = 0;
  $wishlist_count = 0; // NEW: Wishlist Count Variable
  if (isset($_SESSION['user_id'])) {
    try {
      // Fetch Cart Count
      $stmt_cart = $conn->prepare("SELECT SUM(quantity) FROM cart WHERE user_id = :uid");
      $stmt_cart->execute([':uid' => $_SESSION['user_id']]);
      $cart_count = $stmt_cart->fetchColumn() ?: 0;

      // NEW: Fetch Wishlist Count
      $stmt_wish = $conn->prepare("SELECT COUNT(*) FROM wishlist WHERE user_id = :uid");
      $stmt_wish->execute([':uid' => $_SESSION['user_id']]);
      $wishlist_count = $stmt_wish->fetchColumn() ?: 0;
    } catch (PDOException $e) {
    }
  }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <link rel="shortcut icon" href="/dessertslover/static/images/Banglalogoc.png" type="img/png" />
  <title>মিষ্টি মুখ</title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css"
    integrity="sha512-Evv84Mr4kqVGRNSgIGL/F/aIDqQb7xQ2vcrdIwxfjThSH8CSR7PBEakCr51Ck+w+/U6swU2Im1vVX0SVk9ABhg=="
    crossorigin="anonymous" referrerpolicy="no-referrer" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
    integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">

  <link rel="stylesheet" href="/dessertslover/static/css/style.css">
</head>

<body>
  <header id="navBar">
    <nav class="navbar navbar-expand-lg navbar-light">
      <div class="container-fluid">
        <a class="navbar-brand" href="/dessertslover/templates/index.php">
          <img src="/dessertslover/static/images/Banglalogoc.png" alt="">মিষ্টি মুখ
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarSupportedContent"
          aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="Toggle navigation">
          <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse navFormSearch" id="navbarSupportedContent">

          <div class="location">
            <i class="fa-solid fa-location-dot"></i>
            <span><?= $user_location ?></span>
          </div>

          <div class="d-flex userpart ms-auto me-2 align-items-center">

            <?php
            $current_page = basename($_SERVER['PHP_SELF']);
            ?>

            <?php if (isset($_SESSION['email'])): ?>

              <?php if ($_SESSION['role'] !== 'admin'): ?>
                <a href="/dessertslover/templates/user_story_form.php" class="navbtn me-3" title="আপনার গল্প শেয়ার করুন">
                  <i class="fa-solid fa-pen-to-square"></i> গল্প লিখুন
                </a>
                <a href="/dessertslover/templates/cart.php" class="navbtn me-3 cart-icon-wrapper" title="আপনার কার্ট">
                  <i class="fa-solid fa-cart-shopping"></i>
                  <?php if ($cart_count > 0): ?>
                    <span class="cart-badge"><?= $cart_count ?></span>
                  <?php endif; ?>
                </a>
                <a href="/dessertslover/templates/userValid/userprofile.php" class="navbtn me-3 cart-icon-wrapper"
                  title="আপনার উইশলিস্ট">
                  <i class="fa-solid fa-heart"></i>
                  <?php if ($wishlist_count > 0): ?>
                    <span class="cart-badge"><?= $wishlist_count ?></span>
                  <?php endif; ?>
                </a>
              <?php endif; ?>

              <div class="dropdown">
                <a class="nav-link navbtn dropdown-toggle" href="#" id="navbarDropdown" role="button"
                  data-bs-toggle="dropdown" aria-expanded="false">
                  <i class="fa-solid fa-user"></i>
                  <span><?= htmlspecialchars(isset($_SESSION['username']) ? $_SESSION['username'] : 'User') ?></span>
                </a>

                <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="navbarDropdown">
                  <?php if ($_SESSION['role'] === 'admin'): ?>
                    <li><a class="dropdown-item" href="/dessertslover/templates/admin.php">অ্যাডমিন ড্যাশবোর্ড</a></li>
                  <?php elseif ($_SESSION['role'] === 'seller'): ?>
                    <li><a class="dropdown-item" href="/dessertslover/templates/userValid/sellerprofile.php">বিক্রেতা
                        ড্যাশবোর্ড</a></li>
                    <li><a class="dropdown-item" href="/dessertslover/templates/userValid/userprofile.php">আমার প্রোফাইল</a>
                    </li>
                  <?php else: ?>
                    <li><a class="dropdown-item" href="/dessertslover/templates/userValid/userprofile.php">প্রোফাইল</a></li>
                    <li><a class="dropdown-item" href="/dessertslover/templates/userValid/storereg.php">বিক্রেতা হতে
                        চান?</a></li>
                  <?php endif; ?>

                  <li>
                    <hr class="dropdown-divider">
                  </li>
                  <li><a class="dropdown-item" href="/dessertslover/templates/logout.php">সাইন আউট</a></li>
                </ul>
              </div>

            <?php else: ?>
              <?php if ($current_page != 'login.php' && $current_page != 'register.php'): ?>
                <a href="/dessertslover/templates/userValid/login.php" class="navbtn">লগইন</a>
                <a href="/dessertslover/templates/userValid/register.php" class="navbtn active ms-2">ফ্রি ডেলিভারির জন্য
                  সাইন আপ করুন</a>
              <?php endif; ?>
            <?php endif; ?>

          </div>
        </div>
      </div>
    </nav>
  </header>