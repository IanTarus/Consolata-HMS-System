<?php
// nurse_dashboard.php - Nurse's Dashboard Page (View-Only)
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
$nurse_id = $_SESSION['user_id'] ?? null;

// Include the database connection file
require 'db.php';

// Fetch patient counts from database
$admitted_patients = 0;
$discharged_patients = 0;
$transfer_patients = 0;

$patient_counts_query = "SELECT status, COUNT(*) as count FROM patients GROUP BY status";
$result = $conn->query($patient_counts_query);

if ($result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        switch($row['status']) {
            case 'admitted':
                $admitted_patients = $row['count'];
                break;
            case 'discharged':
                $discharged_patients = $row['count'];
                break;
            case 'transfer to another ward':
                $transfer_patients = $row['count'];
                break;
        }
    }
}

// Fetch total patients for the bar chart
$patients_by_month = [];
$months_query = "SELECT DATE_FORMAT(reg_date, '%Y-%m') as month, COUNT(*) as count FROM patients GROUP BY month ORDER BY month";
$months_result = $conn->query($months_query);

if ($months_result->num_rows > 0) {
    while($row = $months_result->fetch_assoc()) {
        $patients_by_month[$row['month']] = $row['count'];
    }
}

// Fetch upcoming tasks (only scheduled appointments)
$upcoming_tasks = [];
$upcoming_tasks_query = "SELECT a.task, a.appointment_date, p.name AS patient_name FROM appointments a JOIN patients p ON a.patient_id = p.id WHERE a.status = 'scheduled' AND a.appointment_date >= NOW() ORDER BY a.appointment_date ASC LIMIT 5";
$upcoming_tasks_result = $conn->query($upcoming_tasks_query);
if ($upcoming_tasks_result->num_rows > 0) {
    while ($row = $upcoming_tasks_result->fetch_assoc()) {
        $upcoming_tasks[] = $row;
    }
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nurse Dashboard | HMS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
        .stat-card {
            background-color: white;
            padding: 1.5rem;
            border-radius: 0.75rem;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            display: flex;
            align-items: center;
            justify-content: space-between;
            transition: transform 0.2s;
        }
        .stat-card:hover {
            transform: translateY(-5px);
        }
        .quick-action-card {
            background-color: white;
            padding: 2rem;
            border-radius: 0.75rem;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            text-align: center;
            cursor: pointer;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        .quick-action-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 15px rgba(0, 0, 0, 0.1);
        }
        .quick-action-card i {
            font-size: 3rem;
            margin-bottom: 1rem;
            color: #10b981;
        }
        .card {
            background-color: white;
            padding: 2rem;
            border-radius: 0.75rem;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        .chart-container {
            height: 300px;
        }
        .task-list {
            list-style-type: none;
            padding: 0;
            margin: 0;
        }
        .task-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem;
            border-bottom: 1px solid #e5e7eb;
        }
        .task-item:last-child {
            border-bottom: none;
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
            <a href="nurse_dashboard.php" class="nav-link active">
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
            <a href="nurse_settings.php" class="nav-link">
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
            <h2 class="text-3xl font-bold text-gray-800">Welcome, <?php echo $full_name; ?>!</h2>
            <div class="text-gray-500">
                <i class="far fa-calendar-alt"></i> Today, <?php echo date('F j, Y'); ?>
            </div>
        </header>

        <!-- Stats Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6 mb-8">
            <div class="stat-card">
                <div>
                    <h3 class="text-lg font-semibold text-gray-500">Admitted Patients</h3>
                    <p class="text-4xl font-bold text-gray-800 mt-1"><?php echo $admitted_patients; ?></p>
                </div>
                <div class="bg-blue-100 text-blue-500 p-3 rounded-full">
                    <i class="fas fa-hospital-user text-2xl"></i>
                </div>
            </div>
            <div class="stat-card">
                <div>
                    <h3 class="text-lg font-semibold text-gray-500">Discharged Patients</h3>
                    <p class="text-4xl font-bold text-gray-800 mt-1"><?php echo $discharged_patients; ?></p>
                </div>
                <div class="bg-red-100 text-red-500 p-3 rounded-full">
                    <i class="fas fa-procedures text-2xl"></i>
                </div>
            </div>
            <div class="stat-card">
                <div>
                    <h3 class="text-lg font-semibold text-gray-500">Transfer to Another Ward</h3>
                    <p class="text-4xl font-bold text-gray-800 mt-1"><?php echo $transfer_patients; ?></p>
                </div>
                <div class="bg-yellow-100 text-yellow-500 p-3 rounded-full">
                    <i class="fas fa-ambulance text-2xl"></i>
                </div>
            </div>
        </div>

        <!-- Quick Actions and Graph Section -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
            <div class="lg:col-span-2 card">
                <h3 class="text-xl font-semibold text-gray-800 mb-4">Patient Registrations by Month</h3>
                <div class="chart-container">
                    <canvas id="patientChart"></canvas>
                </div>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-1 gap-6">
                <a href="nurse_patients.php" class="quick-action-card">
                    <i class="fas fa-user-injured"></i>
                    <h4 class="text-lg font-semibold text-gray-800">View Patients</h4>
                </a>
                <a href="nurse_doctors.php" class="quick-action-card">
                    <i class="fas fa-user-md"></i>
                    <h4 class="text-lg font-semibold text-gray-800">View Doctors</h4>
                </a>
                <a href="nurse_settings.php" class="quick-action-card">
                    <i class="fas fa-user-circle"></i>
                    <h4 class="text-lg font-semibold text-gray-800">View Profile</h4>
                </a>
            </div>
        </div>

        <!-- Upcoming Tasks Section -->
        <div class="card">
            <h3 class="text-xl font-semibold text-gray-800 mb-4">Upcoming Tasks</h3>
            <?php if (count($upcoming_tasks) > 0): ?>
                <ul class="task-list">
                    <?php foreach ($upcoming_tasks as $task): ?>
                        <li class="task-item">
                            <div>
                                <h4 class="font-semibold text-gray-800">Appointment with <?php echo htmlspecialchars($task['patient_name']); ?></h4>
                                <p class="text-sm text-gray-500"><?php echo htmlspecialchars($task['task']); ?></p>
                            </div>
                            <span class="text-sm text-gray-600"><?php echo date('M j, Y H:i', strtotime($task['appointment_date'])); ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p class="text-gray-500 text-center py-4">No upcoming scheduled tasks.</p>
            <?php endif; ?>
        </div>
    </main>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Patient Registration Chart
        const ctx = document.getElementById('patientChart').getContext('2d');
        const patientsByMonth = <?php echo json_encode(array_values($patients_by_month)); ?>;
        const months = <?php echo json_encode(array_keys($patients_by_month)); ?>;

        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: months,
                datasets: [{
                    label: 'Patients Registered',
                    data: patientsByMonth,
                    backgroundColor: 'rgba(16, 185, 129, 0.5)',
                    borderColor: '#10b981',
                    borderWidth: 1,
                    borderRadius: 8
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 10
                        }
                    }
                },
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return context.parsed.y + ' patients';
                            }
                        }
                    }
                },
                animation: {
                    duration: 1500,
                    easing: 'easeOutBounce'
                }
            }
        });
    });
</script>
</body>
</html>