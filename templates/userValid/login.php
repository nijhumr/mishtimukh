<?php
session_start();
require '../database.php'; 


if (isset($_SESSION['email'])) {
    header("Location: ../index.php");
    exit();
}

$error = "";


if (isset($_POST['submit'])) {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    if (empty($email) || empty($password)) {
        $error = "Please fill in all fields.";
    } else {
        try {

            $stmt = $conn->prepare("SELECT * FROM users WHERE email = :email");
            $stmt->execute([':email' => $email]);

            if ($stmt->rowCount() > 0) {
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if (password_verify($password, $row['mypassword'])) {
                    
                    if ($row['is_verified'] == 1) {
                        
                        $_SESSION['user_id'] = $row['id'];
                        $_SESSION['email'] = $row['email'];
                        $_SESSION['username'] = $row['fullname']; 
                        $_SESSION['role'] = $row['role'];
                        
                        header("Location: ../index.php");
                        exit();
                    } else {
                        $error = "Your account is not verified. Please check your email for the OTP.";
                    }

                } else {
                    $error = "Incorrect password.";
                }
            } else {
                $error = "No account found with this email.";
            }
        } catch (PDOException $e) {
            $error = "Database Error: " . $e->getMessage();
        }
    }
}
?>

<?php include '../base.php'; ?>

<section id="loginpart">
    <div class="loginContainer">
        <div class="loginImage"><img src="/dessertslover/static/images/LoginPageBg.png" alt=""></div>
        <div class="loginForm">
            <h2>আবার স্বাগতম</h2>
            
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form action="login.php" method="POST" class="formcontrol">
                <label for="">ইমেইল</label>
                <input type="email" name="email" required>
                
                <label for="">পাসওয়ার্ড</label>
                <input type="password" name="password" required>
                
                <input type="submit" name="submit" value="লগইন">
            </form>
            
            <a href="#" class="forgotpass">পাসওয়ার্ড ভুলে গেছেন?</a>
            <a href="/dessertslover/templates/userValid/register.php" class="redirect">অ্যাকাউন্ট নেই? <span>সাইন আপ করুন</span></a>
        </div>
    </div>
</section>

<?php include '../footer.php'; ?>