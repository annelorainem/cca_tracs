<?php
session_start();
require_once 'connect.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $id_number = mysqli_real_escape_string($conn, $_POST['ID_number']);
    $password = $_POST['Password'];

    $query = mysqli_query($conn, "SELECT * FROM users WHERE id_number='$id_number'");
    
    if (mysqli_num_rows($query) > 0) {
        $data = mysqli_fetch_assoc($query);
        
        // Password verification (supports both hashed and plain text)
        $valid = false;
        if (password_verify($password, $data['password'])) {
            $valid = true;
        } elseif ($password === $data['password']) {
            $valid = true; // fallback for plain text
        }
        
        if ($valid) {
            $_SESSION['id_number'] = $data['id_number'];
            $_SESSION['name'] = $data['name'];
            $_SESSION['role'] = $data['role'];
            
            // Redirect based on role (same as student/professor)
            $role = strtolower(trim($data['role']));
            switch ($role) {
                case 'president':
                    header('Location: president_dashboard.php');
                    break;
                case 'student':
                    header('Location: student_dashboard.php');
                    break;
                case 'vp':
                    header('Location: VP_dashboard.php');
                    break;
                case 'dean':
                    header('Location: dean_dashboard.php');
                    break;
                case 'professor':
                case 'instructor':
                    header('Location: prof_dashboard.php');
                    break;
                default:
                    // Fallback: check first letter of ID (original behaviour)
                    $first = substr($id_number, 0, 1);
                    if ($first == "P" && substr($id_number, 1, 1) == "R") header('Location: president_dashboard.php');
                    elseif ($first == "S") header('Location: student_dashboard.php');
                    elseif ($first == "V") header('Location: VP_dashboard.php');
                    elseif ($first == "D") header('Location: dean_dashboard.php');
                    elseif ($first == "P") header('Location: prof_dashboard.php');
                    else header('Location: prof_dashboard.php');
                    break;
            }
            exit();
        } else {
            $error = "Invalid ID or Password!";
        }
    } else {
        $error = "Invalid ID or Password!";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Login - City College of Angeles</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 0;
            font-family: 'Segoe UI', Arial, sans-serif;
            display: flex;
            position: relative;
            min-height: 100vh;
        }

        body::before {
            content: "";
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-image: url('cca.webp');
            background-size: cover;
            background-position: center;
            opacity: 0.4;
            z-index: -1;
        }

        .sidebar {
            background-color: #004d00;
            width: 300px;
            height: 100vh;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            position: fixed;
            left: 0;
            top: 0;
            box-shadow: 4px 0 20px rgba(0, 0, 0, 0.15);
        }

        .sidebar img {
            width: 180px;
            height: auto;
            margin-bottom: 20px;
        }

        .sidebar h2 {
            color: white;
            text-align: center;
            margin: 0 0 10px 0;
            font-size: 24px;
        }

        .sidebar p {
            color: #FFE6A3;
            font-size: 16px;
            font-style: italic;
        }

        .form-side {
            margin-left: 300px;
            width: calc(100% - 300px);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }

        .form-box {
            background: white;
            padding: 40px;
            border-radius: 16px;
            width: 360px;
            box-shadow: 0 20px 35px rgba(0, 0, 0, 0.2);
        }

        h2 {
            text-align: center;
            margin-bottom: 30px;
            color: #1a3a2f;
        }

        label {
            display: block;
            margin: 15px 0 5px 0;
            font-weight: 600;
            color: #1e4d42;
        }

        input {
            width: 100%;
            padding: 12px;
            border: 1.5px solid #ddd;
            border-radius: 8px;
            box-sizing: border-box;
            font-size: 14px;
        }

        input:focus {
            border-color: #004d00;
            outline: none;
        }

        button {
            width: 100%;
            padding: 12px;
            background-color: #004d00;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: bold;
            margin-top: 25px;
            cursor: pointer;
            transition: background 0.2s;
        }

        button:hover {
            background-color: #006d1f;
        }

        .error-msg {
            background: #dc3545;
            color: white;
            padding: 10px;
            border-radius: 8px;
            text-align: center;
            margin-bottom: 20px;
        }

        @media (max-width: 768px) {
            .sidebar {
                width: 260px;
            }
            .form-side {
                margin-left: 260px;
            }
        }

        @media (max-width: 600px) {
            body {
                flex-direction: column;
            }
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
                flex-direction: row;
                flex-wrap: wrap;
                padding: 15px;
                gap: 10px;
            }
            .sidebar img {
                width: 60px;
            }
            .sidebar h2 {
                font-size: 16px;
            }
            .form-side {
                margin-left: 0;
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <div class="sidebar">
        <img src="logo1.png" alt="LOGO">
        <h2>CITY COLLEGE OF ANGELES</h2>
        <p>Totalis Humanae</p>
    </div>
    <div class="form-side">
        <div class="form-box">
            <h2>LOGIN</h2>
            <?php if (isset($error)): ?>
                <div class="error-msg"><?php echo $error; ?></div>
            <?php endif; ?>
            <form method="POST" action="">
                <label>ID Number</label>
                <input type="text" name="ID_number" placeholder="Enter ID" required>
                <label>Password</label>
                <input type="password" name="Password" placeholder="Enter password" required>
                <button type="submit">LOGIN →</button>
            </form>
        </div>
    </div>
</body>
</html>