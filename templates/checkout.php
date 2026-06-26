<?php
session_start();
require_once __DIR__ . '/database.php';


if (!isset($_SESSION['user_id'])) {
    header("Location: /dessertslover/templates/userValid/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$error = "";
$success = false;

// 1. Fetch User Info
$stmt_u = $conn->prepare("SELECT fullname, address FROM users WHERE id = ?");
$stmt_u->execute([$user_id]);
$user_info = $stmt_u->fetch(PDO::FETCH_ASSOC);

// 2. Fetch Cart Items & Seller Mobile Numbers
$stmt_c = $conn->prepare("
    SELECT c.id as cart_id, c.quantity, p.id as product_id, p.name, p.price, p.delivery_charge, p.seller_id, s.mobile as seller_mobile, s.shop_name 
    FROM cart c 
    JOIN products p ON c.product_id = p.id 
    JOIN sellers s ON p.seller_id = s.id 
    WHERE c.user_id = ?
");
$stmt_c->execute([$user_id]);
$cart_items = $stmt_c->fetchAll(PDO::FETCH_ASSOC);

if (count($cart_items) === 0 && !isset($_POST['place_order'])) {
    header("Location: cart.php");
    exit();
}

// Extract Unique Merchants for Payment Instructions
$unique_merchants = [];
foreach ($cart_items as $item) {
    $unique_merchants[$item['seller_id']] = [
        'shop_name' => $item['shop_name'],
        'mobile' => $item['seller_mobile']
    ];
}

$subtotal = isset($_SESSION['checkout_subtotal']) ? $_SESSION['checkout_subtotal'] : 0;
$total_delivery = isset($_SESSION['checkout_delivery']) ? $_SESSION['checkout_delivery'] : 0;
$grand_total = isset($_SESSION['checkout_total']) ? $_SESSION['checkout_total'] : 0;

// 3. Handle Order Submission
if (isset($_POST['place_order'])) {
    $name = trim($_POST['fullname']);
    $phone = trim($_POST['contact_number']);
    $division = trim($_POST['division']);
    $district = trim($_POST['district']);
    $address = trim($_POST['detailed_address']);
    $pay_method = $_POST['payment_method'];
    $provider = $_POST['banking_provider'];
    $sender = trim($_POST['sender_number']);
    $trx = trim($_POST['trx_id']);

    // Server-side Regex Validation
    if (!preg_match('/^01[3-9]\d{8}$/', $phone) || !preg_match('/^01[3-9]\d{8}$/', $sender)) {
        $error = "অবশ্যই ১১ ডিজিটের সঠিক বাংলাদেশি মোবাইল নম্বর দিতে হবে।";
    } elseif (!preg_match('/^[A-Za-z0-9]{10}$/', $trx)) {
        $error = "TrxID অবশ্যই ঠিক ১০ ডিজিট/অক্ষরের হতে হবে।";
    } elseif (empty($division) || empty($district) || empty($address) || empty($provider)) {
        $error = "দয়া করে সমস্ত প্রয়োজনীয় ঘর পূরণ করুন।";
    } else {
        try {
            $conn->beginTransaction();

            // Group cart items by seller_id (Multivendor logic)
            $orders_by_seller = [];
            foreach ($cart_items as $item) {
                $sid = $item['seller_id'];
                if (!isset($orders_by_seller[$sid])) {
                    $orders_by_seller[$sid] = ['items' => [], 'subtotal' => 0, 'delivery' => 0];
                }
                $orders_by_seller[$sid]['items'][] = $item;
                $orders_by_seller[$sid]['subtotal'] += ($item['price'] * $item['quantity']);
                $orders_by_seller[$sid]['delivery'] += $item['delivery_charge'];
            }

            foreach ($orders_by_seller as $sid => $order_data) {
                $order_sub = $order_data['subtotal'];
                $order_del = $order_data['delivery'];
                $order_grand = $order_sub + $order_del;
                $platform_fee = $order_sub * 0.10; // 10% Platform Revenue (deducted later)
                $order_number = "ORD-" . strtoupper(uniqid());

                $stmt_o = $conn->prepare("INSERT INTO orders (order_number, user_id, seller_id, customer_name, contact_number, division, district, detailed_address, product_subtotal, delivery_charge, grand_total, platform_fee, payment_method, banking_provider, sender_number, trx_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt_o->execute([$order_number, $user_id, $sid, $name, $phone, $division, $district, $address, $order_sub, $order_del, $order_grand, $platform_fee, $pay_method, $provider, $sender, $trx]);

                $new_order_id = $conn->lastInsertId();

                foreach ($order_data['items'] as $it) {
                    $conn->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)")->execute([$new_order_id, $it['product_id'], $it['quantity'], $it['price']]);
                }

                // Notify Seller
                $conn->prepare("INSERT INTO notifications (user_id, role, title, message) VALUES (?, 'seller', ?, ?)")->execute([$sid, "নতুন অর্ডার!", "আপনার একটি নতুন অর্ডার এসেছে: $order_number"]);
            }

            // Clear Cart & Notify Buyer
            $conn->prepare("DELETE FROM cart WHERE user_id = ?")->execute([$user_id]);
            $conn->prepare("INSERT INTO notifications (user_id, role, title, message) VALUES (?, 'buyer', ?, ?)")->execute([$user_id, "অর্ডার সফল", "আপনার অর্ডার সফলভাবে গ্রহণ করা হয়েছে!"]);

            $conn->commit();
            $success = true;

        } catch (PDOException $e) {
            $conn->rollBack();
            $error = "ত্রুটি: " . $e->getMessage();
        }
    }
}
include '../templates/base.php';
?>

<section class="checkout-section">
    <div class="checkout-container">

        <?php if ($success): ?>
            <div class="order-success-msg" style="display:block;">
                <i class="fa-solid fa-circle-check"></i>
                <h4>অর্ডার সফল হয়েছে!</h4>
                <p>আপনার অর্ডারটি সফলভাবে সম্পন্ন হয়েছে। বিলিং এবং কনফার্মেশনের জন্য বিক্রেতা খুব শিগগিরই আপনাকে কল করবেন।
                </p>
                <p>কয়েক সেকেন্ডের মধ্যে আপনাকে হোম পেজে নিয়ে যাওয়া হবে...</p>
                <script>setTimeout(function () { window.location.href = '/dessertslover/templates/index.php'; }, 4000);</script>
            </div>
        <?php else: ?>

            <h2 class="page-title">পেমেন্ট এবং চেকআউট</h2>

            <?php if ($error): ?>
                <div class="premium-error-msg" id="autoHideError">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                    <span><?= $error ?></span>
                    <button type="button" class="close-error-btn" onclick="document.getElementById('autoHideError').style.display='none'">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>
                
                <script>
                    setTimeout(function() {
                        var errorMsg = document.getElementById('autoHideError');
                        if (errorMsg) {
                            errorMsg.style.opacity = '0';
                            setTimeout(() => errorMsg.style.display = 'none', 500);
                        }
                    }, 5000);
                </script>
            <?php endif; ?>

            <form method="POST" id="checkoutForm">
                <div class="checkout-layout">
                    <div class="checkout-form-area">

                        <div class="perishable-notice">
                            <i class="fa-solid fa-circle-exclamation"></i>
                            <p><strong>সতর্কতা:</strong> মিষ্টি একটি পচনশীল (Soft) খাবার। অর্ডার "Shipped" বা পাঠানো হয়ে
                                গেলে তা আর বাতিল বা রিফান্ডযোগ্য নয়।</p>
                        </div>

                        <div class="checkout-box">
                            <h3><i class="fa-solid fa-map-location-dot"></i> ডেলিভারি ঠিকানা</h3>
                            <div class="checkout-form">
                                <div class="form-group-row">
                                    <div class="form-group half-width">
                                        <label>সম্পূর্ণ নাম <span class="required">*</span></label>
                                        <input type="text" name="fullname"
                                            value="<?= htmlspecialchars(isset($user_info['fullname']) ? $user_info['fullname'] : '') ?>" required>
                                    </div>
                                    <div class="form-group half-width">
                                        <label>মোবাইল নম্বর <span class="required">*</span></label>
                                        <input type="text" name="contact_number"
                                           value="<?= htmlspecialchars(isset($user_info['mobile']) ? $user_info['mobile'] : '') ?>"
                                            placeholder="01XXXXXXXXX" required>
                                    </div>
                                </div>

                                <div class="form-group-row">
                                    <div class="form-group half-width">
                                        <label>বিভাগ <span class="required">*</span></label>
                                        <select id="checkoutDivision" name="division" required>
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
                                        <select id="checkoutDistrict" name="district" required disabled>
                                            <option value="">প্রথমে বিভাগ নির্বাচন করুন</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label>বিস্তারিত ঠিকানা <span class="required">*</span></label>
                                    <textarea name="detailed_address" rows="2" placeholder="বাড়ি নং, রাস্তা, এলাকা" required><?= htmlspecialchars(isset($user_info['address']) ? $user_info['address'] : '') ?></textarea>
                                </div>
                            </div>
                        </div>

                        <div class="checkout-box payment-box">
                            <h3><i class="fa-solid fa-wallet"></i> পেমেন্ট পদ্ধতি নির্বাচন করুন</h3>

                            <div class="payment-options">
                                <label class="payment-method-label">
                                    <input type="radio" name="payment_method" value="cod" class="pay-radio" id="payCOD"
                                        checked>
                                    <span class="pay-custom-box">
                                        <i class="fa-solid fa-money-bill-wave"></i> ক্যাশ অন ডেলিভারি (শুধুমাত্র ডেলিভারি
                                        চার্জ অগ্রিম প্রযোজ্য)
                                    </span>
                                </label>
                                <label class="payment-method-label">
                                    <input type="radio" name="payment_method" value="online" class="pay-radio"
                                        id="payOnline">
                                    <span class="pay-custom-box">
                                        <i class="fa-solid fa-mobile-screen"></i> সম্পূর্ণ অনলাইন পেমেন্ট
                                    </span>
                                </label>
                            </div>

                            <div id="mobileBankingDetails" class="mobile-banking-form" style="display: block;">
                                <p class="payment-instruction">
                                    <span id="paymentMsgCOD">প্রতারণা এড়াতে ক্যাশ অন ডেলিভারির জন্য আমাদের মার্চেন্ট নম্বরে
                                        <strong>শুধুমাত্র ডেলিভারি চার্জ (৳<?= $total_delivery ?>)</strong> পেমেন্ট
                                        করুন।</span>
                                    <span id="paymentMsgOnline" style="display:none;">আমাদের মার্চেন্ট নম্বরে সর্বমোট
                                        <strong>৳<?= $grand_total ?></strong> পেমেন্ট করুন।</span>
                                    <br><br>
                                    <span><strong>মার্চেন্ট নম্বরসমূহ (পেমেন্ট সেন্ড মানি/ক্যাশ ইন
                                            করুন):</strong></span><br>
                                    <?php foreach ($unique_merchants as $merchant): ?>
                                        <span style="display: inline-block; margin-top: 5px;">
                                            <i class="fa-solid fa-store" style="color: var(--theme-color);"></i>
                                            <?= htmlspecialchars($merchant['shop_name']) ?>:
                                            <strong><?= htmlspecialchars($merchant['mobile']) ?></strong>
                                        </span><br>
                                    <?php endforeach; ?>
                                </p>

                                <div class="form-group" style="margin-bottom: 15px;">
                                    <label>পেমেন্ট মাধ্যম নির্বাচন করুন <span class="required">*</span></label>
                                    <select name="banking_provider" required>
                                        <option value="">মাধ্যম নির্বাচন করুন</option>
                                        <option value="bkash">বিকাশ (bKash)</option>
                                        <option value="nagad">নগদ (Nagad)</option>
                                    </select>
                                </div>

                                <div class="form-group-row">
                                    <div class="form-group half-width">
                                        <label>যে নম্বর থেকে টাকা পাঠিয়েছেন <span class="required">*</span></label>
                                        <input type="text" name="sender_number" id="senderNum" placeholder="01XXXXXXXXX"
                                            required>
                                    </div>
                                    <div class="form-group half-width">
                                        <label>ট্রানজেকশন আইডি (TrxID) <span class="required">*</span></label>
                                        <input type="text" name="trx_id" id="trxId" placeholder="10 Digit TrxID" required>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="cart-summary-area">
                        <h3>আপনার অর্ডার</h3>
                        <div class="summary-item-list">
                            <?php foreach ($cart_items as $c): ?>
                                <div class="summary-row text-small">
                                    <span><?= $c['quantity'] ?>x <?= htmlspecialchars($c['name']) ?></span>
                                    <span>৳<?= $c['price'] * $c['quantity'] ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <hr class="summary-divider">
                        <div class="summary-row">
                            <span>সাবটোটাল</span>
                            <span>৳<?= $subtotal ?></span>
                        </div>
                        <div class="summary-row">
                            <span>ডেলিভারি ফি</span>
                            <span>৳<?= $total_delivery ?></span>
                        </div>
                        <hr class="summary-divider">
                        <div class="summary-row total-row">
                            <span>সর্বমোট</span>
                            <span class="theme-text">৳<?= $grand_total ?></span>
                        </div>

                        <button type="submit" name="place_order" class="btn proceed-btn confirm-btn"
                            onclick="return validateCheckout()">অর্ডার কনফার্ম করুন</button>
                    </div>
                </div>
            </form>
        <?php endif; ?>
    </div>
</section>
<?php include '../templates/footer.php'; ?>