<?php
// users.php - Users Management Page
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

// Database connection file
require 'db.php';

// Function to generate a random secret key
function generateSecretKey($length = 10) {
    $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $charactersLength = strlen($characters);
    $randomString = '';
    for ($i = 0; $i < $length; $i++) {
        $randomString .= $characters[rand(0, $charactersLength - 1)];
    }
    return $randomString;
}

// Handle User Creation/Update
$message = '';
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['action']) && $_POST['action'] == 'add_user') {
        // Add new user logic
        $full_name_form = $_POST['full_name'];
        $email_form = $_POST['email'];
        $password_form = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $user_type_form = $_POST['user_type'];
        $secret_key_form = null;

        if ($user_type_form === 'admin') {
            $secret_key_form = generateSecretKey();
        }

        $stmt = $conn->prepare("INSERT INTO users (full_name, email, password, user_type, secret_key) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sssss", $full_name_form, $email_form, $password_form, $user_type_form, $secret_key_form);

        if ($stmt->execute()) {
            $message = "<div class='bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-md' role='alert'>User added successfully!</div>";
        } else {
            $message = "<div class='bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-md' role='alert'>Error: " . $stmt->error . "</div>";
        }
        $stmt->close();

    } elseif (isset($_POST['action']) && $_POST['action'] == 'edit_user') {
        // Edit user logic
        $user_id_form = $_POST['user_id'];
        $full_name_form = $_POST['edit_full_name'];
        $email_form = $_POST['edit_email'];
        $user_type_form = $_POST['edit_user_type'];

        // Start with a base update query
        $sql = "UPDATE users SET full_name = ?, email = ?, user_type = ?";
        $params = "sss";
        $bind_values = [$full_name_form, $email_form, $user_type_form];

        // If a new password is provided, hash and add it to the query
        if (!empty($_POST['edit_password'])) {
            $password_form = password_hash($_POST['edit_password'], PASSWORD_DEFAULT);
            $sql .= ", password = ?";
            $params .= "s";
            $bind_values[] = $password_form;
        }

        // Add secret key logic for admin
        $secret_key_form = null;
        if ($user_type_form === 'admin') {
            // Check if secret key needs to be generated or updated
            if (empty($_POST['edit_secret_key'])) {
                $secret_key_form = generateSecretKey();
            } else {
                $secret_key_form = $_POST['edit_secret_key'];
            }
            $sql .= ", secret_key = ?";
            $params .= "s";
            $bind_values[] = $secret_key_form;
        } else {
             // For non-admin, ensure secret_key is null
            $sql .= ", secret_key = NULL";
        }

        $sql .= " WHERE id = ?";
        $params .= "i";
        $bind_values[] = $user_id_form;

        $stmt = $conn->prepare($sql);
        $stmt->bind_param($params, ...$bind_values);

        if ($stmt->execute()) {
            $message = "<div class='bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-md' role='alert'>User updated successfully!</div>";
        } else {
            $message = "<div class='bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-md' role='alert'>Error: " . $stmt->error . "</div>";
        }
        $stmt->close();
    }
} elseif (isset($_GET['action']) && $_GET['action'] == 'delete_user' && isset($_GET['id'])) {
    // Delete user logic
    $user_id_to_delete = $_GET['id'];
    $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id_to_delete);
    if ($stmt->execute()) {
        $message = "<div class='bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-md' role='alert'>User deleted successfully!</div>";
    } else {
        $message = "<div class='bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-md' role='alert'>Error: " . $stmt->error . "</div>";
    }
    $stmt->close();
}

// Fetch all users for the table
$users = [];
$result = $conn->query("SELECT id, full_name, email, user_type FROM users ORDER BY full_name ASC");
if ($result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $users[] = $row;
    }
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users | Consolata Surgical Ward HMS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap');
        body { font-family: 'Inter', sans-serif; }
        .sidebar {
            background: linear-gradient(180deg, #1a6fdf, #0d4b97);
            min-height: 100vh;
            width: 250px;
            box-shadow: 4px 0 6px rgba(0, 0, 0, 0.1);
        }
        .main-content {
            flex: 1;
            padding: 2rem;
            background-color: #f8f9fa;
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
            border-left: 5px solid #e6f0ff;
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
        }
        .modal {
            display: none;
            position: fixed;
            z-index: 100;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.4);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            justify-content: center;
            align-items: center;
        }
        .modal-content {
            background-color: #fefefe;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
            width: 90%;
            max-width: 500px;
            animation: fadeIn 0.3s ease-in-out;
        }
        .close-btn {
            color: #aaa;
            float: right;
            font-size: 28px;
            font-weight: bold;
        }
        .close-btn:hover,
        .close-btn:focus {
            color: black;
            text-decoration: none;
            cursor: pointer;
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: scale(0.95); }
            to { opacity: 1; transform: scale(1); }
        }
    </style>
</head>
<body class="flex bg-slate-100 text-gray-800">
    <aside class="sidebar text-white p-6 flex flex-col items-center">
        <div class="logo-section mb-10 text-center">
            <h1 class="text-3xl font-bold mb-1">HMS</h1>
            <p class="text-sm font-semibold opacity-75">Surgical Ward</p>
        </div>
        <nav class="w-full">
            <a href="index.php" class="nav-link">
                <i class="fas fa-home mr-4"></i>
                Home
            </a>
            <a href="admin_dashboard.php" class="nav-link">
                <i class="fas fa-chart-line mr-4"></i>
                Dashboard
            </a>
            <a href="users.php" class="nav-link active">
                <i class="fas fa-users-cog mr-4"></i>
                Users
            </a>
            <a href="patients.php" class="nav-link">
                <i class="fas fa-user-injured mr-4"></i>
                Patients
            </a>
            <a href="records.php" class="nav-link">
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
        <h1 class="text-3xl font-bold text-gray-800 mb-6">User Management</h1>
        <div class="bg-white rounded-xl shadow-lg p-8">
            <?php echo $message; ?>
            
            <!-- User Creation Form -->
            <h2 class="text-2xl font-semibold text-gray-700 mb-4">Add New User</h2>
            <form action="users.php" method="POST" class="space-y-4">
                <input type="hidden" name="action" value="add_user">
                <div>
                    <label for="full_name" class="block text-sm font-medium text-gray-700">Full Name</label>
                    <input type="text" name="full_name" id="full_name" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50 p-2">
                </div>
                <div>
                    <label for="email" class="block text-sm font-medium text-gray-700">Email</label>
                    <input type="email" name="email" id="email" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50 p-2">
                </div>
                <div>
                    <label for="password" class="block text-sm font-medium text-gray-700">Password</label>
                    <input type="password" name="password" id="password" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50 p-2">
                </div>
                <div>
                    <label for="user_type" class="block text-sm font-medium text-gray-700">User Type</label>
                    <select name="user_type" id="user_type" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50 p-2">
                        <option value="admin">Admin</option>
                        <option value="doctor">Doctor</option>
                        <option value="nurse">Nurse</option>
                        <option value="intern">Intern</option>
                    </select>
                </div>
                <div id="secret_key_field" style="display: none;">
                    <label for="secret_key" class="block text-sm font-medium text-gray-700">Secret Key</label>
                    <input type="text" name="secret_key" id="secret_key" readonly class="mt-1 block w-full rounded-md bg-gray-100 border-gray-300 shadow-sm p-2 cursor-not-allowed">
                </div>
                <button type="submit" class="w-full bg-blue-600 text-white font-bold py-2 px-4 rounded-md hover:bg-blue-700 transition-colors">Add User</button>
            </form>

            <hr class="my-8">

            <!-- Users Table -->
            <h2 class="text-2xl font-semibold text-gray-700 mb-4">Existing Users</h2>
            <div class="overflow-x-auto">
                <table class="min-w-full bg-white rounded-lg">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="py-3 px-6 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Full Name</th>
                            <th class="py-3 px-6 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Email</th>
                            <th class="py-3 px-6 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Role</th>
                            <th class="py-3 px-6 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                            <th class="py-3 px-6 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <?php foreach ($users as $user): ?>
                            <tr>
                                <td class="py-4 px-6 whitespace-nowrap"><?php echo htmlspecialchars($user['full_name']); ?></td>
                                <td class="py-4 px-6 whitespace-nowrap"><?php echo htmlspecialchars($user['email']); ?></td>
                                <td class="py-4 px-6 whitespace-nowrap"><?php echo ucfirst(htmlspecialchars($user['user_type'])); ?></td>
                                <td class="py-4 px-6 whitespace-nowrap">
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">
                                        Active
                                    </span>
                                </td>
                                <td class="py-4 px-6 whitespace-nowrap text-sm font-medium">
                                    <button onclick="openEditModal(<?php echo htmlspecialchars(json_encode($user)); ?>)" class="text-blue-600 hover:text-blue-900 mr-2">Edit</button>
                                    <a href="users.php?action=delete_user&id=<?php echo $user['id']; ?>" onclick="return confirm('Are you sure you want to delete this user?');" class="text-red-600 hover:text-red-900">Delete</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <!-- Edit User Modal -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <span class="close-btn" onclick="closeEditModal()">&times;</span>
            <h2 class="text-2xl font-semibold text-gray-700 mb-4">Edit User</h2>
            <form id="editForm" action="users.php" method="POST" class="space-y-4">
                <input type="hidden" name="action" value="edit_user">
                <input type="hidden" name="user_id" id="edit_user_id">
                <div>
                    <label for="edit_full_name" class="block text-sm font-medium text-gray-700">Full Name</label>
                    <input type="text" name="edit_full_name" id="edit_full_name" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50 p-2">
                </div>
                <div>
                    <label for="edit_email" class="block text-sm font-medium text-gray-700">Email</label>
                    <input type="email" name="edit_email" id="edit_email" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50 p-2">
                </div>
                <div>
                    <label for="edit_password" class="block text-sm font-medium text-gray-700">New Password (optional)</label>
                    <input type="password" name="edit_password" id="edit_password" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50 p-2">
                </div>
                <div>
                    <label for="edit_user_type" class="block text-sm font-medium text-gray-700">User Type</label>
                    <select name="edit_user_type" id="edit_user_type" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50 p-2">
                        <option value="admin">Admin</option>
                        <option value="doctor">Doctor</option>
                        <option value="nurse">Nurse</option>
                        <option value="intern">Intern</option>
                    </select>
                </div>
                <div id="edit_secret_key_field" style="display: none;">
                    <label for="edit_secret_key" class="block text-sm font-medium text-gray-700">Secret Key</label>
                    <input type="text" name="edit_secret_key" id="edit_secret_key" class="mt-1 block w-full rounded-md bg-gray-100 border-gray-300 shadow-sm p-2">
                </div>
                <button type="submit" class="w-full bg-blue-600 text-white font-bold py-2 px-4 rounded-md hover:bg-blue-700 transition-colors">Save Changes</button>
            </form>
        </div>
    </div>

    <script>
        // Get the dropdown and secret key field
        const userTypeDropdown = document.getElementById('user_type');
        const secretKeyField = document.getElementById('secret_key_field');
        
        const editUserTypeDropdown = document.getElementById('edit_user_type');
        const editSecretKeyField = document.getElementById('edit_secret_key_field');

        // Function to toggle the secret key field visibility
        function toggleSecretKeyField(dropdown, field) {
            if (dropdown.value === 'admin') {
                field.style.display = 'block';
            } else {
                field.style.display = 'none';
            }
        }

        // Add event listeners for dynamic behavior
        userTypeDropdown.addEventListener('change', () => toggleSecretKeyField(userTypeDropdown, secretKeyField));
        editUserTypeDropdown.addEventListener('change', () => toggleSecretKeyField(editUserTypeDropdown, editSecretKeyField));

        // Initial check on page load
        document.addEventListener('DOMContentLoaded', () => {
            toggleSecretKeyField(userTypeDropdown, secretKeyField);
        });

        // Modal functionality
        const modal = document.getElementById("editModal");

        function openEditModal(user) {
            document.getElementById('edit_user_id').value = user.id;
            document.getElementById('edit_full_name').value = user.full_name;
            document.getElementById('edit_email').value = user.email;
            document.getElementById('edit_user_type').value = user.user_type;
            
            // Set the selected value in the dropdown
            const editUserTypeSelect = document.getElementById('edit_user_type');
            editUserTypeSelect.value = user.user_type;

            // Handle secret key field in the modal
            if (user.user_type === 'admin') {
                document.getElementById('edit_secret_key_field').style.display = 'block';
                // Note: We don't populate the secret key for security reasons, it's left blank to be updated if needed.
            } else {
                document.getElementById('edit_secret_key_field').style.display = 'none';
            }

            modal.style.display = "flex";
        }

        function closeEditModal() {
            modal.style.display = "none";z
        }

        // Close the modal when the user clicks anywhere outside of it
        window.onclick = function(event) {
            if (event.target == modal) {
                closeEditModal();
            }
        }
    </script>
</body>
</html>
