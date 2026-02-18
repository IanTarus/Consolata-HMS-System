<?php
// intern_dashboard.php - Intern's Dashboard Page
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
$intern_id = $_SESSION['user_id'] ?? null;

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

// Fetch total number of patients
$total_patients = 0;
$total_patients_query = "SELECT COUNT(*) as total FROM patients";
$result_total = $conn->query($total_patients_query);
if ($result_total->num_rows > 0) {
    $row_total = $result_total->fetch_assoc();
    $total_patients = $row_total['total'];
}

// Fetch patient counts by month for the chart
$patients_by_month = [];
$patients_by_month_query = "SELECT DATE_FORMAT(reg_date, '%Y-%m') as month, COUNT(*) as count FROM patients GROUP BY month ORDER BY month ASC LIMIT 6";
$result_month = $conn->query($patients_by_month_query);

if ($result_month->num_rows > 0) {
    while ($row_month = $result_month->fetch_assoc()) {
        $patients_by_month[$row_month['month']] = $row_month['count'];
    }
}

// Close database connection
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Intern Dashboard | HMS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap');
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f0f4f8;
        }
        .sidebar {
            background: linear-gradient(180deg, #4b5563, #1f2937); /* Dark gray theme for interns */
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
        .card {
            background-color: #ffffff;
            border-radius: 12px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.05);
            padding: 1.5rem;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            transition: transform 0.3s ease-in-out;
        }
        .card:hover {
            transform: translateY(-5px);
        }
        .icon {
            font-size: 2.5rem;
            color: #6b7280;
            transition: color 0.3s ease;
        }
        .card:hover .icon {
            color: #1f2937;
        }
        .chart-container {
            height: 300px;
            background-color: #ffffff;
            border-radius: 12px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.05);
            padding: 1.5rem;
            transition: transform 0.3s ease;
        }
        .chart-container:hover {
            transform: translateY(-5px);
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
            <a href="intern_dashboard.php" class="nav-link active">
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
            <a href="intern_settings.php" class="nav-link">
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
        <header class="flex flex-col sm:flex-row justify-between items-center mb-8">
            <h2 class="text-3xl font-bold text-gray-800">Welcome, <?php echo $full_name; ?>!</h2>
        </header>

        <!-- Stats Cards -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-8">
            <!-- Total Patients Card -->
            <div class="card">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-gray-500 font-semibold uppercase text-sm">Total Patients</h3>
                        <p class="text-3xl font-bold text-gray-900 mt-1"><?php echo $total_patients; ?></p>
                    </div>
                    <i class="fas fa-procedures icon text-gray-400"></i>
                </div>
            </div>

            <!-- Admitted Patients Card -->
            <div class="card">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-gray-500 font-semibold uppercase text-sm">Admitted</h3>
                        <p class="text-3xl font-bold text-gray-900 mt-1"><?php echo $admitted_patients; ?></p>
                    </div>
                    <i class="fas fa-bed icon text-gray-400"></i>
                </div>
            </div>

            <!-- Transfer to Another Ward Card -->
            <div class="card">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-gray-500 font-semibold uppercase text-sm">Transfer to Another Ward</h3>
                        <p class="text-3xl font-bold text-gray-900 mt-1"><?php echo $transfer_patients; ?></p>
                    </div>
                    <i class="fas fa-user-check icon text-gray-400"></i>
                </div>
            </div>
        </div>

        <!-- Charts Section -->
        <div class="grid grid-cols-1 gap-6">
            <div class="chart-container">
                <h3 class="text-xl font-semibold text-gray-800 mb-4">Patient Registrations by Month</h3>
                <canvas id="patientsChart"></canvas>
            </div>
        </div>
    </main>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const ctx = document.getElementById('patientsChart').getContext('2d');
        const patientsByMonth = <?php echo json_encode($patients_by_month); ?>;

        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: Object.keys(patientsByMonth),
                datasets: [{
                    label: 'Patients Registered',
                    data: Object.values(patientsByMonth),
                    backgroundColor: 'rgba(75, 85, 99, 0.7)',
                    borderColor: '#1f2937',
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