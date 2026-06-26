<?php
session_start();

require '../../templates/database.php';


if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$message = "";
$error = "";


if (isset($_POST['submit_shop'])) {
    $user_id = $_SESSION['user_id'];

    $shop_name = trim($_POST['shopName']);
    $first_name = trim($_POST['ownerFirstName']);
    $last_name = trim($_POST['ownerLastName']);
    $email = trim($_POST['businessEmail']);
    $division = trim($_POST['division']);
    $district = trim($_POST['district']);
    $mobile = trim($_POST['mobile']);
    $address = trim($_POST['address']);
    $trade_license = trim($_POST['tradeLicense']);


    $target_dir = "../../static/uploads/";

    if (!file_exists($target_dir)) {
        mkdir($target_dir, 0777, true);
    }

    $file_name = time() . "_" . basename($_FILES["shopImage"]["name"]);
    $target_file = $target_dir . $file_name;


    if (empty($shop_name) || empty($mobile) || empty($email) || empty($trade_license) || empty($division) || empty($district)) {
        $error = "Please fill all required fields.";
    } else {

        if (move_uploaded_file($_FILES["shopImage"]["tmp_name"], $target_file)) {
            try {

                $check = $conn->prepare("SELECT * FROM sellers WHERE user_id = :uid");
                $check->execute([':uid' => $user_id]);

                if ($check->rowCount() > 0) {
                    $error = "You have already submitted an application.";
                } else {

                    $sql = "INSERT INTO sellers (user_id, shop_name, owner_firstname, owner_lastname, business_email, mobile, division, district, business_address, trade_license, shop_image, status) 
                            VALUES (:uid, :shop, :fname, :lname, :email, :mobile, :div, :dist, :addr, :t_license, :img, 'pending')";

                    $stmt = $conn->prepare($sql);
                    $stmt->execute([
                        ':uid' => $user_id,
                        ':shop' => $shop_name,
                        ':fname' => $first_name,
                        ':lname' => $last_name,
                        ':email' => $email,
                        ':div' => $division,
                        ':dist' => $district,
                        ':mobile' => $mobile,
                        ':addr' => $address,
                        ':t_license' => $trade_license,
                        ':img' => $file_name
                    ]);

                    $message = "Application submitted successfully! Admin will review it soon.";
                }
            } catch (PDOException $e) {
                $error = "Database Error: " . $e->getMessage();
            }
        } else {
            $error = "Error uploading the image. Please try again.";
        }
    }
}
?>

<?php include '../../templates/base.php'; ?>

<section id="sellerpagehome">
    <div class="sellerpagehomeContainer">
        <div class="sellerpagehomeimg">
            <img src="/dessertslover/static/images/sellerpagebg.png" alt="Seller Page Home Image">
        </div>
        <div class="banner">
            <div class="bannerleft">
                <h1>সহযোগী হোন?</h1>
            </div>
            <div class="bannerright">
                <img src="/dessertslover/static/images/sellerbannerimg.jpg" alt="">
            </div>
        </div>
    </div>
</section>

<section id="sellerregform">
    <div class="sellerformcontainer">
        <div class="heading">
            <h3>উদ্দীপ্ত? আমাদের সহযোগী হয়ে আপনার আয় বাড়াতে নিচের ফর্ম পূরণ করুন!</h3>

            <?php if ($message): ?>
                <div class="alert alert-success" style="color: green; font-weight: bold;"><?= $message ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-danger" style="color: red; font-weight: bold;"><?= $error ?></div>
            <?php endif; ?>
            <p>আমরা জীবনের সেরা জিনিসগুলো চাই, যেমন আমাদের গ্রাহকদের সেরা খাবার পরিবেশন করা এবং শপিং অভিজ্ঞতা উন্নত করা।
                ডেজার্টলাভার দ্রুত বর্ধনশীল একটি প্রতিষ্ঠান...</p>
            <p>টেলসের মাধ্যমে সাইন আপ করতে: <span>+8809677161161</span></p>
            <p>নিজে সাইন আপ করতে, নিচের ফর্মটি পূরণ করুন:</p>
        </div>

        <div class="sellerForm">
            <form action="storereg.php" method="POST" enctype="multipart/form-data" class="seller-form-control">

                <div class="form-group">
                    <label for="shopName">আউটলেটের নাম<span class="required">*</span></label>
                    <input type="text" id="shopName" name="shopName" placeholder="Enter your outlet name" required>
                </div>

                <div class="form-group">
                    <div class="firstField">
                        <label for="ownerFirstName">প্রথম নাম<span class="required">*</span></label>
                        <input type="text" id="ownerFirstName" name="ownerFirstName" placeholder="আপনার প্রথম নাম লিখুন"
                            required>
                    </div>
                    <div class="secondField">
                        <label for="ownerLastName">শেষ নাম<span class="required">*</span></label>
                        <input type="text" id="ownerLastName" name="ownerLastName" placeholder="আপনার শেষ নাম লিখুন"
                            required>
                    </div>
                </div>

                <div class="form-group">
                    <div class="firstField">
                        <label for="businessEmail">ইমেইল ঠিকানা<span class="required">*</span></label>
                        <input type="email" id="businessEmail" name="businessEmail"
                            placeholder="Enter your email address" required>
                    </div>
                    <div class="secondField">
                        <label for="mobile">মোবাইল নম্বর<span class="required">*</span></label>
                        <input type="text" id="mobile" name="mobile" placeholder="Enter your mobile number" required>
                    </div>
                </div>



                <div class="form-group">
                    <div class="firstField">
                        <label>বিভাগ<span class="required">*</span></label>
                        <select id="sellerDivision" name="division" required class="seller-select">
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
                    <div class="secondField">
                        <label>জেলা<span class="required">*</span></label>
                        <select id="sellerDistrict" name="district" required disabled class="seller-select">
                            <option value="">প্রথমে বিভাগ নির্বাচন করুন</option>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <div class="firstField">
                        <label for="address">বিস্তারিত ব্যবসায়ের ঠিকানা<span class="required">*</span></label>
                        <input type="text" id="address" name="address" placeholder="রোড নং, এলাকা..." required>
                    </div>
                    <div class="secondField">
                        <label for="shopImage">আউটলেটের ছবি<span class="required">*</span></label>
                        <input type="file" id="shopImage" name="shopImage" required>
                    </div>

                    <div class="form-group">
                        <label for="tradeLicense">ট্রেড লাইসেন্স নম্বর (সর্বোচ্চ ১০ ডিজিট)<span
                                class="required">*</span></label>
                        <input type="text" id="tradeLicense" name="tradeLicense" placeholder="e.g. 0123456789"
                            maxlength="10" pattern="\d{1,10}" title="Must be up to 10 digits" required>
                    </div>
                </div>

                <input type="submit" name="submit_shop" value="অনুরোধ জমা দিন" class="btn">
            </form>
        </div>
    </div>
</section>

<section id="sellerpagehomeHowitWorks">
    <div class="sellerpagehomeContainer">
        <div class="sellerpagehomeimg">
            <img src="/dessertslover/static/images/sellerpagebg.png" alt="Seller Page Home Image">
        </div>
        <div class="howworks">
            <h1>How it Works</h1>
            <div class="worksteps">
                <div class="stepsbox">
                    <div class="stepicon">
                        <i class="fa-solid fa-mobile"></i>
                    </div>
                    <p>The customer chooses a nearby restaurant or shop and inputs a delivery address via the website.
                    </p>
                </div>
                <div class="stepsbox">
                    <div class="stepicon">
                        <i class="fa-solid fa-gift"></i>
                    </div>
                    <p>The restaurant or store uses the tablet that dessertlover provides to take orders...</p>
                </div>
                <div class="stepsbox">
                    <div class="stepicon">
                        <i class="fa-solid fa-person-biking"></i>
                    </div>
                    <p>Within 30 minutes of the order being placed, our rider shows up on time...</p>
                </div>
                <div class="stepsbox">
                    <div class="stepicon">
                        <i class="fa-regular fa-handshake"></i>
                    </div>
                    <p>Each month, DessertLover sends you money earned from your orders...</p>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include '../../templates/footer.php'; ?>