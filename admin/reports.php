<?php
require_once '../includes/functions.php';
requireLogin();

// Check if user is admin
if ($_SESSION['user_type'] != 'admin') {
    header("Location: ../user/dashboard.php");
    exit();
}

// Get filter parameters
$filter_type = isset($_GET['filter_type']) ? $_GET['filter_type'] : 'daily';
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-d', strtotime('-30 days'));
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');

// Build query based on filter
$weather_query = "SELECT * FROM weather_data WHERE DATE(timestamp) BETWEEN '$start_date' AND '$end_date' ORDER BY timestamp DESC";
$weather_data = $conn->query($weather_query);

// User statistics
$user_stats = [
    'total' => $conn->query("SELECT COUNT(*) as count FROM users")->fetch_assoc()['count'],
    'farmers' => $conn->query("SELECT COUNT(*) as count FROM users WHERE user_type='farmer'")->fetch_assoc()['count'],
    'new_this_month' => $conn->query("SELECT COUNT(*) as count FROM users WHERE MONTH(created_at) = MONTH(CURRENT_DATE())")->fetch_assoc()['count']
];

// Weather statistics
$weather_stats = [
    'avg_temp' => $conn->query("SELECT AVG(temperature) as avg FROM weather_data WHERE DATE(timestamp) BETWEEN '$start_date' AND '$end_date'")->fetch_assoc()['avg'],
    'avg_humidity' => $conn->query("SELECT AVG(humidity) as avg FROM weather_data WHERE DATE(timestamp) BETWEEN '$start_date' AND '$end_date'")->fetch_assoc()['avg'],
    'total_records' => $conn->query("SELECT COUNT(*) as count FROM weather_data WHERE DATE(timestamp) BETWEEN '$start_date' AND '$end_date'")->fetch_assoc()['count']
];

// Alert statistics
$alert_stats = [
    'total' => $conn->query("SELECT COUNT(*) as count FROM alerts")->fetch_assoc()['count'],
    'unread' => $conn->query("SELECT COUNT(*) as count FROM alerts WHERE is_read=0")->fetch_assoc()['count']
];

// Feedback data
$feedback_query = "SELECT f.*, u.full_name, u.email FROM feedback f 
                   JOIN users u ON f.user_id = u.user_id 
                   ORDER BY f.created_at DESC LIMIT 10";
$feedback_data = $conn->query($feedback_query);

// Handle report export
if (isset($_POST['export_report'])) {
    $report_type = $_POST['report_type'];
    $format = $_POST['format'];
    
    if ($format == 'csv') {
        exportCSV($report_type, $start_date, $end_date);
    } else {
        // For PDF, we'll just show a message (would need additional library)
        $_SESSION['info'] = "PDF export would require additional library. Showing data in table instead.";
    }
}

function exportCSV($type, $start, $end) {
    global $conn;
    
    $filename = "tabiri_report_{$type}_{$start}_to_{$end}.csv";
    
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    
    $output = fopen('php://output', 'w');
    
    if ($type == 'weather') {
        fputcsv($output, ['Date', 'Location', 'Temperature (°C)', 'Humidity (%)', 'Wind Speed (m/s)', 'Conditions']);
        $data = $conn->query("SELECT * FROM weather_data WHERE DATE(timestamp) BETWEEN '$start' AND '$end' ORDER BY timestamp DESC");
        while($row = $data->fetch_assoc()) {
            fputcsv($output, [
                $row['timestamp'],
                $row['location'],
                $row['temperature'],
                $row['humidity'],
                $row['wind_speed'],
                $row['weather_description']
            ]);
        }
    } elseif ($type == 'users') {
        fputcsv($output, ['Name', 'Email', 'Phone', 'Location', 'Type', 'Joined Date']);
        $data = $conn->query("SELECT * FROM users ORDER BY created_at DESC");
        while($row = $data->fetch_assoc()) {
            fputcsv($output, [
                $row['full_name'],
                $row['email'],
                $row['phone'],
                $row['location'],
                $row['user_type'],
                $row['created_at']
            ]);
        }
    }
    
    fclose($output);
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - Tabiri Weather System Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .report-filters {
            background: #f8f9fa;
            padding: 1.5rem;
            border-radius: 10px;
            margin-bottom: 2rem;
        }
        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 1.5rem;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            text-align: center;
            transition: transform 0.3s;
        }
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.15);
        }
        .stat-value {
            font-size: 2rem;
            font-weight: bold;
            color: var(--primary-color);
            margin: 0.5rem 0;
        }
        .stat-label {
            color: var(--text-light);
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .export-options {
            display: flex;
            gap: 1rem;
            margin-top: 1rem;
            padding: 1rem;
            background: white;
            border-radius: 8px;
        }
        .chart-container {
            background: white;
            border-radius: 10px;
            padding: 1.5rem;
            margin: 2rem 0;
            height: 400px;
        }
        .badge {
            padding: 0.25rem 0.5rem;
            border-radius: 3px;
            font-size: 0.85rem;
        }
        .badge-success { background: #d4edda; color: #155724; }
        .badge-warning { background: #fff3cd; color: #856404; }
        .badge-info { background: #d1ecf1; color: #0c5460; }
    </style>
</head>
<body>
    <nav class="navbar">
        <a href="../index.php" class="navbar-brand">
            <i class="fas fa-cloud-sun"></i> Tabiri Weather (Admin)
        </a>
        <ul class="navbar-nav">
            <li><a href="dashboard.php">Dashboard</a></li>
            <li><a href="manage_users.php">Manage Users</a></li>
            <li><a href="reports.php" class="active">Reports</a></li>
            <li><a href="../logout.php">Logout</a></li>
        </ul>
        <span>Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?>!</span>
    </nav>

    <div class="container">
        <h1 style="margin-bottom: 2rem;">
            <i class="fas fa-chart-bar"></i> System Reports & Analytics
        </h1>
        
        <?php displayMessage(); ?>

        <!-- Filter Section -->
        <div class="report-filters">
            <h3><i class="fas fa-filter"></i> Filter Reports</h3>
            <form method="GET" action="" style="display: flex; gap: 1rem; flex-wrap: wrap; align-items: flex-end;">
                <div style="flex: 1;">
                    <label for="start_date">Start Date</label>
                    <input type="date" id="start_date" name="start_date" class="form-control" 
                           value="<?php echo $start_date; ?>">
                </div>
                <div style="flex: 1;">
                    <label for="end_date">End Date</label>
                    <input type="date" id="end_date" name="end_date" class="form-control" 
                           value="<?php echo $end_date; ?>">
                </div>
                <div>
                    <button type="submit" class="btn">
                        <i class="fas fa-search"></i> Apply Filter
                    </button>
                </div>
            </form>
        </div>

        <!-- Statistics Cards -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1.5rem; margin-bottom: 2rem;">
            <div class="stat-card">
                <i class="fas fa-users" style="font-size: 2rem; color: var(--primary-color);"></i>
                <div class="stat-value"><?php echo $user_stats['total']; ?></div>
                <div class="stat-label">Total Users</div>
                <small><?php echo $user_stats['farmers']; ?> farmers</small>
            </div>
            
            <div class="stat-card">
                <i class="fas fa-user-plus" style="font-size: 2rem; color: #28a745;"></i>
                <div class="stat-value"><?php echo $user_stats['new_this_month']; ?></div>
                <div class="stat-label">New This Month</div>
            </div>
            
            <div class="stat-card">
                <i class="fas fa-cloud-sun" style="font-size: 2rem; color: #17a2b8;"></i>
                <div class="stat-value"><?php echo round($weather_stats['avg_temp'] ?? 0, 1); ?>°C</div>
                <div class="stat-label">Avg Temperature</div>
                <small>Humidity: <?php echo round($weather_stats['avg_humidity'] ?? 0, 1); ?>%</small>
            </div>
            
            <div class="stat-card">
                <i class="fas fa-bell" style="font-size: 2rem; color: #ffc107;"></i>
                <div class="stat-value"><?php echo $alert_stats['total']; ?></div>
                <div class="stat-label">Total Alerts</div>
                <small><?php echo $alert_stats['unread']; ?> unread</small>
            </div>
        </div>

        <!-- Export Options -->
        <div class="export-options">
            <h4 style="margin-right: 2rem;"><i class="fas fa-download"></i> Export Data:</h4>
            <form method="POST" style="display: flex; gap: 1rem; flex-wrap: wrap;">
                <input type="hidden" name="start_date" value="<?php echo $start_date; ?>">
                <input type="hidden" name="end_date" value="<?php echo $end_date; ?>">
                
                <select name="report_type" class="form-control" style="width: auto;">
                    <option value="weather">Weather Data</option>
                    <option value="users">User Data</option>
                    <option value="alerts">Alerts</option>
                </select>
                
                <select name="format" class="form-control" style="width: auto;">
                    <option value="csv">CSV Format</option>
                    <option value="pdf">PDF Format (Coming Soon)</option>
                </select>
                
                <button type="submit" name="export_report" class="btn btn-secondary">
                    <i class="fas fa-file-export"></i> Export Report
                </button>
            </form>
        </div>

        <!-- Weather Data Chart -->
        <div class="chart-container">
            <canvas id="weatherChart"></canvas>
        </div>

        <!-- Weather Data Table -->
        <div class="card">
            <div class="card-header">
                <i class="fas fa-table"></i> Weather Data Report (<?php echo $start_date; ?> to <?php echo $end_date; ?>)
            </div>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Date & Time</th>
                            <th>Location</th>
                            <th>Temperature</th>
                            <th>Humidity</th>
                            <th>Wind Speed</th>
                            <th>Conditions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($weather_data->num_rows > 0): ?>
                            <?php while($row = $weather_data->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo date('d M Y H:i', strtotime($row['timestamp'])); ?></td>
                                    <td><?php echo htmlspecialchars($row['location']); ?></td>
                                    <td>
                                        <span class="badge <?php echo $row['temperature'] > 30 ? 'badge-warning' : 'badge-info'; ?>">
                                            <?php echo $row['temperature']; ?>°C
                                        </span>
                                    </td>
                                    <td><?php echo $row['humidity']; ?>%</td>
                                    <td><?php echo $row['wind_speed']; ?> m/s</td>
                                    <td><?php echo ucfirst($row['weather_description']); ?></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" style="text-align: center; padding: 2rem;">
                                    No weather data found for selected period.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- User Feedback Section -->
        <div class="card" style="margin-top: 2rem;">
            <div class="card-header">
                <i class="fas fa-comments"></i> Recent User Feedback
            </div>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Email</th>
                            <th>Feedback</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($feedback_data && $feedback_data->num_rows > 0): ?>
                            <?php while($fb = $feedback_data->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($fb['full_name']); ?></td>
                                    <td><?php echo htmlspecialchars($fb['email']); ?></td>
                                    <td><?php echo htmlspecialchars($fb['message']); ?></td>
                                    <td><?php echo date('d M Y', strtotime($fb['created_at'])); ?></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4" style="text-align: center; padding: 2rem;">
                                    No feedback yet.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Summary Report -->
        <div class="card" style="margin-top: 2rem; background: #f8f9fa;">
            <div class="card-header">
                <i class="fas fa-file-alt"></i> Executive Summary
            </div>
            <div style="padding: 1.5rem;">
                <h4>System Performance Report</h4>
                <p><strong>Reporting Period:</strong> <?php echo date('d M Y', strtotime($start_date)); ?> to <?php echo date('d M Y', strtotime($end_date)); ?></p>
                
                <ul style="list-style: none; padding: 0;">
                    <li style="margin: 0.5rem 0;">
                        <i class="fas fa-check-circle" style="color: green;"></i> 
                        Total Weather Records: <?php echo $weather_stats['total_records']; ?>
                    </li>
                    <li style="margin: 0.5rem 0;">
                        <i class="fas fa-check-circle" style="color: green;"></i> 
                        Active Users: <?php echo $user_stats['total']; ?> (<?php echo $user_stats['farmers']; ?> farmers)
                    </li>
                    <li style="margin: 0.5rem 0;">
                        <i class="fas fa-check-circle" style="color: green;"></i> 
                        Average Temperature: <?php echo round($weather_stats['avg_temp'] ?? 0, 1); ?>°C
                    </li>
                    <li style="margin: 0.5rem 0;">
                        <i class="fas fa-check-circle" style="color: green;"></i> 
                        Total Alerts Sent: <?php echo $alert_stats['total']; ?>
                    </li>
                </ul>
            </div>
        </div>
    </div>

    <script>
    // Weather Chart
    const ctx = document.getElementById('weatherChart').getContext('2d');
    
    // Fetch chart data via AJAX
    fetch('../api/get_chart_data.php?start=<?php echo $start_date; ?>&end=<?php echo $end_date; ?>')
        .then(response => response.json())
        .then(data => {
            new Chart(ctx, {
                type: 'line',
                data: {
                    labels: data.dates,
                    datasets: [{
                        label: 'Temperature (°C)',
                        data: data.temperatures,
                        borderColor: '#2E7D32',
                        backgroundColor: 'rgba(46, 125, 50, 0.1)',
                        tension: 0.4,
                        fill: true
                    }, {
                        label: 'Humidity (%)',
                        data: data.humidities,
                        borderColor: '#FFA000',
                        backgroundColor: 'rgba(255, 160, 0, 0.1)',
                        tension: 0.4,
                        fill: true
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        title: {
                            display: true,
                            text: 'Weather Trends (Temperature & Humidity)'
                        },
                        legend: {
                            display: true,
                            position: 'bottom'
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            title: {
                                display: true,
                                text: 'Value'
                            }
                        }
                    }
                }
            });
        });
    </script>
</body>
</html>