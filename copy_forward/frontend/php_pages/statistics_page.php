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

# This is the frontend php file for the CFP Statistics page
# Displays various statistics about platform usage

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once "../../backend/db_config/db.php";
require_once "../../backend/helpers/query_functions.php";

# Check if statistics feature is enabled
$stats_enabled = is_statistics_enabled();

# Get the selected year filter (default to current year)
$current_year = date('Y');
$selected_year = isset($_GET['year']) ? (int)$_GET['year'] : $current_year;

# Get available years for filtering
$available_years = get_available_statistics_years($pdo);
if (empty($available_years)) {
    $available_years = [$current_year];
}

# ============================================
# GATHER ALL STATISTICS DATA
# ============================================

# 1. Growth and Usage of Content - Publications count by year/month
$content_growth = get_content_growth_statistics($pdo);

# 2. Annual Access Statistics (Downloads per year)
$annual_access = get_annual_access_statistics($pdo);

# 3. Access by Countries (based on organization/address)
$access_by_country = get_access_by_country_statistics($pdo, $selected_year);

# 4. Access by Authors (downloads of their publications)
$access_by_author = get_access_by_author_statistics($pdo, $selected_year);

# 5. Most Downloaded Authors - Ranked
$top_authors = get_top_downloaded_authors($pdo, 10);

# 6. Most Downloaded Titles
$top_titles = get_top_downloaded_publications($pdo, 10);

# Additional useful statistics
$total_publications = get_total_publications_count($pdo);
$total_downloads = get_total_downloads_count($pdo);
$total_members = get_total_members_count($pdo);
$total_donations = get_total_donations_amount($pdo);

?>

<!DOCTYPE html>
<html>
<head>
    <title>CFP Statistics - CopyForward</title>
    <meta charset="UTF-8">
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
            background-color: #f5f5f5;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
        }
        h1 {
            color: #333;
            border-bottom: 2px solid #007bff;
            padding-bottom: 10px;
        }
        h2 {
            color: #555;
            margin-top: 30px;
            border-left: 4px solid #007bff;
            padding-left: 10px;
        }
        .stats-disabled {
            background-color: #fff3cd;
            border: 1px solid #ffc107;
            color: #856404;
            padding: 20px;
            margin: 20px 0;
            border-radius: 5px;
        }
        .overview-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin: 20px 0;
        }
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            text-align: center;
        }
        .stat-card .number {
            font-size: 2.5em;
            font-weight: bold;
            color: #007bff;
        }
        .stat-card .label {
            color: #666;
            margin-top: 10px;
        }
        .section {
            background: white;
            padding: 20px;
            margin: 20px 0;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }
        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        th {
            background-color: #f8f9fa;
            font-weight: bold;
            color: #333;
        }
        tr:hover {
            background-color: #f5f5f5;
        }
        .rank {
            font-weight: bold;
            color: #007bff;
            width: 50px;
        }
        .rank-1 { color: gold; }
        .rank-2 { color: silver; }
        .rank-3 { color: #cd7f32; }
        .year-filter {
            margin: 20px 0;
            padding: 15px;
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .year-filter select {
            padding: 8px 15px;
            font-size: 16px;
            border: 1px solid #ddd;
            border-radius: 4px;
            margin-left: 10px;
        }
        .year-filter button {
            padding: 8px 20px;
            background-color: #007bff;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            margin-left: 10px;
        }
        .year-filter button:hover {
            background-color: #0056b3;
        }
        .bar-chart {
            margin-top: 15px;
        }
        .bar-row {
            display: flex;
            align-items: center;
            margin: 8px 0;
        }
        .bar-label {
            width: 150px;
            font-size: 14px;
        }
        .bar-container {
            flex: 1;
            background: #e9ecef;
            height: 25px;
            border-radius: 4px;
            overflow: hidden;
        }
        .bar-fill {
            height: 100%;
            background: linear-gradient(90deg, #007bff, #00b4ff);
            border-radius: 4px;
            transition: width 0.5s ease;
        }
        .bar-value {
            width: 80px;
            text-align: right;
            font-weight: bold;
            margin-left: 10px;
        }
        .no-data {
            color: #999;
            font-style: italic;
            padding: 20px;
            text-align: center;
        }
        .nav-links {
            margin-bottom: 20px;
        }
        .nav-links a {
            color: #007bff;
            text-decoration: none;
            margin-right: 20px;
        }
        .nav-links a:hover {
            text-decoration: underline;
        }
        @media (max-width: 768px) {
            .overview-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
    </style>
</head>

<body>
<div class="container">

<div class="nav-links">
    <a href="home_page.php">← Back to Home</a>
    <?php if (isset($_SESSION['member_id'])): ?>
    <a href="my_profile_page.php">My Profile</a>
    <?php endif; ?>
</div>

<h1>Record of CFP Statistics</h1>
<p>CFP maintains the statistics of its use and publishes it online with the set of annual statistics.</p>

<?php if (!$stats_enabled): ?>
<div class="stats-disabled">
    <strong>Statistics Feature is Currently Disabled</strong><br>
    <small>The administrator has disabled public statistics. Contact the administrator for more information.</small>
</div>
<?php else: ?>

<!-- Overview Statistics Cards -->
<div class="overview-grid">
    <div class="stat-card">
        <div class="number"><?php echo number_format($total_publications); ?></div>
        <div class="label">Total Publications</div>
    </div>
    <div class="stat-card">
        <div class="number"><?php echo number_format($total_downloads); ?></div>
        <div class="label">Total Downloads</div>
    </div>
    <div class="stat-card">
        <div class="number"><?php echo number_format($total_members); ?></div>
        <div class="label">Total Members</div>
    </div>
    <div class="stat-card">
        <div class="number">$<?php echo number_format($total_donations, 2); ?></div>
        <div class="label">Total Donations</div>
    </div>
</div>

<!-- Year Filter -->
<div class="year-filter">
    <form method="GET" action="">
        <label for="year"><strong>Filter by Year:</strong></label>
        <select name="year" id="year">
            <option value="">All Time</option>
            <?php foreach ($available_years as $year): ?>
            <option value="<?php echo $year; ?>" <?php echo ($selected_year == $year) ? 'selected' : ''; ?>>
                <?php echo $year; ?>
            </option>
            <?php endforeach; ?>
        </select>
        <button type="submit">Apply Filter</button>
    </form>
</div>

<!-- 1. Growth and Usage of Content -->
<div class="section">
    <h2>Growth and Usage of Content in CFP</h2>
    <p>Publications and downloads over time.</p>
    
    <?php if (!empty($content_growth)): ?>
    <table>
        <tr>
            <th>Year</th>
            <th>New Publications</th>
            <th>Total Downloads</th>
            <th>New Members</th>
        </tr>
        <?php foreach ($content_growth as $row): ?>
        <tr>
            <td><strong><?php echo $row['year']; ?></strong></td>
            <td><?php echo number_format($row['publications']); ?></td>
            <td><?php echo number_format($row['downloads']); ?></td>
            <td><?php echo number_format($row['members']); ?></td>
        </tr>
        <?php endforeach; ?>
    </table>
    <?php else: ?>
    <p class="no-data">No data available yet.</p>
    <?php endif; ?>
</div>

<!-- 2. Annual Access to CFP's Content -->
<div class="section">
    <h2>Annual Access to CFP's Content</h2>
    <p>Total downloads per year showing platform engagement.</p>
    
    <?php if (!empty($annual_access)): ?>
    <div class="bar-chart">
        <?php 
        $max_downloads = max(array_column($annual_access, 'downloads'));
        foreach ($annual_access as $row): 
            $percentage = $max_downloads > 0 ? ($row['downloads'] / $max_downloads) * 100 : 0;
        ?>
        <div class="bar-row">
            <div class="bar-label"><?php echo $row['year']; ?></div>
            <div class="bar-container">
                <div class="bar-fill" style="width: <?php echo $percentage; ?>%"></div>
            </div>
            <div class="bar-value"><?php echo number_format($row['downloads']); ?></div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php else: ?>
    <p class="no-data">No download data available yet.</p>
    <?php endif; ?>
</div>

<!-- 3. Annual Access by Countries -->
<div class="section">
    <h2>Annual Access of CFP's Content by Countries</h2>
    <p>Downloads distribution by member organization location<?php echo $selected_year ? " for $selected_year" : " (All Time)"; ?>.</p>
    
    <?php if (!empty($access_by_country)): ?>
    <table>
        <tr>
            <th>Rank</th>
            <th>Country/Region</th>
            <th>Downloads</th>
            <th>Percentage</th>
        </tr>
        <?php 
        $total = array_sum(array_column($access_by_country, 'downloads'));
        $rank = 1;
        foreach ($access_by_country as $row): 
            $percentage = $total > 0 ? ($row['downloads'] / $total) * 100 : 0;
        ?>
        <tr>
            <td class="rank rank-<?php echo $rank; ?>">#<?php echo $rank++; ?></td>
            <td><?php echo htmlspecialchars($row['country']); ?></td>
            <td><?php echo number_format($row['downloads']); ?></td>
            <td><?php echo number_format($percentage, 1); ?>%</td>
        </tr>
        <?php endforeach; ?>
    </table>
    <?php else: ?>
    <p class="no-data">No geographic data available<?php echo $selected_year ? " for $selected_year" : ""; ?>.</p>
    <?php endif; ?>
</div>

<!-- 4. Annual Access by Authors -->
<div class="section">
    <h2> Annual Access of CFP's Content by Authors</h2>
    <p>Downloads of publications grouped by author<?php echo $selected_year ? " for $selected_year" : " (All Time)"; ?>.</p>
    
    <?php if (!empty($access_by_author)): ?>
    <table>
        <tr>
            <th>Rank</th>
            <th>Author</th>
            <th>Publications</th>
            <th>Downloads</th>
        </tr>
        <?php 
        $rank = 1;
        foreach ($access_by_author as $row): 
        ?>
        <tr>
            <td class="rank rank-<?php echo $rank; ?>">#<?php echo $rank++; ?></td>
            <td>
                <a href="author_page.php?member_id=<?php echo $row['member_id']; ?>">
                    <?php echo htmlspecialchars($row['pseudonym']); ?>
                </a>
            </td>
            <td><?php echo number_format($row['publication_count']); ?></td>
            <td><?php echo number_format($row['downloads']); ?></td>
        </tr>
        <?php endforeach; ?>
    </table>
    <?php else: ?>
    <p class="no-data">No author data available<?php echo $selected_year ? " for $selected_year" : ""; ?>.</p>
    <?php endif; ?>
</div>

<!-- 5. Most Downloaded Authors - Ranked -->
<div class="section">
    <h2>Most Downloaded CFP Authors - Ranked</h2>
    <p>Top 10 authors by total downloads of their publications (All Time).</p>
    
    <?php if (!empty($top_authors)): ?>
    <table>
        <tr>
            <th>Rank</th>
            <th>Author</th>
            <th>ORCID</th>
            <th>Publications</th>
            <th>Total Downloads</th>
            <th>Avg Downloads/Pub</th>
        </tr>
        <?php 
        $rank = 1;
        foreach ($top_authors as $author): 
            $avg = $author['publication_count'] > 0 ? $author['total_downloads'] / $author['publication_count'] : 0;
        ?>
        <tr>
            <td class="rank rank-<?php echo $rank; ?>">#<?php echo $rank++; ?></td>
            <td>
                <a href="author_page.php?member_id=<?php echo $author['member_id']; ?>">
                    <?php echo htmlspecialchars($author['pseudonym']); ?>
                </a>
            </td>
            <td><?php echo htmlspecialchars($author['orcid_id'] ?? 'N/A'); ?></td>
            <td><?php echo number_format($author['publication_count']); ?></td>
            <td><strong><?php echo number_format($author['total_downloads']); ?></strong></td>
            <td><?php echo number_format($avg, 1); ?></td>
        </tr>
        <?php endforeach; ?>
    </table>
    <?php else: ?>
    <p class="no-data">No author data available yet.</p>
    <?php endif; ?>
</div>

<!-- 6. Most Downloaded Titles -->
<div class="section">
    <h2>Most Downloaded Titles</h2>
    <p>Top 10 most downloaded publications (All Time).</p>
    
    <?php if (!empty($top_titles)): ?>
    <table>
        <tr>
            <th>Rank</th>
            <th>Title</th>
            <th>Author</th>
            <th>Topic</th>
            <th>Downloads</th>
            <th>Published</th>
        </tr>
        <?php 
        $rank = 1;
        foreach ($top_titles as $pub): 
        ?>
        <tr>
            <td class="rank rank-<?php echo $rank; ?>">#<?php echo $rank++; ?></td>
            <td>
                <a href="view_pub_page.php?pub_id=<?php echo $pub['pub_id']; ?>">
                    <?php echo htmlspecialchars($pub['title']); ?>
                </a>
            </td>
            <td>
                <a href="author_page.php?member_id=<?php echo $pub['author_id']; ?>">
                    <?php echo htmlspecialchars($pub['author_name']); ?>
                </a>
            </td>
            <td><?php echo htmlspecialchars($pub['topic'] ?? 'General'); ?></td>
            <td><strong><?php echo number_format($pub['download_count']); ?></strong></td>
            <td><?php echo date('M j, Y', strtotime($pub['upload_time'])); ?></td>
        </tr>
        <?php endforeach; ?>
    </table>
    <?php else: ?>
    <p class="no-data">No publication data available yet.</p>
    <?php endif; ?>
</div>

<?php endif; // end stats_enabled check ?>

<div class="nav-links" style="margin-top: 30px; padding-top: 20px; border-top: 1px solid #ddd;">
    <a href="home_page.php">← Back to Home</a>
</div>

</div>
</body>
</html>