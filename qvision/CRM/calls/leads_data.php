<?php
// leads_data.php — Server-side DataTables endpoint
ob_start();
require_once __DIR__ . '/../../../connect.php';
require_once __DIR__ . '/../../../user.php';
if (ob_get_length()) {
    ob_clean();
}
header('Content-Type: application/json; charset=utf-8');
function leadsJson($response, $status = 200)
{
    http_response_code($status);
    echo json_encode(
        $response,
        JSON_INVALID_UTF8_SUBSTITUTE
    );
    exit;
}
function leadsEscape($value)
{
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}
function leadsShort($text, $max)
{
    $text = (string) $text;
    if (function_exists('mb_strimwidth')) {
        return mb_strimwidth($text, 0, $max, '...', 'UTF-8');
    }
    return strlen($text) > $max ? substr($text, 0, $max - 3) . '...' : $text;
}
// Prevent Excel formula injection in exported cells
function leadsExcelSafe($value)
{
    $value = trim((string) ($value ?? ''));
    if ($value !== '' && in_array($value[0], ['=', '+', '-', '@'], true)) {
        return "'" . $value;
    }
    return $value;
}
try {
    $con->setAttribute(
        PDO::ATTR_ERRMODE,
        PDO::ERRMODE_EXCEPTION
    );
    $userId = $_SESSION['userid'] ?? null;
    $userRole = (string) ($_SESSION['userrole'] ?? '');
    $candidateId = $_SESSION['candidateid'] ?? '';
    if (!$userId) {
        leadsJson([
            'error' => 'Session expired. Please log in.'
        ], 401);
    }
    // Read DataTables pagination.
    $draw = max(0, (int) ($_POST['draw'] ?? 0));
    $start = max(0, (int) ($_POST['start'] ?? 0));
    // $length = (int) ($_POST['length'] ?? 10);
    // $length = max(1, min(100, $length));
    $isExport = ((string) ($_POST['export'] ?? '') === '1');
    $length = (int) ($_POST['length'] ?? 10);
    $length = max(1, min(100, $length));
    if ($isExport) {
        $start = 0;
        $length = 20000;
    }
    $search = trim(
        (string) ($_POST['search']['value'] ?? '')
    );
    // Filters (whitelisted).
    $assignFilter = (string) ($_POST['assign_filter'] ?? 'all');
    if (!in_array($assignFilter, ['all', 'assigned', 'unassigned'], true)) {
        $assignFilter = 'all';
    }
    $moveFilter = (string) ($_POST['move_filter'] ?? 'all');
    if (!in_array($moveFilter, ['all', 'moved', 'not_moved'], true)) {
        $moveFilter = 'all';
    }
    $completeFilter = (string) ($_POST['complete_filter'] ?? 'all');
    if (!in_array($completeFilter, ['all', 'completed', 'not_completed'], true)) {
        $completeFilter = 'all';
    }
    $assignedUserFilter = (int) ($_POST['assigned_user'] ?? 0);
    // Determine department-head permissions.
    $department = '';
    $checkUserId = 990;
    $userStmt = $con->prepare("
        SELECT
            a.department,
            a.user_group_code,
            b.head_status
        FROM z_user_master a
        LEFT JOIN staff_master b
            ON a.candidate_id = b.candid_id
        WHERE a.user_id = :uid
        LIMIT 1
    ");
    $userStmt->execute(['uid' => $userId]);
    $userInfo = $userStmt->fetch(PDO::FETCH_ASSOC);
    if (
        $userInfo &&
        (int) $userInfo['head_status'] === 1
    ) {
        $department = $userInfo['department'];
        $groupCode = $userInfo['user_group_code'];
        $groupStmt = $con->prepare("
            SELECT user_id
            FROM z_user_master
            WHERE department = :department
              AND user_group_code = :group_code
            LIMIT 1
        ");
        $groupStmt->execute([
            'department' => $department,
            'group_code' => $groupCode
        ]);
        $groupUser = $groupStmt->fetch(PDO::FETCH_ASSOC);
        if ($groupUser) {
            $checkUserId = $groupUser['user_id'];
        }
    }
    // Role-based access (includes assigned_to and assigned_by).
    $accessConditions = [];
    $accessParams = [];
    // if ($userRole === 'R001' || $userRole === 'R012') {
    //     // Admin can view all leads.
    // } 
    if ($userRole === 'R001' || $userRole === 'R012') {
        $assignedUserFilter = (int) ($_POST['assigned_user'] ?? 0);
    } elseif (
        (string) $userId === (string) $checkUserId &&
        $department !== ''
    ) {
        $accessConditions[] = "
            (
                EXISTS (
                    SELECT 1
                    FROM z_user_master dept_user
                    WHERE dept_user.user_id = l.created_by
                      AND dept_user.department = :department
                )
                OR l.assigned_to = :head_assigned_to
                OR l.assigned_by = :head_assigned_by
            )
        ";
        $accessParams['department'] = $department;
        $accessParams['head_assigned_to'] = $userId;
        $accessParams['head_assigned_by'] = $userId;
    } else {
        $accessConditions[] = "
            (
                l.employee = :candidate
                OR l.created_by = :user_id
                OR l.assigned_to = :assigned_to_uid
                OR l.assigned_by = :assigned_by_uid
            )
        ";
        $accessParams['candidate'] = $candidateId;
        $accessParams['user_id'] = $userId;
        $accessParams['assigned_to_uid'] = $userId;
        $accessParams['assigned_by_uid'] = $userId;
    }
    $accessSql = $accessConditions
        ? ' WHERE ' . implode(' AND ', $accessConditions)
        : '';
    // Count all records visible to this user.
    $countStmt = $con->prepare(
        "SELECT COUNT(*) FROM crm_leads l " . $accessSql
    );
    $countStmt->execute($accessParams);
    $total = (int) $countStmt->fetchColumn();
    // Apply filters + search, preserving user permissions.
    $conditions = $accessConditions;
    $params = $accessParams;
    // Assignment filter.
    if ($assignFilter === 'assigned') {
        $conditions[] = "(l.assigned_to IS NOT NULL AND l.assigned_to > 0)";
    } elseif ($assignFilter === 'unassigned') {
        $conditions[] = "(l.assigned_to IS NULL OR l.assigned_to = 0)";
    }
    // Assigned-to-user filter.
    if ($assignedUserFilter > 0) {
        $conditions[] = "l.assigned_to = :filter_assigned_user";
        $params['filter_assigned_user'] = $assignedUserFilter;
    }
    // Move-to-enquiry filter.
    if ($moveFilter === 'moved') {
        $conditions[] = "l.moved_to_enquiry = 1";
    } elseif ($moveFilter === 'not_moved') {
        $conditions[] = "(l.moved_to_enquiry IS NULL OR l.moved_to_enquiry = 0)";
    }
    // Lead completed filter.
    if ($completeFilter === 'completed') {
        $conditions[] = "l.is_completed = 1";
    } elseif ($completeFilter === 'not_completed') {
        $conditions[] = "(l.is_completed IS NULL OR l.is_completed = 0)";
    }
    if ($search !== '') {
        $conditions[] = "
            (
                l.client_org LIKE :search_org
                OR l.client_name LIKE :search_client
                OR l.contact LIKE :search_contact
                OR CAST(l.created_on AS CHAR) LIKE :search_date
                OR EXISTS (
                    SELECT 1 FROM lead_sources ls
                    WHERE ls.id = l.call_source
                    AND ls.name LIKE :search_source
                )
                OR EXISTS (
                    SELECT 1 FROM z_user_master um
                    WHERE um.user_id = l.created_by
                    AND COALESCE(NULLIF(TRIM(um.full_name), ''), um.user_name) LIKE :search_creator
                )
                OR EXISTS (
                    SELECT 1 FROM z_user_master um_to
                    WHERE um_to.user_id = l.assigned_to
                    AND COALESCE(NULLIF(TRIM(um_to.full_name), ''), um_to.user_name) LIKE :search_assigned_to
                )
                OR EXISTS (
                    SELECT 1 FROM z_user_master um_by
                    WHERE um_by.user_id = l.assigned_by
                    AND COALESCE(NULLIF(TRIM(um_by.full_name), ''), um_by.user_name) LIKE :search_assigned_by
                )
                OR EXISTS (
                    SELECT 1
                    FROM crm_leads_feedback sf
                    WHERE sf.id = (
                        SELECT MAX(sf2.id)
                        FROM crm_leads_feedback sf2
                        WHERE sf2.lead_id = l.id
                    )
                    AND (
                        sf.feedback LIKE :search_feedback
                        OR CAST(sf.feedback_date AS CHAR)
                            LIKE :search_feedback_date
                        OR CAST(sf.followup_date AS CHAR)
                            LIKE :search_followup
                    )
                )
            )
        ";
        $like = '%' . $search . '%';
        $params['search_org'] = $like;
        $params['search_client'] = $like;
        $params['search_contact'] = $like;
        $params['search_date'] = $like;
        $params['search_source'] = $like;
        $params['search_creator'] = $like;
        $params['search_assigned_to'] = $like;
        $params['search_assigned_by'] = $like;
        $params['search_feedback'] = $like;
        $params['search_feedback_date'] = $like;
        $params['search_followup'] = $like;
    }
    $whereSql = $conditions
        ? ' WHERE ' . implode(' AND ', $conditions)
        : '';
    // Count only matching records.
    $hasExtraConditions = (
        $search !== ''
        || $assignFilter !== 'all'
        || $moveFilter !== 'all'
        || $completeFilter !== 'all'
        || $assignedUserFilter > 0
    );
    if (!$hasExtraConditions) {
        $filtered = $total;
    } else {
        $filterStmt = $con->prepare(
            "SELECT COUNT(*) FROM crm_leads l " . $whereSql
        );
        $filterStmt->execute($params);
        $filtered = (int) $filterStmt->fetchColumn();
    }
    // Whitelisted sortable columns.
    $sortColumns = [
        1 => 'l.id',
        2 => 'l.created_on',
        3 => 'l.client_org',
        4 => 'l.client_name'
    ];
    $orderIndex = (int) (
        $_POST['order'][0]['column'] ?? 1
    );
    $orderDirection = strtolower(
        (string) ($_POST['order'][0]['dir'] ?? 'desc')
    ) === 'asc' ? 'ASC' : 'DESC';
    $orderColumn = $sortColumns[$orderIndex] ?? 'l.id';
    $orderSql = " ORDER BY $orderColumn $orderDirection";
    if ($orderColumn !== 'l.id') {
        $orderSql .= ', l.id DESC';
    }
    // Fetch only the requested page's lead IDs.
    $pageSql = "
        SELECT l.id
        FROM crm_leads l
        $whereSql
        $orderSql
        LIMIT :page_limit OFFSET :page_offset
    ";
    $pageStmt = $con->prepare($pageSql);
    foreach ($params as $key => $value) {
        $pageStmt->bindValue(':' . $key, $value);
    }
    $pageStmt->bindValue(
        ':page_limit',
        $length,
        PDO::PARAM_INT
    );
    $pageStmt->bindValue(
        ':page_offset',
        $start,
        PDO::PARAM_INT
    );
    $pageStmt->execute();
    $ids = $pageStmt->fetchAll(PDO::FETCH_COLUMN);
    $data = [];
    if (!empty($ids)) {
        $placeholders = implode(
            ',',
            array_fill(0, count($ids), '?')
        );
        // Fetch related information only for these IDs.
        $detailSql = "
            SELECT
                l.id,
                l.created_on,
                l.client_org,
                l.client_name,
                l.contact,
                l.status,
                l.moved_to_enquiry,
                l.is_completed,
                l.completed_at,
                l.assigned_to,
                l.assigned_by,
                l.assigned_at,
                s.name AS source_name,
                COALESCE(NULLIF(TRIM(u.full_name), ''), u.user_name) AS created_by_name,
                COALESCE(NULLIF(TRIM(u_to.full_name), ''), u_to.user_name) AS assigned_to_name,
                COALESCE(NULLIF(TRIM(u_by.full_name), ''), u_by.user_name) AS assigned_by_name,
                f.feedback,
                f.feedback_date,
                f.followup_date
            FROM crm_leads l
            LEFT JOIN lead_sources s
                ON s.id = l.call_source
            LEFT JOIN z_user_master u
                ON u.user_id = l.created_by
            LEFT JOIN z_user_master u_to
                ON u_to.user_id = l.assigned_to
            LEFT JOIN z_user_master u_by
                ON u_by.user_id = l.assigned_by
            LEFT JOIN crm_leads_feedback f
                ON f.id = (
                    SELECT MAX(f2.id)
                    FROM crm_leads_feedback f2
                    WHERE f2.lead_id = l.id
                )
            WHERE l.id IN ($placeholders)
        ";
        $detailStmt = $con->prepare($detailSql);
        $detailStmt->execute($ids);
        $leadsById = [];
        while ($lead = $detailStmt->fetch(PDO::FETCH_ASSOC)) {
            $leadsById[$lead['id']] = $lead;
        }
        $currentUserId = (int) $userId;
        foreach ($ids as $index => $leadId) {
            if (!isset($leadsById[$leadId])) {
                continue;
            }
            $lead = $leadsById[$leadId];
            $id = (int) $lead['id'];
            $moved = (int) $lead['moved_to_enquiry'] === 1;
            $completed = (int) ($lead['is_completed'] ?? 0) === 1;
            // ---------- EXPORT MODE: plain-text rows ----------
            if ($isExport) {
                $assignedAtTxt = !empty($lead['assigned_at'])
                    ? date('d-m-Y h:i A', strtotime($lead['assigned_at']))
                    : '';
                $stateTxt = $moved
                    ? 'Moved to Enquiry'
                    : ((int) $lead['status'] === 1 ? 'Active' : 'Inactive');
                $data[] = [
                    'S.No'          => $index + 1,
                    'Date'          => leadsExcelSafe($lead['created_on']),
                    'Organisation'  => leadsExcelSafe($lead['client_org']),
                    'Client'        => leadsExcelSafe($lead['client_name']),
                    'Call Source'   => leadsExcelSafe($lead['source_name']),
                    'Contact No'    => leadsExcelSafe($lead['contact']),
                    'Notes'         => leadsExcelSafe($lead['feedback']),
                    'Feedback Date' => leadsExcelSafe($lead['feedback_date']),
                    'Followup Date' => leadsExcelSafe($lead['followup_date']),
                    'Created By'    => leadsExcelSafe($lead['created_by_name'] ?: 'Unknown User'),
                    'Assigned To'   => leadsExcelSafe($lead['assigned_to_name']),
                    'Assigned By'   => leadsExcelSafe($lead['assigned_by_name']),
                    'Assigned At'   => $assignedAtTxt,
                    'Lead State'    => $stateTxt,
                    'Assignment'    => ((int) ($lead['assigned_to'] ?? 0) > 0) ? 'Assigned' : 'Not Assigned',
                    'Completed'     => $completed ? 'Yes' : 'No'
                ];
                continue;
            }
            // Checkbox.
            $checkbox = '';
            if (!$moved) {
                $checkbox =
                    '<input type="checkbox" ' .
                    'class="lead-select-checkbox lead-row-checkbox" ' .
                    'data-completed="' . ($completed ? 1 : 0) . '" ' .
                    'value="' . $id . '">';
            }
            // Assigned column: To / By / When
            $assignedToId = (int) ($lead['assigned_to'] ?? 0);
            $assignedToName = trim((string) ($lead['assigned_to_name'] ?? ''));
            $assignedByName = trim((string) ($lead['assigned_by_name'] ?? ''));
            $assignedAt = !empty($lead['assigned_at'])
                ? date('d M Y, h:i A', strtotime($lead['assigned_at']))
                : '';
            $assignedInfo = '<span class="text-muted">-</span>';
            if ($assignedToId > 0) {
                $toName = $assignedToName !== ''
                    ? leadsEscape($assignedToName)
                    : 'User #' . $assignedToId;
                $byName = $assignedByName !== '' ? leadsEscape($assignedByName) : '-';
                if ($currentUserId === $assignedToId) {
                    $toName .= ' <span class="lead-you-tag">You</span>';
                }
                $assignedInfo =
                    '<div class="lead-assign-cell">' .
                    '<div class="lead-assign-row">' .
                    '<span class="lead-assign-label lead-assign-to">TO</span><b>' . $toName . '</b></div>' .
                    '<div class="lead-assign-row">' .
                    '<span class="lead-assign-label lead-assign-by">BY</span>' . $byName . '</div>' .
                    ($assignedAt !== ''
                        ? '<small class="text-muted"><i class="fa fa-clock-o"></i> ' .
                        leadsEscape($assignedAt) . '</small>'
                        : '') .
                    '</div>';
            }
            // Status column badges:
            // 1) Lead state  2) Assignment state  3) Completed
            if ($moved) {
                $stateBadge =
                    '<span class="lead-badge lead-badge-moved">' .
                    '<i class="fa fa-check-circle"></i> Moved to Enquiry</span>';
            } elseif ((int) $lead['status'] === 1) {
                $stateBadge =
                    '<span class="lead-badge lead-badge-active">' .
                    '<i class="fa fa-circle"></i> Active</span>';
            } else {
                $stateBadge =
                    '<span class="lead-badge lead-badge-inactive">' .
                    '<i class="fa fa-times-circle"></i> Inactive</span>';
            }
            if ($assignedToId > 0) {
                $assignBadge =
                    '<span class="lead-badge lead-badge-assigned">' .
                    '<i class="fa fa-user"></i> Assigned</span>';
            } else {
                $assignBadge =
                    '<span class="lead-badge lead-badge-unassigned">' .
                    '<i class="fa fa-user-o"></i> Not Assigned</span>';
            }
            $completedBadge = '';
            if ($completed) {
                $doneOn = !empty($lead['completed_at'])
                    ? ' title="Completed on ' . leadsEscape(substr($lead['completed_at'], 0, 10)) . '"'
                    : '';
                $completedBadge =
                    '<span class="lead-badge lead-badge-completed"' . $doneOn . '>' .
                    '<i class="fa fa-flag-checkered"></i> Completed</span>';
            }
            $status = '<div class="lead-status-cell">' .
                $stateBadge . $assignBadge . $completedBadge . '</div>';
            // Action buttons.
            $actions = '<div class="lead-action-buttons">';
            if (!$moved) {
                $actions .=
                    '<button type="button" ' .
                    'class="btn btn-primary btn-sm lead-action-btn" ' .
                    'onclick="moveLead(' . $id . ')">' .
                    '<i class="fa fa-exchange"></i> Move' .
                    '</button>';
            }
            $actions .=
                '<button type="button" ' .
                'class="btn btn-warning btn-sm lead-action-btn" ' .
                'onclick="calls_edit(' . $id . ')">' .
                '<i class="fa fa-edit"></i> Edit' .
                '</button>';
            $actions .=
                '<button type="button" ' .
                'class="btn btn-danger btn-sm lead-action-btn" ' .
                'onclick="deleteLeadFeedback(' . $id . ')">' .
                '<i class="fa fa-trash"></i> Delete Feedback' .
                '</button>';
            $actions .= '</div>';
            // Column order must match the <thead> in leads_list.php.
            $data[] = [
                $checkbox,                                   // 0
                $start + $index + 1,                         // 1  #
                leadsEscape($lead['created_on']),            // 2  Date
                leadsEscape($lead['client_org']),            // 3  Organisation
                leadsEscape($lead['client_name']),           // 4  Client
                leadsEscape($lead['source_name']),           // 5  Call Source
                leadsEscape($lead['contact']),               // 6  Contact No
                leadsEscape($lead['feedback']),              // 7  Notes (feedback data)
                leadsEscape($lead['feedback_date']),         // 8  Feedback Date
                leadsEscape($lead['followup_date']),         // 9  Followup Date
                leadsEscape(
                    $lead['created_by_name'] ?: 'Unknown User'
                ),                                           // 10 Created By
                $assignedInfo,                               // 11 Assigned
                $status,                                     // 12 Status
                $actions                                     // 13 Action
            ];
        }
    }
    leadsJson([
        'draw' => $draw,
        'recordsTotal' => $total,
        'recordsFiltered' => $filtered,
        'data' => $data
    ]);
} catch (Throwable $e) {
    error_log(
        'Aeronero Leads Error: ' . $e->getMessage()
    );
    leadsJson([
        'error' => 'Unable to load leads. Check the PHP error log.'
    ], 500);
}