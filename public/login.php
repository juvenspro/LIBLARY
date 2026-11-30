<?php
session_start();
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Library Login</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: "Poppins", sans-serif;
        }
        body {
            background: linear-gradient(135deg, #003366, #0066cc);
            height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            flex-direction: column;
        }
        .login-container {
            width: 380px;
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 5px 25px rgba(0,0,0,0.3);
            animation: fadeIn 0.8s ease-out;
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(40px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .icon-box {
            text-align: center;
            margin-bottom: 15px;
        }
        .icon-box img {
            width: 85px;
            animation: bounce 2s infinite;
        }
        @keyframes bounce {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-10px); }
        }
        h2 {
            text-align: center;
            color: #003366;
            margin-bottom: 20px;
            font-size: 24px;
        }
        label {
            font-weight: bold;
            color: #003366;
        }
        input, select {
            width: 100%;
            padding: 12px;
            margin: 8px 0 15px 0;
            border: 1px solid #aaa;
            border-radius: 6px;
            font-size: 15px;
            transition: 0.3s;
        }
        input:focus, select:focus {
            border-color: #0066cc;
            box-shadow: 0 0 8px rgba(0,102,204,0.3);
            outline: none;
        }
        button {
            width: 100%;
            padding: 12px;
            background: #0066cc;
            border: none;
            color: white;
            font-size: 17px;
            border-radius: 6px;
            cursor: pointer;
            transition: 0.4s;
            margin-top: 10px;
        }
        button:hover {
            background: #004999;
            transform: translateY(-2px);
            box-shadow: 0 5px 10px rgba(0,0,0,0.2);
        }
        
        /* Footer Styles (inline in container) */
        .login-footer {
            margin-top: 18px;
            text-align: center;
            font-size: 13px;
            color: #666;
            padding-top: 12px;
            width: 100%;
            border-top: 1px solid #f0f0f0;
        }
        .login-footer span { display:block;margin-top:6px;opacity:0.85 }
        
        /* Error Message */
        .error-message {
            background: #ffebee;
            color: #c62828;
            padding: 10px;
            border-radius: 6px;
            margin-bottom: 15px;
            text-align: center;
            border-left: 4px solid #c62828;
            font-size: 14px;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="icon-box">
            <img src="../assets/unilak.png" alt="UNILAK Logo">
        </div>
        <h2>Library Login</h2>
        
        <?php
        if (isset($_GET['error'])) {
            echo '<div class="error-message">Invalid campus or password</div>';
        }
        ?>
        
        <form action="../actions/login_action.php" method="POST">
            <label>Select Campus</label>
            <select name="campus" required>
                <option value="">-- Select Campus --</option>
                <option value="kigali">Kigali Campus</option>
                <option value="nyanza">Nyanza Campus</option>
                <option value="rwamagana">Rwamagana Campus</option>
                <option value="superadmin">System Administrator</option>
            </select>
            
            <label>Password</label>
            <input type="password" name="password" placeholder="Enter campus password" required>
            
            <button type="submit">Login</button>
        </form>

        <div class="login-footer">
            © 2025 UNILAK Library Attendance System — Powered by <strong>U.Solange</strong>
            <span>Contact: 0780000000</span>
        </div>
    </div>
</body>
</html>