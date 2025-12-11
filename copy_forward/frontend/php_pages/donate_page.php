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

# This is the donation page where members can donate to publications
# Donations are allocated between: children's charity (min 60%), CFP, and the author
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
$pub_id = $_GET['pub_id'] ?? null;

# Get publication details if pub_id provided
$publication = null;
$author = null;
if ($pub_id !== null) {
    $publication = get_publication_by_id($pdo, $pub_id);
    if ($publication) {
        $author_query = $pdo->prepare("SELECT pseudonym FROM members WHERE member_id = ?");
        $author_query->execute([$publication['author_id']]);
        $author = $author_query->fetch(PDO::FETCH_ASSOC);
    }
}

# Get approved charities
$charities = get_approved_charities($pdo);

# Get download limit info
$download_info = get_download_limit_info($pdo, $member_id);

# Get all approved publications for dropdown (when no specific pub_id)
$all_publications = [];
if ($pub_id === null) {
    $all_publications = get_approved_publications($pdo);
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Make a Donation - CopyForward</title>
    <meta charset="UTF-8">
    <style>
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
        h2 {
            color: #333;
            border-bottom: 2px solid #007bff;
            padding-bottom: 10px;
        }
        .allocation-section {
            background-color: #f5f5f5;
            padding: 15px;
            margin: 15px 0;
            border-radius: 5px;
        }
        .slider-container {
            margin: 10px 0;
        }
        .slider-container label {
            display: inline-block;
            width: 150px;
        }
        .slider-container input[type="range"] {
            width: 200px;
        }
        .percentage-display {
            display: inline-block;
            width: 60px;
            text-align: right;
        }
        .amount-display {
            display: inline-block;
            width: 80px;
            color: #4CAF50;
            font-weight: bold;
        }
        .total-row {
            border-top: 2px solid #333;
            padding-top: 10px;
            margin-top: 10px;
            font-weight: bold;
        }
        .benefit-badge {
            background-color: #4CAF50;
            color: white;
            padding: 5px 10px;
            border-radius: 3px;
            font-size: 14px;
        }
        .info-box {
        background-color: #f5f5f5;   
        padding: 20px;
        margin-bottom: 30px;
        }
        .info-title {
            border-left: 5px solid #4a90e2;   
            padding-left: 10px;
            margin-top: 0;
            margin-bottom: 15px;
            font-size: 20px;
            font-weight: bold;
        }
        .info-list {
            margin: 0;
            padding-left: 20px;
            font-size: 18px;
        }
    </style>
</head>

<body>

<a href="home_page.php">← Return to Home</a>
<?php if ($pub_id): ?>
<a href="view_pub_page.php?pub_id=<?php echo $pub_id; ?>">Back to Publication</a>
<?php endif; ?>

<h1>Make a Donation</h1>
<p>Welcome, <?php echo htmlspecialchars($_SESSION['pseudonym']); ?></p>

<div class="info-box">
    <h3 class="info-title">Benefits of Donating</h3>
    <ul class="info-list">
        <li><strong>Daily Downloads:</strong> Contributors can download <strong>1 publication per day</strong> (instead of 1 per week)</li>
        <li><strong>Support Authors:</strong> Help authors continue creating great content</li>
        <li><strong>Help Children:</strong> At least 60% goes to children's charities</li>
        <li><strong>Support CFP:</strong> Help keep CopyForward running</li>
    </ul>
    
    <?php if ($download_info['has_contributed']): ?>
        <p><span class="benefit-badge">✓ You are a contributor!</span> You have daily download privileges.</p>
    <?php else: ?>
        <p><em>You currently have weekly download limits. Make a donation to unlock daily downloads for a year!</em></p>
    <?php endif; ?>
</div>

<br>

<?php if ($publication): ?>
<h2>Donating to: <?php echo htmlspecialchars($publication['title']); ?></h2>
<p><strong>Author:</strong> <?php echo htmlspecialchars($author['pseudonym'] ?? 'Unknown'); ?></p>
<p><strong>Topic:</strong> <?php echo htmlspecialchars($publication['topic'] ?? 'N/A'); ?></p>
<br>
<?php endif; ?>

<h2>Donation Form</h2>

<form method="POST" action="../../backend/handlers/handle_donation.php" id="donationForm">
    <input type="hidden" name="action" value="donate">
    <?php if ($pub_id && $publication): ?>
    <input type="hidden" name="pub_id" value="<?php echo htmlspecialchars($pub_id); ?>">
    <?php else: ?>
    <h3>Select a Publication to Support *</h3>
    <?php if (empty($all_publications)): ?>
        <p style="color: orange;">No publications available yet.</p>
    <?php else: ?>
        <select name="pub_id" id="pub_id_select" required>
            <option value="">-- Select a Publication --</option>
            <?php foreach ($all_publications as $pub): ?>
                <option value="<?php echo $pub['pub_id']; ?>">
                    <?php echo htmlspecialchars($pub['title']); ?> - by <?php echo htmlspecialchars($pub['author_name'] ?? 'Unknown'); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <br><br>
    <?php endif; ?>
    <?php endif; ?>
    
    <h3>1. Donation Amount</h3>
    <label for="amount">Amount ($): *</label><br>
    <input type="number" id="amount" name="amount" min="1" step="0.01" value="10.00" required 
           onchange="updateAmounts()" oninput="updateAmounts()">
    <br><br>
    
    <h3>2. Select a Children's Charity *</h3>
    <p><em>At least 60% of your donation will go to this charity.</em></p>
    
    <?php if (empty($charities)): ?>
        <p style="color: orange;">No charities available yet. Please suggest one below or contact an administrator.</p>
        <input type="hidden" name="charity_id" value="">
    <?php else: ?>
        <select name="charity_id" id="charity_id" required>
            <option value="">-- Select a Charity --</option>
            <?php foreach ($charities as $charity): ?>
                <option value="<?php echo $charity['charity_id']; ?>">
                    <?php echo htmlspecialchars($charity['charity_name']); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <br><br>
    <?php endif; ?>
    
    <div class="allocation-section">
        <h3>3. Allocation Percentages</h3>
        <p>Decide how to split your donation. <strong>Minimum 60% must go to the children's charity.</strong></p>
        
        <div class="slider-container">
            <label for="charity_percent">Children's Charity:</label>
            <input type="range" id="charity_percent" name="charity_percent" min="60" max="100" value="60" 
                   oninput="adjustPercentages('charity')">
            <span class="percentage-display" id="charity_percent_display">60%</span>
            <span class="amount-display" id="charity_amount_display">$6.00</span>
        </div>
        
        <div class="slider-container">
            <label for="cfp_percent">CFP (Platform):</label>
            <input type="range" id="cfp_percent" name="cfp_percent" min="0" max="40" value="20" 
                   oninput="adjustPercentages('cfp')">
            <span class="percentage-display" id="cfp_percent_display">20%</span>
            <span class="amount-display" id="cfp_amount_display">$2.00</span>
        </div>
        
        <div class="slider-container">
            <label for="author_percent">Author:</label>
            <input type="range" id="author_percent" name="author_percent" min="0" max="40" value="20" 
                   oninput="adjustPercentages('author')">
            <span class="percentage-display" id="author_percent_display">20%</span>
            <span class="amount-display" id="author_amount_display">$2.00</span>
        </div>
        
        <div class="total-row">
            <span style="display: inline-block; width: 150px;">Total:</span>
            <span id="total_percent">100%</span>
            <span style="margin-left: 60px;" id="total_amount">$10.00</span>
        </div>
    </div>
    
    <br>
    <?php 
    $has_publications = ($pub_id && $publication) || !empty($all_publications);
    $can_donate = $has_publications && !empty($charities);
    ?>
    <?php if ($can_donate): ?>
        <button type="submit" style="padding: 10px 30px; font-size: 16px; background-color: #4CAF50; color: white; border: none; cursor: pointer;">
            Complete Donation
        </button>
    <?php else: ?>
        <button type="submit" disabled style="padding: 10px 30px; font-size: 16px;">
            <?php 
            if (empty($charities)) {
                echo 'No Charities Available';
            } elseif (!$has_publications) {
                echo 'No Publications Available';
            } else {
                echo 'Cannot Donate';
            }
            ?>
        </button>
    <?php endif; ?>
    
    <!-- Error/Success Messages for Donation -->
    <?php if ($error_message !== null): ?>
        <p style="color: red; margin-top: 10px;"><strong><?php echo htmlspecialchars($error_message); ?></strong></p>
    <?php endif; ?>
    <?php if ($success_message !== null): ?>
        <p style="color: green; margin-top: 10px;"><strong><?php echo htmlspecialchars($success_message); ?></strong></p>
    <?php endif; ?>
</form>

<br>

<div class="suggest-section">
    <h2>Suggest a New Children's Charity</h2>
    <p>Don't see your preferred charity? Suggest one for CFP to add to the list!</p>
    
    <form method="POST" action="../../backend/handlers/handle_donation.php">
        <input type="hidden" name="action" value="suggest_charity">
        <?php if ($pub_id): ?>
        <input type="hidden" name="pub_id" value="<?php echo htmlspecialchars($pub_id); ?>">
        <?php endif; ?>
        
        <label for="charity_name">Charity Name: *</label><br>
        <input type="text" name="charity_name" id="charity_name" required size="40"><br><br>
        
        <label for="description">Description: *</label><br>
        <textarea name="description" id="description" required rows="3" cols="40" 
                  placeholder="Brief description of the charity and its mission..."></textarea><br><br>
        
        <button type="submit">Submit Suggestion</button>
    </form>
</div>

<br>

<script>
function adjustPercentages(changed) {
    let charityPercent = parseInt(document.getElementById('charity_percent').value);
    let cfpPercent = parseInt(document.getElementById('cfp_percent').value);
    let authorPercent = parseInt(document.getElementById('author_percent').value);
    
    // Charity must be at least 60%
    if (charityPercent < 60) {
        charityPercent = 60;
        document.getElementById('charity_percent').value = 60;
    }
    
    // Calculate remaining for non-charity
    let remaining = 100 - charityPercent;
    
    if (changed === 'charity') {
        // When charity changes, proportionally adjust others
        let otherTotal = cfpPercent + authorPercent;
        if (otherTotal > remaining) {
            let ratio = remaining / otherTotal;
            cfpPercent = Math.floor(cfpPercent * ratio);
            authorPercent = remaining - cfpPercent;
        }
    } else if (changed === 'cfp') {
        // Adjust author to compensate
        authorPercent = remaining - cfpPercent;
        if (authorPercent < 0) {
            authorPercent = 0;
            cfpPercent = remaining;
        }
    } else if (changed === 'author') {
        // Adjust cfp to compensate
        cfpPercent = remaining - authorPercent;
        if (cfpPercent < 0) {
            cfpPercent = 0;
            authorPercent = remaining;
        }
    }
    
    // Update sliders and max values
    document.getElementById('cfp_percent').value = cfpPercent;
    document.getElementById('cfp_percent').max = remaining;
    document.getElementById('author_percent').value = authorPercent;
    document.getElementById('author_percent').max = remaining;
    
    // Update displays
    updateDisplays(charityPercent, cfpPercent, authorPercent);
}

function updateDisplays(charityPercent, cfpPercent, authorPercent) {
    let amount = parseFloat(document.getElementById('amount').value) || 0;
    
    document.getElementById('charity_percent_display').textContent = charityPercent + '%';
    document.getElementById('cfp_percent_display').textContent = cfpPercent + '%';
    document.getElementById('author_percent_display').textContent = authorPercent + '%';
    
    let charityAmount = (amount * charityPercent / 100).toFixed(2);
    let cfpAmount = (amount * cfpPercent / 100).toFixed(2);
    let authorAmount = (amount * authorPercent / 100).toFixed(2);
    
    document.getElementById('charity_amount_display').textContent = '$' + charityAmount;
    document.getElementById('cfp_amount_display').textContent = '$' + cfpAmount;
    document.getElementById('author_amount_display').textContent = '$' + authorAmount;
    
    let total = charityPercent + cfpPercent + authorPercent;
    document.getElementById('total_percent').textContent = total + '%';
    document.getElementById('total_amount').textContent = '$' + amount.toFixed(2);
}

function updateAmounts() {
    let charityPercent = parseInt(document.getElementById('charity_percent').value);
    let cfpPercent = parseInt(document.getElementById('cfp_percent').value);
    let authorPercent = parseInt(document.getElementById('author_percent').value);
    updateDisplays(charityPercent, cfpPercent, authorPercent);
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    adjustPercentages('charity');
});
</script>

</body>
</html>