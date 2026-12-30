
<?php
session_start();

// Check user login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Database connection
require_once __DIR__ . '/../db.php';

$user_id = (int) $_SESSION['user_id'];
$user_name = $_SESSION['full_name'] ?? 'User';

// Initialize unread notification count
$unread_count = 0;

// Get unread notification count from the correct table
$query = "SELECT COUNT(*) AS unread_count
          FROM user_notifications
          WHERE user_id = ?
          AND is_read = 0";

$stmt = mysqli_prepare($conn, $query);

if ($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $user_id);

    if (mysqli_stmt_execute($stmt)) {
        $result = mysqli_stmt_get_result($stmt);

        if ($result) {
            $row = mysqli_fetch_assoc($result);
            $unread_count = (int) ($row['unread_count'] ?? 0);
        }
    }

    mysqli_stmt_close($stmt);
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>User Dashboard - Complaint Management System</title>

    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: Arial, sans-serif;
        }

        body {
            background-color: #f4f6f9;
            min-height: 100vh;
        }

        .navbar {
            background-color: #1f3c88;
            color: white;
            padding: 18px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            font-size: 22px;
            font-weight: bold;
        }

        .logout {
            color: white;
            text-decoration: none;
            background-color: #e74c3c;
            padding: 10px 18px;
            border-radius: 6px;
            transition: 0.3s;
        }

        .logout:hover {
            background-color: #c0392b;
        }

        .container {
            width: 90%;
            max-width: 1100px;
            margin: 40px auto;
        }

        .welcome {
            background-color: white;
            padding: 30px;
            border-radius: 12px;
            margin-bottom: 30px;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.08);
        }

        .welcome h1 {
            color: #1f3c88;
            margin-bottom: 10px;
        }

        .welcome p {
            color: #666;
            font-size: 16px;
        }

        .options {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 25px;
        }

        .card {
            background-color: white;
            padding: 30px;
            border-radius: 12px;
            text-align: center;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.08);
            transition: 0.3s;
        }

        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 6px 15px rgba(0, 0, 0, 0.15);
        }

        .card h3 {
            color: #1f3c88;
            margin-bottom: 12px;
            font-size: 20px;
        }

        .card p {
            color: #777;
            margin-bottom: 20px;
            line-height: 1.5;
        }

        .button {
            display: inline-block;
            background-color: #1f3c88;
            color: white;
            padding: 10px 20px;
            border-radius: 6px;
            text-decoration: none;
            transition: 0.3s;
        }

        .button:hover {
            background-color: #162d68;
        }

        /* Notifications button */
        .notification-button {
            background-color: #e67e22;
        }

        .notification-button:hover {
            background-color: #ca6f1e;
        }

        /* Unread notification count badge */
        .notification-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 25px;
            height: 25px;
            padding: 3px 7px;
            margin-left: 6px;
            border-radius: 50px;
            background-color: #dc2626;
            color: white;
            font-size: 13px;
            font-weight: bold;
            vertical-align: middle;
        }

        @media (max-width: 800px) {
            .navbar {
                padding: 15px 20px;
                gap: 12px;
            }

            .logo {
                font-size: 17px;
            }

            .container {
                width: 95%;
            }

            .options {
                grid-template-columns: 1fr;
            }

            .welcome {
                padding: 22px;
            }

            .card {
                padding: 25px;
            }
        }
    </style>
</head>

<body>

    <div class="navbar">
        <div class="logo">
            Complaint Management System
        </div>

        <a href="logout.php" class="logout">Logout</a>
    </div>

    <div class="container">

        <div class="welcome">
            <h1>
                Welcome,
                <?php
                echo htmlspecialchars(
                    $user_name,
                    ENT_QUOTES,
                    'UTF-8'
                );
                ?>!
            </h1>

            <p>
                Manage your complaints easily from your dashboard.
            </p>
        </div>

        <div class="options">

            <!-- Register Complaint -->
            <div class="card">
                <h3>📝 Register Complaint</h3>

                <p>
                    Submit a new complaint to the concerned department.
                </p>

                <a href="register_complaint.php" class="button">
                    Register Complaint
                </a>
            </div>

            <!-- My Complaints -->
            <div class="card">
                <h3>📋 My Complaints</h3>

                <p>
                    View all complaints submitted by you along with their status and admin remarks.
                </p>

                <a href="my_complaints.php" class="button">
                    View Complaints
                </a>
            </div>

            <!-- Complaint Status -->
            <div class="card">
                <h3>📊 Complaint Status</h3>

                <p>
                    Check the current status of your registered complaints.
                </p>

                <a href="complaint_status.php" class="button">
                    Check Status
                </a>
            </div>

            <!-- Notifications -->
            <div class="card">
                <h3>
                    🔔 Notifications

                    <span class="notification-badge">
                        <?php echo $unread_count; ?>
                    </span>
                </h3>

                <p>
                    View updates when the admin changes your complaint status.
                </p>

                <a href="notifications.php"
                   class="button notification-button">
                    View Notifications
                </a>
            </div>

            <!-- Give Feedback -->
            <div class="card">
                <h3>⭐ Give Feedback</h3>

                <p>
                    Give feedback about your complaint experience.
                </p>

                <a href="feedback.php" class="button">
                    Give Feedback
                </a>
            </div>

        </div>

    </div>

</body>
</html>
