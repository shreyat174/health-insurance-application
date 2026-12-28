<?php
// Database connection
// Change these values to the ones shown in the hosting panel (Databases > MySQL)
$con = mysqli_connect("localhost", "root", "", "insurancedb");

// Check connection
if (mysqli_connect_errno()) {
    echo "Failed to connect to MySQL: " . mysqli_connect_error();
    exit();
}
?>
