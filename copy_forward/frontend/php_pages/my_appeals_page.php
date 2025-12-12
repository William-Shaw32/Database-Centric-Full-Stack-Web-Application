<?php
/*
Comp 353: Databases 
Section F 
Bipin C. Desai 
Final Project
Group 14 
William Shaw (40251876) 
William Picard (40190199) 
Jeremy Jauffred (40150046) 
*/

# This page shows an author's blacklisted content and appeals
session_start(); 
require_once "../../backend/db_config/db.php";
require_once "../../backend/helpers/query_functions.php";

$success_message = $_SESSION['success_message'] ?? null;
$error_message = $_SESSION['error_message'] ?? null;
unset($_SESSION['success_message']);
unset($_SESSION['error_message']);

# Check if user is logged in
if (!isset($_SESSION['member_id'])) {
    header("Location: login_page.php?error=not_logged_in");
    exit;
}

$member_id = $_SESSION['member_id'];

# Get author's blacklisted discussions (publications that were blacklisted)
$blacklisted = get_author_blacklisted_discussions($pdo, $member_id);

# Get author's appeals
$appeals = get_author_appeals($pdo, $member_id);
?>

<!DOCTYPE html>
<html>
<head>
    <title>My Blacklisted Content & Appeals - CopyForward</title>
    <meta charset="UTF-8">
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 20px;
            background-color: #f5f5f5;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
            background-color: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        h1 {
            color: #333;
            border-bottom: 3px solid #007bff;
            padding-bottom: 10px;
            margin-top: 0;
        }
        h2 {
            color: #333;
            border-bottom: 2px solid #007bff;
            padding-bottom: 8px;
            margin-top: 30px;
        }
        p {
            color: #555;
            line-height: 1.6;
        }
        a {
            color: #007bff;
            text-decoration: none;
            font-weight: 500;
        }
        a:hover {
            color: #005bbb;
            text-decoration: underline;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 15px 0;
        }
        th, td {
            padding: 12px 15px;
            text-align: left;
            border: 1px solid #ddd;
        }
        th {
            background-color: #007bff;
            color: white;
            font-weight: bold;
            text-align: center;
        }
        tr:nth-child(even) {
            background-color: #f8f9fa;
        }
        tr:hover {
            background-color: #e9ecef;
        }
        td:nth-child(2), td:nth-child(3), td:nth-child(4) {
            text-align: center;
        }
        .status-pending {
            color: #ffc107;
            font-weight: bold;
        }
        .status-granted {
            color: #28a745;
            font-weight: bold;
        }
        .status-denied {
            color: #dc3545;
            font-weight: bold;
        }
        .no-content {
            color: #666;
            font-style: italic;
            padding: 20px;
            text-align: center;
            background-color: #f8f9fa;
            border-radius: 5px;
        }
        .info-box {
            background-color: #d1ecf1;
            border: 1px solid #17a2b8;
            padding: 15px;
            border-radius: 5px;
            margin: 20px 0;
        }
        .info-box ul {
            margin: 10px 0;
            padding-left: 25px;
        }
        .info-box li {
            margin: 8px 0;
        }
        .nav-links {
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #ddd;
        }
        .nav-links a {
            display: inline-block;
            margin-right: 20px;
            margin-bottom: 10px;
        }
        .success-message {
            background-color: #d4edda;
            border: 1px solid #28a745;
            color: #155724;
            padding: 15px;
            border-radius: 4px;
            margin: 15px 0;
        }
        .error-message {
            background-color: #f8d7da;
            border: 1px solid #dc3545;
            color: #721c24;
            padding: 15px;
            border-radius: 4px;
            margin: 15px 0;
        }
        hr {
            border: none;
            border-top: 1px solid #ddd;
            margin: 30px 0;
        }
        .action-links a {
            margin-right: 10px;
        }
    </style>
</head>

<body>
<div class="container">
<h1>My Blacklisted Content & Appeals</h1>
<p>Welcome, <?php echo htmlspecialchars($_SESSION['pseudonym']); ?></p>

<hr>

<h2>Blacklisted Publications</h2>
<p>These are your publications that have been blacklisted due to plagiarism concerns. You may appeal these decisions.</p>

<?php if (empty($blacklisted)): ?>
<div class="no-content">
    <p>✓ You have no blacklisted publications.</p>
</div>
<?php else: ?>
<table>
    <tr>
        <th>Publication</th>
        <th>Blacklisted Date</th>
        <th>Voting Result</th>
        <th>Appeal Status</th>
        <th>Action</th>
    </tr>
    <?php foreach ($blacklisted as $item): ?>
    <?php 
        $has_appeal = discussion_has_appeal($pdo, $item['discussion_id']);
        $is_accepted = ($item['status'] === 'accepted');
    ?>
    <tr>
        <td><?php echo htmlspecialchars($item['pub_title']); ?></td>
        <td style="text-align: center;"><?php echo htmlspecialchars($item['created_at']); ?></td>
        <td style="text-align: center;"><?php echo htmlspecialchars($item['voting_result'] ?? 'N/A'); ?></td>
        <td style="text-align: center;">
            <?php if ($is_accepted): ?>
                <span class="status-denied">✓ Accepted</span>
            <?php elseif ($has_appeal): ?>
                <span class="status-pending">Appeal Submitted</span>
            <?php else: ?>
                <span style="color: #dc3545;">⚠️ Action Required</span>
            <?php endif; ?>
        </td>
        <td class="action-links" style="text-align: center;">
            <a href="discussion_page.php?discussion_id=<?php echo $item['discussion_id']; ?>">View Discussion</a>
            <?php if (!$has_appeal && !$is_accepted): ?>
                <a href="discussion_page.php?discussion_id=<?php echo $item['discussion_id']; ?>" style="color: #dc3545; font-weight: bold;">⚠️ Take Action</a>
            <?php endif; ?>
        </td>
    </tr>
    <?php endforeach; ?>
</table>
<?php endif; ?>

<hr>

<h2>My Appeals</h2>
<p>Track the status of your appeals here.</p>

<?php if (empty($appeals)): ?>
<div class="no-content">
    <p>You have no appeals submitted yet.</p>
</div>
<?php else: ?>
<table>
    <tr>
        <th>Publication</th>
        <th>Appeal Date</th>
        <th>Status</th>
        <th>Decision</th>
        <th>Action</th>
    </tr>
    <?php foreach ($appeals as $appeal): ?>
    <tr>
        <td><?php echo htmlspecialchars($appeal['pub_title']); ?></td>
        <td style="text-align: center;"><?php echo htmlspecialchars($appeal['created_at']); ?></td>
        <td style="text-align: center;">
            <span class="status-<?php echo strtolower($appeal['status']); ?>">
                <?php echo strtoupper(htmlspecialchars($appeal['status'])); ?>
            </span>
        </td>
        <td>
            <?php if ($appeal['status'] === 'granted'): ?>
                <span class="status-granted">✓ Appeal Granted - Publication Restored</span>
            <?php elseif ($appeal['status'] === 'denied'): ?>
                <span class="status-denied">✗ Appeal Denied - Blacklist Upheld</span>
            <?php else: ?>
                <span class="status-pending">⏳ Pending Review</span>
            <?php endif; ?>
        </td>
        <td style="text-align: center;">
            <a href="discussion_page.php?discussion_id=<?php echo $appeal['discussion_id']; ?>">View Details</a>
        </td>
    </tr>
    <?php endforeach; ?>
</table>
<?php endif; ?>

<hr>

<h2>Understanding the Appeal Process</h2>
<div class="info-box">
    <ul>
        <li>If your content is blacklisted, you can file an appeal from the discussion page.</li>
        <li>Appeals are reviewed by an independent Appeals Committee.</li>
        <li>Committee members vote on whether to grant or deny your appeal.</li>
        <li>If your appeal is <strong>granted</strong>, your publication will be restored and your plagiarism strike will be removed.</li>
        <li>If your appeal is <strong>denied</strong>, the blacklist decision stands and the strike remains.</li>
        <li>You can appeal any blacklisted publication - there is no deadline to file an appeal.</li>
    </ul>
</div>

<hr>

<?php if ($success_message !== null): ?>
<div class="success-message">
    <strong>✓ Success!</strong> <?php echo htmlspecialchars($success_message); ?>
</div>
<?php endif; ?>

<?php if ($error_message !== null): ?>
<div class="error-message">
    <strong>✗ Error:</strong> <?php echo htmlspecialchars($error_message); ?>
</div>
<?php endif; ?>

<div class="nav-links">
    <a href="committees_page.php">← Back to Committees</a>
    <a href="home_page.php">← Return to Home</a>
</div>

</div><!-- end container -->
</body>
</html>