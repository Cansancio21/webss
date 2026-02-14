<?php
require_once 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'customer') {
    header("Location: index.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = $_POST['title'];
    $description = $_POST['description'];
    $category = $_POST['category'];
    $priority = $_POST['priority'];
    $created_by = $_SESSION['user_id'];
    $created_at = date('Y-m-d');
    
    $stmt = $pdo->prepare("INSERT INTO tickets (title, description, category, priority, status, created_by, created_at, updated_at) VALUES (?, ?, ?, ?, 'open', ?, ?, ?)");
    
    if ($stmt->execute([$title, $description, $category, $priority, $created_by, $created_at, $created_at])) {
        header("Location: customerDashboard.php?page=my-tickets&success=ticket_created");
    } else {
        header("Location: customerDashboard.php?page=new-ticket&error=failed");
    }
}
?>