<?php
require_once 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'admin') {
    header("Location: index.php");
    exit();
}

$first_name = $_SESSION['first_name'];
$page = isset($_GET['page']) ? $_GET['page'] : 'dashboard';

// Handle POST requests
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch($_POST['action']) {
            case 'add_user':
                $username = $_POST['username'];
                $password = md5($_POST['password']);
                $email = $_POST['email'];
                $first_name = $_POST['first_name'];
                $last_name = $_POST['last_name'];
                $phone = $_POST['phone'];
                $address = $_POST['address'];
                $user_type = $_POST['user_type'];
                $created_at = date('Y-m-d');
                
                $stmt = $pdo->prepare("INSERT INTO users (username, password, email, first_name, last_name, phone, address, user_type, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'active', ?)");
                $stmt->execute([$username, $password, $email, $first_name, $last_name, $phone, $address, $user_type, $created_at]);
                $success = "User added successfully!";
                break;
                
            case 'update_user':
                $user_id = $_POST['user_id'];
                $status = $_POST['status'];
                $user_type = $_POST['user_type'];
                
                $stmt = $pdo->prepare("UPDATE users SET status = ?, user_type = ? WHERE user_id = ?");
                $stmt->execute([$status, $user_type, $user_id]);
                $success = "User updated successfully!";
                break;
                
            case 'delete_user':
                $user_id = $_POST['user_id'];
                $stmt = $pdo->prepare("DELETE FROM users WHERE user_id = ? AND user_type != 'admin'");
                $stmt->execute([$user_id]);
                $success = "User deleted successfully!";
                break;
        }
    }
}

// Get statistics
$total_users = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$total_tickets = $pdo->query("SELECT COUNT(*) FROM tickets")->fetchColumn();
$open_tickets = $pdo->query("SELECT COUNT(*) FROM tickets WHERE status = 'open'")->fetchColumn();
$in_progress = $pdo->query("SELECT COUNT(*) FROM tickets WHERE status = 'in_progress'")->fetchColumn();
$resolved_tickets = $pdo->query("SELECT COUNT(*) FROM tickets WHERE status = 'resolved'")->fetchColumn();
$technicians = $pdo->query("SELECT COUNT(*) FROM users WHERE user_type = 'technician'")->fetchColumn();
$staff_count = $pdo->query("SELECT COUNT(*) FROM users WHERE user_type = 'staff'")->fetchColumn();
$customers = $pdo->query("SELECT COUNT(*) FROM users WHERE user_type = 'customer'")->fetchColumn();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - <?php echo $first_name; ?> | ISP Ticketing System</title>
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
            background: linear-gradient(180deg, #1a237e 0%, #0d1642 100%);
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
            background: #ffd700;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            font-weight: bold;
            color: #1a237e;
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
            background: rgba(255, 215, 0, 0.15);
            color: white;
            border-left-color: #ffd700;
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
            color: #1a237e;
        }
        
        .page-header h2 i {
            color: #ffd700;
            margin-right: 10px;
        }
        
        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 25px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            display: flex;
            align-items: center;
            gap: 20px;
        }
        
        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 30px;
        }
        
        .stat-icon.blue { background: #e3f2fd; color: #1976d2; }
        .stat-icon.green { background: #e8f5e8; color: #388e3c; }
        .stat-icon.orange { background: #fff3e0; color: #f57c00; }
        .stat-icon.purple { background: #f3e5f5; color: #7b1fa2; }
        .stat-icon.red { background: #ffebee; color: #d32f2f; }
        
        .stat-info h3 { font-size: 28px; color: #333; }
        .stat-info p { color: #666; }
        
        /* Tables */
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
            color: #1a237e;
        }
        
        .table-header h3 i {
            color: #ffd700;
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
        
        .btn-primary { background: #1a237e; color: white; }
        .btn-primary:hover { background: #0d1642; }
        .btn-success { background: #48bb78; color: white; }
        .btn-danger { background: #f56565; color: white; }
        .btn-warning { background: #ffd700; color: #1a237e; }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th {
            text-align: left;
            padding: 12px;
            background: #f8f9fa;
            color: #1a237e;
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
        
        .status-active { background: #e8f5e8; color: #388e3c; }
        .status-inactive { background: #ffebee; color: #d32f2f; }
        .status-open { background: #e3f2fd; color: #1976d2; }
        .status-in_progress { background: #fff3e0; color: #f57c00; }
        .status-resolved { background: #e8f5e8; color: #388e3c; }
        
        .priority-high { color: #f56565; font-weight: 600; }
        .priority-medium { color: #f6ad55; font-weight: 600; }
        .priority-low { color: #48bb78; font-weight: 600; }
        
        .role-badge {
            background: #1a237e;
            color: white;
            padding: 3px 8px;
            border-radius: 3px;
            font-size: 11px;
        }
        
        .action-icons {
            display: flex;
            gap: 10px;
        }
        
        .action-icons i {
            cursor: pointer;
            color: #999;
            transition: color 0.3s;
        }
        
        .action-icons i:hover { color: #1a237e; }
        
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
        
        .modal-header h3 { color: #1a237e; }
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
        
        .filter-section {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            display: flex;
            gap: 15px;
        }
        
        .filter-section select {
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 5px;
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="sidebar-header">
                <h3>ISP Ticketing</h3>
                <p>Admin Panel</p>
            </div>
            
            <div class="user-info">
                <div class="user-avatar">
                    <?php echo substr($first_name, 0, 1); ?>
                </div>
                <div class="user-details">
                    <h4><?php echo $first_name; ?> <?php echo $_SESSION['last_name']; ?></h4>
                    <p><i class="fas fa-shield-alt"></i> Administrator</p>
                </div>
            </div>
            
            <div class="sidebar-menu">
                <a href="?page=dashboard" class="menu-item <?php echo $page == 'dashboard' ? 'active' : ''; ?>">
                    <i class="fas fa-tachometer-alt"></i> Dashboard
                </a>
                <a href="?page=users" class="menu-item <?php echo $page == 'users' ? 'active' : ''; ?>">
                    <i class="fas fa-users"></i> Manage Users
                </a>
                <a href="?page=tickets" class="menu-item <?php echo $page == 'tickets' ? 'active' : ''; ?>">
                    <i class="fas fa-ticket-alt"></i> All Tickets
                </a>
                <a href="?page=technicians" class="menu-item <?php echo $page == 'technicians' ? 'active' : ''; ?>">
                    <i class="fas fa-tools"></i> Technicians
                </a>
                <a href="?page=reports" class="menu-item <?php echo $page == 'reports' ? 'active' : ''; ?>">
                    <i class="fas fa-chart-bar"></i> Reports
                </a>
            </div>
            
            <a href="logout.php" class="logout-btn">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </div>
        
        <!-- Main Content -->
        <div class="main-content">
            <div class="page-header">
                <h2><i class="fas fa-tachometer-alt"></i> Admin Dashboard - <?php echo $first_name; ?></h2>
                <div class="date-time">
                    <i class="far fa-calendar-alt"></i> <?php echo date('l, F j, Y'); ?>
                </div>
            </div>
            
            <?php if (isset($success)): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <?php if($page == 'dashboard'): ?>
                <!-- Statistics Cards -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon blue"><i class="fas fa-users"></i></div>
                        <div class="stat-info">
                            <h3><?php echo $total_users; ?></h3>
                            <p>Total Users</p>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon purple"><i class="fas fa-tools"></i></div>
                        <div class="stat-info">
                            <h3><?php echo $technicians; ?></h3>
                            <p>Technicians</p>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon green"><i class="fas fa-headset"></i></div>
                        <div class="stat-info">
                            <h3><?php echo $staff_count; ?></h3>
                            <p>Staff</p>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon orange"><i class="fas fa-user"></i></div>
                        <div class="stat-info">
                            <h3><?php echo $customers; ?></h3>
                            <p>Customers</p>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon red"><i class="fas fa-ticket-alt"></i></div>
                        <div class="stat-info">
                            <h3><?php echo $total_tickets; ?></h3>
                            <p>Total Tickets</p>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon orange"><i class="fas fa-clock"></i></div>
                        <div class="stat-info">
                            <h3><?php echo $open_tickets; ?></h3>
                            <p>Open Tickets</p>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon blue"><i class="fas fa-spinner"></i></div>
                        <div class="stat-info">
                            <h3><?php echo $in_progress; ?></h3>
                            <p>In Progress</p>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon green"><i class="fas fa-check-circle"></i></div>
                        <div class="stat-info">
                            <h3><?php echo $resolved_tickets; ?></h3>
                            <p>Resolved</p>
                        </div>
                    </div>
                </div>
                
                <!-- Recent Users -->
                <div class="table-container">
                    <div class="table-header">
                        <h3><i class="fas fa-users"></i> Recent Users</h3>
                        <button class="btn btn-primary" onclick="openModal('addUserModal')">
                            <i class="fas fa-plus"></i> Add User
                        </button>
                    </div>
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Username</th>
                                <th>Email</th>
                                <th>Role</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $recent_users = $pdo->query("SELECT * FROM users ORDER BY user_id DESC LIMIT 5");
                            while($user = $recent_users->fetch()):
                            ?>
                            <tr>
                                <td>#<?php echo $user['user_id']; ?></td>
                                <td><?php echo $user['first_name'] . ' ' . $user['last_name']; ?></td>
                                <td><?php echo $user['username']; ?></td>
                                <td><?php echo $user['email']; ?></td>
                                <td><span class="role-badge"><?php echo ucfirst($user['user_type']); ?></span></td>
                                <td><span class="status-badge status-<?php echo $user['status']; ?>"><?php echo ucfirst($user['status']); ?></span></td>
                                <td>
                                    <div class="action-icons">
                                        <i class="fas fa-edit" onclick="editUser(<?php echo $user['user_id']; ?>, '<?php echo $user['first_name']; ?>', '<?php echo $user['last_name']; ?>', '<?php echo $user['user_type']; ?>', '<?php echo $user['status']; ?>')"></i>
                                        <i class="fas fa-trash" onclick="deleteUser(<?php echo $user['user_id']; ?>)"></i>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Recent Tickets -->
                <div class="table-container">
                    <div class="table-header">
                        <h3><i class="fas fa-ticket-alt"></i> Recent Tickets</h3>
                        <a href="?page=tickets" class="btn btn-primary">View All</a>
                    </div>
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Title</th>
                                <th>Customer</th>
                                <th>Priority</th>
                                <th>Status</th>
                                <th>Assigned To</th>
                                <th>Created</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $recent_tickets = $pdo->query("SELECT t.*, 
                                c.first_name as cust_first, c.last_name as cust_last,
                                tech.first_name as tech_first, tech.last_name as tech_last 
                                FROM tickets t 
                                JOIN users c ON t.created_by = c.user_id 
                                LEFT JOIN users tech ON t.assigned_to = tech.user_id 
                                ORDER BY t.ticket_id DESC LIMIT 5");
                            while($ticket = $recent_tickets->fetch()):
                            ?>
                            <tr>
                                <td>#<?php echo $ticket['ticket_id']; ?></td>
                                <td><?php echo $ticket['title']; ?></td>
                                <td><?php echo $ticket['cust_first'] . ' ' . $ticket['cust_last']; ?></td>
                                <td><span class="priority-<?php echo $ticket['priority']; ?>"><?php echo ucfirst($ticket['priority']); ?></span></td>
                                <td><span class="status-badge status-<?php echo $ticket['status']; ?>"><?php echo str_replace('_', ' ', ucfirst($ticket['status'])); ?></span></td>
                                <td><?php echo $ticket['tech_first'] ? $ticket['tech_first'] . ' ' . $ticket['tech_last'] : 'Unassigned'; ?></td>
                                <td><?php echo $ticket['created_at']; ?></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                
            <?php elseif($page == 'users'): ?>
                <!-- Manage Users Page -->
                <div class="table-container">
                    <div class="table-header">
                        <h3><i class="fas fa-users"></i> All Users</h3>
                        <button class="btn btn-primary" onclick="openModal('addUserModal')">
                            <i class="fas fa-plus"></i> Add New User
                        </button>
                    </div>
                    
                    <div class="filter-section">
                        <select id="filterRole" onchange="filterUsers()">
                            <option value="">All Roles</option>
                            <option value="admin">Admin</option>
                            <option value="technician">Technician</option>
                            <option value="staff">Staff</option>
                            <option value="customer">Customer</option>
                        </select>
                        <select id="filterStatus" onchange="filterUsers()">
                            <option value="">All Status</option>
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                        <input type="text" id="searchUser" placeholder="Search users..." onkeyup="searchUsers()">
                    </div>
                    
                    <table id="usersTable">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Username</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>Role</th>
                                <th>Status</th>
                                <th>Registered</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $all_users = $pdo->query("SELECT * FROM users ORDER BY user_id DESC");
                            while($user = $all_users->fetch()):
                            ?>
                            <tr>
                                <td>#<?php echo $user['user_id']; ?></td>
                                <td><?php echo $user['first_name'] . ' ' . $user['last_name']; ?></td>
                                <td><?php echo $user['username']; ?></td>
                                <td><?php echo $user['email']; ?></td>
                                <td><?php echo $user['phone']; ?></td>
                                <td><span class="role-badge"><?php echo ucfirst($user['user_type']); ?></span></td>
                                <td><span class="status-badge status-<?php echo $user['status']; ?>"><?php echo ucfirst($user['status']); ?></span></td>
                                <td><?php echo $user['created_at']; ?></td>
                                <td>
                                    <div class="action-icons">
                                        <i class="fas fa-edit" onclick="editUser(<?php echo $user['user_id']; ?>, '<?php echo $user['first_name']; ?>', '<?php echo $user['last_name']; ?>', '<?php echo $user['user_type']; ?>', '<?php echo $user['status']; ?>')"></i>
                                        <i class="fas fa-ban" onclick="suspendUser(<?php echo $user['user_id']; ?>)"></i>
                                        <i class="fas fa-trash" onclick="deleteUser(<?php echo $user['user_id']; ?>)"></i>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                
            <?php elseif($page == 'tickets'): ?>
                <!-- All Tickets Page -->
                <div class="table-container">
                    <div class="table-header">
                        <h3><i class="fas fa-ticket-alt"></i> All Tickets</h3>
                    </div>
                    
                    <div class="filter-section">
                        <select id="filterStatus" onchange="filterTickets()">
                            <option value="">All Status</option>
                            <option value="open">Open</option>
                            <option value="in_progress">In Progress</option>
                            <option value="resolved">Resolved</option>
                            <option value="closed">Closed</option>
                        </select>
                        <select id="filterPriority" onchange="filterTickets()">
                            <option value="">All Priority</option>
                            <option value="low">Low</option>
                            <option value="medium">Medium</option>
                            <option value="high">High</option>
                            <option value="critical">Critical</option>
                        </select>
                    </div>
                    
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Title</th>
                                <th>Customer</th>
                                <th>Category</th>
                                <th>Priority</th>
                                <th>Status</th>
                                <th>Assigned To</th>
                                <th>Created</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $all_tickets = $pdo->query("SELECT t.*, 
                                c.first_name as cust_first, c.last_name as cust_last,
                                tech.first_name as tech_first, tech.last_name as tech_last 
                                FROM tickets t 
                                JOIN users c ON t.created_by = c.user_id 
                                LEFT JOIN users tech ON t.assigned_to = tech.user_id 
                                ORDER BY t.ticket_id DESC");
                            while($ticket = $all_tickets->fetch()):
                            ?>
                            <tr>
                                <td>#<?php echo $ticket['ticket_id']; ?></td>
                                <td><?php echo $ticket['title']; ?></td>
                                <td><?php echo $ticket['cust_first'] . ' ' . $ticket['cust_last']; ?></td>
                                <td><?php echo $ticket['category']; ?></td>
                                <td><span class="priority-<?php echo $ticket['priority']; ?>"><?php echo ucfirst($ticket['priority']); ?></span></td>
                                <td><span class="status-badge status-<?php echo $ticket['status']; ?>"><?php echo str_replace('_', ' ', ucfirst($ticket['status'])); ?></span></td>
                                <td><?php echo $ticket['tech_first'] ? $ticket['tech_first'] . ' ' . $ticket['tech_last'] : 'Unassigned'; ?></td>
                                <td><?php echo $ticket['created_at']; ?></td>
                                <td>
                                    <div class="action-icons">
                                        <i class="fas fa-eye" onclick="viewTicket(<?php echo $ticket['ticket_id']; ?>)"></i>
                                        <i class="fas fa-user-plus" onclick="assignTicket(<?php echo $ticket['ticket_id']; ?>)"></i>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                
            <?php elseif($page == 'technicians'): ?>
                <!-- Technicians Page -->
                <div class="table-container">
                    <div class="table-header">
                        <h3><i class="fas fa-tools"></i> Technicians Performance</h3>
                    </div>
                    
                    <table>
                        <thead>
                            <tr>
                                <th>Technician</th>
                                <th>Assigned Tickets</th>
                                <th>In Progress</th>
                                <th>Resolved</th>
                                <th>Performance</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $techs = $pdo->query("SELECT u.*,
                                (SELECT COUNT(*) FROM tickets WHERE assigned_to = u.user_id) as total_assigned,
                                (SELECT COUNT(*) FROM tickets WHERE assigned_to = u.user_id AND status = 'in_progress') as in_progress,
                                (SELECT COUNT(*) FROM tickets WHERE assigned_to = u.user_id AND status = 'resolved') as resolved
                                FROM users u WHERE u.user_type = 'technician'");
                            while($tech = $techs->fetch()):
                                $performance = $tech['total_assigned'] > 0 ? round(($tech['resolved'] / $tech['total_assigned']) * 100) : 0;
                            ?>
                            <tr>
                                <td><?php echo $tech['first_name'] . ' ' . $tech['last_name']; ?></td>
                                <td><?php echo $tech['total_assigned']; ?></td>
                                <td><?php echo $tech['in_progress']; ?></td>
                                <td><?php echo $tech['resolved']; ?></td>
                                <td>
                                    <div style="background: #eee; border-radius: 10px; height: 20px; width: 100%;">
                                        <div style="background: <?php echo $performance > 70 ? '#48bb78' : ($performance > 40 ? '#f6ad55' : '#f56565'); ?>; width: <?php echo $performance; ?>%; height: 20px; border-radius: 10px;"></div>
                                    </div>
                                    <small><?php echo $performance; ?>% Resolution Rate</small>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Add User Modal -->
    <div id="addUserModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-user-plus"></i> Add New User</h3>
                <span class="close-modal" onclick="closeModal('addUserModal')">&times;</span>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="add_user">
                <div class="form-group">
                    <label>First Name</label>
                    <input type="text" name="first_name" required>
                </div>
                <div class="form-group">
                    <label>Last Name</label>
                    <input type="text" name="last_name" required>
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" required>
                </div>
                <div class="form-group">
                    <label>Username</label>
                    <input type="text" name="username" required>
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" required>
                </div>
                <div class="form-group">
                    <label>Phone</label>
                    <input type="text" name="phone">
                </div>
                <div class="form-group">
                    <label>Address</label>
                    <textarea name="address" rows="2"></textarea>
                </div>
                <div class="form-group">
                    <label>User Type</label>
                    <select name="user_type" required>
                        <option value="admin">Admin</option>
                        <option value="technician">Technician</option>
                        <option value="staff">Staff</option>
                        <option value="customer">Customer</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary" style="width: 100%;">Add User</button>
            </form>
        </div>
    </div>
    
    <!-- Edit User Modal -->
    <div id="editUserModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-edit"></i> Edit User</h3>
                <span class="close-modal" onclick="closeModal('editUserModal')">&times;</span>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="update_user">
                <input type="hidden" name="user_id" id="edit_user_id">
                <div class="form-group">
                    <label>Name</label>
                    <input type="text" id="edit_name" readonly class="readonly-field">
                </div>
                <div class="form-group">
                    <label>User Type</label>
                    <select name="user_type" id="edit_user_type" required>
                        <option value="admin">Admin</option>
                        <option value="technician">Technician</option>
                        <option value="staff">Staff</option>
                        <option value="customer">Customer</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Status</label>
                    <select name="status" id="edit_status" required>
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary" style="width: 100%;">Update User</button>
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
        
        function editUser(id, firstName, lastName, type, status) {
            document.getElementById('edit_user_id').value = id;
            document.getElementById('edit_name').value = firstName + ' ' + lastName;
            document.getElementById('edit_user_type').value = type;
            document.getElementById('edit_status').value = status;
            openModal('editUserModal');
        }
        
        function deleteUser(id) {
            if(confirm('Are you sure you want to delete this user?')) {
                var form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = '<input type="hidden" name="action" value="delete_user"><input type="hidden" name="user_id" value="' + id + '">';
                document.body.appendChild(form);
                form.submit();
            }
        }
        
        function suspendUser(id) {
            if(confirm('Suspend this user?')) {
                var form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = '<input type="hidden" name="action" value="update_user"><input type="hidden" name="user_id" value="' + id + '"><input type="hidden" name="status" value="inactive"><input type="hidden" name="user_type" value="' + document.getElementById('edit_user_type').value + '">';
                document.body.appendChild(form);
                form.submit();
            }
        }
        
        function viewTicket(id) {
            window.location.href = 'view_ticket.php?id=' + id;
        }
        
        function assignTicket(id) {
            window.location.href = 'assign_ticket.php?id=' + id;
        }
        
        function filterUsers() {
            var role = document.getElementById('filterRole').value;
            var status = document.getElementById('filterStatus').value;
            window.location.href = '?page=users&role=' + role + '&status=' + status;
        }
        
        function searchUsers() {
            var input = document.getElementById('searchUser');
            var filter = input.value.toUpperCase();
            var table = document.getElementById('usersTable');
            var tr = table.getElementsByTagName('tr');
            
            for (var i = 1; i < tr.length; i++) {
                var td = tr[i].getElementsByTagName('td');
                var found = false;
                for (var j = 0; j < td.length; j++) {
                    if (td[j]) {
                        var txtValue = td[j].textContent || td[j].innerText;
                        if (txtValue.toUpperCase().indexOf(filter) > -1) {
                            found = true;
                            break;
                        }
                    }
                }
                tr[i].style.display = found ? '' : 'none';
            }
        }
        
        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.classList.remove('active');
            }
        }
    </script>
</body>
</html>