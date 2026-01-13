<?php
session_start();
require_once "db_connect.php";

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = trim($_POST["username"]);
    $email = trim($_POST["email"]);
    $password = trim($_POST["password"]);
    $confirm_password = trim($_POST["confirm_password"]);
    $first_name = trim($_POST["first_name"]);
    $last_name = trim($_POST["last_name"]);
    $phone = trim($_POST["phone"]);
    $address = trim($_POST["address"]);

    // 1️⃣ Check if passwords match
    if ($password !== $confirm_password) {
        $error = "Passwords do not match!";
    } else {
        // 2️⃣ Check if username or email already exists
        $check_sql = "SELECT id FROM users WHERE username = ? OR email = ?";
        $stmt = $conn->prepare($check_sql);
        $stmt->bind_param("ss", $username, $email);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $error = "Username or Email already exists!";
        } else {
            // 3️⃣ Hash password using bcrypt
            $hashed_password = password_hash($password, PASSWORD_BCRYPT);

            // 4️⃣ Insert new user into database
            $insert_sql = "INSERT INTO users 
                (username, email, password, first_name, last_name, phone, address, role)
                VALUES (?, ?, ?, ?, ?, ?, ?, 'customer')";
            
            $stmt = $conn->prepare($insert_sql);
            $stmt->bind_param(
                "sssssss",
                $username,
                $email,
                $hashed_password,
                $first_name,
                $last_name,
                $phone,
                $address
            );

            if ($stmt->execute()) {
                // 5️⃣ Redirect to login page with success message
                $_SESSION['signup_success'] = "✅ Account created successfully! You can now log in.";
                header("Location: login.php");
                exit();
            } else {
                $error = "Error creating account. Please try again later.";
            }
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Sign Up | ElectroShop</title>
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
    width:1000px; 
    background:white; 
    border-radius:12px; 
    overflow:hidden; 
    box-shadow:0 5px 25px rgba(93, 76, 60, 0.15);
    border: 1px solid var(--pencil-yellow);
}

.login100-form { 
    width:60%; 
    padding:50px 40px; 
    background-color: white;
    overflow-y: auto;
    max-height: 90vh;
}

.login100-more { 
    width:40%; 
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
    margin-bottom:20px; 
}

.input100 { 
    width:100%; 
    padding:10px 30px; 
    border:1px solid var(--pencil-yellow); 
    border-radius:6px; 
    font-size:16px; 
    background-color: var(--pencil-light);
    transition: all 0.3s ease;
    color: var(--pencil-dark);
    font-family: inherit;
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

textarea.input100 {
    resize: vertical;
    min-height: 80px;
}

.login100-form-btn { 
    width:100%; 
    background:var(--pencil-wood); 
    color:white; 
    border:none; 
    padding:14px; 
    font-size:17px; 
    border-radius:6px; 
    cursor:pointer; 
    font-weight: 600;
    transition: all 0.3s ease;
    letter-spacing: 0.5px;
    margin-top: 10px;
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

/* Form grid layout */
.form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 15px;
}

.form-grid .wrap-input100 {
    margin-bottom: 0;
}

.form-full {
    grid-column: 1 / -1;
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
    
    .form-grid {
        grid-template-columns: 1fr;
    }
    
    .login100-form {
        padding: 30px 25px;
        max-height: none;
    }
}

/* Scrollbar styling for form */
.login100-form::-webkit-scrollbar {
    width: 6px;
}

.login100-form::-webkit-scrollbar-track {
    background: var(--pencil-light);
}

.login100-form::-webkit-scrollbar-thumb {
    background: var(--pencil-wood);
    border-radius: 3px;
}

.login100-form::-webkit-scrollbar-thumb:hover {
    background: var(--pencil-dark);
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
                    Create Your Account
                </span>
                <p class="txt1">Join ElectroShop today</p>

                <?php if ($error): ?>
                    <div class="alert-validate"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>

                <form method="POST" action="">
                    <div class="form-grid">
                        <div class="wrap-input100" style="margin-bottom:25px;">
                            <input class="input100" type="text" name="username" placeholder="Username" required>
                        </div>

                        <div class="wrap-input100" style="margin-bottom:25px;">
                            <input class="input100" type="email" name="email" placeholder="Email Address" required>
                        </div>

                        <div class="wrap-input100" style="margin-bottom:25px;">
                            <input class="input100" type="password" name="password" placeholder="Password" required>
                        </div>

                        <div class="wrap-input100" style="margin-bottom:25px;">
                            <input class="input100" type="password" name="confirm_password" placeholder="Confirm Password" required>
                        </div>

                        <div class="wrap-input100" style="margin-bottom:25px;">
                            <input class="input100" type="text" name="first_name" placeholder="First Name">
                        </div>

                        <div class="wrap-input100" style="margin-bottom:25px;">
                            <input class="input100" type="text" name="last_name" placeholder="Last Name">
                        </div>

                        <div class="wrap-input100 form-full">
                            <input class="input100" type="text" name="phone" placeholder="Phone (e.g., +251912345678)">
                        </div>

                        <div class="wrap-input100 form-full">
                            <textarea class="input100" name="address" placeholder="Enter your address"></textarea>
                        </div>
                    </div>

                    <div class="container-login100-form-btn">
                        <button type="submit" class="login100-form-btn">Create Account</button>
                    </div>
                </form>

                <div class="text-center">
                    <span class="txt1">Already have an account?</span>
                    <a class="txt2" href="login.php">Login here</a>
                </div>
            </div>

            <div class="login100-more" style="background-image: url('https://images.unsplash.com/photo-1558618666-fcd25c85cd64?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=1000&q=80');"></div>
        </div>
    </div>
</div>

</body>
</html>
