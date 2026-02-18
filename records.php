<?php
// records.php - Medical Records Page
session_start();
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: login.php");
    exit;
}
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: login.php");
    exit;
}
$full_name = htmlspecialchars($_SESSION['full_name'] ?? 'Admin');

require 'db.php';

// --- Theater List Form Handling ---
$message = '';
$message_type = '';
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action'])) {
    try {
        switch ($_POST['action']) {
            case 'add_theater':
                // Validate required fields
                $required = ['patient_name', 'procedure_name', 'indication', 'surgeon', 'time_of_operation'];
                $missing = array_diff($required, array_keys($_POST));
                
                if (!empty($missing)) {
                    throw new Exception("Missing required fields: " . implode(', ', $missing));
                }

                // Sanitize and validate inputs
                $patient_name = htmlspecialchars(trim($_POST['patient_name']));
                $procedure_name = htmlspecialchars(trim($_POST['procedure_name']));
                $indication = htmlspecialchars(trim($_POST['indication']));
                $surgeon = htmlspecialchars(trim($_POST['surgeon']));
                $time_of_operation = date('Y-m-d H:i:s', strtotime($_POST['time_of_operation']));

                if (empty($patient_name)) {
                    throw new Exception("Patient name cannot be empty");
                }

                if (empty($procedure_name)) {
                    throw new Exception("Procedure name cannot be empty");
                }

                if (empty($indication)) {
                    throw new Exception("Indication cannot be empty");
                }

                if (empty($surgeon)) {
                    throw new Exception("Surgeon name cannot be empty");
                }

                if (!$time_of_operation || $time_of_operation < date('Y-m-d H:i:s')) {
                    throw new Exception("Invalid operation time");
                }

                // Check if patient exists, if not create a new patient
                $stmt = $conn->prepare("SELECT id FROM patients WHERE name = ?");
                $stmt->bind_param("s", $patient_name);
                $stmt->execute();
                $result = $stmt->get_result();
                
                if ($result->num_rows > 0) {
                    $row = $result->fetch_assoc();
                    $patient_id = $row['id'];
                } else {
                    // Create new patient
                    $stmt = $conn->prepare("INSERT INTO patients (name, reg_date) VALUES (?, NOW())");
                    $stmt->bind_param("s", $patient_name);
                    if ($stmt->execute()) {
                        $patient_id = $stmt->insert_id;
                    } else {
                        throw new Exception("Failed to create new patient: " . $conn->error);
                    }
                }
                $stmt->close();

                // Insert theater list entry
                $stmt = $conn->prepare("INSERT INTO theater_list (patient_id, procedure_name, indication, surgeon, time_of_operation) VALUES (?, ?, ?, ?, ?)");
                $stmt->bind_param("issss", $patient_id, $procedure_name, $indication, $surgeon, $time_of_operation);
                
                if ($stmt->execute()) {
                    $message = "Theater list entry added successfully!";
                    $message_type = 'success';
                } else {
                    throw new Exception("Database error: " . $conn->error);
                }
                $stmt->close();
                break;

            case 'edit_theater':
                // Validate required fields
                if (!isset($_POST['id']) || !filter_var($_POST['id'], FILTER_VALIDATE_INT)) {
                    throw new Exception("Invalid theater list entry ID");
                }

                $required = ['patient_name', 'procedure_name', 'indication', 'surgeon', 'time_of_operation'];
                $missing = array_diff($required, array_keys($_POST));
                
                if (!empty($missing)) {
                    throw new Exception("Missing required fields: " . implode(', ', $missing));
                }

                // Sanitize and validate inputs
                $id = $_POST['id'];
                $patient_name = htmlspecialchars(trim($_POST['patient_name']));
                $procedure_name = htmlspecialchars(trim($_POST['procedure_name']));
                $indication = htmlspecialchars(trim($_POST['indication']));
                $surgeon = htmlspecialchars(trim($_POST['surgeon']));
                $time_of_operation = date('Y-m-d H:i:s', strtotime($_POST['time_of_operation']));

                if (empty($patient_name)) {
                    throw new Exception("Patient name cannot be empty");
                }

                if (empty($procedure_name)) {
                    throw new Exception("Procedure name cannot be empty");
                }

                if (empty($indication)) {
                    throw new Exception("Indication cannot be empty");
                }

                if (empty($surgeon)) {
                    throw new Exception("Surgeon name cannot be empty");
                }

                if (!$time_of_operation) {
                    throw new Exception("Invalid operation time");
                }

                // Check if patient exists, if not create a new patient
                $stmt = $conn->prepare("SELECT id FROM patients WHERE name = ?");
                $stmt->bind_param("s", $patient_name);
                $stmt->execute();
                $result = $stmt->get_result();
                
                if ($result->num_rows > 0) {
                    $row = $result->fetch_assoc();
                    $patient_id = $row['id'];
                } else {
                    // Create new patient
                    $stmt = $conn->prepare("INSERT INTO patients (name, reg_date) VALUES (?, NOW())");
                    $stmt->bind_param("s", $patient_name);
                    if ($stmt->execute()) {
                        $patient_id = $stmt->insert_id;
                    } else {
                        throw new Exception("Failed to create new patient: " . $conn->error);
                    }
                }
                $stmt->close();

                // Update theater list entry
                $stmt = $conn->prepare("UPDATE theater_list SET patient_id=?, procedure_name=?, indication=?, surgeon=?, time_of_operation=? WHERE id=?");
                $stmt->bind_param("issssi", $patient_id, $procedure_name, $indication, $surgeon, $time_of_operation, $id);
                
                if ($stmt->execute()) {
                    if ($stmt->affected_rows > 0) {
                        $message = "Theater list entry updated successfully!";
                        $message_type = 'success';
                    } else {
                        throw new Exception("No theater list entry found");
                    }
                } else {
                    throw new Exception("Database error: " . $conn->error);
                }
                $stmt->close();
                break;

            case 'delete_theater':
                if (!isset($_POST['id']) || !filter_var($_POST['id'], FILTER_VALIDATE_INT)) {
                    throw new Exception("Invalid theater list entry ID");
                }

                $id = $_POST['id'];

                // Delete theater list entry
                $stmt = $conn->prepare("DELETE FROM theater_list WHERE id = ?");
                $stmt->bind_param("i", $id);
                
                if ($stmt->execute()) {
                    if ($stmt->affected_rows > 0) {
                        $message = "Theater list entry deleted successfully!";
                        $message_type = 'success';
                    } else {
                        throw new Exception("No theater list entry found");
                    }
                } else {
                    throw new Exception("Database error: " . $conn->error);
                }
                $stmt->close();
                break;

            default:
                throw new Exception("Invalid action");
        }
    } catch (Exception $e) {
        $message = $e->getMessage();
        $message_type = 'error';
    }
}

// --- Data Fetching Logic ---
// Fetch all patients data 
$patients_data = [];
$patients_sql = "SELECT * FROM patients";
$patients_result = $conn->query($patients_sql);
if ($patients_result->num_rows > 0) {
    while($row = $patients_result->fetch_assoc()) {
        $patients_data[] = $row;
    }
}

// Fetch theater list data for display 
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

// Fetch patients for the dropdown menu
$sql_patients_dropdown = "SELECT id, name FROM patients";
$result_patients_dropdown = $conn->query($sql_patients_dropdown);
$patients_dropdown = [];
if ($result_patients_dropdown->num_rows > 0) {
    while($row = $result_patients_dropdown->fetch_assoc()) {
        $patients_dropdown[] = $row;
    }
}

// --- Data for Charts ---
// Patient status counts
$patient_status_counts = [
    'admitted' => 0,
    'discharged' => 0,
    'transfer to another ward' => 0
];

foreach ($patients_data as $patient) {
    if (isset($patient['status']) && array_key_exists($patient['status'], $patient_status_counts)) {
        $patient_status_counts[$patient['status']]++;
    }
}
$patient_status_labels = json_encode(array_keys($patient_status_counts));
$patient_status_values = json_encode(array_values($patient_status_counts));

// Close the database connection
$conn->close();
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
            background: linear-gradient(180deg, #1a6fdf, #0d4b97);
            min-height: 100vh;
            width: 250px;
            box-shadow: 4px 0 6px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
        }
        .main-content {
            padding: 2rem;
            flex-grow: 1;
        }
        .nav-link {
            display: flex;
            align-items: center;
            padding: 1rem;
            color: white;
            transition: background-color 0.3s ease;
        }
        .nav-link:hover, .nav-link.active {
            background-color: rgba(255, 255, 255, 0.1);
        }
        .card {
            background-color: #fff;
            padding: 1.5rem;
            border-radius: 1rem;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease;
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
            backdrop-filter: blur(5px);
            display: none;
            justify-content: center;
            align-items: center;
            z-index: 1000;
        }
        .modal-content {
            background-color: white;
            padding: 2rem;
            border-radius: 1rem;
            width: 90%;
            max-width: 600px;
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.2);
            position: relative;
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
            color: #0e7490;
            display: block !important;
        }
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
        .message {
            margin-bottom: 1rem;
            padding: 0.75rem;
            border-radius: 8px;
            text-align: center;
            font-weight: bold;
            color: white;
            background-color: #4caf50;
        }
        .message.error {
            background-color: #f44336;
        }
        .close-btn {
            position: absolute;
            top: 10px;
            right: 15px;
            color: #aaa;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
        }
        .close-btn:hover, .close-btn:focus {
            color: black;
            text-decoration: none;
        }
        #theaterForm label {
            display: block;
            color: #374151;
            font-weight: 700;
            margin-bottom: 0.5rem;
            margin-top: 0.5rem;
        }
        #theaterForm input,
        #theaterForm select,
        #theaterForm textarea {
            width: 100%;
            padding: 0.5rem;
            border: 1px solid #d1d5db;
            border-radius: 0.375rem;
            margin-bottom: 0.5rem;
        }
        #theaterForm textarea {
            min-height: 80px;
        }
        .searchable-input {
            position: relative;
        }
        .patient-suggestions {
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            background: white;
            border: 1px solid #d1d5db;
            border-top: none;
            border-radius: 0 0 0.375rem 0.375rem;
            max-height: 200px;
            overflow-y: auto;
            z-index: 10;
            display: none;
        }
        .patient-suggestion {
            padding: 0.5rem;
            cursor: pointer;
        }
        .patient-suggestion:hover {
            background-color: #f3f4f6;
        }
    </style>
</head>
<body class="bg-gray-100 flex">
    <!-- Sidebar -->
    <aside class="sidebar text-white p-4 flex flex-col items-center">
        <div class="logo-container mb-8">
            <h1 class="text-3xl font-bold">Consolata</h1>
            <p class="text-sm">Surgical Ward HMS</p>
        </div>
        <nav class="flex flex-col flex-grow w-full">
            <a href="index.php" class="nav-link">
                <i class="fas fa-home mr-4"></i>
                Home
            </a>
            <a href="admin_dashboard.php" class="nav-link">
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
            <a href="records.php" class="nav-link active">
                <i class="fas fa-notes-medical mr-4"></i>
                Records
            </a>
            <a href="?logout" class="nav-link mt-auto bg-red-600 hover:bg-red-700">
                <i class="fas fa-sign-out-alt mr-4"></i>
                Logout
            </a>
        </nav>
    </aside>

    <main class="main-content flex-1">
        <h1 class="text-3xl font-bold text-gray-800 mb-6">Medical Records</h1>
        
        <?php if (!empty($message)): ?>
            <div class="message <?php echo $message_type == 'error' ? 'error' : ''; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <!-- Chart Section -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-8 mb-8">
            <!-- Patients Chart Card -->
            <div id="patientsChartCard" class="card fade-in">
                <h2 class="text-xl font-semibold text-gray-700 mb-4">Patient Status</h2>
                <div class="flex justify-center h-64">
                    <canvas id="patientsChart"></canvas>
                </div>
            </div>

            <!-- Theater Details Card -->
            <div class="card fade-in">
                <h2 class="text-xl font-semibold text-gray-700 mb-4">Theater Details</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                    <div class="card cursor-pointer" onclick="openTheaterModal()">
                        <div class="action-card">
                            <div class="icon-container">
                                <i class="fas fa-plus-square action-icon"></i>
                            </div>
                            <h2 class="text-xl font-semibold text-gray-700">Manage Theater List</h2>
                        </div>
                    </div>
                    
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
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php foreach ($theater_list as $theater): ?>
                            <tr class="theater-row" data-theater='<?php echo json_encode($theater); ?>'>
                                <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($theater['patient_name']); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($theater['patient_id']); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($theater['procedure_name']); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($theater['indication']); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($theater['surgeon']); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars(date('M d, Y h:i A', strtotime($theater['time_of_operation']))); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                    <button onclick="openEditTheaterModal(this)" class="text-indigo-600 hover:text-indigo-900 mr-2">Edit</button>
                                    <form method="POST" class="inline-block" onsubmit="return confirm('Are you sure you want to delete this theater list entry?');">
                                        <input type="hidden" name="action" value="delete_theater">
                                        <input type="hidden" name="id" value="<?php echo $theater['id']; ?>">
                                        <button type="submit" class="text-red-600 hover:text-red-900">Delete</button>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (empty($theater_list)): ?>
                            <tr>
                                <td colspan="7" class="px-6 py-4 text-center text-gray-500">No theater list entries found</td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Patients Table Section -->
        <div id="patientsTableContainer" class="hidden transition-all duration-500 card p-4 mb-8">
            <h2 class="text-2xl font-semibold text-gray-700 mb-4">Patients</h2>
            <div class="overflow-x-auto">
                <table class="min-w-full bg-white rounded-lg shadow-md">
                    <thead>
                        <tr class="bg-gray-200 text-gray-600 uppercase text-sm leading-normal">
                            <th class="py-3 px-6 text-left">ID</th>
                            <th class="py-3 px-6 text-left">Name</th>
                            <th class="py-3 px-6 text-left">Status</th>
                            <th class="py-3 px-6 text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="text-gray-600 text-sm font-light">
                        <?php foreach ($patients_data as $patient): ?>
                            <tr class="border-b border-gray-200 hover:bg-gray-100 patient-row" data-patient='<?php echo json_encode($patient); ?>'>
                                <td class="py-3 px-6 text-left whitespace-nowrap"><?php echo htmlspecialchars($patient['id']); ?></td>
                                <td class="py-3 px-6 text-left"><?php echo htmlspecialchars($patient['name']); ?></td>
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

    <!-- Theater List Modal -->
    <div id="theaterModal" class="modal-overlay">
        <div class="modal-content">
            <span class="close-btn" onclick="closeTheaterModal()">&times;</span>
            <h3 class="text-2xl font-bold mb-4 text-center" id="theaterModalTitle">Add to Theater List</h3>
            <form id="theaterForm" method="POST">
                <input type="hidden" id="theaterId" name="id">
                <input type="hidden" id="actionType" name="action" value="add_theater">
                
                <div class="searchable-input">
                    <label for="patient_name">Patient Name</label>
                    <input type="text" id="patient_name" name="patient_name" placeholder="Enter patient name" required>
                    <div class="patient-suggestions" id="patient_suggestions">
                        <?php foreach ($patients_dropdown as $patient): ?>
                            <div class="patient-suggestion" data-name="<?php echo htmlspecialchars($patient['name']); ?>">
                                <?php echo htmlspecialchars($patient['name']); ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div>
                    <label for="procedure_name">Procedure</label>
                    <input type="text" id="procedure_name" name="procedure_name" required>
                </div>

                <div>
                    <label for="indication">Indication</label>
                    <textarea id="indication" name="indication" rows="3" required></textarea>
                </div>

                <div>
                    <label for="surgeon">Surgeon</label>
                    <input type="text" id="surgeon" name="surgeon" required>
                </div>

                <div>
                    <label for="time_of_operation">Time of Operation</label>
                    <input type="datetime-local" id="time_of_operation" name="time_of_operation" required>
                </div>
                
                <button type="submit" class="w-full bg-blue-500 text-white font-bold py-2 px-4 rounded-md hover:bg-blue-600 transition duration-300 mt-4">Save Entry</button>
            </form>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Setup Patient Chart
            const patientsCtx = document.getElementById('patientsChart').getContext('2d');
            const patientsChart = new Chart(patientsCtx, {
                type: 'pie',
                data: {
                    labels: <?php echo $patient_status_labels; ?>,
                    datasets: [{
                        data: <?php echo $patient_status_values; ?>,
                        backgroundColor: [
                            'rgb(59, 130, 246)', // Blue for Admitted
                            'rgb(16, 185, 129)',  // Green for Discharged
                            'rgb(250, 204, 21)'   // Yellow for Transfer to Another Ward
                        ],
                        hoverOffset: 4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'top',
                        }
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

            // Theater Modal Functions
            window.openTheaterModal = function() {
                resetTheaterForm();
                document.getElementById('theaterModalTitle').textContent = 'Add to Theater List';
                document.getElementById('actionType').value = 'add_theater';
                document.getElementById('theaterModal').style.display = 'flex';
            };

            window.openEditTheaterModal = function(button) {
                const row = button.closest('.theater-row');
                const theaterData = JSON.parse(row.dataset.theater);
                
                document.getElementById('theaterModalTitle').textContent = 'Edit Theater List Entry';
                document.getElementById('actionType').value = 'edit_theater';
                document.getElementById('theaterId').value = theaterData.id;
                
                document.getElementById('patient_name').value = theaterData.patient_name;
                document.getElementById('procedure_name').value = theaterData.procedure_name;
                document.getElementById('indication').value = theaterData.indication;
                document.getElementById('surgeon').value = theaterData.surgeon;
                // Format the datetime-local input
                const timeOfOperation = theaterData.time_of_operation.replace(' ', 'T').substring(0, 16);
                document.getElementById('time_of_operation').value = timeOfOperation;

                document.getElementById('theaterModal').style.display = 'flex';
            };

            window.closeTheaterModal = function() {
                document.getElementById('theaterModal').style.display = 'none';
            };

            window.resetTheaterForm = function() {
                document.getElementById('theaterForm').reset();
            };

            // Patient suggestions functionality
            const patientNameInput = document.getElementById('patient_name');
            const patientSuggestions = document.getElementById('patient_suggestions');
            const patientSuggestionItems = patientSuggestions.querySelectorAll('.patient-suggestion');
            
            patientNameInput.addEventListener('focus', () => {
                patientSuggestions.style.display = 'block';
                filterPatients();
            });
            
            patientNameInput.addEventListener('input', () => {
                filterPatients();
            });
            
            patientNameInput.addEventListener('blur', () => {
                // Hide suggestions after a short delay to allow click event to fire
                setTimeout(() => {
                    patientSuggestions.style.display = 'none';
                }, 200);
            });
            
            // Add click event to each patient suggestion
            patientSuggestionItems.forEach(suggestion => {
                suggestion.addEventListener('mousedown', (e) => {
                    e.preventDefault(); // Prevent blur from hiding suggestions before click is processed
                    patientNameInput.value = suggestion.getAttribute('data-name');
                    patientSuggestions.style.display = 'none';
                });
            });
            
            function filterPatients() {
                const searchTerm = patientNameInput.value.toLowerCase();
                
                patientSuggestionItems.forEach(suggestion => {
                    const patientName = suggestion.getAttribute('data-name').toLowerCase();
                    if (patientName.includes(searchTerm)) {
                        suggestion.style.display = 'block';
                    } else {
                        suggestion.style.display = 'none';
                    }
                });
            }

            // Close modal if clicked outside
            window.onclick = function(event) {
                const patientModal = document.getElementById('patientModal');
                if (event.target == patientModal) {
                    closeModal('patientModal');
                }
                const theaterModal = document.getElementById('theaterModal');
                if (event.target == theaterModal) {
                    closeTheaterModal();
                }
            }
        });
    </script>
</body>
</html>