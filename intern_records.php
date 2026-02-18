<?php
// intern_records.php - Medical Records Page for Interns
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

    // Fetch all patients for the table
    $patients_data = [];
    $stmt_patients_all = $conn->prepare("SELECT * FROM patients ORDER BY name ASC");
    $stmt_patients_all->execute();
    $result_patients_all = $stmt_patients_all->get_result();
    while ($row = $result_patients_all->fetch_assoc()) {
        $patients_data[] = $row;
    }
    $stmt_patients_all->close();

    // --- FETCH THEATER LIST DATA ---
    $theater_list = [];
    $sql_theater_list = "SELECT t.id, t.patient_id, t.procedure_name, t.indication, t.surgeon, t.time_of_operation, p.name AS patient_name
                         FROM theater_list t
                         JOIN patients p ON t.patient_id = p.id
                         ORDER BY t.time_of_operation DESC";
    $result_theater_list = $conn->query($sql_theater_list);
    if ($result_theater_list->num_rows > 0) {
        while($row = $result_theater_list->fetch_assoc()) {
            $theater_list[] = $row;
        }
    }

} catch (Exception $e) {
    $message = "Database Error: " . $e->getMessage();
}

$conn->close();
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
            transition: transform 0.3s ease-in-out;
            cursor: pointer;
        }
        .card:hover {
            transform: translateY(-5px);
        }
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            display: none;
            justify-content: center;
            align-items: center;
            z-index: 50;
            opacity: 0;
            transition: opacity 0.3s ease;
        }
        .modal-overlay.active {
            display: flex;
            opacity: 1;
        }
        .modal-content {
            background-color: white;
            padding: 2rem;
            border-radius: 12px;
            width: 90%;
            max-width: 450px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
            transform: translateY(-20px);
            opacity: 0;
            transition: all 0.3s ease;
        }
        .modal-overlay.active .modal-content {
            transform: translateY(0);
            opacity: 1;
        }
        .action-card {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 2rem;
            text-align: center;
            height: 100%;
        }
        .action-icon {
            font-size: 3.5rem;
            margin-bottom: 1rem;
            color: #6b7280; 
            display: block !important;
            transition: color 0.3s ease;
        }
        .card:hover .action-icon {
            color: #1f2937; 
        .icon-container {
            height: 80px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 1rem;
        }
        .theater-table-container {
            margin-top: 2rem;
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
            <a href="intern_records.php" class="nav-link active">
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
        <header class="flex justify-between items-center mb-8">
            <h2 class="text-3xl font-bold text-gray-800">Medical Records</h2>
        </header>

        <!-- Charts Section -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
            <!-- Patient Status Pie Chart -->
            <div id="patientsChartCard" class="card p-6">
                <h3 class="text-xl font-semibold text-gray-800 mb-4">Patient Status</h3>
                <div class="h-64 flex items-center justify-center">
                    <canvas id="patientPieChart"></canvas>
                </div>
            </div>
            
            <!-- Theater Details Card -->
            <div class="card p-6">
                <h3 class="text-xl font-semibold text-gray-800 mb-4">Theater Details</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                    <!-- Add to Theater List Card -->
                    <div class="card cursor-pointer" onclick="handleAddTheater()">
                        <div class="action-card">
                            <div class="icon-container">
                                <i class="fas fa-plus-square action-icon"></i>
                            </div>
                            <h2 class="text-xl font-semibold text-gray-700">Add to Theater List</h2>
                        </div>
                    </div>
                    
                    <!-- View Booked Patients Card -->
                    <div class="card cursor-pointer" onclick="toggleTheaterTable()">
                        <div class="action-card">
                            <div class="icon-container">
                                <i class="fas fa-list action-icon"></i>
                            </div>
                            <h2 class="text-xl font-semibold text-gray-700">View Booked Patients</h2>
                        </div>
                    </div>
                </div>

                <div class="mt-4">
                    <h3 class="text-lg font-semibold text-gray-700 mb-2">Upcoming Procedures</h3>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Patient</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Procedure</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Time</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <?php 
                                $upcoming_procedures = array_slice($theater_list, 0, 3);
                                foreach ($upcoming_procedures as $procedure): ?>
                                <tr>
                                    <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($procedure['patient_name']); ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($procedure['procedure_name']); ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars(date('M d, Y h:i A', strtotime($procedure['time_of_operation']))); ?></td>
                                </tr>
                                <?php endforeach; ?>
                                <?php if (empty($upcoming_procedures)): ?>
                                <tr>
                                    <td colspan="3" class="px-6 py-4 text-center text-gray-500">No upcoming procedures</td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Theater List Table (Initially Hidden) -->
        <div id="theaterTableContainer" class="theater-table-container hidden">
            <div class="card p-6">
                <h2 class="text-2xl font-semibold text-gray-700 mb-4">Theater List</h2>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Patient Name</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Patient ID</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Procedure</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Indication</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Surgeon</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Time of Operation</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php foreach ($theater_list as $theater): ?>
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($theater['patient_name']); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($theater['patient_id']); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($theater['procedure_name']); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($theater['indication']); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($theater['surgeon']); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars(date('M d, Y h:i A', strtotime($theater['time_of_operation']))); ?></td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (empty($theater_list)): ?>
                            <tr>
                                <td colspan="6" class="px-6 py-4 text-center text-gray-500">No theater list entries found</td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Patients Table Section (Initially Hidden) -->
        <div id="patientsTableContainer" class="hidden transition-all duration-500 card p-4 mb-8">
            <h2 class="text-2xl font-semibold text-gray-700 mb-4">Patients</h2>
            <div class="overflow-x-auto">
                <table class="min-w-full bg-white rounded-lg shadow-md">
                    <thead>
                        <tr class="bg-gray-200 text-gray-600 uppercase text-sm leading-normal">
                            <th class="py-3 px-6 text-left">ID</th>
                            <th class="py-3 px-6 text-left">Name</th>
                            <th class="py-3 px-6 text-left">Age</th>
                            <th class="py-3 px-6 text-left">Diagnosis</th>
                            <th class="py-3 px-6 text-left">Status</th>
                            <th class="py-3 px-6 text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="text-gray-600 text-sm font-light">
                        <?php foreach ($patients_data as $patient): ?>
                            <tr class="border-b border-gray-200 hover:bg-gray-100 patient-row" data-patient='<?php echo json_encode($patient); ?>'>
                                <td class="py-3 px-6 text-left whitespace-nowrap"><?php echo htmlspecialchars($patient['id']); ?></td>
                                <td class="py-3 px-6 text-left"><?php echo htmlspecialchars($patient['name']); ?></td>
                                <td class="py-3 px-6 text-left"><?php echo htmlspecialchars($patient['age']); ?></td>
                                <td class="py-3 px-6 text-left"><?php echo htmlspecialchars($patient['diagnosis']); ?></td>
                                <td class="py-3 px-6 text-left">
                                    <span class="px-2 py-1 font-semibold leading-tight rounded-full
                                    <?php
                                        if ($patient['status'] === 'admitted') echo 'bg-blue-200 text-blue-800';
                                        if ($patient['status'] === 'discharged') echo 'bg-green-200 text-green-800';
                                        if ($patient['status'] === 'transfer to another ward') echo 'bg-yellow-200 text-yellow-800';
                                    ?>">
                                    <?php echo htmlspecialchars(ucfirst($patient['status'])); ?>
                                    </span>
                                </td>
                                <td class="py-3 px-6 text-center">
                                    <button onclick="openPatientModal(this)" class="bg-blue-500 hover:bg-blue-600 text-white font-bold py-1 px-3 rounded-full text-xs transition duration-300">
                                        View
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>

<!-- Patient Details Modal -->
<div id="patientModal" class="modal-overlay">
    <div class="modal-content">
        <h3 class="text-2xl font-bold mb-4">Patient Details</h3>
        <div id="patientDetails" class="space-y-2 text-gray-700">
            <!-- Details will be populated by JavaScript -->
        </div>
        <button onclick="closeModal('patientModal')" class="mt-6 w-full py-2 px-4 rounded-full bg-red-500 text-white hover:bg-red-600 transition">Close</button>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Patient Status Pie Chart
        const patientCtx = document.getElementById('patientPieChart').getContext('2d');
        const patientData = <?php echo json_encode(array_values($patient_counts)); ?>;
        const patientLabels = ['Admitted', 'Discharged', 'Transfer to Another Ward'];

        const backgroundColors = [
            'rgba(31, 41, 55, 0.7)',  // Admitted - dark gray
            'rgba(156, 163, 175, 0.7)', // Discharged - lighter gray
            'rgba(107, 114, 128, 0.7)'  // Transfer to Another Ward - medium gray
        ];
        
        new Chart(patientCtx, {
            type: 'pie',
            data: {
                labels: patientLabels,
                datasets: [{
                    data: patientData,
                    backgroundColor: backgroundColors,
                    hoverOffset: 16,
                    borderWidth: 2,
                    borderColor: 'white'
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'top',
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                let label = context.label || '';
                                if (label) {
                                    label += ': ';
                                }
                                if (context.parsed !== null) {
                                    label += context.parsed;
                                }
                                return label;
                            }
                        }
                    }
                },
                animation: {
                    animateScale: true,
                    animateRotate: true
                }
            }
        });

        // Handle card clicks to show tables
        document.getElementById('patientsChartCard').addEventListener('click', () => {
            const table = document.getElementById('patientsTableContainer');
            table.classList.toggle('hidden');
            if (!table.classList.contains('hidden')) {
                window.scrollTo({
                    top: table.offsetTop,
                    behavior: 'smooth'
                });
            }
        });

        // Function to toggle theater table visibility
        window.toggleTheaterTable = function() {
            const theaterTableContainer = document.getElementById('theaterTableContainer');
            theaterTableContainer.classList.toggle('hidden');
            
            if (!theaterTableContainer.classList.contains('hidden')) {
                // Scroll to the table if it's being shown
                theaterTableContainer.scrollIntoView({ behavior: 'smooth' });
            }
        };

        // Function to handle Add to Theater button click
        window.handleAddTheater = function() {
            alert("This feature is only available to doctors. Please contact a doctor to add patients to the theater list.");
        };

        // Modal Functions
        window.openPatientModal = function(button) {
            const row = button.closest('.patient-row');
            const patient = JSON.parse(row.dataset.patient);
            const detailsContainer = document.getElementById('patientDetails');
            detailsContainer.innerHTML = ''; // Clear previous content

            // Display only the relevant fields
            const fieldsToShow = ['id', 'name', 'age', 'diagnosis', 'plan', 'complication', 'status', 'reg_date'];
            
            fieldsToShow.forEach(key => {
                if (patient.hasOwnProperty(key)) {
                    const detailElement = document.createElement('p');
                    detailElement.innerHTML = `<span class="font-bold">${key.replace(/_/g, ' ').toUpperCase()}:</span> ${patient[key] || 'Not specified'}`;
                    detailsContainer.appendChild(detailElement);
                }
            });
            document.getElementById('patientModal').style.display = 'flex';
        };

        window.closeModal = function(modalId) {
            document.getElementById(modalId).style.display = 'none';
        };

        // Close modal if clicked outside
        window.onclick = function(event) {
            const patientModal = document.getElementById('patientModal');
            if (event.target == patientModal) {
                closeModal('patientModal');
            }
        }
    });
</script>
</body>
</html>