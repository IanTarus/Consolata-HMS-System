<?php
// intern_settings.php - Intern's Settings Page
session_start();
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'intern') {
    header("Location: login.php");
    exit;
}
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: login.php");
    exit;
}

$full_name = htmlspecialchars($_SESSION['full_name'] ?? 'Intern');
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
        }
        .sidebar {
            background: linear-gradient(180deg, #4b5563, #1f2937);
            min-height: 100vh;
            width: 250px;
            box-shadow: 4px 0 6px rgba(0, 0, 0, 0.1);
        }
        .main-content {
            background-color: #f0f4f8;
            padding: 2rem;
            flex-grow: 1;
        }
        .nav-link {
            display: flex;
            align-items: center;
            padding: 1rem 1.5rem;
            color: #e5e7eb;
            font-weight: 600;
            border-radius: 8px;
            margin-bottom: 0.5rem;
            transition: all 0.3s ease;
        }
        .nav-link:hover, .nav-link.active {
            background-color: #4b5563;
            color: #d1d5db;
            transform: translateX(5px);
        }
        .nav-link i {
            width: 20px;
            margin-right: 1rem;
            transition: transform 0.3s ease;
        }
        .nav-link:hover i {
            transform: scale(1.1);
        }
    </style>
</head>
<body>

<div class="flex flex-col lg:flex-row min-h-screen">
    <!-- Sidebar -->
    <aside class="sidebar text-white p-6 flex flex-col items-center lg:items-start">
        <div class="mb-8">
            <h1 class="text-2xl font-bold mb-1">HMS</h1>
            <p class="text-gray-300 text-sm">Intern Portal</p>
        </div>
        <nav class="w-full">
            <a href="intern_dashboard.php" class="nav-link">
                <i class="fas fa-home"></i>
                <span>Dashboard</span>
            </a>
            <a href="intern_patients.php" class="nav-link">
                <i class="fas fa-user-injured"></i>
                <span>Patients</span>
            </a>
            <a href="intern_records.php" class="nav-link">
                <i class="fas fa-file-medical"></i>
                <span>Medical Records</span>
            </a>
            <a href="intern_settings.php" class="nav-link active">
                <i class="fas fa-cogs"></i>
                <span>Settings</span>
            </a>
            <a href="intern_dashboard.php?logout=true" class="nav-link">
                <i class="fas fa-sign-out-alt"></i>
                <span>Logout</span>
            </a>
        </nav>
    </aside>

    <!-- Main Content -->
    <main class="main-content flex-grow">
        <header class="flex justify-between items-center mb-8">
            <h2 class="text-3xl font-bold text-gray-800">Settings</h2>
        </header>

        <div class="bg-white rounded-lg shadow-lg p-6">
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
