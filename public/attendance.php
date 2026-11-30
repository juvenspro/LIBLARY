<?php
require "../includes/auth.php";
require "../config/db.php";

// Check device type
$isMobile = isMobileDevice();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Library Attendance</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background: #f5f7fa;
            color: #333;
        }
        
        .attendance-container {
            max-width: 1200px;
            margin: 20px auto;
            padding: 0 15px;
        }
        
        /* Header */
        .page-header {
            background: white;
            border-radius: 12px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
            border-left: 5px solid #0066cc;
        }
        
        .header-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
            margin-bottom: 20px;
        }
        
        .page-title {
            color: #003366;
            font-size: 28px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .back-btn {
            background: #6c757d;
            color: white;
            padding: 10px 20px;
            border-radius: 6px;
            text-decoration: none;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        /* Mode Switcher */
        .mode-switcher {
            display: flex;
            background: #f0f4f8;
            border-radius: 10px;
            padding: 5px;
            margin-bottom: 20px;
        }
        
        .mode-btn {
            flex: 1;
            padding: 15px;
            border: none;
            background: none;
            font-size: 16px;
            font-weight: 600;
            color: #666;
            cursor: pointer;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            transition: all 0.3s;
        }
        
        .mode-btn.active {
            background: white;
            color: #0066cc;
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
        }
        
        /* Content Sections */
        .content-section {
            display: none;
            background: white;
            border-radius: 12px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
        }
        
        .content-section.active {
            display: block;
        }
        
        .section-title {
            font-size: 22px;
            color: #003366;
            margin-bottom: 25px;
            padding-bottom: 10px;
            border-bottom: 2px solid #e0e6ef;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        /* Messages */
        .message {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 25px;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .message.success {
            background: #e6f7e9;
            color: #2e7d32;
            border-left: 4px solid #2e7d32;
        }
        
        .message.error {
            background: #ffe6e6;
            color: #c62828;
            border-left: 4px solid #c62828;
        }
        
        /* NFC Scanner */
        .nfc-scanner-box {
            text-align: center;
            padding: 24px 20px;
            background: #f8f9fa;
            border-radius: 10px;
            margin-bottom: 30px;
            border: 2px dashed #0066cc;
            min-height: 360px; /* ensure action area visible */
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: space-between;
        }
        
        .nfc-icon {
            font-size: 60px;
            margin-bottom: 20px;
            color: #0066cc;
        }
        
        .nfc-btn {
            background: #0066cc;
            color: white;
            border: none;
            padding: 15px 30px;
            font-size: 18px;
            border-radius: 8px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            margin: 20px 0;
            transition: background 0.3s;
        }
        
        .nfc-btn:hover {
            background: #0055aa;
        }
        
        .nfc-status {
            margin-top: 20px;
            padding: 15px;
            background: #e6f0ff;
            border-radius: 8px;
            color: #003366;
        }
        
        /* Forms */
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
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
            font-size: 15px;
        }
        
        .form-group input:focus,
        .form-group select:focus {
            border-color: #0066cc;
            outline: none;
            box-shadow: 0 0 0 3px rgba(0,102,204,0.1);
        }
        
        .hidden {
            display: none;
        }
        
        /* Submit Button */
        .submit-btn {
            background: #28a745;
            color: white;
            border: none;
            padding: 15px 30px;
            font-size: 16px;
            font-weight: 600;
            border-radius: 8px;
            cursor: pointer;
            transition: background 0.3s;
            margin-top: 20px;
            width: 100%;
        }
        
        .submit-btn:hover {
            background: #218838;
        }
        
        /* Currently Inside Section */
        .currently-inside {
            background: white;
            border-radius: 12px;
            padding: 25px;
            margin-top: 30px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
        }
        
        .table-container {
            overflow-x: auto;
            margin-top: 20px;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 800px;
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
        
        .checkout-btn {
            background: #dc3545;
            color: white;
            padding: 8px 15px;
            border-radius: 4px;
            text-decoration: none;
            font-size: 14px;
            display: inline-block;
        }
        
        .checkout-btn:hover {
            background: #c82333;
        }
        
        /* Mobile Optimizations */
        @media (max-width: 768px) {
            .attendance-container {
                padding: 0 10px;
            }
            
            .page-header {
                padding: 20px;
            }
            
            .mode-btn {
                padding: 12px;
                font-size: 14px;
            }
            
            .content-section {
                padding: 20px;
            }
            
            .nfc-scanner-box {
                padding: 30px 15px;
            }
            
            table {
                font-size: 14px;
            }
            
            th, td {
                padding: 10px 8px;
            }
        }
        
        /* Computer Code Field */
        #computer-box input {
            font-family: monospace;
            font-size: 16px;
            letter-spacing: 2px;
        }
        
        /* Loading Animation */
        .loading {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid #f3f3f3;
            border-top: 3px solid #0066cc;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        /* Success flash for quick feedback */
        .flash-success {
            border-color: #28a745 !important;
            box-shadow: 0 0 0 6px rgba(40,167,69,0.12);
            transform: scale(1.01);
            transition: transform 180ms ease-out;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <div class="attendance-container">
        <!-- Header -->
        <div class="page-header">
            <div class="header-top">
                <h1 class="page-title">📝 Library Attendance System</h1>
                <a href="dashboard.php" class="back-btn">← Back to Dashboard</a>
            </div>
            
            <?php if ($isMobile): ?>
                <p style="color: #666; margin-bottom: 10px;">
                    📱 <strong>Mobile Mode:</strong> Tap NFC cards for quick check-in/out
                </p>
            <?php endif; ?>
            
            <!-- Mode Switcher -->
            <div class="mode-switcher">
                <button class="mode-btn active" data-mode="nfc">
                    📱 NFC Card
                </button>
                <button class="mode-btn" data-mode="manual">
                    ✍️ Manual Entry
                </button>
            </div>
            <div style="margin-top:10px; display:flex; gap:12px; align-items:center;">
                <label style="display:flex; gap:8px; align-items:center; font-size:14px; color:#333;">
                    <input type="checkbox" id="soundToggle" checked style="width:16px;height:16px;"> Enable sound
                </label>
            </div>
        </div>
        
        <!-- Messages -->
        <?php if (isset($_GET['success'])): ?>
            <div class="message success">
                ✅ Attendance recorded successfully!
            </div>
        <?php elseif (isset($_GET['error']) && $_GET['error'] == 'nfc_not_found'): ?>
            <div class="message error">
                ❌ NFC card not registered. Please register student first or use manual entry.
            </div>
        <?php elseif (isset($_GET['error']) && $_GET['error'] == 'database_error'): ?>
            <div class="message error">
                ❌ Database error occurred. Please try again.
            </div>
        <?php elseif (isset($_GET['nfc_action'])): 
            $name = isset($_GET['name']) ? urldecode($_GET['name']) : 'Student';
        ?>
            <div class="message success">
                <?php if ($_GET['nfc_action'] == 'checked_in'): ?>
                    ✅ <strong><?php echo $name; ?></strong> checked in successfully!
                <?php else: ?>
                    ↩️ <strong><?php echo $name; ?></strong> checked out successfully!
                <?php endif; ?>
            </div>
        <?php endif; ?>
        
        
        
        <!-- NFC Card Section -->
        <div id="nfc-section" class="content-section active">
            <h2 class="section-title">📱 Tap NFC Card</h2>

            <!-- Scanner box now includes the quick-action form so users don't need to scroll -->
            <div class="nfc-scanner-box">
                <div id="readerStatus" style="padding: 12px; margin-bottom: 10px; border-radius: 8px; font-weight: 600; text-align: center; width: 100%; background:#e6f0ff; color:#003366; border-left:4px solid #0066cc;">
                    <span id="readerStatusIcon">📱</span>
                    <span id="readerStatusText"> Android Web NFC</span>
                </div>

                <div style="flex: 1; display:flex; flex-direction:column; align-items:center; justify-content:center; width:100%;">
                    <div class="nfc-icon">📱</div>
                    <h3>Android NFC Attendance</h3>
                    <p>Open this page in Chrome on an NFC-enabled Android phone.</p>
                    <p>Tap the button once, then place the student's NFC card on the back of the phone.</p>

                    <button type="button" class="nfc-btn" id="startNfcBtn">📡 Start NFC Scanner</button>

                    <div id="nfcStatus" class="nfc-status" style="margin-top:16px; width:100%;">
                        Tap <strong>Start NFC Scanner</strong> to begin.
                    </div>
                </div>

                <!-- NFC Form (Hidden until NFC scan) - now inside the scanner box so action is visible immediately -->
                <form id="nfcForm" method="POST" action="../actions/attendance_checkin.php" style="display: none; width:100%; margin-top: 12px;">
                    <input type="hidden" id="nfc_uid" name="nfc_uid">

                    <div id="studentInfo" style="background: #e6f7e9; padding: 12px; border-radius: 8px; margin-bottom: 10px;">
                        <h3 style="color: #2e7d32; margin-bottom: 8px;">Student Detected</h3>
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); gap: 8px; font-size: 14px;">
                            <div>
                                <strong>Name:</strong> <span id="studentName">-</span>
                            </div>
                            <div>
                                <strong>Registration:</strong> <span id="studentReg">-</span>
                            </div>
                            <div>
                                <strong>Faculty:</strong> <span id="studentFaculty">-</span>
                            </div>
                            <div>
                                <strong>Campus:</strong> <span id="studentCampus">-</span>
                            </div>
                        </div>
                    </div>

                    <div class="form-grid" style="margin-bottom:10px;">
                    <!-- removed misplaced footer include -->
                    
                            <select name="action" id="action" required onchange="showComputerField()">
                                <option value="">-- Select Action --</option>
                                <option value="Self Study">Self Study</option>
                                <option value="Reading Books">Reading Books</option>
                                <option value="Browing">Browing</option>
                                <option value="Other">Other</option>
                                <option value="Computer Access">Computer Access</option>
                            </select>
                        </div>

                        <div class="form-group" id="computer-box" style="display: none;">
                            <label style="font-size:14px;">Computer Code</label>
                            <input type="text" name="computer_code" placeholder="COM001">
                        </div>
                        <div class="form-group" id="action-other-box" style="display: none;">
                            <label style="font-size:14px;">Specify Action</label>
                            <input type="text" id="action-other" name="action_other" placeholder="Describe purpose (e.g., Research)" />
                        </div>
                    </div>

                    <button type="submit" name="checkin_nfc" class="submit-btn" id="nfcSubmitBtn" style="width:100%;">
                        ✅ Check In Student
                    </button>
                </form>
            </div>
            
            <!-- NFC Form Handler (AJAX) -->
            <script>
            document.addEventListener('DOMContentLoaded', function() {
                const nfcForm = document.getElementById('nfcForm');
                const nfcStatus = document.getElementById('nfcStatus');

                async function postFormData(fd, actionUrl) {
                    try {
                        // some form controls are named "action" which can shadow form.action
                        // prefer the attribute value to avoid getting an HTML element
                        const raw = (typeof actionUrl === 'string' && actionUrl) ? actionUrl : (nfcForm.getAttribute('action') || nfcForm.action);
                        const url = new URL(raw, window.location.href).href;

                        const resp = await fetch(url, {
                            method: 'POST',
                            credentials: 'same-origin',
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'Accept': 'application/json'
                            },
                            body: fd
                        });

                        const text = await resp.text();
                        // Return status and URL to help debug 404s
                        try {
                            return { parsed: JSON.parse(text), text, url: resp.url, status: resp.status };
                        } catch (err) {
                            return { parsed: null, text, url: resp.url, status: resp.status };
                        }
                    } catch (err) {
                        return { error: err };
                    }
                }

                if (nfcForm) {
                    nfcForm.addEventListener('submit', async function(e) {
                        e.preventDefault();

                        // Validate action
                        const action = document.getElementById('action')?.value;
                        if (!action) {
                            alert('Please select an action');
                            return false;
                        }

                        // If computer access, validate computer code
                        if (action === 'Computer Access') {
                            const computerCode = nfcForm.querySelector('input[name="computer_code"]')?.value;
                            if (!computerCode || computerCode.trim() === '') {
                                alert('Please enter computer code');
                                return false;
                            }
                        }

                        // If action is Other, require specify field
                        if (action === 'Other') {
                            const otherVal = document.getElementById('action-other')?.value;
                            if (!otherVal || otherVal.trim() === '') {
                                alert('Please specify the action/purpose');
                                return false;
                            }
                        }

                        // Disable submit to prevent duplicates
                        const submitBtn = document.getElementById('nfcSubmitBtn');
                        submitBtn.disabled = true;
                        submitBtn.textContent = 'Processing...';

                        const fd = new FormData(nfcForm);
                        // include submit flag expected by server-side script
                        fd.append('checkin_nfc', '1');
                        // If action was 'Other', replace action field with the custom value
                        if (action === 'Other') {
                            const otherVal = document.getElementById('action-other')?.value || '';
                            fd.set('action', otherVal.trim());
                        }
                        // Optimistic UI: add temporary row to Currently Inside so user sees immediate result
                        const tempId = 'temp-' + Date.now();
                        const tempAttendance = {
                            id: tempId,
                            full_name: document.getElementById('studentName')?.textContent || '',
                            attender_type: 'Student',
                            reg_number: document.getElementById('studentReg')?.textContent || '',
                            action: action
                        };
                        appendCurrentlyInsideRow(tempAttendance, null);

                        const result = await postFormData(fd, nfcForm.getAttribute('action'));

                        // remove temporary row
                        removeCurrentlyInsideRow(tempId);

                        submitBtn.disabled = false;
                        submitBtn.textContent = action === 'Computer Access' ? '✅ Check In Student' : '✅ Check In Student';

                        if (result && result.error) {
                            nfcStatus.innerHTML = '❌ Error: ' + result.error.message;
                            return;
                        }

                        // Show status and URL for debugging 404s
                        if (result && result.status && result.status !== 200) {
                            nfcStatus.innerHTML = '❌ Server returned status ' + result.status + ' for ' + (result.url || nfcForm.action);
                            return;
                        }

                        // If server returned JSON with success flag
                        if (result.parsed && result.parsed.success) {
                            nfcStatus.innerHTML = '✅ ' + (result.parsed.message || 'Attendance recorded');
                            // audio + visual feedback
                            playBeep(); flashSuccess();
                            // If server returned attendance record, append to Currently Inside table
                            if (result.parsed.attendance && result.parsed.action === 'checked_in') {
                                appendCurrentlyInsideRow(result.parsed.attendance, result.parsed.student || null);
                            }
                            setTimeout(() => resetNFCForm(), 1200);
                            return;
                        }

                        // If redirect target contains success params, treat as success
                        if (result.url && (result.url.includes('nfc_action') || result.url.includes('success'))) {
                            nfcStatus.innerHTML = '✅ Attendance recorded';
                            setTimeout(() => resetNFCForm(), 1200);
                            return;
                        }

                        // Otherwise try to detect success from text
                        const bodyText = (result.text || '').toLowerCase();
                        if (bodyText.includes('checked in') || bodyText.includes('checked out') || bodyText.includes('attendance recorded')) {
                            nfcStatus.innerHTML = '✅ Attendance recorded';
                            setTimeout(() => resetNFCForm(), 1200);
                            return;
                        }

                        // Fallback: show server response snippet
                        nfcStatus.innerHTML = result.text ? result.text.substring(0, 400) : 'Unknown response from server';
                    });
                }
            });
            </script>
        </div>
        
        <!-- Manual Entry Section -->
        <div id="manual-section" class="content-section">
            <h2 class="section-title">✍️ Manual Registration</h2>
            
            <form method="POST" action="../actions/attendance_checkin.php" id="manualForm">
                <div class="form-grid">
                    <!-- Attender Type -->
                    <div class="form-group">
                        <label>Attender Type</label>
                        <select name="attender_type" id="attender_type" required onchange="toggleAttenderFields()">
                            <option value="">-- Select Type --</option>
                            <option value="Student">Student</option>
                            <option value="Lecturer">Lecturer</option>
                            <option value="Staff">Staff</option>
                            <option value="Visitor">Visitor</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                    
                    <!-- Full Name -->
                    <div class="form-group">
                        <label>Full Name</label>
                        <input type="text" name="full_name" required>
                    </div>
                    
                    <!-- Student Fields -->
                    <div class="form-group hidden" id="reg-box">
                        <label>Registration Number</label>
                        <input type="text" name="reg_number">
                    </div>
                    
                    <div class="form-group hidden" id="faculty-box">
                        <label>Faculty</label>
                        <select name="faculty">
                            <option value="">-- Select Faculty --</option>
                            <option value="CIS">CIS</option>
                            <option value="Law">Law</option>
                            <option value="ESM">ESM</option>
                            <option value="Education">Education</option>
                        </select>
                    </div>
                    
                    <!-- Lecturer Fields -->
                    <div class="form-group hidden" id="lecturer-category-box">
                        <label>Lecturer Category</label>
                        <select name="lecturer_category">
                            <option value="">-- Select Category --</option>
                            <option value="Full-Time">Full-Time Lecturer</option>
                            <option value="Part-Time">Part-Time Lecturer</option>
                        </select>
                    </div>
                    
                    <div class="form-group hidden" id="national-id-box">
                        <label>National ID</label>
                        <input type="text" name="national_id">
                    </div>
                    
                    <!-- Visitor Fields -->
                    <div class="form-group hidden" id="id-box">
                        <label>ID Number</label>
                        <input type="text" name="visitor_id">
                    </div>
                    
                    <div class="form-group hidden" id="phone-box">
                        <label>Phone Number</label>
                        <input type="text" name="phone_number">
                    </div>
                    
                    <div class="form-group hidden" id="occupation-box">
                        <label>Occupation</label>
                        <select name="occupation" onchange="toggleOtherOccupation()">
                            <option value="">-- Select Occupation --</option>
                            <option>Business Person</option>
                            <option>Teacher</option>
                            <option>Researcher</option>
                            <option>Government Worker</option>
                            <option>NGO Worker</option>
                            <option>Unemployed</option>
                            <option>Other</option>
                        </select>
                        <input type="text" name="occupation_other" class="hidden" 
                               placeholder="Specify occupation" style="margin-top: 10px;">
                    </div>
                    
                    <!-- Action -->
                    <div class="form-group">
                        <label>Action/Purpose</label>
                        <select name="action" id="action_manual" required onchange="showComputerField()">
                            <option value="">-- Select Action --</option>
                            <option value="Self Study">Self Study</option>
                            <option value="Reading Books">Reading Books</option>
                            <option value="Browing">Browing</option>
                            <option value="Other">Other</option>
                            <option value="Computer Access">Computer Access</option>
                        </select>
                    </div>

                    <!-- Other attender fields -->
                    <div class="form-group hidden" id="other-id-box">
                        <label>Other Identifier</label>
                        <input type="text" name="other_identifier" placeholder="Identifier or ID">
                    </div>

                    <div class="form-group hidden" id="other-phone-box">
                        <label>Telephone Number</label>
                        <input type="text" name="other_tel" placeholder="Phone number">
                    </div>
                    
                    <!-- Computer Code -->
                    <div class="form-group hidden" id="computer-box-manual">
                        <label>Computer Code</label>
                        <input type="text" name="computer_code" placeholder="e.g., PC-01">
                    </div>
                    <div class="form-group hidden" id="action-other-box-manual">
                        <label>Specify Action</label>
                        <input type="text" id="action-other-manual" name="action_other" placeholder="Describe purpose" />
                    </div>
                </div>
                
                <button type="submit" name="checkin_manual" class="submit-btn">
                    📝 Register Attendance
                </button>
            </form>
            
            <!-- Manual Form Handler (AJAX) -->
            <script>
            document.addEventListener('DOMContentLoaded', function() {
                const manualForm = document.getElementById('manualForm');

                async function postManual(fd, actionUrl) {
                    try {
                        const raw = (typeof actionUrl === 'string' && actionUrl) ? actionUrl : (manualForm.getAttribute('action') || manualForm.action);
                        const url = new URL(raw, window.location.href).href;
                        const resp = await fetch(url, {
                            method: 'POST',
                            credentials: 'same-origin',
                            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                            body: fd
                        });
                        const text = await resp.text();
                        try { return { parsed: JSON.parse(text), text, url: resp.url, status: resp.status }; } catch(e){ return { parsed: null, text, url: resp.url, status: resp.status }; }
                    } catch (err) { return { error: err }; }
                }

                if (manualForm) {
                    manualForm.addEventListener('submit', async function(e) {
                        e.preventDefault();

                        // Basic validation
                        const attenderType = manualForm.querySelector('select[name="attender_type"]')?.value;
                        const fullName = manualForm.querySelector('input[name="full_name"]')?.value;
                        const action = manualForm.querySelector('select[name="action"]')?.value;

                        if (!attenderType || !fullName || !action) {
                            alert('Please fill all required fields');
                            return false;
                        }

                        if (attenderType === 'Student') {
                            const regNumber = manualForm.querySelector('input[name="reg_number"]')?.value;
                            const faculty = manualForm.querySelector('select[name="faculty"]')?.value;
                            if (!regNumber || !faculty) {
                                alert('Please fill student details');
                                return false;
                            }
                        }

                        if (action === 'Computer Access') {
                            const computerCode = manualForm.querySelector('input[name="computer_code"]')?.value;
                            if (!computerCode || computerCode.trim() === '') {
                                alert('Please enter computer code');
                                return false;
                            }
                        }

                        // If action is Other, require specify field
                        if (action === 'Other') {
                            const otherVal = document.getElementById('action-other-manual')?.value;
                            if (!otherVal || otherVal.trim() === '') {
                                alert('Please specify the action/purpose');
                                return false;
                            }
                        }

                        const submitBtn = manualForm.querySelector('button[type="submit"]');
                        submitBtn.disabled = true;
                        submitBtn.textContent = 'Processing...';

                        const fd = new FormData(manualForm);
                        // include submit flag used by server
                        fd.append('checkin_manual', '1');
                        // If custom action provided, override the action field with its text
                        if (action === 'Other') {
                            const otherVal = document.getElementById('action-other-manual')?.value || '';
                            fd.set('action', otherVal.trim());
                        }
                        const result = await postManual(fd, manualForm.getAttribute('action'));

                        submitBtn.disabled = false;
                        submitBtn.textContent = '📝 Register Attendance';

                        if (result && result.error) {
                            alert('Error: ' + result.error.message);
                            return;
                        }

                        if (result && result.status && result.status !== 200) {
                            alert('Server returned status ' + result.status + ' for ' + (result.url || manualForm.action));
                            return;
                        }

                        if (result.parsed && result.parsed.success) {
                            alert(result.parsed.message || 'Attendance recorded');
                            // audio + visual feedback
                            playBeep(); flashSuccess();
                            // append to Currently Inside if attendance returned
                            if (result.parsed.attendance) {
                                appendCurrentlyInsideRow(result.parsed.attendance, null);
                            }
                            manualForm.reset();
                            return;
                        }

                        if (result.url && (result.url.includes('success') || result.url.includes('nfc_action'))) {
                            alert('Attendance recorded');
                            manualForm.reset();
                            return;
                        }

                        const bodyText = (result.text || '').toLowerCase();
                        if (bodyText.includes('attendance recorded') || bodyText.includes('checked in') || bodyText.includes('checked out')) {
                            alert('Attendance recorded');
                            manualForm.reset();
                            return;
                        }

                        // Fallback
                        alert('Server response received. See console for details.');
                    });
                }
            });
            </script>
        </div>
        
        <!-- Currently Inside Section -->
        <div class="currently-inside">
            <h2 class="section-title">👥 Currently Inside Library</h2>
            
            <?php
            // Get current inside list
            $sql = "SELECT * FROM attendance WHERE checkout_time IS NULL AND campus = '$campus' ORDER BY checkin_time DESC";
            $result = mysqli_query($conn, $sql);
            
            if (mysqli_num_rows($result) == 0): ?>
                <div style="text-align: center; padding: 40px; color: #888;">
                    <div style="font-size: 48px;">👥</div>
                    <p>No one currently inside the library</p>
                </div>
            <?php else: ?>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Type</th>
                                <th>ID / Reg</th>
                                <th>Action</th>
                                <th>Check-in Time</th>
                                <th>Duration</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($row = mysqli_fetch_assoc($result)): 
                                $duration = strtotime('now') - strtotime($row['checkin_time']);
                                $hours = floor($duration / 3600);
                                $minutes = floor(($duration % 3600) / 60);
                                
                                // Get identifier
                                if ($row['attender_type'] == "Visitor") {
                                    $identifier = $row['visitor_id'] ?? 'N/A';
                                } elseif ($row['attender_type'] == "Lecturer") {
                                    $identifier = $row['national_id'] ?? 'N/A';
                                } else {
                                    $identifier = $row['reg_number'] ?? 'N/A';
                                }
                            ?>
                                <tr data-attendance-id="<?php echo $row['id']; ?>">
                                    <td><strong><?php echo $row['full_name']; ?></strong></td>
                                    <td><?php echo $row['attender_type']; ?></td>
                                    <td><?php echo $identifier; ?></td>
                                    <td>
                                        <?php echo $row['action']; ?>
                                        <?php if (!empty($row['computer_code'])): ?>
                                            <br><small>PC: <?php echo $row['computer_code']; ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo date('H:i', strtotime($row['checkin_time'])); ?></td>
                                    <td><?php echo sprintf('%02d:%02d', $hours, $minutes); ?></td>
                                    <td>
                                        <a href="checkout.php?id=<?php echo $row['id']; ?>" class="checkout-btn">
                                            Check Out
                                        </a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Web NFC utility -->
    <script src="../assets/js/nfc.js"></script>

    <!-- JavaScript -->
    <script>
        // Audio + Visual feedback helpers
        let _audioCtx = null;
        let _audioEnabled = true;

        function initAudioIfNeeded() {
            if (_audioCtx) return;
            try {
                const AudioContext = window.AudioContext || window.webkitAudioContext;
                _audioCtx = new AudioContext();
            } catch (e) {
                _audioCtx = null;
            }
        }

        function setAudioEnabled(enabled) {
            _audioEnabled = !!enabled;
            try { localStorage.setItem('attendanceSound', _audioEnabled ? '1' : '0'); } catch(e){}
            const chk = document.getElementById('soundToggle'); if (chk) chk.checked = _audioEnabled;
        }

        function playBeep() {
            if (!_audioEnabled) return;
            initAudioIfNeeded();
            if (!_audioCtx) return;

            try {
                if (_audioCtx.state === 'suspended') {
                    _audioCtx.resume().catch(()=>{});
                }

                const osc = _audioCtx.createOscillator();
                const gain = _audioCtx.createGain();
                osc.type = 'sine';
                osc.frequency.value = 1100;
                gain.gain.value = 0.0001;
                osc.connect(gain);
                gain.connect(_audioCtx.destination);

                const now = _audioCtx.currentTime;
                gain.gain.setValueAtTime(0.0001, now);
                gain.gain.exponentialRampToValueAtTime(0.25, now + 0.01);
                osc.start(now);
                gain.gain.exponentialRampToValueAtTime(0.0001, now + 0.12);
                osc.stop(now + 0.15);

                setTimeout(()=>{
                    try { osc.disconnect(); gain.disconnect(); } catch(e){}
                }, 300);
            } catch (e) { console.error('Beep error', e); }
        }

        function flashSuccess() {
            const box = document.querySelector('.nfc-scanner-box');
            if (!box) return;
            box.classList.add('flash-success');
            setTimeout(()=>{ box.classList.remove('flash-success'); }, 220);
        }

        // Initialize sound toggle from storage
        document.addEventListener('DOMContentLoaded', function(){
            try {
                const v = localStorage.getItem('attendanceSound');
                _audioEnabled = v === null ? true : (v === '1');
            } catch(e) { _audioEnabled = true; }
            const chk = document.getElementById('soundToggle');
            if (chk) {
                chk.checked = _audioEnabled;
                chk.addEventListener('change', function(){ setAudioEnabled(this.checked); });
            }
        });
        // Android Web NFC State
        let webNfcScanner = null;
        let lastScanTime = 0;
        let lastScannedUID = '';
        const SCAN_COOLDOWN = 1200;

        document.addEventListener('DOMContentLoaded', function() {
            const startBtn = document.getElementById('startNfcBtn');
            const compatibility = NFC.checkCompatibility();

            if (!compatibility.supported) {
                updateNfcDeviceStatus('error', compatibility.message);
                if (startBtn) startBtn.disabled = true;
                return;
            }

            updateNfcDeviceStatus('ready', 'Android NFC is available. Tap Start NFC Scanner.');
            if (startBtn) startBtn.addEventListener('click', startAndroidNfcScanner);
        });

        async function startAndroidNfcScanner() {
            const startBtn = document.getElementById('startNfcBtn');
            const nfcStatus = document.getElementById('nfcStatus');

            try {
                if (startBtn) {
                    startBtn.disabled = true;
                    startBtn.textContent = '📡 NFC Scanner Active';
                }

                webNfcScanner = NFC.init({ timeout: 0 });
                await webNfcScanner.startScanning(
                    function(data) {
                        const cardUID = NFC.getUID(data);
                        if (!cardUID) {
                            nfcStatus.innerHTML = '❌ Card detected, but no usable NFC identifier was available.';
                            return;
                        }

                        const now = Date.now();
                        if (cardUID === lastScannedUID && (now - lastScanTime) < SCAN_COOLDOWN) return;

                        lastScannedUID = cardUID;
                        lastScanTime = now;
                        nfcStatus.innerHTML = '✅ NFC card detected. Processing...';
                        playBeep();
                        processCardUID(cardUID);
                    },
                    function(error) {
                        updateNfcDeviceStatus('error', error.message);
                        nfcStatus.innerHTML = '❌ ' + error.message;
                        if (startBtn) {
                            startBtn.disabled = false;
                            startBtn.textContent = '📡 Start NFC Scanner';
                        }
                    },
                    function(status) {
                        updateNfcDeviceStatus('active', status);
                        if (status.toLowerCase().includes('active')) {
                            nfcStatus.innerHTML = '👂 NFC active. Tap a student card on the back of the phone.';
                        }
                    }
                );
            } catch (error) {
                updateNfcDeviceStatus('error', error.message);
                nfcStatus.innerHTML = '❌ ' + error.message;
                if (startBtn) {
                    startBtn.disabled = false;
                    startBtn.textContent = '📡 Start NFC Scanner';
                }
            }
        }

        function updateNfcDeviceStatus(type, message) {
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

        async function processCardUID(cardUID) {
            const nfcStatus = document.getElementById('nfcStatus');
            
            try {
                nfcStatus.innerHTML = '<div class="loading"></div> Processing card...';
                
                // Lookup student
                const response = await fetch('../actions/nfc_lookup.php', {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                    body: 'nfc_uid=' + encodeURIComponent(cardUID)
                });

                let data = null;
                const text = await response.text();
                try {
                    data = JSON.parse(text);
                } catch (e) {
                    console.error('Non-JSON response from server:', text);
                    nfcStatus.innerHTML = '❌ Error: Invalid server response. Please try again.';
                    return;
                }
                
                if (data.success) {
                    // Student found
                    document.getElementById('studentName').textContent = data.student.full_name;
                    document.getElementById('studentReg').textContent = data.student.reg_number;
                    document.getElementById('studentFaculty').textContent = data.student.faculty;
                    document.getElementById('studentCampus').textContent = data.student.campus;
                    document.getElementById('nfc_uid').value = cardUID;
                    
                    // Check if already checked in
                    if (data.is_checked_in && data.attendance_record) {
                        // AUTO CHECKOUT FLOW
                        showAutoCheckout(data, cardUID);
                    } else {
                        // CHECK-IN FLOW
                        showCheckInForm(data);
                    }
                } else {
                    nfcStatus.innerHTML = '❌ ' + data.message;
                }
            } catch (error) {
                console.error('Error:', error);
                nfcStatus.innerHTML = '❌ Error: ' + error.message;
            }
        }
        
        function showCheckInForm(data) {
            const nfcForm = document.getElementById('nfcForm');
            const nfcStatus = document.getElementById('nfcStatus');
            
            // Remove any previous checkout messages
            const checkoutMsg = document.getElementById('studentInfo').querySelector('#checkoutMessage');
            if (checkoutMsg) checkoutMsg.remove();
            
            // Show form for check-in
            nfcForm.style.display = 'block';
            document.querySelector('.form-grid').style.display = 'grid';
            document.getElementById('nfcSubmitBtn').textContent = '✅ Check In Student';
            document.getElementById('nfcSubmitBtn').disabled = false;
            document.getElementById('nfcSubmitBtn').style.background = '#28a745';
            
            nfcStatus.innerHTML = '✅ Student found! Please select action below.';
        }
        
        function showAutoCheckout(data, cardUID) {
            const nfcForm = document.getElementById('nfcForm');
            const nfcStatus = document.getElementById('nfcStatus');
            const studentInfo = document.getElementById('studentInfo');
            const attendanceRecord = data.attendance_record;
            
            nfcStatus.innerHTML = '↩️ <strong>Processing checkout...</strong>';
            
            // Hide action selection
            document.querySelector('.form-grid').style.display = 'none';
            nfcForm.style.display = 'block';
            
            // Calculate duration
            const checkinTime = new Date(attendanceRecord.checkin_time);
            const checkoutTime = new Date();
            const durationMs = checkoutTime - checkinTime;
            const hours = Math.floor(durationMs / 3600000);
            const minutes = Math.floor((durationMs % 3600000) / 60000);
            
            // Create checkout message
            let checkoutHTML = `
            <div id="checkoutMessage" style="margin-top: 15px; padding: 15px; background: #d4edda; border-radius: 8px; color: #155724;">
                <h3 style="margin-bottom: 10px; color: #155724;">✅ Successfully Checked Out</h3>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px;">
                    <div>
                        <strong>📌 Activity:</strong> ${attendanceRecord.action}
                    </div>
                    <div>
                        <strong>⏱️ Duration:</strong> ${hours}h ${minutes}m
                    </div>
                    <div>
                        <strong>🕐 Check-in:</strong> ${new Date(attendanceRecord.checkin_time).toLocaleTimeString()}
                    </div>
                </div>
            </div>
            `;
            
            studentInfo.innerHTML += checkoutHTML;
            
            // Update button
            document.getElementById('nfcSubmitBtn').textContent = '✅ Checked Out Successfully';
            document.getElementById('nfcSubmitBtn').disabled = true;
            document.getElementById('nfcSubmitBtn').style.background = '#28a745';
            nfcStatus.innerHTML = '✅ <strong>' + data.student.full_name + ' checked out! Activity recorded.</strong>';
            // audio + visual confirmation
            playBeep(); flashSuccess();
            
            // Optimistically remove the row from Currently Inside for faster UX
            const attendanceRec = attendanceRecord || null;
            let removed = false;
            if (attendanceRec && attendanceRec.id) {
                // store a shallow copy in case we need to re-add on failure
                var savedAtt = Object.assign({}, attendanceRec, { full_name: data.student.full_name });
                removeCurrentlyInsideRow(attendanceRec.id);
                removed = true;
            }

            // Submit checkout in background (AJAX) with proper headers
            (async function(){
                try {
                    const fd = new FormData();
                    fd.append('nfc_uid', cardUID);
                    const resp = await fetch(new URL('../actions/attendance_checkin.php', window.location.href).href, {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json'
                        },
                        body: fd
                    });

                    const text = await resp.text();
                    let parsed = null;
                    try { parsed = JSON.parse(text); } catch(e) { parsed = null; }

                    if (resp.status !== 200) {
                        throw new Error('Server returned status ' + resp.status);
                    }

                    // if server returned success JSON, confirm UI; otherwise check text
                    if (parsed && parsed.success) {
                        nfcStatus.innerHTML = '✅ <strong>' + data.student.full_name + ' checked out! Activity recorded.</strong>';
                    } else if ((text||'').toLowerCase().includes('checked out') || (text||'').toLowerCase().includes('checked in')) {
                        nfcStatus.innerHTML = '✅ <strong>' + data.student.full_name + ' checked out! Activity recorded.</strong>';
                    } else {
                        throw new Error('Unexpected server response');
                    }

                } catch (err) {
                    console.error('Background checkout error', err);
                    nfcStatus.innerHTML = '❌ Checkout failed: ' + err.message;
                    // revert removal if we optimistically removed
                    if (removed && savedAtt) {
                        appendCurrentlyInsideRow(savedAtt, data.student || null);
                    }
                }
            })();
            
            // Reset after short delay for next scan
            setTimeout(() => {
                resetNFCForm();
            }, 2500);
        }
        
        function resetNFCForm() {
            const nfcForm = document.getElementById('nfcForm');
            const studentInfo = document.getElementById('studentInfo');
            const nfcStatus = document.getElementById('nfcStatus');
            
            nfcForm.style.display = 'none';
            document.querySelector('.form-grid').style.display = 'grid';
            
            // Reset student info
            document.getElementById('studentName').textContent = '-';
            document.getElementById('studentReg').textContent = '-';
            document.getElementById('studentFaculty').textContent = '-';
            document.getElementById('studentCampus').textContent = '-';
            
            // Remove checkout message if exists
            const checkoutMsg = studentInfo.querySelector('#checkoutMessage');
            if (checkoutMsg) checkoutMsg.remove();
            
            // Reset button
            document.getElementById('nfcSubmitBtn').textContent = '✅ Check In Student';
            document.getElementById('nfcSubmitBtn').disabled = false;
            document.getElementById('nfcSubmitBtn').style.background = '#28a745';
            
            nfcStatus.innerHTML = '👂 NFC active. Ready for the next card.';
            const nfcInputEl = document.getElementById('nfc-input');
            if (nfcInputEl && typeof nfcInputEl.focus === 'function') nfcInputEl.focus();
        }
        
        // Mode Switcher
        const modeBtns = document.querySelectorAll('.mode-btn');
        const nfcSection = document.getElementById('nfc-section');
        const manualSection = document.getElementById('manual-section');
        
        modeBtns.forEach(btn => {
            btn.addEventListener('click', function() {
                const mode = this.getAttribute('data-mode');
                
                // Update active button
                modeBtns.forEach(b => b.classList.remove('active'));
                this.classList.add('active');
                
                // Show corresponding section
                nfcSection.classList.remove('active');
                manualSection.classList.remove('active');
                
                if (mode === 'nfc') {
                    nfcSection.classList.add('active');
                    const nfcInputEl = document.getElementById('nfc-input');
                    if (nfcInputEl && typeof nfcInputEl.focus === 'function') nfcInputEl.focus();
                } else {
                    manualSection.classList.add('active');
                }
            });
        });

        // Intercept clicks on checkout links to perform AJAX checkout and remove row without reload
        document.addEventListener('click', function(e) {
            const el = e.target.closest && e.target.closest('.checkout-btn');
            if (!el) return;
            e.preventDefault();
            const href = el.getAttribute('href');
            if (!href) return;

            // Expecting URL like "checkout.php?id=123"
            (async function() {
                try {
                    el.classList.add('disabled');
                    const resp = await fetch(new URL(href, window.location.href).href, {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
                    });
                    const text = await resp.text();
                    let parsed = null;
                    try { parsed = JSON.parse(text); } catch(e) { parsed = null; }

                    if (resp.status === 200 && parsed && parsed.success) {
                        // Remove row from Currently Inside
                        removeCurrentlyInsideRow(parsed.id || extractIdFromUrl(href));
                        playBeep(); flashSuccess();
                    } else if (resp.status === 200 && (text||'').toLowerCase().includes('checked out')) {
                        removeCurrentlyInsideRow(extractIdFromUrl(href));
                        playBeep(); flashSuccess();
                    } else {
                        alert('Checkout failed. See console.');
                        console.error('Checkout response', resp.status, text);
                    }
                } catch (err) {
                    console.error('AJAX checkout error', err);
                    alert('Checkout request failed');
                } finally {
                    el.classList.remove('disabled');
                }
            })();
        });

        function extractIdFromUrl(u) {
            try {
                const url = new URL(u, window.location.href);
                return url.searchParams.get('id');
            } catch (e) { return null; }
        }
        
        // Manual Form Fields Toggle
        function toggleAttenderFields() {
            const type = document.getElementById('attender_type').value;
            
            // Hide all fields first
            document.getElementById('reg-box').classList.add('hidden');
            document.getElementById('faculty-box').classList.add('hidden');
            document.getElementById('id-box').classList.add('hidden');
            document.getElementById('phone-box').classList.add('hidden');
            document.getElementById('occupation-box').classList.add('hidden');
            document.getElementById('lecturer-category-box').classList.add('hidden');
            document.getElementById('national-id-box').classList.add('hidden');
            document.getElementById('other-id-box')?.classList.add('hidden');
            document.getElementById('other-phone-box')?.classList.add('hidden');
            
            // Show relevant fields
            if (type === "Student") {
                document.getElementById('reg-box').classList.remove('hidden');
                document.getElementById('faculty-box').classList.remove('hidden');
            } else if (type === "Lecturer") {
                document.getElementById('lecturer-category-box').classList.remove('hidden');
                document.getElementById('national-id-box').classList.remove('hidden');
            } else if (type === "Staff") {
                document.getElementById('national-id-box').classList.remove('hidden');
                document.getElementById('phone-box').classList.remove('hidden');
            } else if (type === "Visitor") {
                document.getElementById('id-box').classList.remove('hidden');
                document.getElementById('phone-box').classList.remove('hidden');
                document.getElementById('occupation-box').classList.remove('hidden');
            } else if (type === "Other") {
                document.getElementById('other-id-box').classList.remove('hidden');
                document.getElementById('other-phone-box').classList.remove('hidden');
            }
        }

        // Helper: append a row to Currently Inside table
        function appendCurrentlyInsideRow(att, student) {
            try {
                const currentlyInside = document.querySelector('.currently-inside');
                if (!currentlyInside) return;

                let tableContainer = currentlyInside.querySelector('.table-container');
                let tableBody;

                // If table does not exist yet (no one currently inside), create it
                if (!tableContainer) {
                    // try to remove placeholder message if present
                    const placeholder = Array.from(currentlyInside.children).find(c => c.tagName === 'DIV' && c.textContent && c.textContent.toLowerCase().includes('no one currently inside'));
                    if (placeholder) placeholder.remove();

                    tableContainer = document.createElement('div');
                    tableContainer.className = 'table-container';

                    const table = document.createElement('table');
                    const thead = document.createElement('thead');
                    thead.innerHTML = `
                        <tr>
                            <th>Name</th>
                            <th>Type</th>
                            <th>ID / Reg</th>
                            <th>Action</th>
                            <th>Check-in Time</th>
                            <th>Duration</th>
                            <th>Action</th>
                        </tr>
                    `;
                    const tbody = document.createElement('tbody');
                    table.appendChild(thead);
                    table.appendChild(tbody);
                    tableContainer.appendChild(table);
                    // append after the section title (h2)
                    const title = currentlyInside.querySelector('h2');
                    if (title && title.parentNode === currentlyInside) {
                        title.insertAdjacentElement('afterend', tableContainer);
                    } else {
                        currentlyInside.appendChild(tableContainer);
                    }

                    tableBody = table.querySelector('tbody');
                } else {
                    tableBody = tableContainer.querySelector('tbody');
                    if (!tableBody) return;
                }

                // Prevent duplicates: if id already exists, skip
                if (att && att.id) {
                    if (tableBody.querySelector('tr[data-attendance-id="' + att.id + '"]')) return;
                }

                const tr = document.createElement('tr');
                if (att && att.id) tr.setAttribute('data-attendance-id', att.id);

                const name = att.full_name || (student && student.full_name) || '';
                const type = att.attender_type || 'Student';
                const identifier = att.reg_number || att.visitor_id || att.national_id || 'N/A';
                const action = att.action || '';
                const checkinTime = att.checkin_time ? new Date(att.checkin_time).toLocaleTimeString() : new Date().toLocaleTimeString();

                tr.innerHTML = `
                    <td><strong>${escapeHtml(name)}</strong></td>
                    <td>${escapeHtml(type)}</td>
                    <td>${escapeHtml(identifier)}</td>
                    <td>${escapeHtml(action)}${att.computer_code ? '<br><small>PC: ' + escapeHtml(att.computer_code) + '</small>' : ''}</td>
                    <td>${escapeHtml(checkinTime)}</td>
                    <td>00:00</td>
                    <td><a href="checkout.php?id=${att.id}" class="checkout-btn">Check Out</a></td>
                `;

                // Prepend so newest appears on top
                if (tableBody.firstChild) tableBody.insertBefore(tr, tableBody.firstChild);
                else tableBody.appendChild(tr);
            } catch (e) { console.error('Append row error', e); }
        }

        // Helper: remove a row from Currently Inside table by attendance id
        function removeCurrentlyInsideRow(attId) {
            try {
                const currentlyInside = document.querySelector('.currently-inside');
                if (!currentlyInside) return false;

                const tableBody = currentlyInside.querySelector('.table-container table tbody');
                if (!tableBody) return false;
                const tr = tableBody.querySelector('tr[data-attendance-id="' + attId + '"]');
                if (tr) {
                    tr.remove();

                    // If no more rows, remove table and show placeholder
                    if (!tableBody.querySelector('tr')) {
                        const tableContainer = currentlyInside.querySelector('.table-container');
                        if (tableContainer) tableContainer.remove();

                        // show placeholder
                        const placeholder = document.createElement('div');
                        placeholder.style = 'text-align: center; padding: 40px; color: #888;';
                        placeholder.innerHTML = '<div style="font-size: 48px;">👥</div><p>No one currently inside the library</p>';
                        currentlyInside.appendChild(placeholder);
                    }

                    return true;
                }
            } catch (e) { console.error('Remove row error', e); }
            return false;
        }

        // simple HTML escape
        function escapeHtml(s){
            if (!s && s !== 0) return '';
            return String(s).replace(/[&<>"']/g, function(m){ return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":"&#39;"}[m]; });
        }
        
        function toggleOtherOccupation() {
            const occupation = document.querySelector('select[name="occupation"]').value;
            const otherInput = document.querySelector('input[name="occupation_other"]');
            
            if (occupation === "Other") {
                otherInput.classList.remove('hidden');
            } else {
                otherInput.classList.add('hidden');
                otherInput.value = '';
            }
        }
        
        function showComputerField() {
            // Find which form/section we're in
            const nfcForm = document.getElementById('nfcForm');
            const manualForm = document.getElementById('manualForm');
            
            let action = null;
            let computerBox = null;
            
            // Get action value and computer box based on form context
            if (nfcForm && nfcForm.style.display !== 'none') {
                action = document.getElementById('action')?.value;
                computerBox = document.getElementById('computer-box');
            } else if (manualForm) {
                action = document.getElementById('action_manual')?.value;
                computerBox = document.getElementById('computer-box-manual');
            }
            
            // Fallback: try to find by any action select
            if (!action) {
                const actionSelect = document.querySelector('select[name="action"]');
                action = actionSelect?.value;
            }
            
            // Fallback: try to find computer box
            if (!computerBox) {
                computerBox = document.getElementById('computer-box') || 
                             document.getElementById('computer-box-manual');
            }
            
            // show/hide computer code box
            if (computerBox && action === "Computer Access") {
                computerBox.style.display = 'block';
            } else if (computerBox) {
                computerBox.style.display = 'none';
            }

            // show/hide 'Other' action input
            const otherBox = document.getElementById('action-other-box') || document.getElementById('action-other-box-manual');
            const otherBoxNfc = document.getElementById('action-other-box');
            const otherBoxManual = document.getElementById('action-other-box-manual');
            if (otherBoxNfc) otherBoxNfc.style.display = (action === 'Other' && nfcFormVisible()) ? 'block' : 'none';
            if (otherBoxManual) otherBoxManual.style.display = (action === 'Other' && !nfcFormVisible()) ? 'block' : 'none';
        }

        function nfcFormVisible() {
            const nfcFormEl = document.getElementById('nfcForm');
            return nfcFormEl && nfcFormEl.style.display !== 'none';
        }
        
        // Auto-show computer field if needed
        document.addEventListener('DOMContentLoaded', function() {
            // Check URL parameter for mode
            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.get('manual') === '1') {
                document.querySelector('.mode-btn[data-mode="manual"]').click();
            }
            
            // Initialize fields
            toggleAttenderFields();
            showComputerField();
        });
    </script>

</script>
    <?php include "../includes/site_footer.php"; ?>
</body>
</html>
