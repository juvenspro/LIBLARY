<?php
require "../../includes/auth.php";

// Only superadmin can access
if (!isSuperAdmin()) {
    header("Location: ../dashboard.php");
    exit();
}

require "../../config/db.php";

// Handle form submission
$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['register_student'])) {
    $nfc_uid = mysqli_real_escape_string($conn, $_POST['nfc_uid']);
    $full_name = mysqli_real_escape_string($conn, $_POST['full_name']);
    $reg_number = mysqli_real_escape_string($conn, $_POST['reg_number']);
    $faculty = mysqli_real_escape_string($conn, $_POST['faculty']);
    $campus = mysqli_real_escape_string($conn, $_POST['campus']);
    
    // Check if NFC UID already exists
    $check_sql = "SELECT id FROM students WHERE nfc_uid = '$nfc_uid'";
    $check_result = mysqli_query($conn, $check_sql);
    
    if (mysqli_num_rows($check_result) > 0) {
        $message = "❌ This NFC card is already registered to another student!";
        $message_type = 'error';
    } else {
        // Handle optional photo upload
        $photo_path = null;
        if (!empty($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
            $tmp = $_FILES['photo']['tmp_name'];
            $origName = basename($_FILES['photo']['name']);
            $ext = pathinfo($origName, PATHINFO_EXTENSION);
            $safeReg = $reg_number ? preg_replace('/[^a-z0-9_-]/i','_', $reg_number) : 'stu_' . time();
            $destName = $safeReg . '_' . time() . '.' . $ext;
            $uploadsDir = __DIR__ . '/../../uploads/students';
            if (!is_dir($uploadsDir)) mkdir($uploadsDir, 0755, true);
            $destPath = $uploadsDir . '/' . $destName;
            if (move_uploaded_file($tmp, $destPath)) {
                $photo_path = 'uploads/students/' . $destName;
            }
        }

        // Insert new student (include photo if uploaded)
        $cols = array('nfc_uid','full_name','reg_number','faculty','campus','registered_by');
        $vals = array(
            "'" . mysqli_real_escape_string($conn, $nfc_uid) . "'",
            "'" . mysqli_real_escape_string($conn, $full_name) . "'",
            "'" . mysqli_real_escape_string($conn, $reg_number) . "'",
            "'" . mysqli_real_escape_string($conn, $faculty) . "'",
            "'" . mysqli_real_escape_string($conn, $campus) . "'",
            (int)($_SESSION['user_id'] ?? 0)
        );
        if ($photo_path) {
            $cols[] = 'photo';
            $vals[] = "'" . mysqli_real_escape_string($conn, $photo_path) . "'";
        }

        $sql = "INSERT INTO students (" . implode(',', $cols) . ") VALUES (" . implode(',', $vals) . ")";

        if (mysqli_query($conn, $sql)) {
            $message = "✅ Student registered successfully!";
            $message_type = 'success';

            // Clear form
            echo '<script>document.getElementById("studentForm").reset();</script>';
        } else {
            $message = "❌ Error: " . mysqli_error($conn);
            $message_type = 'error';
        }
    }
}

// Get all students
$students_query = mysqli_query($conn, "SELECT * FROM students ORDER BY registered_at DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Students | Superadmin</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background: #f5f7fa;
        }
        
        .admin-header {
            background: linear-gradient(135deg, #003366, #004080);
            color: white;
            padding: 20px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
        }
        
        .header-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }
        
        .welcome h1 {
            font-size: 24px;
            margin-bottom: 5px;
        }
        
        .welcome p {
            opacity: 0.9;
            font-size: 14px;
        }
        
        .logout-btn {
            background: rgba(255,255,255,0.2);
            border: 1px solid rgba(255,255,255,0.3);
            color: white;
            padding: 8px 20px;
            border-radius: 5px;
            text-decoration: none;
            font-size: 14px;
        }
        
        .admin-nav {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        
        .nav-btn {
            background: rgba(255,255,255,0.1);
            color: white;
            padding: 10px 20px;
            border-radius: 5px;
            text-decoration: none;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .nav-btn.active {
            background: rgba(255,255,255,0.2);
        }
        
        .container {
            max-width: 1200px;
            margin: 30px auto;
            padding: 0 20px;
        }
        
        .page-title {
            font-size: 28px;
            color: #003366;
            margin-bottom: 25px;
            padding-bottom: 10px;
            border-bottom: 2px solid #e0e6ef;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        /* Message Alert */
        .message-alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 25px;
            font-weight: 500;
        }
        
        .message-success {
            background: #e6f7e9;
            color: #2e7d32;
            border-left: 4px solid #2e7d32;
        }
        
        .message-error {
            background: #ffe6e6;
            color: #c62828;
            border-left: 4px solid #c62828;
        }
        
        /* Two Column Layout */
        .two-column {
            display: grid;
            grid-template-columns: 1fr 2fr;
            gap: 30px;
            margin-bottom: 40px;
        }
        
        @media (max-width: 992px) {
            .two-column {
                grid-template-columns: 1fr;
            }
        }
        
        /* Registration Form */
        .registration-box {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #003366;
            font-weight: 600;
            font-size: 14px;
        }
        
        .form-group input,
        .form-group select {
            width: 100%;
            padding: 12px;
            border: 1px solid #ccc;
            border-radius: 6px;
            font-size: 14px;
        }
        
        .form-group input:focus,
        .form-group select:focus {
            border-color: #0066cc;
            outline: none;
            box-shadow: 0 0 0 3px rgba(0,102,204,0.1);
        }
        
        /* NFC Scanner */
        .nfc-scanner {
            background: #f0f4f8;
            border: 2px dashed #0066cc;
            border-radius: 8px;
            padding: 20px;
            text-align: center;
            margin-bottom: 20px;
            cursor: pointer;
            transition: all 0.3s;
        }

        .import-box { background: #fff9f0; border: 1px solid #fde8c6; }
        
        .nfc-scanner:hover {
            background: #e6f0ff;
        }
        
        .nfc-icon {
            font-size: 40px;
            margin-bottom: 10px;
            color: #0066cc;
        }
        
        .nfc-scanner p {
            color: #666;
            font-size: 14px;
        }
        
        .nfc-status {
            margin-top: 10px;
            padding: 10px;
            background: #e6f0ff;
            border-radius: 5px;
            font-size: 13px;
            color: #003366;
        }
        
        /* Submit Button */
        .submit-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 14px;
            background: #0066cc;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.15s ease;
            text-decoration: none;
        }
        .submit-btn.full { display:block; width:100%; padding:14px; border-radius:6px; margin-top:10px }
        
        .submit-btn:hover {
            background: #0055aa;
        }
        
        /* Students List */
        .students-list {
            background: white;
            border-radius: 10px;
            padding: 25px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
        }
        
        .table-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .search-box {
            display: flex;
            gap: 10px;
        }
        
        .search-box input {
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 6px;
            width: 250px;
        }
        
        .search-btn {
            padding: 10px 20px;
            background: #0066cc;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th {
            background: #f0f4f8;
            color: #003366;
            padding: 12px 15px;
            text-align: left;
            font-weight: 600;
            border-bottom: 2px solid #e0e6ef;
        }
        
        td {
            padding: 12px 15px;
            border-bottom: 1px solid #eee;
        }
        
        tr:hover {
            background: #f9fbfd;
        }
        
        .badge {
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .badge-success {
            background: #e6f7e9;
            color: #2e7d32;
        }
        
        .badge-danger {
            background: #ffe6e6;
            color: #c62828;
        }
        
        .delete-btn {
            color: #c62828;
            background: none;
            border: none;
            cursor: pointer;
            font-size: 16px;
            padding: 5px;
        }
        
        .delete-btn:hover {
            color: #b71c1c;
        }

        .student-photo { width:48px; height:48px; border-radius:6px; object-fit:cover; display:inline-block }
        
        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 40px;
            color: #888;
        }
        
        .empty-state p {
            font-size: 16px;
            margin-top: 10px;
        }
    </style>
</head>
<body>
    <!-- Header -->
    <div class="admin-header">
        <div class="header-top">
            <div class="welcome">
                <h1>👑 Superadmin Dashboard</h1>
                <p>Student Registration & Management</p>
            </div>
            <a href="../logout.php" class="logout-btn">🚪 Logout</a>
        </div>
        
        <div class="admin-nav">
            <a href="dashboard.php" class="nav-btn">📊 Dashboard</a>
            <a href="students.php" class="nav-btn active">👥 Students</a>
            <a href="librarians.php" class="nav-btn">👨‍💼 Librarians</a>
            <a href="analytics.php" class="nav-btn">📈 Analytics</a>
            <a href="../dashboard.php" class="nav-btn">🏠 Main Dashboard</a>
        </div>
    </div>
    
    <!-- Main Content -->
    <div class="container">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap;">
            <h1 class="page-title">👥 Student Management</h1>
            <div>
                <a href="students_import.php" class="submit-btn" style="padding:10px 14px;text-decoration:none;display:inline-block">📥 Bulk Import</a>
            </div>
        </div>
        
        <!-- Message Alert -->
        <?php if ($message): ?>
            <div class="message-alert message-<?php echo $message_type; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>
        
        <!-- Two Column Layout -->
        <div class="two-column">
            <!-- Registration Form -->
            <div class="registration-box">
                <h2 style="color: #003366; margin-bottom: 20px; font-size: 20px;">➕ Register New Student</h2>
                
                <form method="POST" id="studentForm" enctype="multipart/form-data">
                    <!-- Android Web NFC Status -->
                    <div id="readerStatus" style="padding: 12px; margin-bottom: 15px; border-radius: 6px; font-weight: 600; text-align: center; background: #e6f0ff; color: #003366; border-left:4px solid #0066cc;">
                        <span id="readerStatusIcon">📱</span>
                        <span id="readerStatusText"> Android Web NFC</span>
                    </div>
                    
                    <!-- NFC Scanner -->
                    <div class="nfc-scanner" style="cursor: default;">
                        <div class="nfc-icon">📱</div>
                        <p><strong>Register Student NFC Card</strong></p>
                        <p>Use Chrome on an NFC-enabled Android phone. Start the scanner, then tap the card on the back of the phone.</p>
                        <button type="button" id="startStudentNfcBtn" class="submit-btn" style="margin-top:12px;">📡 Start NFC Scanner</button>
                        <div id="nfcStatus" class="nfc-status">
                            Tap <strong>Start NFC Scanner</strong> to begin.
                        </div>
                    </div>
                    
                    <!-- Hidden NFC UID Field -->
                    <div class="form-group">
                        <label>NFC Card UID</label>
                        <input type="text" id="nfc_uid" name="nfc_uid" 
                               placeholder="Will be auto-filled from card tap" required readonly>
                    </div>
                    
                    <!-- Student Details -->
                    <div class="form-group">
                        <label>Full Name</label>
                        <input type="text" name="full_name" placeholder="Enter student's full name" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Registration Number</label>
                        <input type="text" name="reg_number" placeholder="e.g., 2024/CS/001" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Faculty</label>
                        <select name="faculty" required>
                            <option value="">-- Select Faculty --</option>
                            <option value="CIS">CIS</option>
                            <option value="Law">Law</option>
                            <option value="ESM">ESM</option>
                            <option value="Education">Education</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Campus</label>
                        <select name="campus" required>
                            <option value="">-- Select Campus --</option>
                            <option value="kigali">Kigali Campus</option>
                            <option value="nyanza">Nyanza Campus</option>
                            <option value="rwamagana">Rwamagana Campus</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Photo (optional)</label>
                        <input type="file" name="photo" accept="image/*">
                    </div>
                    
                    <button type="submit" name="register_student" class="submit-btn full">
                        ✅ Register Student
                    </button>
                </form>
                <!-- Bulk Import link moved to page header for prominence -->

            <!-- Students List -->
            <div class="students-list">
                <div class="table-header">
                    <h2 style="color: #003366; font-size: 20px;">📋 Registered Students (<?php echo mysqli_num_rows($students_query); ?>)</h2>
                    <div class="search-box">
                        <input type="text" id="searchInput" placeholder="Search students...">
                        <button class="search-btn" onclick="searchStudents()">Search</button>
                    </div>
                </div>
                
                <?php if (mysqli_num_rows($students_query) == 0): ?>
                    <div class="empty-state">
                        <div style="font-size: 48px; color: #ccc;">👥</div>
                        <p>No students registered yet</p>
                        <p style="font-size: 14px; margin-top: 5px;">Register your first student using the form</p>
                    </div>
                <?php else: ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Photo</th>
                                <th>Name</th>
                                <th>Reg No.</th>
                                <th>Faculty</th>
                                <th>Campus</th>
                                <th>NFC UID</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody id="studentsTable">
                            <?php while ($student = mysqli_fetch_assoc($students_query)): ?>
                                <tr>
                                    <td>
                                        <?php if (!empty($student['photo'])): ?>
                                            <img src="../../<?php echo htmlspecialchars($student['photo']); ?>" alt="<?php echo htmlspecialchars($student['full_name']); ?>" class="student-photo">
                                        <?php else: ?>
                                            —
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo $student['full_name']; ?></td>
                                    <td><strong><?php echo $student['reg_number']; ?></strong></td>
                                    <td><?php echo $student['faculty']; ?></td>
                                    <td><?php echo ucfirst($student['campus']); ?></td>
                                    <td><code><?php echo substr($student['nfc_uid'], 0, 12) . '...'; ?></code></td>
                                    <td>
                                        <span class="badge badge-<?php echo $student['status'] == 'active' ? 'success' : 'danger'; ?>">
                                            <?php echo ucfirst($student['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <button class="delete-btn" onclick="confirmDelete(<?php echo $student['id']; ?>)">
                                            🗑️
                                        </button>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Web NFC utility -->
    <script src="../../assets/js/nfc.js"></script>

    <!-- Android Web NFC Script -->
    <script>
        let studentNfcScanner = null;
        let lastStudentCardUID = '';
        let lastStudentScanTime = 0;
        const STUDENT_SCAN_COOLDOWN = 1200;

        document.addEventListener('DOMContentLoaded', function() {
            const startBtn = document.getElementById('startStudentNfcBtn');
            const compatibility = NFC.checkCompatibility();

            if (!compatibility.supported) {
                updateStudentNfcStatus('error', compatibility.message);
                if (startBtn) startBtn.disabled = true;
            } else {
                updateStudentNfcStatus('ready', 'Android NFC is available. Tap Start NFC Scanner.');
                if (startBtn) startBtn.addEventListener('click', startStudentNfcScanning);
            }

            const searchInput = document.getElementById('searchInput');
            if (searchInput) searchInput.addEventListener('input', searchStudents);
        });

        async function startStudentNfcScanning() {
            const startBtn = document.getElementById('startStudentNfcBtn');
            const nfcStatus = document.getElementById('nfcStatus');

            try {
                if (startBtn) {
                    startBtn.disabled = true;
                    startBtn.textContent = '📡 NFC Scanner Active';
                }

                studentNfcScanner = NFC.init({ timeout: 0 });
                await studentNfcScanner.startScanning(
                    function(data) {
                        const uid = NFC.getUID(data);
                        if (!uid) {
                            nfcStatus.innerHTML = '❌ Card detected, but no usable NFC identifier was available.';
                            return;
                        }

                        const now = Date.now();
                        if (uid === lastStudentCardUID && (now - lastStudentScanTime) < STUDENT_SCAN_COOLDOWN) return;

                        lastStudentCardUID = uid;
                        lastStudentScanTime = now;

                        const field = document.getElementById('nfc_uid');
                        if (field) field.value = uid;
                        nfcStatus.innerHTML = '✅ Card detected. NFC UID: <strong>' + escapeHtml(uid) + '</strong>';
                        updateStudentNfcStatus('active', 'NFC scanner active. Card captured successfully.');

                        const nameField = document.querySelector('input[name="full_name"]');
                        if (nameField) nameField.focus();
                    },
                    function(error) {
                        updateStudentNfcStatus('error', error.message);
                        nfcStatus.innerHTML = '❌ ' + escapeHtml(error.message);
                        if (startBtn) {
                            startBtn.disabled = false;
                            startBtn.textContent = '📡 Start NFC Scanner';
                        }
                    },
                    function(status) {
                        updateStudentNfcStatus('active', status);
                        if (status.toLowerCase().includes('active')) {
                            nfcStatus.innerHTML = '👂 NFC active. Tap the student card on the back of the phone.';
                        }
                    }
                );
            } catch (error) {
                updateStudentNfcStatus('error', error.message);
                nfcStatus.innerHTML = '❌ ' + escapeHtml(error.message);
                if (startBtn) {
                    startBtn.disabled = false;
                    startBtn.textContent = '📡 Start NFC Scanner';
                }
            }
        }

        function updateStudentNfcStatus(type, message) {
            const box = document.getElementById('readerStatus');
            const icon = document.getElementById('readerStatusIcon');
            const text = document.getElementById('readerStatusText');
            if (!box || !icon || !text) return;

            if (type === 'error') {
                box.style.background = '#ffe6e6';
                box.style.color = '#c62828';
                box.style.borderLeft = '4px solid #c62828';
                icon.textContent = '❌';
            } else if (type === 'active') {
                box.style.background = '#e6f7e9';
                box.style.color = '#2e7d32';
                box.style.borderLeft = '4px solid #2e7d32';
                icon.textContent = '✅';
            } else {
                box.style.background = '#e6f0ff';
                box.style.color = '#003366';
                box.style.borderLeft = '4px solid #0066cc';
                icon.textContent = '📱';
            }

            text.textContent = ' ' + message;
        }

        function escapeHtml(value) {
            return String(value)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        function searchStudents() {
            const inputEl = document.getElementById('searchInput');
            if (!inputEl) return;
            const input = inputEl.value.toLowerCase();
            const rows = document.querySelectorAll('#studentsTable tr');
            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(input) ? '' : 'none';
            });
        }

        function confirmDelete(studentId) {
            if (confirm('Are you sure you want to delete this student?')) {
                window.location.href = 'delete_student.php?id=' + studentId;
            }
        }
    </script>

    <script>
        // Import form helper: show filename and enable submit
        document.addEventListener('DOMContentLoaded', function() {
            const zipInput = document.getElementById('studentsZip');
            const chosen = document.getElementById('chosenFile');
            const importBtn = document.getElementById('importBtn');

            if (!zipInput) return;

            zipInput.addEventListener('change', function() {
                if (zipInput.files.length === 0) {
                    chosen.textContent = '';
                    importBtn.disabled = true;
                    return;
                }
                const f = zipInput.files[0];
                chosen.textContent = f.name + ' (' + Math.round(f.size/1024) + ' KB)';
                importBtn.disabled = false;
            });

            // Optional: confirm before submit
            const form = document.getElementById('importForm');
            form.addEventListener('submit', function(e) {
                if (!confirm('Proceed with import? Ensure CSV columns match the template.')) {
                    e.preventDefault();
                }
            });
        });
    </script>

    <?php include "../../includes/site_footer.php"; ?>
</body>
</html>