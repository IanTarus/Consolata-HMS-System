<?php
// MultipleFiles/login.php
// Start session with secure settings
session_start([
    'cookie_lifetime' => 86400, // 1 day
    'cookie_secure' => true,    // Only send over HTTPS
    'cookie_httponly' => true,  // Prevent JavaScript access
    'cookie_samesite' => 'Strict' // Prevent CSRF
]);

// Check if the user is already logged in, redirect them
if (isset($_SESSION['user_id'], $_SESSION['user_type'])) {
    session_regenerate_id(true); // Prevent session fixation
    
    // Redirect based on user type
    if ($_SESSION['user_type'] === 'admin') {
        header("Location: admin_dashboard.php");
        exit;
    } elseif ($_SESSION['user_type'] === 'doctor') {
        header("Location: doctor_dashboard.php");
        exit;
    } elseif ($_SESSION['user_type'] === 'intern') {
        header("Location: intern_dashboard.php");
        exit;
    } elseif ($_SESSION['user_type'] === 'nurse') {
        header("Location: nurse_dashboard.php");
        exit;
    } else {
        // If user_type is unknown or not handled, redirect to index.php
        header("Location: index.php"); 
        exit;
    }
}

$message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    require 'db.php'; 

    // Validate and sanitize input
    $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $message = "Please enter both email and password.";
    } else {
        // Prepared statement to prevent SQL injection
        // Ensure 'email' is selected here to store it in the session
        $stmt = $conn->prepare("SELECT id, password, full_name, user_type, email FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 1) {
            $message = "Multiple users with this email found. Please contact support.";
        } elseif ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            
            // Verify password
            if (password_verify($password, $user['password'])) {
                // Password is correct, start session
                session_regenerate_id(true);
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['full_name'] = $user['full_name']; // Store full_name in session
                $_SESSION['user_type'] = $user['user_type']; // Store user_type in session
                $_SESSION['email'] = $user['email']; // <--- ADDED THIS LINE TO STORE EMAIL IN SESSION
                
                // Redirect based on user type
                if ($user['user_type'] === 'admin') {
                    header("Location: admin_dashboard.php");
                } elseif ($user['user_type'] === 'doctor') {
                    header("Location: doctor_dashboard.php");
                } elseif ($user['user_type'] === 'intern') {
                    header("Location: intern_dashboard.php");
                } elseif ($user['user_type'] === 'nurse') {
                    header("Location: nurse_dashboard.php");
                } else {
                    // Default redirect if user_type is not specifically handled
                    header("Location: index.php"); 
                }
                exit;
            } else {
                $message = "Invalid email or password.";
            }
        } else {
            $message = "Invalid email or password.";
        }
        $stmt->close();
    }
    $conn->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Consolata Nkubu Surgical Ward HMS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');
        
        :root {
            --primary: #1a5c9f;
            --primary-light: #4a8fd4;
            --secondary: #d32f2f;
            --accent: #4caf50;
            --dark: #0d2b4e;
            --light: #f8fafc;
        }
        
        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #f0f7ff 0%, #e1f0ff 100%);
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
            overflow-x: hidden;
            position: relative;
        }
        
        body::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: url('data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHdpZHRoPSIxMDAlIiBoZWlnaHQ9IjEwMCUiPjxkZWZzPjxwYXR0ZXJuIGlkPSJwYXR0ZXJuIiB3aWR0aD0iNDAiIGhlaWdodD0iNDAiIHBhdHRlcm5Vbml0cz0idXNlclNwYWNlT25Vc2UiIHBhdHRlcm5UcmFuc2Zvcm09InJvdGF0ZSg0NSkiPjxyZWN0IHdpZHRoPSIyMCIgaGVpZ2h0PSIyMCIgZmlsbD0icmdiYSgyMjksMjM5LDI1NSwwLjA1KSIvPjwvcGF0dGVybj48L2RlZnM+PHJlY3QgZmlsbD0idXJsKCNwYXR0ZXJuKSIgd2lkdGg9IjEwMCUiIGhlaWdodD0iMTAwJSIvPjwvc3ZnPg==');
            opacity: 0.6;
            z-index: -1;
        }
        
        .login-container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.12);
            width: 90%;
            max-width: 420px;
            padding: 2.5rem;
            position: relative;
            overflow: hidden;
            transform: translateY(0);
            transition: all 0.5s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            animation: fadeInUp 0.8s ease-out;
            border: 1px solid rgba(255, 255, 255, 0.3);
        }
        
        .login-container:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.15);
        }
        
        .login-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 8px;
            background: linear-gradient(135deg, var(--primary) 0%, var(--accent) 100%);
        }
        
        .hospital-brand {
            display: flex;
            flex-direction: column;
            align-items: center;
            margin-bottom: 2rem;
            animation: fadeIn 0.8s ease-out;
        }
        
        .hospital-logo {
            width: 80px;
            height: 80px;
            background-color: var(--primary);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 1rem;
            box-shadow: 0 5px 15px rgba(26, 92, 159, 0.3);
            animation: pulse 2s infinite alternate;
        }
        
        .hospital-logo i {
            color: white;
            font-size: 2.5rem;
        }
        
        .hospital-name {
            text-align: center;
            margin-bottom: 0.5rem;
        }
        
        .hospital-name h1 {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--dark);
            margin: 0;
            line-height: 1.2;
        }
        
        .hospital-name p {
            font-size: 0.9rem;
            color: var(--primary);
            font-weight: 500;
            margin: 0;
            letter-spacing: 0.5px;
        }
        
        .login-title {
            font-size: 1.8rem;
            font-weight: 600;
            color: var(--primary);
            text-align: center;
            margin-bottom: 1.5rem;
            position: relative;
        }
        
        .login-title::after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
            width: 60px;
            height: 4px;
            background: linear-gradient(90deg, var(--primary) 0%, var(--accent) 100%);
            border-radius: 2px;
            animation: expand 0.8s cubic-bezier(0.175, 0.885, 0.32, 1.275) forwards;
        }
        
        .message {
            padding: 0.75rem 1rem;
            margin-bottom: 1.5rem;
            border-radius: 10px;
            font-size: 0.9rem;
            text-align: center;
            animation: fadeIn 0.5s ease-out;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .message.error {
            background-color: #ffebee;
            color: var(--secondary);
            border-left: 4px solid var(--secondary);
        }
        
        .message.success {
            background-color: #e8f5e9;
            color: var(--accent);
            border-left: 4px solid var(--accent);
        }
        
        .message i {
            margin-right: 8px;
        }
        
        .login-form {
            display: flex;
            flex-direction: column;
        }
        
        .form-group {
            margin-bottom: 1.5rem;
            position: relative;
            animation: slideInRight 0.6s ease-out;
        }
        
        .form-group label {
            display: block;
            font-size: 0.95rem;
            color: var(--dark);
            margin-bottom: 0.5rem;
            font-weight: 500;
        }
        
        .form-group input {
            width: 100%;
            padding: 0.85rem 1rem 0.85rem 3rem;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            font-size: 0.95rem;
            transition: all 0.3s ease;
            background-color: #f8fafc;
        }
        
        .form-group input:focus {
            outline: none;
            border-color: var(--primary-light);
            box-shadow: 0 0 0 3px rgba(74, 143, 212, 0.2);
            background-color: white;
        }
        
        .form-group i {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--primary);
            font-size: 1.1rem;
        }
        
        .login-btn {
            width: 100%;
            padding: 1rem;
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 0.5rem;
            box-shadow: 0 4px 15px rgba(26, 92, 159, 0.3);
            position: relative;
            overflow: hidden;
        }
        
        .login-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(26, 92, 159, 0.4);
        }
        
        .login-btn:active {
            transform: translateY(0);
        }
        
        .login-btn::after {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 5px;
            height: 5px;
            background: rgba(255, 255, 255, 0.5);
            opacity: 0;
            border-radius: 100%;
            transform: scale(1, 1) translate(-50%);
            transform-origin: 50% 50%;
        }
        
        .login-btn:focus:not(:active)::after {
            animation: ripple 1s ease-out;
        }
        
        .bottom-links {
            display: flex;
            justify-content: space-between;
            margin-top: 1.5rem;
            font-size: 0.9rem;
            animation: fadeIn 1s ease-out;
        }
        
        .bottom-links a {
            color: var(--primary);
            text-decoration: none;
            font-weight: 500;
            transition: color 0.3s ease;
        }
        
        .bottom-links a:hover {
            color: var(--primary-light);
            text-decoration: underline;
        }
        
        .medical-icons {
            display: flex;
            justify-content: center;
            margin-top: 2rem;
            gap: 1.5rem;
            opacity: 0.7;
        }
        
        .medical-icons i {
            color: var(--primary);
            font-size: 1.2rem;
            animation: float 3s ease-in-out infinite;
        }
        
        .medical-icons i:nth-child(1) { animation-delay: 0s; }
        .medical-icons i:nth-child(2) { animation-delay: 0.5s; }
        .medical-icons i:nth-child(3) { animation-delay: 1s; }
        .medical-icons i:nth-child(4) { animation-delay: 1.5s; }
        
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        @keyframes fadeInUp {
            from { 
                opacity: 0;
                transform: translateY(20px);
            }
            to { 
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        @keyframes slideInRight {
            from { 
                opacity: 0;
                transform: translateX(20px);
            }
            to { 
                opacity: 1;
                transform: translateX(0);
            }
        }
        
        @keyframes expand {
            0% { width: 0; }
            100% { width: 60px; }
        }
        
        @keyframes pulse {
            0% { transform: scale(1); }
            100% { transform: scale(1.05); }
        }
        
        @keyframes float {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-8px); }
        }
        
        @keyframes ripple {
            0% {
                transform: scale(0, 0);
                opacity: 1;
            }
            20% {
                transform: scale(25, 25);
                opacity: 0;
            }
            100% {
                opacity: 0;
                transform: scale(40, 40);
            }
        }
        
        @media (max-width: 480px) {
            .login-container {
                padding: 2rem 1.5rem;
            }
            
            .hospital-name h1 {
                font-size: 1.3rem;
            }
            
            .login-title {
                font-size: 1.5rem;
            }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="hospital-brand">
            <div class="hospital-logo">
                <i class="fas fa-hospital"></i>
            </div>
            <div class="hospital-name">
                <h1>CONSOLATA NKUBU</h1>
                <p>Surgical Ward HMS</p>
            </div>
        </div>
        
        <h2 class="login-title">User Login</h2>
        
        <?php if (!empty($message)): ?>
            <div class="message error">
                <i class="fas fa-exclamation-circle"></i>
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>
        
        <form class="login-form" action="login.php" method="post">
            <div class="form-group">
                <label for="email">Email Address</label>
                <i class="fas fa-envelope"></i>
                <input type="email" id="email" name="email" required autocomplete="username" placeholder="Enter your email">
            </div>
            
            <div class="form-group">
                <label for="password">Password</label>
                <i class="fas fa-lock"></i>
                <input type="password" id="password" name="password" required autocomplete="current-password" placeholder="Enter your password">
            </div>
            
            <button type="submit" class="login-btn">
                <i class="fas fa-sign-in-alt"></i> Login
            </button>
        </form>
        
        <div class="bottom-links">
            <a href="register.php"><i class="fas fa-user-plus"></i> Register as an Admin </a>
        </div>
        
        <div class="medical-icons">
            <i class="fas fa-heartbeat"></i>
            <i class="fas fa-stethoscope"></i>
            <i class="fas fa-pills"></i>
            <i class="fas fa-syringe"></i>
        </div>
    </div>
</body>
</html>
