<?php 
include 'config.php'; 

$msg = "";
$error = "";

if (isset($_POST['register'])) {
    $username = $_POST['username'];
    $email = $_POST['email'];
    $password = $_POST['password']; // Idéalement, utilise password_hash() pour la vraie sécurité
    $role = 'user'; // Par défaut, tout le monde est 'user'

    // 1. Vérifier si l'email existe déjà
    $check = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $check->execute([$email]);
    
    if ($check->rowCount() > 0) {
        $error = "This email is already registered.";
    } else {
        // 2. Insérer le nouvel utilisateur
        $stmt = $pdo->prepare("INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, ?)");
        if ($stmt->execute([$username, $email, $password, $role])) {
            $msg = "Account created successfully! You can now login.";
        } else {
            $error = "An error occurred. Please try again.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Register | WorkflowHub</title>
    <link rel="stylesheet" href="style.css">
    <style>
        body { 
            background: linear-gradient(rgba(0,0,0,0.6), rgba(0,0,0,0.6)), url('https://images.unsplash.com/photo-1497215728101-856f4ea42174?auto=format&fit=crop&w=1600&q=80');
            background-size: cover;
            display: flex; align-items: center; justify-content: center; height: 100vh; margin: 0;
            font-family: sans-serif;
        }
        .register-card {
            background: #fff; padding: 40px; border-radius: 12px; width: 100%; max-width: 400px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.3); text-align: center;
        }
        input { width: 100%; padding: 12px; margin: 10px 0; border: 1px solid #ddd; border-radius: 6px; box-sizing: border-box; background: #f8faff; }
        .btn-black { background: #000; color: #fff; border: none; padding: 15px; width: 100%; border-radius: 50px; font-weight: 800; cursor: pointer; margin-top: 10px; }
        .success { color: green; font-size: 0.85rem; margin-bottom: 15px; font-weight: 700; }
        .error { color: red; font-size: 0.85rem; margin-bottom: 15px; font-weight: 700; }
    </style>
</head>
<body>

<div class="register-card">
    <h1 style="font-weight: 900; letter-spacing: -2px; margin-bottom: 10px; text-transform: uppercase;">Join Us</h1>
    <p style="color: #666; font-size: 0.9rem; margin-bottom: 30px;">Create your performance account</p>

    <?php if($msg): ?>
        <p class="success"><?= $msg ?></p>
        <a href="login.php" class="btn-black" style="display:block; text-decoration:none;">GO TO LOGIN</a>
    <?php else: ?>
        
        <?php if($error): ?><p class="error"><?= $error ?></p><?php endif; ?>

        <form method="POST">
            <input type="text" name="username" placeholder="Full Name (ex: John Doe)" required>
            <input type="email" name="email" placeholder="Email Address" required>
            <input type="password" name="password" placeholder="Create Password" required>
            <button name="register" class="btn-black">CREATE ACCOUNT</button>
        </form>

        <div style="margin-top: 25px; font-size: 0.85rem;">
            <span style="color: #999;">Already have an account?</span> 
            <a href="login.php" style="color: #000; font-weight: 700; text-decoration: none; margin-left: 5px;">Sign In</a>
        </div>
    <?php endif; ?>

    <p style="margin-top: 30px; font-size: 0.7rem; color: #ccc; text-transform: uppercase; letter-spacing: 1px;">&copy; 2026 WorkflowHub</p>
</div>

</body>
</html>