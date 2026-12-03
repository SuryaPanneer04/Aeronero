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
        <h3 class="card-title"><font size="5">GRANTS LIST</font></h3>
        <a onclick="add_grant()" style="float: right;" data-toggle="modal" class="btn btn-primary">ADD</a>
    </div>
    
    <div class="card-body">
        <table class="table table-striped table-bordered table-hover display nowrap" id="example1" style="width:100%">
            <thead>
                <th>Grant Name</th>
                <th>Country</th>
                <th>Start Date</th>
                <th>Deadline</th>
                <th>Status</th>
                <th>Remarks (Feedback)</th>
                <th>Grant Amount</th>
                <th>Contact Name</th>
                <th>Contact No</th>
                <th>Email</th>
                <th>Tools</th>
            </thead>
            <tbody>
                <?php
                $emp_sql = $con->query("SELECT * FROM grants_master ORDER BY id DESC");

                while($emp_res = $emp_sql->fetch(PDO::FETCH_ASSOC))
                {
                    $statusVal = strtolower(trim($emp_res['status'] ?? ''));
                ?>
                    <tr>
                        <td><?php echo htmlspecialchars($emp_res['grant_name'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo htmlspecialchars($emp_res['country'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo htmlspecialchars($emp_res['start_date'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo htmlspecialchars($emp_res['deadline'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>

                        <td>
                            <?php
                            if($statusVal == 'submitted') {
                                echo '<span style="color:green;text-align:center;"><b>Submitted</b></span>';
                            } elseif($statusVal == 'not selected') {
                                echo '<span style="color:red;text-align:center;"><b>Not Selected</b></span>';
                            } elseif($statusVal == 'on process') {
                                echo '<span style="color:#007bff;text-align:center;"><b>On Process</b></span>';
                            } else {
                                echo '<span style="color:orange;text-align:center;"><b>' . htmlspecialchars(ucwords($statusVal), ENT_QUOTES, 'UTF-8') . '</b></span>';
                            }
                            ?>
                        </td>

                        <td><?php echo nl2br(htmlspecialchars($emp_res['remarks'] ?? '', ENT_QUOTES, 'UTF-8')); ?></td>
                        <td><?php echo $emp_res['amount'] !== null && $emp_res['amount'] !== '' ? number_format((float)$emp_res['amount'], 2) : '0.00'; ?></td>
                        <td><?php echo !empty($emp_res['contact_name']) ? htmlspecialchars($emp_res['contact_name'], ENT_QUOTES, 'UTF-8') : '-'; ?></td>
                        <td><?php echo !empty($emp_res['contact_no']) ? htmlspecialchars($emp_res['contact_no'], ENT_QUOTES, 'UTF-8') : '-'; ?></td>
                        <td><?php echo !empty($emp_res['email']) ? htmlspecialchars($emp_res['email'], ENT_QUOTES, 'UTF-8') : '-'; ?></td>

                        <td>
                            <button class="btn btn-success btn-sm edit btn-flat"
                                data-id="<?php echo (int)$emp_res['id']; ?>"
                                onclick="grant_edit(<?php echo (int)$emp_res['id']; ?>)">
                                <i class="fa fa-edit"></i> Edit
                            </button>
                        </td>
                    </tr>
                <?php
                }
                ?>
            </tbody>
        </table>
    </div>
</div>

<script>
$(document).ready(function() {
    $('#example1').DataTable({
        "scrollX": true,
        "order": []
    });
});
</script>

<script>
    function add_grant()
    {
        $.ajax({
            type:"POST",
            url:"qvision/BusinessProcess/grants/new_grant.php",
            success:function(data){
                $("#main_content").html(data);
            }
        })
    }
    
    function grant_edit(v)
    {
        $.ajax({
            type:"POST",
            url:"qvision/BusinessProcess/grants/edit_grant.php?id="+v,
            success:function(data){
                $("#main_content").html(data);
            }
        })
    }
</script>