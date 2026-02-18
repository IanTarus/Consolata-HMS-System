<?php
// intern_patients.php
session_start();
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'intern') {
    header("Location: login.php");
    exit;
}
$full_name = htmlspecialchars($_SESSION['full_name'] ?? 'Intern');

require 'db.php';

// Handle form submissions for adding, editing, and deleting patients
$message = '';
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'add_patient') {
            $name = $_POST['name'];
            $age = $_POST['age'];
            $diagnosis = $_POST['diagnosis'];
            $plan = $_POST['plan'];
            $complication = $_POST['complication'];
            $status = $_POST['status'];

            $stmt = $conn->prepare("INSERT INTO patients (name, age, diagnosis, plan, complication, status) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("sissss", $name, $age, $diagnosis, $plan, $complication, $status);
            if ($stmt->execute()) {
                $message = "Patient added successfully!";
            } else {
                $message = "Error adding patient: " . $conn->error;
            }
            $stmt->close();
        } elseif ($_POST['action'] === 'edit_patient') {
            $id = $_POST['id'];
            $name = $_POST['name'];
            $age = $_POST['age'];
            $diagnosis = $_POST['diagnosis'];
            $plan = $_POST['plan'];
            $complication = $_POST['complication'];
            $status = $_POST['status'];
            
            $stmt = $conn->prepare("UPDATE patients SET name=?, age=?, diagnosis=?, plan=?, complication=?, status=? WHERE id=?");
            $stmt->bind_param("sissssi", $name, $age, $diagnosis, $plan, $complication, $status, $id);
            if ($stmt->execute()) {
                $message = "Patient updated successfully!";
            } else {
                $message = "Error updating patient: " . $conn->error;
            }
            $stmt->close();
        } elseif ($_POST['action'] === 'delete_patient') {
            $id = $_POST['id'];

            $stmt = $conn->prepare("DELETE FROM patients WHERE id = ?");
            $stmt->bind_param("i", $id);
            if ($stmt->execute()) {
                $message = "Patient deleted successfully!";
            } else {
                $message = "Error deleting patient: " . $conn->error;
            }
            $stmt->close();
        }
    }
}

// Fetch patient data for display
$sql_patients = "SELECT id, name, age, diagnosis, plan, complication, status FROM patients ORDER BY name ASC";
$result_patients = $conn->query($sql_patients);
$patients = [];
if ($result_patients->num_rows > 0) {
    while($row = $result_patients->fetch_assoc()) {
        $patients[] = $row;
    }
}

// Fetch data for the bar graph
$sql_counts = "SELECT status, COUNT(*) as count FROM patients GROUP BY status";
$result_counts = $conn->query($sql_counts);
$patient_status_data = [
    'admitted' => 0,
    'discharged' => 0,
    'transfer to another ward' => 0,
];
if ($result_counts->num_rows > 0) {
    while($row = $result_counts->fetch_assoc()) {
        $patient_status_data[$row['status']] = $row['count'];
    }
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Patients | HMS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap');
        body { font-family: 'Inter', sans-serif; }
        .sidebar {
            background: linear-gradient(180deg, #4b5563, #1f2937); /* Dark gray theme for interns */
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
            border-left: 5px solid #d1d5db;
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
        #patientForm label {
            display: block;
            color: #374151;
            font-weight: 700;
            margin-bottom: 0.5rem;
            margin-top: 0.5rem;
        }
        #patientForm input,
        #patientForm select,
        #patientForm textarea {
            width: 100%;
            padding: 0.5rem;
            border: 1px solid #d1d5db;
            border-radius: 0.375rem;
            margin-bottom: 0.5rem;
        }
        #patientForm textarea {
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
            color: #6b7280; 
            display: block !important;
            transition: color 0.3s ease;
        }
        .card:hover .action-icon {
            color: #1f2937; 
        }
        .icon-container {
            height: 80px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 1rem;
        }
        .patient-table {
            width: 100%;
            border-collapse: collapse;
        }
        .patient-table th, .patient-table td {
            text-align: left;
            padding: 1rem;
            border-bottom: 1px solid #e5e7eb;
        }
        .patient-table th {
            background-color: #e5e7eb;
            color: #4b5563;
        }
        .patient-table tr:hover {
            background-color: #eef2f6;
        }
        .patient-table tr:last-child td {
            border-bottom: none;
        }
    </style>
</head>
<body class="flex bg-slate-100 text-gray-800">
    <!-- Sidebar -->
    <aside class="sidebar text-white p-6 flex flex-col items-center">
        <div class="logo-section mb-10 text-center">
            <h1 class="text-3xl font-bold mb-1">HMS</h1>
            <p class="text-sm font-semibold opacity-75">Intern Panel</p>
        </div>
        <nav class="w-full">
            <a href="intern_dashboard.php" class="nav-link">
                <i class="fas fa-home mr-4"></i>
                Dashboard
            </a>
            <a href="intern_patients.php" class="nav-link active">
                <i class="fas fa-user-injured mr-4"></i>
                Patients
            </a>
            <a href="intern_records.php" class="nav-link">
                <i class="fas fa-notes-medical mr-4"></i>
                Records
            </a>
            <a href="intern_settings.php" class="nav-link">
                <i class="fas fa-cog mr-4"></i>
                Settings
            </a>
            <a href="logout.php" class="nav-link mt-auto bg-red-600 hover:bg-red-700">
                <i class="fas fa-sign-out-alt mr-4"></i>
                Logout
            </a>
        </nav>
    </aside>

    <!-- Main Content -->
    <main class="main-content flex-1">
        <h1 class="text-3xl font-bold text-gray-800 mb-6">Patient Management</h1>
        <?php if (!empty($message)): ?>
            <div class="message <?php echo strpos($message, 'Error') !== false ? 'error' : ''; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-8">
            <div id="addPatientCard" class="card">
                <div class="action-card">
                    <div class="icon-container">
                        <i class="fas fa-user-plus action-icon"></i>
                    </div>
                    <h2 class="text-xl font-semibold text-gray-700">Add New Patient</h2>
                </div>
            </div>
            
            <div id="viewPatientsCard" class="card">
                <div class="action-card">
                    <div class="icon-container">
                        <i class="fas fa-list-alt action-icon"></i>
                    </div>
                    <h2 class="text-xl font-semibold text-gray-700">View Patients</h2>
                </div>
            </div>

            <div class="card p-6">
                <h2 class="text-xl font-semibold text-gray-700 mb-4 text-center">Patient Status Overview</h2>
                <div style="height: 300px;">
                    <canvas id="patientStatusChart"></canvas>
                </div>
            </div>
        </div>
        
        <!-- Patient Table Card (Initially Hidden) -->
        <div id="patientTableContainer" class="card hidden p-6">
            <h2 class="text-2xl font-semibold text-gray-700 mb-4">Patient Data</h2>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Name</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Age</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Diagnosis</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php foreach ($patients as $patient): ?>
                        <tr class="patient-row" data-patient='<?php echo json_encode($patient); ?>'>
                            <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($patient['name']); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($patient['age']); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars(substr($patient['diagnosis'], 0, 30)) . '...'; ?></td>
                            <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($patient['status']); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                <button onclick="openEditModal(this)" class="text-indigo-600 hover:text-indigo-900 mr-2">Edit</button>
                                <form method="POST" class="inline-block" onsubmit="return confirm('Are you sure you want to delete this patient?');">
                                    <input type="hidden" name="action" value="delete_patient">
                                    <input type="hidden" name="id" value="<?php echo $patient['id']; ?>">
                                    <button type="submit" class="text-red-600 hover:text-red-900">Delete</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Add/Edit Patient Modal -->
        <div id="patientModal" class="modal">
            <div class="modal-content">
                <span class="close-btn" onclick="closeModal()">&times;</span>
                <h2 class="text-2xl font-bold mb-4 text-center" id="modalTitle">Add New Patient</h2>
                <form id="patientForm" method="POST">
                    <input type="hidden" id="patientId" name="id">
                    <input type="hidden" id="actionType" name="action" value="add_patient">
                    
                    <div>
                        <label for="name">Name</label>
                        <input type="text" id="name" name="name" required>
                    </div>
                    <div>
                        <label for="age">Age</label>
                        <input type="number" id="age" name="age" required>
                    </div>
                    <div>
                        <label for="diagnosis">Diagnosis</label>
                        <textarea id="diagnosis" name="diagnosis" rows="3" required></textarea>
                    </div>
                    <div>
                        <label for="plan">Treatment Plan</label>
                        <textarea id="plan" name="plan" rows="3" required></textarea>
                    </div>
                    <div>
                        <label for="complication">Complications</label>
                        <textarea id="complication" name="complication" rows="3" required></textarea>
                    </div>
                    <div>
                        <label for="status">Status</label>
                        <select id="status" name="status" required>
                            <option value="admitted">Admitted</option>
                            <option value="discharged">Discharged</option>
                            <option value="transfer to another ward">Transfer to Another Ward</option>
                        </select>
                    </div>
                    
                    <button type="submit" class="w-full bg-teal-600 text-white font-bold py-2 px-4 rounded-md hover:bg-teal-700 transition duration-300 mt-4">Save Patient</button>
                </form>
            </div>
        </div>

    </main>

    <script>
        // Chart.js for the patient status graph
        document.addEventListener('DOMContentLoaded', function() {
            const ctx = document.getElementById('patientStatusChart').getContext('2d');
            const patientStatusChart = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: ['Admitted', 'Discharged', 'Transfer to Another Ward'],
                    datasets: [{
                        label: 'Number of Patients',
                        data: [
                            <?php echo $patient_status_data['admitted']; ?>,
                            <?php echo $patient_status_data['discharged']; ?>,
                            <?php echo $patient_status_data['transfer to another ward']; ?>
                        ],
                        backgroundColor: [
                            'rgba(75, 85, 99, 0.7)', // Gray for admitted (matches dashboard)
                            'rgba(16, 185, 129, 0.7)', // Green for discharged
                            'rgba(245, 158, 11, 0.7)' // Amber for transfer
                        ],
                        borderColor: [
                            'rgba(75, 85, 99, 1)',
                            'rgba(16, 185, 129, 1)',
                            'rgba(245, 158, 11, 1)'
                        ],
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
                                stepSize: 1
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

        // Modal functionality
        const modal = document.getElementById('patientModal');
        const addPatientCard = document.getElementById('addPatientCard');
        const viewPatientsCard = document.getElementById('viewPatientsCard');
        const patientTableContainer = document.getElementById('patientTableContainer');
        const modalTitle = document.getElementById('modalTitle');
        const actionType = document.getElementById('actionType');
        const patientId = document.getElementById('patientId');
        
        const formFields = {
            name: document.getElementById('name'),
            age: document.getElementById('age'),
            diagnosis: document.getElementById('diagnosis'),
            plan: document.getElementById('plan'),
            complication: document.getElementById('complication'),
            status: document.getElementById('status'),
        };

        addPatientCard.addEventListener('click', () => {
            resetForm();
            modalTitle.textContent = 'Add New Patient';
            actionType.value = 'add_patient';
            modal.style.display = 'flex';
        });

        viewPatientsCard.addEventListener('click', () => {
            patientTableContainer.classList.toggle('hidden');
            window.scrollTo({
                top: patientTableContainer.offsetTop,
                behavior: 'smooth'
            });
        });

        function openEditModal(button) {
            const row = button.closest('.patient-row');
            const patientData = JSON.parse(row.dataset.patient);
            
            modalTitle.textContent = 'Edit Patient';
            actionType.value = 'edit_patient';
            patientId.value = patientData.id;
            
            formFields.name.value = patientData.name;
            formFields.age.value = patientData.age;
            formFields.diagnosis.value = patientData.diagnosis;
            formFields.plan.value = patientData.plan;
            formFields.complication.value = patientData.complication;
            formFields.status.value = patientData.status;

            modal.style.display = 'flex';
        }

        function closeModal() {
            modal.style.display = 'none';
        }

        function resetForm() {
            document.getElementById('patientForm').reset();
        }

        window.onclick = function(event) {
            if (event.target == modal) {
                closeModal();
            }
        }
    </script>
</body>
</html>