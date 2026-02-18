<?php

session_start(); 

$userName = null;
$userRole = null;
$dashboardLink = 'login.php'; // Default link if not logged in

// Define role-specific colors for dynamic styling
$roleColors = [
    'admin' => ['bg' => 'bg-red-500', 'text' => 'text-red-600', 'border' => 'border-red-500', 'light_bg' => 'bg-red-50'],
    'doctor' => ['bg' => 'bg-blue-600', 'text' => 'text-blue-600', 'border' => 'border-blue-600', 'light_bg' => 'bg-blue-50'],
    'intern' => ['bg' => 'bg-amber-500', 'text' => 'text-amber-600', 'border' => 'border-amber-500', 'light_bg' => 'bg-amber-50'],
    'nurse' => ['bg' => 'bg-emerald-500', 'text' => 'text-emerald-600', 'border' => 'border-emerald-500', 'light_bg' => 'bg-emerald-50'],
    'default' => ['bg' => 'bg-gray-500', 'text' => 'text-gray-600', 'border' => 'border-gray-500', 'light_bg' => 'bg-gray-50']
];

$currentUserTheme = $roleColors['default']; // Default theme

// Check if user information exists in the session
if (isset($_SESSION['full_name']) && isset($_SESSION['user_type'])) {
    $userName = $_SESSION['full_name'];
    $userRole = $_SESSION['user_type'];

    // Set the current user's theme based on their role
    $lowerCaseRole = strtolower($userRole);
    if (isset($roleColors[$lowerCaseRole])) {
        $currentUserTheme = $roleColors[$lowerCaseRole];
    }

    // Determine the correct dashboard link based on user role
    switch ($lowerCaseRole) {
        case 'admin':
            $dashboardLink = 'admin_dashboard.php';
            break;
        case 'doctor':
            $dashboardLink = 'doctor_dashboard.php';
            break;
        case 'intern':
            $dashboardLink = 'intern_dashboard.php';
            break;
        case 'nurse':
            $dashboardLink = 'nurse_dashboard.php';
            break;
        default:
            $dashboardLink = 'dashboard.php'; // Fallback if role is unknown
            break;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patient Management System | Consolata Nkubu Surgical Ward</title>
    <!-- Tailwind CSS CDN for styling -->
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css"/>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Montserrat:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        /* Modern CSS with glass morphism effects */
        body { 
            font-family: 'Inter', sans-serif;
            background: #f8fafc;
            overflow-x: hidden;
            min-height: 100vh;
            position: relative;
        }

        /* Background pattern */
        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: 
                radial-gradient(circle at 10% 20%, rgba(199, 210, 254, 0.2) 0%, transparent 20%),
                radial-gradient(circle at 90% 80%, rgba(254, 202, 202, 0.2) 0%, transparent 20%);
            z-index: -1;
        }

        /* Glass card effect */
        .glass-card {
            background: rgba(255, 255, 255, 0.85);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border-radius: 16px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.18);
        }

        .card-hover {
            transition: all 0.3s ease;
            transform: translateY(0);
        }
        
        .card-hover:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.12);
        }

        /* Hero section */
        .hero-section {
            background: url('https://images.unsplash.com/photo-1584515933487-779824d29309?q=80&w=2070&auto=format&fit=crop&ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D') no-repeat center center;
            background-size: cover;
            position: relative;
            padding: 6rem 0 10rem;
            color: white;
            border-radius: 0 0 24px 24px;
            overflow: hidden;
            margin-bottom: 4rem;
        }

        .hero-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, rgba(30, 58, 138, 0.85) 0%, rgba(29, 78, 216, 0.8) 100%);
            z-index: 1;
        }

        .hero-content {
            position: relative;
            z-index: 2;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 2rem;
        }

        .hero-content h1 {
            font-family: 'Montserrat', sans-serif;
            font-size: 3.5rem;
            font-weight: 800;
            line-height: 1.1;
            margin-bottom: 1.5rem;
            text-shadow: 0 2px 8px rgba(0,0,0,0.3);
        }

        .hero-content p {
            font-size: 1.25rem;
            font-weight: 400;
            margin-bottom: 2.5rem;
            max-width: 700px;
            margin-left: auto;
            margin-right: auto;
            opacity: 0.9;
        }

        /* User card in hero */
        .hero-user-card {
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border-radius: 16px;
            padding: 1.5rem;
            width: 100%;
            max-width: 380px;
            margin: 0 auto;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            transition: all 0.3s ease;
            transform: translateY(0);
        }

        .hero-user-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 40px rgba(0, 0, 0, 0.15);
        }

        /* Feature cards */
        .feature-card {
            border-radius: 16px;
            overflow: hidden;
            transition: all 0.3s ease;
            background: white;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
        }

        .feature-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 12px 28px rgba(0, 0, 0, 0.1);
        }

        .feature-icon {
            width: 64px;
            height: 64px;
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 1.5rem;
        }

        /* Login button */
        .login-btn {
            background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
            color: white;
            padding: 1rem 2rem;
            border-radius: 12px;
            font-weight: 600;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(59, 130, 246, 0.3);
        }

        .login-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(59, 130, 246, 0.4);
            background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
        }

        /* Animations */
        @keyframes float {
            0% { transform: translateY(0px); }
            50% { transform: translateY(-10px); }
            100% { transform: translateY(0px); }
        }

        .floating {
            animation: float 6s ease-in-out infinite;
        }

        /* Responsive adjustments */
        @media (max-width: 768px) {
            .hero-content h1 {
                font-size: 2.5rem;
            }
            .hero-content p {
                font-size: 1.1rem;
            }
            .hero-section {
                padding: 4rem 0 8rem;
            }
        }

        @media (max-width: 640px) {
            .hero-content h1 {
                font-size: 2rem;
            }
            .grid-cols-1 {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body class="flex flex-col min-h-screen">

    <!-- Hero Section with integrated user card -->
    <section class="hero-section text-center">
        <div class="hero-overlay"></div>
        <div class="hero-content">
            <div class="flex flex-col items-center">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-16 w-16 text-white mb-6 floating" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                </svg>
                <h1 class="text-4xl md:text-5xl font-extrabold text-white">Consolata Nkubu Surgical Ward</h1>
                <p class="text-lg md:text-xl font-light text-white mt-4">
                    Your trusted partner in advanced patient management, ensuring comprehensive surgical care and meticulous record keeping.
                </p>
                
                <!-- User Card integrated into hero -->
                <?php if ($userName && $userRole): ?>
                <div class="hero-user-card mt-8 animate__animated animate__fadeInUp">
                    <div class="flex items-center">
                        <div class="p-3 rounded-full <?php echo $currentUserTheme['light_bg']; ?>">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8 <?php echo $currentUserTheme['text']; ?>" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                            </svg>
                        </div>
                        <div class="ml-4 text-left">
                            <h3 class="text-lg font-semibold text-gray-800"><?php echo htmlspecialchars($userName); ?></h3>
                            <p class="text-sm text-gray-600"><?php echo htmlspecialchars(ucfirst($userRole)); ?></p>
                        </div>
                    </div>
                    <div class="mt-4 pt-4 border-t border-gray-100">
                        <a href="<?php echo htmlspecialchars($dashboardLink); ?>" class="w-full flex items-center justify-center px-4 py-2 rounded-lg transition-colors duration-300 <?php echo $currentUserTheme['bg']; ?> text-white hover:opacity-90">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-2" viewBox="0 0 20 20" fill="currentColor">
                                <path d="M10.707 2.293a1 1 0 00-1.414 0l-7 7a1 1 0 001.414 1.414L4 10.414V17a1 1 0 001 1h2a1 1 0 001-1v-2a1 1 0 011-1h2a1 1 0 011 1v2a1 1 0 001 1h2a1 1 0 001-1v-6.586l.293.293a1 1 0 001.414-1.414l-7-7z" />
                            </svg>
                            Return to Dashboard
                        </a>
                    </div>
                </div>
                <?php else: ?>
                <div class="mt-8">
                    <a href="login.php" class="login-btn inline-flex items-center animate__animated animate__fadeInUp">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-2" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-6-3a2 2 0 11-4 0 2 2 0 014 0zm-2 4a5 5 0 00-4.546 2.916A5.986 5.986 0 0010 16a5.986 5.986 0 004.546-2.084A5 5 0 0010 11z" clip-rule="evenodd" />
                        </svg>
                        Login to System
                    </a>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <main class="flex-1 container mx-auto px-4 py-8 max-w-6xl">
        <!-- Feature Cards -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-12">
            <!-- Diagnosis Card -->
            <div class="feature-card p-6 card-hover animate__animated animate__fadeIn" style="animation-delay: 0.1s">
                <div class="feature-icon bg-blue-50 text-blue-600">
                    <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 2a10 10 0 1 0 10 10A10 10 0 0 0 12 2zm0 14a4 4 0 1 1 0-8 4 4 0 0 1 0 8z" />
                        <circle cx="12" cy="12" r="3" />
                    </svg>
                </div>
                <h3 class="text-xl font-semibold text-gray-800 mb-2">Diagnosis</h3>
                <p class="text-gray-600 text-sm">Comprehensive patient assessment and diagnostic tools for accurate medical evaluation.</p>
            </div>

            <!-- Treatment Plan Card -->
            <div class="feature-card p-6 card-hover animate__animated animate__fadeIn" style="animation-delay: 0.2s">
                <div class="feature-icon bg-emerald-50 text-emerald-600">
                    <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
                        <polyline points="14 2 14 8 20 8" />
                        <line x1="16" y1="13" x2="8" y2="13" />
                        <line x1="16" y1="17" x2="8" y2="17" />
                    </svg>
                </div>
                <h3 class="text-xl font-semibold text-gray-800 mb-2">Treatment Plan</h3>
                <p class="text-gray-600 text-sm">Personalized care plans with progress tracking for optimal patient outcomes.</p>
            </div>

            <!-- Complications Card -->
            <div class="feature-card p-6 card-hover animate__animated animate__fadeIn" style="animation-delay: 0.3s">
                <div class="feature-icon bg-amber-50 text-amber-600">
                    <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z" />
                        <line x1="12" y1="9" x2="12" y2="13" />
                        <line x1="12" y1="17" x2="12" y2="17" />
                    </svg>
                </div>
                <h3 class="text-xl font-semibold text-gray-800 mb-2">Complications</h3>
                <p class="text-gray-600 text-sm">Monitor and manage treatment complications with real-time alerts.</p>
            </div>

            <!-- Discharge Card -->
            <div class="feature-card p-6 card-hover animate__animated animate__fadeIn" style="animation-delay: 0.4s">
                <div class="feature-icon bg-red-50 text-red-600">
                    <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M16 17l4-4-4-4" />
                        <path d="M20 13H4" />
                        <path d="M12 20v-4" />
                        <path d="M12 4v4" />
                    </svg>
                </div>
                <h3 class="text-xl font-semibold text-gray-800 mb-2">Discharge</h3>
                <p class="text-gray-600 text-sm">Streamlined discharge process with follow-up care instructions.</p>
            </div>
        </div>
    </main>

    <footer class="bg-white py-6 border-t border-gray-100">
        <div class="container mx-auto px-4 text-center text-gray-500 text-sm">
            <p>© <?php echo date("Y"); ?> Consolata Nkubu Surgical Ward. All rights reserved.</p>
            <p class="mt-1">Advanced Healthcare Management System</p>
        </div>
    </footer>
</body>
</html>