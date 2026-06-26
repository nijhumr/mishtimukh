<?php
session_start();
require '../database.php'; 

if (!isset($_SESSION['email']) || !isset($_SESSION['otp'])) {
    header("location: register.php");
    exit();
}

$email = $_SESSION['email'];
$otp = $_SESSION['otp'];
$error = null;

if (isset($_POST['submit'])) {
    if (empty($_POST['otp'])) {
        $error = "Please enter the OTP";
    } else {
        $user_otp = $_POST['otp'];
        try {
            $check = $conn->prepare("SELECT * FROM users WHERE email = :email AND otp = :otp");
            $check->execute([':email' => $email, ':otp' => $user_otp]);

            if ($check->rowCount() > 0) {
                $update = $conn->prepare("UPDATE users SET is_verified = TRUE, otp = NULL WHERE email = :email");
                $update->execute([':email' => $email]);
                
                $user_data = $check->fetch(PDO::FETCH_ASSOC);
                
                $_SESSION['user_id'] = $user_data['id'];
                $_SESSION['username'] = $user_data['username'];
                $_SESSION['fullname'] = $user_data['fullname'];
                $_SESSION['email'] = $user_data['email'];
               $_SESSION['role'] = isset($user_data['role']) ? $user_data['role'] : 'buyer';

                unset($_SESSION['otp']);
                header("location: ../index.php");
                exit();
            } else {
                $error = "Invalid OTP";
            }
        } catch (PDOException $e) {
            $error = "Error: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="shortcut icon" href="/dessertslover/static/images/Banglalogoc.png" type="img/png" />
    <title>অ্যাকাউন্ট যাচাই করুন - মিষ্টি মুখ</title>
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/dessertslover/static/css/style.css">
</head>
<body>

<section id="loginpart" style="margin-top: 50px;">
    <div class="loginContainer">
        <div class="loginImage"><img src="/dessertslover/static/images/homebg2.png" alt="Spicy Dish"></div>
        <div class="loginForm">
            <h2 class="registerH2">আপনার অ্যাকাউন্ট যাচাই করুন</h2>
            
            <?php if ($error): ?>
                <div class="premium-error-msg" id="autoHideError">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                    <span><?= htmlspecialchars($error) ?></span>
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
            
            <div class="alert alert-info" style="font-size: 14px;">
                OTP sent to <strong><?php echo htmlspecialchars($email); ?></strong>
            </div>

            <form method="post" action="verify.php" class="formcontrol">
                <label for="">ওটিপি লিখুন</label>
                <input type="text" name="otp" required>
                <input type="submit" name="submit" value="Verify Email">
            </form>
            <a href="/dessertslover/templates/userValid/login.php" class="redirect" style="margin-top: 15px;">লগইনে ফিরে যান</a>
        </div>
    </div>
</section>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="/dessertslover/static/js/main.js"></script>

</body>
</html>