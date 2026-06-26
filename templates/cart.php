<?php
session_start();
require_once __DIR__ . '/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: /dessertslover/templates/userValid/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Handle Quantity Update & Item Removal
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_cart'])) {
        $cart_id = $_POST['cart_id'];
        $qty = (int) $_POST['quantity'];

        if ($qty <= 0) {
            $conn->prepare("DELETE FROM cart WHERE id = ?")->execute([$cart_id]);
        } else {
            $conn->prepare("UPDATE cart SET quantity = ? WHERE id = ?")->execute([$qty, $cart_id]);
        }
        header("Location: cart.php");
        exit();
    }

    if (isset($_POST['remove_item'])) {
        $cart_id = $_POST['cart_id'];
        $conn->prepare("DELETE FROM cart WHERE id = ?")->execute([$cart_id]);
        header("Location: cart.php");
        exit();
    }
}

// Fetch Cart Items
$stmt = $conn->prepare("
    SELECT c.id as cart_id, c.quantity, p.id as product_id, p.name, p.price, p.image, p.unit, p.delivery_charge, s.shop_name 
    FROM cart c 
    JOIN products p ON c.product_id = p.id 
    JOIN sellers s ON p.seller_id = s.id 
    WHERE c.user_id = :uid
");
$stmt->execute([':uid' => $user_id]);
$cart_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

$subtotal = 0;
$total_delivery = 0;

foreach ($cart_items as $item) {
    $subtotal += ($item['price'] * $item['quantity']);
    // Assume delivery charge is flat per product type, regardless of quantity
    $total_delivery += $item['delivery_charge'];
}
$grand_total = $subtotal + $total_delivery;

include '../templates/base.php';
?>

<section class="cart-section">
    <div class="cart-container">
        <h2 class="page-title">আপনার কার্ট</h2>
        <div class="cart-layout">

            <div class="cart-items-area">
                <?php if (count($cart_items) > 0): ?>
                    <?php foreach ($cart_items as $item): ?>
                        <div class="cart-item-card">
                            <img src="/dessertslover/static/uploads/products/<?= htmlspecialchars($item['image']) ?>"
                                alt="<?= htmlspecialchars($item['name']) ?>" class="cart-item-img">
                            <div class="cart-item-details">
                                <h3><?= htmlspecialchars($item['name']) ?></h3>
                                <p><?= htmlspecialchars($item['shop_name']) ?></p>
                                <span class="unit-price">৳<?= $item['price'] ?> / <?= $item['unit'] ?></span>
                                <span class="delivery-charge-small">ডেলিভারি: ৳<?= $item['delivery_charge'] ?></span>
                            </div>

                            <form method="POST" class="cart-qty-control-form">
                                <input type="hidden" name="cart_id" value="<?= $item['cart_id'] ?>">
                                <input type="hidden" name="update_cart" value="1">
                                <div class="cart-qty-control">
                                    <button type="button" class="qty-btn minus-btn"><i class="fa-solid fa-minus"></i></button>
                                    <input type="text" name="quantity" class="qty-input" value="<?= $item['quantity'] ?>"
                                        readonly>
                                    <button type="button" class="qty-btn plus-btn"><i class="fa-solid fa-plus"></i></button>
                                </div>
                            </form>

                            <div class="cart-item-total">৳<?= $item['price'] * $item['quantity'] ?></div>

                            <form method="POST">
                                <input type="hidden" name="cart_id" value="<?= $item['cart_id'] ?>">
                                <button type="submit" name="remove_item" class="cart-remove-btn" title="মুছে ফেলুন"><i
                                        class="fa-solid fa-trash"></i></button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="no-data-found">
                        <h3>আপনার কার্ট খালি!</h3>
                        <a href="/dessertslover/templates/index.php" class="btn">কেনাকাটা করুন</a>
                    </div>
                <?php endif; ?>
            </div>

            <?php if (count($cart_items) > 0): ?>
                <div class="cart-summary-area">
                    <h3>অর্ডার সামারি</h3>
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
                        <span>৳<?= $grand_total ?></span>
                    </div>
                    <?php
                    $_SESSION['checkout_subtotal'] = $subtotal;
                    $_SESSION['checkout_delivery'] = $total_delivery;
                    $_SESSION['checkout_total'] = $grand_total;
                    ?>
                    <a href="/dessertslover/templates/checkout.php" class="btn proceed-btn">চেকআউট করুন</a>
                </div>
            <?php endif; ?>

        </div>
    </div>
</section>

<?php include '../templates/footer.php'; ?>