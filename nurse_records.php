<?php
// nurse_records.php - Medical Records Page for Nurses (View-Only)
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

// Include the database connection file
require 'db.php';

// Initialize a variable for messages
$message = '';

try {
    // --- FETCH DATA FOR PIE CHART ---

    // Fetch patient counts by status
    $stmt_patients = $conn->prepare("SELECT status, COUNT(*) as count FROM patients GROUP BY status");
    $stmt_patients->execute();
    $result_patients = $stmt_patients->get_result();

    $patient_counts = [
        'admitted' => 0,
        'discharged' => 0,
        'transfer to another ward' => 0,
    ];
    while ($row = $result_patients->fetch_assoc()) {
        $patient_counts[$row['status']] = $row['count'];
    }
    $total_patients = array_sum($patient_counts);

    $stmt_patients->close();

    // --- FETCH DATA FOR PATIENT TABLE ---

    // Fetch all patients
    $stmt_all_patients = $conn->prepare("SELECT * FROM patients ORDER BY reg_date DESC");
    $stmt_all_patients->execute();
    $result_all_patients = $stmt_all_patients->get_result();
    $all_patients = [];
    while ($row = $result_all_patients->fetch_assoc()) {
        $all_patients[] = $row;
    }
    $stmt_all_patients->close();

    $conn->close();

} catch (Exception $e) {
    error_log("Database error: " . $e->getMessage());
    $message = "Error: A database connection problem occurred.";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Medical Records | HMS</title>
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
        .card {
            background-color: white;
            padding: 2rem;
            border-radius: 0.75rem;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            transition: transform 0.2s;
        }
        .card:hover {
            transform: translateY(-5px);
        }
        .chart-container {
            height: 300px;
        }
        .data-table-container {
            overflow-x: auto;
        }
        .modal-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            justify-content: center;
            align-items: center;
            z-index: 50;
        }
        .modal-overlay.active {
            display: flex;
        }
        .modal-content {
            background-color: #ffffff;
            padding: 2rem;
            border-radius: 0.75rem;
            width: 90%;
            max-width: 500px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
            position: relative;
        }
    </style>
</head>
<body class="flex min-h-screen">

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
            <a href="nurse_records.php" class="nav-link active">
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

    <main class="main-content flex-grow">
        <header class="flex justify-between items-center mb-8">
            <h2 class="text-3xl font-bold text-gray-800">Medical Records</h2>
            <a href="nurse_dashboard.php" class="bg-gray-300 text-gray-800 px-4 py-2 rounded-lg hover:bg-gray-400 transition-colors duration-300 flex items-center">
                <i class="fas fa-arrow-left mr-2"></i> Back to Dashboard
            </a>
        </header>

        <?php if (!empty($message)): ?>
            <div class="bg-red-100 text-red-700 p-4 rounded-lg mb-6 flex items-center">
                <i class="fas fa-exclamation-circle mr-3"></i>
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <div class="card mb-8">
            <h3 class="text-xl font-semibold text-gray-800 mb-4">Patient Status</h3>
            <div class="chart-container">
                <canvas id="patientStatusChart"></canvas>
            </div>
        </div>

        <div class="card mb-8">
            <h3 class="text-xl font-semibold text-gray-800 mb-4">Patient Records</h3>
            <div class="data-table-container">
                <table class="min-w-full bg-white rounded-lg shadow-md overflow-hidden">
                    <thead class="bg-gray-200 text-gray-600 uppercase text-sm leading-normal">
                        <tr>
                            <th class="py-3 px-6 text-left">ID</th>
                            <th class="py-3 px-6 text-left">Name</th>
                            <th class="py-3 px-6 text-left">Age</th>
                            <th class="py-3 px-6 text-left">Diagnosis</th>
                            <th class="py-3 px-6 text-left">Status</th>
                            <th class="py-3 px-6 text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="text-gray-600 text-sm font-light">
                        <?php if (count($all_patients) > 0): ?>
                            <?php foreach ($all_patients as $patient): ?>
                                <tr class="border-b border-gray-200 hover:bg-gray-100 patient-row" data-patient='<?php echo json_encode($patient); ?>'>
                                    <td class="py-3 px-6 text-left whitespace-nowrap"><?php echo htmlspecialchars($patient['id']); ?></td>
                                    <td class="py-3 px-6 text-left"><?php echo htmlspecialchars($patient['name']); ?></td>
                                    <td class="py-3 px-6 text-left"><?php echo htmlspecialchars($patient['age']); ?></td>
                                    <td class="py-3 px-6 text-left"><?php echo htmlspecialchars($patient['diagnosis']); ?></td>
                                    <td class="py-3 px-6 text-left"><span class="bg-blue-200 text-blue-600 py-1 px-3 rounded-full text-xs"><?php echo htmlspecialchars($patient['status']); ?></span></td>
                                    <td class="py-3 px-6 text-center">
                                        <div class="flex item-center justify-center">
                                            <button onclick="openModal(this, 'patient')" class="w-4 mr-2 transform hover:text-purple-500 hover:scale-110">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="6" class="text-center py-4 text-gray-500">No patient records found.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <div id="modalOverlay" class="modal-overlay">
        <div class="modal-content">
            <button id="closeModalBtn" class="absolute top-4 right-4 text-gray-500 hover:text-gray-800 transition-colors">
                <i class="fas fa-times text-xl"></i>
            </button>
            <h3 id="modalTitle" class="text-2xl font-bold text-gray-800 mb-4">Patient Details</h3>
            <div id="modalData" class="space-y-4">
                </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // Chart.js for patient status
            const patientStatusCtx = document.getElementById('patientStatusChart').getContext('2d');
            const patientCounts = <?php echo json_encode(array_values($patient_counts)); ?>;
            const patientLabels = <?php echo json_encode(array_keys($patient_counts)); ?>;
            new Chart(patientStatusCtx, {
                type: 'doughnut',
                data: {
                    labels: patientLabels,
                    datasets: [{
                        data: patientCounts,
                        backgroundColor: ['#10b981', '#f59e0b', '#3b82f6'],
                        hoverOffset: 4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom',
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    const total = context.dataset.data.reduce((acc, val) => acc + val, 0);
                                    const value = context.parsed;
                                    const percentage = total > 0 ? ((value / total) * 100).toFixed(2) + '%' : '0%';
                                    return `${context.label}: ${value} (${percentage})`;
                                }
                            }
                        }
                    }
                }
            });

            // Modal functionality
            const modalOverlay = document.getElementById('modalOverlay');
            const closeModalBtn = document.getElementById('closeModalBtn');
            const modalData = document.getElementById('modalData');

            window.openModal = function(button) {
                const row = button.closest('.patient-row');
                const data = JSON.parse(row.dataset.patient);

                let htmlContent = `
                    <div class="flex justify-between items-center"><span class="font-semibold text-gray-600">Name:</span> <span class="text-gray-800">${data.name}</span></div>
                    <div class="flex justify-between items-center"><span class="font-semibold text-gray-600">Age:</span> <span class="text-gray-800">${data.age}</span></div>
                    <div class="flex justify-between items-center"><span class="font-semibold text-gray-600">Diagnosis:</span> <span class="text-gray-800">${data.diagnosis}</span></div>
                    <div class="flex justify-between items-center"><span class="font-semibold text-gray-600">Treatment Plan:</span> <span class="text-gray-800">${data.plan}</span></div>
                    <div class="flex justify-between items-center"><span class="font-semibold text-gray-600">Complications:</span> <span class="text-gray-800">${data.complication}</span></div>
                    <div class="flex justify-between items-center"><span class="font-semibold text-gray-600">Status:</span> <span class="text-gray-800">${data.status}</span></div>
                    <div class="flex justify-between items-center"><span class="font-semibold text-gray-600">Registration Date:</span> <span class="text-gray-800">${data.reg_date}</span></div>
                `;

                modalData.innerHTML = htmlContent;
                modalOverlay.classList.add('active');
            }

            // Close modal functionality
            closeModalBtn.addEventListener('click', () => {
                modalOverlay.classList.remove('active');
            });
            window.addEventListener('click', (e) => {
                if (e.target === modalOverlay) {
                    modalOverlay.classList.remove('active');
                }
            });
        });
    </script>
</body>
</html>