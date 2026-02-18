<?php
// settings.php
session_start();
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'doctor') {
    header("Location: login.php");
    exit;
}
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: login.php");
    exit;
}
$full_name = htmlspecialchars($_SESSION['full_name'] ?? 'Doctor');
$user_id = htmlspecialchars($_SESSION['user_id'] ?? 'N/A');
$email = htmlspecialchars($_SESSION['email'] ?? 'N/A'); // This line correctly attempts to fetch email
$user_type = htmlspecialchars($_SESSION['user_type'] ?? 'N/A');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings | Consolata Surgical Ward HMS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap');
        body { font-family: 'Inter', sans-serif; }
        .sidebar {
            background: linear-gradient(180deg, #10b981, #059669); /* Green theme for doctors */
            min-height: 100vh;
            width: 250px;
            box-shadow: 4px 0 6px rgba(0, 0, 0, 0.1);
        }
        .main-content {
            flex: 1;
            padding: 2rem;
            background-color: #f3f4f6;
        }
        .nav-link {
            color: white;
            padding: 1rem 1.5rem;
            display: flex;
            align-items: center;
            transition: all 0.2s ease;
            text-decoration: none;
            border-left: 5px solid transparent;
        }
        .nav-link:hover {
            background-color: rgba(255, 255, 255, 0.1);
            border-left: 5px solid #d1fae5;
        }
        .nav-link.active {
            background-color: rgba(255, 255, 255, 0.2);
            border-left: 5px solid white;
            font-weight: 600;
        }
        .card {
            background-color: white;
            border-radius: 12px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            padding: 2rem;
        }
    </style>
</head>
<body class="flex bg-slate-100 text-gray-800">
    <aside class="sidebar text-white p-6 flex flex-col items-center">
        <div class="logo-section mb-10 text-center">
            <h1 class="text-3xl font-bold mb-1">HMS</h1>
            <p class="text-sm font-semibold opacity-75">Doctor Panel</p>
        </div>
        <nav class="w-full">
            <a href="index.php" class="nav-link">
                <i class="fas fa-home mr-4"></i>
                Home
            </a>
            <a href="doctor_dashboard.php" class="nav-link">
                <i class="fas fa-chart-line mr-4"></i>
                Dashboard
            </a>
            <a href="doctors_patients.php" class="nav-link">
                <i class="fas fa-user-injured mr-4"></i>
                Patients
            </a>
            <a href="doctors_records.php" class="nav-link">
                <i class="fas fa-notes-medical mr-4"></i>
                Records
            </a>
            <a href="theater_list.php" class="nav-link">
                <i class="fas fa-procedures mr-4"></i>
                Theater List
            </a>
            <a href="settings.php" class="nav-link active">
                <i class="fas fa-cog mr-4"></i>
                Settings
            </a>
            <a href="?logout" class="nav-link mt-auto bg-red-600 hover:bg-red-700">
                <i class="fas fa-sign-out-alt mr-4"></i>
                Logout
            </a>
        </nav>
    </aside>

    <main class="main-content flex-1">
        <h1 class="text-3xl font-bold text-gray-800 mb-6">Profile Settings</h1>
        <div class="card">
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
</body>
</html>