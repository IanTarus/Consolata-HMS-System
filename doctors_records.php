<?php
// doctors_records.php - Medical Records Page for Doctors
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

// Include the database connection file
require 'db.php';

// Initialize a variable for messages
$message = '';

try {
    // --- FETCH DATA FOR PIE CHARTS ---
    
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

    // Fetch theater list counts by status (replacing appointments)
    $stmt_theater = $conn->prepare("SELECT 
        SUM(CASE WHEN time_of_operation > NOW() THEN 1 ELSE 0 END) as 'Upcoming',
        SUM(CASE WHEN time_of_operation <= NOW() THEN 1 ELSE 0 END) as 'Completed'
        FROM theater_list");
    $stmt_theater->execute();
    $result_theater = $stmt_theater->get_result();

    $theater_counts = [
        'Upcoming' => 0,
        'Completed' => 0,
    ];
    if ($row = $result_theater->fetch_assoc()) {
        $theater_counts['Upcoming'] = $row['Upcoming'];
        $theater_counts['Completed'] = $row['Completed'];
    }
    $total_theater = array_sum($theater_counts);

    $stmt_theater->close();

    // --- FETCH DATA FOR TABLES ---

    // Fetch all patients for the table
    $patients_data = [];
    $stmt_patients_all = $conn->prepare("SELECT * FROM patients ORDER BY name ASC");
    $stmt_patients_all->execute();
    $result_patients_all = $stmt_patients_all->get_result();
    while ($row = $result_patients_all->fetch_assoc()) {
        $patients_data[] = $row;
    }
    $stmt_patients_all->close();

    // Fetch all theater list entries for the table (replacing appointments)
    $theater_data = [];
    $stmt_theater_all = $conn->prepare("SELECT t.*, p.name AS patient_name FROM theater_list t JOIN patients p ON t.patient_id = p.id ORDER BY t.time_of_operation DESC");
    $stmt_theater_all->execute();
    $result_theater_all = $stmt_theater_all->get_result();
    while ($row = $result_theater_all->fetch_assoc()) {
        $theater_data[] = $row;
    }
    $stmt_theater_all->close();

} catch (Exception $e) {
    $message = "Database Error: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Medical Records | Consolata Surgical Ward HMS</title>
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
            background-color: #f3f4f6;
            padding: 2rem;
        }
        .nav-link {
            display: flex;
            align-items: center;
            padding: 1rem 1.5rem;
            color: #d1fae5;
            transition: all 0.3s ease;
        }
        .nav-link:hover, .nav-link.active {
            background-color: #059669;
            color: white;
            border-radius: 8px;
        }
        .card {
            background-color: white;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
            padding: 2rem;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            cursor: pointer;
        }
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.12);
        }
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.6);
            backdrop-filter: blur(8px);
            display: none;
            justify-content: center;
            align-items: center;
            z-index: 50;
        }
        .modal-overlay.active {
            display: flex;
        }
        .modal-content {
            background-color: white;
            border-radius: 12px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
            padding: 2rem;
            max-width: 600px;
            width: 90%;
            transform: scale(0.9);
            opacity: 0;
            transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        }
        .modal-overlay.active .modal-content {
            transform: scale(1);
            opacity: 1;
        }
        .close-btn {
            position: absolute;
            top: 1rem;
            right: 1rem;
            background: none;
            border: none;
            font-size: 1.5rem;
            color: #6b7280;
            cursor: pointer;
        }
        .table-container {
            transition: max-height 0.5s ease-out, opacity 0.5s ease-out;
            overflow: hidden;
            max-height: 0;
            opacity: 0;
        }
        .table-container.active {
            max-height: 2000px; 
            opacity: 1;
        }
    </style>
</head>
<body class="bg-gray-100 flex h-screen">

    <!-- Sidebar -->
    <aside class="sidebar text-white p-6 flex flex-col items-center">
        <div class="logo-container mb-10">
            <h1 class="text-3xl font-bold text-white">HMS</h1>
        </div>
        <nav class="flex flex-col space-y-4 w-full">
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
            <a href="doctors_records.php" class="nav-link active">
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

    <main class="main-content flex-1 overflow-y-auto">
        <h1 class="text-3xl font-bold text-gray-800 mb-6">Medical Records</h1>

        <?php if (!empty($message)): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-6" role="alert">
                <span class="block sm:inline"><?php echo $message; ?></span>
            </div>
        <?php endif; ?>
        
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
            <!-- Patient Status Card -->
            <div id="patients-chart-card" class="card flex flex-col items-center justify-center">
                <h2 class="text-xl font-semibold text-gray-700 mb-4">Patient Status Breakdown</h2>
                <div class="h-64 w-full">
                    <canvas id="patientPieChart"></canvas>
                </div>
            </div>

            <!-- Theater List Status Card (replacing appointments) -->
            <div id="theater-chart-card" class="card flex flex-col items-center justify-center">
                <h2 class="text-xl font-semibold text-gray-700 mb-4">Theater List Status Breakdown</h2>
                <div class="h-64 w-full">
                    <canvas id="theaterPieChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Patients Table Container -->
        <div id="patient-table-container" class="bg-white rounded-xl shadow-lg p-8 mb-8 hidden table-container">
            <h2 class="text-2xl font-semibold text-gray-700 mb-4">Patients</h2>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Patient Name</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Registration Date</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php foreach ($patients_data as $patient): ?>
                            <tr data-patient='<?php echo json_encode($patient); ?>' class="patient-row hover:bg-gray-50">
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900"><?php echo htmlspecialchars($patient['name']); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo htmlspecialchars($patient['status']); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo date('Y-m-d', strtotime($patient['reg_date'])); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                    <button onclick="showFullData('patient', this)" class="bg-indigo-500 hover:bg-indigo-600 text-white font-bold py-2 px-4 rounded-full transition duration-300 ease-in-out transform hover:scale-105">
                                        View Full Data
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Theater List Table Container  -->
        <div id="theater-table-container" class="bg-white rounded-xl shadow-lg p-8 hidden table-container">
            <h2 class="text-2xl font-semibold text-gray-700 mb-4">Theater List</h2>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Patient Name</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Procedure</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Indication</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Surgeon</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Time of Operation</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php foreach ($theater_data as $theater): ?>
                            <tr data-theater='<?php echo json_encode($theater); ?>' class="theater-row hover:bg-gray-50">
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900"><?php echo htmlspecialchars($theater['patient_name']); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo htmlspecialchars($theater['procedure_name']); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo htmlspecialchars($theater['indication']); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo htmlspecialchars($theater['surgeon']); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo date('Y-m-d H:i', strtotime($theater['time_of_operation'])); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                    <button onclick="showFullData('theater', this)" class="bg-indigo-500 hover:bg-indigo-600 text-white font-bold py-2 px-4 rounded-full transition duration-300 ease-in-out transform hover:scale-105">
                                        View Full Data
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </main>

    <!-- Full Data Modal -->
    <div id="data-modal-overlay" class="modal-overlay">
        <div id="data-modal-content" class="modal-content relative">
            <button id="close-modal" class="close-btn">&times;</button>
            <h3 id="modal-title" class="text-2xl font-bold text-gray-800 mb-4"></h3>
            <div id="modal-data" class="space-y-4">
                <!-- Data will be populated here by JavaScript -->
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const patientData = <?php echo json_encode(array_values($patient_counts)); ?>;
            const theaterData = <?php echo json_encode(array_values($theater_counts)); ?>;
            const patientTableContainer = document.getElementById('patient-table-container');
            const theaterTableContainer = document.getElementById('theater-table-container');
            const patientChartCard = document.getElementById('patients-chart-card');
            const theaterChartCard = document.getElementById('theater-chart-card');
            const modalOverlay = document.getElementById('data-modal-overlay');
            const modalContent = document.getElementById('data-modal-content');
            const modalTitle = document.getElementById('modal-title');
            const modalData = document.getElementById('modal-data');
            const closeModalBtn = document.getElementById('close-modal');

            // Function to create a pie chart
            const createPieChart = (elementId, data, labels, colors, title) => {
                const ctx = document.getElementById(elementId).getContext('2d');
                new Chart(ctx, {
                    type: 'pie',
                    data: {
                        labels: labels,
                        datasets: [{
                            label: title,
                            data: data,
                            backgroundColor: colors,
                            hoverOffset: 4
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                position: 'top',
                            },
                            tooltip: {
                                callbacks: {
                                    label: function(context) {
                                        const label = context.label || '';
                                        const value = context.parsed || 0;
                                        return `${label}: ${value}`;
                                    }
                                }
                            }
                        }
                    }
                });
            };

            // Patient pie chart data and colors
            const patientLabels = ['Admitted', 'Discharged', 'Transfer to Another Ward'];
            const patientColors = ['#F9A8D4', '#6EE7B7', '#93C5FD'];
            createPieChart('patientPieChart', patientData, patientLabels, patientColors, 'Patient Status');

            // Theater pie chart data and colors 
            const theaterLabels = ['Upcoming', 'Completed'];
            const theaterColors = ['#FCD34D', '#10B981'];
            createPieChart('theaterPieChart', theaterData, theaterLabels, theaterColors, 'Theater List Status');
            
            // Toggle table visibility on card click
            patientChartCard.addEventListener('click', () => {
                patientTableContainer.classList.toggle('hidden');
                patientTableContainer.classList.toggle('active');
            });

            theaterChartCard.addEventListener('click', () => {
                theaterTableContainer.classList.toggle('hidden');
                theaterTableContainer.classList.toggle('active');
            });

            // Function to show full data in modal
            window.showFullData = function(type, button) {
                const row = button.closest(`.${type}-row`);
                const rawData = row.dataset[type];
                const data = JSON.parse(rawData);
                
                modalTitle.textContent = `Full ${type.charAt(0).toUpperCase() + type.slice(1)} Details`;
                modalData.innerHTML = ''; // Clear previous data

                let htmlContent = '';
                if (type === 'patient') {
                    htmlContent += `
                        <div class="flex justify-between items-center"><span class="font-semibold text-gray-600">Name:</span> <span class="text-gray-800">${data.name}</span></div>
                        <div class="flex justify-between items-center"><span class="font-semibold text-gray-600">Age:</span> <span class="text-gray-800">${data.age || 'N/A'}</span></div>
                        <div class="flex justify-between items-center"><span class="font-semibold text-gray-600">Status:</span> <span class="text-gray-800">${data.status}</span></div>
                        <div class="flex justify-between items-center"><span class="font-semibold text-gray-600">Diagnosis:</span> <span class="text-gray-800">${data.diagnosis || 'N/A'}</span></div>
                        <div class="flex justify-between items-center"><span class="font-semibold text-gray-600">Treatment Plan:</span> <span class="text-gray-800">${data.plan || 'N/A'}</span></div>
                        <div class="flex justify-between items-center"><span class="font-semibold text-gray-600">Complications:</span> <span class="text-gray-800">${data.complication || 'N/A'}</span></div>
                        <div class="flex justify-between items-center"><span class="font-semibold text-gray-600">Registration Date:</span> <span class="text-gray-800">${data.reg_date}</span></div>
                    `;
                } else if (type === 'theater') {
                    htmlContent += `
                        <div class="flex justify-between items-center"><span class="font-semibold text-gray-600">Patient:</span> <span class="text-gray-800">${data.patient_name}</span></div>
                        <div class="flex justify-between items-center"><span class="font-semibold text-gray-600">Procedure:</span> <span class="text-gray-800">${data.procedure_name}</span></div>
                        <div class="flex justify-between items-center"><span class="font-semibold text-gray-600">Indication:</span> <span class="text-gray-800">${data.indication}</span></div>
                        <div class="flex justify-between items-center"><span class="font-semibold text-gray-600">Surgeon:</span> <span class="text-gray-800">${data.surgeon}</span></div>
                        <div class="flex justify-between items-center"><span class="font-semibold text-gray-600">Time of Operation:</span> <span class="text-gray-800">${data.time_of_operation}</span></div>
                    `;
                }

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