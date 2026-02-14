<?php
require_once 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'technician') {
    header("Location: index.php");
    exit();
}

$first_name = $_SESSION['first_name'];
$user_id = $_SESSION['user_id'];
$page = isset($_GET['page']) ? $_GET['page'] : 'dashboard';

// Handle POST requests
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch($_POST['action']) {
            case 'update_status':
                $ticket_id = $_POST['ticket_id'];
                $status = $_POST['status'];
                $notes = $_POST['notes'];
                $updated_at = date('Y-m-d');
                
                $stmt = $pdo->prepare("UPDATE tickets SET status = ?, updated_at = ? WHERE ticket_id = ? AND assigned_to = ?");
                $stmt->execute([$status, $updated_at, $ticket_id, $user_id]);
                
                // Add comment for status update
                if (!empty($notes)) {
                    $comment = "Status updated to " . $status . ": " . $notes;
                    $created_at = date('Y-m-d H:i:s');
                    $comment_stmt = $pdo->prepare("INSERT INTO comments (ticket_id, user_id, comment, created_at) VALUES (?, ?, ?, ?)");
                    $comment_stmt->execute([$ticket_id, $user_id, $comment, $created_at]);
                }
                
                $success = "Ticket status updated successfully!";
                break;
                
            case 'assign_to_me':
                $ticket_id = $_POST['ticket_id'];
                $updated_at = date('Y-m-d');
                
                $stmt = $pdo->prepare("UPDATE tickets SET assigned_to = ?, status = 'in_progress', updated_at = ? WHERE ticket_id = ? AND assigned_to IS NULL");
                $stmt->execute([$user_id, $updated_at, $ticket_id]);
                
                $success = "Ticket assigned to you successfully!";
                break;
                
            case 'add_comment':
                $ticket_id = $_POST['ticket_id'];
                $comment = $_POST['comment'];
                $created_at = date('Y-m-d H:i:s');
                
                $stmt = $pdo->prepare("INSERT INTO comments (ticket_id, user_id, comment, created_at) VALUES (?, ?, ?, ?)");
                $stmt->execute([$ticket_id, $user_id, $comment, $created_at]);
                
                $success = "Comment added successfully!";
                break;
        }
    }
}

// Get statistics
$assigned_tickets = $pdo->prepare("SELECT COUNT(*) FROM tickets WHERE assigned_to = ?");
$assigned_tickets->execute([$user_id]);
$total_assigned = $assigned_tickets->fetchColumn();

$in_progress = $pdo->prepare("SELECT COUNT(*) FROM tickets WHERE assigned_to = ? AND status = 'in_progress'");
$in_progress->execute([$user_id]);
$total_progress = $in_progress->fetchColumn();

$resolved = $pdo->prepare("SELECT COUNT(*) FROM tickets WHERE assigned_to = ? AND status = 'resolved'");
$resolved->execute([$user_id]);
$total_resolved = $resolved->fetchColumn();

$closed = $pdo->prepare("SELECT COUNT(*) FROM tickets WHERE assigned_to = ? AND status = 'closed'");
$closed->execute([$user_id]);
$total_closed = $closed->fetchColumn();

// Get available tickets
$available_tickets = $pdo->query("SELECT COUNT(*) FROM tickets WHERE assigned_to IS NULL AND status = 'open'")->fetchColumn();

// Get high priority tickets
$high_priority = $pdo->prepare("SELECT COUNT(*) FROM tickets WHERE assigned_to = ? AND priority IN ('high', 'critical')");
$high_priority->execute([$user_id]);
$total_high = $high_priority->fetchColumn();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Technician Dashboard - <?php echo $first_name; ?> | ISP Ticketing System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f5f5;
        }
        
        .container {
            display: flex;
            min-height: 100vh;
        }
        
        /* Sidebar Styles */
        .sidebar {
            width: 280px;
            background: linear-gradient(180deg, #2c5282 0%, #1a365d 100%);
            color: white;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
        }
        
        .sidebar-header {
            padding: 25px 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            text-align: center;
        }
        
        .sidebar-header h3 {
            font-size: 24px;
            color: #fff;
        }
        
        .sidebar-header p {
            font-size: 14px;
            background: rgba(255,255,255,0.1);
            padding: 5px 10px;
            border-radius: 20px;
            display: inline-block;
        }
        
        .user-info {
            padding: 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .user-avatar {
            width: 50px;
            height: 50px;
            background: #48bb78;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            font-weight: bold;
            color: white;
        }
        
        .user-details h4 {
            font-size: 16px;
            color: #fff;
        }
        
        .user-details p {
            font-size: 13px;
            opacity: 0.7;
            color: #fff;
        }
        
        .sidebar-menu {
            padding: 20px 0;
        }
        
        .menu-item {
            padding: 15px 25px;
            display: flex;
            align-items: center;
            gap: 12px;
            color: rgba(255,255,255,0.7);
            text-decoration: none;
            transition: all 0.3s;
            border-left: 4px solid transparent;
        }
        
        .menu-item:hover, .menu-item.active {
            background: rgba(72, 187, 120, 0.15);
            color: white;
            border-left-color: #48bb78;
        }
        
        .menu-item i {
            width: 20px;
        }
        
        .logout-btn {
            position: absolute;
            bottom: 0;
            width: 100%;
            padding: 15px 25px;
            color: rgba(255,255,255,0.7);
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 12px;
            border-top: 1px solid rgba(255,255,255,0.1);
        }
        
        .logout-btn:hover {
            background: rgba(255,255,255,0.1);
        }
        
        /* Main Content */
        .main-content {
            flex: 1;
            margin-left: 280px;
            padding: 30px;
        }
        
        .page-header {
            background: white;
            padding: 20px 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .page-header h2 {
            color: #2c5282;
        }
        
        .page-header h2 i {
            color: #48bb78;
            margin-right: 10px;
        }
        
        .alert {
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        
        .alert-success {
            background: #e8f5e8;
            color: #388e3c;
            border: 1px solid #48bb78;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 25px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            text-align: center;
        }
        
        .stat-card h3 {
            font-size: 32px;
            color: #2c5282;
            margin-bottom: 5px;
        }
        
        .stat-card p {
            color: #666;
        }
        
        .stat-card.highlight {
            border-left: 4px solid #f56565;
        }
        
        .table-container {
            background: white;
            border-radius: 10px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        
        .table-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .table-header h3 {
            color: #2c5282;
        }
        
        .table-header h3 i {
            color: #48bb78;
            margin-right: 10px;
        }
        
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
        }
        
        .btn-primary { background: #2c5282; color: white; }
        .btn-primary:hover { background: #1a365d; }
        .btn-success { background: #48bb78; color: white; }
        .btn-success:hover { background: #38a169; }
        .btn-warning { background: #f6ad55; color: white; }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th {
            text-align: left;
            padding: 12px;
            background: #f8f9fa;
            color: #2c5282;
            font-weight: 600;
        }
        
        td {
            padding: 12px;
            border-bottom: 1px solid #eee;
            color: #666;
        }
        
        .status-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
        }
        
        .status-open { background: #e3f2fd; color: #1976d2; }
        .status-in_progress { background: #fff3e0; color: #f57c00; }
        .status-resolved { background: #e8f5e8; color: #388e3c; }
        .status-closed { background: #ffebee; color: #d32f2f; }
        
        .priority-high { color: #f56565; font-weight: 600; }
        .priority-critical { color: #dc2626; font-weight: 600; }
        .priority-medium { color: #f6ad55; font-weight: 600; }
        .priority-low { color: #48bb78; font-weight: 600; }
        
        .action-icons {
            display: flex;
            gap: 10px;
        }
        
        .action-icons i {
            cursor: pointer;
            color: #999;
            transition: color 0.3s;
        }
        
        .action-icons i:hover { color: #2c5282; }
        
        /* Modal */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
            justify-content: center;
            align-items: center;
        }
        
        .modal.active { display: flex; }
        
        .modal-content {
            background: white;
            border-radius: 10px;
            width: 500px;
            padding: 30px;
        }
        
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .modal-header h3 { color: #2c5282; }
        .close-modal {
            font-size: 24px;
            cursor: pointer;
            color: #999;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 5px;
            color: #333;
            font-weight: 500;
        }
        
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
        }
        
        .ticket-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            border-left: 4px solid #48bb78;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        .ticket-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }
        
        .ticket-id {
            font-weight: 600;
            color: #2c5282;
            font-size: 16px;
        }
        
        .ticket-title {
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 10px;
        }
        
        .ticket-meta {
            display: flex;
            gap: 20px;
            margin-bottom: 15px;
            color: #666;
            font-size: 13px;
        }
        
        .ticket-meta i {
            margin-right: 5px;
            color: #48bb78;
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="sidebar-header">
                <h3>ISP Ticketing</h3>
                <p>Technician Panel</p>
            </div>
            
            <div class="user-info">
                <div class="user-avatar">
                    <?php echo substr($first_name, 0, 1); ?>
                </div>
                <div class="user-details">
                    <h4><?php echo $first_name; ?> <?php echo $_SESSION['last_name']; ?></h4>
                    <p><i class="fas fa-tools"></i> Technician</p>
                </div>
            </div>
            
            <div class="sidebar-menu">
                <a href="?page=dashboard" class="menu-item <?php echo $page == 'dashboard' ? 'active' : ''; ?>">
                    <i class="fas fa-tachometer-alt"></i> Dashboard
                </a>
                <a href="?page=my-tickets" class="menu-item <?php echo $page == 'my-tickets' ? 'active' : ''; ?>">
                    <i class="fas fa-ticket-alt"></i> My Tickets
                </a>
                <a href="?page=available" class="menu-item <?php echo $page == 'available' ? 'active' : ''; ?>">
                    <i class="fas fa-clock"></i> Available Tickets (<?php echo $available_tickets; ?>)
                </a>
                <a href="?page=history" class="menu-item <?php echo $page == 'history' ? 'active' : ''; ?>">
                    <i class="fas fa-history"></i> History
                </a>
                <a href="?page=performance" class="menu-item <?php echo $page == 'performance' ? 'active' : ''; ?>">
                    <i class="fas fa-chart-line"></i> My Performance
                </a>
            </div>
            
            <a href="logout.php" class="logout-btn">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </div>
        
        <!-- Main Content -->
        <div class="main-content">
            <div class="page-header">
                <h2><i class="fas fa-tools"></i> Technician Dashboard - <?php echo $first_name; ?></h2>
                <div class="date-time">
                    <i class="far fa-calendar-alt"></i> <?php echo date('l, F j, Y'); ?>
                </div>
            </div>
            
            <?php if (isset($success)): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <?php if($page == 'dashboard'): ?>
                <!-- Statistics -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <h3><?php echo $total_assigned; ?></h3>
                        <p>Total Assigned</p>
                    </div>
                    <div class="stat-card <?php echo $total_high > 0 ? 'highlight' : ''; ?>">
                        <h3><?php echo $total_high; ?></h3>
                        <p>High Priority</p>
                    </div>
                    <div class="stat-card">
                        <h3><?php echo $total_progress; ?></h3>
                        <p>In Progress</p>
                    </div>
                    <div class="stat-card">
                        <h3><?php echo $total_resolved; ?></h3>
                        <p>Resolved</p>
                    </div>
                    <div class="stat-card">
                        <h3><?php echo $available_tickets; ?></h3>
                        <p>Available</p>
                    </div>
                </div>
                
                <!-- Current Tasks -->
                <div class="table-container">
                    <div class="table-header">
                        <h3><i class="fas fa-tasks"></i> My Current Tasks</h3>
                        <a href="?page=available" class="btn btn-success">Grab New Ticket</a>
                    </div>
                    
                    <?php
                    $current = $pdo->prepare("SELECT t.*, u.first_name, u.last_name, u.email 
                        FROM tickets t 
                        JOIN users u ON t.created_by = u.user_id 
                        WHERE t.assigned_to = ? AND t.status IN ('open', 'in_progress') 
                        ORDER BY t.priority DESC, t.ticket_id ASC");
                    $current->execute([$user_id]);
                    
                    if ($current->rowCount() > 0):
                        while($ticket = $current->fetch()):
                    ?>
                    <div class="ticket-card">
                        <div class="ticket-header">
                            <span class="ticket-id">#<?php echo $ticket['ticket_id']; ?></span>
                            <span class="status-badge status-<?php echo $ticket['status']; ?>"><?php echo str_replace('_', ' ', ucfirst($ticket['status'])); ?></span>
                        </div>
                        <h4 class="ticket-title"><?php echo $ticket['title']; ?></h4>
                        <div class="ticket-meta">
                            <span><i class="fas fa-user"></i> <?php echo $ticket['first_name'] . ' ' . $ticket['last_name']; ?></span>
                            <span><i class="fas fa-tag"></i> <?php echo $ticket['category']; ?></span>
                            <span><i class="fas fa-flag"></i> <span class="priority-<?php echo $ticket['priority']; ?>"><?php echo ucfirst($ticket['priority']); ?> Priority</span></span>
                            <span><i class="fas fa-clock"></i> <?php echo $ticket['created_at']; ?></span>
                        </div>
                        <p style="margin-bottom: 15px;"><?php echo substr($ticket['description'], 0, 150) . '...'; ?></p>
                        <div style="display: flex; gap: 10px;">
                            <button class="btn btn-primary" onclick="viewTicket(<?php echo $ticket['ticket_id']; ?>)">
                                <i class="fas fa-eye"></i> View Details
                            </button>
                            <button class="btn btn-success" onclick="updateStatus(<?php echo $ticket['ticket_id']; ?>)">
                                <i class="fas fa-edit"></i> Update Status
                            </button>
                        </div>
                    </div>
                    <?php 
                        endwhile;
                    else:
                    ?>
                    <p style="text-align: center; color: #666; padding: 30px;">No active tickets assigned to you.</p>
                    <?php endif; ?>
                </div>
                
            <?php elseif($page == 'my-tickets'): ?>
                <!-- All My Tickets -->
                <div class="table-container">
                    <div class="table-header">
                        <h3><i class="fas fa-ticket-alt"></i> All My Assigned Tickets</h3>
                    </div>
                    
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Title</th>
                                <th>Customer</th>
                                <th>Priority</th>
                                <th>Status</th>
                                <th>Created</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $all_my_tickets = $pdo->prepare("SELECT t.*, u.first_name, u.last_name 
                                FROM tickets t 
                                JOIN users u ON t.created_by = u.user_id 
                                WHERE t.assigned_to = ? 
                                ORDER BY t.ticket_id DESC");
                            $all_my_tickets->execute([$user_id]);
                            while($ticket = $all_my_tickets->fetch()):
                            ?>
                            <tr>
                                <td>#<?php echo $ticket['ticket_id']; ?></td>
                                <td><?php echo $ticket['title']; ?></td>
                                <td><?php echo $ticket['first_name'] . ' ' . $ticket['last_name']; ?></td>
                                <td><span class="priority-<?php echo $ticket['priority']; ?>"><?php echo ucfirst($ticket['priority']); ?></span></td>
                                <td><span class="status-badge status-<?php echo $ticket['status']; ?>"><?php echo str_replace('_', ' ', ucfirst($ticket['status'])); ?></span></td>
                                <td><?php echo $ticket['created_at']; ?></td>
                                <td>
                                    <div class="action-icons">
                                        <i class="fas fa-eye" onclick="viewTicket(<?php echo $ticket['ticket_id']; ?>)"></i>
                                        <i class="fas fa-edit" onclick="updateStatus(<?php echo $ticket['ticket_id']; ?>)"></i>
                                        <i class="fas fa-comment" onclick="addComment(<?php echo $ticket['ticket_id']; ?>)"></i>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                
            <?php elseif($page == 'available'): ?>
                <!-- Available Tickets -->
                <div class="table-container">
                    <div class="table-header">
                        <h3><i class="fas fa-clock"></i> Available Tickets</h3>
                    </div>
                    
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Title</th>
                                <th>Customer</th>
                                <th>Category</th>
                                <th>Priority</th>
                                <th>Created</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $available = $pdo->query("SELECT t.*, u.first_name, u.last_name 
                                FROM tickets t 
                                JOIN users u ON t.created_by = u.user_id 
                                WHERE t.assigned_to IS NULL AND t.status = 'open' 
                                ORDER BY t.priority DESC, t.ticket_id ASC");
                            while($ticket = $available->fetch()):
                            ?>
                            <tr>
                                <td>#<?php echo $ticket['ticket_id']; ?></td>
                                <td><?php echo $ticket['title']; ?></td>
                                <td><?php echo $ticket['first_name'] . ' ' . $ticket['last_name']; ?></td>
                                <td><?php echo $ticket['category']; ?></td>
                                <td><span class="priority-<?php echo $ticket['priority']; ?>"><?php echo ucfirst($ticket['priority']); ?></span></td>
                                <td><?php echo $ticket['created_at']; ?></td>
                                <td>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="action" value="assign_to_me">
                                        <input type="hidden" name="ticket_id" value="<?php echo $ticket['ticket_id']; ?>">
                                        <button type="submit" class="btn btn-success btn-sm">Assign to Me</button>
                                    </form>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                
            <?php elseif($page == 'history'): ?>
                <!-- Ticket History -->
                <div class="table-container">
                    <div class="table-header">
                        <h3><i class="fas fa-history"></i> Resolved/Closed Tickets</h3>
                    </div>
                    
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Title</th>
                                <th>Customer</th>
                                <th>Priority</th>
                                <th>Status</th>
                                <th>Resolved Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $history = $pdo->prepare("SELECT t.*, u.first_name, u.last_name 
                                FROM tickets t 
                                JOIN users u ON t.created_by = u.user_id 
                                WHERE t.assigned_to = ? AND t.status IN ('resolved', 'closed')
                                ORDER BY t.updated_at DESC");
                            $history->execute([$user_id]);
                            while($ticket = $history->fetch()):
                            ?>
                            <tr>
                                <td>#<?php echo $ticket['ticket_id']; ?></td>
                                <td><?php echo $ticket['title']; ?></td>
                                <td><?php echo $ticket['first_name'] . ' ' . $ticket['last_name']; ?></td>
                                <td><span class="priority-<?php echo $ticket['priority']; ?>"><?php echo ucfirst($ticket['priority']); ?></span></td>
                                <td><span class="status-badge status-<?php echo $ticket['status']; ?>"><?php echo ucfirst($ticket['status']); ?></span></td>
                                <td><?php echo $ticket['updated_at']; ?></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                
            <?php elseif($page == 'performance'): ?>
                <!-- Performance Metrics -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <h3><?php echo $total_assigned; ?></h3>
                        <p>Total Assigned</p>
                    </div>
                    <div class="stat-card">
                        <h3><?php echo $total_resolved; ?></h3>
                        <p>Resolved</p>
                    </div>
                    <div class="stat-card">
                        <h3><?php echo $total_resolved > 0 ? round(($total_resolved / $total_assigned) * 100) : 0; ?>%</h3>
                        <p>Resolution Rate</p>
                    </div>
                    <div class="stat-card">
                        <h3><?php 
                            $avg_time = $pdo->prepare("SELECT AVG(DATEDIFF(updated_at, created_at)) FROM tickets WHERE assigned_to = ? AND status = 'resolved'");
                            $avg_time->execute([$user_id]);
                            echo round($avg_time->fetchColumn()) . ' days';
                        ?></h3>
                        <p>Avg. Resolution Time</p>
                    </div>
                </div>
                
                <div class="table-container">
                    <div class="table-header">
                        <h3><i class="fas fa-chart-bar"></i> Monthly Performance</h3>
                    </div>
                    <canvas id="performanceChart" style="height: 300px;"></canvas>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Update Status Modal -->
    <div id="updateStatusModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-edit"></i> Update Ticket Status</h3>
                <span class="close-modal" onclick="closeModal('updateStatusModal')">&times;</span>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="update_status">
                <input type="hidden" name="ticket_id" id="modal_ticket_id">
                
                <div class="form-group">
                    <label>Status</label>
                    <select name="status" id="modal_status" required>
                        <option value="in_progress">In Progress</option>
                        <option value="resolved">Resolved</option>
                        <option value="closed">Closed</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Resolution Notes</label>
                    <textarea name="notes" rows="4" placeholder="Enter details about your work..."></textarea>
                </div>
                
                <button type="submit" class="btn btn-primary" style="width: 100%;">Update Status</button>
            </form>
        </div>
    </div>
    
    <!-- Add Comment Modal -->
    <div id="commentModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-comment"></i> Add Comment</h3>
                <span class="close-modal" onclick="closeModal('commentModal')">&times;</span>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="add_comment">
                <input type="hidden" name="ticket_id" id="comment_ticket_id">
                
                <div class="form-group">
                    <label>Your Comment</label>
                    <textarea name="comment" rows="4" required placeholder="Type your comment here..."></textarea>
                </div>
                
                <button type="submit" class="btn btn-primary" style="width: 100%;">Add Comment</button>
            </form>
        </div>
    </div>
    
    <script>
        function openModal(modalId) {
            document.getElementById(modalId).classList.add('active');
        }
        
        function closeModal(modalId) {
            document.getElementById(modalId).classList.remove('active');
        }
        
        function viewTicket(id) {
            window.location.href = 'view_ticket.php?id=' + id;
        }
        
        function updateStatus(id) {
            document.getElementById('modal_ticket_id').value = id;
            openModal('updateStatusModal');
        }
        
        function addComment(id) {
            document.getElementById('comment_ticket_id').value = id;
            openModal('commentModal');
        }
        
        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.classList.remove('active');
            }
        }
    </script>
    
    <?php if($page == 'performance'): ?>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        var ctx = document.getElementById('performanceChart').getContext('2d');
        var chart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
                datasets: [{
                    label: 'Resolved Tickets',
                    data: [12, 19, 15, 17, 24, 23],
                    borderColor: '#48bb78',
                    backgroundColor: 'rgba(72, 187, 120, 0.1)',
                    tension: 0.1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false
            }
        });
    </script>
    <?php endif; ?>
</body>
</html>