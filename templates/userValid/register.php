<?php
session_start();
require '../database.php'; 

require '../../PHPMailer/PHPMailer/src/Exception.php';
require '../../PHPMailer/PHPMailer/src/PHPMailer.php';
require '../../PHPMailer/PHPMailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

if (isset($_POST['submit'])) {
    $fullname = trim($_POST['name']);
    $email = trim($_POST['email']);
    $mypassword = $_POST['password'];
    $confirmPassword = $_POST['confirm_password'];
    $otp = sprintf("%06d", mt_rand(100000, 999999));


    $fullnamePattern = "/^[a-zA-Z0-9_\-\s]{2,30}$/";
    $emailPattern = "/^[a-zA-Z0-9._%+-]+@(?:gmail\.com|outlook\.com|yahoo\.com|icloud\.com|hotmail\.com|aol\.com)$/i";
    $passwordPattern = "/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]{8,}$/";


    if (empty($fullname) || empty($email) || empty($mypassword) || empty($confirmPassword)) {
        $error = "All fields are required.";
    } elseif (!preg_match($fullnamePattern, $fullname)) {
        $error = "Full Name must be 2-30 characters and can include letters, numbers, underscores, and spaces.";
    } elseif (!preg_match($emailPattern, $email)) {
        $error = "Invalid email address format.";
    } elseif (!preg_match($passwordPattern, $mypassword)) {
        $error = "Password must be at least 8 characters, with uppercase, lowercase, number, and special character.";
    } elseif ($mypassword !== $confirmPassword) {
        $error = "Passwords do not match.";
    } else {
        try {
            $check = $conn->prepare("SELECT * FROM users WHERE email = :email");
            $check->execute(['email' => $email]);
            if ($check->rowCount() > 0) {
                $error = "Email is already registered.";
            } else {
                $insert = $conn->prepare("INSERT INTO users (fullname, email, mypassword, otp, is_verified) 
                        VALUES (:fullname, :email, :mypassword, :otp, FALSE)");
                $insert->execute([
                    'fullname' => $fullname,
                    'email' => $email,
                    'mypassword' => password_hash($mypassword, PASSWORD_DEFAULT),
                    'otp' => $otp
                ]);


                $mail = new PHPMailer(true);
                try {
                    $mail->isSMTP();
                    $mail->Host = 'smtp.gmail.com';
                    $mail->SMTPAuth = true;
                    $mail->Username = 'nijhum2001acharjee@gmail.com';
                    $mail->Password = 'zqzygqfvdosigidw';
                    $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
                    $mail->Port = 465;
                    $mail->setFrom('nijhum2001acharjee@gmail.com', 'Verification System');
                    $mail->addAddress($email, $fullname);

                    $mail->isHTML(true);
                    $mail->Subject = 'Your OTP';
                    $mail->Body = "Hello $fullname,<br>Your OTP for account verification is: <b>$otp</b><br>Please use this code to verify your account.";
                    $mail->AltBody = "Hello $fullname,\nYour OTP for account verification is: $otp\nPlease use this code to verify your account.";

                    $mail->send();
                    

                    $_SESSION['email'] = $email;
                    $_SESSION['otp'] = $otp;
                    

                    header("location: verify.php");
                    exit();

                } catch (Exception $e) {
                    $error = "Message could not be sent. Mailer Error: {$mail->ErrorInfo}";
                }
            }
        } catch (PDOException $e) {
            die("Database error: " . $e->getMessage());
        }
    }
}
?>

<?php include '../base.php'; ?>

<section id="loginpart">
    <div class="loginContainer">
        <div class="loginImage"><img src="/dessertslover/static/images/RegisterPageBg.jpg" alt=""></div>
        <div class="loginForm">
            <h2 class="registerH2">আপনার অ্যাকাউন্ট তৈরি করুন</h2>
            <?php if (isset($error)): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            <form action="register.php" method="post" class="formcontrol">
                <label for="">পূর্ণ নাম</label>
                <input type="text" name="name" value="<?= isset($fullname) ? htmlspecialchars($fullname) : '' ?>">
                <label for="">ইমেইল</label>
                <input type="email" name="email" value="<?= isset($email) ? htmlspecialchars($email) : '' ?>">
                <label for="">পাসওয়ার্ড</label>
                <input type="password" name="password">
                <label for="">পাসওয়ার্ড নিশ্চিত করুন</label>
                <input type="password" name="confirm_password">
                <input type="submit" name="submit" value="সাইন আপ">
            </form>
            <a href="../userValid/login.php" class="redirect">ইতিমধ্যে অ্যাকাউন্ট আছে? <span>সাইন ইন করুন</span></a>
        </div>
    </div>
</section>

<?php include '../footer.php'; ?>