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

# This page displays the renewed verification matrix when it expires

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

# Must be logged in
if (!isset($_SESSION['member_id'])) {
    header("Location: login_page.php");
    exit;
}

# Check for renewed matrix data
$matrix_code = $_SESSION['new_matrix_code'] ?? null;
$matrix_expires = $_SESSION['new_matrix_expires'] ?? null;

# Clear the session data after retrieving
unset($_SESSION['matrix_renewed']);
unset($_SESSION['new_matrix_code']);
unset($_SESSION['new_matrix_expires']);

if ($matrix_code === null) {
    header("Location: home_page.php");
    exit;
}

# Parse matrix into rows for display
$matrix_rows = explode("\n", $matrix_code);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Matrix Renewed - Verification Matrix</title>
    <meta charset="UTF-8">
    <style>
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
        .expiry-info {
            background-color: #d4edda;
            border: 1px solid #28a745;
            padding: 10px;
            margin: 15px 0;
            max-width: 400px;
        }
    </style>
</head>

<body>
<h1>Your Verification Matrix Has Been Renewed</h1>
<br>

<div class="warning-box">
    <h2>⚠️ Important Notice</h2>
    <p>Your previous verification matrix has <strong>expired</strong> and a new one has been generated.</p>
    <p>Please <strong>save this new matrix securely</strong> - you will need it to log in to your account.</p>
    <p>We recommend printing this page or taking a screenshot and storing it safely.</p>
</div>

<h2>Your New Verification Matrix</h2>

<div class="expiry-info">
    <strong>This matrix will expire on:</strong> <?php echo htmlspecialchars($matrix_expires); ?>
    <br>
    <small>(After this date, a new matrix will be generated automatically on your next login)</small>
</div>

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

<br>
<h3>How to Use Your Matrix</h3>
<p>When logging in, you will be asked to provide characters at specific positions.</p>
<p><strong>Example:</strong> If asked for position <strong>A3</strong>, provide the character at row A, column 3.</p>
<p>In the matrix above, position A3 would be: <strong class="matrix-char"><?php 
    $chars = str_split($matrix_rows[0]);
    echo htmlspecialchars($chars[2] ?? '?'); 
?></strong></p>

<br><br>

<p><strong>I have saved my new matrix.</strong></p>
<a href="home_page.php"><button>Continue to Home Page</button></a>

<br><br>
<hr>
<p><small>For security reasons, this matrix will not be shown again. If you lose it, please contact an administrator.</small></p>

</body>
</html>