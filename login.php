<?php
session_start();
require_once "db_connect.php";

$error = "";
$success_message = "";

// Show success messages from signup or logout
if (isset($_SESSION['signup_success'])) {
    $success_message = $_SESSION['signup_success'];
    unset($_SESSION['signup_success']);
}

if (isset($_SESSION['logout_success'])) {
    $success_message = $_SESSION['logout_success'];
    unset($_SESSION['logout_success']);
}

// Handle login form submission
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = trim($_POST["username"]);
    $password = trim($_POST["password"]);

    $sql = "SELECT * FROM users WHERE username = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();

        // Verify password
        if (password_verify($password, $user["password"])) {
            $_SESSION["user_id"] = $user["id"];
            $_SESSION["username"] = $user["username"];
            $_SESSION["role"] = $user["role"];

            // Redirect based on role
            if ($user["role"] === "admin") {
                header("Location: admin.php");
            } elseif ($user["role"] === "customer") {
                header("Location: firstPage.php");
            } else {
                $error = "Unknown user role!";
            }
            exit();
        } else {
            $error = "Invalid password!";
        }
    } else {
        $error = "User not found!";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login | Electronic Shop</title>
<style>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login | ElectroShop</title>
<style>
:root {
    --pencil-yellow: #e6d3a7;
    --pencil-wood: #b38e5d;
    --pencil-dark: #5d4c3c;
    --pencil-gray: #8a817c;
    --pencil-light: #f5f1e6;
    --pencil-lead: #2d2d2d;
    --pencil-eraser: #f4a6a6;
}

body { 
    margin:0; 
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    background-color: var(--pencil-light);
    background-image: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" width="100" height="100" viewBox="0 0 100 100"><rect width="100" height="100" fill="%23f5f1e6"/><path d="M0,0 L100,100 M100,0 L0,100" stroke="%23e6d3a7" stroke-width="0.5"/></svg>');
}

.limiter { 
    width:100%; 
    margin:0 auto; 
}

.container-login100 { 
    display:flex; 
    width:100%; 
    min-height:100vh; 
    align-items:center; 
    justify-content:center; 
    padding: 20px;
}

.wrap-login100 { 
    display:flex; 
    width:900px; 
    background:white; 
    border-radius:12px; 
    overflow:hidden; 
    box-shadow:0 5px 25px rgba(93, 76, 60, 0.15);
    border: 1px solid var(--pencil-yellow);
}

.login100-form { 
    width:50%; 
    padding:50px 40px; 
    background-color: white;
}

.login100-more { 
    width:50%; 
    background-size:cover; 
    background-position:center;
    position: relative;
    overflow: hidden;
}

.login100-more::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: linear-gradient(135deg, rgba(93, 76, 60, 0.7) 0%, rgba(179, 142, 93, 0.5) 100%);
    z-index: 1;
}

.login100-more::after {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background-image: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" width="60" height="60" viewBox="0 0 60 60"><path d="M30,5 L55,30 L30,55 L5,30 Z" fill="none" stroke="%23e6d3a7" stroke-width="0.5"/></svg>');
    opacity: 0.3;
    z-index: 2;
}

.login100-form-title { 
    font-size:32px; 
    font-weight:600; 
    text-align:center; 
    margin-bottom:15px; 
    color: var(--pencil-dark);
    position: relative;
    padding-bottom: 15px;
}

.login100-form-title::after {
    content: '';
    position: absolute;
    bottom: 0;
    left: 50%;
    transform: translateX(-50%);
    width: 60px;
    height: 3px;
    background-color: var(--pencil-wood);
    border-radius: 2px;
}

.txt1 { 
    text-align:center; 
    margin-bottom:30px; 
    color: var(--pencil-gray);
    font-size: 16px;
}

.wrap-input100 { 
    position:relative; 
    margin-bottom:25px; 
}

.input100 { 
    width:100%; 
    padding:14px 16px; 
    border:1px solid var(--pencil-yellow); 
    border-radius:6px; 
    font-size:16px; 
    background-color: var(--pencil-light);
    transition: all 0.3s ease;
    color: var(--pencil-dark);
}

.input100:focus {
    outline: none;
    border-color: var(--pencil-wood);
    box-shadow: 0 0 0 2px rgba(179, 142, 93, 0.2);
    background-color: white;
}

.input100::placeholder {
    color: var(--pencil-gray);
}

.login100-form-btn { 
    width:100%; 
    background:var(--pencil-wood); 
    color:black; 
    border:none; 
    padding:14px; 
    font-size:17px; 
    border-radius:6px; 
    cursor:pointer; 
    font-weight: 600;
    transition: all 0.3s ease;
    letter-spacing: 0.5px;
}

.login100-form-btn:hover { 
    background:var(--pencil-dark); 
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(93, 76, 60, 0.2);
}

.alert-validate { 
    color:#8b4513; 
    background:#f8f0e6; 
    border:1px solid #e6d3a7; 
    padding:12px; 
    border-radius:6px; 
    margin-bottom:15px; 
    text-align:center;
    font-weight: 500;
}

.true-validate { 
    color:#5d4c3c; 
    background:#f0ebe1; 
    border:1px solid #e6d3a7; 
    padding:12px; 
    border-radius:6px; 
    margin-bottom:15px; 
    text-align:center;
    font-weight: 500;
}

.text-center { 
    text-align:center; 
    margin-top:25px; 
    padding-top: 20px;
    border-top: 1px solid var(--pencil-yellow);
}

.txt2 { 
    color:var(--pencil-wood); 
    text-decoration:none; 
    font-weight:600; 
    transition: all 0.2s ease;
    margin-left: 5px;
}

.txt2:hover { 
    color:var(--pencil-dark); 
    text-decoration:underline;
}

/* Pencil icon decoration */
.pencil-icon {
    display: inline-block;
    width: 24px;
    height: 24px;
    background: linear-gradient(to bottom, var(--pencil-yellow) 0%, var(--pencil-yellow) 70%, var(--pencil-eraser) 70%, var(--pencil-eraser) 85%, var(--pencil-lead) 85%, var(--pencil-lead) 100%);
    border-radius: 2px;
    transform: rotate(45deg);
    margin-right: 10px;
    vertical-align: middle;
}

/* Responsive design */
@media (max-width: 768px) {
    .wrap-login100 {
        flex-direction: column;
        width: 100%;
        max-width: 450px;
    }
    
    .login100-form, .login100-more {
        width: 100%;
    }
    
    .login100-more {
        height: 200px;
    }
}
</style>
</head>
<body>

<div class="limiter">
    <div class="container-login100">
        <div class="wrap-login100">
            <div class="login100-form">
                <span class="login100-form-title">
                    <span class="pencil-icon"></span>
                    Welcome Back
                </span>
                <p class="txt1">Login to your ElectroShop account</p>

                <?php if ($error): ?>
                    <div class="alert-validate"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>

                <?php if ($success_message): ?>
                    <div class="true-validate"><?= htmlspecialchars($success_message) ?></div>
                <?php endif; ?>

                <form method="POST" action="">
                    <div class="wrap-input100">
                        <input class="input100" type="text" name="username" placeholder="Username" required>
                    </div>

                    <div class="wrap-input100">
                        <input class="input100" type="password" name="password" placeholder="Password" required>
                    </div>

                    <div class="container-login100-form-btn">
                        <button type="submit" class="login100-form-btn">Login</button>
                    </div>
                </form>

                <div class="text-center">
                    <span class="txt1">Don't have an account?</span>
                    <a class="txt2" href="signup.php">Sign up</a>
                </div>
            </div>

            <div class="login100-more" style="background-image: url('https://i.pinimg.com/736x/6d/81/47/6d81471ffac6144aa91da1dcc56eea79.jpg');"></div>
        </div>
    </div>
</div>

</body>
</html>
</style>
</head>
<body>

