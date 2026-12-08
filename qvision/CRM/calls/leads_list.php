<?php
require_once __DIR__ . '/../../../connect.php';
include_once __DIR__ . '/../../../user.php';
$user_id = $_SESSION['userid'] ?? '';
$allowed_import_userid = 45;
$userRole = (string) ($_SESSION['userrole'] ?? '');
$canFilterAssignedTo = in_array($userRole, ['R001', 'R012'], true);
// Users to whom at least one lead is assigned (for the filter dropdown)
$assignedUsers = [];
if ($canFilterAssignedTo) {
    try {
        $auStmt = $con->query("
            SELECT DISTINCT l.assigned_to AS uid,
            COALESCE(NULLIF(TRIM(u.full_name), ''), u.user_name) AS name
            FROM crm_leads l
            JOIN z_user_master u ON u.user_id = l.assigned_to
            WHERE l.assigned_to IS NOT NULL AND l.assigned_to > 0
            ORDER BY name ASC
        ");
        $assignedUsers = $auStmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        error_log('Assigned users filter error: ' . $e->getMessage());
    }
}
// $assignedUsers = [];
// try {
//     $auStmt = $con->query("
//         SELECT DISTINCT l.assigned_to AS uid,
//                COALESCE(NULLIF(TRIM(u.full_name), ''), u.user_name) AS name
//         FROM crm_leads l
//         JOIN z_user_master u ON u.user_id = l.assigned_to
//         WHERE l.assigned_to IS NOT NULL AND l.assigned_to > 0
//         ORDER BY name ASC
//     ");
//     $assignedUsers = $auStmt->fetchAll(PDO::FETCH_ASSOC);
// } catch (Throwable $e) {
//     error_log('Assigned users filter error: ' . $e->getMessage());
// }
?>
<style>
    .lead-action-buttons {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
        min-width: 250px;
    }

    .lead-action-btn {
        padding: 4px 8px !important;
        font-size: 11px !important;
        line-height: 1.4 !important;
        border-radius: 4px !important;
        white-space: nowrap;
    }

    .lead-action-btn i {
        margin-right: 3px;
    }

    .lead-action-btn:hover {
        opacity: 0.85;
    }

    .lead-select-checkbox {
        width: 17px;
        height: 17px;
        cursor: pointer;
    }

    #bulkMoveBtn {
        background: #198754;
        border: 1px solid white;
        color: white;
    }

    #bulkMoveBtn:disabled {
        opacity: 0.6;
    }

    #bulkAssignBtn {
        background: #f0ad4e;
        border: 1px solid white;
        color: white;
    }

    #bulkAssignBtn:disabled {
        opacity: 0.6;
    }

    #leadsTable_wrapper {
        width: 100%;
    }

    #leadsTable td {
        vertical-align: middle;
    }

    /* Filter bar */
    .lead-filter-bar {
        background: #f4f9ff;
        border: 1px solid #d6e9f8;
        border-radius: 6px;
        padding: 10px 10px 4px 10px;
        margin: 0 0 12px 0;
    }

    .lead-filter-bar label {
        font-size: 12px;
        font-weight: 600;
        color: #495057;
        margin-bottom: 2px;
    }

    /* Status badges */
    .lead-status-cell {
        display: flex;
        flex-direction: column;
        gap: 3px;
        min-width: 140px;
    }

    .lead-badge {
        display: inline-block;
        padding: 3px 9px;
        border-radius: 12px;
        font-size: 11px;
        font-weight: 600;
        white-space: nowrap;
        width: fit-content;
    }

    .lead-badge i {
        margin-right: 4px;
    }

    .lead-badge-moved {
        background: #d1e7dd;
        color: #0f5132;
        border: 1px solid #badbcc;
    }

    .lead-badge-active {
        background: #cfe2ff;
        color: #084298;
        border: 1px solid #b6d4fe;
    }

    .lead-badge-inactive {
        background: #f8d7da;
        color: #842029;
        border: 1px solid #f5c2c7;
    }

    .lead-badge-assigned {
        background: #fff3cd;
        color: #664d03;
        border: 1px solid #ffecb5;
    }

    .lead-badge-unassigned {
        background: #e9ecef;
        color: #495057;
        border: 1px solid #ced4da;
    }

    .lead-badge-completed {
        background: #d4edda;
        color: #155724;
        border: 1px solid #a3d9b1;
    }

    /* Assigned column */
    .lead-assign-cell {
        display: flex;
        flex-direction: column;
        gap: 3px;
        min-width: 190px;
        line-height: 1.3;
    }

    .lead-assign-row {
        display: flex;
        align-items: center;
        gap: 6px;
        font-size: 12px;
    }

    .lead-assign-label {
        display: inline-block;
        min-width: 26px;
        text-align: center;
        padding: 1px 5px;
        border-radius: 3px;
        font-size: 10px;
        font-weight: 700;
        letter-spacing: .4px;
    }

    .lead-assign-to {
        background: #cfe2ff;
        color: #084298;
    }

    .lead-assign-by {
        background: #e9ecef;
        color: #495057;
    }

    .lead-you-tag {
        background: #198754;
        color: #fff;
        font-size: 10px;
        padding: 1px 6px;
        border-radius: 8px;
        margin-left: 4px;
    }

    /* Export Excel button */
    #exportExcelBtn {
        background: green;
        border: 1px solid white;
        color: white;
        /* font-weight: 600; */
        box-shadow: 0 2px 6px rgba(0, 0, 0, .25);
        transition: transform .15s ease, box-shadow .15s ease;
    }

    #exportExcelBtn:hover:not(:disabled) {
        color: #fff;
    }

    #exportExcelBtn:disabled {
        opacity: .7;
        cursor: not-allowed;
    }
</style>
<div class="card card-primary">
    <div class="card-header" style="background:#009EE3;color:white;">
        <h3 class="card-title">
            Leads List
        </h3>
        <!-- <?php if ((int) $user_id === $allowed_import_userid): ?>
            <button type="button" onclick="leadsAdd()" class="btn btn-primary"
                style="float:right;background:#009EE3;border:1px solid white;margin-left:8px;">
                <i class="fa fa-plus"></i> ADD
            </button>
        <?php endif; ?> -->
        <button type="button" onclick="leadsAdd()" class="btn btn-primary"
            style="float:right;background:#009EE3;border:1px solid white;margin-left:8px;">
            <i class="fa fa-plus"></i> ADD
        </button>
        <button type="button" id="bulkAssignBtn" class="btn btn-warning" onclick="openAssignModal()"
            style="float:right;margin-left:8px;" disabled>
            <i class="fa fa-user-plus"></i>
            Assign
            (<span id="selectedAssignCount">0</span>)
        </button>
        <button type="button" id="bulkMoveBtn" class="btn btn-success" onclick="moveSelectedLeads()"
            style="float:right;margin-left:8px;" disabled>
            <i class="fa fa-exchange"></i>
            Move Selected
            (<span id="selectedLeadCount">0</span>)
        </button>
        <?php if ((int) $user_id === $allowed_import_userid): ?>
            <button type="button" onclick="openImportModal()" class="btn btn-success"
                style="float:right;border:1px solid white;">
                <i class="fa fa-file-excel-o"></i>
                Import Excel
            </button>
        <?php endif; ?>
        <?php if ($canFilterAssignedTo): ?>
            <button type="button" id="exportExcelBtn" class="btn" onclick="exportLeadsExcel()"
                style="float:right;margin-right:8px;" title="Export filtered leads to Excel">
                <i class="fa fa-download"></i>
                Export Excel
            </button>
        <?php endif; ?>
    </div>
    <div class="card-body">
        <div id="leadsError" class="alert alert-danger" style="display:none;">
        </div>
        <!-- Filters -->
        <div class="row lead-filter-bar">
            <div class="col-md-2 col-sm-6 mb-2">
                <label for="filterAssign">Assignment</label>
                <select id="filterAssign" class="form-control form-control-sm">
                    <option value="all">All</option>
                    <option value="assigned">Assigned</option>
                    <option value="unassigned">Not Assigned</option>
                </select>
            </div>
            <div class="col-md-2 col-sm-6 mb-2">
                <label for="filterMove">Move to Enquiry</label>
                <select id="filterMove" class="form-control form-control-sm">
                    <option value="all">All</option>
                    <option value="moved">Moved</option>
                    <option value="not_moved">Not Moved</option>
                </select>
            </div>
            <div class="col-md-2 col-sm-6 mb-2">
                <label for="filterComplete">Lead Status</label>
                <select id="filterComplete" class="form-control form-control-sm">
                    <option value="all">All</option>
                    <option value="completed">Completed</option>
                    <option value="not_completed">Not Completed</option>
                </select>
            </div>
            <?php if ($canFilterAssignedTo): ?>
                <div class="col-md-2 col-sm-6 mb-2">
                    <label for="filterAssignedUser">Assigned To</label>
                    <select id="filterAssignedUser" class="form-control form-control-sm">
                        <option value="0">All Users</option>
                        <?php foreach ($assignedUsers as $au): ?>
                            <option value="<?= (int) $au['uid'] ?>">
                                <?= htmlspecialchars((string) $au['name'], ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>
            <!-- <div class="col-md-2 col-sm-6 mb-2">
                <label for="filterAssignedUser">Assigned To</label>
                <select id="filterAssignedUser" class="form-control form-control-sm">
                    <option value="0">All Users</option>
                    <?php foreach ($assignedUsers as $au): ?>
                        <option value="<?= (int) $au['uid'] ?>">
                            <?= htmlspecialchars((string) $au['name'], ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div> -->
            <div class="col-md-1 col-sm-6 mb-2">
                <label>&nbsp;</label>
                <button type="button" id="resetLeadFilters" class="btn btn-secondary btn-sm btn-block">
                    <i class="fa fa-refresh"></i> Reset
                </button>
            </div>
        </div>
        <div class="table-responsive">
            <table id="leadsTable" class="table table-bordered table-striped display nowrap" style="width:100%;">
                <thead>
                    <tr>
                        <th>
                            <input type="checkbox" class="lead-select-checkbox select-all-leads"
                                title="Select current page">
                        </th>
                        <th>#</th>
                        <th>Date</th>
                        <th>Organisation</th>
                        <th>Client</th>
                        <th>Call Source</th>
                        <th>Contact No</th>
                        <th>Notes</th>
                        <th>Feedback Date</th>
                        <th>Followup Date</th>
                        <th>Created By</th>
                        <th>Assigned</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>
<!-- Excel Import Modal -->
<div id="excelImportModal"
    style="display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.5);z-index:9999;">
    <div style="background:#fff;width:500px;max-width:90%;margin:8% auto;padding:20px;border-radius:6px;">
        <h4>
            Import Leads from Excel
            <span onclick="closeImportModal()" style="float:right;cursor:pointer;">
                &times;
            </span>
        </h4>
        <form id="excelImportForm">
            <div class="form-group">
                <label>Select Excel File</label>
                <input type="file" id="excelFileInput" class="form-control" accept=".xlsx,.xls,.csv" required>
            </div>
            <div id="importStatus" style="display:none;margin-top:10px;">
            </div>
            <div style="text-align:right;margin-top:20px;">
                <button type="button" class="btn btn-secondary" onclick="closeImportModal()">
                    Cancel
                </button>
                <button type="submit" id="importSubmitBtn" class="btn btn-success">
                    Upload & Insert
                </button>
            </div>
        </form>
    </div>
</div>
<!-- Assign Leads Modal -->
<div id="assignLeadModal"
    style="display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.5);z-index:9999;">
    <div style="background:#fff;width:500px;max-width:90%;margin:8% auto;padding:20px;border-radius:6px;">
        <h4>
            Assign Selected Leads (<span id="assignModalLeadCount">0</span>)
            <span onclick="closeAssignModal()" style="float:right;cursor:pointer;">
                &times;
            </span>
        </h4>
        <form id="assignLeadForm">
            <div class="form-group" style="margin-top:15px;">
                <label for="assignDepartment">Department</label>
                <select id="assignDepartment" name="department_id" class="form-control" required>
                    <option value="">-- Select Department --</option>
                </select>
            </div>
            <div class="form-group" style="margin-top:15px;">
                <label for="assignMember">Department Member</label>
                <select id="assignMember" name="member_id" class="form-control" required disabled>
                    <option value="">-- Select Department First --</option>
                </select>
            </div>
            <div id="assignStatus" style="display:none;margin-top:10px;">
            </div>
            <div style="text-align:right;margin-top:20px;">
                <button type="button" class="btn btn-secondary" onclick="closeAssignModal()">
                    Cancel
                </button>
                <button type="submit" id="assignSubmitBtn" class="btn btn-primary">
                    Assign
                </button>
            </div>
        </form>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/xlsx-js-style@1.2.0/dist/xlsx.bundle.js"></script>
<!-- <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script> -->
<script>
    // Global initialization function.
    // Can be called whenever the Leads page is opened.
    window.initLeadsTable = function () {
        if (!window.jQuery || !$.fn.DataTable) {
            console.error('DataTables library is missing.');
            return;
        }
        var $table = $('#leadsTable');
        if (!$table.length) {
            return;
        }
        // Prevent duplicate initialization.
        if ($.fn.DataTable.isDataTable($table[0])) {
            return;
        }
        $('#leadsError').hide().text('');
        $table.DataTable({
            processing: true,
            serverSide: true,
            pageLength: 10,
            // Show entries dropdown
            lengthChange: true,
            lengthMenu: [[10, 25, 50, 100], [10, 25, 50, 100]],
            paging: true,
            searching: true,
            ordering: true,
            info: true,
            searchDelay: 400,
            scrollX: true,
            autoWidth: false,
            order: [[1, 'desc']],
            // B = buttons, l = show entries, f = search, r = processing,
            // t = table, i = info, p = pagination
            dom: 'Blfrtip',
            buttons: $.fn.dataTable.Buttons ? [
                {
                    extend: 'excelHtml5',
                    text: 'Export Current Page',
                    title: 'Aeronero_Leads',
                    exportOptions: {
                        columns: [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12],
                        format: {
                            // Strip HTML (badges / buttons) for Excel export
                            // body: function (data) {
                            //     var $d = $('<div>').html(data);
                            //     $d.find('button, small, br').remove();
                            //     return $.trim($d.text());
                            // }
                            body: function (data) {
                                var $d = $('<div>').html(data);
                                $d.find('button, small, br').remove();
                                $d.find('.lead-assign-label').append(': ');
                                $d.find('.lead-assign-row, .lead-badge').append(' | ');
                                return $.trim($d.text()).replace(/\s*\|\s*$/, '');
                            }
                        }
                    }
                }
            ] : [],
            ajax: {
                url: 'qvision/CRM/calls/leads_data.php',
                type: 'POST',
                dataType: 'json',
                // Send the filters to the server
                // data: function (d) {
                //     d.assign_filter = $('#filterAssign').val() || 'all';
                //     d.move_filter = $('#filterMove').val() || 'all';
                // },
                data: function (d) {
                    d.assign_filter = $('#filterAssign').val() || 'all';
                    d.move_filter = $('#filterMove').val() || 'all';
                    d.complete_filter = $('#filterComplete').val() || 'all';
                    d.assigned_user = $('#filterAssignedUser').val() || 0;
                },
                // data: function (d) {
                //     d.assign_filter = $('#filterAssign').val() || 'all';
                //     d.move_filter = $('#filterMove').val() || 'all';
                //     d.complete_filter = $('#filterComplete').val() || 'all';
                // },
                error: function (xhr) {
                    console.error(
                        'Leads loading error:',
                        xhr.status,
                        xhr.responseText
                    );
                    $('#leadsError')
                        .text(
                            'Unable to load leads. ' +
                            'Please check the server response.'
                        )
                        .show();
                }
            },
            columnDefs: [
                {
                    targets: [0, 13],
                    orderable: false,
                    searchable: false
                },
                {
                    targets: [5, 6, 7, 8, 9, 10, 11, 12],
                    orderable: false
                }
            ],
            drawCallback: function () {
                $('.select-all-leads')
                    .prop('checked', false)
                    .prop('indeterminate', false);
                updateSelectedLeadCount();
            },
            initComplete: function () {
                console.log('Leads DataTable initialized.');
            }
        });
    };
    // Initialize when content is available.
    if (typeof window.initLeadsTable === "function") {
        window.initLeadsTable();
    }
    // Filters: reload table from page 1 when a filter changes
    $(document)
        .off('change.leadFilters')
        .on('change.leadFilters', '#filterAssign, #filterMove, #filterComplete, #filterAssignedUser', function () {
            if ($.fn.DataTable && $.fn.DataTable.isDataTable('#leadsTable')) {
                $('#leadsTable').DataTable().ajax.reload();
            }
        });
    $(document)
        .off('click.leadFilterReset', '#resetLeadFilters')
        .on('click.leadFilterReset', '#resetLeadFilters', function () {
            $('#filterAssign').val('all');
            $('#filterMove').val('all');
            $('#filterComplete').val('all');
            $('#filterAssignedUser').val('0');
            if ($.fn.DataTable && $.fn.DataTable.isDataTable('#leadsTable')) {
                $('#leadsTable').DataTable().ajax.reload();
            }
        });
    // $(document)
    //     .off('change.leadFilters', '#filterAssign, #filterMove', '#filterComplete')
    //     .on('change.leadFilters', '#filterAssign, #filterMove, #filterComplete', function () {
    //         if ($.fn.DataTable && $.fn.DataTable.isDataTable('#leadsTable')) {
    //             $('#leadsTable').DataTable().ajax.reload();
    //         }
    //     });
    // $(document)
    //     .off('click.leadFilterReset', '#resetLeadFilters')
    //     .on('click.leadFilterReset', '#resetLeadFilters', function () {
    //         $('#filterAssign').val('all');
    //         $('#filterMove').val('all');
    //         $('#filterComplete').val('all');
    //         if ($.fn.DataTable && $.fn.DataTable.isDataTable('#leadsTable')) {
    //             $('#leadsTable').DataTable().ajax.reload();
    //         }
    //     });
    // Add Lead
    function leadsAdd() {
        $.ajax({
            type: 'POST',
            url: 'qvision/CRM/calls/leads_add.php',
            success: function (html) {
                $('#main_content').html(html);
            },
            error: function () {
                alert('Unable to open the Add Lead form.');
            }
        });
    }
    // Edit Lead
    function calls_edit(id) {
        $.ajax({
            type: 'POST',
            url: 'qvision/CRM/calls/leads_edit.php?id=' + id,
            success: function (html) {
                $('#main_content').html(html);
            },
            error: function (xhr) {
                console.error(xhr.responseText);
                alert('Unable to open Edit Lead form.');
            }
        });
    }
    // Reload Leads
    function loadLeadsList() {
        if (
            $.fn.DataTable &&
            $.fn.DataTable.isDataTable('#leadsTable')
        ) {
            $('#leadsTable')
                .DataTable()
                .ajax.reload(null, false);
            return;
        }
        $.ajax({
            type: 'POST',
            url: 'qvision/CRM/calls/leads_list.php',
            success: function (html) {
                $('#main_content').html(html);
                // Initialize Leads after AJAX content is inserted.
                if (
                    window.jQuery &&
                    typeof window.initLeadsTable === 'function'
                ) {
                    window.initLeadsTable();
                }
            },
            error: function (xhr) {
                console.error(xhr.responseText);
                alert('Unable to reload Leads List.');
            }
        });
    }
    // Move one Lead
    function moveLead(id) {
        if (!confirm('Move this lead to Enquiry?')) {
            return;
        }
        $.ajax({
            type: 'POST',
            url: 'qvision/CRM/calls/leads_move_to_enquiry.php',
            data: { id: id },
            dataType: 'json',
            success: function (res) {
                alert(res.message);
                if (Number(res.status) === 1) {
                    loadLeadsList();
                }
            },
            error: function (xhr) {
                console.error(xhr.responseText);
                alert('Unable to move lead.');
            }
        });
    }
    // Prevent checkbox from triggering sorting.
    $(document)
        .off('click.leadCheckboxSort')
        .on('click.leadCheckboxSort', '.select-all-leads', function (e) {
            e.stopPropagation();
        });
    // Select current page only.
    $(document)
        .off('change.leadSelectAll')
        .on('change.leadSelectAll', '.select-all-leads', function () {
            var checked = this.checked;
            $('#leadsTable tbody .lead-row-checkbox')
                .prop('checked', checked);
            updateSelectedLeadCount();
        });
    // Individual checkbox
    $(document)
        .off('change.leadRowSelect')
        .on('change.leadRowSelect', '.lead-row-checkbox', function () {
            updateSelectedLeadCount();
        });
    // Get selected Lead IDs
    function getSelectedLeadIds() {
        var ids = [];
        $('#leadsTable tbody .lead-row-checkbox:checked')
            .each(function () {
                ids.push($(this).val());
            });
        return ids;
    }
    // Update checkbox selection count
    function updateSelectedLeadCount() {
        var selectedIds = getSelectedLeadIds();
        $('#selectedLeadCount')
            .text(selectedIds.length);
        $('#selectedAssignCount')
            .text(selectedIds.length);
        $('#bulkMoveBtn').prop(
            'disabled',
            selectedIds.length === 0
        );
        $('#bulkAssignBtn').prop(
            'disabled',
            selectedIds.length === 0
        );
        var total = $('#leadsTable tbody .lead-row-checkbox')
            .length;
        var checked = $('#leadsTable tbody .lead-row-checkbox:checked')
            .length;
        $('.select-all-leads')
            .prop('checked', total > 0 && total === checked)
            .prop(
                'indeterminate',
                checked > 0 && checked < total
            );
    }
    // Move selected Leads
    function moveSelectedLeads() {
        var selectedIds = getSelectedLeadIds();
        if (selectedIds.length === 0) {
            alert('Please select at least one lead.');
            return;
        }
        if (!confirm(
            'Move ' + selectedIds.length +
            ' selected leads to Enquiry?'
        )) {
            return;
        }
        $('#bulkMoveBtn')
            .prop('disabled', true)
            .html(
                '<i class="fa fa-spinner fa-spin"></i> Moving...'
            );
        $.ajax({
            type: 'POST',
            url: 'qvision/CRM/calls/leads_move_to_enquiry.php',
            data: { ids: selectedIds },
            dataType: 'json',
            success: function (res) {
                alert(res.message);
                resetBulkMoveButton();
                if (Number(res.status) === 1) {
                    loadLeadsList();
                } else {
                    updateSelectedLeadCount();
                }
            },
            error: function (xhr) {
                console.error(xhr.responseText);
                alert('Unable to move selected leads.');
                resetBulkMoveButton();
                updateSelectedLeadCount();
            }
        });
    }
    // Reset Move Selected button
    function resetBulkMoveButton() {
        $('#bulkMoveBtn').html(
            '<i class="fa fa-exchange"></i> ' +
            'Move Selected ' +
            '(<span id="selectedLeadCount">0</span>)'
        );
    }
    // Delete Lead Feedback
    function deleteLeadFeedback(id) {
        if (!confirm(
            'Delete all feedback records for this lead? ' +
            'The lead itself will remain.'
        )) {
            return;
        }
        $.ajax({
            type: 'POST',
            url: 'qvision/CRM/calls/leads_delete_feedback.php',
            data: { id: id },
            dataType: 'json',
            success: function (res) {
                alert(res.message);
                if (Number(res.status) === 1) {
                    loadLeadsList();
                }
            },
            error: function (xhr) {
                console.error(xhr.responseText);
                alert('Unable to delete feedback.');
            }
        });
    }
    // Open Import modal
    function openImportModal() {
        $('#excelFileInput').val('');
        $('#importStatus')
            .hide()
            .text('');
        $('#excelImportModal').fadeIn(200);
    }
    // Close Import modal
    function closeImportModal() {
        $('#excelImportModal').fadeOut(200);
    }
    // Excel Import
    $(document)
        .off('submit.leadExcelImport', '#excelImportForm')
        .on('submit.leadExcelImport', '#excelImportForm', function (e) {
            e.preventDefault();
            var fileInput =
                document.getElementById('excelFileInput');
            if (!fileInput || !fileInput.files.length) {
                alert('Please select an Excel file.');
                return;
            }
            if (typeof XLSX === 'undefined') {
                alert('Excel library not loaded.');
                return;
            }
            var file = fileInput.files[0];
            var reader = new FileReader();
            $('#importSubmitBtn')
                .prop('disabled', true)
                .text('Processing...');
            $('#importStatus')
                .show()
                .css('color', '#0056b3')
                .text('Reading Excel file...');
            reader.onload = function (event) {
                try {
                    var data = new Uint8Array(
                        event.target.result
                    );
                    var workbook = XLSX.read(data, {
                        type: 'array',
                        cellDates: true
                    });
                    var sheetName = workbook.SheetNames[0];
                    var worksheet = workbook.Sheets[sheetName];
                    var rows = XLSX.utils.sheet_to_json(
                        worksheet,
                        {
                            defval: '',
                            raw: false
                        }
                    );
                    if (rows.length === 0) {
                        $('#importStatus')
                            .css('color', 'red')
                            .text('Excel file is empty.');
                        $('#importSubmitBtn')
                            .prop('disabled', false)
                            .text('Upload & Insert');
                        return;
                    }
                    $('#importStatus').text(
                        'Uploading ' + rows.length + ' rows...'
                    );
                    $.ajax({
                        type: 'POST',
                        url: 'qvision/CRM/calls/leads_import_excel.php',
                        data: JSON.stringify({
                            rows: rows
                        }),
                        contentType: 'application/json',
                        dataType: 'json',
                        success: function (res) {
                            $('#importSubmitBtn')
                                .prop('disabled', false)
                                .text('Upload & Insert');
                            if (Number(res.status) === 1) {
                                alert(res.message);
                                closeImportModal();
                                loadLeadsList();
                            } else {
                                $('#importStatus')
                                    .css('color', 'red')
                                    .text(
                                        res.message || 'Import failed.'
                                    );
                            }
                        },
                        error: function (xhr) {
                            console.error(xhr.responseText);
                            $('#importSubmitBtn')
                                .prop('disabled', false)
                                .text('Upload & Insert');
                            $('#importStatus')
                                .css('color', 'red')
                                .text('Server error during import.');
                        }
                    });
                } catch (error) {
                    console.error(error);
                    $('#importSubmitBtn')
                        .prop('disabled', false)
                        .text('Upload & Insert');
                    $('#importStatus')
                        .css('color', 'red')
                        .text('Invalid Excel file.');
                }
            };
            reader.onerror = function () {
                $('#importSubmitBtn')
                    .prop('disabled', false)
                    .text('Upload & Insert');
                $('#importStatus')
                    .css('color', 'red')
                    .text('Unable to read the file.');
            };
            reader.readAsArrayBuffer(file);
        });
    // Open Assign Modal
    function openAssignModal() {
        var selectedIds = getSelectedLeadIds();
        if (selectedIds.length === 0) {
            alert('Please select at least one lead to assign.');
            return;
        }
        var completedCount = $('#leadsTable tbody .lead-row-checkbox:checked[data-completed="1"]').length;
        // var completedCount = $('#leadsTable tbody .lead-row-checkbox:checked[data-completed="1"]').length;
        if (completedCount > 0) {
            alert(completedCount + ' completed lead(s) selected. ' +
                'Completed leads cannot be assigned. Please untick them and try again.');
            return;
        }
        $('#assignModalLeadCount').text(selectedIds.length);
        $('#assignStatus').hide().text('');
        $('#assignDepartment')
            .prop('disabled', true)
            .html('<option value="">Loading departments...</option>');
        $('#assignMember')
            .prop('disabled', true)
            .html('<option value="">-- Select Department First --</option>');
        $('#assignLeadModal').fadeIn(200);
        $.ajax({
            type: 'GET',
            url: 'qvision/CRM/calls/get_assign_options.php',
            data: { action: 'departments' },
            dataType: 'json',
            success: function (res) {
                var options = '<option value="">-- Select Department --</option>';
                if (Number(res.status) === 1 && Array.isArray(res.data)) {
                    $.each(res.data, function (i, dept) {
                        options += '<option value="' + dept.id + '">' + dept.dept_name + '</option>';
                    });
                }
                $('#assignDepartment')
                    .html(options)
                    .prop('disabled', false);
            },
            error: function (xhr) {
                console.error(xhr.responseText);
                $('#assignDepartment')
                    .html('<option value="">Failed to load departments</option>')
                    .prop('disabled', false);
            }
        });
    }
    // Close Assign Modal
    function closeAssignModal() {
        $('#assignLeadModal').fadeOut(200);
    }
    // Load Department Members when Department changes
    $(document)
        .off('change.assignDept', '#assignDepartment')
        .on('change.assignDept', '#assignDepartment', function () {
            var deptId = $(this).val();
            if (!deptId) {
                $('#assignMember')
                    .prop('disabled', true)
                    .html('<option value="">-- Select Department First --</option>');
                return;
            }
            $('#assignMember')
                .prop('disabled', true)
                .html('<option value="">Loading members...</option>');
            $.ajax({
                type: 'GET',
                url: 'qvision/CRM/calls/get_assign_options.php',
                data: {
                    action: 'members',
                    department_id: deptId
                },
                dataType: 'json',
                success: function (res) {
                    var options = '<option value="">-- Select Member --</option>';
                    if (Number(res.status) === 1 && Array.isArray(res.data) && res.data.length > 0) {
                        $.each(res.data, function (i, member) {
                            options += '<option value="' + member.user_id + '">' + member.display_name + '</option>';
                        });
                        $('#assignMember')
                            .html(options)
                            .prop('disabled', false);
                    } else {
                        $('#assignMember')
                            .html('<option value="">No members found in this department</option>')
                            .prop('disabled', true);
                    }
                },
                error: function (xhr) {
                    console.error(xhr.responseText);
                    $('#assignMember')
                        .html('<option value="">Failed to load members</option>')
                        .prop('disabled', true);
                }
            });
        });
    // Send the assign request.
    // confirmReassign = true when the user clicked OK on the
    // "already assigned" confirmation.
    function submitAssign(confirmReassign) {
        var selectedIds = getSelectedLeadIds();
        var deptId = $('#assignDepartment').val();
        var memberId = $('#assignMember').val();
        if (selectedIds.length === 0) {
            alert('Please select at least one lead.');
            return;
        }
        if (!deptId || !memberId) {
            alert('Please select both a department and a member.');
            return;
        }
        $('#assignSubmitBtn')
            .prop('disabled', true)
            .text('Assigning...');
        $('#assignStatus')
            .show()
            .css('color', '#0056b3')
            .text('Assigning selected leads...');
        $.ajax({
            type: 'POST',
            url: 'qvision/CRM/calls/leads_assign.php',
            data: {
                ids: selectedIds,
                department_id: deptId,
                member_id: memberId,
                confirm_reassign: confirmReassign ? 1 : 0
            },
            dataType: 'json',
            success: function (res) {
                $('#assignSubmitBtn')
                    .prop('disabled', false)
                    .text('Assign');
                // status 2 = some leads already assigned, ask the user
                if (Number(res.status) === 2) {
                    $('#assignStatus').hide().text('');
                    if (confirm(res.message)) {
                        submitAssign(true);
                    }
                    return;
                }
                if (Number(res.status) === 1) {
                    alert(res.message || 'Leads assigned successfully.');
                    closeAssignModal();
                    loadLeadsList();
                } else {
                    $('#assignStatus')
                        .css('color', 'red')
                        .text(res.message || 'Unable to assign leads.');
                }
            },
            error: function (xhr) {
                console.error(xhr.responseText);
                $('#assignSubmitBtn')
                    .prop('disabled', false)
                    .text('Assign');
                $('#assignStatus')
                    .css('color', 'red')
                    .text('Server error while assigning leads.');
            }
        });
    }
    // Submit Assign Form
    $(document)
        .off('submit.assignLeads', '#assignLeadForm')
        .on('submit.assignLeads', '#assignLeadForm', function (e) {
            e.preventDefault();
            submitAssign(false);
        });
</script>
<script>
    // Export ALL filtered leads (current filters + search + sort) to Excel
    // Export ALL filtered leads (current filters + search + sort) to styled Excel
    function exportLeadsExcel() {
        if (typeof XLSX === 'undefined') {
            alert('Excel library not loaded.');
            return;
        }
        if (!$.fn.DataTable || !$.fn.DataTable.isDataTable('#leadsTable')) {
            alert('Table is not ready yet.');
            return;
        }
        var dt = $('#leadsTable').DataTable();
        var ord = dt.order()[0] || [1, 'desc'];
        var $btn = $('#exportExcelBtn');
        $btn.prop('disabled', true)
            .html('<i class="fa fa-spinner fa-spin"></i> Exporting...');
        $.ajax({
            type: 'POST',
            url: 'qvision/CRM/calls/leads_data.php',
            dataType: 'json',
            data: {
                draw: 1,
                export: 1,
                search: { value: dt.search() },
                order: [{ column: ord[0], dir: ord[1] }],
                assign_filter: $('#filterAssign').val() || 'all',
                move_filter: $('#filterMove').val() || 'all',
                complete_filter: $('#filterComplete').val() || 'all',
                assigned_user: $('#filterAssignedUser').val() || 0
            },
            success: function (res) {
                var rows = (res && res.data) ? res.data : [];
                if (!rows.length) {
                    alert('No data to export for the selected filters.');
                    return;
                }
                var ws = XLSX.utils.json_to_sheet(rows);
                var headers = Object.keys(rows[0]);
                // ---------- Styles ----------
                var thin = { style: 'thin', color: { rgb: '000000' } };
                var border = { top: thin, bottom: thin, left: thin, right: thin };
                var headerStyle = {
                    font: { bold: true, color: { rgb: 'FFFFFF' }, sz: 11 },
                    fill: { patternType: 'solid', fgColor: { rgb: '009EE3' } },
                    alignment: { horizontal: 'center', vertical: 'center', wrapText: true },
                    border: border
                };
                var dataStyle = {
                    font: { sz: 10 },
                    alignment: { horizontal: 'left', vertical: 'center', wrapText: true },
                    border: border
                };
                // Columns to center-align in data rows
                var centerCols = ['S.No', 'Date', 'Feedback Date', 'Followup Date',
                    'Assigned At', 'Lead State', 'Assignment', 'Completed'];
                var range = XLSX.utils.decode_range(ws['!ref']);
                for (var R = range.s.r; R <= range.e.r; R++) {
                    for (var C = range.s.c; C <= range.e.c; C++) {
                        var addr = XLSX.utils.encode_cell({ r: R, c: C });
                        // Empty cells also need a border
                        if (!ws[addr]) {
                            ws[addr] = { t: 's', v: '' };
                        }
                        if (R === 0) {
                            ws[addr].s = headerStyle;
                        } else {
                            var style = JSON.parse(JSON.stringify(dataStyle));
                            if (centerCols.indexOf(headers[C]) !== -1) {
                                style.alignment.horizontal = 'center';
                            }
                            // Zebra striping (light grey on alternate rows)
                            if (R % 2 === 0) {
                                style.fill = { patternType: 'solid', fgColor: { rgb: 'F2F8FD' } };
                            }
                            ws[addr].s = style;
                        }
                    }
                }
                // Auto column width (max 50)
                ws['!cols'] = headers.map(function (h) {
                    var max = h.length;
                    rows.forEach(function (r) {
                        var len = String(r[h] == null ? '' : r[h]).length;
                        if (len > max) max = len;
                    });
                    return { wch: Math.min(max + 4, 50) };
                });
                // Header row height
                ws['!rows'] = [{ hpt: 28 }];
                // Filter dropdown on header row
                ws['!autofilter'] = { ref: ws['!ref'] };
                var wb = XLSX.utils.book_new();
                XLSX.utils.book_append_sheet(wb, ws, 'Leads');
                var d = new Date();
                var stamp = d.getFullYear() + '-' +
                    String(d.getMonth() + 1).padStart(2, '0') + '-' +
                    String(d.getDate()).padStart(2, '0');
                XLSX.writeFile(wb, 'Aeronero_Leads_' + stamp + '.xlsx');
            },
            error: function (xhr) {
                console.error(xhr.responseText);
                alert('Unable to export leads.');
            },
            complete: function () {
                $btn.prop('disabled', false)
                    .html('<i class="fa fa-download"></i> Export Excel');
            }
        });
    }
</script>