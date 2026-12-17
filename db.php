<?php
$host = "localhost";
$user = "root";
$pass = "";
$dbname = "agent_productivity"; // Sesuaikan dengan nama database Anda

$conn = new mysqli($host, $user, $pass, $dbname);

if ($conn->connect_error) {
    die("Koneksi database gagal: " . $conn->connect_error);
}
?>