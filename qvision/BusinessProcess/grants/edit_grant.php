<?php
require '../../../connect.php';
include("../../../user.php");
$userrole = $_SESSION['userrole'];

// Get the ID from the URL parameter passed by the edit button
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Fetch the existing data for this specific grant
$stmt = $con->prepare("SELECT * FROM grants_master WHERE id = :id");
$stmt->bindParam(':id', $id, PDO::PARAM_INT);
$stmt->execute();
$res = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$res) {
    echo '<div class="alert alert-danger">Grant record not found.</div>';
    exit;
}

$countries = [];
$countryStmt = $con->query("SELECT countries_name FROM countries ORDER BY (countries_name = 'India') DESC, countries_name ASC");
if ($countryStmt) {
    $countries = $countryStmt->fetchAll(PDO::FETCH_COLUMN);
}
$selectedCountry = $res['country'] ?? '';
if ($selectedCountry !== '' && !empty($countries) && !in_array($selectedCountry, $countries, true)) {
    array_unshift($countries, $selectedCountry);
}
?>
<head>
    <link rel="stylesheet" href="Qvision\commonstyle.css">
</head>
<div class="card card-primary">
    <div class="card-header">
        <h3 style="float: left;"><font size="5">EDIT GRANT DETAILS</font></h3>
       <button type="button" id="backGrantBtn" class="btn btn-dark" style="float: right;">
    BACK
</button>
    </div>

    <form method="POST" action="" id="grant_form">
        <input type="hidden" name="userrole" id="userrole" value="<?php echo htmlspecialchars($userrole ?? '', ENT_QUOTES, 'UTF-8'); ?>">
        <!-- Store the ID so it can be passed during the update submission -->
        <input type="hidden" name="id" id="edit_id" value="<?php echo (int)$res['id']; ?>">
        
        <table class="table table-bordered">
            <tr>
                <td>Grant Name <span class="text-danger">*</span></td>
                <td colspan="2"><input type="text" class="form-control" id="grant_name" name="grant_name" value="<?php echo htmlspecialchars($res['grant_name'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" required></td>
            </tr>
            <tr>
                <td>Country <span class="text-danger">*</span></td>
                <td colspan="2">
                    <?php if (!empty($countries)): ?>
                    <select class="form-control" id="country" name="country" required>
                        <option value="">-- Select Country --</option>
                        <?php foreach ($countries as $countryName): ?>
                            <option value="<?php echo htmlspecialchars($countryName, ENT_QUOTES, 'UTF-8'); ?>" <?php if ($selectedCountry === $countryName) echo 'selected'; ?>>
                                <?php echo htmlspecialchars($countryName, ENT_QUOTES, 'UTF-8'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php else: ?>
                    <input type="text" class="form-control" id="country" name="country" value="<?php echo htmlspecialchars($selectedCountry, ENT_QUOTES, 'UTF-8'); ?>" required>
                    <?php endif; ?>
                </td>
            </tr>
            <tr>
                <td>Start Date <span class="text-danger">*</span></td>
                <td colspan="2"><input type="date" class="form-control" id="start_date" name="start_date" value="<?php echo htmlspecialchars($res['start_date'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" required></td>
            </tr>
            <tr>
                <td>Deadline <span class="text-danger">*</span></td>
                <td colspan="2"><input type="date" class="form-control" id="deadline" name="deadline" value="<?php echo htmlspecialchars($res['deadline'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" required></td>
            </tr>
            <tr>
                <td>Status <span class="text-danger">*</span></td>
                <td colspan="2">
                    <select class="form-control" name="status" id="status" required>
                        <option value="">-- Select Status --</option>
                        <option value="submitted" <?php if(($res['status'] ?? '') == 'submitted') echo 'selected'; ?>>Submitted</option>
                        <option value="not selected" <?php if(($res['status'] ?? '') == 'not selected') echo 'selected'; ?>>Not Selected</option>
                        <option value="on process" <?php if(($res['status'] ?? '') == 'on process') echo 'selected'; ?>>On Process</option>
                    </select>
                </td>
            </tr>
            <tr>
                <td>Remarks (Feedback)</td>
                <td colspan="2"><textarea class="form-control" id="remarks" name="remarks" rows="3" placeholder="Enter feedback / remarks"><?php echo htmlspecialchars($res['remarks'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea></td>
            </tr>
            <tr>
                <td>Grant Amount <span class="text-danger">*</span></td>
                <td colspan="2"><input type="number" step="0.01" min="0" class="form-control" id="amount" name="amount" value="<?php echo htmlspecialchars($res['amount'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" required></td>
            </tr>
            <tr>
                <td>Contact Name <small class="text-muted">(Optional)</small></td>
                <td colspan="2"><input type="text" class="form-control" id="contact_name" name="contact_name" value="<?php echo htmlspecialchars($res['contact_name'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"></td>
            </tr>
            <tr>
                <td>Contact No <small class="text-muted">(Optional)</small></td>
                <td colspan="2"><input type="text" class="form-control" id="contact_no" name="contact_no" value="<?php echo htmlspecialchars($res['contact_no'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"></td>
            </tr>
            <tr>
                <td>Email <small class="text-muted">(Optional)</small></td>
                <td colspan="2"><input type="email" class="form-control" id="email" name="email" value="<?php echo htmlspecialchars($res['email'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"></td>
            </tr>
        </table>

        <input type="button" id="updateGrantBtn" name="submit" value="Update" class="btn btn-primary btn-md" style="float:right;position: relative;left: -5px;" onclick="update_grant()">
        <br><br>
    </form>
</div>

<script>

$("#backGrantBtn").off("click").on("click", function(e) {

    e.preventDefault();

    $.ajax({
        type: "POST",
        url: "qvision/BusinessProcess/grants/grants_list.php",

        success: function(data) {
            $("#main_content").html(data);
        },

        error: function(xhr, status, error) {
            console.log("Status:", xhr.status);
            console.log("Error:", error);
            console.log("Response:", xhr.responseText);

            alert("Unable to load Grants List.");
        }
    });

});

</script>
<script>
    function update_grant() {
        var grantName = $.trim($('#grant_name').val());
        var country = $.trim($('#country').val());
        var startDate = $.trim($('#start_date').val());
        var deadline = $.trim($('#deadline').val());
        var status = $.trim($('#status').val());
        var amount = $.trim($('#amount').val());
        var email = $.trim($('#email').val());

        if (!grantName) { alert("Please enter Grant Name."); $('#grant_name').focus(); return; }
        if (!country) { alert("Please select Country."); $('#country').focus(); return; }
        if (!startDate) { alert("Please select Start Date."); $('#start_date').focus(); return; }
        if (!deadline) { alert("Please select Deadline."); $('#deadline').focus(); return; }
        if (startDate && deadline && deadline < startDate) {
            alert("Deadline cannot be earlier than Start Date.");
            $('#deadline').focus();
            return;
        }
        if (!status) { alert("Please select Status."); $('#status').focus(); return; }
        if (amount === '' || isNaN(amount) || parseFloat(amount) < 0) {
            alert("Please enter a valid Grant Amount.");
            $('#amount').focus();
            return;
        }
        if (email !== '' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
            alert("Please enter a valid Email address.");
            $('#email').focus();
            return;
        }

        var data = $('#grant_form').serialize();
        $('#updateGrantBtn').prop('disabled', true);
        
        $.ajax({
            type: "POST",
            data: data,
            url: "qvision/BusinessProcess/grants/grant_update.php",
            success: function(response) {
                if ($.trim(response) === "Successfully updated") {
                    alert("Updated Successfully");
                    
                    // Try to load the list page
                    $.ajax({
                        type: "POST",
                        url: "qvision/BusinessProcess/grants/grants_list.php", 
                        success: function(data) {
                            $("#main_content").html(data);
                        },
                        error: function(xhr, status, error) {
                            // If it fails, this will tell you why
                            alert("Failed to redirect! Error: " + xhr.status + " " + error + ". Please check if the URL path to grants_list.php is exactly correct.");
                        }
                    });
                } else {
                    $('#updateGrantBtn').prop('disabled', false);
                    alert(response);
                }
            },
            error: function(xhr, status, error) {
                $('#updateGrantBtn').prop('disabled', false);
                alert("Error updating grant: " + error);
            }
        });
    }
</script>