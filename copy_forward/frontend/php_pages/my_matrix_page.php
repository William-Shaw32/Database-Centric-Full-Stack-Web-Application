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

# This page allows users to view their matrix expiry and renew it

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

# Must be logged in
if (!isset($_SESSION['member_id'])) {
    $_SESSION['error_message'] = "You must be logged in to view this page.";
    header("Location: login_page.php");
    exit;
}

require_once "../../backend/db_config/db.php";
require_once "../../backend/helpers/query_functions.php";

$member_id = $_SESSION['member_id'];
$success_message = $_SESSION['success_message'] ?? null;
$error_message = $_SESSION['error_message'] ?? null;
unset($_SESSION['success_message']);
unset($_SESSION['error_message']);

# Handle renewal request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'renew_matrix') {
        # Generate new matrix
        $new_matrix = generate_matrix_code();
        $new_expiry = get_matrix_expiry();
        
        # Update in database
        if (update_member_matrix($pdo, $member_id, $new_matrix, $new_expiry)) {
            $_SESSION['show_new_matrix'] = true;
            $_SESSION['new_matrix_code'] = $new_matrix;
            $_SESSION['new_matrix_expires'] = $new_expiry;
            $_SESSION['success_message'] = "Your matrix has been renewed successfully!";
        } else {
            $_SESSION['error_message'] = "Failed to renew matrix. Please try again.";
        }
        header("Location: my_matrix_page.php");
        exit;
    }
}

# Check if we should show the new matrix
$show_new_matrix = $_SESSION['show_new_matrix'] ?? false;
$new_matrix_code = $_SESSION['new_matrix_code'] ?? null;
$new_matrix_expires = $_SESSION['new_matrix_expires'] ?? null;

# Clear after retrieving
unset($_SESSION['show_new_matrix']);
unset($_SESSION['new_matrix_code']);
unset($_SESSION['new_matrix_expires']);

# Get current matrix info
$matrix_info = get_member_matrix($pdo, $member_id);
$matrix_expires_at = $matrix_info['matrix_expires_at'] ?? null;
$is_expired = is_matrix_expired($matrix_expires_at);

# Calculate days until expiry
$days_until_expiry = null;
$expiry_warning = false;
if ($matrix_expires_at && !$is_expired) {
    $now = new DateTime();
    $expiry = new DateTime($matrix_expires_at);
    $diff = $now->diff($expiry);
    $days_until_expiry = $diff->days;
    if ($diff->invert) {
        $days_until_expiry = 0;
    }
    # Warn if expiring within 7 days
    $expiry_warning = ($days_until_expiry <= 7);
}

# Parse new matrix for display if showing
$matrix_rows = [];
if ($show_new_matrix && $new_matrix_code) {
    $matrix_rows = explode("\n", $new_matrix_code);
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>My Verification Matrix</title>
    <meta charset="UTF-8">
    <style>
        .status-box {
            padding: 15px;
            margin: 15px 0;
            border-radius: 4px;
            max-width: 500px;
        }
        .status-ok {
            background-color: #d4edda;
            border: 1px solid #28a745;
            color: #155724;
        }
        .status-warning {
            background-color: #fff3cd;
            border: 1px solid #ffc107;
            color: #856404;
        }
        .status-expired {
            background-color: #f8d7da;
            border: 1px solid #dc3545;
            color: #721c24;
        }
        .info-box {
            background-color: #e7f3ff;
            border: 1px solid #0066cc;
            padding: 15px;
            margin: 15px 0;
            max-width: 500px;
        }
        .warning-box {
            background-color: #fff3cd;
            border: 2px solid #ffc107;
            padding: 15px;
            margin: 20px 0;
            max-width: 600px;
        }
        table {
            border-collapse: collapse;
            margin: 20px 0;
        }
        th, td {
            border: 1px solid #333;
            padding: 10px 15px;
            text-align: center;
            font-size: 18px;
        }
        th {
            background-color: #f0f0f0;
        }
        .matrix-char {
            font-weight: bold;
            font-family: monospace;
            font-size: 20px;
        }
        .renew-btn {
            background-color: #007bff;
            color: white;
            padding: 10px 20px;
            border: none;
            cursor: pointer;
            font-size: 16px;
        }
        .renew-btn:hover {
            background-color: #0056b3;
        }
        .success-message {
            color: green;
            background-color: #e6ffe6;
            padding: 10px;
            border: 1px solid green;
            margin: 10px 0;
            max-width: 500px;
        }
        .error-message {
            color: red;
            background-color: #ffe6e6;
            padding: 10px;
            border: 1px solid red;
            margin: 10px 0;
            max-width: 500px;
        }
        a {
            color: #007bff;
            text-decoration: none;
            margin-right: 20px;
        }
        a:hover {
            text-decoration: underline;
        }
        h1 {
            color: #333;
            border-bottom: 2px solid #007bff;
            padding-bottom: 10px;
        }
    </style>
</head>

<body>
<a href="home_page.php">← Back to Home</a>
<h1>My Verification Matrix</h1>

<?php if ($success_message): ?>
<div class="success-message"><?php echo htmlspecialchars($success_message); ?></div>
<?php endif; ?>

<?php if ($error_message): ?>
<div class="error-message"><?php echo htmlspecialchars($error_message); ?></div>
<?php endif; ?>

<?php if ($show_new_matrix && $new_matrix_code): ?>
<!-- Show the newly generated matrix -->
<div class="warning-box">
    <h2>Important: Save Your New Matrix!</h2>
    <p>Your matrix has been renewed. Please <strong>save this new matrix securely</strong> - you will need it to log in.</p>
    <p>We recommend printing this page or taking a screenshot and storing it safely.</p>
    <p><strong>This matrix will NOT be shown again after you leave this page!</strong></p>
</div>

<h2>Your New Verification Matrix</h2>
<p><strong>Expires on:</strong> <?php echo htmlspecialchars($new_matrix_expires); ?></p>

<table>
    <tr>
        <th></th>
        <th>1</th>
        <th>2</th>
        <th>3</th>
        <th>4</th>
        <th>5</th>
    </tr>
    <?php 
    $row_labels = ['A', 'B', 'C', 'D', 'E'];
    foreach ($matrix_rows as $index => $row): 
        $chars = str_split($row);
    ?>
    <tr>
        <th><?php echo $row_labels[$index]; ?></th>
        <?php foreach ($chars as $char): ?>
        <td class="matrix-char"><?php echo htmlspecialchars($char); ?></td>
        <?php endforeach; ?>
    </tr>
    <?php endforeach; ?>
</table>

<h3>How to Use Your Matrix</h3>
<p>When logging in, you will be asked to provide characters at specific positions.</p>
<p><strong>Example:</strong> If asked for position <strong>A3</strong>, provide the character at row A, column 3.</p>

<br>

<?php else: ?>
<!-- Show current matrix status -->
<h2>Matrix Status</h2>

<?php if ($is_expired): ?>
<div class="status-box status-expired">
    <strong>Your matrix has EXPIRED!</strong><br>
    Please renew it immediately to continue using 2FA login.
</div>
<?php elseif ($expiry_warning): ?>
<div class="status-box status-warning">
    <strong>Your matrix expires soon!</strong><br>
    Expires on: <?php echo htmlspecialchars($matrix_expires_at); ?><br>
    Days remaining: <strong><?php echo $days_until_expiry; ?></strong>
</div>
<?php else: ?>
<div class="status-box status-ok">
    <strong>✓ Your matrix is active</strong><br>
    Expires on: <?php echo htmlspecialchars($matrix_expires_at); ?><br>
    Days remaining: <strong><?php echo $days_until_expiry; ?></strong>
</div>
<?php endif; ?>

<div class="info-box">
    <h3>About Your Verification Matrix</h3>
    <p>Your verification matrix is a 5x5 grid of characters used for two-factor authentication (2FA).</p>
    <p>When you log in, you'll be asked to enter characters from specific positions on your matrix.</p>
    <p>Matrices automatically expire after <strong>30 days</strong> for security reasons.</p>
</div>

<h2>Renew Your Matrix</h2>
<p>You can renew your matrix at any time. This will generate a new 5x5 grid and invalidate your old one.</p>
<p><strong>Warning:</strong> After renewal, you must save the new matrix - your old matrix will no longer work!</p>

<form method="POST" onsubmit="return confirm('Are you sure you want to renew your matrix? Your current matrix will be invalidated immediately.');">
    <input type="hidden" name="action" value="renew_matrix">
    <button type="submit" class="renew-btn">Renew My Matrix Now</button>
</form>

<?php endif; ?>

</body>
</html>