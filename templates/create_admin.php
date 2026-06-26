<?php
// require 'database.php';

// if (isset($_POST['submit'])) {
//     $fullname = $_POST['fullname'];
//     $email = $_POST['email'];
//     $password = $_POST['password'];
//     if (empty($fullname) || empty($email) || empty($password)) {
//         echo "Error: All fields are required.";
//     } else {
//         try {
//             $check = $conn->prepare("SELECT * FROM users WHERE email = :email");
//             $check->execute([':email' => $email]);

//             if ($check->rowCount() > 0) {
//                 echo "Error: Email already exists.";
//             } else {
//                 $sql = "INSERT INTO users (fullname, email, mypassword, role, is_verified) 
//                         VALUES (:fullname, :email, :mypassword, 'admin', 1)";
                
//                 $stmt = $conn->prepare($sql);
//                 $stmt->execute([
//                     ':fullname' => $fullname,
//                     ':email' => $email,
//                     ':mypassword' => password_hash($password, PASSWORD_DEFAULT)
//                 ]);

//                 echo "<h3 style='color:green;'>Success! Admin created. Delete this file now.</h3>";
//                 echo "<a href='userValid/login.php'>Go to Login</a>";
//             }
//         } catch (PDOException $e) {
//             echo "Database Error: " . $e->getMessage();
//         }
//     }
// }
?>

<!-- <h2>Create Admin User</h2>
<form method="POST" action="">
    <p>Full Name: <input type="text" name="fullname" required></p>
    <p>Email: <input type="email" name="email" required></p>
    <p>Password: <input type="password" name="password" required></p>
    <button type="submit" name="submit">Create Admin</button>
</form> -->