<?php
// leads_assign.php
// Assign selected leads to a department member.
// - Moved leads are never assigned.
// - Completed leads CAN be (re)assigned; their Completed status is unchanged.
// - If a lead is already assigned to someone else, the first call returns
//   status = 2 (needs confirmation). The UI asks the user, and if they click OK
//   it calls again with confirm_reassign = 1, which then updates.
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../../../connect.php';
include_once __DIR__ . '/../../../user.php';
function assignJson($response)
{
    echo json_encode($response, JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}
$db = $con ?? $conn ?? null;
if (!($db instanceof PDO)) {
    assignJson(['status' => 0, 'message' => 'Database connection not found.']);
}
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$assignedBy = (int) ($_SESSION['userid'] ?? 0);
if ($assignedBy <= 0) {
    assignJson(['status' => 0, 'message' => 'Session expired. Please log in again.']);
}
$ids = $_POST['ids'] ?? [];
$departmentId = (int) ($_POST['department_id'] ?? 0);
$memberId = (int) ($_POST['member_id'] ?? 0);
$confirmReassign = (int) ($_POST['confirm_reassign'] ?? 0) === 1;
if (!is_array($ids) || empty($ids) || $departmentId <= 0 || $memberId <= 0) {
    assignJson(['status' => 0, 'message' => 'Invalid selection.']);
}
$cleanIds = array_values(array_unique(array_filter(
    array_map('intval', $ids),
    function ($v) {
        return $v > 0;
    }
)));
if (empty($cleanIds)) {
    assignJson(['status' => 0, 'message' => 'No valid lead IDs selected.']);
}
try {
    // 1. Member must be an active user of the selected department.
    $memStmt = $db->prepare("
        SELECT user_id,
               COALESCE(NULLIF(TRIM(full_name), ''), user_name) AS name
        FROM z_user_master
        WHERE user_id = ? AND department = ? AND status = 1
        LIMIT 1
    ");
    $memStmt->execute([$memberId, (string) $departmentId]);
    $member = $memStmt->fetch(PDO::FETCH_ASSOC);
    if (!$member) {
        assignJson(['status' => 0, 'message' => 'Selected member does not belong to the selected department.']);
    }
    $memberName = $member['name'];
    // 2. Load the selected leads with their current assignee.
    $placeholders = implode(',', array_fill(0, count($cleanIds), '?'));
    $leadStmt = $db->prepare("
        SELECT l.id, l.assigned_to, l.moved_to_enquiry,
               COALESCE(NULLIF(TRIM(u.full_name), ''), u.user_name) AS assigned_to_name
        FROM crm_leads l
        LEFT JOIN z_user_master u ON u.user_id = l.assigned_to
        WHERE l.id IN ($placeholders)
    ");
    $leadStmt->execute($cleanIds);
    $leads = $leadStmt->fetchAll(PDO::FETCH_ASSOC);
    // 3. Classify leads.
    $freshIds = [];      // never assigned
    $reassign = [];      // assigned to somebody else
    $sameCount = 0;      // already assigned to this same member
    $movedCount = 0;     // moved to enquiry (cannot assign)
    foreach ($leads as $row) {
        $leadId = (int) $row['id'];
        if ((int) $row['moved_to_enquiry'] === 1) {
            $movedCount++;
            continue;
        }
        $prev = (int) $row['assigned_to'];
        if ($prev === $memberId) {
            $sameCount++;
            continue;
        }
        if ($prev > 0) {
            $reassign[] = [
                'id' => $leadId,
                'from' => trim((string) $row['assigned_to_name']) !== ''
                    ? $row['assigned_to_name']
                    : 'User #' . $prev
            ];
        } else {
            $freshIds[] = $leadId;
        }
    }
    // 4. Already assigned to someone else: ask for confirmation first.
    if (!empty($reassign) && !$confirmReassign) {
        $lines = [];
        foreach (array_slice($reassign, 0, 5) as $r) {
            $lines[] = '  - Lead #' . $r['id'] . ' is assigned to ' . $r['from'];
        }
        if (count($reassign) > 5) {
            $lines[] = '  ...and ' . (count($reassign) - 5) . ' more';
        }
        $message = count($reassign) . " selected lead(s) are already assigned:\n\n"
            . implode("\n", $lines)
            . "\n\nDo you want to reassign them to " . $memberName . "?"
            . "\n\nOK = Reassign      Cancel = Stop";
        assignJson(['status' => 2, 'message' => $message]);
    }
    // 5. Final list to update.
    $updateIds = $freshIds;
    foreach ($reassign as $r) {
        $updateIds[] = $r['id'];
    }
    if (empty($updateIds)) {
        $why = [];
        if ($sameCount > 0) {
            $why[] = $sameCount . ' already assigned to ' . $memberName;
        }
        if ($movedCount > 0) {
            $why[] = $movedCount . ' already moved to Enquiry';
        }
        assignJson([
            'status' => 0,
            'message' => 'Nothing to assign.' . (!empty($why) ? ' (' . implode(', ', $why) . ')' : '')
        ]);
    }
    // 6. Update inside a transaction.
    $updatePlaceholders = implode(',', array_fill(0, count($updateIds), '?'));
    $db->beginTransaction();
    $upd = $db->prepare("
        UPDATE crm_leads
        SET assigned_dept = ?,
            assigned_to = ?,
            assigned_by = ?,
            assigned_at = NOW()
        WHERE id IN ($updatePlaceholders)
          AND moved_to_enquiry = 0
    ");
    $upd->execute(array_merge([$departmentId, $memberId, $assignedBy], $updateIds));
    $db->commit();
    $message = count($updateIds) . ' lead(s) assigned to ' . $memberName . '.';
    if (!empty($reassign)) {
        $message .= ' (' . count($reassign) . ' reassigned)';
    }
    if ($sameCount > 0) {
        $message .= ' ' . $sameCount . ' skipped (already with this member).';
    }
    if ($movedCount > 0) {
        $message .= ' ' . $movedCount . ' skipped (already moved to Enquiry).';
    }
    assignJson(['status' => 1, 'message' => $message]);
} catch (Throwable $e) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    error_log('Aeronero Leads Assign Error: ' . $e->getMessage());
    assignJson(['status' => 0, 'message' => 'Unable to assign leads. Check the PHP error log.']);
}