<?php
require_once 'inc/db.php';
require_once 'inc/mailer.php';

// Initialize results tracking
$notification_results = [
    'total_meetings' => 0,
    'total_participants' => 0,
    'successful_notifications' => 0,
    'failed_notifications' => 0,
    'meetings_processed' => [],
    'participants_notified' => []
];

// Get meetings due in 1 day
$date = date('Y-m-d', strtotime('+1 day'));
$stmt = $conn->prepare('SELECT m.id, m.title, m.due_date FROM meetings m WHERE m.due_date = ? AND m.followup_status != "Completed"');
$stmt->bind_param('s', $date);
$stmt->execute();
$stmt->bind_result($meeting_id, $title, $due_date);
$meetings = [];
$meeting_ids = [];
while ($stmt->fetch()) {
    $meetings[$meeting_id] = ['id' => $meeting_id, 'title' => $title, 'due_date' => $due_date];
    $meeting_ids[] = $meeting_id;
}
$stmt->close();

$notification_results['total_meetings'] = count($meetings);

if (empty($meeting_ids)) {
    // No meetings to process
    $notification_results['message'] = 'No meetings scheduled for tomorrow.';
} else {
    // Fetch all participants for these meetings in one query
    $in = implode(',', array_fill(0, count($meeting_ids), '?'));
    $types = str_repeat('i', count($meeting_ids));
    $sql = "SELECT p.meeting_id, u.full_name, u.email FROM participants p JOIN users u ON p.user_id = u.id WHERE p.meeting_id IN ($in)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$meeting_ids);
    $stmt->execute();
    $stmt->bind_result($p_meeting_id, $member_name, $member_email);
    $participants = [];
    while ($stmt->fetch()) {
        $participants[$p_meeting_id][] = ['name' => $member_name, 'email' => $member_email];
    }
    $stmt->close();

    // Fetch all action items for these meetings in one query
    $sql = "SELECT meeting_id, task, assignee_name, status FROM action_items WHERE meeting_id IN ($in)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$meeting_ids);
    $stmt->execute();
    $stmt->bind_result($a_meeting_id, $task, $assignee_name, $status);
    $action_items = [];
    while ($stmt->fetch()) {
        $action_items[$a_meeting_id][] = ['task' => $task, 'assignee' => $assignee_name, 'status' => $status];
    }
    $stmt->close();

    // Send reminders
    foreach ($meetings as $meeting_id => $meeting) {
        $meeting_participants = $participants[$meeting_id] ?? [];
        $meeting_action_items = $action_items[$meeting_id] ?? [];

        $meeting_result = [
            'meeting_id' => $meeting_id,
            'title' => $meeting['title'],
            'due_date' => $meeting['due_date'],
            'participants_count' => count($meeting_participants),
            'action_items_count' => count($meeting_action_items),
            'notifications_sent' => 0,
            'notifications_failed' => 0,
            'participants' => []
        ];

        // Prepare email body
        $action_items_html = '';
        foreach ($meeting_action_items as $ai) {
            $action_items_html .= '<li><strong>' . htmlspecialchars($ai['task']) . '</strong><br><span style="color:#555;">Assignee: <b>' . htmlspecialchars($ai['assignee']) . '</b>, Status: <b>' . htmlspecialchars($ai['status']) . '</b></span></li>';
        }
        $body = '<div style="max-width:520px;margin:30px auto;padding:24px;background:#fff;border-radius:8px;border:1px solid #e0e0e0;font-family:Segoe UI,Arial,sans-serif;color:#222;box-shadow:0 2px 8px rgba(0,0,0,0.04);">';
        $body .= '<h2 style="color:#2a7ae2;margin-top:0;">Folow Meeting Reminder</h2>';
        $body .= '<p style="font-size:16px;">Hi,</p>';
        $body .= '<p style="font-size:16px;">This is a reminder for the meeting: <b>' . htmlspecialchars($meeting['title']) . '</b> scheduled for <b>' . htmlspecialchars($meeting['due_date']) . '</b>.</p>';
        $body .= '<h3 style="margin-bottom:8px;color:#444;">Action Items</h3>';
        $body .= '<ul style="padding-left:20px;font-size:15px;line-height:1.7;">' . $action_items_html . '</ul>';
        $body .= '<p style="font-size:15px;">Please review your action items before the meeting.</p>';
        $body .= '<div style="margin-top:32px;font-size:13px;color:#888;">Best,<br>Folow Team</div>';
        $body .= '</div>';

        // Send to all members
        foreach ($meeting_participants as $member) {
            $notification_sent = send_reminder_email($member['email'], '[Folow] Reminder: ' . $meeting['title'] . ' is due tomorrow', $body);

            $participant_result = [
                'name' => $member['name'],
                'email' => $member['email'],
                'status' => $notification_sent ? 'Sent' : 'Failed',
                'timestamp' => date('Y-m-d H:i:s')
            ];

            $meeting_result['participants'][] = $participant_result;

            if ($notification_sent) {
                $meeting_result['notifications_sent']++;
                $notification_results['successful_notifications']++;
            } else {
                $meeting_result['notifications_failed']++;
                $notification_results['failed_notifications']++;
            }

            $notification_results['participants_notified'][] = $participant_result;
        }

        $notification_results['meetings_processed'][] = $meeting_result;
        $notification_results['total_participants'] += count($meeting_participants);
    }
}

// Display results
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Folow - Notification Results</title>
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

        .meeting-section {
            margin-bottom: 30px;
        }

        .meeting-card {
            background: #f8f9fa;
            border-radius: 8px;
            margin-bottom: 20px;
            overflow: hidden;
        }

        .meeting-header {
            background: #e9ecef;
            padding: 15px 20px;
            border-bottom: 1px solid #dee2e6;
        }

        .meeting-header h3 {
            margin: 0;
            color: #495057;
        }

        .meeting-details {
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

        .participants-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }

        .participants-table th,
        .participants-table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #dee2e6;
        }

        .participants-table th {
            background: #f8f9fa;
            font-weight: 600;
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

        .no-meetings {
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
            <p>Meeting Reminder Notification Results</p>
        </div>

        <div class="content">
            <div class="summary">
                <div class="summary-card">
                    <h3><?php echo $notification_results['total_meetings']; ?></h3>
                    <p>Meetings Processed</p>
                </div>
                <div class="summary-card">
                    <h3><?php echo $notification_results['total_participants']; ?></h3>
                    <p>Total Participants</p>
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
                <div class="no-meetings">
                    <h3><?php echo $notification_results['message']; ?></h3>
                </div>
            <?php else: ?>
                <div class="meeting-section">
                    <h2>Meetings and Notifications</h2>
                    <?php foreach ($notification_results['meetings_processed'] as $meeting): ?>
                        <div class="meeting-card">
                            <div class="meeting-header">
                                <h3><?php echo htmlspecialchars($meeting['title']); ?></h3>
                            </div>
                            <div class="meeting-details">
                                <div class="detail-item">
                                    <span class="detail-label">Due Date</span>
                                    <span class="detail-value"><?php echo htmlspecialchars($meeting['due_date']); ?></span>
                                </div>
                                <div class="detail-item">
                                    <span class="detail-label">Participants</span>
                                    <span class="detail-value"><?php echo $meeting['participants_count']; ?></span>
                                </div>
                                <div class="detail-item">
                                    <span class="detail-label">Action Items</span>
                                    <span class="detail-value"><?php echo $meeting['action_items_count']; ?></span>
                                </div>
                                <div class="detail-item">
                                    <span class="detail-label">Notifications Sent</span>
                                    <span class="detail-value"><?php echo $meeting['notifications_sent']; ?></span>
                                </div>
                                <div class="detail-item">
                                    <span class="detail-label">Notifications Failed</span>
                                    <span class="detail-value"><?php echo $meeting['notifications_failed']; ?></span>
                                </div>
                            </div>

                            <?php if (!empty($meeting['participants'])): ?>
                                <div style="padding: 0 20px 20px 20px;">
                                    <h4>Participants Notified:</h4>
                                    <table class="participants-table">
                                        <thead>
                                            <tr>
                                                <th>Name</th>
                                                <th>Email</th>
                                                <th>Status</th>
                                                <th>Time</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($meeting['participants'] as $participant): ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($participant['name']); ?></td>
                                                    <td><?php echo htmlspecialchars($participant['email']); ?></td>
                                                    <td class="status-<?php echo strtolower($participant['status']); ?>">
                                                        <?php echo $participant['status']; ?>
                                                    </td>
                                                    <td><?php echo $participant['timestamp']; ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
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