<?php
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $ticket_id = $_POST['ticket_id'];
    $user_id = $_SESSION['user_id'];
    $comment = $_POST['comment'];
    $created_at = date('Y-m-d H:i:s');
    
    $stmt = $pdo->prepare("INSERT INTO comments (ticket_id, user_id, comment, created_at) VALUES (?, ?, ?, ?)");
    
    if ($stmt->execute([$ticket_id, $user_id, $comment, $created_at])) {
        header("Location: view_ticket.php?id=" . $ticket_id . "&success=comment_added");
    } else {
        header("Location: view_ticket.php?id=" . $ticket_id . "&error=comment_failed");
    }
}
?>