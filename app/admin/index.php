<?php

require_once '../../config/config.php';

requireRole('admin');

logActivity(
    $pdo,
    $_SESSION['user_id'],
    $_SESSION['user_email'],
    'view_activity_logs'
);

//  Get All Activity Logs

$stmt = $pdo->query("
    SELECT *
    FROM activity_logs

    ORDER BY activity_log_created_at DESC
");

$activities = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Activity Logs</title>
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        /* Materialize Base Typography */
        body {
            background: #f5f5f5; /* Material Grey 100 */
            font-family: Roboto, system-ui, -apple-system, sans-serif;
            color: #212121; /* Material Grey 900 */
            padding: 2rem 1.5rem;
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        .dashboard { max-width: 1300px; width: 100%; }

        /* ---- HEADER ---- */
        .app-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
            width: 100%;
            max-width: 1300px;
            margin-bottom: 2rem;
        } .app-header h1 {
            font-weight: 400;
            font-size: 1.8rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: #212121;
        } .app-header h1 .material-icons {
            font-size: 2.2rem;
            color: #1976d2;
        } .nav-links a {
            text-decoration: none;
            color: #616161;
            font-size: 0.9rem;
            font-weight: 500;
            text-transform: uppercase;
            padding: 0.6rem 1.2rem;
            border-radius: 4px;
            display: flex;
            align-items: center;
            gap: 0.35rem;
            transition: background-color 0.2s, color 0.2s;
        } .nav-links a:hover {
            background: #e3f2fd;
            color: #1976d2;
        }

        /* Materialize Standard Card */
        .page-card {
            background: #ffffff;
            border-radius: 2px;
            padding: 1.5rem;
            box-shadow: 0 2px 2px 0 rgba(0,0,0,0.14),
                        0 3px 1px -2px rgba(0,0,0,0.12),
                        0 1px 5px 0 rgba(0,0,0,0.2);
        } .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            border-bottom: 1px solid #e0e0e0;
            padding-bottom: 0.8rem;
        } .page-header h3 {
            font-weight: 500;
            font-size: 1.1rem;
            color: #212121;
            display: flex;
            align-items: center;
            gap: 0.4rem;
        } .page-header h3 .material-icons {
            color: #1976d2;
        }

        /* ---- TABLE ---- */
        .table-wrap { overflow-x: auto; }
        .data-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.95rem;
        } .data-table th {
            text-align: left;
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            font-weight: 500;
            color: #757575; /* Material Grey 600 */
            padding: 0.8rem;
            border-bottom: 1px solid #e0e0e0;
            white-space: nowrap;
        } .data-table td {
            padding: 0.8rem;
            color: #424242;
            border-bottom: 1px solid #eeeeee;
            vertical-align: middle;
        } .data-table tbody tr:hover { background: #fafafa; }
        .data-table tbody tr:last-child td { border-bottom: none; }
        .data-table .ua {
            max-width: 260px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            color: #757575;
            font-size: 0.85rem;
        } .table-empty {
            text-align: center;
            color: #9e9e9e;
            padding: 1.5rem 0;
        } @media (max-width: 760px) {
            .app-header { flex-direction: column; align-items: flex-start; }
        }
    </style>
</head>
<body>

    <header class="app-header">
        <h1><span class="material-icons">terrain</span> Welcome to Libing Things, Admin!</h1>
        <nav class="nav-links">
            <a href="../../auth/signout.php">
                <span class="material-icons">logout</span>
                Logout
            </a>
        </nav>
    </header>

    <div class="dashboard">
        <div class="page-card">
            <div class="page-header">
                <h3><span class="material-icons">receipt_long</span> Activity Logs</h3>
            </div>

            <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>User ID</th>
                        <th>Email</th>
                        <th>Action</th>
                        <th>Status</th>
                        <th>IP Address</th>
                        <th>User Agent</th>
                        <th>Date &amp; Time</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($activities)): ?>
                        <tr><td colspan="8" class="table-empty">No activity logs yet.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($activities as $activity): ?>
                        <tr>
                            <td><?= htmlspecialchars($activity['activity_log_id']) ?></td>
                            <td><?= htmlspecialchars($activity['user_id']) ?></td>
                            <td><?= htmlspecialchars($activity['user_email']) ?></td>
                            <td><?= htmlspecialchars($activity['activity_log_action']) ?></td>
                            <td><?= htmlspecialchars($activity['activity_log_status']) ?></td>
                            <td><?= htmlspecialchars($activity['activity_log_ip_address']) ?></td>
                            <td class="ua" title="<?= htmlspecialchars($activity['activity_log_user_agents']) ?>">
                                <?= htmlspecialchars($activity['activity_log_user_agents']) ?>
                            </td>
                            <td><?= htmlspecialchars($activity['activity_log_created_at']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            </div>
        </div>
    </div>

</body>
</html>