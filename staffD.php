<?php
require_once 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'staff') {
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
                $created_by = $_POST['customer_id'];
                $assigned_to = !empty($_POST['assigned_to']) ? $_POST['assigned_to'] : null;
                $created_at = date('Y-m-d');
                
                $stmt = $pdo->prepare("INSERT INTO tickets (title, description, category, priority, status, created_by, assigned_to, created_at, updated_at) VALUES (?, ?, ?, ?, 'open', ?, ?, ?, ?)");
                $stmt->execute([$title, $description, $category, $priority, $created_by, $assigned_to, $created_at, $created_at]);
                
                $success = "Ticket created successfully!";
                break;
                
            case 'assign_ticket':
                $ticket_id = $_POST['ticket_id'];
                $technician_id = $_POST['technician_id'];
                $updated_at = date('Y-m-d');
                
                $stmt = $pdo->prepare("UPDATE tickets SET assigned_to = ?, status = 'in_progress', updated_at = ? WHERE ticket_id = ?");
                $stmt->execute([$technician_id, $updated_at, $ticket_id]);
                
                $success = "Ticket assigned successfully!";
                break;
                
            case 'update_ticket':
                $ticket_id = $_POST['ticket_id'];
                $status = $_POST['status'];
                $priority = $_POST['priority'];
                $updated_at = date('Y-m-d');
                
                $stmt = $pdo->prepare("UPDATE tickets SET status = ?, priority = ?, updated_at = ? WHERE ticket_id = ?");
                $stmt->execute([$status, $priority, $updated_at, $ticket_id]);
                
                $success = "Ticket updated successfully!";
                break;
        }
    }
}

// Get statistics
$total_tickets = $pdo->query("SELECT COUNT(*) FROM tickets")->fetchColumn();
$open_tickets = $pdo->query("SELECT COUNT(*) FROM tickets WHERE status = 'open'")->fetchColumn();
$in_progress = $pdo->query("SELECT COUNT(*) FROM tickets WHERE status = 'in_progress'")->fetchColumn();
$total_customers = $pdo->query("SELECT COUNT(*) FROM users WHERE user_type = 'customer'")->fetchColumn();
$unassigned = $pdo->query("SELECT COUNT(*) FROM tickets WHERE assigned_to IS NULL")->fetchColumn();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Dashboard - <?php echo $first_name; ?> | ISP Ticketing System</title>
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
            background: linear-gradient(180deg, #b45309 0%, #92400e 100%);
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
            background: #fbbf24;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            font-weight: bold;
            color: #92400e;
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
            background: rgba(251, 191, 36, 0.15);
            color: white;
            border-left-color: #fbbf24;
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
            color: #b45309;
        }
        
        .page-header h2 i {
            color: #fbbf24;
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
            color: #b45309;
            margin-bottom: 5px;
        }
        
        .stat-card p {
            color: #666;
        }
        
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .action-card {
            background: white;
            border-radius: 10px;
            padding: 25px;
            text-align: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .action-card:hover {
            transform: translateY(-5px);
            background: #b45309;
            color: white;
        }
        
        .action-card:hover i,
        .action-card:hover h4,
        .action-card:hover p {
            color: white;
        }
        
        .action-card i {
            font-size: 40px;
            color: #b45309;
            margin-bottom: 15px;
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
            color: #b45309;
        }
        
        .table-header h3 i {
            color: #fbbf24;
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
        
        .btn-primary { background: #b45309; color: white; }
        .btn-primary:hover { background: #92400e; }
        .btn-success { background: #48bb78; color: white; }
        .btn-warning { background: #fbbf24; color: #92400e; }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th {
            text-align: left;
            padding: 12px;
            background: #f8f9fa;
            color: #b45309;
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
        
        .action-icons i:hover { color: #b45309; }
        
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
        
        .modal-header h3 { color: #b45309; }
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
    </style>
</head>
<body>
    <div class="container">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="sidebar-header">
                <h3>ISP Ticketing</h3>
                <p>Staff Panel</p>
            </div>
            
            <div class="user-info">
                <div class="user-avatar">
                    <?php echo substr($first_name, 0, 1); ?>
                </div>
                <div class="user-details">
                    <h4><?php echo $first_name; ?> <?php echo $_SESSION['last_name']; ?></h4>
                    <p><i class="fas fa-headset"></i> Support Staff</p>
                </div>
            </div>
            
            <div class="sidebar-menu">
                <a href="?page=dashboard" class="menu-item <?php echo $page == 'dashboard' ? 'active' : ''; ?>">
                    <i class="fas fa-tachometer-alt"></i> Dashboard
                </a>
                <a href="?page=new-ticket" class="menu-item <?php echo $page == 'new-ticket' ? 'active' : ''; ?>">
                    <i class="fas fa-plus-circle"></i> Create Ticket
                </a>
                <a href="?page=manage-tickets" class="menu-item <?php echo $page == 'manage-tickets' ? 'active' : ''; ?>">
                    <i class="fas fa-tasks"></i> Manage Tickets
                </a>
                <a href="?page=customers" class="menu-item <?php echo $page == 'customers' ? 'active' : ''; ?>">
                    <i class="fas fa-users"></i> Customers
                </a>
                <a href="?page=unassigned" class="menu-item <?php echo $page == 'unassigned' ? 'active' : ''; ?>">
                    <i class="fas fa-clock"></i> Unassigned (<?php echo $unassigned; ?>)
                </a>
            </div>
            
            <a href="logout.php" class="logout-btn">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </div>
        
        <!-- Main Content -->
        <div class="main-content">
            <div class="page-header">
                <h2><i class="fas fa-headset"></i> Staff Dashboard - <?php echo $first_name; ?></h2>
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
                        <h3><?php echo $open_tickets; ?></h3>
                        <p>Open Tickets</p>
                    </div>
                    <div class="stat-card">
                        <h3><?php echo $in_progress; ?></h3>
                        <p>In Progress</p>
                    </div>
                    <div class="stat-card">
                        <h3><?php echo $total_customers; ?></h3>
                        <p>Customers</p>
                    </div>
                </div>
                
                <!-- Quick Actions -->
                <div class="quick-actions">
                    <div class="action-card" onclick="window.location.href='?page=new-ticket'">
                        <i class="fas fa-plus-circle"></i>
                        <h4>Create Ticket</h4>
                        <p>Open new support ticket</p>
                    </div>
                    <div class="action-card" onclick="window.location.href='?page=manage-tickets'">
                        <i class="fas fa-tasks"></i>
                        <h4>Manage Tickets</h4>
                        <p>View and update tickets</p>
                    </div>
                    <div class="action-card" onclick="window.location.href='?page=customers'">
                        <i class="fas fa-users"></i>
                        <h4>Customers</h4>
                        <p>Manage customer accounts</p>
                    </div>
                    <div class="action-card" onclick="window.location.href='?page=unassigned'">
                        <i class="fas fa-clock"></i>
                        <h4>Unassigned</h4>
                        <p><?php echo $unassigned; ?> tickets need assignment</p>
                    </div>
                </div>
                
                <!-- Recent Tickets -->
                <div class="table-container">
                    <div class="table-header">
                        <h3><i class="fas fa-ticket-alt"></i> Recent Tickets</h3>
                        <a href="?page=manage-tickets" class="btn btn-primary">View All</a>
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
                            $recent = $pdo->query("SELECT t.*, 
                                c.first_name as cust_first, c.last_name as cust_last,
                                tech.first_name as tech_first, tech.last_name as tech_last 
                                FROM tickets t 
                                JOIN users c ON t.created_by = c.user_id 
                                LEFT JOIN users tech ON t.assigned_to = tech.user_id 
                                ORDER BY t.ticket_id DESC LIMIT 5");
                            while($ticket = $recent->fetch()):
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
                
            <?php elseif($page == 'new-ticket'): ?>
                <!-- Create Ticket Form -->
                <div class="table-container">
                    <div class="table-header">
                        <h3><i class="fas fa-plus-circle"></i> Create New Ticket</h3>
                    </div>
                    
                    <form method="POST">
                        <input type="hidden" name="action" value="create_ticket">
                        
                        <div class="form-group">
                            <label>Select Customer</label>
                            <select name="customer_id" required>
                                <option value="">-- Choose Customer --</option>
                                <?php
                                $customers = $pdo->query("SELECT user_id, first_name, last_name, email FROM users WHERE user_type = 'customer' AND status = 'active' ORDER BY first_name");
                                while($cust = $customers->fetch()):
                                ?>
                                <option value="<?php echo $cust['user_id']; ?>">
                                    <?php echo $cust['first_name'] . ' ' . $cust['last_name'] . ' - ' . $cust['email']; ?>
                                </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>Title</label>
                            <input type="text" name="title" required placeholder="Brief description of the issue">
                        </div>
                        
                        <div class="form-group">
                            <label>Description</label>
                            <textarea name="description" rows="5" required placeholder="Detailed description..."></textarea>
                        </div>
                        
                        <div style="display: flex; gap: 15px;">
                            <div class="form-group" style="flex: 1;">
                                <label>Category</label>
                                <select name="category" required>
                                    <option value="Technical">Technical</option>
                                    <option value="Billing">Billing</option>
                                    <option value="Account">Account</option>
                                    <option value="Service">Service</option>
                                    <option value="Other">Other</option>
                                </select>
                            </div>
                            
                            <div class="form-group" style="flex: 1;">
                                <label>Priority</label>
                                <select name="priority" required>
                                    <option value="low">Low</option>
                                    <option value="medium" selected>Medium</option>
                                    <option value="high">High</option>
                                    <option value="critical">Critical</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label>Assign to Technician (Optional)</label>
                            <select name="assigned_to">
                                <option value="">-- Leave Unassigned --</option>
                                <?php
                                $techs = $pdo->query("SELECT user_id, first_name, last_name FROM users WHERE user_type = 'technician' AND status = 'active'");
                                while($tech = $techs->fetch()):
                                ?>
                                <option value="<?php echo $tech['user_id']; ?>">
                                    <?php echo $tech['first_name'] . ' ' . $tech['last_name']; ?>
                                </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        
                        <button type="submit" class="btn btn-primary" style="width: 100%; padding: 12px;">
                            <i class="fas fa-paper-plane"></i> Create Ticket
                        </button>
                    </form>
                </div>
                
            <?php elseif($page == 'manage-tickets'): ?>
                <!-- Manage All Tickets -->
                <div class="table-container">
                    <div class="table-header">
                        <h3><i class="fas fa-tasks"></i> All Tickets</h3>
                    </div>
                    
                    <div style="margin-bottom: 20px; display: flex; gap: 10px;">
                        <select id="filterStatus" onchange="filterTickets()" style="padding: 8px;">
                            <option value="">All Status</option>
                            <option value="open">Open</option>
                            <option value="in_progress">In Progress</option>
                            <option value="resolved">Resolved</option>
                        </select>
                        <select id="filterPriority" onchange="filterTickets()" style="padding: 8px;">
                            <option value="">All Priority</option>
                            <option value="low">Low</option>
                            <option value="medium">Medium</option>
                            <option value="high">High</option>
                        </select>
                    </div>
                    
                    <table id="ticketsTable">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Title</th>
                                <th>Customer</th>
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
                                <td><span class="priority-<?php echo $ticket['priority']; ?>"><?php echo ucfirst($ticket['priority']); ?></span></td>
                                <td><span class="status-badge status-<?php echo $ticket['status']; ?>"><?php echo str_replace('_', ' ', ucfirst($ticket['status'])); ?></span></td>
                                <td><?php echo $ticket['tech_first'] ? $ticket['tech_first'] . ' ' . $ticket['tech_last'] : 'Unassigned'; ?></td>
                                <td><?php echo $ticket['created_at']; ?></td>
                                <td>
                                    <div class="action-icons">
                                        <i class="fas fa-eye" onclick="viewTicket(<?php echo $ticket['ticket_id']; ?>)"></i>
                                        <?php if(!$ticket['assigned_to']): ?>
                                        <i class="fas fa-user-plus" onclick="assignTicket(<?php echo $ticket['ticket_id']; ?>)"></i>
                                        <?php endif; ?>
                                        <i class="fas fa-edit" onclick="editTicket(<?php echo $ticket['ticket_id']; ?>, '<?php echo $ticket['status']; ?>', '<?php echo $ticket['priority']; ?>')"></i>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                
            <?php elseif($page == 'customers'): ?>
                <!-- Customer Management -->
                <div class="table-container">
                    <div class="table-header">
                        <h3><i class="fas fa-users"></i> Customer List</h3>
                        <button class="btn btn-primary" onclick="window.location.href='register.php?type=customer'">
                            <i class="fas fa-plus"></i> Add Customer
                        </button>
                    </div>
                    
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>Tickets</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $customers = $pdo->query("SELECT u.*, 
                                (SELECT COUNT(*) FROM tickets WHERE created_by = u.user_id) as ticket_count 
                                FROM users u 
                                WHERE u.user_type = 'customer' 
                                ORDER BY u.user_id DESC");
                            while($customer = $customers->fetch()):
                            ?>
                            <tr>
                                <td>#<?php echo $customer['user_id']; ?></td>
                                <td><?php echo $customer['first_name'] . ' ' . $customer['last_name']; ?></td>
                                <td><?php echo $customer['email']; ?></td>
                                <td><?php echo $customer['phone']; ?></td>
                                <td><?php echo $customer['ticket_count']; ?></td>
                                <td><span class="status-badge status-<?php echo $customer['status']; ?>"><?php echo ucfirst($customer['status']); ?></span></td>
                                <td>
                                    <div class="action-icons">
                                        <i class="fas fa-eye" onclick="viewCustomer(<?php echo $customer['user_id']; ?>)"></i>
                                        <i class="fas fa-ticket-alt" onclick="createTicketFor(<?php echo $customer['user_id']; ?>)"></i>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                
            <?php elseif($page == 'unassigned'): ?>
                <!-- Unassigned Tickets -->
                <div class="table-container">
                    <div class="table-header">
                        <h3><i class="fas fa-clock"></i> Unassigned Tickets</h3>
                    </div>
                    
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Title</th>
                                <th>Customer</th>
                                <th>Priority</th>
                                <th>Category</th>
                                <th>Created</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $unassigned_tickets = $pdo->query("SELECT t.*, u.first_name, u.last_name 
                                FROM tickets t 
                                JOIN users u ON t.created_by = u.user_id 
                                WHERE t.assigned_to IS NULL 
                                ORDER BY t.priority DESC, t.ticket_id ASC");
                            while($ticket = $unassigned_tickets->fetch()):
                            ?>
                            <tr>
                                <td>#<?php echo $ticket['ticket_id']; ?></td>
                                <td><?php echo $ticket['title']; ?></td>
                                <td><?php echo $ticket['first_name'] . ' ' . $ticket['last_name']; ?></td>
                                <td><span class="priority-<?php echo $ticket['priority']; ?>"><?php echo ucfirst($ticket['priority']); ?></span></td>
                                <td><?php echo $ticket['category']; ?></td>
                                <td><?php echo $ticket['created_at']; ?></td>
                                <td>
                                    <button class="btn btn-success btn-sm" onclick="assignTicket(<?php echo $ticket['ticket_id']; ?>)">
                                        Assign
                                    </button>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Assign Ticket Modal -->
    <div id="assignModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-user-plus"></i> Assign Ticket</h3>
                <span class="close-modal" onclick="closeModal('assignModal')">&times;</span>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="assign_ticket">
                <input type="hidden" name="ticket_id" id="assign_ticket_id">
                
                <div class="form-group">
                    <label>Select Technician</label>
                    <select name="technician_id" required>
                        <option value="">-- Choose Technician --</option>
                        <?php
                        $techs = $pdo->query("SELECT user_id, first_name, last_name FROM users WHERE user_type = 'technician' AND status = 'active'");
                        while($tech = $techs->fetch()):
                        ?>
                        <option value="<?php echo $tech['user_id']; ?>">
                            <?php echo $tech['first_name'] . ' ' . $tech['last_name']; ?>
                        </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                
                <button type="submit" class="btn btn-primary" style="width: 100%;">Assign Ticket</button>
            </form>
        </div>
    </div>
    
    <!-- Edit Ticket Modal -->
    <div id="editTicketModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-edit"></i> Edit Ticket</h3>
                <span class="close-modal" onclick="closeModal('editTicketModal')">&times;</span>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="update_ticket">
                <input type="hidden" name="ticket_id" id="edit_ticket_id">
                
                <div class="form-group">
                    <label>Status</label>
                    <select name="status" id="edit_status" required>
                        <option value="open">Open</option>
                        <option value="in_progress">In Progress</option>
                        <option value="resolved">Resolved</option>
                        <option value="closed">Closed</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Priority</label>
                    <select name="priority" id="edit_priority" required>
                        <option value="low">Low</option>
                        <option value="medium">Medium</option>
                        <option value="high">High</option>
                        <option value="critical">Critical</option>
                    </select>
                </div>
                
                <button type="submit" class="btn btn-primary" style="width: 100%;">Update Ticket</button>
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
        
        function assignTicket(id) {
            document.getElementById('assign_ticket_id').value = id;
            openModal('assignModal');
        }
        
        function editTicket(id, status, priority) {
            document.getElementById('edit_ticket_id').value = id;
            document.getElementById('edit_status').value = status;
            document.getElementById('edit_priority').value = priority;
            openModal('editTicketModal');
        }
        
        function viewCustomer(id) {
            window.location.href = 'view_customer.php?id=' + id;
        }
        
        function createTicketFor(id) {
            window.location.href = '?page=new-ticket&customer_id=' + id;
        }
        
        function filterTickets() {
            var status = document.getElementById('filterStatus').value;
            var priority = document.getElementById('filterPriority').value;
            window.location.href = '?page=manage-tickets&status=' + status + '&priority=' + priority;
        }
        
        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.classList.remove('active');
            }
        }
    </script>
</body>
</html>