<?php
require_once 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'customer') {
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
            case 'create_ticket':
                $title = $_POST['title'];
                $description = $_POST['description'];
                $category = $_POST['category'];
                $priority = $_POST['priority'];
                $created_at = date('Y-m-d');
                
                $stmt = $pdo->prepare("INSERT INTO tickets (title, description, category, priority, status, created_by, created_at, updated_at) VALUES (?, ?, ?, ?, 'open', ?, ?, ?)");
                $stmt->execute([$title, $description, $category, $priority, $user_id, $created_at, $created_at]);
                
                $success = "Ticket created successfully!";
                break;
                
            case 'add_comment':
                $ticket_id = $_POST['ticket_id'];
                $comment = $_POST['comment'];
                $created_at = date('Y-m-d H:i:s');
                
                // Check if ticket belongs to user
                $check = $pdo->prepare("SELECT * FROM tickets WHERE ticket_id = ? AND created_by = ?");
                $check->execute([$ticket_id, $user_id]);
                
                if ($check->rowCount() > 0) {
                    $stmt = $pdo->prepare("INSERT INTO comments (ticket_id, user_id, comment, created_at) VALUES (?, ?, ?, ?)");
                    $stmt->execute([$ticket_id, $user_id, $comment, $created_at]);
                    $success = "Comment added successfully!";
                }
                break;
                
            case 'update_profile':
                $phone = $_POST['phone'];
                $address = $_POST['address'];
                
                $stmt = $pdo->prepare("UPDATE users SET phone = ?, address = ? WHERE user_id = ?");
                $stmt->execute([$phone, $address, $user_id]);
                
                $success = "Profile updated successfully!";
                break;
        }
    }
}

// Get customer statistics
$my_tickets = $pdo->prepare("SELECT COUNT(*) FROM tickets WHERE created_by = ?");
$my_tickets->execute([$user_id]);
$total_tickets = $my_tickets->fetchColumn();

$open_tickets = $pdo->prepare("SELECT COUNT(*) FROM tickets WHERE created_by = ? AND status = 'open'");
$open_tickets->execute([$user_id]);
$total_open = $open_tickets->fetchColumn();

$in_progress = $pdo->prepare("SELECT COUNT(*) FROM tickets WHERE created_by = ? AND status = 'in_progress'");
$in_progress->execute([$user_id]);
$total_progress = $in_progress->fetchColumn();

$resolved = $pdo->prepare("SELECT COUNT(*) FROM tickets WHERE created_by = ? AND status = 'resolved'");
$resolved->execute([$user_id]);
$total_resolved = $resolved->fetchColumn();

// Get user details
$user_details = $pdo->prepare("SELECT * FROM users WHERE user_id = ?");
$user_details->execute([$user_id]);
$user = $user_details->fetch();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Dashboard - <?php echo $first_name; ?> | ISP Ticketing System</title>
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
            background: linear-gradient(180deg, #065f46 0%, #064e3b 100%);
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
            background: #34d399;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            font-weight: bold;
            color: #065f46;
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
            background: rgba(52, 211, 153, 0.15);
            color: white;
            border-left-color: #34d399;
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
            color: #065f46;
        }
        
        .page-header h2 i {
            color: #34d399;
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
            color: #065f46;
            margin-bottom: 5px;
        }
        
        .stat-card p {
            color: #666;
        }
        
        .new-ticket-section {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .new-ticket-btn {
            background: #34d399;
            color: #065f46;
            padding: 15px 40px;
            border: none;
            border-radius: 50px;
            font-size: 18px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            box-shadow: 0 4px 15px rgba(52, 211, 153, 0.3);
        }
        
        .new-ticket-btn:hover {
            background: #2ecc71;
            transform: scale(1.05);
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
            color: #065f46;
        }
        
        .table-header h3 i {
            color: #34d399;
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
        
        .btn-primary { background: #065f46; color: white; }
        .btn-primary:hover { background: #064e3b; }
        .btn-success { background: #34d399; color: #065f46; }
        .btn-outline {
            background: transparent;
            border: 1px solid #065f46;
            color: #065f46;
        }
        .btn-outline:hover { background: #065f46; color: white; }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th {
            text-align: left;
            padding: 12px;
            background: #f8f9fa;
            color: #065f46;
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
        
        .action-icons i:hover { color: #065f46; }
        
        /* Ticket Cards */
        .tickets-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 25px;
            margin-top: 20px;
        }
        
        .ticket-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            border-left: 4px solid #34d399;
        }
        
        .ticket-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }
        
        .ticket-id {
            font-weight: 600;
            color: #065f46;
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
            color: #34d399;
        }
        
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
        
        .modal-header h3 { color: #065f46; }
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
        
        .profile-info {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        
        .profile-info p {
            margin: 10px 0;
            color: #666;
        }
        
        .profile-info strong {
            color: #065f46;
            width: 120px;
            display: inline-block;
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="sidebar-header">
                <h3>ISP Ticketing</h3>
                <p>Customer Portal</p>
            </div>
            
            <div class="user-info">
                <div class="user-avatar">
                    <?php echo substr($first_name, 0, 1); ?>
                </div>
                <div class="user-details">
                    <h4><?php echo $first_name; ?> <?php echo $_SESSION['last_name']; ?></h4>
                    <p><i class="fas fa-user"></i> Customer</p>
                </div>
            </div>
            
            <div class="sidebar-menu">
                <a href="?page=dashboard" class="menu-item <?php echo $page == 'dashboard' ? 'active' : ''; ?>">
                    <i class="fas fa-tachometer-alt"></i> Dashboard
                </a>
                <a href="?page=new-ticket" class="menu-item <?php echo $page == 'new-ticket' ? 'active' : ''; ?>">
                    <i class="fas fa-plus-circle"></i> New Ticket
                </a>
                <a href="?page=my-tickets" class="menu-item <?php echo $page == 'my-tickets' ? 'active' : ''; ?>">
                    <i class="fas fa-ticket-alt"></i> My Tickets
                </a>
                <a href="?page=history" class="menu-item <?php echo $page == 'history' ? 'active' : ''; ?>">
                    <i class="fas fa-history"></i> Ticket History
                </a>
                <a href="?page=profile" class="menu-item <?php echo $page == 'profile' ? 'active' : ''; ?>">
                    <i class="fas fa-user-circle"></i> My Profile
                </a>
            </div>
            
            <a href="logout.php" class="logout-btn">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </div>
        
        <!-- Main Content -->
        <div class="main-content">
            <div class="page-header">
                <h2><i class="fas fa-user"></i> Welcome, <?php echo $first_name; ?>!</h2>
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
                        <h3><?php echo $total_tickets; ?></h3>
                        <p>Total Tickets</p>
                    </div>
                    <div class="stat-card">
                        <h3><?php echo $total_open; ?></h3>
                        <p>Open Tickets</p>
                    </div>
                    <div class="stat-card">
                        <h3><?php echo $total_progress; ?></h3>
                        <p>In Progress</p>
                    </div>
                    <div class="stat-card">
                        <h3><?php echo $total_resolved; ?></h3>
                        <p>Resolved</p>
                    </div>
                </div>
                
                <!-- New Ticket Button -->
                <div class="new-ticket-section">
                    <button class="new-ticket-btn" onclick="window.location.href='?page=new-ticket'">
                        <i class="fas fa-plus-circle"></i> Create New Ticket
                    </button>
                </div>
                
                <!-- Recent Tickets -->
                <div class="table-container">
                    <div class="table-header">
                        <h3><i class="fas fa-ticket-alt"></i> My Recent Tickets</h3>
                        <a href="?page=my-tickets" class="btn btn-outline">View All</a>
                    </div>
                    
                    <?php
                    $recent = $pdo->prepare("SELECT t.*, 
                        tech.first_name as tech_first, tech.last_name as tech_last 
                        FROM tickets t 
                        LEFT JOIN users tech ON t.assigned_to = tech.user_id 
                        WHERE t.created_by = ? 
                        ORDER BY t.ticket_id DESC LIMIT 3");
                    $recent->execute([$user_id]);
                    
                    if ($recent->rowCount() > 0):
                    ?>
                    <div class="tickets-grid">
                        <?php while($ticket = $recent->fetch()): ?>
                        <div class="ticket-card">
                            <div class="ticket-header">
                                <span class="ticket-id">#<?php echo $ticket['ticket_id']; ?></span>
                                <span class="status-badge status-<?php echo $ticket['status']; ?>">
                                    <?php echo str_replace('_', ' ', ucfirst($ticket['status'])); ?>
                                </span>
                            </div>
                            <h4 class="ticket-title"><?php echo $ticket['title']; ?></h4>
                            <div class="ticket-meta">
                                <span><i class="fas fa-tag"></i> <?php echo $ticket['category']; ?></span>
                                <span><i class="fas fa-flag"></i> <span class="priority-<?php echo $ticket['priority']; ?>"><?php echo ucfirst($ticket['priority']); ?></span></span>
                                <span><i class="fas fa-calendar"></i> <?php echo $ticket['created_at']; ?></span>
                            </div>
                            <p><?php echo substr($ticket['description'], 0, 100) . '...'; ?></p>
                            <div style="margin-top: 15px;">
                                <button class="btn btn-primary btn-sm" onclick="viewTicket(<?php echo $ticket['ticket_id']; ?>)">
                                    View Details
                                </button>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    </div>
                    <?php else: ?>
                    <p style="text-align: center; color: #666; padding: 30px;">You haven't created any tickets yet.</p>
                    <?php endif; ?>
                </div>
                
            <?php elseif($page == 'new-ticket'): ?>
                <!-- Create New Ticket -->
                <div class="table-container">
                    <div class="table-header">
                        <h3><i class="fas fa-plus-circle"></i> Create New Support Ticket</h3>
                    </div>
                    
                    <form method="POST">
                        <input type="hidden" name="action" value="create_ticket">
                        
                        <div class="form-group">
                            <label>Title</label>
                            <input type="text" name="title" required placeholder="Brief summary of your issue">
                        </div>
                        
                        <div class="form-group">
                            <label>Description</label>
                            <textarea name="description" rows="6" required placeholder="Please describe your issue in detail..."></textarea>
                        </div>
                        
                        <div style="display: flex; gap: 15px;">
                            <div class="form-group" style="flex: 1;">
                                <label>Category</label>
                                <select name="category" required>
                                    <option value="Technical">Technical Issue</option>
                                    <option value="Billing">Billing Question</option>
                                    <option value="Account">Account Problem</option>
                                    <option value="Service">Service Inquiry</option>
                                    <option value="Other">Other</option>
                                </select>
                            </div>
                            
                            <div class="form-group" style="flex: 1;">
                                <label>Priority</label>
                                <select name="priority" required>
                                    <option value="low">Low</option>
                                    <option value="medium" selected>Medium</option>
                                    <option value="high">High</option>
                                </select>
                            </div>
                        </div>
                        
                        <div style="background: #f8f9fa; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
                            <p style="color: #666;">
                                <i class="fas fa-info-circle" style="color: #065f46;"></i> 
                                Our support team will respond to your ticket within 24 hours.
                            </p>
                        </div>
                        
                        <button type="submit" class="btn btn-primary" style="width: 100%; padding: 12px;">
                            <i class="fas fa-paper-plane"></i> Submit Ticket
                        </button>
                    </form>
                </div>
                
            <?php elseif($page == 'my-tickets'): ?>
                <!-- My Active Tickets -->
                <div class="table-container">
                    <div class="table-header">
                        <h3><i class="fas fa-ticket-alt"></i> My Active Tickets</h3>
                    </div>
                    
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Title</th>
                                <th>Category</th>
                                <th>Priority</th>
                                <th>Status</th>
                                <th>Technician</th>
                                <th>Created</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $active = $pdo->prepare("SELECT t.*, 
                                tech.first_name as tech_first, tech.last_name as tech_last 
                                FROM tickets t 
                                LEFT JOIN users tech ON t.assigned_to = tech.user_id 
                                WHERE t.created_by = ? AND t.status IN ('open', 'in_progress')
                                ORDER BY t.ticket_id DESC");
                            $active->execute([$user_id]);
                            
                            if ($active->rowCount() > 0):
                                while($ticket = $active->fetch()):
                            ?>
                            <tr>
                                <td>#<?php echo $ticket['ticket_id']; ?></td>
                                <td><?php echo $ticket['title']; ?></td>
                                <td><?php echo $ticket['category']; ?></td>
                                <td><span class="priority-<?php echo $ticket['priority']; ?>"><?php echo ucfirst($ticket['priority']); ?></span></td>
                                <td><span class="status-badge status-<?php echo $ticket['status']; ?>"><?php echo str_replace('_', ' ', ucfirst($ticket['status'])); ?></span></td>
                                <td><?php echo $ticket['tech_first'] ? $ticket['tech_first'] . ' ' . $ticket['tech_last'] : 'Not Assigned'; ?></td>
                                <td><?php echo $ticket['created_at']; ?></td>
                                <td>
                                    <div class="action-icons">
                                        <i class="fas fa-eye" onclick="viewTicket(<?php echo $ticket['ticket_id']; ?>)"></i>
                                        <i class="fas fa-comment" onclick="addComment(<?php echo $ticket['ticket_id']; ?>)"></i>
                                    </div>
                                </td>
                            </tr>
                            <?php 
                                endwhile;
                            else:
                            ?>
                            <tr>
                                <td colspan="8" style="text-align: center; padding: 30px;">No active tickets found.</td>
                            </tr>
                            <?php endif; ?>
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
                                <th>Category</th>
                                <th>Priority</th>
                                <th>Status</th>
                                <th>Technician</th>
                                <th>Resolved Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $history = $pdo->prepare("SELECT t.*, 
                                tech.first_name as tech_first, tech.last_name as tech_last 
                                FROM tickets t 
                                LEFT JOIN users tech ON t.assigned_to = tech.user_id 
                                WHERE t.created_by = ? AND t.status IN ('resolved', 'closed')
                                ORDER BY t.updated_at DESC");
                            $history->execute([$user_id]);
                            
                            if ($history->rowCount() > 0):
                                while($ticket = $history->fetch()):
                            ?>
                            <tr>
                                <td>#<?php echo $ticket['ticket_id']; ?></td>
                                <td><?php echo $ticket['title']; ?></td>
                                <td><?php echo $ticket['category']; ?></td>
                                <td><span class="priority-<?php echo $ticket['priority']; ?>"><?php echo ucfirst($ticket['priority']); ?></span></td>
                                <td><span class="status-badge status-<?php echo $ticket['status']; ?>"><?php echo ucfirst($ticket['status']); ?></span></td>
                                <td><?php echo $ticket['tech_first'] ? $ticket['tech_first'] . ' ' . $ticket['tech_last'] : 'N/A'; ?></td>
                                <td><?php echo $ticket['updated_at']; ?></td>
                            </tr>
                            <?php 
                                endwhile;
                            else:
                            ?>
                            <tr>
                                <td colspan="7" style="text-align: center; padding: 30px;">No resolved tickets found.</td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                
            <?php elseif($page == 'profile'): ?>
                <!-- User Profile -->
                <div class="table-container">
                    <div class="table-header">
                        <h3><i class="fas fa-user-circle"></i> My Profile</h3>
                    </div>
                    
                    <div class="profile-info">
                        <p><strong>Name:</strong> <?php echo $user['first_name'] . ' ' . $user['last_name']; ?></p>
                        <p><strong>Email:</strong> <?php echo $user['email']; ?></p>
                        <p><strong>Username:</strong> <?php echo $user['username']; ?></p>
                        <p><strong>Phone:</strong> <?php echo $user['phone'] ?: 'Not set'; ?></p>
                        <p><strong>Address:</strong> <?php echo $user['address'] ?: 'Not set'; ?></p>
                        <p><strong>Member Since:</strong> <?php echo $user['created_at']; ?></p>
                    </div>
                    
                    <h3 style="margin-bottom: 15px;">Update Information</h3>
                    
                    <form method="POST">
                        <input type="hidden" name="action" value="update_profile">
                        
                        <div class="form-group">
                            <label>Phone Number</label>
                            <input type="text" name="phone" value="<?php echo $user['phone']; ?>" placeholder="Enter your phone number">
                        </div>
                        
                        <div class="form-group">
                            <label>Address</label>
                            <textarea name="address" rows="3" placeholder="Enter your address"><?php echo $user['address']; ?></textarea>
                        </div>
                        
                        <button type="submit" class="btn btn-primary">Update Profile</button>
                    </form>
                </div>
            <?php endif; ?>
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
                
                <button type="submit" class="btn btn-primary" style="width: 100%;">Submit Comment</button>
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
</body>
</html>