<?php
// This file has been moved to pages/lending.php
// Redirecting to the correct location
header("Location: ../pages/lending.php");
exit();
?>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Borrowing</title>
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
        
        .lending-container {
            max-width: 900px;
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
            border-left: 5px solid #28a745;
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
            }
            align-items: center;
            gap: 8px;
        }
        
        /* Form Container */
        .form-container {
            background: white;
            border-radius: 12px;
            padding: 30px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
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
        
        /* Form Grid */
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 25px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group.full-width {
            grid-column: 1 / -1;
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
        
        /* Borrower Type Fields */
        .borrower-fields {
            display: none;
            background: #f8f9fa;
            border-radius: 8px;
            padding: 20px;
            margin-top: 10px;
            margin-bottom: 20px;
            border-left: 4px solid #0066cc;
        }
        
        .borrower-fields.active {
            display: block;
        }
        
        /* Date Fields */
        .date-fields {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            background: #f8f9fa;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
        }
        
        /* Submit Button */
        .submit-btn {
            background: #28a745;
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
            width: 100%;
            justify-content: center;
        }
        
        .submit-btn:hover {
            background: #218838;
        }
        
        /* Mobile Responsive */
        @media (max-width: 768px) {
            .lending-container {
                padding: 0 15px;
            }
            
            .form-container {
                padding: 20px;
            }
            
            .page-header {
                padding: 20px;
            }
            
            .form-grid {
                grid-template-columns: 1fr;
            }
            
            .date-fields {
                grid-template-columns: 1fr;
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
        
        /* Auto-suggest for student search */
        .student-search {
            position: relative;
        }
        
        .suggestions {
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            background: white;
            border: 1px solid #ccc;
            border-radius: 6px;
            max-height: 200px;
            overflow-y: auto;
            display: none;
            z-index: 1000;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        
        .suggestion-item {
            padding: 10px 15px;
            cursor: pointer;
            border-bottom: 1px solid #eee;
        }
        
        .suggestion-item:hover {
            background: #f0f4f8;
        }
        
        .suggestion-item:last-child {
            border-bottom: none;
        }
    </style>
</head>
    <?php include "../includes/site_footer.php"; ?>
</body>
</html>
        <div class="page-header">
            <div class="header-top">
                <h1 class="page-title">📚 Book Borrowing</h1>
                <a href="dashboard.php" class="back-btn">← Back to Dashboard</a>
            </div>
            <p style="color: #666; font-size: 16px;">
                Record books borrowed by students, lecturers, and visitors
            </p>
        </div>
        
        <!-- Success Message -->
        <?php echo $message; ?>
        
        <!-- Form Container -->
        <div class="form-container">
            <form action="../actions/lending_add.php" method="POST">
                <!-- Borrower Information -->
                <h2 style="color: #003366; margin-bottom: 20px; font-size: 20px;">👤 Borrower Information</h2>
                
                <div class="form-grid">
                    <div class="form-group">
                        <label>Borrower Name</label>
                        <input type="text" name="name" id="borrowerName" required placeholder="Enter full name">
                    </div>
                    
                    <div class="form-group">
                        <label>Borrower Type</label>
                        <select name="type" id="borrower_type" required onchange="toggleBorrowerFields()">
                            <option value="">-- Select Type --</option>
                            <option value="Student">Student</option>
                            <option value="Lecturer">Lecturer</option>
                            <option value="Visitor">Visitor</option>
                            <option value="Staff">Staff</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                </div>

                <!-- Item Type (Book or Computer) -->
                <div class="form-grid" style="margin-top:10px;">
                    <div class="form-group">
                        <label>Item Type</label>
                        <select name="item_type" id="item_type" required onchange="toggleItemFields()">
                            <option value="Book">Book</option>
                            <option value="Computer">Computer</option>
                        </select>
                    </div>
                </div>
                
                <!-- Student Fields -->
                <div id="student-fields" class="borrower-fields">
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Registration Number</label>
                            <input type="text" name="reg_number" placeholder="e.g., 2024/CS/001">
                        </div>
                    </div>
                </div>
                
                <!-- Lecturer Fields -->
                <div id="lecturer-fields" class="borrower-fields">
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Lecturer Category</label>
                            <select name="lecturer_category">
                                <option value="">-- Select Category --</option>
                                <option value="Full-Time">Full-Time Lecturer</option>
                                <option value="Part-Time">Part-Time Lecturer</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>National ID</label>
                            <input type="text" name="national_id" placeholder="National ID number">
                        </div>
                        
                        <div class="form-group">
                            <label>Telephone Number</label>
                            <input type="text" name="tel" placeholder="Phone number">
                        </div>
                    </div>
                </div>
                
                <!-- Visitor Fields -->
                <div id="visitor-fields" class="borrower-fields">
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Visitor ID Number</label>
                            <input type="text" name="visitor_id" placeholder="ID number">
                        </div>
                        
                        <div class="form-group">
                            <label>Telephone Number</label>
                            <input type="text" name="visitor_tel" placeholder="Phone number">
                        </div>
                    </div>
                </div>

                <!-- Staff Fields -->
                <div id="staff-fields" class="borrower-fields">
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Staff Identifier</label>
                            <input type="text" name="staff_identifier" placeholder="e.g., STaff ID or Employee No.">
                        </div>

                        <div class="form-group">
                            <label>Telephone Number</label>
                            <input type="text" name="staff_tel" placeholder="Phone number">
                        </div>
                    </div>
                </div>

                <!-- Other Fields -->
                <div id="other-fields" class="borrower-fields">
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Other Identifier</label>
                            <input type="text" name="other_identifier" placeholder="Identifier or ID">
                        </div>

                        <div class="form-group">
                            <label>Telephone Number</label>
                            <input type="text" name="other_tel" placeholder="Phone number">
                        </div>
                    </div>
                </div>
                
                <!-- Book Information (shown when Item Type = Book) -->
                <div id="book-fields" class="borrower-fields active">
                    <h2 style="color: #003366; margin: 0 0 20px 0; font-size: 20px;">📖 Book Information</h2>
                    
                    <div class="form-grid">
                        <div class="form-group full-width">
                            <label>Book Title</label>
                            <input type="text" name="book_title" required placeholder="Enter book title">
                        </div>
                        
                        <div class="form-group">
                            <label>Book Code / Barcode</label>
                            <input type="text" name="book_code" required placeholder="e.g., BK001">
                        </div>
                    </div>
                </div>

                <!-- Computer Information (shown when Item Type = Computer) -->
                <div id="computer-fields" class="borrower-fields">
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Computer Type</label>
                            <select name="computer_type" id="computer_type">
                                <option value="">-- Select Computer Type --</option>
                                <option value="HP">HP</option>
                                <option value="LENOVO">LENOVO</option>
                                <option value="DELL">DELL</option>
                                <option value="POSTIVO">POSTIVO</option>
                                <option value="OTHER">OTHER</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Computer Code</label>
                            <input type="text" name="computer_code" id="computer_code" placeholder="e.g., PC-01">
                        </div>
                    </div>
                </div>
                
                <!-- Date Information -->
                <h2 style="color: #003366; margin: 30px 0 20px 0; font-size: 20px;">📅 Dates</h2>
                
                <div class="date-fields">
                    <div class="form-group">
                        <label>Borrow Date & Time</label>
                        <input type="datetime-local" name="borrowed" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Return Due Date & Time</label>
                        <input type="datetime-local" name="due" required>
                    </div>
                </div>
                
                <!-- Hidden Campus Field -->
                <input type="hidden" name="campus" value="<?php echo $campus; ?>">
                
                <!-- Submit Button -->
                <button type="submit" class="submit-btn">
                    💾 Save Borrowing Record
                </button>
            </form>
        </div>
    </div>
    
    <script>
        // Toggle borrower fields based on type
        function toggleBorrowerFields() {
            const type = document.getElementById('borrower_type').value;
            
            // Hide all fields
            document.getElementById('student-fields').classList.remove('active');
            document.getElementById('lecturer-fields').classList.remove('active');
            document.getElementById('visitor-fields').classList.remove('active');
            document.getElementById('staff-fields')?.classList.remove('active');
            document.getElementById('other-fields')?.classList.remove('active');
            
            // Show relevant fields
            if (type === 'Student') {
                document.getElementById('student-fields').classList.add('active');
            } else if (type === 'Lecturer') {
                document.getElementById('lecturer-fields').classList.add('active');
            } else if (type === 'Visitor') {
                document.getElementById('visitor-fields').classList.add('active');
            } else if (type === 'Staff') {
                document.getElementById('staff-fields').classList.add('active');
            } else if (type === 'Other') {
                document.getElementById('other-fields').classList.add('active');
            }
        }
        
        // Toggle item fields (book vs computer)
        function toggleItemFields() {
            const item = document.getElementById('item_type').value;
            const bookFields = document.getElementById('book-fields');
            const computerFields = document.getElementById('computer-fields');
            const bookTitle = document.querySelector('input[name="book_title"]');
            const bookCode = document.querySelector('input[name="book_code"]');

            if (item === 'Computer') {
                // Hide book fields and show computer fields
                bookTitle.required = false;
                bookCode.required = false;
                bookFields.classList.remove('active');
                // require computer fields
                document.getElementById('computer_type').required = true;
                document.getElementById('computer_code').required = true;
                computerFields.classList.add('active');
            } else {
                // Book selected
                bookTitle.required = true;
                bookCode.required = true;
                bookFields.classList.add('active');
                // optional computer fields
                document.getElementById('computer_type').required = false;
                document.getElementById('computer_code').required = false;
                computerFields.classList.remove('active');
            }
        }
        
        // Set default dates
        document.addEventListener('DOMContentLoaded', function() {
            const now = new Date();
            const due = new Date(now.getTime() + (14 * 24 * 60 * 60 * 1000)); // 14 days from now
            
            // Format dates for datetime-local input
            const formatDate = (date) => {
                return date.toISOString().slice(0, 16);
            };
            
            // Set default borrow date (now)
            document.querySelector('input[name="borrowed"]').value = formatDate(now);
            
            // Set default due date (14 days from now)
            document.querySelector('input[name="due"]').value = formatDate(due);
            
            // Initialize borrower fields
            toggleBorrowerFields();
            
            // Initialize item fields
            toggleItemFields();
        });
        
        // Student search autocomplete (if needed)
        document.getElementById('borrowerName').addEventListener('input', function() {
            // This would require AJAX call to search students
            // Implement if you want autocomplete for student names
        });
    </script>
</body>
</html>