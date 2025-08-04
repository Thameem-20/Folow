<?php
require_once 'inc/db.php';
require_once 'inc/mailer.php';

// Initialize results tracking
$notification_results = [
    'total_action_items' => 0,
    'successful_notifications' => 0,
    'failed_notifications' => 0,
    'action_items_processed' => []
];

// Get action items due in 1 day
$date = date('Y-m-d', strtotime('+1 day'));
$stmt = $conn->prepare('SELECT ai.id, ai.task, ai.assignee_name, ai.assignee_email, ai.due_date, ai.status, m.title as meeting_title FROM action_items ai JOIN meetings m ON ai.meeting_id = m.id WHERE ai.due_date = ? AND ai.status != "Completed"');
$stmt->bind_param('s', $date);
$stmt->execute();
$stmt->bind_result($action_item_id, $task, $assignee_name, $assignee_email, $due_date, $status, $meeting_title);
$action_items = [];
while ($stmt->fetch()) {
    $action_items[] = [
        'id' => $action_item_id,
        'task' => $task,
        'assignee_name' => $assignee_name,
        'assignee_email' => $assignee_email,
        'due_date' => $due_date,
        'status' => $status,
        'meeting_title' => $meeting_title
    ];
}
$stmt->close();

$notification_results['total_action_items'] = count($action_items);

if (empty($action_items)) {
    // No action items to process
    $notification_results['message'] = 'No action items due tomorrow.';
} else {
    // Send reminders for each action item
    foreach ($action_items as $action_item) {
        $action_item_result = [
            'action_item_id' => $action_item['id'],
            'task' => $action_item['task'],
            'assignee_name' => $action_item['assignee_name'],
            'assignee_email' => $action_item['assignee_email'],
            'due_date' => $action_item['due_date'],
            'meeting_title' => $action_item['meeting_title'],
            'notification_sent' => false,
            'timestamp' => date('Y-m-d H:i:s')
        ];

        // Prepare email body
        $body = '<div style="max-width:520px;margin:30px auto;padding:24px;background:#fff;border-radius:8px;border:1px solid #e0e0e0;font-family:Segoe UI,Arial,sans-serif;color:#222;box-shadow:0 2px 8px rgba(0,0,0,0.04);">';
        $body .= '<h2 style="color:#2a7ae2;margin-top:0;">Folow Action Item Reminder</h2>';
        $body .= '<p style="font-size:16px;">Hi ' . htmlspecialchars($action_item['assignee_name']) . ',</p>';
        $body .= '<p style="font-size:16px;">This is a reminder for your action item from the meeting: <b>' . htmlspecialchars($action_item['meeting_title']) . '</b></p>';
        $body .= '<div style="background:#f8f9fa;padding:20px;border-radius:8px;margin:20px 0;border-left:4px solid #2a7ae2;">';
        $body .= '<h3 style="margin-top:0;color:#444;">Action Item Due Tomorrow</h3>';
        $body .= '<p style="font-size:16px;margin-bottom:10px;"><strong>Task:</strong> ' . htmlspecialchars($action_item['task']) . '</p>';
        $body .= '<p style="font-size:16px;margin-bottom:10px;"><strong>Due Date:</strong> ' . htmlspecialchars($action_item['due_date']) . '</p>';
        $body .= '<p style="font-size:16px;margin-bottom:0;"><strong>Status:</strong> ' . htmlspecialchars($action_item['status']) . '</p>';
        $body .= '</div>';
        $body .= '<p style="font-size:15px;">Please complete this action item before the due date.</p>';
        $body .= '<div style="margin-top:32px;font-size:13px;color:#888;">Best,<br>Folow Team</div>';
        $body .= '</div>';

        // Send reminder email
        $notification_sent = send_reminder_email(
            $action_item['assignee_email'], 
            '[Folow] Action Item Reminder: ' . $action_item['task'] . ' is due tomorrow', 
            $body
        );

        if ($notification_sent) {
            $action_item_result['notification_sent'] = true;
            $notification_results['successful_notifications']++;
        } else {
            $notification_results['failed_notifications']++;
        }

        $notification_results['action_items_processed'][] = $action_item_result;
    }
}

// Display results
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Folow - Action Item Reminder Results</title>
    <style>
        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            margin: 0;
            padding: 20px;
            background-color: #f5f5f5;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }

        .header {
            background: linear-gradient(135deg, #2a7ae2, #1e5bb8);
            color: white;
            padding: 30px;
            text-align: center;
        }

        .header h1 {
            margin: 0;
            font-size: 2.5em;
            font-weight: 300;
        }

        .header p {
            margin: 10px 0 0 0;
            opacity: 0.9;
            font-size: 1.1em;
        }

        .content {
            padding: 30px;
        }

        .summary {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .summary-card {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            text-align: center;
            border-left: 4px solid #2a7ae2;
        }

        .summary-card h3 {
            margin: 0 0 10px 0;
            color: #2a7ae2;
            font-size: 2em;
        }

        .summary-card p {
            margin: 0;
            color: #666;
            font-weight: 500;
        }

        .action-item-section {
            margin-bottom: 30px;
        }

        .action-item-card {
            background: #f8f9fa;
            border-radius: 8px;
            margin-bottom: 20px;
            overflow: hidden;
        }

        .action-item-header {
            background: #e9ecef;
            padding: 15px 20px;
            border-bottom: 1px solid #dee2e6;
        }

        .action-item-header h3 {
            margin: 0;
            color: #495057;
        }

        .action-item-details {
            padding: 15px 20px;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            font-size: 0.9em;
        }

        .detail-item {
            display: flex;
            flex-direction: column;
        }

        .detail-label {
            font-weight: 600;
            color: #6c757d;
            margin-bottom: 5px;
        }

        .detail-value {
            color: #495057;
        }

        .status-sent {
            color: #28a745;
            font-weight: 600;
        }

        .status-failed {
            color: #dc3545;
            font-weight: 600;
        }

        .no-action-items {
            text-align: center;
            padding: 40px;
            color: #6c757d;
            font-size: 1.1em;
        }

        .timestamp {
            text-align: center;
            color: #6c757d;
            font-size: 0.9em;
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid #dee2e6;
        }
    </style>
</head>

<body>
    <div class="container">
        <div class="header">
            <h1>Folow</h1>
            <p>Action Item Reminder Notification Results</p>
        </div>

        <div class="content">
            <div class="summary">
                <div class="summary-card">
                    <h3><?php echo $notification_results['total_action_items']; ?></h3>
                    <p>Action Items Processed</p>
                </div>
                <div class="summary-card">
                    <h3><?php echo $notification_results['successful_notifications']; ?></h3>
                    <p>Successful Notifications</p>
                </div>
                <div class="summary-card">
                    <h3><?php echo $notification_results['failed_notifications']; ?></h3>
                    <p>Failed Notifications</p>
                </div>
            </div>

            <?php if (isset($notification_results['message'])): ?>
                <div class="no-action-items">
                    <h3><?php echo $notification_results['message']; ?></h3>
                </div>
            <?php else: ?>
                <div class="action-item-section">
                    <h2>Action Items and Notifications</h2>
                    <?php foreach ($notification_results['action_items_processed'] as $action_item): ?>
                        <div class="action-item-card">
                            <div class="action-item-header">
                                <h3><?php echo htmlspecialchars($action_item['task']); ?></h3>
                            </div>
                            <div class="action-item-details">
                                <div class="detail-item">
                                    <span class="detail-label">Assignee</span>
                                    <span class="detail-value"><?php echo htmlspecialchars($action_item['assignee_name']); ?></span>
                                </div>
                                <div class="detail-item">
                                    <span class="detail-label">Email</span>
                                    <span class="detail-value"><?php echo htmlspecialchars($action_item['assignee_email']); ?></span>
                                </div>
                                <div class="detail-item">
                                    <span class="detail-label">Due Date</span>
                                    <span class="detail-value"><?php echo htmlspecialchars($action_item['due_date']); ?></span>
                                </div>
                                <div class="detail-item">
                                    <span class="detail-label">Meeting</span>
                                    <span class="detail-value"><?php echo htmlspecialchars($action_item['meeting_title']); ?></span>
                                </div>
                                <div class="detail-item">
                                    <span class="detail-label">Status</span>
                                    <span class="detail-value"><?php echo htmlspecialchars($action_item['status']); ?></span>
                                </div>
                                <div class="detail-item">
                                    <span class="detail-label">Notification</span>
                                    <span class="detail-value status-<?php echo $action_item['notification_sent'] ? 'sent' : 'failed'; ?>">
                                        <?php echo $action_item['notification_sent'] ? 'Sent' : 'Failed'; ?>
                                    </span>
                                </div>
                                <div class="detail-item">
                                    <span class="detail-label">Time</span>
                                    <span class="detail-value"><?php echo $action_item['timestamp']; ?></span>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <div class="timestamp">
                <p>Last updated: <?php echo date('Y-m-d H:i:s'); ?></p>
            </div>
        </div>
    </div>
</body>

</html> 