<?php
if (session_status() === PHP_SESSION_NONE) { 
    session_start(); 
}
include("db_connect.php");

$current_page = 'archive_log'; 

// Tab Logic
$active_tab = 'tab-rejected'; 
if (isset($_SESSION['active_tab_archive'])) {
    if ($_SESSION['active_tab_archive'] == 'services') $active_tab = 'tab-rejected';
    if ($_SESSION['active_tab_archive'] == 'support') $active_tab = 'tab-support';
    if ($_SESSION['active_tab_archive'] == 'denied') $active_tab = 'tab-denied';
    unset($_SESSION['active_tab_archive']);
} elseif (isset($_GET['tab'])) {
    if ($_GET['tab'] == 'services') $active_tab = 'tab-rejected';
    if ($_GET['tab'] == 'support') $active_tab = 'tab-support';
    if ($_GET['tab'] == 'denied') $active_tab = 'tab-denied';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Archive Log | PWD System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        /* --- CORE STYLING --- */
        * { box-sizing: border-box; outline: none; }
        
        body, html { 
            background-color: #e9ecef; 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
            margin: 0; padding: 0; width: 100%; height: 100%;
        }

        /* --- THE NAVBAR --- */
        .top-nav {
            background: #fff; 
            display: flex; 
            justify-content: space-between; 
            align-items: center;
            padding: 20px 40px; 
            box-shadow: 0 2px 10px rgba(0,0,0,0.1); 
            position: fixed; 
            top: 0; 
            left: 250px; 
            width: calc(100% - 250px); 
            z-index: 1000;
        }

        .top-nav h1 { 
            margin: 0; 
            color: #1a3a5f; 
            font-size: 22px; 
            font-weight: 700; 
            line-height: 1.2;
        }

        .nav-sub { 
            font-size: 16px; 
            color: #4b4848; 
            font-weight: normal; 
            margin: 0;
            line-height: 1.2;
        }

        /* --- LAYOUT & CONTENT --- */
        .dashboard-wrapper { 
            padding: 100px 25px 25px 25px; 
            width: 100%; 
        }
        .content-card {
            background: #fff; border-radius: 12px; padding: 40px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.05); width: 100%;
        }
        .tabs { 
            display: flex; 
            justify-content: flex-start; 
            gap: 12px; 
            margin-bottom: 25px; 
            border-bottom: 2px solid #eee; 
            padding-bottom: 15px; 
        }

        .tab-btn { 
            padding: 10px 30px; 
            cursor: pointer; 
            border: none; 
            background: #f0f0f0; 
            border-radius: 6px; 
            font-weight: bold; 
            color: #555; 
            transition: 0.3s; 
        }

        .tab-btn:hover {
            background: #07a0e2;
            color: white;
        }
        .tab-btn.active { 
            background: #07a0e2; 
            color: white; 
        }

        .content-section { display: none; width: 100%; }
        .content-section.active { display: block; }
        
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th { text-align: left; padding: 15px; background: #f8f9fa; color: #333; border-bottom: 2px solid #dee2e6; font-size: 14px; }
        td {  text-align: left; padding: 15px; border-bottom: 1px solid #eee; vertical-align: middle; font-size: 14px; color: #444; }
        
        .reason-box { 
            color: #d9534f; 
            background: #fff5f5; 
            padding: 6px 12px; 
            border-radius: 4px; 
            font-size: 13px; 
            border: 1px solid #ffdce0;
            display: inline-block;
        }
        
        /* Updated button to be green */
        .btn-restore { 
            background: #28a745; 
            color: white !important; 
            padding: 8px 16px; 
            border-radius: 6px; 
            text-decoration: none; 
            font-size: 13px; 
            font-weight: 600; 
            display: inline-flex;
            border: none;
            cursor: pointer;
            align-items: center;
            gap: 6px;
        }
        
        .empty-msg { text-align: center; padding: 80px; color: #adb5bd; }

        @media (max-width: 992px) { 
            .top-nav { left: 0; width: 100%; } 
            .dashboard-wrapper { padding-left: 25px; }
        }
 /* 1. Force Success Checkmark to Blue */
.swal2-icon.swal2-success {
    border-color: #007bff !important;
}
.swal2-icon.swal2-success [class^='swal2-success-line'] {
    background-color: #007bff !important;
}
.swal2-icon.swal2-success .swal2-success-ring {
    border: .25em solid rgba(0, 123, 255, .3) !important;
}

/* 2. Force Info (i) Icon to Blue */
.swal2-icon.swal2-info {
    border-color: #007bff !important;
    color: #007bff !important;
}

/* 3. Force Warning (!) Icon to Blue (Used for 'Required' alerts) */
.swal2-icon.swal2-warning {
    border-color: #007bff !important;
    color: #007bff !important;
}

/* 4. Force Question (?) Icon to Blue */
.swal2-icon.swal2-question {
    border-color: #007bff !important;
    color: #007bff !important;
}
    </style>
</head>
<body>

    <?php include("includes/sidebar.php"); ?>

    <header class="top-nav">
        <div class="nav-text-stack">
            <h1>Archive Log</h1>
            <p class="nav-sub">View and manage rejected services, archived support posts, and denied applications.</p>
        </div>
    </header>

    <div class="dashboard-wrapper">
        <main class="content-card">
            
            <div class="tabs">
                <button class="tab-btn <?= ($active_tab == 'tab-rejected') ? 'active' : '' ?>" onclick="openTab('tab-rejected', 'services')">Rejected Services</button>
                <button class="tab-btn <?= ($active_tab == 'tab-support') ? 'active' : '' ?>" onclick="openTab('tab-support', 'support')">Support Center Archive</button>
                <button class="tab-btn <?= ($active_tab == 'tab-denied') ? 'active' : '' ?>" onclick="openTab('tab-denied', 'denied')">Denied PWD Apps</button>
            </div>

            <div id="tab-rejected" class="content-section <?= ($active_tab == 'tab-rejected') ? 'active' : '' ?>">
                <table>
                    <thead>
                        <tr>
                            <th>Date Rejected</th>
                            <th>Barangay</th>
                            <th>Service Type</th>
                            <th>Applicant</th>
                            <th>Reason</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $sql = "SELECT s.id, s.created_at as date_rejected, b.brgy_name, s.service_type, s.applicant_name, s.remarks as rejection_reason 
                                FROM service_requests s
                                JOIN barangay b ON s.barangay_id = b.id
                                WHERE s.status = 'Rejected' 
                                ORDER BY s.created_at DESC";
                        $result = $conn->query($sql);

                        if ($result && $result->num_rows > 0) {
                            while($row = $result->fetch_assoc()) { ?>
                                <tr id="row-serv-<?= $row['id'] ?>">
                                    <td><?= date("M d, Y", strtotime($row['date_rejected'])) ?></td>
                                    <td><?= htmlspecialchars($row['brgy_name']) ?></td>
                                    <td><?= htmlspecialchars($row['service_type']) ?></td>
                                    <td><?= htmlspecialchars($row['applicant_name']) ?></td>
                                    <td><div class="reason-box"><?= htmlspecialchars($row['rejection_reason'] ?: 'No reason provided') ?></div></td>
                                    <td>
                                        <button class="btn-restore" onclick="restoreService(<?= $row['id'] ?>)">
                                            <i class="fas fa-undo"></i> Restore
                                        </button>
                                    </td>
                                </tr>
                            <?php }
                        } else {
                            echo '<tr><td colspan="6" class="empty-msg">No rejected services found.</td></tr>';
                        }
                        ?>
                    </tbody>
                </table>
            </div>

            <div id="tab-support" class="content-section <?= ($active_tab == 'tab-support') ? 'active' : '' ?>">
                <table>
                    <thead>
                        <tr>
                            <th>Date Archived</th>
                            <th>Type</th>
                            <th>Title / Headline</th>
                            <th>Original Post Date</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $support_sql = "
                            (SELECT id, title, original_created_at, archived_at, 'announcement' as source_type FROM announcement_archive)
                            UNION ALL
                            (SELECT id, title, original_created_at, archived_at, 'news' as source_type FROM news_archive)
                            UNION ALL
                            (SELECT id, title, original_created_at, archived_at, 'service' as source_type FROM service_archive)
                            ORDER BY archived_at DESC";
                        
                        $support_res = $conn->query($support_sql);

                        if ($support_res && $support_res->num_rows > 0) {
                            while($row = $support_res->fetch_assoc()) { 
                                $is_news = ($row['source_type'] == 'news');
                                $is_service = ($row['source_type'] == 'service');
                                
                                if ($is_news) $row_id = 'news-' . $row['id'];
                                elseif ($is_service) $row_id = 'serv-post-' . $row['id'];
                                else $row_id = 'ann-' . $row['id'];
                                ?>
                                <tr id="row-<?= $row_id ?>">
                                    <td><?= date("M d, Y", strtotime($row['archived_at'])) ?></td>
                                    <td>
                                        <?php if($is_news): ?>
                                            <span style="color:black; "><i  style="color:#007bff;"></i> News</span>
                                        <?php elseif($is_service): ?>
                                            <span style="color:black; "><i  style="color:#007bff;"></i> Service</span>
                                        <?php else: ?>
                                            <span style="color:black;"><i  style="color:#007bff;"></i> Announcement</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= htmlspecialchars($row['title']) ?></td>
                                    <td><?= date("M d, Y", strtotime($row['original_created_at'])) ?></td>
                                    <td>
                                        <button class="btn-restore" onclick="<?= $is_news ? "restoreNews({$row['id']})" : ($is_service ? "restoreServicePost({$row['id']})" : "restoreAnnouncement({$row['id']})") ?>">
                                            <i class="fas fa-upload"></i> Repost
                                        </button>
                                    </td>
                                </tr>
                            <?php }
                        } else {
                            echo '<tr><td colspan="5" class="empty-msg">No archived support posts found.</td></tr>';
                        }
                        ?>
                    </tbody>
                </table>
            </div>


<div id="tab-denied" class="content-section <?= ($active_tab == 'tab-denied') ? 'active' : '' ?>">
    <table>
        <thead>
            <tr>
                <th>Date Rejected</th>
                <th>Full Name</th>
                <th>Barangay</th>
                <th>Rejection Reason</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php
            // We fetch 'previous_status' to know exactly where they came from
            $pwd_sql = "SELECT p.id, p.first_name, p.last_name, b.brgy_name, p.rejection_reason, p.created_at, p.previous_status 
                        FROM pwd p
                        JOIN barangay b ON p.barangay_id = b.id
                        WHERE p.status = 'Rejected' 
                        ORDER BY p.created_at DESC";
            
            $pwd_res = $conn->query($pwd_sql);

            if ($pwd_res && $pwd_res->num_rows > 0) {
                while($row = $pwd_res->fetch_assoc()) { 
                    $full_name = htmlspecialchars($row['first_name'] . ' ' . $row['last_name']);
                    
                    // Logic: Base origin strictly on the status saved during rejection
                    // If previous_status was 'Official', we set origin to 'official', otherwise 'pending'
                    $origin = (isset($row['previous_status']) && strtolower($row['previous_status']) === 'official') ? 'official' : 'pending';
                    ?>
                    <tr id="row-pwd-<?= $row['id'] ?>">
                        <td><?= date("M d, Y", strtotime($row['created_at'])) ?></td>
                        <td><?= $full_name ?></td>
                        <td><?= htmlspecialchars($row['brgy_name']) ?></td>
                        <td><div class="reason-box"><?= htmlspecialchars($row['rejection_reason'] ?: 'No reason provided') ?></div></td>
                        <td>
                            <button class="btn-restore" onclick="restorePWDApp(<?= $row['id'] ?>, '<?= addslashes($full_name) ?>', '<?= $origin ?>')">
                                <i class="fas fa-undo"></i> Restore
                            </button>
                        </td>
                    </tr>
                <?php }
            } else {
                echo '<tr><td colspan="5" class="empty-msg">No denied applications found.</td></tr>';
            }
            ?>
        </tbody>
    </table>
</div>

</main>
</div>

<script>
function openTab(id, slug) {
    document.querySelectorAll('.content-section').forEach(s => s.classList.remove('active'));
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    document.getElementById(id).classList.add('active');
    
    if (window.event && window.event.currentTarget) {
        window.event.currentTarget.classList.add('active');
    }

    const newUrl = window.location.pathname + '?tab=' + slug;
    window.history.pushState({ path: newUrl }, '', newUrl);
}

/**
 * RESTORE PWD LOGIC
 * origin: 'official' -> Moves to Official List
 * origin: 'pending'  -> Moves to Pending Applicants
 */
function restorePWDApp(id, fullName, origin = 'pending') {
    let statusText = (origin === 'official') ? "Official List" : "Pending status";

    Swal.fire({
        title: 'Restore Member?',
        text: "Restore " + fullName + " to " + statusText + "? The Barangay will be notified.",
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#007bff',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Yes, Restore it!'
    }).then((result) => {
        if (result.isConfirmed) {
            $.ajax({
                url: 'restore_pwd_logic.php',
                type: 'POST',
                data: { 
                    id: id, 
                    name: fullName,
                    origin: origin 
                },
                success: function(response) {
                    if(response.trim() === "success") {
                        Swal.fire({
                            title: 'Restored!',
                            text: fullName + ' has been moved back to the ' + statusText + '.',
                            icon: 'success',
                            confirmButtonColor: '#007bff'
                        });
                        $("#row-pwd-" + id).fadeOut();
                    } else {
                        Swal.fire('Error', response, 'error');
                    }
                }
            });
        }
    })
}

// Other restore functions (Announcements, News, etc.) remain the same...
function restoreAnnouncement(id) {
    Swal.fire({
        title: 'Repost Announcement?',
        text: "This will move the post back to the Support Center.",
        icon: 'info',
        showCancelButton: true,
        confirmButtonColor: '#007bff',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Yes, Repost!'
    }).then((result) => {
        if (result.isConfirmed) {
            $.ajax({
                url: 'restore_announcement_logic.php',
                type: 'POST',
                data: { id: id },
                success: function(response) {
                    if(response.trim() === "success") {
                        Swal.fire({
                            title: 'Restored!',
                            text: 'Announcement is now visible.',
                            icon: 'success',
                            confirmButtonColor: '#007bff'
                        });
                        $("#row-ann-" + id).fadeOut();
                    } else {
                        Swal.fire('Error', response, 'error');
                    }
                }
            });
        }
    })
}

function restoreNews(id) {
    Swal.fire({
        title: 'Repost News?',
        text: "This will move the news entry back to the Support Center.",
        icon: 'info',
        showCancelButton: true,
        confirmButtonColor: '#007bff',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Yes, Repost!'
    }).then((result) => {
        if (result.isConfirmed) {
            $.ajax({
                url: 'restore_news_logic.php',
                type: 'POST',
                data: { id: id },
                success: function(response) {
                    if(response.trim() === "success") {
                        Swal.fire({
                            title: 'Restored!',
                            text: 'News is now visible.',
                            icon: 'info',
                            confirmButtonColor: '#007bff'
                        });
                        $("#row-news-" + id).fadeOut();
                    } else {
                        Swal.fire('Error', response, 'error');
                    }
                }
            });
        }
    })
}

function restoreServicePost(id) {
    Swal.fire({
        title: 'Repost Service?',
        text: "This will move the service back to the Support Center list.",
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#007bff',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Yes, Repost!'
    }).then((result) => {
        if (result.isConfirmed) {
            $.ajax({
                url: 'restore_service_logic.php',
                type: 'POST',
                data: { id: id },
                success: function(response) {
                    if(response.trim() === "success") {
                        Swal.fire({
                            title: 'Restored!',
                            text: 'Service is now visible.',
                            icon: 'success',
                            confirmButtonColor: '#007bff'
                        });
                        $("#row-serv-post-" + id).fadeOut();
                    } else {
                        Swal.fire('Error', response, 'error');
                    }
                }
            });
        }
    })
}

function restoreService(id) {
    Swal.fire({
        title: 'Restore Request?',
        text: "This will move the request back to Pending status.",
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#007bff',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Yes, Restore it!'
    }).then((result) => {
        if (result.isConfirmed) {
            $.ajax({
                url: 'process_restore_service.php',
                type: 'POST',
                data: { id: id },
                success: function(response) {
                    if(response.trim() === "success") {
                        Swal.fire({
                            title: 'Restored!',
                            text: 'Service request is now Pending.',
                            icon: 'success',
                            confirmButtonColor: '#007bff'
                        });
                        $("#row-serv-" + id).fadeOut();
                    } else {
                        Swal.fire('Error', response, 'error');
                    }
                }
            });
        }
    })
}
</script>