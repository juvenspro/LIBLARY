<?php
require "../includes/auth.php";
require "../config/db.php";

// Get current user info
$campus = $_SESSION['campus'];
$role = $_SESSION['role'];

// Campus list for superadmin filter
$campuses = ['kigali', 'nyanza', 'rwamagana'];

// Date selection (default: today) with simple validation.
$selected_date = isset($_GET['date']) ? trim($_GET['date']) : date("Y-m-d");
$dateObj = DateTime::createFromFormat('Y-m-d', $selected_date);
if (!$dateObj || $dateObj->format('Y-m-d') !== $selected_date) {
    $selected_date = date("Y-m-d");
}

// Report type selection (default: attendance)
$allowed_report_types = ['attendance', 'borrowed', 'returned'];
$report_type = isset($_GET['type']) && in_array($_GET['type'], $allowed_report_types, true)
    ? $_GET['type'] : 'attendance';

// Attender name filter
$attender_name_filter = isset($_GET['attender_name']) ? trim($_GET['attender_name']) : '';

// Campus administrators are locked to their own campus. The system administrator
// sees All Campuses by default and may optionally select one campus.
$selected_campus = ($role === 'superadmin') ? '' : $campus;
if ($role === 'superadmin' && isset($_GET['campus']) && in_array($_GET['campus'], $campuses, true)) {
    $selected_campus = $_GET['campus'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daily Report</title>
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
        
        .report-container {
            max-width: 1400px;
            margin: 30px auto;
            padding: 0 20px;
        }
        
        /* Header */
        .page-header {
            background: white;
            border-radius: 12px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
            border-left: 5px solid #6f42c1;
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
        
        /* Filter Controls */
        .filter-controls {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 25px;
            margin-bottom: 30px;
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
            align-items: flex-end;
        }
        
        .filter-group {
            flex: 1;
            min-width: 200px;
        }
        
        .filter-group label {
            display: block;
            margin-bottom: 8px;
            color: #003366;
            font-weight: 600;
            font-size: 14px;
        }
        
        .filter-group input,
        .filter-group select {
            width: 100%;
            padding: 12px;
            border: 1px solid #ccc;
            border-radius: 6px;
            font-size: 15px;
        }
        
        .filter-group input:focus,
        .filter-group select:focus {
            border-color: #0066cc;
            outline: none;
            box-shadow: 0 0 0 3px rgba(0,102,204,0.1);
        }
        
        .filter-btns {
            display: flex;
            gap: 10px;
        }
        
        .filter-btn {
            padding: 12px 25px;
            background: #0066cc;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 15px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: background 0.3s;
        }
        
        .filter-btn:hover {
            background: #0055aa;
        }
        
        .print-btn {
            background: #28a745;
        }
        
        .print-btn:hover {
            background: #218838;
        }
        
        /* Report Type Tabs */
        .report-tabs {
            display: flex;
            gap: 10px;
            margin-top: 20px;
            border-bottom: 2px solid #e0e6ef;
            padding-bottom: 0;
        }
        
        .report-tab {
            padding: 15px 25px;
            background: none;
            border: none;
            cursor: pointer;
            font-size: 16px;
            font-weight: 600;
            color: #666;
            border-bottom: 3px solid transparent;
            transition: all 0.3s;
            position: relative;
            bottom: -2px;
        }
        
        .report-tab:hover {
            color: #0066cc;
        }
        
        .report-tab.active {
            color: #0066cc;
            border-bottom-color: #0066cc;
        }
        
        /* Report Sections */
        .report-section {
            background: white;
            border-radius: 12px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
        }
        
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid #e0e6ef;
        }
        
        .section-title {
            font-size: 22px;
            color: #003366;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .section-stats {
            font-size: 14px;
            color: #666;
            background: #f0f4f8;
            padding: 8px 15px;
            border-radius: 20px;
        }
        
        /* Tables */
        .table-responsive {
            overflow-x: auto;
            margin-top: 20px;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 1000px;
        }
        
        th {
            background: #f0f4f8;
            color: #003366;
            padding: 15px;
            text-align: left;
            font-weight: 600;
            border-bottom: 2px solid #e0e6ef;
            position: sticky;
            top: 0;
        }
        
        td {
            padding: 15px;
            border-bottom: 1px solid #eee;
        }
        
        tr:hover {
            background: #f9fbfd;
        }
        
        /* Status Badges */
        .badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 600;
            display: inline-block;
        }
        
        .badge-student {
            background: #e6f0ff;
            color: #0066cc;
        }
        
        .badge-lecturer {
            background: #fff0e6;
            color: #f57c00;
        }
        
        .badge-visitor {
            background: #f0e6ff;
            color: #6f42c1;
        }
        
        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 40px;
            color: #888;
        }
        
        .empty-state-icon {
            font-size: 50px;
            margin-bottom: 15px;
            opacity: 0.5;
        }
        
        /* Date Navigation */
        .date-navigation {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-top: 15px;
        }
        
        .date-nav-btn {
            padding: 10px 15px;
            background: #f0f4f8;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .date-nav-btn:hover {
            background: #e0e6ef;
        }
        
        /* Mobile Responsive */
        @media (max-width: 768px) {
            .report-container {
                padding: 0 15px;
            }
            
            .page-header {
                padding: 20px;
            }
            
            .report-section {
                padding: 20px;
            }
            
            .filter-controls {
                flex-direction: column;
                align-items: stretch;
            }
            
            .filter-group {
                min-width: 100%;
            }
            
            .filter-btns {
                flex-direction: column;
            }
            
            .filter-btn {
                width: 100%;
                justify-content: center;
            }
            
            .section-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }
            
            .report-tabs {
                flex-wrap: wrap;
                gap: 5px;
            }
            
            .report-tab {
                padding: 12px 15px;
                font-size: 14px;
            }
        }
        
        @media (max-width: 480px) {
            .header-top {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .back-btn {
                width: 100%;
                justify-content: center;
            }
        }
        
        /* Print Styles */
        /* Try to reduce browser-added headers/footers and margins. Note: some browsers still print URL/date
           in the page margins; users should disable 'Headers and footers' in the print dialog for a clean print. */
        @page { size: landscape; margin: 5mm; }
        @media print {
            html, body { height: auto; margin: 0; padding: 0; }
            body { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            body * {
                visibility: hidden;
            }
            
            .report-container, .report-container * {
                visibility: visible;
            }
            
            .report-container {
                position: relative;
                left: 0;
                top: 0;
                width: 100%;
                box-shadow: none;
                padding: 0;
                margin: 0;
                max-width: 100%;
            }
            
            .filter-controls, .report-tabs, .back-btn, .print-btn, .section-stats, .page-header {
                display: none !important;
            }
            
            .report-section {
                box-shadow: none;
                border: 1px solid #ddd;
                page-break-inside: avoid;
                padding: 10px;
                margin: 0;
            }

            /* Avoid accidental blank first page by preventing page-break before first section */
            .report-section:first-of-type { break-before: auto; page-break-before: avoid; }
            
            .section-header {
                margin-bottom: 10px;
                padding-bottom: 5px;
            }
            
            .section-title {
                font-size: 14px;
            }
            
            .table-responsive {
                overflow: visible;
                margin: 0;
            }
            
            table {
                font-size: 10px;
                min-width: auto;
                width: 100%;
            }
            
            th {
                padding: 4px 5px;
                border-bottom: 1px solid #999;
                background: #f0f0f0;
                font-size: 9px;
            }
            
            td {
                padding: 3px 4px;
                border-bottom: 0.5px solid #ddd;
                word-break: break-word;
            }
            
            /* Minimize column widths */
            th:nth-child(1), td:nth-child(1) { width: 12%; } /* Borrower */
            th:nth-child(2), td:nth-child(2) { width: 15%; } /* Item Details */
            th:nth-child(3), td:nth-child(3) { width: 8%; }  /* Item Type */
            th:nth-child(4), td:nth-child(4) { width: 8%; }  /* Date Borrowed */
            th:nth-child(5), td:nth-child(5) { width: 8%; }  /* Date Due */
            th:nth-child(6), td:nth-child(6) { width: 8%; }  /* Date Returned */
            th:nth-child(7), td:nth-child(7) { width: 8%; }  /* Return Status */
            th:nth-child(8), td:nth-child(8) { width: 10%; } /* Issued By */
            th:nth-child(9), td:nth-child(9) { width: 10%; } /* Received By */
            
            td strong {
                font-weight: bold;
            }
            
            td small {
                display: block;
                font-size: 8px;
                color: #666;
            }
        }
    </style>
    <script>
        // Switch report type
        function switchReport(type) {
            const dateInput = document.querySelector('input[name="date"]').value;
            const currentUrl = new URL(window.location);
            currentUrl.searchParams.set('type', type);
            currentUrl.searchParams.set('date', dateInput);
            // Clear attender name filter when switching reports
            currentUrl.searchParams.delete('attender_name');
            window.location.href = currentUrl.toString();
        }
        
        // Print report
        function printReport() {
            window.print();
        }
        
        // Quick date navigation
        function navigateDate(days) {
            const dateInput = document.querySelector('input[name="date"]');
            const currentDate = new Date(dateInput.value);
            currentDate.setDate(currentDate.getDate() + days);
            
            // Format date as YYYY-MM-DD
            const formattedDate = currentDate.toISOString().split('T')[0];
            dateInput.value = formattedDate;
            
            // Submit form
            document.getElementById('filterForm').submit();
        }
        
        // Initialize date picker max to today
        document.addEventListener('DOMContentLoaded', function() {
            const today = new Date().toISOString().split('T')[0];
            document.querySelector('input[name="date"]').max = today;
        });
    </script>
</head>
<body>
    <div class="report-container">
        <!-- Header -->
        <div class="page-header">
            <div class="header-top">
                <h1 class="page-title">📊 Daily Report</h1>
                <a href="dashboard.php" class="back-btn">← Back to Dashboard</a>
            </div>
            <p style="color: #666; font-size: 16px;">
                View detailed reports for library activities
                <?php if ($role == 'superadmin'): ?>
                    | <strong>System Administrator View</strong>
                <?php endif; ?>
            </p>
        </div>
        
        <!-- Filter Controls -->
        <form method="GET" id="filterForm" class="filter-controls">
            <div class="filter-group">
                <label>Select Date</label>
                <input type="date" name="date" value="<?php echo $selected_date; ?>" required>
                <div class="date-navigation">
                    <button type="button" class="date-nav-btn" onclick="navigateDate(-1)">
                        ← Previous Day
                    </button>
                    <button type="button" class="date-nav-btn" onclick="navigateDate(1)">
                        Next Day →
                    </button>
                </div>
            </div>
            
            <?php if ($report_type == 'attendance'): ?>
                <div class="filter-group">
                    <label>Filter by Attender Name</label>
                    <input type="text" name="attender_name" placeholder="Enter name..." value="<?php echo htmlspecialchars($attender_name_filter); ?>">
                </div>
            <?php endif; ?>
            
            <?php if ($role == 'superadmin'): ?>
                <div class="filter-group">
                    <label>Select Campus</label>
                    <select name="campus">
                        <option value="">All Campuses</option>
                        <?php foreach ($campuses as $campus_option): ?>
                            <option value="<?php echo $campus_option; ?>" 
                                <?php echo $selected_campus == $campus_option ? 'selected' : ''; ?>>
                                <?php echo ucfirst($campus_option); ?> Campus
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>
            
            <input type="hidden" name="type" value="<?php echo $report_type; ?>">
            
            <div class="filter-btns">
                <button type="submit" class="filter-btn">
                    🔍 View Report
                </button>
                <button type="button" class="filter-btn print-btn" onclick="printReport()">
                    🖨️ Print Report
                </button>
            </div>
        </form>
        
        <!-- Report Type Navigation Tabs -->
        <div class="report-tabs">
            <button type="button" class="report-tab <?php echo $report_type == 'attendance' ? 'active' : ''; ?>" 
                onclick="switchReport('attendance')">
                📝 Attendance
            </button>
            <button type="button" class="report-tab <?php echo $report_type == 'borrowed' ? 'active' : ''; ?>" 
                onclick="switchReport('borrowed')">
                📚 Books Borrowed
            </button>
            <button type="button" class="report-tab <?php echo $report_type == 'returned' ? 'active' : ''; ?>" 
                onclick="switchReport('returned')">
                🔄 Books Returned
            </button>
        </div>
        
        
        <!-- Attendance Report -->
        <?php if ($report_type == 'attendance'): ?>
        <div class="report-section">
            <div class="section-header">
                <h2 class="section-title">📝 Attendance Report</h2>
                <div class="section-stats">
                    Date: <?php echo date('d F Y', strtotime($selected_date)); ?>
                    <?php if ($role == 'superadmin'): ?>
                        | Campus: <?php echo $selected_campus ? ucfirst($selected_campus) . ' Campus' : 'All Campuses'; ?>
                    <?php endif; ?>
                </div>
            </div>
            
            <?php
            // Build attendance query
            $att_where = "DATE(a.checkin_time) = '$selected_date'";
            if ($selected_campus) {
                $att_where .= " AND a.campus = '$selected_campus'";
            }
            if ($attender_name_filter) {
                $att_where .= " AND a.full_name LIKE '%" . mysqli_real_escape_string($conn, $attender_name_filter) . "%'";
            }
            
            if (db_column_exists($conn, 'attendance', 'recorded_by')) {
                $sql_att = "SELECT a.*, u.full_name AS recorded_by_name
                            FROM attendance a
                            LEFT JOIN users u ON a.recorded_by = u.id
                            WHERE $att_where
                            ORDER BY a.checkin_time DESC";
            } else {
                // Compatibility fallback for an older database that could not be altered.
                $sql_att = "SELECT a.*, NULL AS recorded_by_name
                            FROM attendance a
                            WHERE $att_where
                            ORDER BY a.checkin_time DESC";
            }
            $att_result = mysqli_query($conn, $sql_att);
            $att_count = $att_result ? mysqli_num_rows($att_result) : 0;
            ?>
            
            <div class="table-responsive">
                <?php if ($att_count == 0): ?>
                    <div class="empty-state">
                        <div class="empty-state-icon">👥</div>
                        <h3>No attendance records found</h3>
                        <p>No one visited the library on this date.</p>
                    </div>
                <?php else: ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Type</th>
                                <th>Full Name</th>
                                <th>Identifier</th>
                                <th>Faculty/Occupation</th>
                                <th>Action</th>
                                <th>Computer Code</th>
                                <th>Check-in Time</th>
                                <th>Check-out Time</th>
                                <th>Recorded By</th>
                                <th>Duration</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($row = mysqli_fetch_assoc($att_result)): 
                                // Get identifier and extra info
                                if ($row['attender_type'] == "Visitor") {
                                    $identifier = "ID: " . ($row['visitor_id'] ?? 'N/A');
                                    $extra = "Occupation: " . ($row['occupation'] ?? 'N/A');
                                    $badge_class = "badge-visitor";
                                } elseif ($row['attender_type'] == "Lecturer") {
                                    $identifier = "Nat. ID: " . ($row['national_id'] ?? 'N/A');
                                    $extra = "Category: " . ($row['lecturer_category'] ?? 'N/A');
                                    $badge_class = "badge-lecturer";
                                } else {
                                    $identifier = $row['reg_number'] ?? 'N/A';
                                    $extra = $row['faculty'] ?? 'N/A';
                                    $badge_class = "badge-student";
                                }
                                
                                // Calculate duration
                                $duration = '—';
                                if ($row['checkout_time']) {
                                    $checkin = strtotime($row['checkin_time']);
                                    $checkout = strtotime($row['checkout_time']);
                                    $diff = $checkout - $checkin;
                                    $hours = floor($diff / 3600);
                                    $minutes = floor(($diff % 3600) / 60);
                                    $duration = sprintf('%02d:%02d', $hours, $minutes);
                                }
                            ?>
                                <tr>
                                    <td>
                                        <span class="badge <?php echo $badge_class; ?>">
                                            <?php echo $row['attender_type']; ?>
                                        </span>
                                    </td>
                                    <td><strong><?php echo $row['full_name']; ?></strong></td>
                                    <td><?php echo $identifier; ?></td>
                                    <td><?php echo $extra; ?></td>
                                    <td><?php echo $row['action']; ?></td>
                                    <td><?php echo $row['computer_code'] ?? '—'; ?></td>
                                    <td><?php echo date('H:i', strtotime($row['checkin_time'])); ?></td>
                                    <td>
                                        <?php echo $row['checkout_time'] ? date('H:i', strtotime($row['checkout_time'])) : '—'; ?>
                                    </td>
                                    <td><?php echo $row['recorded_by_name'] ?? '—'; ?></td>
                                    <td><?php echo $duration; ?></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
        
        
        <!-- Books Borrowed Report -->
        <?php if ($report_type == 'borrowed'): ?>
        <div class="report-section">
            <div class="section-header">
                <h2 class="section-title">📚 Books Borrowed</h2>
                <div class="section-stats">
                    <?php
                    $borrow_where = "DATE(bl.date_borrowed) = '$selected_date'";
                    if ($selected_campus) {
                        $borrow_where .= " AND bl.campus = '$selected_campus'";
                    }
                    
                    $sql_borrow = "SELECT COUNT(*) as count FROM book_lending bl WHERE $borrow_where";
                    $borrow_count = mysqli_fetch_assoc(mysqli_query($conn, $sql_borrow))['count'];
                    ?>
                    <?php echo $borrow_count; ?> items borrowed
                </div>
            </div>
            
            <div class="table-responsive">
                <?php
                // Select raw book_lending rows; resolve user names in PHP to avoid JOIN errors if columns are absent
                $sql_borrow_full = "SELECT bl.* FROM book_lending bl WHERE $borrow_where ORDER BY bl.date_borrowed DESC";
                $borrow_result = mysqli_query($conn, $sql_borrow_full);
                
                if ($borrow_count == 0): ?>
                    <div class="empty-state">
                        <div class="empty-state-icon">📖</div>
                        <h3>No books borrowed on this date</h3>
                    </div>
                <?php else: ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Borrower</th>
                                <th>Type</th>
                                <th>Item Details</th>
                                <th>Item Type</th>
                                <th>Date Borrowed</th>
                                <th>Due Date</th>
                                <th>Status</th>
                                <th>Made by</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($book = mysqli_fetch_assoc($borrow_result)): 
                                // Borrower info
                                $borrower_info = '';
                                if ($book['borrower_type'] == 'Student') {
                                    $borrower_info = $book['reg_number'] ? "<small>Reg: {$book['reg_number']}</small>" : '';
                                } elseif ($book['borrower_type'] == 'Lecturer') {
                                    $borrower_info = "<small>ID: {$book['national_id']}</small>";
                                } elseif ($book['borrower_type'] == 'Visitor') {
                                    $borrower_info = "<small>ID: {$book['visitor_id']}</small>";
                                }
                                
                                // Status
                                $due_date = strtotime($book['date_due']);
                                $today = strtotime(date('Y-m-d'));
                                $days_left = floor(($due_date - $today) / 86400);
                                
                                if ($book['date_returned']) {
                                    $status = '<span class="badge" style="background: #e6f7e9; color: #2e7d32;">Returned</span>';
                                } elseif ($days_left < 0) {
                                    $status = '<span class="badge" style="background: #ffe6e6; color: #c62828;">' . abs($days_left) . ' days overdue</span>';
                                } elseif ($days_left <= 3) {
                                    $status = '<span class="badge" style="background: #fff8e6; color: #f57c00;">' . $days_left . ' days left</span>';
                                } else {
                                    $status = '<span class="badge" style="background: #e6f0ff; color: #0066cc;">' . $days_left . ' days left</span>';
                                }
                            ?>
                                <tr>
                                    <td>
                                        <strong><?php echo $book['borrower_name']; ?></strong><br>
                                        <?php echo $borrower_info; ?>
                                    </td>
                                    <td><?php echo $book['borrower_type']; ?></td>
                                    <td>
                                        <strong><?php echo $book['book_title']; ?></strong><br>
                                        <small>Code: <?php echo $book['book_code']; ?></small>
                                    </td>
                                    <td>
                                        <?php
                                        // Determine item type defensively: prefer explicit item_type, else infer from computer fields
                                        $isComputer = (isset($book['item_type']) && $book['item_type'] === 'Computer') || !empty($book['computer_code']) || !empty($book['computer_type']);
                                        if ($isComputer): ?>
                                            <strong>Computer</strong><br>
                                            <small>Type: <?php echo !empty($book['computer_type']) ? $book['computer_type'] : 'N/A'; ?><br>
                                            Code: <?php echo !empty($book['computer_code']) ? $book['computer_code'] : 'N/A'; ?></small>
                                        <?php else: ?>
                                            <strong>Book</strong>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo date('d/m/Y H:i', strtotime($book['date_borrowed'])); ?></td>
                                    <td><?php echo date('d/m/Y', strtotime($book['date_due'])); ?></td>
                                    <td><?php echo $status; ?></td>
                                    <td>
                                        <?php
                                        // Show who issued/recorded this book
                                        $issued_by = '—';
                                        if (!empty($book['recorded_by'])) {
                                            $rb = mysqli_fetch_assoc(mysqli_query($conn, "SELECT full_name FROM users WHERE id=" . intval($book['recorded_by'])));
                                            if ($rb && !empty($rb['full_name'])) $issued_by = $rb['full_name'];
                                        }
                                        echo $issued_by;
                                        ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
        
        
        <!-- Books Returned Report -->
        <?php if ($report_type == 'returned'): ?>
        <div class="report-section">
            <div class="section-header">
                <h2 class="section-title">🔄 Books Returned</h2>
                <div class="section-stats">
                    <?php
                    $return_where = "DATE(bl.date_returned) = '$selected_date'";
                    if ($selected_campus) {
                        $return_where .= " AND bl.campus = '$selected_campus'";
                    }
                    
                    $sql_return = "SELECT COUNT(*) as count FROM book_lending bl WHERE $return_where";
                    $return_count = mysqli_fetch_assoc(mysqli_query($conn, $sql_return))['count'];
                    ?>
                    <?php echo $return_count; ?> items returned
                </div>
            </div>
            
            <div class="table-responsive">
                <?php
                // Select raw book_lending rows; we'll resolve recorder names in PHP and show return-processor when available
                $sql_return_full = "SELECT bl.* FROM book_lending bl WHERE $return_where ORDER BY bl.date_returned DESC";
                $return_result = mysqli_query($conn, $sql_return_full);
                
                if ($return_count == 0): ?>
                    <div class="empty-state">
                        <div class="empty-state-icon">✅</div>
                        <h3>No books returned on this date</h3>
                    </div>
                <?php else: ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Borrower</th>
                                <th>Item Details</th>
                                <th>Item Type</th>
                                <th>Date Borrowed</th>
                                <th>Date Due</th>
                                <th>Date Returned</th>
                                <th>Return Status</th>
                                <th>Issued By</th>
                                <th>Received By</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($book = mysqli_fetch_assoc($return_result)): 
                                // Borrower info
                                $borrower_info = '';
                                if ($book['borrower_type'] == 'Student') {
                                    $borrower_info = "<small>Reg: {$book['reg_number']}</small>";
                                } elseif ($book['borrower_type'] == 'Lecturer') {
                                    $borrower_info = "<small>ID: {$book['national_id']}</small>";
                                } elseif ($book['borrower_type'] == 'Visitor') {
                                    $borrower_info = "<small>ID: {$book['visitor_id']}</small>";
                                }
                                
                                // Return status (on time or late)
                                $due_date = strtotime($book['date_due']);
                                $return_date = strtotime($book['date_returned']);
                                $days_late = floor(($return_date - $due_date) / 86400);
                                
                                if ($days_late <= 0) {
                                    $status = '<span class="badge" style="background: #e6f7e9; color: #2e7d32;">On Time</span>';
                                } else {
                                    $status = '<span class="badge" style="background: #ffe6e6; color: #c62828;">' . $days_late . ' days late</span>';
                                }
                            ?>
                                <tr>
                                    <td>
                                        <strong><?php echo $book['borrower_name']; ?></strong><br>
                                        <?php echo $borrower_info; ?>
                                    </td>
                                    <td>
                                        <strong><?php echo $book['book_title']; ?></strong><br>
                                        <small>Code: <?php echo $book['book_code']; ?></small>
                                    </td>
                                    <td>
                                        <?php
                                        $isComputer = (isset($book['item_type']) && $book['item_type'] === 'Computer') || !empty($book['computer_code']) || !empty($book['computer_type']);
                                        if ($isComputer): ?>
                                            <strong>Computer</strong><br>
                                            <small>Type: <?php echo !empty($book['computer_type']) ? $book['computer_type'] : 'N/A'; ?><br>
                                            Code: <?php echo !empty($book['computer_code']) ? $book['computer_code'] : 'N/A'; ?></small>
                                        <?php else: ?>
                                            <strong>Book</strong>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo date('d/m/Y', strtotime($book['date_borrowed'])); ?></td>
                                    <td><?php echo date('d/m/Y', strtotime($book['date_due'])); ?></td>
                                    <td><?php echo date('d/m/Y H:i', strtotime($book['date_returned'])); ?></td>
                                    <td><?php echo $status; ?></td>
                                    <td>
                                        <?php
                                        // Issued by
                                        $issued_by = '—';
                                        if (!empty($book['recorded_by'])) {
                                            $rb = mysqli_fetch_assoc(mysqli_query($conn, "SELECT full_name FROM users WHERE id=" . intval($book['recorded_by'])));
                                            if ($rb && !empty($rb['full_name'])) $issued_by = $rb['full_name'];
                                        }
                                        echo $issued_by;
                                        ?>
                                    </td>
                                    <td>
                                        <?php
                                        // Returned by (who processed the return)
                                        $received_by = '—';
                                        if (!empty($book['returned_by'])) {
                                            $r2 = mysqli_fetch_assoc(mysqli_query($conn, "SELECT full_name FROM users WHERE id=" . intval($book['returned_by'])));
                                            if ($r2 && !empty($r2['full_name'])) $received_by = $r2['full_name'];
                                        }
                                        echo $received_by;
                                        ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
    <?php include "../includes/site_footer.php"; ?>
</body>
</html>