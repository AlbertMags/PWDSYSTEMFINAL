<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include("db_connect.php");

// Fetch barangays and disabilities for the filters
$barangayQuery = "SELECT * FROM barangay ORDER BY brgy_name ASC";
$barangayResult = $conn->query($barangayQuery);

$disabilityQuery = "SELECT * FROM disability_type ORDER BY disability_name ASC";
$disabilityResult = $conn->query($disabilityQuery);

// Fetch ONLY Official PWDs - Sorted Alphabetically by Name
$query = "SELECT pwd.*, barangay.brgy_name, disability_type.disability_name AS disability_name 
          FROM pwd 
          JOIN barangay ON pwd.barangay_id = barangay.id 
          JOIN disability_type ON pwd.disability_type = disability_type.id
          WHERE pwd.status = 'Official'
          ORDER BY last_name ASC, first_name ASC";

$result = $conn->query($query);

// Function to calculate age
function calculateAge($birthDate) {
    if(empty($birthDate)) return "N/A";
    $today = new DateTime();
    $diff = $today->diff(new DateTime($birthDate));
    return $diff->y;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Official PWD List</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <style>
        /* --- INTEGRATED NAVBAR STYLING --- */
        * { box-sizing: border-box; }
        
        body, html { 
            background-color: #e9ecef; 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
            margin: 0; padding: 0; width: 100%; height: 100%;
        }

        .top-nav {
            background: #fff; 
            display: flex; 
            justify-content: flex-start; 
            align-items: center;
            padding: 40px 40px; 
            box-shadow: 0 2px 10px rgba(0,0,0,0.1); 
            position: fixed; 
            top: 0; 
            left: 250px; 
            width: calc(100% - 250px); 
            z-index: 1000;
            height: 70px;
        }

        .nav-brand-wrapper {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .nav-text-stack {
            display: flex;
            flex-direction: column;
            justify-content: center;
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

        /* --- CONTENT WRAPPER --- */
        .dashboard-wrapper { 
            padding: 100px 25px 25px 25px; 
            width: 100%; 
        }

        .content-card {
            background: #fff; border-radius: 12px; padding: 30px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.05); width: 100%;
        }

        /* --- FILTERS --- */
        .filters {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            gap: 20px;
            align-items: center;
            border: 1px solid #eee;
        }

        .filter-group {
            display: flex;
            align-items: center;
            gap: 10px;
            white-space: nowrap;
        }

        .filters select { 
            padding: 8px; 
            border-radius: 5px; 
            border: 1px solid #ced4da; 
            min-width: 180px;
        }

        /* --- BUTTON STYLES --- */
        .btn-main-print { 
            background-color: #0056b3; 
            border: none; 
            padding: 10px 20px; 
            border-radius: 5px; 
            cursor: pointer; 
            color: white; 
            font-weight: bold;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .print-btn { background-color: #0056b3; border: none; padding: 6px 12px; border-radius: 4px; cursor: pointer; color: white; margin-right: 5px; }
        .reject-btn { background-color: #dc3545; border: none; padding: 6px 12px; border-radius: 4px; cursor: pointer; color: white; }

        /* --- TABLE STYLES --- */
        .col-left { text-align: left !important; padding-left: 20px; }
        .clickable-name { color: #000000; text-decoration: none; font-weight: bold; cursor: pointer; }
        .clickable-name:hover { text-decoration: underline; color: #0056b3; }

        /* --- IFRAME MODAL STYLING --- */
        .pwd-modal-backdrop {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,0.7);
            z-index: 9999;
            overflow: hidden;
        }
        .pwd-modal-content {
            position: relative;
            background: #fff;
            width: 95%;
            max-width: 1100px;
            margin: 2vh auto;
            border-radius: 8px;
            height: 96vh;
            box-shadow: 0 0 30px rgba(0,0,0,0.5);
        }
        .close-view {
            position: absolute;
            right: 25px;
            top: 15px;
            font-size: 40px;
            cursor: pointer;
            z-index: 10001;
        }
        .no-scroll { overflow: hidden !important; }

        /* --- CUSTOM REJECTION MODAL (Matches Your Images) --- */
        #rejectReasonModal {
            display: none; 
            position: fixed; 
            inset: 0;
            background: rgba(0,0,0,0.5); 
            z-index: 11000;
        }
        .reject-modal-box {
            background: #fff; 
            width: 480px; 
            margin: 15vh auto;
            border-radius: 10px; 
            padding: 25px; 
            box-shadow: 0 5px 15px rgba(0,0,0,0.3);
        }
        .reject-modal-box h2 { 
            color: #d93025; 
            margin-top: 0; 
            font-size: 24px; 
            font-weight: bold; 
        }
        .reject-modal-box p { 
            color: #5f6368; 
            font-size: 14px; 
            margin-bottom: 15px; 
        }
        .reject-modal-box textarea {
            width: 100%; 
            height: 120px; 
            padding: 12px; 
            border: 1px solid #dadce0;
            border-radius: 4px; 
            resize: none; 
            font-family: inherit; 
            margin-bottom: 20px;
            outline: none;
        }
        .reject-modal-box textarea:focus { border: 1px solid #d93025; }
        .reject-modal-footer { 
            display: flex; 
            justify-content: flex-end; 
            gap: 12px; 
        }
        .btn-cancel { 
            background: #70757a; 
            color: white; 
            border: none; 
            padding: 10px 22px; 
            border-radius: 6px; 
            cursor: pointer; 
            font-weight: 600; 
        }
        .btn-submit-reject { 
            background: #d93025; 
            color: white; 
            border: none; 
            padding: 10px 22px; 
            border-radius: 6px; 
            cursor: pointer; 
            font-weight: 600; 
        }

        /* --- PRINT LOGIC --- */
        .print-only-header { display: none; }
        @media print {
            body * { visibility: hidden; }
            .filters, .sidebar, .navbar, .btn-main-print, .action-column, .pwd-modal-backdrop, #rejectReasonModal { display: none !important; }
            .table-container, .table-container table, .table-container table *, .print-only-header, .print-only-header * { visibility: visible !important; }
            .table-container { position: absolute; left: 0; top: 20px; width: 100%; }
            .print-only-header { display: block !important; text-align: center; border-bottom: 2px solid #000; padding-bottom: 15px; }
            .header-flex { display: flex; align-items: center; justify-content: center; gap: 30px; }
            .header-logo { width: 80px; height: 80px; }
        }
    </style>
</head>
<body>

    <header class="top-nav">
        <div class="nav-brand-wrapper">
            <div class="nav-text-stack">
                <h1>Official PWD List</h1>
                <p class="nav-sub">Verified records of registered PWDs in E.B. Magalona.</p>
            </div>
        </div>
    </header>

    <div class="dashboard-wrapper">
        <main class="content-card">
            
            <div class="filters">
                <button class="btn-main-print" onclick="window.print()">
                    <i class="fas fa-print"></i> Print Official List
                </button>

                <div class="filter-group">
                    <label>Barangay:</label>
                    <select id="barangayFilter">
                        <option value="">All Barangays</option>
                        <?php
                        $barangayResult->data_seek(0);
                        while ($row = $barangayResult->fetch_assoc()) { ?>
                            <option value="<?php echo $row['id']; ?>"><?php echo htmlspecialchars($row['brgy_name']); ?></option>
                        <?php } ?>
                    </select>
                </div>

                <div class="filter-group">
                    <label>Disability:</label>
                    <select id="disabilityFilter">
                        <option value="">All Types</option>
                        <?php
                        $disabilityResult->data_seek(0);
                        while ($row = $disabilityResult->fetch_assoc()) {
                            echo "<option value='{$row['id']}'>" . htmlspecialchars($row['disability_name']) . "</option>";
                        }
                        ?>
                    </select>
                </div>
            </div>

            <div class="table-container">
                <div class="print-only-header">
                    <div class="header-flex">
                        <img src="uploads/mswdo.jpg" class="header-logo" alt="MSWDO">
                        <div class="header-text">
                            <h1 style="font-size: 22px; margin: 0;">Municipality of E. B. Magalona</h1>
                            <p style="margin: 5px 0;">Municipal Social Welfare Development Office</p>
                            <h2 style="font-size: 18px; margin: 0; text-transform: uppercase;">Official PWD List</h2>
                        </div>
                        <img src="uploads/ebmag.jpg" class="header-logo" alt="EB Magalona">
                    </div>
                </div>

                <table style="width:100%; border-collapse: collapse;">
                    <thead>
                        <tr style="background: #f8f9fa; border-bottom: 2px solid #dee2e6;">
                            <th style="padding: 12px; width: 50px;">#</th>
                            <th class="col-left">Name</th>
                            <th style="width: 80px;">Age</th>
                            <th>Barangay</th>
                            <th class="col-left">Disability</th>
                            <th class="action-column">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="officialTableBody">
                    <?php while ($row = $result->fetch_assoc()) { ?>
                        <tr data-barangay="<?php echo $row['barangay_id']; ?>" 
                            data-disability="<?php echo $row['disability_type']; ?>"
                            style="border-bottom: 1px solid #eee;">
                            <td class="row-number" style="text-align: center;"></td>
                            <td class="col-left">
                                <span class="clickable-name" data-id="<?= $row['id']; ?>">
                                    <?php echo htmlspecialchars($row['last_name'] . ', ' . $row['first_name']); ?>
                                </span>
                            </td>
                            <td style="text-align: center;"><?php echo calculateAge($row['birth_date']); ?></td>
                            <td style="text-align: center;"><?php echo htmlspecialchars($row['brgy_name']); ?></td>
                            <td class="col-left"><?php echo htmlspecialchars($row['disability_name']); ?></td>
                            <td class="action-column" style="text-align: center; padding: 10px;">
                                <button class="print-btn" onclick="printID(<?php echo $row['id']; ?>)">View ID</button>
                                <button class="reject-btn" data-id="<?php echo $row['id']; ?>">Reject</button>
                            </td>
                        </tr>
                    <?php } ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>

    <div id="rejectReasonModal">
       <div class="reject-modal-box" style="text-align: center;">
    <h2 style="color: #d93025; margin-top: 0; font-size: 24px; font-weight: bold;">Reject Member?</h2>
    <p style="color: #5f6368; font-size: 14px; margin-bottom: 15px;">
        The member will be removed from the Official List and moved to the Archive Log.
    </p>
    
    <input type="hidden" id="reject_pwd_id">
    
    <textarea id="rejection_text" placeholder="Type reason here..." style="text-align: left;"></textarea>
    
    <div class="reject-modal-footer" style="justify-content: center;">
        <button class="btn-cancel" id="cancelRejectBtn">Cancel</button>
        <button class="btn-submit-reject" id="confirmRejectBtn">Submit Rejection</button>
    </div>
</div>
    </div>

    <div class="pwd-modal-backdrop">
        <div class="pwd-modal-content">
            <span class="close-view">&times;</span>
            <iframe id="viewFrame" src="" style="width: 100%; height: 100%; border: none; display: block;"></iframe>
        </div>
    </div>

    <script>
    $(document).ready(function () {
        // --- PROFILE MODAL ---
        $(document).on("click", ".clickable-name", function() {
            var id = $(this).data("id");
            openModal("view_pwd.php?id=" + id);
        });

        window.openModal = function(url) {
            $("#viewFrame").attr("src", url);
            $(".pwd-modal-backdrop").fadeIn();
            $("body").addClass("no-scroll");
        }

        $(".close-view").click(function() {
            $(".pwd-modal-backdrop").fadeOut();
            $("body").removeClass("no-scroll");
        });

        // --- FILTERING ---
        $("#barangayFilter, #disabilityFilter").on("change", function() {
            let b = $("#barangayFilter").val();
            let d = $("#disabilityFilter").val();
            $("#officialTableBody tr").each(function() {
                let rb = $(this).attr("data-barangay");
                let rd = $(this).attr("data-disability");
                if ((b === "" || rb == b) && (d === "" || rd == d)) {
                    $(this).show();
                } else {
                    $(this).hide();
                }
            });
            renumber();
        });

        function renumber() {
            $("#officialTableBody tr:visible").each(function(i) {
                $(this).find(".row-number").text(i + 1);
            });
        }

        // --- CUSTOM REJECT LOGIC (NO ICONS, CUSTOM HTML MODAL) ---
        $(document).on("click", ".reject-btn", function() {
            let id = $(this).data("id");
            $("#reject_pwd_id").val(id);
            $("#rejection_text").val("");
            $("#rejectReasonModal").fadeIn();
            $("body").addClass("no-scroll");
        });

        $("#cancelRejectBtn").click(function() {
            $("#rejectReasonModal").fadeOut();
            $("body").removeClass("no-scroll");
        });

        $("#confirmRejectBtn").click(function() {
            let id = $("#reject_pwd_id").val();
            let reason = $("#rejection_text").val().trim();
            
            if(reason === "") {
                alert("Please provide a reason for rejection.");
                return;
            }

            if(confirm("Are you sure you want to reject this member?")) {
                $.post("reject_pwd_logic.php", {id: id, reason: reason}, function(res) {
                    if(res.trim() === "success") {
                        alert("Member Rejected and moved to Archive Log.");
                        location.reload();
                    } else {
                        alert("Error: " + res);
                    }
                });
            }
        });

        renumber();
    });

    function printID(id) {
        openModal('print_id.php?id=' + id);
    }
    </script>
</body>
</html>