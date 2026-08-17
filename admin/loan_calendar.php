<?php
session_start();
require_once '../config.php';
require_once '../functions.php';
require_once '../includes/theme_support.php';
requireAdmin();

// Simple loan calendar: pick a date and show loan schedule entries for that date
$selected_date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');

// Fetch scheduled installments for that date
$stmt = $pdo->prepare("SELECT ls.*, l.loan_id, l.customer_id, c.customer_name, u.username as officer_name
    FROM loan_schedule ls
    LEFT JOIN loans l ON ls.loan_id = l.loan_id
    LEFT JOIN customers c ON l.customer_id = c.customer_id
    LEFT JOIN users u ON l.officer_id = u.user_id
    WHERE DATE(ls.due_date) = ?");
$stmt->execute([$selected_date]);
$schedules = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Loan Calendar - <?php echo APP_NAME; ?></title>
    <link rel="icon" type="image/png" href="../assets/img/favicon.png">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css?v=<?php echo time(); ?>">
</head>
<body class="theme-<?php echo $current_theme; ?>">
    <div class="admin-container">
        <?php $user_type = 'admin'; $app_version = APP_VERSION; $base_path = '../'; include '../includes/sidebar_template.php'; ?>
        <div class="admin-main">
            <div class="page-header">
                <div>
                    <h1><i class="fas fa-calendar-alt"></i> Loan Calendar</h1>
                    <p>View scheduled loan installments for a specific date</p>
                </div>
                <div style="display: flex; gap: var(--spacing-md);">
                    <a href="dashboard.php" class="btn btn-outline" title="Back to Dashboard">
                        <i class="fas fa-arrow-left"></i> Dashboard
                    </a>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h2 class="card-title"><i class="fas fa-calendar-days"></i> Select Date</h2>
                </div>
                <div class="card-body">
                    <form method="GET" style="display: flex; align-items: flex-end; gap: var(--spacing-md); flex-wrap: wrap;">
                        <div class="form-group" style="margin: 0; flex: 1; min-width: 200px;">
                            <label for="date" style="display: block; margin-bottom: var(--spacing-sm); font-weight: 600; color: var(--dark-gray);">Select Date</label>
                            <input type="date" name="date" id="date" class="form-control" value="<?php echo htmlspecialchars($selected_date); ?>" required>
                        </div>
                        <button class="btn btn-primary" type="submit" style="margin-bottom: 0;">
                            <i class="fas fa-search"></i> Search
                        </button>
                    </form>
                </div>
            </div>

            <?php if (empty($schedules)): ?>
                <div class="card" style="text-align: center; padding: var(--spacing-lg);">
                    <div style="font-size: 3rem; color: var(--light-gray); margin-bottom: var(--spacing-md);">
                        <i class="fas fa-calendar-times"></i>
                    </div>
                    <h3 style="margin: var(--spacing-md) 0; color: var(--dark-gray);">No scheduled installments on <?php echo date('F j, Y', strtotime($selected_date)); ?></h3>
                    <p style="color: var(--medium-gray);">Try another date or ensure loan schedules are generated.</p>
                </div>
            <?php else: ?>
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title"><i class="fas fa-list-check"></i> Scheduled Installments (<?php echo count($schedules); ?>)</h2>
                        <p style="margin: var(--spacing-sm) 0 0 0; color: var(--medium-gray);">Due on <?php echo date('F j, Y', strtotime($selected_date)); ?></p>
                    </div>
                    <div class="card-body" style="padding: 0;">
                        <table style="width: 100%; border-collapse: collapse;">
                            <thead>
                                <tr style="border-bottom: 2px solid var(--light-gray); background-color: var(--background-secondary);">
                                    <th style="padding: var(--spacing-md); text-align: left; font-weight: 600; color: var(--medium-gray); font-size: 0.875rem; text-transform: uppercase;">Loan ID</th>
                                    <th style="padding: var(--spacing-md); text-align: left; font-weight: 600; color: var(--medium-gray); font-size: 0.875rem; text-transform: uppercase;">Customer</th>
                                    <th style="padding: var(--spacing-md); text-align: left; font-weight: 600; color: var(--medium-gray); font-size: 0.875rem; text-transform: uppercase;">Officer</th>
                                    <th style="padding: var(--spacing-md); text-align: right; font-weight: 600; color: var(--medium-gray); font-size: 0.875rem; text-transform: uppercase;">Amount Due</th>
                                    <th style="padding: var(--spacing-md); text-align: center; font-weight: 600; color: var(--medium-gray); font-size: 0.875rem; text-transform: uppercase;">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($schedules as $sch): ?>
                                    <tr style="border-bottom: 1px solid var(--light-gray); transition: background-color 0.2s ease;">
                                        <td style="padding: var(--spacing-md); font-weight: 600; color: var(--primary-blue);">
                                            <i class="fas fa-hashtag" style="margin-right: 4px; opacity: 0.6;"></i><?php echo $sch['loan_id']; ?>
                                        </td>
                                        <td style="padding: var(--spacing-md); color: var(--dark-gray);">
                                            <div style="font-weight: 500;"><?php echo htmlspecialchars($sch['customer_name'] ?? 'N/A'); ?></div>
                                            <div style="font-size: 0.85rem; color: var(--medium-gray);">ID: <?php echo $sch['customer_id']; ?></div>
                                        </td>
                                        <td style="padding: var(--spacing-md); color: var(--dark-gray);">
                                            <?php echo htmlspecialchars($sch['officer_name'] ?? 'N/A'); ?>
                                        </td>
                                        <td style="padding: var(--spacing-md); text-align: right; font-weight: 600; color: var(--success-green);">
                                            UGX <?php echo number_format(ceil($sch['total_amount'] - $sch['paid_amount']), 0); ?>
                                        </td>
                                        <td style="padding: var(--spacing-md); text-align: center;">
                                            <a href="loans.php?view=<?php echo $sch['loan_id']; ?>" class="btn btn-outline" style="padding: 6px 12px; font-size: 0.875rem;">
                                                <i class="fas fa-eye"></i> View
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
