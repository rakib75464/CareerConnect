<?php
session_start();

// Database connection (W3Schools procedural style)
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "careerconnect";

$conn = mysqli_connect($servername, $username, $password, $dbname);

// Check connection
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// Handle job status update
if (isset($_POST['update_status'])) {
    $jobId = mysqli_real_escape_string($conn, $_POST['job_id']);
    $newStatus = mysqli_real_escape_string($conn, $_POST['new_status']);
    
    $sql = "UPDATE postjob SET jobstatus = ? WHERE id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "si", $newStatus, $jobId);
        if (mysqli_stmt_execute($stmt)) {
            echo "<script>alert('Job status updated successfully!');</script>";
        } else {
            echo "<script>alert('Error updating job status!');</script>";
        }
        mysqli_stmt_close($stmt);
    }
}

// Handle job deletion
if (isset($_GET['delete'])) {
    $jobId = mysqli_real_escape_string($conn, $_GET['delete']);
    
    // First delete related applications
    $deleteAppsSql = "DELETE FROM applications WHERE job_id = ?";
    $stmt = mysqli_prepare($conn, $deleteAppsSql);
    
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "i", $jobId);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
    
    // Then delete the job
    $sql = "DELETE FROM postjob WHERE id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "i", $jobId);
        if (mysqli_stmt_execute($stmt)) {
            echo "<script>alert('Job deleted successfully!');</script>";
        } else {
            echo "<script>alert('Error deleting job!');</script>";
        }
        mysqli_stmt_close($stmt);
    }
}

// Fetch job listings from database
$sql = "SELECT id, companyName, jobTitle, jobDescription, jobLocation, jobType, jobCategory, applicationDeadline, jobstatus, reg_date 
        FROM postjob 
        ORDER BY reg_date DESC";
$result = mysqli_query($conn, $sql);
$jobListings = [];

if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        // Count applications for this job
        $jobId = $row['id'];
        $countSql = "SELECT COUNT(*) as application_count FROM applications WHERE jobid = $jobId";
        $countResult = mysqli_query($conn, $countSql);
        $applicationCount = 0;
        
        if ($countResult && mysqli_num_rows($countResult) > 0) {
            $countData = mysqli_fetch_assoc($countResult);
            $applicationCount = $countData['application_count'];
        }
        
        $row['applications'] = $applicationCount;
        $jobListings[] = $row;
    }
}

// Job statistics
$activeJobs = 0;
$pendingJobs = 0;
$totalApplications = 0;
$newThisWeek = 0;

foreach ($jobListings as $job) {
    // Count active jobs
    if ($job['jobstatus'] == 'active') {
        $activeJobs++;
    }
    
    // Count pending jobs
    if ($job['jobstatus'] == 'pending') {
        $pendingJobs++;
    }
    
    // Total applications
    $totalApplications += $job['applications'];
    
    // New this week (jobs created in the last 7 days)
    $jobDate = strtotime($job['reg_date']);
    $oneWeekAgo = strtotime('-7 days');
    if ($jobDate >= $oneWeekAgo) {
        $newThisWeek++;
    }
}

// Function to get status badge class
function getStatusBadge($status) {
    switch($status) {
        case 'active':
            return 'status-active';
        case 'pending':
            return 'status-pending';
        case 'expired':
            return 'status-expired';
        case 'closed':
            return 'status-closed';
        default:
            return 'status-pending';
    }
}

// Function to get status display text
function getStatusText($status) {
    switch($status) {
        case 'active':
            return 'Active';
        case 'pending':
            return 'Pending';
        case 'expired':
            return 'Expired';
        case 'closed':
            return 'Closed';
        default:
            return 'Pending';
    }
}

// Function to determine if approve button should be shown
function showApproveButton($status) {
    return $status === 'pending';
}

// Pagination variables
$currentPage = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$jobsPerPage = 5;
$totalJobs = count($jobListings);
$totalPages = ceil($totalJobs / $jobsPerPage);

// Get jobs for current page
$startIndex = ($currentPage - 1) * $jobsPerPage;
$currentPageJobs = array_slice($jobListings, $startIndex, $jobsPerPage);

// Close database connection
mysqli_close($conn);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Job Listings - CareerConnect Admin</title>
    <style>
        :root {
            --primary: #2563eb;
            --primary-dark: #1d4ed8;
            --secondary: #64748b;
            --success: #10b981;
            --danger: #ef4444;
            --warning: #f59e0b;
            --light: #f8fafc;
            --dark: #1e293b;
            --gray: #e2e8f0;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background-color: #f1f5f9;
            color: var(--dark);
            line-height: 1.6;
        }
        
        .container {
            width: 100%;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }
        
        header {
            background-color: white;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            position: sticky;
            top: 0;
            z-index: 100;
        }
        
        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 0;
        }
        
        .logo {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 24px;
            font-weight: 700;
            color: var(--primary);
        }
        
        .logo i {
            font-size: 28px;
        }
        
        nav ul {
            display: flex;
            list-style: none;
            gap: 25px;
        }
        
        nav a {
            text-decoration: none;
            color: var(--secondary);
            font-weight: 500;
            transition: color 0.3s;
        }
        
        nav a:hover, nav a.active {
            color: var(--primary);
        }
        
        .user-actions {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .btn {
            padding: 8px 16px;
            border-radius: 6px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s;
            border: none;
        }
        
        .btn-primary {
            background-color: var(--primary);
            color: white;
        }
        
        .btn-primary:hover {
            background-color: var(--primary-dark);
        }
        
        .btn-outline {
            background-color: transparent;
            border: 1px solid var(--primary);
            color: var(--primary);
        }
        
        .btn-outline:hover {
            background-color: var(--primary);
            color: white;
        }
        
        .dashboard {
            padding: 30px 0;
        }
        
        .dashboard-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }
        
        .dashboard-title {
            font-size: 28px;
            color: var(--dark);
        }
        
        .filters {
            display: flex;
            gap: 15px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        
        .filter-group {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .filter-label {
            font-weight: 500;
            color: var(--secondary);
        }
        
        .filter-select {
            padding: 8px 12px;
            border: 1px solid var(--gray);
            border-radius: 6px;
            background-color: white;
        }
        
        .search-box {
            position: relative;
            flex-grow: 1;
            max-width: 300px;
        }
        
        .search-input {
            width: 100%;
            padding: 8px 15px 8px 40px;
            border: 1px solid var(--gray);
            border-radius: 6px;
            font-size: 14px;
        }
        
        .search-icon {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--secondary);
        }
        
        .stats-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 25px;
        }
        
        .stat-card {
            background-color: white;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            padding: 15px;
            text-align: center;
        }
        
        .stat-value {
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 5px;
            color: var(--dark);
        }
        
        .stat-label {
            color: var(--secondary);
            font-size: 14px;
        }
        
        .table-container {
            background-color: white;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            overflow: hidden;
            margin-bottom: 30px;
        }
        
        .table-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px;
            border-bottom: 1px solid var(--gray);
        }
        
        .table-title {
            font-size: 18px;
            font-weight: 600;
            color: var(--dark);
        }
        
        .table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .table th, .table td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid var(--gray);
        }
        
        .table th {
            background-color: #f8fafc;
            font-weight: 600;
            color: var(--secondary);
            cursor: pointer;
        }
        
        .table th:hover {
            background-color: #e2e8f0;
        }
        
        .table tr:hover {
            background-color: #f1f5f9;
        }
        
        .status-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
        }
        
        .status-active {
            background-color: #d1fae5;
            color: #059669;
        }
        
        .status-pending {
            background-color: #fef3c7;
            color: #d97706;
        }
        
        .status-expired {
            background-color: #fee2e2;
            color: #dc2626;
        }
        
        .status-closed {
            background-color: #e5e7eb;
            color: #4b5563;
        }
        
        .action-btn {
            padding: 6px 10px;
            border-radius: 4px;
            font-size: 14px;
            cursor: pointer;
            border: none;
            transition: all 0.3s;
        }
        
        .action-btn.view {
            background-color: #dbeafe;
            color: var(--primary);
        }
        
        .action-btn.edit {
            background-color: #fef3c7;
            color: #d97706;
        }
        
        .action-btn.delete {
            background-color: #fee2e2;
            color: #dc2626;
        }
        
        .action-btn.approve {
            background-color: #d1fae5;
            color: #059669;
        }
        
        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 10px;
            margin-top: 20px;
        }
        
        .pagination-btn {
            padding: 8px 12px;
            border: 1px solid var(--gray);
            background-color: white;
            border-radius: 4px;
            cursor: pointer;
        }
        
        .pagination-btn.active {
            background-color: var(--primary);
            color: white;
            border-color: var(--primary);
        }
        
        .pagination-info {
            color: var(--secondary);
            font-size: 14px;
        }
        
        footer {
            background-color: white;
            padding: 30px 0;
            margin-top: 50px;
            border-top: 1px solid var(--gray);
        }
        
        .footer-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .footer-links {
            display: flex;
            gap: 20px;
            align-items: center;
        }
        
        .footer-links a {
            text-decoration: none;
            color: var(--secondary);
            transition: color 0.3s;
        }
        
        .footer-links a:hover {
            color: var(--primary);
        }
        
        .copyright {
            color: var(--secondary);
        }
        
        @media (max-width: 768px) {
            .header-content {
                flex-direction: column;
                gap: 15px;
            }
            
            nav ul {
                gap: 15px;
                flex-wrap: wrap;
                justify-content: center;
            }
            
            .dashboard-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }
            
            .filters {
                flex-direction: column;
            }
            
            .search-box {
                max-width: 100%;
            }
            
            .stats-container {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .table-container {
                overflow-x: auto;
            }
            
            .table {
                min-width: 800px;
            }
            
            .footer-content {
                flex-direction: column;
                gap: 20px;
                text-align: center;
            }
            
            .footer-links {
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <header>
        <div class="container">
            <div class="header-content">
                <div class="logo">
                    <i class="fas fa-briefcase"></i>
                    <span>CareerConnect</span>
                </div>
                <nav>
                    <ul>
                        <li><a href="admindashboard.php">Dashboard</a></li>
                        <li><a href="userlist.php">Users</a></li>
                        <li><a href="joblists.php" class="active">Jobs</a></li>
                        <li><a href="analytics.php">Analytics</a></li>
                    </ul>
                </nav>
                <div class="user-actions">
                    <span>Admin Panel</span>
                    <a href="Login_Try.php" class="btn btn-outline">Logout</a>
                </div>
            </div>
        </div>
    </header>

    <main>
        <section class="dashboard">
            <div class="container">
                <div class="dashboard-header">
                    <h1 class="dashboard-title">Job Listings Management</h1>
                </div>

                <div class="stats-container">
                    <div class="stat-card">
                        <div class="stat-value"><?php echo $activeJobs; ?></div>
                        <div class="stat-label">Active Jobs</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value"><?php echo $totalApplications; ?></div>
                        <div class="stat-label">Total Applications</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value"><?php echo $newThisWeek; ?></div>
                        <div class="stat-label">New This Week</div>
                    </div>
                </div>

                <div class="filters">
                    <div class="filter-group">
                        <span class="filter-label">Filter by:</span>
                        <select class="filter-select" id="statusFilter">
                            <option value="all">All Jobs</option>
                            <option value="active">Active</option>
                            <option value="pending">Pending</option>
                            <option value="expired">Expired</option>
                            <option value="closed">Closed</option>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <span class="filter-label">Category:</span>
                        <select class="filter-select">
                            <option value="all">All Categories</option>
                            <option value="tech">Technology</option>
                            <option value="design">Design</option>
                            <option value="marketing">Marketing</option>
                            <option value="finance">Finance</option>
                        </select>
                    </div>
                    
                    <div class="search-box">
                        <i class="fas fa-search search-icon"></i>
                        <input type="text" class="search-input" id="searchInput" placeholder="Search jobs...">
                    </div>
                </div>

                <div class="table-container">
                    <div class="table-header">
                        <h3 class="table-title">All Job Listings</h3>
                        <div>
                            <span class="filter-label">Sort by:</span>
                            <select class="filter-select" id="sortSelect">
                                <option value="newest">Newest First</option>
                                <option value="oldest">Oldest First</option>
                                <option value="company">Company</option>
                                <option value="applications">Most Applications</option>
                            </select>
                        </div>
                    </div>
                    
                    <table class="table" id="jobsTable">
                        <thead>
                            <tr>
                                <th>Job Title</th>
                                <th>Company</th>
                                <th>Location</th>
                                <th>Posted Date</th>
                                <th>Applications</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($currentPageJobs as $job): ?>
                            <tr data-status="<?php echo $job['jobstatus']; ?>">
                                <td><?php echo htmlspecialchars($job['jobTitle']); ?></td>
                                <td><?php echo htmlspecialchars($job['companyName']); ?></td>
                                <td><?php echo htmlspecialchars($job['jobLocation']); ?></td>
                                <td><?php echo date('M j, Y', strtotime($job['reg_date'])); ?></td>
                                <td><?php echo $job['applications']; ?></td>
                                <td>
                                    <form method="POST" action="" style="display: inline;">
                                        <input type="hidden" name="job_id" value="<?php echo $job['id']; ?>">
                                        <select name="new_status" onchange="this.form.submit()" style="padding: 5px; border-radius: 4px; border: 1px solid #ddd;">
                                            <option value="active" <?php echo $job['jobstatus'] == 'active' ? 'selected' : ''; ?>>Active</option>
                                            <option value="pending" <?php echo $job['jobstatus'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                            <option value="expired" <?php echo $job['jobstatus'] == 'expired' ? 'selected' : ''; ?>>Expired</option>
                                            <option value="closed" <?php echo $job['jobstatus'] == 'closed' ? 'selected' : ''; ?>>Closed</option>
                                        </select>
                                        <input type="hidden" name="update_status" value="1">
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    
                    <div class="pagination">
                        <?php if($currentPage > 1): ?>
                        <a href="?page=<?php echo $currentPage - 1; ?>" class="pagination-btn">&laquo; Previous</a>
                        <?php else: ?>
                        <span class="pagination-btn" style="opacity: 0.5; cursor: not-allowed;">&laquo; Previous</span>
                        <?php endif; ?>
                        
                        <?php for($i = 1; $i <= $totalPages; $i++): ?>
                        <a href="?page=<?php echo $i; ?>" class="pagination-btn <?php echo $i == $currentPage ? 'active' : ''; ?>">
                            <?php echo $i; ?>
                        </a>
                        <?php endfor; ?>
                        
                        <span class="pagination-info">Page <?php echo $currentPage; ?> of <?php echo $totalPages; ?></span>
                        
                        <?php if($currentPage < $totalPages): ?>
                        <a href="?page=<?php echo $currentPage + 1; ?>" class="pagination-btn">Next &raquo;</a>
                        <?php else: ?>
                        <span class="pagination-btn" style="opacity: 0.5; cursor: not-allowed;">Next &raquo;</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </section>
    </main>

      <!-- Footer -->
    <link rel="stylesheet" href="jsdash.css">
    <?php include 'footer.php'; ?>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const filterSelect = document.getElementById('statusFilter');
            const tableRows = document.querySelectorAll('#jobsTable tbody tr');
            
            filterSelect.addEventListener('change', () => {
                const filterValue = filterSelect.value;
                
                tableRows.forEach(row => {
                    if (filterValue === 'all') {
                        row.style.display = 'table-row';
                    } else {
                        const rowStatus = row.getAttribute('data-status');
                        if (rowStatus === filterValue) {
                            row.style.display = 'table-row';
                        } else {
                            row.style.display = 'none';
                        }
                    }
                });
            });
            
            const searchInput = document.getElementById('searchInput');
            
            searchInput.addEventListener('keyup', () => {
                const searchValue = searchInput.value.toLowerCase();
                
                tableRows.forEach(row => {
                    const jobTitle = row.cells[0].textContent.toLowerCase();
                    const company = row.cells[1].textContent.toLowerCase();
                    
                    if (jobTitle.includes(searchValue) || company.includes(searchValue)) {
                        row.style.display = 'table-row';
                    } else {
                        row.style.display = 'none';
                    }
                });
            });
            
            const sortSelect = document.getElementById('sortSelect');
            sortSelect.addEventListener('change', () => {
                alert(`Sorting by: ${sortSelect.options[sortSelect.selectedIndex].text}`);
            });
        });
    </script>
</body>
</html>