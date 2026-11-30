<?php
require "../includes/auth.php";
require "../config/db.php";

$campus = $_SESSION['campus'];
$today = date("Y-m-d");

// Handle success message
$message = '';
if (isset($_GET['msg'])) {
    if ($_GET['msg'] === 'returned') {
        $message = '<div class="message success">✅ Book returned successfully!</div>';
    } elseif ($_GET['msg'] === 'not_found') {
        $message = '<div class="message error">⚠️ This item was already returned or could not be found for this campus.</div>';
    } elseif ($_GET['msg'] === 'error') {
        $message = '<div class="message error">❌ The return could not be saved. Please try again.</div>';
    } elseif ($_GET['msg'] === 'invalid') {
        $message = '<div class="message error">❌ Invalid return request.</div>';
    }
}

// Get borrowed books for current campus
$sql = "SELECT * FROM book_lending WHERE campus = '$campus' ORDER BY date_due ASC";
$result = mysqli_query($conn, $sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Returns Tracking</title>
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
        
        .returns-container {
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
            border-left: 5px solid #ffc107;
        }
        
        .header-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
            margin-bottom: 15px;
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
        
        /* Stats */
        .stats-summary {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 25px;
        }
        
        .stat-item {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            text-align: center;
        }
        
        .stat-value {
            font-size: 24px;
            font-weight: bold;
            color: #003366;
            margin-bottom: 5px;
        }
        
        .stat-label {
            color: #666;
            font-size: 14px;
        }
        
        /* Messages */
        .message {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 25px;
            font-weight: 500;
        }
        
        .message.success {
            background: #e6f7e9;
            color: #2e7d32;
            border-left: 4px solid #2e7d32;
        }

        .message.error {
            background: #ffecec;
            color: #b42318;
            border-left: 4px solid #b42318;
        }
        
        /* Main Content */
        .main-content {
            background: white;
            border-radius: 12px;
            padding: 30px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
        }
        
        /* Table */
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
        
        /* Borrower Info */
        .borrower-info {
            font-weight: 500;
            color: #003366;
        }
        
        .borrower-details {
            font-size: 13px;
            color: #666;
            margin-top: 5px;
        }
        
        /* Status Badges */
        .status-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 600;
            display: inline-block;
        }
        
        .status-returned {
            background: #e6f7e9;
            color: #2e7d32;
        }
        
        .status-overdue {
            background: #ffe6e6;
            color: #c62828;
        }
        
        .status-warning {
            background: #fff8e6;
            color: #f57c00;
        }
        
        .status-normal {
            background: #e6f0ff;
            color: #0066cc;
        }
        
        /* Action Buttons */
        .action-btn {
            padding: 8px 16px;
            border: none;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s;
        }
        
        .return-btn {
            background: #28a745;
            color: white;
        }
        
        .return-btn:hover {
            background: #218838;
        }
        
        .disabled-btn {
            background: #e9ecef;
            color: #6c757d;
            cursor: not-allowed;
        }
        
        /* Days Counter */
        .days-counter {
            font-weight: bold;
            font-size: 18px;
        }
        
        .days-overdue {
            color: #c62828;
        }
        
        .days-warning {
            color: #f57c00;
        }
        
        .days-normal {
            color: #2e7d32;
        }
        
        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #888;
        }
        
        .empty-state-icon {
            font-size: 60px;
            margin-bottom: 20px;
            opacity: 0.5;
        }
        
        /* Filter Controls */
        .filter-controls {
            display: flex;
            gap: 15px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        
        .filter-btn {
            padding: 10px 20px;
            background: #f0f4f8;
            border: none;
            border-radius: 6px;
            color: #003366;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .filter-btn.active {
            background: #0066cc;
            color: white;
        }
        
        .filter-btn:hover:not(.active) {
            background: #e0e6ef;
        }
        
        /* Mobile Responsive */
        @media (max-width: 768px) {
            .returns-container {
                padding: 0 15px;
            }
            
            .page-header {
                padding: 20px;
            }
            
            .main-content {
                padding: 20px;
            }
            
            .filter-controls {
                flex-direction: column;
            }
            
            .filter-btn {
                width: 100%;
            }
            
            .stats-summary {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        
        @media (max-width: 480px) {
            .stats-summary {
                grid-template-columns: 1fr;
            }
            
            .header-top {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .back-btn {
                width: 100%;
                justify-content: center;
            }
        }
    </style>
    <script>
        // Filter books by status
        function filterBooks(status, clickedButton = null) {
            const rows = document.querySelectorAll('tbody tr');
            const filterBtns = document.querySelectorAll('.filter-btn');

            // Update active filter button without depending on the browser's global event object.
            filterBtns.forEach(btn => btn.classList.remove('active'));
            if (clickedButton) {
                clickedButton.classList.add('active');
            } else {
                const defaultButton = Array.from(filterBtns).find(btn =>
                    (btn.getAttribute('onclick') || '').includes(`'${status}'`)
                );
                if (defaultButton) defaultButton.classList.add('active');
            }

            rows.forEach(row => {
                const rowStatus = row.getAttribute('data-status');
                row.style.display = (status === 'all' || rowStatus === status) ? '' : 'none';
            });
        }
        
        // Search functionality
        function searchBooks() {
            const searchTerm = document.getElementById('searchInput').value.toLowerCase();
            const rows = document.querySelectorAll('tbody tr');
            
            rows.forEach(row => {
                const rowText = row.textContent.toLowerCase();
                row.style.display = rowText.includes(searchTerm) ? '' : 'none';
            });
        }
        
        // Confirm return
        function confirmReturn(bookId, borrowerName, bookTitle) {
            if (confirm(`Confirm return of "${bookTitle}" by ${borrowerName}?`)) {
                window.location.href = `return_confirm.php?id=${bookId}`;
            }
        }
        
        // Initialize on page load
        document.addEventListener('DOMContentLoaded', function() {
            // Set default filter to active
            filterBooks('active');
        });
    </script>
</head>
<body>
    <div class="returns-container">
        <!-- Header -->
        <div class="page-header">
            <div class="header-top">
                <h1 class="page-title">📚 Borrowed Books Tracking</h1>
                <a href="../public/dashboard.php" class="back-btn">← Back to Dashboard</a>
            </div>
            <p style="color: #666; font-size: 16px;">
                Track pending and completed book returns for <?php echo ucfirst($campus); ?> Campus
            </p>
        </div>
        
        <!-- Success Message -->
        <?php echo $message; ?>
        
        <!-- Statistics Summary -->
        <div class="stats-summary">
            <?php
            // Calculate statistics
            $total_books = 0;
            $overdue_books = 0;
            $returned_books = 0;
            $due_soon = 0;
            
            mysqli_data_seek($result, 0); // Reset result pointer
            while ($book = mysqli_fetch_assoc($result)) {
                $total_books++;
                
                if ($book['date_returned']) {
                    $returned_books++;
                } else {
                    $due_date = strtotime($book['date_due']);
                    $days_left = floor(($due_date - strtotime($today)) / 86400);
                    
                    if ($days_left < 0) {
                        $overdue_books++;
                    } elseif ($days_left <= 3) {
                        $due_soon++;
                    }
                }
            }
            
            // Reset pointer again for main display
            mysqli_data_seek($result, 0);
            ?>
            
            <div class="stat-item">
                <div class="stat-value"><?php echo $total_books; ?></div>
                <div class="stat-label">Total Books</div>
            </div>
            
            <div class="stat-item">
                <div class="stat-value"><?php echo $overdue_books; ?></div>
                <div class="stat-label">Overdue</div>
            </div>
            
            <div class="stat-item">
                <div class="stat-value"><?php echo $due_soon; ?></div>
                <div class="stat-label">Due Soon (≤3 days)</div>
            </div>
            
            <div class="stat-item">
                <div class="stat-value"><?php echo $returned_books; ?></div>
                <div class="stat-label">Returned</div>
            </div>
        </div>
        
        <!-- Main Content -->
        <div class="main-content">
            <!-- Filter Controls -->
            <div class="filter-controls">
                <button class="filter-btn active" onclick="filterBooks('active', this)">
                    🔄 Active (<?php echo $total_books - $returned_books; ?>)
                </button>
                <button class="filter-btn" onclick="filterBooks('overdue', this)">
                    ⚠️ Overdue (<?php echo $overdue_books; ?>)
                </button>
                <button class="filter-btn" onclick="filterBooks('due_soon', this)">
                    ⏰ Due Soon (<?php echo $due_soon; ?>)
                </button>
                <button class="filter-btn" onclick="filterBooks('returned', this)">
                    ✅ Returned (<?php echo $returned_books; ?>)
                </button>
                <button class="filter-btn" onclick="filterBooks('all', this)">
                    📋 All (<?php echo $total_books; ?>)
                </button>
                
                <input type="text" id="searchInput" placeholder="🔍 Search books or borrowers..." 
                       oninput="searchBooks()" style="flex: 1; padding: 10px; border: 1px solid #ccc; border-radius: 6px;">
            </div>
            
            <!-- Books Table -->
            <div class="table-responsive">
                <?php if (mysqli_num_rows($result) == 0): ?>
                    <div class="empty-state">
                        <div class="empty-state-icon">📚</div>
                        <h3>No borrowed books found</h3>
                        <p>All books have been returned or no books have been borrowed yet.</p>
                    </div>
                <?php else: ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Borrower</th>
                                <th>Type</th>
                                <th>Book Details</th>
                                <th>Borrowed Date</th>
                                <th>Due Date</th>
                                <th>Days Left</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($book = mysqli_fetch_assoc($result)): 
                                $due_date = strtotime($book['date_due']);
                                $borrowed_date = strtotime($book['date_borrowed']);
                                $days_left = floor(($due_date - strtotime($today)) / 86400);
                                
                                // Determine status
                                if ($book['date_returned']) {
                                    $status = 'returned';
                                    $status_class = 'status-returned';
                                    $status_text = 'Returned';
                                    $days_display = '—';
                                    $days_class = '';
                                } else {
                                    if ($days_left < 0) {
                                        $status = 'overdue';
                                        $status_class = 'status-overdue';
                                        $status_text = abs($days_left) . ' days overdue';
                                        $days_display = abs($days_left);
                                        $days_class = 'days-overdue';
                                    } elseif ($days_left <= 3) {
                                        $status = 'due_soon';
                                        $status_class = 'status-warning';
                                        $status_text = $days_left . ' days left';
                                        $days_display = $days_left;
                                        $days_class = 'days-warning';
                                    } else {
                                        $status = 'active';
                                        $status_class = 'status-normal';
                                        $status_text = $days_left . ' days left';
                                        $days_display = $days_left;
                                        $days_class = 'days-normal';
                                    }
                                }
                                
                                // Borrower info
                                $borrower_info = '';
                                if ($book['borrower_type'] == 'Student') {
                                    $borrower_info = $book['reg_number'] ? "Reg: {$book['reg_number']}" : '';
                                } elseif ($book['borrower_type'] == 'Lecturer') {
                                    $borrower_info = "ID: {$book['national_id']}";
                                    if ($book['tel']) $borrower_info .= "<br>Tel: {$book['tel']}";
                                } elseif ($book['borrower_type'] == 'Visitor') {
                                    $borrower_info = "ID: {$book['visitor_id']}";
                                    if ($book['visitor_tel']) $borrower_info .= "<br>Tel: {$book['visitor_tel']}";
                                }
                            ?>
                                <tr data-status="<?php echo $status; ?>">
                                    <td>
                                        <div class="borrower-info"><?php echo $book['borrower_name']; ?></div>
                                        <div class="borrower-details"><?php echo $borrower_info; ?></div>
                                    </td>
                                    <td><?php echo $book['borrower_type']; ?></td>
                                    <td>
                                        <strong><?php echo $book['book_title']; ?></strong><br>
                                        <small>Code: <?php echo $book['book_code']; ?></small>
                                    </td>
                                    <td><?php echo date('d/m/Y', $borrowed_date); ?></td>
                                    <td><?php echo date('d/m/Y', $due_date); ?></td>
                                    <td>
                                        <span class="days-counter <?php echo $days_class; ?>">
                                            <?php echo $days_display; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="status-badge <?php echo $status_class; ?>">
                                            <?php echo $status_text; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($book['date_returned']): ?>
                                            <button class="action-btn disabled-btn" disabled>
                                                Returned
                                            </button>
                                        <?php else: ?>
                                            <button class="action-btn return-btn" 
                                                    onclick="confirmReturn(<?php echo $book['id']; ?>, '<?php echo addslashes($book['borrower_name']); ?>', '<?php echo addslashes($book['book_title']); ?>')">
                                                ↩️ Return
                                            </button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php include "../includes/site_footer.php"; ?>
</body>
</html>