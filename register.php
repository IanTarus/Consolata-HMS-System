<?php
// Database connection file
require 'db.php';

// Define the secret key for admin registration
define('ADMIN_SECRET_KEY', 'TEST@2025'); //ADMIN key for just testing the system

$message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $full_name = $_POST['full_name'];
    $email = $_POST['email'];
    $password = $_POST['password'];
    $secret_key = $_POST['secret_key'];

    // Check if the secret key is correct
    if ($secret_key !== ADMIN_SECRET_KEY) {
        $message = "Invalid secret key. Admin registration failed.";
    } else {
        // Hash the password for security
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        // Determine user type 
        $user_type = 'admin';

        // Use a prepared statement to prevent SQL injection
        $stmt = $conn->prepare("INSERT INTO users (full_name, email, password, user_type) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $full_name, $email, $hashed_password, $user_type);

        if ($stmt->execute()) {
            $message = "Admin user registered successfully!";
        } else {
            $message = "Error: " . $stmt->error;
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
    <title>Admin Registration - Consolata Nkubu Surgical Ward HMS</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');
        
        :root {
            --primary: #2a5bd7;
            --primary-dark: #1a4ab9;
            --secondary: #e63946;
            --white: #ffffff;
            --light: #f8f9fa;
            --dark: #212529;
            --gray: #6c757d;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Poppins', sans-serif;
            background-color: var(--light);
            display: flex;
            min-height: 100vh;
            overflow-x: hidden;
        }
        
        .split-container {
            display: flex;
            width: 100%;
            height: 100vh;
        }
        
        .image-section {
            flex: 1;
            background: url('loginimage.png') no-repeat center center;
            background-size: cover;
            position: relative;
            clip-path: polygon(0 0, 100% 0, 85% 100%, 0% 100%);
            transform: translateX(-20px);
            opacity: 0;
            animation: slideIn 0.8s forwards 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .image-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(42, 91, 215, 0.7);
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 2rem;
            color: var(--white);
            text-align: center;
        }
        
        .hospital-name {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 1rem;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.3);
            transform: translateY(20px);
            opacity: 0;
            animation: fadeInUp 0.8s forwards 0.8s;
        }
        
        .hospital-slogan {
            font-size: 1.2rem;
            font-weight: 300;
            max-width: 500px;
            transform: translateY(20px);
            opacity: 0;
            animation: fadeInUp 0.8s forwards 1s;
        }
        
        .form-section {
            flex: 1;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 2rem;
            transform: translateX(20px);
            opacity: 0;
            animation: slideIn 0.8s forwards;
        }
        
        .form-container {
            background: var(--white);
            padding: 3rem;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            width: 100%;
            max-width: 500px;
            position: relative;
            overflow: hidden;
        }
        
        .form-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 5px;
            height: 100%;
            background: var(--primary);
        }
        
        .form-header {
            margin-bottom: 2rem;
            text-align: center;
        }
        
        .form-header h2 {
            color: var(--primary);
            font-size: 2rem;
            margin-bottom: 0.5rem;
        }
        
        .form-header p {
            color: var(--gray);
        }
        
        .message {
            text-align: center;
            margin-bottom: 1.5rem;
            padding: 0.75rem;
            border-radius: 5px;
            font-weight: 500;
        }
        
        .success {
            background-color: rgba(40, 167, 69, 0.2);
            color: #28a745;
        }
        
        .error {
            background-color: rgba(220, 53, 69, 0.2);
            color: #dc3545;
        }
        
        .form-group {
            margin-bottom: 1.5rem;
            position: relative;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: var(--dark);
            font-weight: 500;
        }
        
        .form-control {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.3s;
            padding-left: 40px;
        }
        
        .form-control:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(42, 91, 215, 0.2);
            outline: none;
        }
        
        .input-icon {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--gray);
        }
        
        .btn {
            width: 100%;
            padding: 0.75rem;
            background-color: var(--primary);
            color: var(--white);
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }
        
        .btn:hover {
            background-color: var(--primary-dark);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(42, 91, 215, 0.3);
        }
        
        .login-link {
            text-align: center;
            margin-top: 1.5rem;
            color: var(--gray);
        }
        
        .login-link a {
            color: var(--primary);
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s;
        }
        
        .login-link a:hover {
            text-decoration: underline;
        }
        
        .pulse {
            animation: pulse 2s infinite;
        }
        
        @keyframes slideIn {
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }
        
        @keyframes fadeInUp {
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }
        
        @keyframes pulse {
            0% {
                box-shadow: 0 0 0 0 rgba(42, 91, 215, 0.4);
            }
            70% {
                box-shadow: 0 0 0 10px rgba(42, 91, 215, 0);
            }
            100% {
                box-shadow: 0 0 0 0 rgba(42, 91, 215, 0);
            }
        }
        
        @media (max-width: 992px) {
            .split-container {
                flex-direction: column;
                height: auto;
            }
            
            .image-section {
                clip-path: polygon(0 0, 100% 0, 100% 90%, 0% 100%);
                height: 300px;
            }
            
            .form-section {
                padding: 2rem 1rem;
            }
            
            .hospital-name {
                font-size: 2rem;
            }
        }
    </style>
</head>
<body>
    <div class="split-container">
        <div class="image-section">
            <div class="image-overlay">
                <h1 class="hospital-name">Consolata Nkubu Surgical Ward</h1>
                <p class="hospital-slogan">Compassionate Care, Advanced Surgical Solutions</p>
            </div>
        </div>
        
        <div class="form-section">
            <div class="form-container pulse">
                <div class="form-header">
                    <h2>Admin Registration</h2>
                    <p>Hospital Management System</p>
                </div>
                
                <?php if (!empty($message)): ?>
                    <p class="message <?php echo strpos($message, 'successfully') !== false ? 'success' : 'error'; ?>">
                        <?php echo $message; ?>
                    </p>
                <?php endif; ?>
                
                <form action="register.php" method="post">
                    <div class="form-group">
                        <label for="full_name">Full Name</label>
                        <i class="fas fa-user input-icon"></i>
                        <input type="text" id="full_name" name="full_name" class="form-control" placeholder="Enter your full name" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="email">Email</label>
                        <i class="fas fa-envelope input-icon"></i>
                        <input type="email" id="email" name="email" class="form-control" placeholder="Enter your email" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="password">Password</label>
                        <i class="fas fa-lock input-icon"></i>
                        <input type="password" id="password" name="password" class="form-control" placeholder="Enter your password" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="secret_key">Secret Key</label>
                        <i class="fas fa-key input-icon"></i>
                        <input type="password" id="secret_key" name="secret_key" class="form-control" placeholder="Enter secret key" required>
                    </div>
                    
                    <button type="submit" class="btn">
                        <i class="fas fa-user-plus"></i> Register Admin
                    </button>
                </form>
                
                <div class="login-link">
                    Already have an account? <a href="login.php">Login here</a>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Add animation to form inputs on focus
        document.querySelectorAll('.form-control').forEach(input => {
            input.addEventListener('focus', function() {
                this.parentElement.querySelector('.input-icon').style.color = '#2a5bd7';
                this.parentElement.style.transform = 'translateX(5px)';
            });
            
            input.addEventListener('blur', function() {
                this.parentElement.querySelector('.input-icon').style.color = '#6c757d';
                this.parentElement.style.transform = 'translateX(0)';
            });
        });
    </script>
</body>
</html>