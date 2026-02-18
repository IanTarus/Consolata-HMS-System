<?php
// doctor_dashboard.php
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
$doctor_id = $_SESSION['user_id'] ?? null;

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

// Fetch upcoming theater procedures (replacing appointments)
$upcoming_tasks = [];
$upcoming_tasks_count = 0;
$completed_tasks_count = 0;

if ($doctor_id) {
    // Count total upcoming theater procedures
    $tasks_count_query = "SELECT 
                            SUM(CASE WHEN time_of_operation > NOW() THEN 1 ELSE 0 END) as upcoming_count,
                            SUM(CASE WHEN time_of_operation <= NOW() THEN 1 ELSE 0 END) as completed_count
                          FROM theater_list";
    $result = $conn->query($tasks_count_query);
    
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $upcoming_tasks_count = $row['upcoming_count'];
        $completed_tasks_count = $row['completed_count'];
    }

    // Get upcoming theater procedures details
    $tasks_query = "SELECT t.procedure_name, t.time_of_operation, p.name as patient_name 
                    FROM theater_list t
                    JOIN patients p ON t.patient_id = p.id
                    WHERE t.time_of_operation > NOW()
                    ORDER BY t.time_of_operation ASC
                    LIMIT 5";
    $result = $conn->query($tasks_query);
    
    if ($result->num_rows > 0) {
        while($row = $result->fetch_assoc()) {
            $upcoming_tasks[] = [
                'task' => 'Procedure: ' . $row['procedure_name'] . ' for ' . $row['patient_name'],
                'due_date' => $row['time_of_operation']
            ];
        }
    }
}

// Fetch patient registration data by month
$patients_by_month = [
    'Jan' => 0, 'Feb' => 0, 'Mar' => 0, 'Apr' => 0, 'May' => 0, 'Jun' => 0,
    'Jul' => 0, 'Aug' => 0, 'Sep' => 0, 'Oct' => 0, 'Nov' => 0, 'Dec' => 0
];

$monthly_query = "SELECT 
                    DATE_FORMAT(reg_date, '%b') as month, 
                    COUNT(*) as count 
                  FROM patients 
                  WHERE YEAR(reg_date) = YEAR(CURRENT_DATE())
                  GROUP BY month
                  ORDER BY MONTH(reg_date)";
$result = $conn->query($monthly_query);

if ($result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $month = $row['month'];
        if (array_key_exists($month, $patients_by_month)) {
            $patients_by_month[$month] = $row['count'];
        }
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Doctor Dashboard | Consolata Surgical Ward HMS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
            padding: 1.5rem;
        }
        .quick-action-btn {
            background-color: #e5e7eb;
            color: #4b5563;
            transition: all 0.2s ease;
            transform: translateY(0);
        }
        .quick-action-btn:hover {
            background-color: #d1d5db;
            color: #1f2937;
            transform: translateY(-2px);
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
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
            <a href="doctor_dashboard.php" class="nav-link active">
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
            <a href="settings.php" class="nav-link">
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
        <h1 class="text-3xl font-bold text-gray-800 mb-6">Welcome, <?php echo $full_name; ?></h1>
        
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
            <div class="card flex items-center justify-between">
                <div>
                    <h2 class="text-xl font-semibold text-gray-700">Admitted Patients</h2>
                    <p class="text-4xl font-bold text-teal-600"><?php echo $admitted_patients; ?></p>
                </div>
                <i class="fas fa-hospital-user text-5xl text-gray-300"></i>
            </div>
            <div class="card flex items-center justify-between">
                <div>
                    <h2 class="text-xl font-semibold text-gray-700">Discharged Patients</h2>
                    <p class="text-4xl font-bold text-emerald-600"><?php echo $discharged_patients; ?></p>
                </div>
                <i class="fas fa-user-check text-5xl text-gray-300"></i>
            </div>
            <div class="card flex items-center justify-between">
                <div>
                    <h2 class="text-xl font-semibold text-gray-700">Transferred Patients</h2>
                    <p class="text-4xl font-bold text-lime-600"><?php echo $transfer_patients; ?></p>
                </div>
                <i class="fas fa-user-friends text-5xl text-gray-300"></i>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
            <div class="card lg:col-span-1">
                <h2 class="text-xl font-semibold text-gray-700 mb-4">Upcoming Theater Procedures</h2>
                <div class="flex items-center justify-between text-lg font-bold mb-4">
                    <span>Total Procedures: <?php echo $upcoming_tasks_count; ?></span>
                    <span class="text-green-600">Completed: <?php echo $completed_tasks_count; ?></span>
                </div>
                <ul class="space-y-3">
                    <?php foreach ($upcoming_tasks as $task): ?>
                        <li class="p-3 bg-gray-100 rounded-lg flex items-center justify-between">
                            <span class="text-sm"><?php echo htmlspecialchars($task['task']); ?></span>
                            <span class="text-xs text-gray-500"><?php echo date('M d', strtotime($task['due_date'])); ?></span>
                        </li>
                    <?php endforeach; ?>
                    <?php if (empty($upcoming_tasks)): ?>
                        <li class="p-3 bg-gray-100 rounded-lg text-center text-sm text-gray-500">
                            No upcoming procedures
                        </li>
                    <?php endif; ?>
                </ul>
            </div>

            <div class="card lg:col-span-2">
                <h2 class="text-xl font-semibold text-gray-700 mb-4">Patients Registered (Monthly)</h2>
                <div style="height: 300px;">
                    <canvas id="patientChart"></canvas>
                </div>
            </div>
        </div>

        <div class="card">
            <h2 class="text-xl font-semibold text-gray-700 mb-4">Quick Actions</h2>
            <div class="flex flex-wrap gap-4 justify-around">
                <a href="doctors_patients.php" class="quick-action-btn flex flex-col items-center justify-center p-6 rounded-xl transition-all">
                    <i class="fas fa-user-plus text-3xl mb-2"></i>
                    <span class="text-sm font-medium">Add Patient</span>
                </a>
                <a href="doctors_records.php" class="quick-action-btn flex flex-col items-center justify-center p-6 rounded-xl transition-all">
                    <i class="fas fa-notes-medical text-3xl mb-2"></i>
                    <span class="text-sm font-medium">View Records</span>
                </a>
                <a href="theater_list.php" class="quick-action-btn flex flex-col items-center justify-center p-6 rounded-xl transition-all">
                    <i class="fas fa-procedures text-3xl mb-2"></i>
                    <span class="text-sm font-medium">Add to Theater List</span>
                </a>
                <a href="settings.php" class="quick-action-btn flex flex-col items-center justify-center p-6 rounded-xl transition-all">
                    <i class="fas fa-user-edit text-3xl mb-2"></i>
                    <span class="text-sm font-medium">Update Profile</span>
                </a>
            </div>
        </div>
    </main>

    <script>
        // Chart.js for the patient registration graph
        document.addEventListener('DOMContentLoaded', function() {
            const ctx = document.getElementById('patientChart').getContext('2d');
            const patientChart = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: <?php echo json_encode(array_keys($patients_by_month)); ?>,
                    datasets: [{
                        label: 'Patients Registered',
                        data: <?php echo json_encode(array_values($patients_by_month)); ?>,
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
                    }
                }
            });
        });
    </script>
</body>
</html>