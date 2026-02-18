<?php
// nurse_settings.php - Nurse's Settings Page
session_start();
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'nurse') {
    header("Location: login.php");
    exit;
}
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: login.php");
    exit;
}

$full_name = htmlspecialchars($_SESSION['full_name'] ?? 'Nurse');
$user_id = htmlspecialchars($_SESSION['user_id'] ?? 'N/A');
$email = htmlspecialchars($_SESSION['email'] ?? 'N/A'); // This line correctly attempts to fetch email
$user_type = htmlspecialchars($_SESSION['user_type'] ?? 'N/A');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings | HMS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap');
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f0f4f8;
            color: #333;
        }
        .sidebar {
            background: linear-gradient(180deg, #4b5563, #1f2937);
            min-height: 100vh;
        }
        .nav-link {
            display: flex;
            align-items: center;
            padding: 1rem;
            color: #d1d5db;
            transition: all 0.3s ease;
            border-radius: 0.5rem;
            margin: 0.5rem 0;
        }
        .nav-link:hover {
            background-color: #374151;
            color: #ffffff;
        }
        .nav-link.active {
            background-color: #10b981;
            color: #ffffff;
            font-weight: 600;
        }
        .nav-link i {
            margin-right: 1rem;
            width: 20px;
            text-align: center;
        }
        .main-content {
            padding: 2rem;
            transition: all 0.3s ease;
        }
        .profile-card {
            background-color: white;
            padding: 2rem;
            border-radius: 0.75rem;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
    </style>
</head>
<body class="flex min-h-screen">

    <!-- Sidebar -->
    <aside class="sidebar w-64 p-4 flex flex-col items-center sticky top-0">
        <div class="text-white text-center mb-6">
            <h1 class="text-2xl font-bold">HMS</h1>
            <p class="text-gray-300 text-sm">Nurse Portal</p>
        </div>
        <nav class="w-full">
            <a href="nurse_dashboard.php" class="nav-link">
                <i class="fas fa-home"></i>
                <span>Dashboard</span>
            </a>
            <a href="nurse_patients.php" class="nav-link">
                <i class="fas fa-user-injured"></i>
                <span>Patients</span>
            </a>
            <a href="nurse_doctors.php" class="nav-link">
                <i class="fas fa-user-md"></i>
                <span>Doctors</span>
            </a>
            <a href="nurse_records.php" class="nav-link">
                <i class="fas fa-file-medical"></i>
                <span>Medical Records</span>
            </a>
            <a href="nurse_settings.php" class="nav-link active">
                <i class="fas fa-cogs"></i>
                <span>Settings</span>
            </a>
            <a href="nurse_dashboard.php?logout=true" class="nav-link">
                <i class="fas fa-sign-out-alt"></i>
                <span>Logout</span>
            </a>
        </nav>
    </aside>

    <!-- Main Content -->
    <main class="main-content flex-grow">
        <header class="flex justify-between items-center mb-8">
            <h2 class="text-3xl font-bold text-gray-800">Settings</h2>
            <a href="nurse_dashboard.php" class="bg-gray-300 text-gray-800 px-4 py-2 rounded-lg hover:bg-gray-400 transition-colors duration-300 flex items-center">
                <i class="fas fa-arrow-left mr-2"></i> Back to Dashboard
            </a>
        </header>

        <div class="profile-card max-w-2xl mx-auto text-center">
            <h3 class="text-2xl font-semibold text-gray-800 mb-6">My Profile</h3>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-left">
                <div class="p-4 bg-gray-100 rounded-lg shadow-sm">
                    <div class="font-semibold text-gray-600">Full Name:</div>
                    <div class="text-lg text-gray-800"><?php echo $full_name; ?></div>
                </div>
                <div class="p-4 bg-gray-100 rounded-lg shadow-sm">
                    <div class="font-semibold text-gray-600">Email:</div>
                    <div class="text-lg text-gray-800"><?php echo $email; ?></div>
                </div>
                <div class="p-4 bg-gray-100 rounded-lg shadow-sm">
                    <div class="font-semibold text-gray-600">User ID:</div>
                    <div class="text-lg text-gray-800"><?php echo $user_id; ?></div>
                </div>
                <div class="p-4 bg-gray-100 rounded-lg shadow-sm">
                    <div class="font-semibold text-gray-600">Role:</div>
                    <div class="text-lg text-gray-800"><?php echo $user_type; ?></div>
                </div>
            </div>
        </div>
    </main>
</div>
</body>
</html>
