<?php
// nurse_patients.php - Patient List for Nurses (View-Only)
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

require 'db.php';

// Fetch all patients
$patients = [];
$patients_query = "SELECT * FROM patients ORDER BY reg_date DESC";
$result = $conn->query($patients_query);
if ($result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $patients[] = $row;
    }
}
$conn->close();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patients | HMS</title>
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
            color: #e5e7eb;
            padding: 1.5rem;
        }
        .sidebar .nav-link {
            display: flex;
            align-items: center;
            padding: 0.75rem 1rem;
            margin-bottom: 1rem;
            border-radius: 0.5rem;
            transition: background-color 0.2s, transform 0.2s;
        }
        .sidebar .nav-link:hover {
            background-color: #4b5563;
            transform: translateX(5px);
        }
        .sidebar .nav-link.active {
            background-color: #10b981;
            box-shadow: 0 4px 10px rgba(16, 185, 129, 0.4);
        }
        .sidebar .nav-link i {
            margin-right: 1rem;
            font-size: 1.25rem;
        }
        .main-content {
            padding: 2rem;
        }
        .patient-table-container {
            transition: all 0.5s ease-in-out;
            max-height: 2000px;
            overflow: hidden;
            margin-top: 2rem;
        }
        .patient-table-container.hidden {
            max-height: 0;
            opacity: 0;
            margin-top: 0;
            padding: 0;
        }
    </style>
</head>
<body>
    <div class="flex">
        <aside class="sidebar w-64 flex flex-col items-center">
            <div class="text-center mb-10">
                <div class="p-2 bg-white rounded-full inline-block mb-3">
                    <img src="https://placehold.co/50x50/1f2937/ffffff?text=HMS" alt="Logo" class="rounded-full">
                </div>
                <h1 class="text-2xl font-bold text-white">HMS</h1>
                <p class="text-gray-300 text-sm">Nurse Portal</p>
            </div>
            <nav class="w-full">
                <a href="nurse_dashboard.php" class="nav-link">
                    <i class="fas fa-home"></i>
                    <span>Dashboard</span>
                </a>
                <a href="nurse_patients.php" class="nav-link active">
                    <i class="fas fa-user-injured"></i>
                    <span>Patients</span>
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

        <main class="main-content flex-grow">
            <header class="flex justify-between items-center mb-8">
                <h2 class="text-3xl font-bold text-gray-800">Patients</h2>
                <div class="flex items-center space-x-4">
                    <div class="relative">
                        <i class="fas fa-bell text-xl text-gray-600 cursor-pointer"></i>
                        <span class="absolute top-0 right-0 inline-flex items-center justify-center px-2 py-1 text-xs font-bold leading-none text-red-100 transform translate-x-1/2 -translate-y-1/2 bg-red-600 rounded-full">3</span>
                    </div>
                    <div class="flex items-center space-x-2">
                        <img class="h-10 w-10 rounded-full object-cover" src="https://placehold.co/40x40/ccc/white?text=<?php echo substr($full_name, 0, 1); ?>" alt="Profile Picture">
                    </div>
                </div>
            </header>
            
            <div class="bg-white rounded-lg shadow-lg p-6 overflow-hidden">
                <div class="flex justify-between items-center mb-6">
                    <h3 class="text-xl font-semibold text-gray-800">All Patients</h3>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Name</th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Age</th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Diagnosis</th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Treatment Plan</th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php foreach ($patients as $patient): ?>
                                <tr class="patient-row hover:bg-gray-100 transition duration-150 ease-in-out">
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900"><?php echo htmlspecialchars($patient['name']); ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo htmlspecialchars($patient['age']); ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo htmlspecialchars($patient['diagnosis']); ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo htmlspecialchars($patient['plan']); ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm">
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                            <?php 
                                                if ($patient['status'] == 'admitted') echo 'bg-blue-100 text-blue-800';
                                                else if ($patient['status'] == 'discharged') echo 'bg-red-100 text-red-800';
                                                else if ($patient['status'] == 'outpatient') echo 'bg-yellow-100 text-yellow-800';
                                            ?>">
                                            <?php echo ucwords(htmlspecialchars($patient['status'])); ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

            </div>
        </main>
    </div>
</body>
</html>