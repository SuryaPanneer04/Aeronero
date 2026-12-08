<?php
require '../../../connect.php';
include("../../../user.php");
$currentDate = date("Y-m-d");
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    echo '<div class="alert alert-danger">Invalid Lead ID.</div>';
    exit;
}
$stmt = $con->prepare("SELECT * FROM crm_leads WHERE id = :id LIMIT 1");
$stmt->execute(['id' => $id]);
$lead = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$lead) {
    echo '<div class="alert alert-danger">Lead not found.</div>';
    exit;
}
function leadValue($value)
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}
$sourceStmt = $con->query(
    "SELECT id, name FROM lead_sources WHERE status = 1 ORDER BY name"
);
$sources = $sourceStmt->fetchAll(PDO::FETCH_ASSOC);
// Split stored contact "+91-9876543210" into code + number
$contactRaw = trim((string) ($lead['contact'] ?? ''));
$countryCode = '';
$contactNo = $contactRaw;
if ($contactRaw !== '' && $contactRaw[0] === '+') {
    $parts = explode('-', $contactRaw, 2);
    if (count($parts) === 2) {
        $countryCode = ltrim($parts[0], '+');
        $contactNo = $parts[1];
    }
}
// Existing notes
$notesStmt = $con->prepare("
    SELECT id, feedback, feedback_date, followup_date
    FROM crm_leads_feedback
    WHERE lead_id = :lead_id
    ORDER BY id ASC
");
$notesStmt->execute(['lead_id' => $id]);
$notes = $notesStmt->fetchAll(PDO::FETCH_ASSOC);
if (!$notes) {
    $notes = [[
        'id' => 0,
        'feedback' => '',
        'feedback_date' => $currentDate,
        'followup_date' => ''
    ]];
}
?>
<section class="content">
    <div class="container-fluid">
        <div class="card">
            <div class="card-header">
                <i class="fa fa-edit"></i> Edit Lead
                <button type="button" class="btn btn-primary btn-sm" style="float:right" onclick="editLeadBack()">
                    Back
                </button>
            </div>
            <div class="card-body">
                <form id="editLeadForm" enctype="multipart/form-data">
                    <input type="hidden" name="id" value="<?= (int) $lead['id'] ?>">
                    <table class="table table-bordered">
                        <tr>
                            <th style="width:25%">Call Source</th>
                            <td>
                                <!-- <select> ignores readonly, so it is disabled and the
                                     value is sent through the hidden input below -->
                                <input type="hidden" name="Call_type"
                                    value="<?= (int) $lead['call_source'] ?>">
                                <select class="form-control" disabled
                                    style="background:#e9ecef; cursor:not-allowed;">
                                    <option value="">Choose Source</option>
                                    <?php foreach ($sources as $source): ?>
                                        <option value="<?= (int) $source['id'] ?>"
                                            <?= (string) $lead['call_source'] ===
                                                (string) $source['id'] ? 'selected' : '' ?>>
                                            <?= leadValue($source['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                        </tr>
                        <tr>
                            <th>Client Organisation Name</th>
                            <td>
                                <input type="text" class="form-control" name="client_org1"
                                    value="<?= leadValue($lead['client_org']) ?>">
                            </td>
                        </tr>
                        <tr>
                            <th>Client Name</th>
                            <td>
                                <input type="text" class="form-control" name="client_name"
                                    value="<?= leadValue($lead['client_name']) ?>" readonly>
                            </td>
                        </tr>
                        <tr>
                            <th>Contact Number</th>
                            <td>
                                <div style="display:flex; align-items:center;">
                                    <span
                                        style="padding:0 10px; border:1px solid #ccc; background:#eee; height:38px; display:flex; align-items:center; border-right:0;">+</span>
                                    <input type="text" class="form-control" name="country_code"
                                        style="width:70px; margin-right:5px; border-left:0; border-top-left-radius:0; border-bottom-left-radius:0;"
                                        placeholder="Code" value="<?= leadValue($countryCode) ?>" readonly>
                                    <input type="text" class="form-control" maxlength="15" name="contact"
                                        placeholder="Enter Contact No" value="<?= leadValue($contactNo) ?>"
                                        readonly style="width:100%;">
                                </div>
                            </td>
                        </tr>
                        <tr>
                            <th>WhatsApp Number</th>
                            <td>
                                <input type="text" maxlength="10" class="form-control wmob" name="whatsapp"
                                    placeholder="Enter Whatsapp No" value="<?= leadValue($lead['whatsapp']) ?>">
                            </td>
                        </tr>
                        <tr>
                            <th>Email ID</th>
                            <td>
                                <input type="email" class="form-control finmail" name="email" autocomplete="off"
                                    placeholder="Enter Email" value="<?= leadValue($lead['email']) ?>">
                            </td>
                        </tr>
                        <tr>
                            <th>Alternative Email</th>
                            <td>
                                <input type="email" class="form-control finmail" name="mail"
                                    placeholder="Enter Mail" value="<?= leadValue($lead['alternative_email']) ?>">
                            </td>
                        </tr>
                        <tr>
                            <th>Website</th>
                            <td>
                                <input type="text" class="form-control" name="website"
                                    value="<?= leadValue($lead['website']) ?>">
                            </td>
                        </tr>
                        <tr>
                            <th>Address</th>
                            <td>
                                <textarea class="form-control" name="address"
                                    rows="3"><?= leadValue($lead['address']) ?></textarea>
                            </td>
                        </tr>
                        <tr>
                            <th>Product / Service</th>
                            <td>
                                <select class="form-control" name="Product" id="Product">
                                    <option value="">Select</option>
                                    <option value="1" <?= (string) $lead['product_service'] === '1' ? 'selected' : '' ?>>
                                        Product</option>
                                    <option value="2" <?= (string) $lead['product_service'] === '2' ? 'selected' : '' ?>>
                                        Services</option>
                                </select>
                            </td>
                        </tr>
                        <tr>
                            <!-- UI label is "Notes"; DB column is still `remarks` -->
                            <th>Notes</th>
                            <td>
                                <input type="text" class="form-control" name="remarks" placeholder="Enter Notes"
                                    value="<?= leadValue($lead['remarks']) ?>">
                            </td>
                        </tr>
                        <tr>
                            <th>Lead Status</th>
                            <td>
                                <label for="edit_is_completed" style="margin:0; cursor:pointer;">
                                    <input type="checkbox" id="edit_is_completed" name="is_completed" value="1"
                                        style="width:18px;height:18px;vertical-align:middle;margin-right:6px;"
                                        <?= !empty($lead['is_completed']) ? 'checked' : '' ?>>
                                    Mark this lead as <b>Completed</b>
                                </label>
                            </td>
                        </tr>
                    </table>
                    <h3>
                        <center>Notes Entry</center>
                    </h3>
                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                <th style="width:50px;">#</th>
                                <th>Notes</th>
                                <th>Notes Date</th>
                                <th>Followup Date</th>
                                <th style="width:170px;">Action</th>
                            </tr>
                        </thead>
                        <tbody id="edit_notes_body">
                            <?php foreach ($notes as $n): ?>
                                <tr class="note-row">
                                    <td class="row-no text-center"></td>
                                    <td>
                                        <input type="hidden" name="feedback_id1[]" value="<?= (int) $n['id'] ?>">
                                        <input type="text" class="form-control" name="feedback1[]"
                                            placeholder="Enter Notes" value="<?= leadValue($n['feedback']) ?>">
                                    </td>
                                    <td>
                                        <input type="text" class="form-control" name="feedback_date1[]"
                                            value="<?= leadValue(substr((string) ($n['feedback_date'] ?: $currentDate), 0, 10)) ?>"
                                            readonly>
                                    </td>
                                    <td>
                                        <input type="date" class="form-control" name="fed_date1[]"
                                            value="<?= leadValue(substr((string) ($n['followup_date'] ?? ''), 0, 10)) ?>">
                                    </td>
                                    <td class="text-nowrap">
                                        <button type="button" class="btn btn-success btn-sm edit-btn-add-row"
                                            title="Add row below">+ Add</button>
                                        <button type="button" class="btn btn-danger btn-sm edit-btn-remove-row"
                                            title="Remove this row">- Remove</button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <button type="button" class="btn btn-primary" id="updateLeadBtn" onclick="updateLead()">
                        <i class="fa fa-save"></i> Update Lead
                    </button>
                    <button type="button" class="btn btn-secondary" onclick="editLeadBack()">
                        Cancel
                    </button>
                </form>
                <div id="leadEditMessage" style="margin-top:12px"></div>
            </div>
        </div>
    </div>
</section>
<script>
    var TODAY = '<?= $currentDate ?>';
    function editLeadBack() {
        if (typeof loadLeadsList === 'function') {
            loadLeadsList();
        } else {
            $('#main_content').load('qvision/CRM/calls/leads_list.php');
        }
    }
    // ===== Notes rows =====
    function buildEditNoteRow() {
        return '<tr class="note-row">' +
            '<td class="row-no text-center"></td>' +
            '<td><input type="hidden" name="feedback_id1[]" value="0">' +
            '<input type="text" class="form-control" name="feedback1[]" placeholder="Enter Notes"></td>' +
            '<td><input type="text" class="form-control" name="feedback_date1[]" value="' + TODAY + '" readonly></td>' +
            '<td><input type="date" class="form-control" name="fed_date1[]"></td>' +
            '<td class="text-nowrap">' +
            '<button type="button" class="btn btn-success btn-sm edit-btn-add-row" title="Add row below">+ Add</button> ' +
            '<button type="button" class="btn btn-danger btn-sm edit-btn-remove-row" title="Remove this row">- Remove</button>' +
            '</td></tr>';
    }
    function renumberEditNoteRows() {
        $('#edit_notes_body .note-row').each(function (i) {
            $(this).find('.row-no').text(i + 1);
        });
    }
    // namespaced + off() so handlers don't stack when this page is loaded many times
    $(document).off('click.leadEdit');
    $(document).on('click.leadEdit', '.edit-btn-add-row', function () {
        $(this).closest('tr').after(buildEditNoteRow());
        renumberEditNoteRows();
    });
    $(document).on('click.leadEdit', '.edit-btn-remove-row', function () {
        if ($('#edit_notes_body .note-row').length === 1) {
            alert("You can't delete all the rows");
            return;
        }
        $(this).closest('tr').remove();
        renumberEditNoteRows();
    });
    renumberEditNoteRows();
    // ===== Validations (editable fields only) =====
    var phoneRegex = /^[0-9\-\+\s]{4,20}$/;
    var mailRegex = /^([a-zA-Z0-9_\.\-])+\@(([a-zA-Z0-9\-])+\.)+([a-zA-Z0-9]{2,4})+$/;
    $(document).off('change.leadEditVal');
    $(document).on('change.leadEditVal', '#editLeadForm .wmob', function () {
        var v = $(this).val();
        if (v !== '' && !phoneRegex.test(v)) {
            $(this).val('');
            alert('Please Enter Valid Mobile Number');
        }
    });
    $(document).on('change.leadEditVal', '#editLeadForm .finmail', function () {
        var v = $(this).val();
        if (v !== '' && !mailRegex.test(v)) {
            $(this).val('');
            alert('Please Enter Valid Mail ID');
        }
    });
    // ===== Submit =====
    function updateLead() {
        var form = document.getElementById('editLeadForm');
        if (!form.reportValidity()) return;
        var formData = new FormData(form);
        // Combine country code + contact number (same format as stored)
        var cc = (formData.get('country_code') || '').toString().replace(/[^0-9]/g, '');
        var no = (formData.get('contact') || '').toString().trim();
        if (cc && no && no.charAt(0) !== '+') {
            formData.set('contact', '+' + cc + '-' + no);
        }
        var $btn = $('#updateLeadBtn').prop('disabled', true);
        $.ajax({
            type: 'POST',
            url: 'qvision/CRM/calls/leads_update.php',
            data: formData,
            contentType: false,
            processData: false,
            dataType: 'json',
            success: function (response) {
                if (response.status == 1) {
                    alert(response.message);
                    editLeadBack();
                } else {
                    $('#leadEditMessage').html('<div class="alert alert-danger"></div>');
                    $('#leadEditMessage .alert').text(response.message);
                    $btn.prop('disabled', false);
                }
            },
            error: function (xhr) {
                console.error(xhr.responseText);
                alert('Unable to update lead. Check the PHP error log.');
                $btn.prop('disabled', false);
            }
        });
    }
</script>