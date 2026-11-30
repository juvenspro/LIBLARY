<?php
require "../../includes/auth.php";

// Only superadmin can access
if (!isSuperAdmin()) {
    header("Location: ../dashboard.php");
    exit();
}

require "../../config/db.php";

// Get date range from URL or default to last 30 days
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-d', strtotime('-30 days'));
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');

// Get overall statistics
$total_students = mysqli_fetch_assoc(mysqli_query($conn, 
    "SELECT COUNT(DISTINCT nfc_uid) as count FROM attendance 
     WHERE checkin_time BETWEEN '$start_date' AND '$end_date 23:59:59'"))['count'];

$total_visits = mysqli_fetch_assoc(mysqli_query($conn, 
    "SELECT COUNT(*) as count FROM attendance 
     WHERE checkin_time BETWEEN '$start_date' AND '$end_date 23:59:59'"))['count'];

$unique_visitors = mysqli_fetch_assoc(mysqli_query($conn, 
    "SELECT COUNT(DISTINCT full_name) as count FROM attendance 
     WHERE attender_type = 'Visitor' 
     AND checkin_time BETWEEN '$start_date' AND '$end_date 23:59:59'"))['count'];

$borrowed_books = mysqli_fetch_assoc(mysqli_query($conn, 
    "SELECT COUNT(*) as count FROM book_lending 
     WHERE date_borrowed BETWEEN '$start_date' AND '$end_date'"))['count'];

// Get campus-wise statistics
$campus_stats = [];
$campus_query = mysqli_query($conn, 
    "SELECT campus, 
            COUNT(*) as total_visits,
            COUNT(DISTINCT CASE WHEN attender_type = 'Student' THEN nfc_uid END) as students,
            COUNT(DISTINCT CASE WHEN attender_type = 'Visitor' THEN full_name END) as visitors,
            COUNT(CASE WHEN action = 'Computer Access' THEN 1 END) as computer_usage
     FROM attendance 
     WHERE checkin_time BETWEEN '$start_date' AND '$end_date 23:59:59'
     GROUP BY campus 
     ORDER BY total_visits DESC");

while ($row = mysqli_fetch_assoc($campus_query)) {
    $campus_stats[] = $row;
}

// Get daily attendance trend for chart
$daily_trend = [];
$trend_query = mysqli_query($conn, 
    "SELECT DATE(checkin_time) as date, COUNT(*) as count 
     FROM attendance 
     WHERE checkin_time BETWEEN '$start_date' AND '$end_date 23:59:59'
     GROUP BY DATE(checkin_time) 
     ORDER BY date");

while ($row = mysqli_fetch_assoc($trend_query)) {
    $daily_trend[] = $row;
}

// Get most active students
$active_students = [];
$students_query = mysqli_query($conn, 
    "SELECT MAX(full_name) as full_name, 
       MAX(reg_number) as reg_number, 
       MAX(campus) as campus, 
       COUNT(*) as visits
     FROM attendance 
     WHERE attender_type = 'Student' 
     AND checkin_time BETWEEN '$start_date' AND '$end_date 23:59:59'
     GROUP BY nfc_uid 
     ORDER BY visits DESC 
     LIMIT 10");

while ($row = mysqli_fetch_assoc($students_query)) {
    $active_students[] = $row;
}

// Campus chart data (student visits per campus)
$campus_chart = [];
$campus_chart_query = mysqli_query($conn,
    "SELECT campus, COUNT(CASE WHEN attender_type = 'Student' THEN 1 END) as student_visits
     FROM attendance
     WHERE checkin_time BETWEEN '$start_date' AND '$end_date 23:59:59'
     GROUP BY campus
     ORDER BY student_visits DESC");

while ($row = mysqli_fetch_assoc($campus_chart_query)) {
    $campus_chart[] = $row;
}

// Faculty distribution for pie chart (student visits by faculty)
$faculty_chart = [];
$faculty_chart_query = mysqli_query($conn,
    "SELECT COALESCE(NULLIF(faculty, ''), 'Unknown') as faculty, COUNT(*) as visits
     FROM attendance
     WHERE attender_type = 'Student'
     AND checkin_time BETWEEN '$start_date' AND '$end_date 23:59:59'
     GROUP BY faculty
     ORDER BY visits DESC");

while ($row = mysqli_fetch_assoc($faculty_chart_query)) {
    $faculty_chart[] = $row;
}

// Faculty distribution per campus (for three campus pie charts)
$campus_list = ['kigali','nyanza','rwamagana'];
$faculty_by_campus = [];
foreach ($campus_list as $c) {
    $c_safe = mysqli_real_escape_string($conn, $c);
    $q = mysqli_query($conn,
        "SELECT COALESCE(NULLIF(faculty, ''), 'Unknown') as faculty, COUNT(*) as visits
         FROM attendance
         WHERE attender_type = 'Student'
         AND campus = '$c_safe'
         AND checkin_time BETWEEN '$start_date' AND '$end_date 23:59:59'
         GROUP BY faculty
         ORDER BY visits DESC");

    $arr = [];
    while ($r = mysqli_fetch_assoc($q)) {
        $arr[] = $r;
    }
    $faculty_by_campus[$c] = $arr;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Analytics | Superadmin</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
            max-width: 1400px;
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
        
        /* Date Filter */
        .date-filter {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
            margin-bottom: 30px;
            display: flex;
            gap: 20px;
            align-items: flex-end;
            flex-wrap: wrap;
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
        
        .filter-group input {
            width: 100%;
            padding: 12px;
            border: 1px solid #ccc;
            border-radius: 6px;
            font-size: 14px;
        }
        
        .filter-btn {
            padding: 12px 30px;
            background: #0066cc;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
        }
        
        .filter-btn:hover {
            background: #0055aa;
        }
        
        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
            text-align: center;
        }
        
        .stat-icon {
            font-size: 40px;
            margin-bottom: 15px;
            color: #0066cc;
        }
        
        .stat-number {
            font-size: 36px;
            font-weight: bold;
            color: #003366;
            margin-bottom: 5px;
        }
        
        .stat-label {
            color: #666;
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        /* Chart Container */
        .chart-container {
            background: white;
            border-radius: 10px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
        }
        
        .chart-title {
            font-size: 20px;
            color: #003366;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .chart-wrapper {
            height: 300px;
            position: relative;
        }

        .charts-grid {
            display: flex;
            gap: 20px;
            align-items: stretch;
            margin-bottom: 30px;
            flex-wrap: wrap;
        }

        .charts-grid .chart-container {
            min-width: 300px;
            flex: 1 1 420px;
        }
        
        /* Tables */
        .table-container {
            background: white;
            border-radius: 10px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
        }
        
        .table-title {
            font-size: 20px;
            color: #003366;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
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
        
        .campus-badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .campus-kigali {
            background: #e6f0ff;
            color: #0066cc;
        }
        
        .campus-nyanza {
            background: #e6f7e6;
            color: #2e7d32;
        }
        
        .campus-rwamagana {
            background: #fff0e6;
            color: #f57c00;
        }
        
        .visit-count {
            font-weight: bold;
            color: #003366;
        }
        
        /* Export Buttons */
        .export-buttons {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }
        
        .export-btn {
            padding: 10px 20px;
            background: #28a745;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .export-btn.print {
            background: #6c757d;
        }
        
        .export-btn:hover {
            opacity: 0.9;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .date-filter {
                flex-direction: column;
                align-items: stretch;
            }
        }
        
        @media (max-width: 480px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <div class="admin-header">
        <div class="header-top">
            <div class="welcome">
                <h1>👑 Superadmin Dashboard</h1>
                <p>System Analytics & Reports</p>
            </div>
            <a href="../logout.php" class="logout-btn">🚪 Logout</a>
        </div>
        
        <div class="admin-nav">
            <a href="dashboard.php" class="nav-btn">📊 Dashboard</a>
            <a href="students.php" class="nav-btn">👥 Students</a>
            <a href="librarians.php" class="nav-btn">👨‍💼 Librarians</a>
            <a href="analytics.php" class="nav-btn active">📈 Analytics</a>
            <a href="../dashboard.php" class="nav-btn">🏠 Main Dashboard</a>
        </div>
    </div>
    
    <!-- Main Content -->
    <div class="container">
        <h1 class="page-title">📈 System Analytics</h1>
        
        <!-- Date Filter -->
        <div class="date-filter">
            <div class="filter-group">
                <label>Start Date</label>
                <input type="date" id="start_date" value="<?php echo $start_date; ?>">
            </div>
            
            <div class="filter-group">
                <label>End Date</label>
                <input type="date" id="end_date" value="<?php echo $end_date; ?>">
            </div>
            
            <button class="filter-btn" onclick="applyFilter()">
                🔍 Apply Filter
            </button>
            
            <div class="export-buttons">
                <a href="javascript:window.print()" class="export-btn print">
                    🖨️ Print Report
                </a>
            </div>
        </div>
        
        <!-- Charts: Campus bar and three campus-specific faculty pies -->
        <div class="chart-container">
            <h2 class="chart-title">🏫 Campus Student Visits Comparison</h2>
            <div class="chart-wrapper">
                <canvas id="campusBarChart"></canvas>
            </div>
        </div>

        <div class="charts-grid">
            <div class="chart-container">
                <h2 class="chart-title">🎓 Kigali - Faculty Attendance</h2>
                <div class="chart-wrapper">
                    <canvas id="facultyPieKigali"></canvas>
                </div>
            </div>

            <div class="chart-container">
                <h2 class="chart-title">🎓 Nyanza - Faculty Attendance</h2>
                <div class="chart-wrapper">
                    <canvas id="facultyPieNyanza"></canvas>
                </div>
            </div>

            <div class="chart-container">
                <h2 class="chart-title">🎓 Rwamagana - Faculty Attendance</h2>
                <div class="chart-wrapper">
                    <canvas id="facultyPieRwamagana"></canvas>
                </div>
            </div>
        </div>
        
        <!-- Removed legacy tables: only charts remain on this page -->
    </div>
    
    <!-- JavaScript -->
    <script>
        // Apply date filter
        function applyFilter() {
            const startDate = document.getElementById('start_date').value;
            const endDate = document.getElementById('end_date').value;
            
            if (!startDate || !endDate) {
                alert('Please select both start and end dates');
                return;
            }
            
            if (startDate > endDate) {
                alert('Start date cannot be after end date');
                return;
            }
            
            window.location.href = `analytics.php?start_date=${startDate}&end_date=${endDate}`;
        }
        
        // Initialize chart
        document.addEventListener('DOMContentLoaded', function() {
            // Campus bar chart (styled to be clear and colorful)
            const campusLabels = <?php echo json_encode(array_column($campus_chart, 'campus')); ?>;
            const campusValues = <?php echo json_encode(array_column($campus_chart, 'student_visits')); ?>;
            // Convert raw counts to percentages for the bar chart
            const totalVisits = campusValues.reduce((a,b) => a + (Number(b)||0), 0);
            const campusPercents = campusValues.map(v => totalVisits ? Math.round((Number(v)||0) / totalVisits * 100) : 0);
            const colors = ['#e53935','#1e88e5','#43a047','#fdd835','#ec407a'];
            const barColors = campusLabels.map((_,i) => colors[i % colors.length]);
            const campusCtx = document.getElementById('campusBarChart').getContext('2d');
            const maxVal = Math.max(...(campusValues.length ? campusValues : [1]));
            const suggestedStep = maxVal <= 10 ? 1 : Math.ceil(maxVal / 5);

            // plugin to draw value labels above bars (show percent)
            const valueLabelsPlugin = {
                id: 'valueLabelsPlugin',
                afterDatasetsDraw(chart) {
                    const ctx = chart.ctx;
                    chart.data.datasets.forEach((dataset, dsIndex) => {
                        const meta = chart.getDatasetMeta(dsIndex);
                        meta.data.forEach((bar, index) => {
                            const val = dataset.data[index];
                            if (val === null || val === undefined) return;
                            const x = bar.x;
                            const y = bar.y - 8;
                            ctx.save();
                            ctx.fillStyle = '#0b2a4a';
                            ctx.font = '600 12px "Segoe UI", Roboto, Arial';
                            ctx.textAlign = 'center';
                            ctx.fillText(val + '%', x, y);
                            ctx.restore();
                        });
                    });
                }
            };

            new Chart(campusCtx, {
                type: 'bar',
                data: {
                    labels: campusLabels.map(l => l ? l.charAt(0).toUpperCase() + l.slice(1) : 'Unknown'),
                    datasets: [{
                        data: campusPercents,
                        backgroundColor: barColors,
                        borderColor: barColors,
                        borderWidth: 0,
                        borderRadius: 8,
                        maxBarThickness: 80,
                        barPercentage: 0.7,
                        categoryPercentage: 0.6
                    }]
                },
                plugins: [valueLabelsPlugin],
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: { 
                            mode: 'index', 
                            intersect: false,
                            callbacks: {
                                label: function(context){
                                    const v = context.parsed.y;
                                    return v + '%';
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            min: 0,
                            max: 100,
                            ticks: { stepSize: 10, color: '#123', font: {size:12}, callback: v=> v + '%' },
                            grid: { color: 'rgba(0,0,0,0.06)' },
                            title: { display: true, text: 'Attendance Percent', color: '#003366', font: {weight:600} }
                        },
                        x: { grid: { display: false }, ticks: { color: '#123', font: {size:12} } }
                    }
                }
            });

            // Three campus-specific faculty pie charts
            const facKigaliLabels = <?php echo json_encode(array_column($faculty_by_campus['kigali'], 'faculty')); ?>;
            const facKigaliValues = <?php echo json_encode(array_column($faculty_by_campus['kigali'], 'visits')); ?>;
            const facNyanzaLabels = <?php echo json_encode(array_column($faculty_by_campus['nyanza'], 'faculty')); ?>;
            const facNyanzaValues = <?php echo json_encode(array_column($faculty_by_campus['nyanza'], 'visits')); ?>;
            const facRwaLabels = <?php echo json_encode(array_column($faculty_by_campus['rwamagana'], 'faculty')); ?>;
            const facRwaValues = <?php echo json_encode(array_column($faculty_by_campus['rwamagana'], 'visits')); ?>;

            function makePalette(n){
                return Array.from({length:n}, (_,i)=> `hsl(${(i*47)%360} 72% 65%)`);
            }

            const kigaliCtx = document.getElementById('facultyPieKigali').getContext('2d');
            new Chart(kigaliCtx, {
                type: 'doughnut',
                data: { labels: facKigaliLabels, datasets:[{ data: facKigaliValues, backgroundColor: makePalette(facKigaliLabels.length) }] },
                options: { responsive:true, maintainAspectRatio:false, plugins:{ legend:{ position:'right' } } }
            });

            const nyanzaCtx = document.getElementById('facultyPieNyanza').getContext('2d');
            new Chart(nyanzaCtx, {
                type: 'doughnut',
                data: { labels: facNyanzaLabels, datasets:[{ data: facNyanzaValues, backgroundColor: makePalette(facNyanzaLabels.length) }] },
                options: { responsive:true, maintainAspectRatio:false, plugins:{ legend:{ position:'right' } } }
            });

            const rwaCtx = document.getElementById('facultyPieRwamagana').getContext('2d');
            new Chart(rwaCtx, {
                type: 'doughnut',
                data: { labels: facRwaLabels, datasets:[{ data: facRwaValues, backgroundColor: makePalette(facRwaLabels.length) }] },
                options: { responsive:true, maintainAspectRatio:false, plugins:{ legend:{ position:'right' } } }
            });
        });
        
        // Auto set end date to today
        document.getElementById('end_date').max = new Date().toISOString().split('T')[0];
        
        // Auto set start date to 30 days before end date
        document.getElementById('end_date').addEventListener('change', function() {
            const endDate = new Date(this.value);
            const startDate = new Date(endDate);
            startDate.setDate(startDate.getDate() - 30);
            document.getElementById('start_date').value = startDate.toISOString().split('T')[0];
            document.getElementById('start_date').max = this.value;
        });
    </script>
        <?php include "../../includes/site_footer.php"; ?>
    </body>
    </html>