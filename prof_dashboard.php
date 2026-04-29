<?php
session_start();
if(!isset($_SESSION['email'])){
    header("Location: login.html");
    exit();
}
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "cca_tracs";
$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {        
    die("Connection failed: " . $conn->connect_error);
} 
?>

<!DOCTYPE html>
<html>
    <head>
        <title>Professor Dashboard</title>
        <link rel="stylesheet" type="text/css" href="style.css">
        <style>
            * {
                margin: 0;
                padding: 0;
                box-sizing: border-box;
                font-family: Arial, sans-serif;
            }
            body {
                background-color: white;
            }
            .header {
                background-color: #5d7b58;
                color: #180501;
                padding: 15px 30px;
                display: flex;
                justify-content: space-between;
                align-items: center;        
            }
            .header h1 {
                font-size: 22px;
            }
            .user-info {
                background-color: whitesmoke;
                color: #180501;
                padding: 8px 20px;
                border-radius: 20px;
                font-weight: bold;
            }
            .main-container {
                display: flex;
                min-height: calc(100vh - 70px);
            }
            .sidebar {
                width: 90px;
                background-color: #5d7b58;
                display: flex;
                flex-direction: column;
                align-items: center;
                padding: 20px;
            }
            .sidebar img {
                width: 40px;
                margin: 15px 0;
                filter: invert(1);
                cursor: pointer;
            }
            .content {
                flex: 1;
                padding: 30px;
            }
            .status-cards {
                display: flex;
                gap: 20px;
                margin-bottom: 25px;
            }
            .card {
                background-color: whitesmoke;
                padding: 25px 40px;
                border-radius: 8px;
                box-shadow: 0 2px 5px rgba(0,0,0,0.1);
                text-align: center;
                min-width: 180px;
            }
            .card h3 {
                font-size: 18px;
                color: whitesmoke;
                margin-bottom: 15px;
            }
            .count {
                font-size: 60px;
                font-weight: bold;
            }
            .present { color: #00b300;}
            .late { color #ffcc00;}
            .absent {color #ff3333;}

            .info-bar {
                background-color: #ddd;
                padding: 15px;
                font-weight: 500;
                margin-bottom: 30px;
            }
            .grade-section {
                background-color: whitesmoke;
                padding: 20px;
                border-radius: 8px;
                box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            }
            .grades-section h2 {
                color: #5d7b58;
                margin-bottom: 20px;
                font-size: 18px;
            }
            table {
                width: 100%;
                border-collapse: collapse;
            }
            table, th, td {
                border: 1px solid #ccc;
            }
            th, td {
                padding: 12px;
                text-align: left;
            }
            th {
                background-color: #f2f2f2;
                color: #5d7b58;
            }
            tr:nth-child(even) {
                background-color: whitesmoke;
            }
        </style>
    </head>
    <body>
        <div class="header">
            <h1>Professor Dashboard</h1>
            <div class="user-info">
                <?php 
                if(isset($_SESSION['fullname'])) {
                    echo $_SESSION['fullname'];
                } else { 
                    echo "Professor";
                }
                ?>
            </div>
        </div>
        <div class="main-container">
            <div class="sidebar">
                <a href="dashboard.php" class="sidebar-link">
                    <img src="dashboard-icon.png" alt="Dashboard">
                </a>
                <a href="attendance.php" class="sidebar-link">
                    <img src="attendance-icon.png" alt="Attendance">
                </a>
                <a href="grades.php" class="sidebar-link">
                    <img src="grades-icon.png" alt="Grades">
                </a>
                <a href="settings.php" class="sidebar-link">
                    <img src="settings-icon.png" alt="Settings">
                </a>
            </div>
            <div class="content">
                <div class="status-cards">
                    <div class="card">
                        <h3>Present</h3>
                        <div class="count present">0</div>
                    </div>
                    <div class="card">
                        <h3>Late</h3>
                        <div class="count late">0</div>
                    </div>
                    <div class="card">
                        <h3>Absent</h3>
                        <div class="count absent">0</div>
                    </div>
                </div>
                <div class="info-bar">
                    Today's Attendance Summary
                </div>     
            </div>
        </div>
        </div>
    </body>
</html>