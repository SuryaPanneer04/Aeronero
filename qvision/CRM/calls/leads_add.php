<?php
require '../../../connect.php';
include("../../../user.php");
$userrole = $_SESSION['userrole'];
$currentDate = date("Y-m-d");
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lead Form</title>
    <script>
        function record_fetch(a) {
            var arr = a.split('-');
            var id = arr[0];
            $.ajax(
                {
                    type: 'GET',
                    data: 'id=' + id,
                    url: "qvision/CRM/calls/existing_data.php",
                    dataType: 'json',
                    success: function (value) {
                        if (value != null) {
                            $.each(value, function (index, element) {
                                $('#client_name').val(element.it_name);
                                var mob = element.it_mob1 || '';
                                if (mob.startsWith('+')) {
                                    var parts = mob.split(/[\s\-]/, 2);
                                    if (parts.length > 1) {
                                        $('input[name="country_code"]').val(parts[0].replace('+', ''));
                                        $('#contact').val(mob.substring(parts[0].length + 1));
                                    } else {
                                        $('#contact').val(mob);
                                    }
                                } else {
                                    $('#contact').val(mob);
                                }
                                $('#email').val(element.it_mail1);
                                $('#mail').val(element.it_mail2);
                                $('#address').val(element.address);
                                $('#website').val(element.website);
                            });
                        }
                    }
                })
        }
        function productstatus(value) {
            if (value == '3' || value == '4') {
                document.getElementById('services').style.visibility = "hidden";
            }
            else {
                document.getElementById('services').style.visibility = "visible";
            }
        }
        $(document).ready(function () {
            $("form[name='fupForm']").on("submit", function (ev) {
                ev.preventDefault();
                var $form = $(this);
                var $btn = $form.find("input[type='submit']");
                var formData = new FormData(this);
                // Combine country code and contact number if it doesn't already have one
                var countryCode = formData.get('country_code');
                var contactNo = formData.get('contact');
                if (countryCode && contactNo && !contactNo.startsWith('+')) {
                    var cc = countryCode.replace('+', ''); // strip any + they might have typed
                    formData.set('contact', '+' + cc + '-' + contactNo);
                }
                $btn.prop('disabled', true); // stop double submit
                $.ajax({
                    url: "qvision/CRM/calls/leads_submit.php",
                    method: "POST",
                    data: formData,
                    contentType: false,
                    processData: false,
                    dataType: "json",
                    success: function (res) {
                        if (res.status == 1) {
                            alert(res.message);
                            loadLeadsList();
                        } else {
                            alert(res.message || "Calls Not Added");
                            $btn.prop('disabled', false);
                        }
                    },
                    error: function () {
                        alert("Server error. Lead was not saved.");
                        $btn.prop('disabled', false);
                    }
                });
            });
        });
        function back() {
            loadLeadsList();
        }
    </script>
    <script>
        $(document).ready(function () {
            // Automatically trigger Individual mode on page load
            callstatus('2');
            $('#Product').on('change', function () {
                var Product = this.value;
                $.ajax({
                    url: "qvision/CRM/find_services.php",
                    type: "POST",
                    data: {
                        Product: Product
                    },
                    cache: false,
                    success: function (result) {
                        $("#services").html(result);
                    }
                });
            });
        });
        function cusstatus(value) {
            if (value == '4') {
                document.getElementById("cli2").style.display = "revert";
            } else {
                document.getElementById("cli2").style.display = "none";
            }
            if (value == '3') {
                document.getElementById("cli1").style.display = "revert";
            } else {
                document.getElementById("cli1").style.display = "none";
            }
        }
        function callstatus(value) {
            if (value == '1') {
                document.getElementById("cor2").style.display = "revert";
                document.getElementById("cor3").style.display = "revert";
                document.getElementById("cli2").style.display = "none";
            } else {
                document.getElementById("cor2").style.display = "none";
                document.getElementById("cor3").style.display = "none";
            }
            if (value == '2') {
                document.getElementById("ind1").style.display = "revert";
                document.getElementById("comp1").style.display = "none";
                document.getElementById("comp2").style.display = "none";
                document.getElementById("cor3").style.display = "revert";
            } else {
                document.getElementById("ind1").style.display = "none";
            }
        }
        function clientstatus(value) {
            if (value == '1') {
                document.getElementById("comp2").style.display = "revert";
            } else {
                document.getElementById("comp2").style.display = "none";
            }
            if (value == '2') {
                document.getElementById("comp1").style.display = "revert";
            } else {
                document.getElementById("comp1").style.display = "none";
            }
        }
    </script>
    <script>
        // ===== Notes Entry : per-row Add / Remove =====
        var TODAY = '<?php echo $currentDate; ?>';
        function buildNoteRow() {
            return '<tr class="note-row">' +
                '<td class="row-no text-center"></td>' +
                '<td><input type="text" class="form-control" name="feedback1[]" placeholder="Enter Notes"></td>' +
                '<td><input type="text" class="form-control" name="feedback_date1[]" value="' + TODAY + '" readonly></td>' +
                '<td><input type="date" class="form-control" name="fed_date1[]"></td>' +
                '<td class="text-nowrap">' +
                '<button type="button" class="btn btn-success btn-sm btn-add-row" title="Add row below">+ Add</button> ' +
                '<button type="button" class="btn btn-danger btn-sm btn-remove-row" title="Remove this row">- Remove</button>' +
                '</td></tr>';
        }
        function renumberNoteRows() {
            $('#notes_body .note-row').each(function (i) {
                $(this).find('.row-no').text(i + 1);
            });
        }
        // delegated, so it also works for rows added later
        $(document).on('click', '.btn-add-row', function () {
            $(this).closest('tr').after(buildNoteRow());
            renumberNoteRows();
        });
        $(document).on('click', '.btn-remove-row', function () {
            if ($('#notes_body .note-row').length === 1) {
                alert("You can't delete all the rows");
                return;
            }
            $(this).closest('tr').remove();
            renumberNoteRows();
        });
        $(document).ready(function () {
            renumberNoteRows();
        });
        //Mobile Number Validation
        $(".mob").change(function () {
            var inputvalues = $(this).val();
            var regex = /^[0-9\-\+\s]{4,20}$/;
            if (!regex.test(inputvalues)) {
                $(".mob").val("");
                alert("Please Enter Valid Contact Number");
                return regex.test(inputvalues);
            }
        });
        $(".wmob").change(function () {
            var inputvalues = $(this).val();
            var regex = /^[0-9\-\+\s]{4,20}$/;
            if (!regex.test(inputvalues)) {
                $(".wmob").val("");
                alert("Please Enter Valid Mobile Number");
                return regex.test(inputvalues);
            }
        });
        //Mail validations
        $(".finmail").change(function () {
            var inputvalues = $(this).val();
            var regex = /^([a-zA-Z0-9_\.\-])+\@(([a-zA-Z0-9\-])+\.)+([a-zA-Z0-9]{2,4})+$/;
            if (!regex.test(inputvalues)) {
                $(".finmail").val("");
                alert("Please Enter Valid Mail ID");
                return regex.test(inputvalues);
            }
        });
        $(".mail").change(function () {
            var inputvalues = $(this).val();
            var regex = /^([a-zA-Z0-9_\.\-])+\@(([a-zA-Z0-9\-])+\.)+([a-zA-Z0-9]{2,4})+$/;
            if (!regex.test(inputvalues)) {
                $(".mail").val("");
                alert("Please Enter Valid Mail ID");
                return regex.test(inputvalues);
            }
        });
        function loadLeadsList() {
            $.ajax({
                type: "POST",
                url: "qvision/CRM/calls/leads_list.php",
                success: function (html) {
                    $("#main_content").html(html);
                },
                error: function () {
                    alert("Unable to load Leads List.");
                }
            });
        }
    </script>
</head>

<body>
    <div class="card">
        <div class="card-header">
            <a onclick="return back()" style="float: right;" data-toggle="modal" class="btn btn-primary">Back</a>
        </div>
        <div class="card-body">
            <div class="tab-content">
                <div class="active tab-pane" id="for_employment">
                    <form method="POST" name="fupForm" id="fupForm" enctype="multipart/form-data">
                        <table class="table table-bordered">
                            <tr>
                                <td colspan="6">
                                    <center><b>New Leads</b></center>
                                </td>
                            </tr>
                            <tr style="display: none;">
                                <td>Call Type</td>
                                <td colspan="5">
                                    <select class="form-control" id="cust_type" name="cust_type"
                                        onchange="callstatus(this.value)">
                                        <option value="">Choose Type</option>
                                        <option value="1">Corporate</option>
                                        <option value="2" selected>Individual</option>
                                    </select>
                                </td>
                            </tr>
                            <tr>
                                <td>Call Source</td>
                                <td colspan="5">
                                    <select class="form-control" id="Call_type" name="Call_type" required>
                                        <option value="">Choose Source</option>
                                        <?php
                                        $stmt = $con->query("
                                            SELECT id, name
                                            FROM lead_sources
                                            WHERE status = 1
                                            ORDER BY name ASC
                                        ");
                                        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                                            ?>
                                            <option value="<?= (int) $row['id'] ?>">
                                                <?= htmlspecialchars($row['name'], ENT_QUOTES, 'UTF-8') ?>
                                            </option>
                                        <?php } ?>
                                    </select>
                                </td>
                            </tr>
                            <tr id="cor2" style="display:none;">
                                <td>Client Type</td>
                                <td colspan="5">
                                    <select class="form-control" id="client_type" name="client_type"
                                        onchange="clientstatus(this.value)">
                                        <option value="">Choose Client Type</option>
                                        <option value="2">New</option>
                                        <option value="1">Existing</option>
                                    </select>
                                </td>
                            </tr>
                            <tr id="ind1">
                                <td>Individual Customer Type</td>
                                <td colspan="5">
                                    <select class="form-control" id="client_type1" name="client_type1"
                                        onchange="cusstatus(this.value)">
                                        <option value="">Choose Customer Type</option>
                                        <option value="3">New</option>
                                        <option value="4">Existing</option>
                                    </select>
                                </td>
                            </tr>
                            <tr id="comp1" style="display:none;">
                                <td>Company Name*</td>
                                <td colspan="5"><input type="text" class="form-control" placeholder="Enter Company Name"
                                        id="client_org1" name="client_org1"></td>
                            </tr>
                            <tr id="comp2" style="display:none;">
                                <td>Company Name*</td>
                                <td colspan="5">
                                    <select class="form-control" name="client_orgg" onChange="record_fetch(this.value)"
                                        id="client_orgg">
                                        <option value="">Choose Company Name</option>
                                        <?php
                                        $query = $con->query("SELECT distinct org_name,id as org_id FROM new_client_master");
                                        while ($row_fetch = $query->fetch()) { ?>
                                            <option
                                                value="<?php echo $row_fetch['org_id']; ?>-<?php echo $row_fetch['org_name']; ?>">
                                                <?php echo $row_fetch['org_name']; ?>
                                            </option>
                                        <?php } ?>
                                    </select>
                                </td>
                            </tr>
                            <tr id="cli1">
                                <td>Client Name*</td>
                                <td colspan="5"><input type="text" class="form-control" id="client_name"
                                        placeholder="Enter Name" name="client_name"
                                        onKeyPress="return ValidateAlpha(event);"></td>
                            </tr>
                            <script>
                                function ValidateAlpha(evt) {
                                    var keyCode = (evt.which) ? evt.which : evt.keyCode
                                    if ((keyCode < 65 || keyCode > 90) && (keyCode < 97 || keyCode > 123) && keyCode != 32)
                                        return false;
                                    return true;
                                }
                            </script>
                            <tr id="cli2" style="display:none;">
                                <td>Client Name*</td>
                                <td colspan="5">
                                    <select class="form-control" name="client_org" id="client_org">
                                        <option value="">Choose Client Name</option>
                                        <?php
                                        $query = $con->query("SELECT distinct client_name,id FROM individual_form");
                                        while ($row_fetch = $query->fetch()) { ?>
                                            <option value="<?php echo $row_fetch['client_name']; ?>">
                                                <?php echo $row_fetch['client_name']; ?>
                                            </option>
                                        <?php } ?>
                                    </select>
                                </td>
                            </tr>
                            <tr>
                                <td>Contact Number*</td>
                                <td colspan="5">
                                    <div style="display: flex; align-items: center;">
                                        <span
                                            style="padding: 0 10px; border: 1px solid #ccc; background: #eee; height: 38px; display: flex; align-items: center; border-right: 0;">+</span>
                                        <input type="text" class="form-control" name="country_code"
                                            style="width: 70px; margin-right: 5px; border-left: 0; border-top-left-radius: 0; border-bottom-left-radius: 0;"
                                            placeholder="Code" required>
                                        <input type="text" class="form-control mob" maxlength="15" id="contact"
                                            placeholder="Enter Contact No" name="contact" required style="width: 100%;">
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td>Whatsapp Number</td>
                                <td colspan="5"><input type="text" maxlength="10" class="form-control wmob"
                                        id="whatsapp" placeholder="Enter Whatsapp No" name="whatsapp"></td>
                            </tr>
                            <tr>
                                <td>Email Id</td>
                                <td colspan="5"><input type="mail" class="form-control finmail" id="email"
                                        placeholder="Enter Email" name="email" autocomplete="off"></td>
                            </tr>
                            <tr>
                                <td>Alternative Mail_id</td>
                                <td colspan="5">
                                    <input type="mail" id="mail" name="mail" class="form-control mail"
                                        placeholder="Enter Mail">
                                </td>
                            </tr>
                            <tr>
                                <td>Location</td>
                                <td colspan="5"><input type="text" class="form-control" id="address"
                                        placeholder="Enter Address" name="address"></td>
                            </tr>
                            <tr id="cor3">
                                <td>Website</td>
                                <td colspan="5"><input type="text" class="form-control" id="website"
                                        placeholder="Enter Website" name="website"></td>
                            </tr>
                            <tr>
                                <td>Product/Service</td>
                                <td colspan="5">
                                    <select name="Product" class="form-control" id="Product"
                                        onchange="productstatus(this.value)" required>
                                        <option>Select</option>
                                        <option value="1">Product</option>
                                        <option value="2">Services</option>
                                    </select>
                                </td>
                            </tr>
                            <tr>
                                <!-- UI label is "Notes"; DB column is still `remarks` -->
                                <td>Notes</td>
                                <td colspan="5"><input type="text" class="form-control" id="remarks"
                                        placeholder="Enter Notes" name="remarks"></td>
                            </tr>
                            <tr>
                                <td>Lead Status</td>
                                <td colspan="5">
                                    <label for="is_completed" style="margin:0; cursor:pointer;">
                                        <input type="checkbox" id="is_completed" name="is_completed" value="1"
                                            style="width:18px;height:18px;vertical-align:middle;margin-right:6px;">
                                        Mark this lead as <b>Completed</b>
                                    </label>
                                </td>
                            </tr>
                        </table>
                        <h3>
                            <center>Notes Entry</center>
                        </h3>
                        <table class="table table-bordered" id="new_tab">
                            <thead>
                                <tr>
                                    <th style="width:50px;">#</th>
                                    <th>Notes</th>
                                    <th>Notes Date</th>
                                    <th>Followup Date</th>
                                    <th style="width:170px;">Action</th>
                                </tr>
                            </thead>
                            <tbody id="notes_body">
                                <tr class="note-row">
                                    <td class="row-no text-center">1</td>
                                    <td><input type="text" class="form-control" name="feedback1[]"
                                            placeholder="Enter Notes" required></td>
                                    <td><input type="text" class="form-control" name="feedback_date1[]"
                                            value="<?php echo $currentDate; ?>" readonly></td>
                                    <td><input type="date" class="form-control" name="fed_date1[]"></td>
                                    <td class="text-nowrap">
                                        <button type="button" class="btn btn-success btn-sm btn-add-row"
                                            title="Add row below">+ Add</button>
                                        <button type="button" class="btn btn-danger btn-sm btn-remove-row"
                                            title="Remove this row">- Remove</button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                        <div>
                            <input type="submit" class="btn btn-success" name="save" value="save">
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</body>

</html>