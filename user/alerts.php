<?php
require_once '../includes/functions.php';
requireLogin();

// Fetch user alerts
$stmt = $conn->prepare("SELECT * FROM alerts WHERE user_id = ? ORDER BY created_at DESC");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$alerts = $stmt->get_result();

// Mark alerts as read
$stmt = $conn->prepare("UPDATE alerts SET is_read = TRUE WHERE user_id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Weather Alerts - Tabiri Weather System</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <nav class="navbar">
        <a href="../index.php" class="navbar-brand">
            <i class="fas fa-cloud-sun"></i> Tabiri Weather
        </a>
        <ul class="navbar-nav">
            <li><a href="dashboard.php">Dashboard</a></li>
            <li><a href="profile.php">Profile</a></li>
            <li><a href="alerts.php" class="active">Alerts</a></li>
            <li><a href="../logout.php">Logout</a></li>
        </ul>
    </nav>

    <div class="container">
        <div class="card">
            <div class="card-header">
                <i class="fas fa-bell"></i> My Weather Alerts
            </div>
            
            <?php if ($alerts->num_rows > 0): ?>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Type</th>
                                <th>Message</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($alert = $alerts->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo date('d M Y H:i', strtotime($alert['created_at'])); ?></td>
                                    <td>
                                        <?php
                                        $icon = 'info-circle';
                                        $color = 'blue';
                                        if ($alert['alert_type'] == 'warning') {
                                            $icon = 'exclamation-triangle';
                                            $color = 'orange';
                                        } elseif ($alert['alert_type'] == 'danger') {
                                            $icon = 'exclamation-circle';
                                            $color = 'red';
                                        }
                                        ?>
                                        <i class="fas fa-<?php echo $icon; ?>" style="color: <?php echo $color; ?>"></i>
                                        <?php echo ucfirst($alert['alert_type']); ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($alert['message']); ?></td>
                                    <td>
                                        <?php if ($alert['is_read']): ?>
                                            <span style="color: green;"><i class="fas fa-check-circle"></i> Read</span>
                                        <?php else: ?>
                                            <span style="color: orange;"><i class="fas fa-clock"></i> New</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p style="text-align: center; padding: 2rem;">No alerts yet. Check back later!</p>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>