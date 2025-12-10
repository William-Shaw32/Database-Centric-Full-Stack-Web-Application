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

# This page displays the verification matrix after account creation

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$success_message = $_SESSION['success_message'] ?? null;
$matrix_code = $_SESSION['new_matrix_code'] ?? null;
$matrix_expires = $_SESSION['new_matrix_expires'] ?? null;

# Clear the session data after retrieving
unset($_SESSION['success_message']);
unset($_SESSION['new_matrix_code']);
unset($_SESSION['new_matrix_expires']);

if ($matrix_code === null) {
    header("Location: login_page.php");
    exit;
}

# Parse matrix into rows for display
$matrix_rows = explode("\n", $matrix_code);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Account Created - Verification Matrix</title>
    <meta charset="UTF-8">
    <style>
        h1 {
            color: #333;
            border-bottom: 2px solid #007bff;
            padding-bottom: 10px;
        }
        a {
            color: #007bff;
            text-decoration: none;
            margin-right: 20px;
        }
        a:hover {
            text-decoration: underline;
        }
    </style>
</head>

<body>
<h1>Account Created Successfully!</h1>
<br>

<h2>Your Verification Matrix</h2>
<p><strong>IMPORTANT:</strong> Please save this verification matrix securely. It will be used to verify your identity.</p>
<p>This matrix will expire on: <strong><?php echo htmlspecialchars($matrix_expires); ?></strong></p>
<br>

<table border="1" cellpadding="10" cellspacing="0">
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
        <td align="center"><strong><?php echo htmlspecialchars($char); ?></strong></td>
        <?php endforeach; ?>
    </tr>
    <?php endforeach; ?>
</table>
<br>

<p>Example: If asked for position A3, provide the character at row A, column 3.</p>
<br><br>

<a href="login_page.php">Proceed to Login</a>
<br><br>

<?php
if ($success_message !== null)
    echo "<p style='color: green;'>" . htmlspecialchars($success_message) . "</p>";
?>
</body>
</html>