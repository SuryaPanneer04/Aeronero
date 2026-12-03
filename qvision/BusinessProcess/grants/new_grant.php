<?php
require '../../../connect.php';
include("../../../user.php");
$userrole=$_SESSION['userrole'];

$countries = [];
$countryStmt = $con->query("SELECT countries_name FROM countries ORDER BY (countries_name = 'India') DESC, countries_name ASC");
if ($countryStmt) {
    $countries = $countryStmt->fetchAll(PDO::FETCH_COLUMN);
}
?>
<head>
    <link rel="stylesheet" href="Qvision\commonstyle.css">
</head>
<div class="card card-primary">
    <div class="card-header">
        <h3 style="float: left;"><font size="5">ADD GRANT DETAILS</font></h3>
        <a href="javascript:void(0);" onclick="back_grant();" style="float: right;" class="btn btn-dark">BACK</a>
    </div>

    <form method="POST" action="" id="grant_form">
        <input type="hidden" name="userrole" id="userrole" value="<?php echo htmlspecialchars($userrole ?? '', ENT_QUOTES, 'UTF-8'); ?>">
        <table class="table table-bordered">
            <tr>
                <td>Grant Name <span class="text-danger">*</span></td>
                <td colspan="2"><input type="text" class="form-control" id="grant_name" name="grant_name" placeholder="Enter Grant Name" required></td>
            </tr>
            <tr>
                <td>Country <span class="text-danger">*</span></td>
                <td colspan="2">
                    <?php if (!empty($countries)): ?>
                    <select class="form-control" id="country" name="country" required>
                        <option value="">-- Select Country --</option>
                        <?php foreach ($countries as $countryName): ?>
                            <option value="<?php echo htmlspecialchars($countryName, ENT_QUOTES, 'UTF-8'); ?>">
                                <?php echo htmlspecialchars($countryName, ENT_QUOTES, 'UTF-8'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php else: ?>
                    <input type="text" class="form-control" id="country" name="country" placeholder="Enter Country" required>
                    <?php endif; ?>
                </td>
            </tr>
            <tr>
                <td>Start Date <span class="text-danger">*</span></td>
                <td colspan="2"><input type="date" class="form-control" id="start_date" name="start_date" required></td>
            </tr>
            <tr>
                <td>Deadline <span class="text-danger">*</span></td>
                <td colspan="2"><input type="date" class="form-control" id="deadline" name="deadline" required></td>
            </tr>
            <tr>
                <td>Status <span class="text-danger">*</span></td>
                <td colspan="2">
                    <select class="form-control" name="status" id="status" required>
                        <option value="">-- Select Status --</option>
                        <option value="submitted">Submitted</option>
                        <option value="not selected">Not Selected</option>
                        <option value="on process">On Process</option>
                    </select>
                </td>
            </tr>
            <tr>
                <td>Remarks (Feedback)</td>
                <td colspan="2"><textarea class="form-control" id="remarks" name="remarks" rows="3" placeholder="Enter feedback / remarks"></textarea></td>
            </tr>
            <tr>
                <td>Grant Amount <span class="text-danger">*</span></td>
                <td colspan="2"><input type="number" step="0.01" min="0" class="form-control" id="amount" name="amount" placeholder="0.00" required></td>
            </tr>
            <tr>
                <td>Contact Name <small class="text-muted">(Optional)</small></td>
                <td colspan="2"><input type="text" class="form-control" id="contact_name" name="contact_name" placeholder="Enter Contact Name"></td>
            </tr>
            <tr>
                <td>Contact No <small class="text-muted">(Optional)</small></td>
                <td colspan="2"><input type="text" class="form-control" id="contact_no" name="contact_no" placeholder="Enter Contact No"></td>
            </tr>
            <tr>
                <td>Email <small class="text-muted">(Optional)</small></td>
                <td colspan="2"><input type="email" class="form-control" id="email" name="email" placeholder="Enter Email"></td>
            </tr>
        </table>

        <input type="button" id="submitGrantBtn" name="submit" value="Submit" class="btn btn-primary btn-md" style="float:right;position: relative;left: -5px;" onclick="save_grant()">
        <br><br>
    </form>
</div>

<script>
    function back_grant() {
    $.ajax({
        type: "POST",
        url: "qvision/BusinessProcess/grants/grants_list.php",
        success: function(data) {
            $("#main_content").html(data);
        },
        error: function(xhr, status, error) {
            console.log("Error loading grants list:", error);
            alert("Unable to load Grants List.");
        }
    });
}
</script>
<script>
    function save_grant() {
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

        var id = 0;
        var data = $('#grant_form').serialize();
        $('#submitGrantBtn').prop('disabled', true);

        $.ajax({
            type: "POST",
            data: data + "&id=" + id,
            url: "qvision/BusinessProcess/grants/grant_submit.php",
            success: function(response) {
                if ($.trim(response) === "Successfully inserted") {
                    alert("Submitted Successfully");
                    
                    // Redirect back to grants list using AJAX
                    $.ajax({
                        type: "POST",
                        url: "qvision/BusinessProcess/grants/grants_list.php",
                        success: function(data) {
                            $("#main_content").html(data);
                        }
                    });
                } else {
                    $('#submitGrantBtn').prop('disabled', false);
                    alert(response);
                }
            },
            error: function(xhr, status, error) {
                $('#submitGrantBtn').prop('disabled', false);
                alert("Error submitting grant: " + error);
            }
        });
    }
</script>