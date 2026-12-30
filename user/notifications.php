<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

$conn = mysqli_connect("localhost", "root", "", "complaint_management");
if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}

$user_id = (int)$_SESSION["user_id"];

// Create the notifications table if it does not exist yet.
$table_sql = "CREATE TABLE IF NOT EXISTS user_notifications (
    notification_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    complaint_id INT NOT NULL,
    message VARCHAR(255) NOT NULL,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX (user_id),
    INDEX (complaint_id)
)";
if (!mysqli_query($conn, $table_sql)) {
    die("Notifications table setup failed: " . mysqli_error($conn));
}

// Mark a notification as read only for the logged-in user.
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["mark_read"])) {
    $notification_id = (int)($_POST["notification_id"] ?? 0);
    if ($notification_id > 0) {
        $read_sql = "UPDATE user_notifications SET is_read = 1
                     WHERE notification_id = ? AND user_id = ?";
        $read_stmt = mysqli_prepare($conn, $read_sql);
        if ($read_stmt) {
            mysqli_stmt_bind_param($read_stmt, "ii", $notification_id, $user_id);
            mysqli_stmt_execute($read_stmt);
            mysqli_stmt_close($read_stmt);
        }
    }
    header("Location: notifications.php");
    exit();
}

$list_sql = "SELECT notification_id, complaint_id, message, is_read, created_at
             FROM user_notifications
             WHERE user_id = ?
             ORDER BY created_at DESC, notification_id DESC";
$list_stmt = mysqli_prepare($conn, $list_sql);
if (!$list_stmt) {
    die("Could not load notifications: " . mysqli_error($conn));
}
mysqli_stmt_bind_param($list_stmt, "i", $user_id);
mysqli_stmt_execute($list_stmt);
$list_result = mysqli_stmt_get_result($list_stmt);
$notifications = [];
while ($notification = mysqli_fetch_assoc($list_result)) {
    $notifications[] = $notification;
}
mysqli_stmt_close($list_stmt);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications - Complaint Management System</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; font-family: Arial, sans-serif; background: #f4f6f9; color: #1f2937; }
        header { background: #172b5f; color: white; padding: 22px max(20px, calc((100% - 1000px)/2)); }
        header h1 { margin: 0 0 8px; font-size: 25px; }
        header a { color: white; }
        main { max-width: 1000px; margin: 28px auto; padding: 0 18px; }
        .notice { background: white; border-radius: 12px; padding: 18px; margin-bottom: 14px; box-shadow: 0 3px 12px rgba(0,0,0,.06); border-left: 5px solid #0d6efd; }
        .notice.read { border-left-color: #cbd5e1; opacity: .85; }
        .notice p { margin: 0 0 10px; line-height: 1.5; }
        .meta { color: #64748b; font-size: 13px; margin-bottom: 12px; }
        button { background: #0d6efd; color: white; border: 0; border-radius: 6px; padding: 9px 13px; cursor: pointer; }
        .empty { background: white; border-radius: 12px; padding: 24px; text-align: center; }
    </style>
</head>
<body>
<header>
    <h1>🔔 Notifications</h1>
    <a href="dashboard.php">← Back to User Dashboard</a>
</header>
<main>
    <?php if (count($notifications) === 0): ?>
        <div class="empty">No notifications yet. You will see an update here when an administrator changes a complaint status.</div>
    <?php else: ?>
        <?php foreach ($notifications as $notification): ?>
            <article class="notice <?php echo ((int)$notification['is_read'] === 1) ? 'read' : ''; ?>">
                <p><?php echo htmlspecialchars($notification['message']); ?></p>
                <div class="meta">
                    Complaint #<?php echo (int)$notification['complaint_id']; ?> ·
                    <?php echo htmlspecialchars(date('d M Y, h:i A', strtotime($notification['created_at']))); ?> ·
                    <?php echo ((int)$notification['is_read'] === 1) ? 'Read' : 'Unread'; ?>
                </div>
                <?php if ((int)$notification['is_read'] === 0): ?>
                    <form method="post" action="">
                        <input type="hidden" name="notification_id" value="<?php echo (int)$notification['notification_id']; ?>">
                        <button type="submit" name="mark_read" value="1">Mark as Read</button>
                    </form>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    <?php endif; ?>
</main>
</body>
</html>
