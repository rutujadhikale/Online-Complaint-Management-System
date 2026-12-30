<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . '/../db.php';

// Export complaint records as a CSV file when the admin clicks Download CSV.
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $exportSql = "
        SELECT
            co.complaint_id,
            u.full_name AS user_name,
            u.email AS user_email,
            c.category_name,
            d.department_name,
            co.subject,
            co.description,
            co.priority,
            co.status,
            co.admin_remark,
            co.created_at,
            co.updated_at
        FROM complaints co
        LEFT JOIN users u ON co.user_id = u.user_id
        LEFT JOIN categories c ON co.category_id = c.category_id
        LEFT JOIN departments d ON co.department_id = d.department_id
        ORDER BY co.created_at DESC
    ";
    $exportResult = mysqli_query($conn, $exportSql);

    if (!$exportResult) {
        http_response_code(500);
        exit('Could not generate the CSV report. Please check the database tables and try again.');
    }

    $filename = 'complaint_report_' . date('Y-m-d_H-i-s') . '.csv';
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: no-cache');
    header('Expires: 0');

    $output = fopen('php://output', 'w');
    // UTF-8 BOM helps Excel display text correctly.
    fwrite($output, "\xEF\xBB\xBF");
    fputcsv($output, [
        'Complaint ID', 'User Name', 'User Email', 'Category', 'Department',
        'Subject', 'Description', 'Priority', 'Status', 'Admin Remark',
        'Created At', 'Updated At'
    ]);

    while ($row = mysqli_fetch_assoc($exportResult)) {
        // Prevent spreadsheet formula execution for values beginning with formula characters.
        foreach ($row as $key => $value) {
            if (is_string($value) && preg_match('/^[=+\-@\t\r]/', $value)) {
                $row[$key] = "'" . $value;
            }
        }
        fputcsv($output, array_values($row));
    }

    fclose($output);
    mysqli_free_result($exportResult);
    mysqli_close($conn);
    exit;
}

// Summary statistics
$totalResult = mysqli_query($conn, "SELECT COUNT(*) AS total FROM complaints");
$totalComplaints = $totalResult ? (int)mysqli_fetch_assoc($totalResult)['total'] : 0;

$statusResult = mysqli_query($conn, "
    SELECT status, COUNT(*) AS total
    FROM complaints
    GROUP BY status
    ORDER BY status
");
$statusLabels = [];
$statusCounts = [];
if ($statusResult) {
    while ($row = mysqli_fetch_assoc($statusResult)) {
        $statusLabels[] = $row['status'] ?: 'Unknown';
        $statusCounts[] = (int)$row['total'];
    }
}

$resolvedResult = mysqli_query($conn, "SELECT COUNT(*) AS total FROM complaints WHERE status = 'Resolved'");
$resolvedComplaints = $resolvedResult ? (int)mysqli_fetch_assoc($resolvedResult)['total'] : 0;

$pendingResult = mysqli_query($conn, "SELECT COUNT(*) AS total FROM complaints WHERE status IN ('Submitted', 'In Progress')");
$pendingComplaints = $pendingResult ? (int)mysqli_fetch_assoc($pendingResult)['total'] : 0;

// Category-wise statistics. LEFT JOIN includes categories with zero complaints.
$categoryResult = mysqli_query($conn, "
    SELECT c.category_name, COUNT(co.complaint_id) AS total
    FROM categories c
    LEFT JOIN complaints co ON co.category_id = c.category_id
    GROUP BY c.category_id, c.category_name
    ORDER BY total DESC, c.category_name ASC
");
$categoryLabels = [];
$categoryCounts = [];
if ($categoryResult) {
    while ($row = mysqli_fetch_assoc($categoryResult)) {
        $categoryLabels[] = $row['category_name'];
        $categoryCounts[] = (int)$row['total'];
    }
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports & Analytics | Complaint Management</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; font-family: Arial, sans-serif; background: #f4f7fb; color: #1f2937; }
        .topbar { background: #0b1f3a; color: #fff; padding: 18px 28px; display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; }
        .topbar h1 { margin: 0; font-size: 22px; }
        .topbar-actions { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
        .topbar a { color: #fff; text-decoration: none; background: #176b87; padding: 10px 14px; border-radius: 8px; font-size: 14px; }
        .topbar a.download-btn { background: #2e8b57; }
        .container { max-width: 1200px; margin: 28px auto; padding: 0 18px; }
        .intro { margin-bottom: 22px; }
        .intro h2 { margin: 0 0 8px; font-size: 25px; }
        .intro p { margin: 0; color: #6b7280; }
        .stats { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 16px; margin-bottom: 22px; }
        .stat, .panel { background: #fff; border-radius: 14px; padding: 22px; box-shadow: 0 4px 16px rgba(15, 23, 42, .06); }
        .stat p { margin: 0 0 10px; color: #6b7280; font-size: 14px; }
        .stat strong { font-size: 30px; color: #0b1f3a; }
        .charts { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 20px; }
        .panel h3 { margin: 0 0 18px; font-size: 18px; }
        .chart-wrap { position: relative; min-height: 300px; }
        .empty { color: #6b7280; background: #fff; border-radius: 12px; padding: 18px; }
        .note { color: #6b7280; font-size: 13px; margin-top: 18px; }
        @media (max-width: 760px) { .stats, .charts { grid-template-columns: 1fr; } .topbar { padding: 16px; } }
    </style>
</head>
<body>
    <header class="topbar">
        <h1>Reports &amp; Analytics</h1>
        <div class="topbar-actions">
            <a class="download-btn" href="reports.php?export=csv">⬇ Download CSV Report</a>
            <a href="dashboard.php">← Back to Admin Dashboard</a>
        </div>
    </header>

    <main class="container">
        <section class="intro">
            <h2>Complaint Overview</h2>
            <p>Review complaint totals, status progress, and category-wise distribution.</p>
        </section>

        <section class="stats">
            <div class="stat">
                <p>Total Complaints</p>
                <strong><?php echo $totalComplaints; ?></strong>
            </div>
            <div class="stat">
                <p>Resolved Complaints</p>
                <strong><?php echo $resolvedComplaints; ?></strong>
            </div>
            <div class="stat">
                <p>Pending / In Progress</p>
                <strong><?php echo $pendingComplaints; ?></strong>
            </div>
        </section>

        <section class="charts">
            <div class="panel">
                <h3>Category-wise Complaints</h3>
                <?php if (count($categoryLabels) > 0): ?>
                    <div class="chart-wrap"><canvas id="categoryChart" aria-label="Category-wise complaint chart"></canvas></div>
                <?php else: ?>
                    <p class="empty">No categories found yet.</p>
                <?php endif; ?>
            </div>

            <div class="panel">
                <h3>Status-wise Complaints</h3>
                <?php if (count($statusLabels) > 0): ?>
                    <div class="chart-wrap"><canvas id="statusChart" aria-label="Status-wise complaint chart"></canvas></div>
                <?php else: ?>
                    <p class="empty">No complaints found yet.</p>
                <?php endif; ?>
            </div>
        </section>

        <p class="note">Reports are generated from the current data in your complaint_management database. Charts require an internet connection to load Chart.js.</p>
    </main>

    <script>
        const categoryLabels = <?php echo json_encode($categoryLabels, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
        const categoryCounts = <?php echo json_encode($categoryCounts); ?>;
        const statusLabels = <?php echo json_encode($statusLabels, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
        const statusCounts = <?php echo json_encode($statusCounts); ?>;

        if (document.getElementById('categoryChart')) {
            new Chart(document.getElementById('categoryChart'), {
                type: 'bar',
                data: {
                    labels: categoryLabels,
                    datasets: [{
                        label: 'Number of complaints',
                        data: categoryCounts,
                        backgroundColor: '#176B87',
                        borderRadius: 6
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
                }
            });
        }

        if (document.getElementById('statusChart')) {
            new Chart(document.getElementById('statusChart'), {
                type: 'doughnut',
                data: {
                    labels: statusLabels,
                    datasets: [{
                        label: 'Number of complaints',
                        data: statusCounts,
                        backgroundColor: ['#176B87', '#FF8A3D', '#2E8B57', '#D32F2F', '#64748B', '#7C3AED'],
                        borderWidth: 2,
                        borderColor: '#ffffff'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { position: 'bottom' } }
                }
            });
        }
    </script>
</body>
</html>
