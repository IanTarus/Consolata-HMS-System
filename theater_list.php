<?php
// theater_list.php - Theater List Management Page
session_start();
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'doctor') {
    header("Location: login.php");
    exit;
}
if (!isset($_SESSION['user_id'])) {
    die("Session error: User ID not found. Please login again.");
}
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: login.php");
    exit;
}

$full_name = htmlspecialchars($_SESSION['full_name'] ?? 'Doctor');
$doctor_id = $_SESSION['user_id'];

require 'db.php';

// Handle form submissions for adding, editing, and deleting theater list entries
$message = '';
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

// Fetch theater list data for display
$sql_theater_list = "SELECT t.id, t.patient_id, t.procedure_name, t.indication, t.surgeon, t.time_of_operation, p.name AS patient_name
                     FROM theater_list t
                     JOIN patients p ON t.patient_id = p.id
                     ORDER BY t.time_of_operation DESC";
$result_theater_list = $conn->query($sql_theater_list);
$theater_list = [];
if ($result_theater_list->num_rows > 0) {
    while($row = $result_theater_list->fetch_assoc()) {
        $theater_list[] = $row;
    }
}

// Fetch patients for the dropdown menu (for autocomplete)
$sql_patients_dropdown = "SELECT id, name FROM patients";
$result_patients_dropdown = $conn->query($sql_patients_dropdown);
$patients_dropdown = [];
if ($result_patients_dropdown->num_rows > 0) {
    while($row = $result_patients_dropdown->fetch_assoc()) {
        $patients_dropdown[] = $row;
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Theater List | Consolata Surgical Ward HMS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap');
        body { font-family: 'Inter', sans-serif; }
        .sidebar {
            background: linear-gradient(180deg, #10b981, #059669);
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
            cursor: pointer;
            transition: transform 0.2s ease;
        }
        .card:hover {
            transform: translateY(-5px);
        }
        .modal {
            display: none;
            position: fixed;
            z-index: 100;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            overflow: auto;
            background-color: rgba(0,0,0,0.4);
            backdrop-filter: blur(5px);
            justify-content: center;
            align-items: center;
        }
        .modal-content {
            background-color: #fefefe;
            padding: 1.5rem;
            border-radius: 12px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.3);
            width: 90%;
            max-width: 600px;
            max-height: 90vh;
            overflow-y: auto;
            position: relative;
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
<body class="flex bg-slate-100 text-gray-800">
    <!-- Sidebar -->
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
            <a href="theater_list.php" class="nav-link active">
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

    <!-- Main Content -->
    <main class="main-content flex-1">
        <h1 class="text-3xl font-bold text-gray-800 mb-6">Theater List Management</h1>
        <?php if (!empty($message)): ?>
            <div class="message <?php echo strpos($message, 'Error') !== false ? 'error' : ''; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-8">
            <div id="addTheaterCard" class="card">
                <div class="action-card">
                    <div class="icon-container">
                        <i class="fas fa-plus-square action-icon"></i>
                    </div>
                    <h2 class="text-xl font-semibold text-gray-700">Add to Theater List</h2>
                </div>
            </div>
            
            <div id="viewTheaterCard" class="card">
                <div class="action-card">
                    <div class="icon-container">
                        <i class="fas fa-list action-icon"></i>
                    </div>
                    <h2 class="text-xl font-semibold text-gray-700">View Booked Patients</h2>
                </div>
            </div>

            <div class="card p-6">
                <h2 class="text-xl font-semibold text-gray-700 mb-4 text-center">Theater Schedule</h2>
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
        
        <!-- Theater List Table Card (Initially Hidden) -->
        <div id="theaterTableContainer" class="card hidden p-6">
            <h2 class="text-2xl font-semibold text-gray-700 mb-4">Theater List Data</h2>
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
                                <button onclick="openEditModal(this)" class="text-indigo-600 hover:text-indigo-900 mr-2">Edit</button>
                                <form method="POST" class="inline-block" onsubmit="return confirm('Are you sure you want to delete this theater list entry?');">
                                    <input type="hidden" name="action" value="delete_theater">
                                    <input type="hidden" name="id" value="<?php echo $theater['id']; ?>">
                                    <button type="submit" class="text-red-600 hover:text-red-900">Delete</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Add/Edit Theater List Modal -->
        <div id="theaterModal" class="modal">
            <div class="modal-content">
                <span class="close-btn" onclick="closeModal()">&times;</span>
                <h2 class="text-2xl font-bold mb-4 text-center" id="modalTitle">Add to Theater List</h2>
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
                    
                    <button type="submit" class="w-full bg-teal-600 text-white font-bold py-2 px-4 rounded-md hover:bg-teal-700 transition duration-300 mt-4">Save Entry</button>
                </form>
            </div>
        </div>

    </main>

    <script>
        // Modal functionality
        const modal = document.getElementById('theaterModal');
        const addTheaterCard = document.getElementById('addTheaterCard');
        const viewTheaterCard = document.getElementById('viewTheaterCard');
        const theaterTableContainer = document.getElementById('theaterTableContainer');
        const modalTitle = document.getElementById('modalTitle');
        const actionType = document.getElementById('actionType');
        const theaterId = document.getElementById('theaterId');
        
        const formFields = {
            patient_name: document.getElementById('patient_name'),
            procedure_name: document.getElementById('procedure_name'),
            indication: document.getElementById('indication'),
            surgeon: document.getElementById('surgeon'),
            time_of_operation: document.getElementById('time_of_operation'),
        };

        // Patient suggestions functionality
        const patientSuggestions = document.getElementById('patient_suggestions');
        const patientSuggestionItems = patientSuggestions.querySelectorAll('.patient-suggestion');
        
        formFields.patient_name.addEventListener('focus', () => {
            patientSuggestions.style.display = 'block';
            filterPatients();
        });
        
        formFields.patient_name.addEventListener('input', () => {
            filterPatients();
        });
        
        formFields.patient_name.addEventListener('blur', () => {
            // Hide suggestions after a short delay to allow click event to fire
            setTimeout(() => {
                patientSuggestions.style.display = 'none';
            }, 200);
        });
        
        // Add click event to each patient suggestion
        patientSuggestionItems.forEach(suggestion => {
            suggestion.addEventListener('mousedown', (e) => {
                e.preventDefault(); // Prevent blur from hiding suggestions before click is processed
                formFields.patient_name.value = suggestion.getAttribute('data-name');
                patientSuggestions.style.display = 'none';
            });
        });
        
        function filterPatients() {
            const searchTerm = formFields.patient_name.value.toLowerCase();
            
            patientSuggestionItems.forEach(suggestion => {
                const patientName = suggestion.getAttribute('data-name').toLowerCase();
                if (patientName.includes(searchTerm)) {
                    suggestion.style.display = 'block';
                } else {
                    suggestion.style.display = 'none';
                }
            });
        }

        addTheaterCard.addEventListener('click', () => {
            resetForm();
            modalTitle.textContent = 'Add to Theater List';
            actionType.value = 'add_theater';
            modal.style.display = 'flex';
        });

        viewTheaterCard.addEventListener('click', () => {
            theaterTableContainer.classList.toggle('hidden');
            window.scrollTo({
                top: theaterTableContainer.offsetTop,
                behavior: 'smooth'
            });
        });

        function openEditModal(button) {
            const row = button.closest('.theater-row');
            const theaterData = JSON.parse(row.dataset.theater);
            
            modalTitle.textContent = 'Edit Theater List Entry';
            actionType.value = 'edit_theater';
            theaterId.value = theaterData.id;
            
            formFields.patient_name.value = theaterData.patient_name;
            formFields.procedure_name.value = theaterData.procedure_name;
            formFields.indication.value = theaterData.indication;
            formFields.surgeon.value = theaterData.surgeon;
            formFields.time_of_operation.value = theaterData.time_of_operation.replace(' ', 'T').substring(0, 16);

            modal.style.display = 'flex';
        }

        function closeModal() {
            modal.style.display = 'none';
        }

        function resetForm() {
            document.getElementById('theaterForm').reset();
        }

        window.onclick = function(event) {
            if (event.target == modal) {
                closeModal();
            }
        }
    </script>
</body>
</html>