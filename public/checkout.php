<?php
require "../includes/auth.php";
require "../config/db.php";

// Get attendance record ID
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$campus = $_SESSION['campus'];

// Fetch attendance record
$sql = "SELECT a.*, s.nfc_uid 
        FROM attendance a 
        LEFT JOIN students s ON a.student_id = s.id 
        WHERE a.id = $id AND a.campus = '$campus'";
$result = mysqli_query($conn, $sql);

if (mysqli_num_rows($result) == 0) {
    die("Record not found or access denied.");
}

$data = mysqli_fetch_assoc($result);

// Handle checkout form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $checkout_sql = "UPDATE attendance SET checkout_time = NOW() WHERE id = $id";
    mysqli_query($conn, $checkout_sql);
    // If AJAX, return JSON instead of redirect
    $isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'id' => $id]);
        exit();
    }

    header("Location: attendance.php?checked_out=1");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout Student</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background: #f5f7fa;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 20px;
        }
        
        .checkout-container {
            background: white;
            border-radius: 12px;
            padding: 30px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
            width: 100%;
            max-width: 500px;
            border-top: 5px solid #dc3545;
        }
        
        .checkout-header {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .checkout-icon {
            font-size: 50px;
            margin-bottom: 15px;
            color: #dc3545;
        }
        
        .checkout-header h1 {
            color: #003366;
            margin-bottom: 10px;
            font-size: 24px;
        }
        
        .checkout-header p {
            color: #666;
        }
        
        /* Student Info */
        .student-info {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 25px;
        }
        
        .info-row {
            display: flex;
            margin-bottom: 12px;
            padding-bottom: 12px;
            border-bottom: 1px solid #eee;
        }
        
        .info-row:last-child {
            border-bottom: none;
            margin-bottom: 0;
            padding-bottom: 0;
        }
        
        .info-label {
            flex: 1;
            color: #666;
            font-weight: 600;
        }
        
        .info-value {
            flex: 2;
            color: #003366;
            font-weight: 500;
        }
        
        /* NFC Info */
        .nfc-info {
            background: #e6f0ff;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .nfc-icon {
            font-size: 24px;
            color: #0066cc;
        }
        
        .nfc-info p {
            color: #003366;
            font-size: 14px;
        }
        
        /* Form */
        .checkout-form {
            text-align: center;
        }
        
        .confirm-btn {
            background: #dc3545;
            color: white;
            border: none;
            padding: 15px 40px;
            font-size: 16px;
            font-weight: 600;
            border-radius: 8px;
            cursor: pointer;
            transition: background 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            margin-right: 15px;
        }
        
        .confirm-btn:hover {
            background: #c82333;
        }
        
        .cancel-btn {
            background: #6c757d;
            color: white;
            padding: 15px 30px;
            border-radius: 8px;
            text-decoration: none;
            font-size: 16px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 10px;
        }
        
        .cancel-btn:hover {
            background: #5a6268;
        }
        
        /* Mobile Responsive */
        @media (max-width: 480px) {
            .checkout-container {
                padding: 20px;
            }
            
            .confirm-btn, .cancel-btn {
                width: 100%;
                justify-content: center;
                margin-bottom: 10px;
                margin-right: 0;
            }
            
            .button-group {
                display: flex;
                flex-direction: column;
                gap: 10px;
            }
        }
    </style>
</head>
<body>
    <div class="checkout-container">
        <div class="checkout-header">
            <div class="checkout-icon">↩️</div>
            <h1>Checkout Student</h1>
            <p>Confirm student checkout from library</p>
        </div>
        
        <!-- Student Information -->
        <div class="student-info">
            <div class="info-row">
                <div class="info-label">Full Name:</div>
                <div class="info-value"><?php echo htmlspecialchars($data['full_name']); ?></div>
            </div>
            
            <div class="info-row">
                <div class="info-label">Type:</div>
                <div class="info-value"><?php echo htmlspecialchars($data['attender_type']); ?></div>
            </div>
            
            <?php if ($data['attender_type'] == 'Student'): ?>
                <div class="info-row">
                    <div class="info-label">Registration:</div>
                    <div class="info-value"><?php echo htmlspecialchars($data['reg_number']); ?></div>
                </div>
                <div class="info-row">
                    <div class="info-label">Faculty:</div>
                    <div class="info-value"><?php echo htmlspecialchars($data['faculty']); ?></div>
                </div>
            <?php elseif ($data['attender_type'] == 'Lecturer'): ?>
                <div class="info-row">
                    <div class="info-label">National ID:</div>
                    <div class="info-value"><?php echo htmlspecialchars($data['national_id']); ?></div>
                </div>
                <div class="info-row">
                    <div class="info-label">Category:</div>
                    <div class="info-value"><?php echo htmlspecialchars($data['lecturer_category']); ?></div>
                </div>
            <?php elseif ($data['attender_type'] == 'Visitor'): ?>
                <div class="info-row">
                    <div class="info-label">ID Number:</div>
                    <div class="info-value"><?php echo htmlspecialchars($data['visitor_id']); ?></div>
                </div>
                <div class="info-row">
                    <div class="info-label">Phone:</div>
                    <div class="info-value"><?php echo htmlspecialchars($data['phone_number']); ?></div>
                </div>
            <?php endif; ?>
            
            <div class="info-row">
                <div class="info-label">Purpose:</div>
                <div class="info-value"><?php echo htmlspecialchars($data['action']); ?></div>
            </div>
            
            <?php if (!empty($data['computer_code'])): ?>
                <div class="info-row">
                    <div class="info-label">Computer:</div>
                    <div class="info-value"><?php echo htmlspecialchars($data['computer_code']); ?></div>
                </div>
            <?php endif; ?>
            
            <div class="info-row">
                <div class="info-label">Check-in Time:</div>
                <div class="info-value"><?php echo date('H:i', strtotime($data['checkin_time'])); ?></div>
            </div>
        </div>
        
        <!-- NFC Information -->
        <?php if (!empty($data['nfc_uid'])): ?>
            <div class="nfc-info">
                <div class="nfc-icon">📱</div>
                <p>This student checked in using NFC card (UID: <?php echo substr($data['nfc_uid'], 0, 12); ?>...)</p>
            </div>
        <?php endif; ?>
        
        <!-- Checkout Form -->
        <form method="POST" class="checkout-form">
            <div class="button-group">
                <button type="submit" class="confirm-btn">
                    ✅ Confirm Checkout
                </button>
                <a href="attendance.php" class="cancel-btn">
                    ❌ Cancel
                </a>
            </div>
        </form>
    </div>
    <?php include "../includes/site_footer.php"; ?>
</body>
</html>