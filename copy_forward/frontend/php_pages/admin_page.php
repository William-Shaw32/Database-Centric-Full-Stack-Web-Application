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
?>

<?php
# This is the administrator page for managing users
if (session_status() === PHP_SESSION_NONE) {
    session_start();
} 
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

# Check if user is administrator
if (!is_administrator($pdo, $_SESSION['member_id'])) {
    die("Access denied. Only administrators can access this page.");
}

# Get all members
$members = get_all_members($pdo);

?>

<!DOCTYPE html>
<html>
<head>
    <title>Administrator Panel - CopyForward</title>
    <meta charset="UTF-8">
    <style>
        table {
            border-collapse: collapse;
            width: 100%;
        }
        th, td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
        }
        th {
            background-color: #4CAF50;
            color: white;
        }
        tr:nth-child(even) {
            background-color: #f2f2f2;
        }
        .role-admin {
            background-color: #ff9800;
            color: white;
            padding: 2px 8px;
            border-radius: 3px;
        }
        .role-moderator {
            background-color: #2196F3;
            color: white;
            padding: 2px 8px;
            border-radius: 3px;
        }
        .role-author {
            background-color: #4CAF50;
            color: white;
            padding: 2px 8px;
            border-radius: 3px;
        }
        .role-member {
            background-color: #9e9e9e;
            color: white;
            padding: 2px 8px;
            border-radius: 3px;
        }
        .warning-count {
            background-color: #f44336;
            color: white;
            padding: 2px 8px;
            border-radius: 3px;
        }
    </style>
</head>

<body>
<h1>Administrator Panel</h1>
<p>Welcome, <?php echo htmlspecialchars($_SESSION['pseudonym']); ?> (Administrator)</p>

<hr>

<!-- Navigation -->
<h2>Navigation</h2>
<ul>
    <li><a href="home_page.php">Home</a></li>
    <li><a href="moderation_page.php">Content Moderation</a></li>
</ul>

<hr>

<!-- Member Management Section -->
<h2>Member Management</h2>
<p>Total Members: <?php echo count($members); ?></p>

<table>
    <tr>
        <th>Pseudonym</th>
        <th>Email</th>
        <th>Role</th>
        <th>ORCID</th>
        <th>Warnings</th>
        <th>Joined</th>
        <th>Actions</th>
    </tr>
    <?php foreach ($members as $member): ?>
    <tr>
        <td><?php echo htmlspecialchars($member['pseudonym']); ?></td>
        <td><?php echo htmlspecialchars($member['email_address']); ?></td>
        <td>
            <?php 
            $role_class = 'role-' . $member['role'];
            echo "<span class='$role_class'>" . ucfirst($member['role']) . "</span>";
            ?>
        </td>
        <td><?php echo htmlspecialchars($member['orcid_id'] ?? 'N/A'); ?></td>
        <td>
            <?php if ($member['warning_count'] > 0): ?>
                <span class="warning-count"><?php echo $member['warning_count']; ?></span>
            <?php else: ?>
                0
            <?php endif; ?>
        </td>
        <td><?php echo htmlspecialchars($member['created_at']); ?></td>
        <td>
            <?php if ($member['member_id'] != $_SESSION['member_id']): ?>
                <form method="POST" action="../../backend/handlers/handle_admin.php" style="display: inline;">
                    <input type="hidden" name="action" value="change_role">
                    <input type="hidden" name="member_id" value="<?php echo $member['member_id']; ?>">
                    <select name="new_role">
                        <option value="member" <?php echo $member['role'] === 'member' ? 'selected' : ''; ?>>Member</option>
                        <option value="author" <?php echo $member['role'] === 'author' ? 'selected' : ''; ?>>Author</option>
                        <option value="moderator" <?php echo $member['role'] === 'moderator' ? 'selected' : ''; ?>>Moderator</option>
                        <!-- Note: Cannot demote/promote to administrator through this interface for security -->
                    </select>
                    <button type="submit">Update Role</button>
                </form>
            <?php else: ?>
                <em>(Current User)</em>
            <?php endif; ?>
        </td>
    </tr>
    <?php endforeach; ?>
</table>

<hr>

<h2>Role Descriptions</h2>
<ul>
    <li><span class="role-member">Member</span> - Can browse and download publications</li>
    <li><span class="role-author">Author</span> - Can also upload publications (requires ORCID)</li>
    <li><span class="role-moderator">Moderator</span> - Can review and approve/reject publications and updates</li>
    <li><span class="role-admin">Administrator</span> - Can do everything including managing user roles</li>
</ul>

<p><strong>Note:</strong> Moderators are NOT administrators. They can only moderate content, not manage users.</p>
<p><strong>Important:</strong> Any role can post publications if they have an ORCID ID.</p>

<hr>

<!-- Charity Management Section (Admin Only - Add New Charities) -->
<h2>Charity Management</h2>
<?php 
$approved_charities = get_approved_charities($pdo);
?>

<h3>Approved Charities (<?php echo count($approved_charities); ?>)</h3>
<?php if (empty($approved_charities)): ?>
    <p>No approved charities yet. Add some using the form below.</p>
<?php else: ?>
    <table>
        <tr>
            <th>Charity Name</th>
            <th>Description</th>
        </tr>
        <?php foreach ($approved_charities as $charity): ?>
        <tr>
            <td><?php echo htmlspecialchars($charity['charity_name']); ?></td>
            <td><?php echo htmlspecialchars($charity['description']); ?></td>
        </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>

<h3>Add New Charity</h3>
<form method="POST" action="../../backend/handlers/handle_admin.php">
    <input type="hidden" name="action" value="add_charity">
    <label>Charity Name: *</label><br>
    <input type="text" name="charity_name" required size="40"><br><br>
    <label>Description: *</label><br>
    <textarea name="description" required rows="3" cols="40"></textarea><br><br>
    <button type="submit">Add Charity</button>
</form>

<hr>

<!-- Messages -->
<?php
if ($success_message !== null)
    echo "<p style='color: green;'>" . htmlspecialchars($success_message) . "</p>";
if ($error_message !== null)
    echo "<p style='color: red;'>" . htmlspecialchars($error_message) . "</p>";
?>

</body>
</html>