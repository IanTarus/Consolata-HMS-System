<?php
// Database credentials
$host     = "localhost";    
$username = "root";         
$password = "";             
$database = "consolatadb";

// Create connection
$conn = new mysqli($host, $username, $password, $database);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

/*
echo "Connected successfully";

$sql = "
    CREATE TABLE IF NOT EXISTS users (
        id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
        full_name VARCHAR(255) NOT NULL,
        email VARCHAR(255) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        user_type ENUM('admin', 'doctor', 'nurse', 'intern') NOT NULL DEFAULT 'doctor',
        secret_key VARCHAR(255) NULL
    );
    CREATE TABLE IF NOT EXISTS patients (
        id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(255) NOT NULL,
        status ENUM('admitted', 'discharged', 'outpatient') NOT NULL,
        reg_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
    );
    CREATE TABLE IF NOT EXISTS appointments (
        id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
        patient_id INT(11) NOT NULL,
        task VARCHAR(255) NOT NULL,
        is_completed BOOLEAN NOT NULL DEFAULT FALSE,
        appointment_date DATETIME NOT NULL
    );
";

// Execute the SQL queries
if ($conn->multi_query($sql)) {
    do {
        // Store first result set
        if ($result = $conn->store_result()) {
            $result->free();
        }
    } while ($conn->next_result());
    // echo "Tables created or already exist.";
} else {
    // echo "Error creating tables: " . $conn->error;
}
// Close the database connection
$conn->close();
*/
?>
