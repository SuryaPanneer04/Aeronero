<?php
require '../../../connect.php';
include("../../../user.php");
$userrole = $_SESSION['userrole'];

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$stmt = $con->prepare("SELECT * FROM awards_master WHERE id = :id");
$stmt->bindParam(':id', $id, PDO::PARAM_INT);
$stmt->execute();
$res = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$res) {
    echo '<div class="alert alert-danger">Award record not found.</div>';
    exit;
}

$awardReceived = strtolower(trim($res['award_received'] ?? 'no'));
$existingImages = [];
if (!empty($res['award_images'])) {
    $decoded = json_decode($res['award_images'], true);
    if (is_array($decoded)) {
        $existingImages = $decoded;
    }
}
?>
<head>
    <link rel="stylesheet" href="Qvision\commonstyle.css">
</head>
<div class="card card-primary">
    <div class="card-header">
        <h3 style="float: left;"><font size="5">EDIT AWARD DETAILS</font></h3>
        <a onclick="back_award()" style="float: right;" data-toggle="modal" class="btn btn-dark">BACK</a>
    </div>

    <form method="POST" action="" id="award_form" enctype="multipart/form-data">
        <input type="hidden" name="userrole" id="userrole" value="<?php echo htmlspecialchars($userrole ?? '', ENT_QUOTES, 'UTF-8'); ?>">
        <input type="hidden" name="id" id="edit_id" value="<?php echo (int)$res['id']; ?>">
        
        <table class="table table-bordered">
            <tr>
                <td>Award Name <span class="text-danger">*</span></td>
                <td colspan="2"><input type="text" class="form-control" id="award_name" name="award_name" value="<?php echo htmlspecialchars($res['award_name'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" required></td>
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
                <td>Award <span class="text-danger">*</span></td>
                <td colspan="2">
                    <select class="form-control" name="award_received" id="award_received" onchange="toggleAwardImages()" required>
                        <option value="no" <?php if($awardReceived !== 'yes') echo 'selected'; ?>>No</option>
                        <option value="yes" <?php if($awardReceived === 'yes') echo 'selected'; ?>>Yes</option>
                    </select>
                </td>
            </tr>
            <tr id="award_images_row" style="<?php echo ($awardReceived === 'yes') ? '' : 'display: none;'; ?>">
                <td>Upload Images <span class="text-danger">*</span></td>
                <td colspan="2">
                    <?php if (!empty($existingImages)): ?>
                        <div style="margin-bottom: 10px;">
                            <strong>Existing Images</strong> <small class="text-muted">(uncheck to remove)</small>:<br>
                            <div style="display:flex;flex-wrap:wrap;gap:12px;margin-top:6px;">
                                <?php foreach ($existingImages as $imgFile): 
                                    $safeFile = htmlspecialchars($imgFile, ENT_QUOTES, 'UTF-8');
                                    $imgUrl = 'qvision/BusinessProcess/awards/uploads/' . rawurlencode($imgFile);
                                ?>
                                    <div style="border:1px solid #ddd;padding:6px;border-radius:6px;text-align:center;background:#f8f9fa;">
                                        <a href="<?php echo htmlspecialchars($imgUrl, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" style="display:block;margin-bottom:4px;">
                                            <img src="<?php echo htmlspecialchars($imgUrl, ENT_QUOTES, 'UTF-8'); ?>" alt="Award Image" style="width:70px;height:70px;object-fit:cover;border-radius:4px;">
                                        </a>
                                        <label style="font-size:12px;margin:0;cursor:pointer;">
                                            <input type="checkbox" class="keep-award-image" name="keep_images[]" value="<?php echo $safeFile; ?>" checked> Keep
                                        </label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                    <input type="file" class="form-control" id="award_images" name="award_images[]" accept="image/*" multiple>
                    <small class="text-muted">Upload additional or new image files (JPG, PNG, GIF, WEBP).</small>
                </td>
            </tr>
            <tr>
                <td>Contact Name</td>
                <td colspan="2"><input type="text" class="form-control" id="contact_name" name="contact_name" value="<?php echo htmlspecialchars($res['contact_name'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"></td>
            </tr>
            <tr>
                <td>Contact No</td>
                <td colspan="2"><input type="text" class="form-control" id="contact_no" name="contact_no" value="<?php echo htmlspecialchars($res['contact_no'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"></td>
            </tr>
            <tr>
                <td>Email</td>
                <td colspan="2"><input type="email" class="form-control" id="email" name="email" value="<?php echo htmlspecialchars($res['email'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"></td>
            </tr>
        </table>

        <input type="button" id="updateAwardBtn" name="submit" value="Update" class="btn btn-primary btn-md" style="float:right;position: relative;left: -5px;" onclick="update_award()">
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

    function update_award() {
        var awardName = $.trim($('#award_name').val());
        var startDate = $.trim($('#start_date').val());
        var deadline = $.trim($('#deadline').val());
        var status = $.trim($('#status').val());
        var awardReceived = $.trim($('#award_received').val());
        var email = $.trim($('#email').val());
        var keptCount = $('.keep-award-image:checked').length;
        var fileInput = $('#award_images')[0];
        var newFilesCount = fileInput ? fileInput.files.length : 0;

        if (!awardName) { alert("Please enter Award Name."); $('#award_name').focus(); return; }
        if (!startDate) { alert("Please select Start Date."); $('#start_date').focus(); return; }
        if (!deadline) { alert("Please select Deadline."); $('#deadline').focus(); return; }
        if (startDate && deadline && deadline < startDate) {
            alert("Deadline cannot be earlier than Start Date.");
            $('#deadline').focus();
            return;
        }
        if (!status) { alert("Please select Status."); $('#status').focus(); return; }
        if (awardReceived === 'yes' && keptCount === 0 && newFilesCount === 0) {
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
        $('#updateAwardBtn').prop('disabled', true);

        $.ajax({
            type: "POST",
            data: formData,
            contentType: false,
            processData: false,
            url: "qvision/BusinessProcess/awards/award_update.php",
            success: function(response) {
                if ($.trim(response) === "Successfully updated") {
                    alert("Updated Successfully");
                    $.ajax({
                        type: "POST",
                        url: "qvision/BusinessProcess/awards/awards_list.php",
                        success: function(listData) {
                            $("#main_content").html(listData);
                        }
                    });
                } else {
                    $('#updateAwardBtn').prop('disabled', false);
                    alert(response);
                }
            },
            error: function(xhr, statusText, error) {
                $('#updateAwardBtn').prop('disabled', false);
                alert("Error updating award: " + error);
            }
        });
    }
</script>