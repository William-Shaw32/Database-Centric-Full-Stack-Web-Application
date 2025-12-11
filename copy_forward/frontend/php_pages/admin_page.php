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

# This is the administrator page for managing users, committees, charities, and publications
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

# Check if user is administrator
if (!is_administrator($pdo, $_SESSION['member_id'])) {
    die("Access denied. Only administrators can access this page.");
}

# Get current tab
$current_tab = $_GET['tab'] ?? 'members';

# Get all data for tabs
$members = get_all_members_with_donations($pdo);
$committees = get_all_committees_with_counts($pdo);
$charities = get_all_charities($pdo);
$publications = get_all_publications_with_stats($pdo);

# Get specific member details if viewing/editing
$edit_member = null;
if (isset($_GET['edit_member'])) {
    $edit_member = get_member_details_with_donations($pdo, $_GET['edit_member']);
}

# Get specific committee details if viewing
$view_committee = null;
$committee_members = [];
if (isset($_GET['committee_id'])) {
    $view_committee = get_committee_by_id($pdo, $_GET['committee_id']);
    $committee_members = get_committee_members_admin($pdo, $_GET['committee_id']);
}

# Get specific charity details if editing
$edit_charity = null;
if (isset($_GET['edit_charity'])) {
    $edit_charity = get_charity_by_id($pdo, $_GET['edit_charity']);
}

# Get member publications if viewing
$member_publications = [];
$view_member_pubs = null;
if (isset($_GET['view_member_pubs'])) {
    $view_member_pubs = get_member_by_id($pdo, $_GET['view_member_pubs']);
    $member_publications = get_publications_by_member($pdo, $_GET['view_member_pubs']);
}

# Get specific publication for editing
$edit_publication = null;
if (isset($_GET['edit_pub'])) {
    $edit_publication = get_publication_by_id($pdo, $_GET['edit_pub']);
}

# Get member donation history if viewing
$member_donation_history = [];
$member_donations_received = [];
$view_member_donations = null;
if (isset($_GET['view_donations'])) {
    $view_member_donations = get_member_by_id($pdo, $_GET['view_donations']);
    $member_donation_history = get_member_donation_history($pdo, $_GET['view_donations']);
    $member_donations_received = get_donations_received_by_member($pdo, $_GET['view_donations']);
}

?>

<!DOCTYPE html>
<html>
<head>
    <title>Administrator Panel - CopyForward</title>
    <meta charset="UTF-8">
    <style>
        * { box-sizing: border-box; }
        body { font-family: Arial, sans-serif; margin: 20px; }
        
        /* Tab styles */
        .tabs { display: flex; border-bottom: 2px solid #4CAF50; margin-bottom: 20px; }
        .tab { padding: 10px 20px; cursor: pointer; background: #f1f1f1; border: 1px solid #ddd; 
               border-bottom: none; margin-right: 5px; text-decoration: none; color: #333; }
        .tab:hover { background: #ddd; }
        .tab.active { background: #4CAF50; color: white; }
        
        /* Table styles */
        table { border-collapse: collapse; width: 100%; margin: 10px 0; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #4CAF50; color: white; }
        tr:nth-child(even) { background-color: #f2f2f2; }
        tr:hover { background-color: #ddd; }
        
        /* Form styles */
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: bold; }
        .form-group input, .form-group select, .form-group textarea { 
            width: 100%; max-width: 400px; padding: 8px; border: 1px solid #ddd; border-radius: 4px; 
        }
        .form-group textarea { height: 100px; }
        
        /* Button styles */
        button, .btn { padding: 8px 16px; cursor: pointer; border: none; border-radius: 4px; 
                       text-decoration: none; display: inline-block; margin: 2px; }
        .btn-primary { background: #4CAF50; color: white; }
        .btn-danger { background: #f44336; color: white; }
        .btn-info { background: #2196F3; color: white; }
        .btn-warning { background: #ff9800; color: white; }
        .btn-secondary { background: #9e9e9e; color: white; }
        button:hover, .btn:hover { opacity: 0.8; }
        
        /* Badge styles */
        .badge { padding: 2px 8px; border-radius: 3px; font-size: 12px; color: white; }
        .role-administrator { background-color: #ff9800; }
        .role-moderator { background-color: #2196F3; }
        .role-author { background-color: #4CAF50; }
        .role-member { background-color: #9e9e9e; }
        .warning-badge { background-color: #f44336; }
        .status-approved { background-color: #4CAF50; }
        .status-pending { background-color: #ff9800; }
        .status-rejected { background-color: #f44336; }
        
        /* Card styles */
        .card { border: 1px solid #ddd; padding: 15px; margin: 10px 0; border-radius: 4px; }
        .card h3 { margin-top: 0; }
        
        /* Message styles */
        .success { color: green; padding: 10px; background: #e8f5e9; border-radius: 4px; margin-bottom: 15px; }
        .error { color: red; padding: 10px; background: #ffebee; border-radius: 4px; margin-bottom: 15px; }
        
        /* Modal styles */
        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; 
                 background: rgba(0,0,0,0.5); z-index: 1000; }
        .modal-content { background: white; margin: 10% auto; padding: 20px; width: 80%; 
                         max-width: 600px; border-radius: 4px; max-height: 80vh; overflow-y: auto; }
        .modal-close { float: right; font-size: 24px; cursor: pointer; }
        
        /* Section styles */
        .section { margin-bottom: 30px; }
        .section h2 { border-bottom: 2px solid #4CAF50; padding-bottom: 10px; }
        
        /* Stats box */
        .stats-box { display: inline-block; padding: 10px 20px; margin: 5px; background: #e3f2fd; 
                     border-radius: 4px; text-align: center; }
        .stats-box .number { font-size: 24px; font-weight: bold; color: #1976D2; }
        .stats-box .label { font-size: 12px; color: #666; }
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
<h1>Administrator Panel</h1>
<p>Welcome, <?php echo htmlspecialchars($_SESSION['pseudonym']); ?> (Administrator)</p>

<!-- Messages -->
<?php if ($success_message): ?>
    <div class="success"><?php echo htmlspecialchars($success_message); ?></div>
<?php endif; ?>
<?php if ($error_message): ?>
    <div class="error"><?php echo htmlspecialchars($error_message); ?></div>
<?php endif; ?>

<!-- Navigation -->
<p><a href="home_page.php">← Return to Home</a><a href="moderation_page.php">Content Moderation</a></p>

<hr>

<!-- Tabs -->
<div class="tabs">
    <a href="?tab=members" class="tab <?php echo $current_tab === 'members' ? 'active' : ''; ?>">Members</a>
    <a href="?tab=committees" class="tab <?php echo $current_tab === 'committees' ? 'active' : ''; ?>">Committees</a>
    <a href="?tab=charities" class="tab <?php echo $current_tab === 'charities' ? 'active' : ''; ?>">Charities</a>
    <a href="?tab=publications" class="tab <?php echo $current_tab === 'publications' ? 'active' : ''; ?>">Publications</a>
</div>

<!-- ============================================ -->
<!-- MEMBERS TAB -->
<!-- ============================================ -->
<?php if ($current_tab === 'members'): ?>

<?php if ($view_member_donations): ?>
<!-- View Member Donations -->
<div class="section">
    <h2>Donation History: <?php echo htmlspecialchars($view_member_donations['pseudonym']); ?></h2>
    <p><a href="?tab=members">Back to Members</a></p>
    
    <h3>Donations Made</h3>
    <?php if (empty($member_donation_history)): ?>
        <p>No donations made.</p>
    <?php else: ?>
        <table>
            <tr><th>Date</th><th>Publication</th><th>Author</th><th>Amount</th></tr>
            <?php foreach ($member_donation_history as $d): ?>
            <tr>
                <td><?php echo htmlspecialchars($d['donation_time']); ?></td>
                <td><?php echo htmlspecialchars($d['publication_title']); ?></td>
                <td><?php echo htmlspecialchars($d['author_name']); ?></td>
                <td>$<?php echo number_format($d['amount'], 2); ?></td>
            </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>
    
    <h3>Donations Received (as Author)</h3>
    <?php if (empty($member_donations_received)): ?>
        <p>No donations received.</p>
    <?php else: ?>
        <table>
            <tr><th>Date</th><th>Publication</th><th>Donor</th><th>Amount</th></tr>
            <?php foreach ($member_donations_received as $d): ?>
            <tr>
                <td><?php echo htmlspecialchars($d['donation_time']); ?></td>
                <td><?php echo htmlspecialchars($d['publication_title']); ?></td>
                <td><?php echo htmlspecialchars($d['donor_name']); ?></td>
                <td>$<?php echo number_format($d['amount'], 2); ?></td>
            </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>
</div>

<?php elseif ($view_member_pubs): ?>
<!-- View Member Publications -->
<div class="section">
    <h2>Publications by: <?php echo htmlspecialchars($view_member_pubs['pseudonym']); ?></h2>
    <p><a href="?tab=members">Back to Members</a></p>
    
    <?php if (empty($member_publications)): ?>
        <p>No publications found.</p>
    <?php else: ?>
        <table>
            <tr><th>ID</th><th>Title</th><th>Topic</th><th>Status</th><th>Downloads</th><th>Donations</th><th>Comments</th><th>Upload Date</th><th>Actions</th></tr>
            <?php foreach ($member_publications as $pub): ?>
            <tr>
                <td><?php echo $pub['pub_id']; ?></td>
                <td><?php echo htmlspecialchars($pub['title']); ?></td>
                <td><?php echo htmlspecialchars($pub['topic'] ?? 'N/A'); ?></td>
                <td><span class="badge status-<?php echo $pub['moderation_status']; ?>"><?php echo ucfirst($pub['moderation_status']); ?></span></td>
                <td><?php echo $pub['download_count']; ?></td>
                <td>$<?php echo number_format($pub['total_donations'], 2); ?></td>
                <td><?php echo $pub['comment_count']; ?></td>
                <td><?php echo htmlspecialchars($pub['upload_time']); ?></td>
                <td>
                    <a href="?tab=publications&edit_pub=<?php echo $pub['pub_id']; ?>" class="btn btn-info">Edit</a>
                    <a href="view_pub_page.php?pub_id=<?php echo $pub['pub_id']; ?>" class="btn btn-secondary">View</a>
                </td>
            </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>
</div>

<?php elseif ($edit_member): ?>
<!-- Edit Member Form -->
<div class="section">
    <h2>Edit Member: <?php echo htmlspecialchars($edit_member['pseudonym']); ?></h2>
    <p><a href="?tab=members">Back to Members</a></p>
    
    <div class="stats-box">
        <div class="number">$<?php echo number_format($edit_member['donations_this_year'], 2); ?></div>
        <div class="label">Donations This Year</div>
    </div>
    <div class="stats-box">
        <div class="number"><?php echo $edit_member['donation_count_this_year']; ?></div>
        <div class="label">Donation Count This Year</div>
    </div>
    
    <form method="POST" action="../../backend/handlers/handle_admin.php">
        <input type="hidden" name="action" value="update_member">
        <input type="hidden" name="member_id" value="<?php echo $edit_member['member_id']; ?>">
        
        <div class="form-group">
            <label>Pseudonym: *</label>
            <input type="text" name="pseudonym" value="<?php echo htmlspecialchars($edit_member['pseudonym']); ?>" required>
        </div>
        <div class="form-group">
            <label>Email: *</label>
            <input type="email" name="email_address" value="<?php echo htmlspecialchars($edit_member['email_address']); ?>" required>
        </div>
        <div class="form-group">
            <label>Full Name: *</label>
            <input type="text" name="full_name" value="<?php echo htmlspecialchars($edit_member['full_name']); ?>" required>
        </div>
        <div class="form-group">
            <label>Organization: *</label>
            <input type="text" name="organization" value="<?php echo htmlspecialchars($edit_member['organization']); ?>" required>
        </div>
        <div class="form-group">
            <label>Address: *</label>
            <textarea name="address" required><?php echo htmlspecialchars($edit_member['address']); ?></textarea>
        </div>
        <div class="form-group">
            <label>ORCID ID:</label>
            <input type="text" name="orcid_id" value="<?php echo htmlspecialchars($edit_member['orcid_id'] ?? ''); ?>">
        </div>
        <div class="form-group">
            <label>Role:</label>
            <select name="role" <?php echo $edit_member['member_id'] == $_SESSION['member_id'] ? 'disabled' : ''; ?>>
                <option value="member" <?php echo $edit_member['role'] === 'member' ? 'selected' : ''; ?>>Member</option>
                <option value="author" <?php echo $edit_member['role'] === 'author' ? 'selected' : ''; ?>>Author</option>
                <option value="moderator" <?php echo $edit_member['role'] === 'moderator' ? 'selected' : ''; ?>>Moderator</option>
                <option value="administrator" <?php echo $edit_member['role'] === 'administrator' ? 'selected' : ''; ?>>Administrator</option>
            </select>
            <?php if ($edit_member['member_id'] == $_SESSION['member_id']): ?>
                <input type="hidden" name="role" value="administrator">
                <small>(Cannot change own role)</small>
            <?php endif; ?>
        </div>
        
        <button type="submit" class="btn btn-primary">Update Member</button>
        <a href="?tab=members" class="btn btn-secondary">Cancel</a>
    </form>
</div>

<?php else: ?>
<!-- Members List -->
<div class="section">
    <h2>Member Management</h2>
    <button onclick="document.getElementById('createMemberModal').style.display='block'" class="btn btn-primary">+ Create New Member</button>
    <p>Total Members: <?php echo count($members); ?></p>
    
    <table>
        <tr>
            <th>ID</th>
            <th>Pseudonym</th>
            <th>Email</th>
            <th>Full Name</th>
            <th>Role</th>
            <th>ORCID</th>
            <th>Warnings</th>
            <th>Publications</th>
            <th>Donations (<?php echo date('Y'); ?>)</th>
            <th>Joined</th>
            <th>Actions</th>
        </tr>
        <?php foreach ($members as $member): ?>
        <tr>
            <td><?php echo $member['member_id']; ?></td>
            <td><?php echo htmlspecialchars($member['pseudonym']); ?></td>
            <td><?php echo htmlspecialchars($member['email_address']); ?></td>
            <td><?php echo htmlspecialchars($member['full_name']); ?></td>
            <td><span class="badge role-<?php echo $member['role']; ?>"><?php echo ucfirst($member['role']); ?></span></td>
            <td><?php echo htmlspecialchars($member['orcid_id'] ?? 'N/A'); ?></td>
            <td>
                <?php if ($member['warning_count'] > 0): ?>
                    <span class="badge warning-badge"><?php echo $member['warning_count']; ?></span>
                <?php else: ?>
                    0
                <?php endif; ?>
            </td>
            <td><?php echo $member['publication_count']; ?></td>
            <td>$<?php echo number_format($member['donations_this_year'], 2); ?> (<?php echo $member['donation_count_this_year']; ?>)</td>
            <td><?php echo htmlspecialchars(substr($member['created_at'], 0, 10)); ?></td>
            <td>
                <a href="?tab=members&edit_member=<?php echo $member['member_id']; ?>" class="btn btn-info">Edit</a>
                <a href="?tab=members&view_member_pubs=<?php echo $member['member_id']; ?>" class="btn btn-secondary">Pubs</a>
                <a href="?tab=members&view_donations=<?php echo $member['member_id']; ?>" class="btn btn-warning">$</a>
                <?php if ($member['member_id'] != $_SESSION['member_id'] && $member['role'] !== 'administrator'): ?>
                <form method="POST" action="../../backend/handlers/handle_admin.php" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this member?');">
                    <input type="hidden" name="action" value="delete_member">
                    <input type="hidden" name="member_id" value="<?php echo $member['member_id']; ?>">
                    <button type="submit" class="btn btn-danger">Delete</button>
                </form>
                <?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>
</div>

<!-- Create Member Modal -->
<div id="createMemberModal" class="modal">
    <div class="modal-content">
        <span class="modal-close" onclick="document.getElementById('createMemberModal').style.display='none'">&times;</span>
        <h2>Create New Member</h2>
        <form method="POST" action="../../backend/handlers/handle_admin.php">
            <input type="hidden" name="action" value="create_member">
            
            <div class="form-group">
                <label>Pseudonym: *</label>
                <input type="text" name="pseudonym" required>
            </div>
            <div class="form-group">
                <label>Email: *</label>
                <input type="email" name="email_address" required>
            </div>
            <div class="form-group">
                <label>Password: *</label>
                <input type="password" name="password" required>
            </div>
            <div class="form-group">
                <label>Full Name: *</label>
                <input type="text" name="full_name" required>
            </div>
            <div class="form-group">
                <label>Organization: *</label>
                <input type="text" name="organization" required>
            </div>
            <div class="form-group">
                <label>Address: *</label>
                <textarea name="address" required></textarea>
            </div>
            <div class="form-group">
                <label>Recovery Email: *</label>
                <input type="email" name="recovery_email" required>
            </div>
            <div class="form-group">
                <label>ORCID ID:</label>
                <input type="text" name="orcid_id">
            </div>
            <div class="form-group">
                <label>Role:</label>
                <select name="role">
                    <option value="member">Member</option>
                    <option value="author">Author</option>
                    <option value="moderator">Moderator</option>
                </select>
            </div>
            
            <button type="submit" class="btn btn-primary">Create Member</button>
            <button type="button" class="btn btn-secondary" onclick="document.getElementById('createMemberModal').style.display='none'">Cancel</button>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- ============================================ -->
<!-- COMMITTEES TAB -->
<!-- ============================================ -->
<?php elseif ($current_tab === 'committees'): ?>

<?php if ($view_committee): ?>
<!-- View Committee Details -->
<div class="section">
    <h2>Committee: <?php echo htmlspecialchars($view_committee['committee_name']); ?></h2>
    <p><a href="?tab=committees">Back to Committees</a></p>
    
    <div class="card">
        <p><strong>Description:</strong> <?php echo htmlspecialchars($view_committee['description']); ?></p>
        <p><strong>Members:</strong> <?php echo count($committee_members); ?></p>
    </div>
    
    <h3>Committee Members</h3>
    <?php if (empty($committee_members)): ?>
        <p>No members in this committee.</p>
    <?php else: ?>
        <table>
            <tr><th>Member</th><th>Email</th><th>Actions</th></tr>
            <?php foreach ($committee_members as $cm): ?>
            <tr>
                <td><?php echo htmlspecialchars($cm['pseudonym']); ?></td>
                <td><?php echo htmlspecialchars($cm['email_address']); ?></td>
                <td>
                    <form method="POST" action="../../backend/handlers/handle_admin.php" style="display:inline;">
                        <input type="hidden" name="action" value="remove_committee_member">
                        <input type="hidden" name="committee_id" value="<?php echo $view_committee['committee_id']; ?>">
                        <input type="hidden" name="member_id" value="<?php echo $cm['member_id']; ?>">
                        <button type="submit" class="btn btn-danger">Remove</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>
    
    <h3>Add Member to Committee</h3>
    <form method="POST" action="../../backend/handlers/handle_admin.php">
        <input type="hidden" name="action" value="add_committee_member">
        <input type="hidden" name="committee_id" value="<?php echo $view_committee['committee_id']; ?>">
        <select name="member_id" required>
            <option value="">Select Member</option>
            <?php foreach ($members as $m): ?>
                <option value="<?php echo $m['member_id']; ?>"><?php echo htmlspecialchars($m['pseudonym']); ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-primary">Add Member</button>
    </form>
</div>

<?php else: ?>
<!-- Committees List -->
<div class="section">
    <h2>Committee Management</h2>
    <button onclick="document.getElementById('createCommitteeModal').style.display='block'" class="btn btn-primary">+ Create New Committee</button>
    <p>Total Committees: <?php echo count($committees); ?></p>
    
    <?php if (empty($committees)): ?>
        <p>No committees found.</p>
    <?php else: ?>
        <table>
            <tr><th>ID</th><th>Name</th><th>Description</th><th>Members</th><th>Actions</th></tr>
            <?php foreach ($committees as $committee): ?>
            <tr>
                <td><?php echo $committee['committee_id']; ?></td>
                <td><?php echo htmlspecialchars($committee['committee_name']); ?></td>
                <td><?php echo htmlspecialchars(substr($committee['description'], 0, 100)); ?>...</td>
                <td><?php echo $committee['member_count']; ?></td>
                <td>
                    <a href="?tab=committees&committee_id=<?php echo $committee['committee_id']; ?>" class="btn btn-info">View/Manage</a>
                    <button onclick="editCommittee(<?php echo $committee['committee_id']; ?>, '<?php echo addslashes($committee['committee_name']); ?>', '<?php echo addslashes($committee['description']); ?>')" class="btn btn-warning">Edit</button>
                    <form method="POST" action="../../backend/handlers/handle_admin.php" style="display:inline;" onsubmit="return confirm('Delete this committee?');">
                        <input type="hidden" name="action" value="delete_committee">
                        <input type="hidden" name="committee_id" value="<?php echo $committee['committee_id']; ?>">
                        <input type="hidden" name="redirect" value="../../frontend/php_pages/admin_page.php?tab=committees">
                        <button type="submit" class="btn btn-danger">Delete</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>
</div>

<!-- Create Committee Modal -->
<div id="createCommitteeModal" class="modal">
    <div class="modal-content">
        <span class="modal-close" onclick="document.getElementById('createCommitteeModal').style.display='none'">&times;</span>
        <h2>Create New Committee</h2>
        <form method="POST" action="../../backend/handlers/handle_admin.php">
            <input type="hidden" name="action" value="create_committee">
            <input type="hidden" name="redirect" value="../../frontend/php_pages/admin_page.php?tab=committees">
            
            <div class="form-group">
                <label>Committee Name: *</label>
                <input type="text" name="committee_name" required>
            </div>
            <div class="form-group">
                <label>Description: *</label>
                <textarea name="description" required></textarea>
            </div>
            
            <button type="submit" class="btn btn-primary">Create Committee</button>
            <button type="button" class="btn btn-secondary" onclick="document.getElementById('createCommitteeModal').style.display='none'">Cancel</button>
        </form>
    </div>
</div>

<!-- Edit Committee Modal -->
<div id="editCommitteeModal" class="modal">
    <div class="modal-content">
        <span class="modal-close" onclick="document.getElementById('editCommitteeModal').style.display='none'">&times;</span>
        <h2>Edit Committee</h2>
        <form method="POST" action="../../backend/handlers/handle_admin.php">
            <input type="hidden" name="action" value="update_committee">
            <input type="hidden" name="committee_id" id="edit_committee_id">
            <input type="hidden" name="redirect" value="../../frontend/php_pages/admin_page.php?tab=committees">
            
            <div class="form-group">
                <label>Committee Name: *</label>
                <input type="text" name="committee_name" id="edit_committee_name" required>
            </div>
            <div class="form-group">
                <label>Description: *</label>
                <textarea name="description" id="edit_committee_description" required></textarea>
            </div>
            
            <button type="submit" class="btn btn-primary">Update Committee</button>
            <button type="button" class="btn btn-secondary" onclick="document.getElementById('editCommitteeModal').style.display='none'">Cancel</button>
        </form>
    </div>
</div>

<script>
function editCommittee(id, name, description) {
    document.getElementById('edit_committee_id').value = id;
    document.getElementById('edit_committee_name').value = name;
    document.getElementById('edit_committee_description').value = description;
    document.getElementById('editCommitteeModal').style.display = 'block';
}
</script>
<?php endif; ?>

<!-- ============================================ -->
<!-- CHARITIES TAB -->
<!-- ============================================ -->
<?php elseif ($current_tab === 'charities'): ?>

<div class="section">
    <h2>Charitable Organizations Management</h2>
    <button onclick="document.getElementById('createCharityModal').style.display='block'" class="btn btn-primary">+ Create New Charity</button>
    <p>Total Charities: <?php echo count($charities); ?></p>
    
    <?php if (empty($charities)): ?>
        <p>No charitable organizations found.</p>
    <?php else: ?>
        <table>
            <tr><th>ID</th><th>Name</th><th>Description</th><th>Actions</th></tr>
            <?php foreach ($charities as $charity): ?>
            <tr>
                <td><?php echo $charity['charity_id']; ?></td>
                <td><?php echo htmlspecialchars($charity['charity_name']); ?></td>
                <td><?php echo htmlspecialchars($charity['description']); ?></td>
                <td>
                    <button onclick="editCharity(<?php echo $charity['charity_id']; ?>, '<?php echo addslashes($charity['charity_name']); ?>', '<?php echo addslashes($charity['description']); ?>')" class="btn btn-warning">Edit</button>
                    <form method="POST" action="../../backend/handlers/handle_admin.php" style="display:inline;" onsubmit="return confirm('Delete this charity?');">
                        <input type="hidden" name="action" value="delete_charity">
                        <input type="hidden" name="charity_id" value="<?php echo $charity['charity_id']; ?>">
                        <input type="hidden" name="redirect" value="../../frontend/php_pages/admin_page.php?tab=charities">
                        <button type="submit" class="btn btn-danger">Delete</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>
</div>

<!-- Create Charity Modal -->
<div id="createCharityModal" class="modal">
    <div class="modal-content">
        <span class="modal-close" onclick="document.getElementById('createCharityModal').style.display='none'">&times;</span>
        <h2>Create New Charitable Organization</h2>
        <form method="POST" action="../../backend/handlers/handle_admin.php">
            <input type="hidden" name="action" value="create_charity">
            <input type="hidden" name="redirect" value="../../frontend/php_pages/admin_page.php?tab=charities">
            
            <div class="form-group">
                <label>Charity Name: *</label>
                <input type="text" name="charity_name" required>
            </div>
            <div class="form-group">
                <label>Description: *</label>
                <textarea name="description" required></textarea>
            </div>
            
            <button type="submit" class="btn btn-primary">Create Charity</button>
            <button type="button" class="btn btn-secondary" onclick="document.getElementById('createCharityModal').style.display='none'">Cancel</button>
        </form>
    </div>
</div>

<!-- Edit Charity Modal -->
<div id="editCharityModal" class="modal">
    <div class="modal-content">
        <span class="modal-close" onclick="document.getElementById('editCharityModal').style.display='none'">&times;</span>
        <h2>Edit Charitable Organization</h2>
        <form method="POST" action="../../backend/handlers/handle_admin.php">
            <input type="hidden" name="action" value="update_charity">
            <input type="hidden" name="charity_id" id="edit_charity_id">
            <input type="hidden" name="redirect" value="../../frontend/php_pages/admin_page.php?tab=charities">
            
            <div class="form-group">
                <label>Charity Name: *</label>
                <input type="text" name="charity_name" id="edit_charity_name" required>
            </div>
            <div class="form-group">
                <label>Description: *</label>
                <textarea name="description" id="edit_charity_description" required></textarea>
            </div>
            
            <button type="submit" class="btn btn-primary">Update Charity</button>
            <button type="button" class="btn btn-secondary" onclick="document.getElementById('editCharityModal').style.display='none'">Cancel</button>
        </form>
    </div>
</div>

<script>
function editCharity(id, name, description) {
    document.getElementById('edit_charity_id').value = id;
    document.getElementById('edit_charity_name').value = name;
    document.getElementById('edit_charity_description').value = description;
    document.getElementById('editCharityModal').style.display = 'block';
}
</script>

<!-- ============================================ -->
<!-- PUBLICATIONS TAB -->
<!-- ============================================ -->
<?php elseif ($current_tab === 'publications'): ?>

<?php if ($edit_publication): ?>
<!-- Edit Publication -->
<div class="section">
    <h2>Edit Publication</h2>
    <p><a href="?tab=publications">Back to Publications</a></p>
    
    <form method="POST" action="../../backend/handlers/handle_admin.php">
        <input type="hidden" name="action" value="update_publication">
        <input type="hidden" name="pub_id" value="<?php echo $edit_publication['pub_id']; ?>">
        <input type="hidden" name="redirect" value="../../frontend/php_pages/admin_page.php?tab=publications">
        
        <div class="form-group">
            <label>Title: *</label>
            <input type="text" name="title" value="<?php echo htmlspecialchars($edit_publication['title']); ?>" required style="width:100%;">
        </div>
        <div class="form-group">
            <label>Topic:</label>
            <input type="text" name="topic" value="<?php echo htmlspecialchars($edit_publication['topic'] ?? ''); ?>" style="width:100%;">
        </div>
        <div class="form-group">
            <label>Content: *</label>
            <textarea name="content" required style="width:100%; height:300px;"><?php echo htmlspecialchars($edit_publication['content']); ?></textarea>
        </div>
        <div class="form-group">
            <label>Moderation Status:</label>
            <select name="moderation_status">
                <option value="pending" <?php echo $edit_publication['moderation_status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                <option value="approved" <?php echo $edit_publication['moderation_status'] === 'approved' ? 'selected' : ''; ?>>Approved</option>
                <option value="rejected" <?php echo $edit_publication['moderation_status'] === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
            </select>
        </div>
        
        <button type="submit" class="btn btn-primary">Update Publication</button>
        <a href="?tab=publications" class="btn btn-secondary">Cancel</a>
    </form>
</div>

<?php else: ?>
<!-- Publications List -->
<div class="section">
    <h2>Publication Management</h2>
    <p>Total Publications: <?php echo count($publications); ?></p>
    
    <!-- Filter by status -->
    <p>
        Filter: 
        <a href="?tab=publications">All</a> | 
        <a href="?tab=publications&status=approved">Approved</a> | 
        <a href="?tab=publications&status=pending">Pending</a> | 
        <a href="?tab=publications&status=rejected">Rejected</a>
    </p>
    
    <?php 
    $status_filter = $_GET['status'] ?? null;
    $filtered_pubs = $publications;
    if ($status_filter) {
        $filtered_pubs = array_filter($publications, fn($p) => $p['moderation_status'] === $status_filter);
    }
    ?>
    
    <?php if (empty($filtered_pubs)): ?>
        <p>No publications found.</p>
    <?php else: ?>
        <table>
            <tr>
                <th>ID</th>
                <th>Title</th>
                <th>Author</th>
                <th>Topic</th>
                <th>Status</th>
                <th>Downloads</th>
                <th>Donations</th>
                <th>Comments</th>
                <th>Upload Date</th>
                <th>Actions</th>
            </tr>
            <?php foreach ($filtered_pubs as $pub): ?>
            <tr>
                <td><?php echo $pub['pub_id']; ?></td>
                <td><?php echo htmlspecialchars(substr($pub['title'], 0, 40)); ?><?php echo strlen($pub['title']) > 40 ? '...' : ''; ?></td>
                <td><?php echo htmlspecialchars($pub['author_name'] ?? 'Unknown'); ?></td>
                <td><?php echo htmlspecialchars($pub['topic'] ?? 'N/A'); ?></td>
                <td><span class="badge status-<?php echo $pub['moderation_status']; ?>"><?php echo ucfirst($pub['moderation_status']); ?></span></td>
                <td><?php echo $pub['download_count']; ?></td>
                <td>$<?php echo number_format($pub['total_donations'], 2); ?></td>
                <td><?php echo $pub['comment_count']; ?></td>
                <td><?php echo htmlspecialchars(substr($pub['upload_time'], 0, 10)); ?></td>
                <td>
                    <a href="view_pub_page.php?pub_id=<?php echo $pub['pub_id']; ?>" class="btn btn-secondary">View</a>
                    <a href="?tab=publications&edit_pub=<?php echo $pub['pub_id']; ?>" class="btn btn-info">Edit</a>
                    <form method="POST" action="../../backend/handlers/handle_admin.php" style="display:inline;" onsubmit="return confirm('Delete this publication and all related data?');">
                        <input type="hidden" name="action" value="delete_publication">
                        <input type="hidden" name="pub_id" value="<?php echo $pub['pub_id']; ?>">
                        <input type="hidden" name="redirect" value="../../frontend/php_pages/admin_page.php?tab=publications">
                        <button type="submit" class="btn btn-danger">Delete</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>
</div>
<?php endif; ?>

<?php endif; ?>

<hr>

<h2>Role Descriptions</h2>
<ul>
    <li><span class="badge role-member">Member</span> - Can browse and download publications</li>
    <li><span class="badge role-author">Author</span> - Can also upload publications (requires ORCID)</li>
    <li><span class="badge role-moderator">Moderator</span> - Can review and approve/reject publications and updates</li>
    <li><span class="badge role-administrator">Administrator</span> - Can do everything including managing users, committees, charities, and publications</li>
</ul>

<script>
// Close modals when clicking outside
window.onclick = function(event) {
    if (event.target.classList.contains('modal')) {
        event.target.style.display = 'none';
    }
}
</script>

</body>
</html>