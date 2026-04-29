<?php
    session_start();
    if(!isset($_SESSION['email'])){
        header("Location: pro_dashboard.php");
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
        <title>Professor Dashboard - Grades</title>
        <style>
            * {
                margin: 0;
                padding: 0;
                box-sizing: border-box;
                font-family: Arial, sans-serif;
            }
            body {
                font-family: Arial, sans-serif;
                background-color: white;
                margin: 0;
                padding: 0;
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
            .user-name {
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
                width: 70px;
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
            .grades-container {
                background-color: #f4f4f4;
                padding: 25px;
                border-radius: 8px;
                box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            }
            h2 {
                color: #2E8B57;
                margin-bottom: 20px;
            }
            table {
                width: 100%;
                border-collapse: collapse;
                margin-top: 20px;
            }
            th, td {
                padding: 12px;
                text-align: left;
                border-bottom: 1px solid #ddd;
            }
            th {
                background-color: #5d7b58;
                color: white;
            }
            .input-form {
                display: flex;
                gap: 10px;
                margin-top: 20px;
                flex-wrap: wrap;
            }

            .input-form input {
                padding: 10px;
                border: 1px solid #ccc;
                border-radius: 5px;
                flex: 1;
                min-width: 120px;
            }
            .btn {
                background-color: #5d7b58;
                color: white;
                padding: 10px 20px;
                border: none;
                border-radius: 5px;
                cursor: pointer;
            }
            </style>
    </head>
    <body>
        <div class="header">
            <h1>Professor Dashboard</h1>
            <div class="user-name"><?php echo $_SESSION['fullname']; ?></div>
        </div>
        <div class="main-container">
            <div class="sidebar">
                <a href="prof_dashboard.php"><img src="dashboard-icon.png" alt="Dashboard"></a>
                <a href="attendance.php"><img src="attendance-icon.png" alt="Attendance"></a>
                <a href="grades.php"><img src="grades-icon.png" alt="Grades"></a>
                <a href="settings.php"><img src="settings-icon.png" alt="Settings"></a> 
            </div>
            <div class="content">
                <div class="grades-container">
                    <h2>Grades Management</h2>
                    <form action="save_grade.php" method="POST" class="input-form">
                        <input type="text" name="student_name" placeholder="Student Name" required>
                        <input type="text" name="subject" placeholder="Subject" required>
                        <input type="number" name="midterm" placeholder="Midterm Grade" required>
                        <input type="number" name="final" placeholder="Final Grade" required>
                        <button type="submit" class="btn">Save Grade</button>
                    </form>
                    <table>
                        <tr>
                            <th>Student Name</th>
                            <th>Subject</th>
                            <th>Midterm Grade</th>
                            <th>Final Grade</th>
                            <th>Average</th>
                            <th>Remarks</th>
                        </tr>
                        <?php
                            $sql = "SELECT * FROM grades";
                            $result = $conn->query($sql);
                            if ($result->num_rows > 0) {
                                while($row = $result->fetch_assoc()) {
                                    echo "<tr>
                                            <td>" . $row["student_name"] . "</td>
                                            <td>" . $row["subject"] . "</td>
                                            <td>" . $row["midterm"] . "</td>
                                            <td>" . $row["final"] . "</td>
                                            <td>" . $row["average"] . "</td>
                                            <td>" . $row["remarks"] . "</td>
                                        </tr>";
                                }
                            } else {
                                echo "<tr><td colspan='6'>No grades found</td></tr>";
                            }
                            $conn->close();
                        ?>
                    </table>
                </div>
            </div>
        </div>
    </body>
</html>
