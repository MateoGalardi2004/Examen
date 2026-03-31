<?php 
include 'config.php'; 

$error = "";

// --- LOGOUT LOGIC ---
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: index.php"); // Redirect to home page instead of login
    exit;
}

// --- LOGIN LOGIC ---
if (isset($_POST['login'])) {
    $email = $_POST['email'];
    $pass = $_POST['password'];

    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    // Verification (Note: Should use password_verify in production)
    if ($user && $pass == $user['password']) {
        $_SESSION['user'] = $user;
        header("Location: index.php");
        exit;
    } else {
        $error = "Invalid email or password.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Login | WorkflowHub</title>
    <link rel="stylesheet" href="style.css">
    <style>
        body { 
            background: linear-gradient(rgba(0,0,0,0.6), rgba(0,0,0,0.6)), url('https://images.unsplash.com/photo-1497215728101-856f4ea42174?auto=format&fit=crop&w=1600&q=80');
            background-size: cover;
            display: flex; align-items: center; justify-content: center; height: 100vh; margin: 0;
            font-family: sans-serif;
        }
        .login-card {
            background: #fff; padding: 40px; border-radius: 12px; width: 100%; max-width: 400px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.3); text-align: center;
        }
        input { width: 100%; padding: 12px; margin: 10px 0; border: 1px solid #ddd; border-radius: 6px; box-sizing: border-box; }
        .info-box { background: #f9f9f9; padding: 15px; border-radius: 6px; margin-bottom: 20px; font-size: 0.8rem; text-align: left; border: 1px dashed #ccc; color: #666; }
        .error-msg { color: #ef4444; font-size: 0.8rem; margin-bottom: 15px; font-weight: 700; }
        .register-link { margin-top: 25px; font-size: 0.85rem; border-top: 1px solid #eee; padding-top: 20px; }
        .register-link a { color: #000; font-weight: 800; text-decoration: none; border-bottom: 2px solid #000; }
    </style>
</head>
<body>

<div class="login-card">
    <h1 style="font-weight: 900; letter-spacing: -2px; margin-bottom: 10px; text-transform: uppercase;">Sign In</h1>
    <p style="color: #666; font-size: 0.9rem; margin-bottom: 30px;">Access your performance dashboard</p>

    <div class="info-box">
        <strong>Admin:</strong> admin1234@gmail.com / admin1234<br>
        <strong>Manager:</strong> manager@gmail.com / manager1234<br>
        <strong>User:</strong> user@gmail.com / user1234
    </div>

    <?php if($error): ?>
        <p class="error-msg"><?= $error ?></p>
    <?php endif; ?>

    <form method="POST">
        <input type="email" name="email" placeholder="Email Address" required>
        <input type="password" name="password" placeholder="Password" required>
        <button name="login" class="btn btn-primary" style="width: 100%; margin-top: 10px; padding: 15px; font-weight: 900; background: black; color: white; border: none; border-radius: 50px; cursor: pointer;">LOGIN</button>
    </form>
    
    <div class="register-link">
        <span style="color: #999;">New to WorkflowHub?</span> 
        <a href="register.php">CREATE ACCOUNT</a>
    </div>
    
    <p style="margin-top: 30px; font-size: 0.7rem; color: #bbb; text-transform: uppercase; letter-spacing: 1px;">&copy; 2026 WorkflowHub System</p>
</div>

</body>
</html>