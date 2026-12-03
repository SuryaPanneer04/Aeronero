<?php
require '../../../connect.php';
include("../../../user.php");
$userrole=$_SESSION['userrole'];
?>
<head>
    <link rel="stylesheet" href="Qvision\commonstyle.css">
</head>
<div class="card card-primary">
    <div class="card-header">
        <h3 style="float: left;"><font size="5">ADD AWARD DETAILS</font></h3>
        <a onclick="back_award()" style="float: right;" data-toggle="modal" class="btn btn-dark">BACK</a>
    </div>

    <form method="POST" action="" id="award_form" enctype="multipart/form-data">
        <input type="hidden" name="userrole" id="userrole" value="<?php echo htmlspecialchars($userrole ?? '', ENT_QUOTES, 'UTF-8'); ?>">
        <table class="table table-bordered">
            <tr>
                <td>Award Name <span class="text-danger">*</span></td>
                <td colspan="2"><input type="text" class="form-control" id="award_name" name="award_name" placeholder="Enter Award Name" required></td>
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
                <td>Award <span class="text-danger">*</span></td>
                <td colspan="2">
                    <select class="form-control" name="award_received" id="award_received" onchange="toggleAwardImages()" required>
                        <option value="no">No</option>
                        <option value="yes">Yes</option>
                    </select>
                </td>
            </tr>
            <tr id="award_images_row" style="display: none;">
                <td>Upload Images <span class="text-danger">*</span></td>
                <td colspan="2">
                    <input type="file" class="form-control" id="award_images" name="award_images[]" accept="image/*" multiple>
                    <small class="text-muted">You can select one or multiple image files (JPG, PNG, GIF, WEBP).</small>
                </td>
            </tr>
            <tr>
                <td>Contact Name</td>
                <td colspan="2"><input type="text" class="form-control" id="contact_name" name="contact_name" placeholder="Enter Contact Name"></td>
            </tr>
            <tr>
                <td>Contact No</td>
                <td colspan="2"><input type="text" class="form-control" id="contact_no" name="contact_no" placeholder="Enter Contact No"></td>
            </tr>
            <tr>
                <td>Email</td>
                <td colspan="2"><input type="email" class="form-control" id="email" name="email" placeholder="Enter Email"></td>
            </tr>
        </table>

        <input type="button" id="submitAwardBtn" name="submit" value="Submit" class="btn btn-primary btn-md" style="float:right;position: relative;left: -5px;" onclick="save_award()">
        <br><br>
    </form>
</div>

<script>
    function toggleAwardImages() {
        var val = $('#award_received').val();
        if (val === 'yes') {
            $('#award_images_row').show();
        } else {
            $('#award_images_row').hide();
            $('#award_images').val('');
        }
    }

    function back_award() {
        $.ajax({
            type: "POST",
            url: "qvision/BusinessProcess/awards/awards_list.php",
            success: function(data) {
                $("#main_content").html(data);
            }
        });
    }

    function save_award() {
        var awardName = $.trim($('#award_name').val());
        var startDate = $.trim($('#start_date').val());
        var deadline = $.trim($('#deadline').val());
        var status = $.trim($('#status').val());
        var awardReceived = $.trim($('#award_received').val());
        var email = $.trim($('#email').val());
        var fileInput = $('#award_images')[0];

        if (!awardName) { alert("Please enter Award Name."); $('#award_name').focus(); return; }
        if (!startDate) { alert("Please select Start Date."); $('#start_date').focus(); return; }
        if (!deadline) { alert("Please select Deadline."); $('#deadline').focus(); return; }
        if (startDate && deadline && deadline < startDate) {
            alert("Deadline cannot be earlier than Start Date.");
            $('#deadline').focus();
            return;
        }
        if (!status) { alert("Please select Status."); $('#status').focus(); return; }
        if (awardReceived === 'yes' && (!fileInput || fileInput.files.length === 0)) {
            alert("Please upload at least one image when Award is Yes.");
            $('#award_images').focus();
            return;
        }
        if (email !== '' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
            alert("Please enter a valid Email address.");
            $('#email').focus();
            return;
        }

        var formData = new FormData($('#award_form')[0]);
        $('#submitAwardBtn').prop('disabled', true);

        $.ajax({
            type: "POST",
            data: formData,
            contentType: false,
            processData: false,
            url: "qvision/BusinessProcess/awards/award_submit.php",
            success: function(response) {
                if ($.trim(response) === "Successfully inserted") {
                    alert("Submitted Successfully");
                    $.ajax({
                        type: "POST",
                        url: "qvision/BusinessProcess/awards/awards_list.php",
                        success: function(listData) {
                            $("#main_content").html(listData);
                        }
                    });
                } else {
                    $('#submitAwardBtn').prop('disabled', false);
                    alert(response);
                }
            },
            error: function(xhr, statusText, error) {
                $('#submitAwardBtn').prop('disabled', false);
                alert("Error submitting award: " + error);
            }
        });
    }
</script>