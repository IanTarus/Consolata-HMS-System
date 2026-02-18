<?php
// admin_dashboard.php - Admin Dashboard for Consolata Surgical Ward
session_start();

// Ensure the user is logged in and is an admin
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: login.php");
    exit;
}

if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: login.php");
    exit;
}

// Include the database connection file
require 'db.php';

// Fetch admin details from the session
$full_name = htmlspecialchars($_SESSION['full_name'] ?? 'Admin');
$email = htmlspecialchars($_SESSION['email'] ?? 'admin@hms.com');

// Function to fetch user count by user_type from the database
function getUserCount($conn, $user_type) {
    // Prepare the SQL statement to prevent SQL injection
    $sql = "SELECT COUNT(*) AS count FROM users WHERE user_type = ?";
    $stmt = $conn->prepare($sql);
    
    // Check for statement preparation errors
    if ($stmt === false) {
        // Handle error, e.g., by logging or displaying a user-friendly message
        die("Error preparing statement: " . $conn->error);
    }
    
    // Bind the user_type parameter
    $stmt->bind_param("s", $user_type);
    
    // Execute the statement
    $stmt->execute();
    
    // Get the result set
    $result = $stmt->get_result();
    
    // Fetch the count
    $row = $result->fetch_assoc();
    
    // Close the statement
    $stmt->close();
    
    // Return the count, defaulting to 0 if no results found
    return $row['count'] ?? 0;
}

// Fetch patient status counts
function getPatientStatusCounts($conn) {
    $status_counts = [
        'admitted' => 0,
        'discharged' => 0,
        'transfer to another ward' => 0
    ];
    
    $sql = "SELECT status, COUNT(*) as count FROM patients GROUP BY status";
    $result = $conn->query($sql);
    
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $status = strtolower($row['status']);
            if (array_key_exists($status, $status_counts)) {
                $status_counts[$status] = $row['count'];
            }
        }
    }
    
    return $status_counts;
}

// Fetch the actual counts from the database
$total_admins = getUserCount($conn, 'admin');
$total_doctors = getUserCount($conn, 'doctor');
$total_nurses = getUserCount($conn, 'nurse');
$total_interns = getUserCount($conn, 'intern');
$patient_status_counts = getPatientStatusCounts($conn);

// Close the database connection
$conn->close();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | Consolata Surgical Ward HMS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap');
        body { font-family: 'Inter', sans-serif; }
        
        .sidebar {
            background: linear-gradient(180deg, #1a6fdf, #0d4b97);
            min-height: 100vh;
            width: 250px;
            box-shadow: 4px 0 6px rgba(0, 0, 0, 0.1);
        }
        .main-content {
            flex: 1;
            padding: 2rem;
            background-color: #f8f9fa;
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
            border-left: 5px solid #e6f0ff;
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
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 15px rgba(0, 0, 0, 0.15);
        }
        .icon-box {
            background-color: #e6f0ff;
            color: #1a6fdf;
            width: 50px;
            height: 50px;
            display: flex;
            justify-content: center;
            align-items: center;
            border-radius: 50%;
            font-size: 1.5rem;
            margin-bottom: 1rem;
            transition: transform 0.3s ease;
        }
        .stat-card:hover .icon-box {
            transform: scale(1.1);
        }
        .quick-link-card .quick-link {
            transition: all 0.2s ease;
            transform: translateX(0);
        }
        .quick-link-card .quick-link:hover {
            transform: translateX(5px);
            color: #0d4b97;
        }
        @keyframes fadeInSlideUp {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .animate-in {
            animation: fadeInSlideUp 0.8s ease-out;
        }
        .chart-container {
            position: relative;
            height: 300px;
            width: 100%;
        }
    </style>
</head>
<body class="flex bg-slate-100 text-gray-800">

    <!-- Sidebar -->
    <aside class="sidebar text-white p-6 flex flex-col items-center">
        <div class="logo-section mb-10 text-center">
            <h1 class="text-3xl font-bold mb-1">HMS</h1>
            <p class="text-sm font-semibold opacity-75">Surgical Ward</p>
        </div>
        <nav class="w-full">
            <a href="index.php" class="nav-link">
                <i class="fas fa-home mr-4"></i>
                Home
            </a>
            <a href="admin_dashboard.php" class="nav-link active">
                <i class="fas fa-chart-line mr-4"></i>
                Dashboard
            </a>
            <a href="users.php" class="nav-link">
                <i class="fas fa-users-cog mr-4"></i>
                Users
            </a>
            <a href="patients.php" class="nav-link">
                <i class="fas fa-user-injured mr-4"></i>
                Patients
            </a>
            <a href="records.php" class="nav-link">
                <i class="fas fa-notes-medical mr-4"></i>
                Records
            </a>
            <a href="?logout" class="nav-link mt-auto bg-red-600 hover:bg-red-700">
                <i class="fas fa-sign-out-alt mr-4"></i>
                Logout
            </a>
        </nav>
    </aside>

    <!-- Main Content Area -->
    <main class="main-content flex-1">
        <header class="flex justify-between items-center mb-8">
            <h1 class="text-3xl font-bold text-gray-800 animate-in">Welcome, <?php echo $full_name; ?>!</h1>
            <div class="flex items-center space-x-4">
                <span class="text-gray-600 text-sm">Last Login: Just now</span>
            </div>
        </header>

        <!-- Brief Analysis Cards -->
        <section class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
            <!-- Admins Card -->
            <div class="card stat-card animate-in" style="animation-delay: 0.1s;">
                <div class="flex items-center justify-between">
                    <div class="flex-grow">
                        <div class="text-gray-500 text-sm mb-1">Admins</div>
                        <div class="text-3xl font-bold text-gray-800"><?php echo $total_admins; ?></div>
                    </div>
                    <div class="icon-box"><i class="fas fa-users-cog"></i></div>
                </div>
            </div>

            <!-- Doctors Card -->
            <div class="card stat-card animate-in" style="animation-delay: 0.2s;">
                <div class="flex items-center justify-between">
                    <div class="flex-grow">
                        <div class="text-gray-500 text-sm mb-1">Doctors</div>
                        <div class="text-3xl font-bold text-gray-800"><?php echo $total_doctors; ?></div>
                    </div>
                    <div class="icon-box"><i class="fas fa-user-md"></i></div>
                </div>
            </div>

            <!-- Nurses Card -->
            <div class="card stat-card animate-in" style="animation-delay: 0.3s;">
                <div class="flex items-center justify-between">
                    <div class="flex-grow">
                        <div class="text-gray-500 text-sm mb-1">Nurses</div>
                        <div class="text-3xl font-bold text-gray-800"><?php echo $total_nurses; ?></div>
                    </div>
                    <div class="icon-box"><i class="fas fa-user-nurse"></i></div>
                </div>
            </div>

            <!-- Interns Card -->
            <div class="card stat-card animate-in" style="animation-delay: 0.4s;">
                <div class="flex items-center justify-between">
                    <div class="flex-grow">
                        <div class="text-gray-500 text-sm mb-1">Interns</div>
                        <div class="text-3xl font-bold text-gray-800"><?php echo $total_interns; ?></div>
                    </div>
                    <div class="icon-box"><i class="fas fa-graduation-cap"></i></div>
                </div>
            </div>
        </section>

        <!-- Main Dashboard Content -->
        <section class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Patient Status Pie Chart -->
            <div class="lg:col-span-2 card animate-in" style="animation-delay: 0.5s;">
                <h2 class="text-2xl font-bold text-gray-700 mb-4">Patient Status Distribution</h2>
                <div class="chart-container">
                    <canvas id="patientStatusChart"></canvas>
                </div>
            </div>

            <!-- Quick Actions Card -->
            <div class="card animate-in" style="animation-delay: 0.6s;">
                <h2 class="text-2xl font-bold text-gray-700 mb-4">Quick Actions</h2>
                <div class="space-y-4">
                    <a href="users.php" class="block px-4 py-3 bg-blue-100 text-blue-800 font-medium rounded-lg hover:bg-blue-200 transition-colors flex items-center">
                        <i class="fas fa-users-cog mr-3"></i> Manage Users
                    </a>
                    <a href="patients.php" class="block px-4 py-3 bg-green-100 text-green-800 font-medium rounded-lg hover:bg-green-200 transition-colors flex items-center">
                        <i class="fas fa-user-injured mr-3"></i> View Patients
                    </a>
                    <a href="records.php" class="block px-4 py-3 bg-purple-100 text-purple-800 font-medium rounded-lg hover:bg-purple-200 transition-colors flex items-center">
                        <i class="fas fa-notes-medical mr-3"></i> Medical Records
                    </a>
                    <a href="users.php?action=add" class="block px-4 py-3 bg-yellow-100 text-yellow-800 font-medium rounded-lg hover:bg-yellow-200 transition-colors flex items-center">
                        <i class="fas fa-user-plus mr-3"></i> Add New User
                    </a>
                    <a href="patients.php?action=add" class="block px-4 py-3 bg-red-100 text-red-800 font-medium rounded-lg hover:bg-red-200 transition-colors flex items-center">
                        <i class="fas fa-procedures mr-3"></i> Admit Patient
                    </a>
                </div>
            </div>
        </section>
    </main>

    <script>
        // Wait for the DOM to be fully loaded
        document.addEventListener('DOMContentLoaded', function() {
            // Patient Status Pie Chart
            const ctx = document.getElementById('patientStatusChart');
            if (ctx) {
                const patientStatusChart = new Chart(ctx, {
                    type: 'pie',
                    data: {
                        labels: ['Admitted', 'Discharged', 'Transfer to Another Ward'],
                        datasets: [{
                            data: [
                                <?php echo $patient_status_counts['admitted']; ?>,
                                <?php echo $patient_status_counts['discharged']; ?>,
                                <?php echo $patient_status_counts['transfer to another ward']; ?>
                            ],
                            backgroundColor: [
                                'rgba(54, 162, 235, 0.7)',
                                'rgba(75, 192, 192, 0.7)',
                                'rgba(255, 206, 86, 0.7)'
                            ],
                            borderColor: [
                                'rgba(54, 162, 235, 1)',
                                'rgba(75, 192, 192, 1)',
                                'rgba(255, 206, 86, 1)'
                            ],
                            borderWidth: 1
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                position: 'right',
                            },
                            tooltip: {
                                callbacks: {
                                    label: function(context) {
                                        const label = context.label || '';
                                        const value = context.raw || 0;
                                        const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                        const percentage = Math.round((value / total) * 100);
                                        return `${label}: ${value} (${percentage}%)`;
                                    }
                                }
                            }
                        }
                    }
                });
            } else {
                console.error('Canvas element not found for patient status chart');
            }
        });
    </script>
</body>
</html>