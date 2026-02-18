<?php
// nurse_doctors.php - Nurses's Page to View Doctors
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

// Fetch all doctors from the database
$doctors = [];
try {
    $stmt = $conn->prepare("SELECT id, full_name, email FROM users WHERE user_type = 'doctor'");
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $doctors[] = $row;
    }
    $stmt->close();
} catch (Exception $e) {
    // Handle database errors
    error_log("Error fetching doctors: " . $e->getMessage());
    $message = "Error: Could not retrieve doctor data.";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Doctors | HMS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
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
        .doctor-card {
            transition: transform 0.2s, box-shadow 0.2s;
        }
        .doctor-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 15px rgba(0, 0, 0, 0.1);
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

    <!-- Sidebar -->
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
            <a href="nurse_doctors.php" class="nav-link active">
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
            <h2 class="text-3xl font-bold text-gray-800">Doctors</h2>
            <a href="nurse_dashboard.php" class="bg-gray-300 text-gray-800 px-4 py-2 rounded-lg hover:bg-gray-400 transition-colors duration-300 flex items-center">
                <i class="fas fa-arrow-left mr-2"></i> Back to Dashboard
            </a>
        </header>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <?php if (count($doctors) > 0): ?>
                <?php foreach ($doctors as $doctor): ?>
                    <div class="bg-white rounded-lg shadow-lg p-6 doctor-card">
                        <div class="flex items-center mb-4">
                            <i class="fas fa-user-circle text-4xl text-gray-400 mr-4"></i>
                            <div>
                                <h3 class="text-xl font-semibold text-gray-800"><?php echo htmlspecialchars($doctor['full_name']); ?></h3>
                                <p class="text-sm text-gray-500">Doctor</p>
                            </div>
                        </div>
                        <div class="text-sm text-gray-600 space-y-2">
                            <div class="flex items-center">
                                <i class="fas fa-envelope text-gray-400 mr-2"></i>
                                <span><?php echo htmlspecialchars($doctor['email']); ?></span>
                            </div>
                        </div>
                        <button class="mt-4 w-full bg-green-500 text-white font-semibold py-2 rounded-lg hover:bg-green-600 transition-colors" onclick="openDoctorModal('<?php echo htmlspecialchars(json_encode($doctor)); ?>')">
                            View Full Profile
                        </button>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-span-3 text-center text-gray-500 py-10">No doctors found.</div>
            <?php endif; ?>
        </div>
    </main>

    <!-- Full Profile Modal -->
    <div id="doctorModal" class="modal-overlay">
        <div class="modal-content">
            <button onclick="closeModal()" class="absolute top-4 right-4 text-gray-500 hover:text-gray-800 transition-colors">
                <i class="fas fa-times text-xl"></i>
            </button>
            <h3 id="modalTitle" class="text-2xl font-bold text-gray-800 mb-4">Doctor Profile</h3>
            <div id="modalData" class="space-y-4 text-lg">
                <!-- Data will be populated here by JavaScript -->
            </div>
        </div>
    </div>

<script>
    const modalOverlay = document.getElementById('doctorModal');
    const modalData = document.getElementById('modalData');

    function openDoctorModal(doctorDataJson) {
        const data = JSON.parse(doctorDataJson);
        const htmlContent = `
            <div class="flex items-center mb-4">
                <i class="fas fa-user-circle text-6xl text-gray-400 mr-4"></i>
                <div>
                    <h3 class="text-2xl font-semibold text-gray-800">${data.full_name}</h3>
                    <p class="text-md text-gray-500">User ID: ${data.id}</p>
                </div>
            </div>
            <div class="space-y-3">
                <div class="flex items-center"><i class="fas fa-envelope text-gray-500 mr-3"></i> <span class="text-gray-700">${data.email}</span></div>
                <div class="flex items-center"><i class="fas fa-user-md text-gray-500 mr-3"></i> <span class="text-gray-700">Role: Doctor</span></div>
            </div>
        `;
        modalData.innerHTML = htmlContent;
        modalOverlay.style.display = 'flex';
    }

    function closeModal() {
        modalOverlay.style.display = 'none';
    }

    // Close modal when clicking outside of it
    window.onclick = function(event) {
        if (event.target === modalOverlay) {
            closeModal();
        }
    }
</script>
</body>
</html>
