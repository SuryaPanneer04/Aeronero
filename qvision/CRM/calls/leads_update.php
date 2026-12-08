<?php
require '../../../connect.php';
include("../../../user.php");
header('Content-Type: application/json');
function sendLeadUpdateResult($status, $message) {
    echo json_encode([
        'status' => $status,
        'message' => $message
    ]);
    exit;
}
// Accepts only a valid Y-m-d date (also converts Y/m/d). Returns $fallback if invalid.
function cleanDate($value, $fallback = null) {
    $value = str_replace('/', '-', trim((string)$value));
    if ($value === '') {
        return $fallback;
    }
    $d = DateTime::createFromFormat('Y-m-d', $value);
    return ($d && $d->format('Y-m-d') === $value) ? $value : $fallback;
}
try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        sendLeadUpdateResult(0, 'Invalid request method.');
    }
    if (empty($_SESSION['userid'])) {
        sendLeadUpdateResult(0, 'Your session has expired. Please log in again.');
    }
    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
    $sourceId = filter_input(INPUT_POST, 'Call_type', FILTER_VALIDATE_INT);
    if (!$id) {
        sendLeadUpdateResult(0, 'Invalid Lead ID.');
    }
    if (!$sourceId) {
        sendLeadUpdateResult(0, 'Please select a Call Source.');
    }
    // Confirm that this lead exists.
    $checkLead = $con->prepare(
        "SELECT id FROM crm_leads WHERE id = :id LIMIT 1"
    );
    $checkLead->execute(['id' => $id]);
    if (!$checkLead->fetch(PDO::FETCH_ASSOC)) {
        sendLeadUpdateResult(0, 'Lead not found.');
    }
    // Confirm that the selected source is active.
    $checkSource = $con->prepare(
        "SELECT id FROM lead_sources
         WHERE id = :source_id AND status = 1 LIMIT 1"
    );
    $checkSource->execute(['source_id' => $sourceId]);
    if (!$checkSource->fetch(PDO::FETCH_ASSOC)) {
        sendLeadUpdateResult(0, 'The selected Call Source is invalid.');
    }
    $company = trim($_POST['client_org1'] ?? '');
    $clientName = trim($_POST['client_name'] ?? '');
    $contact = trim($_POST['contact'] ?? '');
    $whatsapp = trim($_POST['whatsapp'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $alternativeEmail = trim($_POST['mail'] ?? '');
    $website = trim($_POST['website'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $productService = trim($_POST['Product'] ?? '');
    $remarks = trim($_POST['remarks'] ?? '');   // shown as "Notes" in the UI
    $isCompleted = !empty($_POST['is_completed']) ? 1 : 0;
    if ($contact === '') {
        sendLeadUpdateResult(0, 'Please enter the contact number.');
    }
    $con->beginTransaction();
    $update = $con->prepare("
        UPDATE crm_leads
        SET
            client_org = :client_org,
            client_name = :client_name,
            contact = :contact,
            whatsapp = :whatsapp,
            email = :email,
            alternative_email = :alternative_email,
            website = :website,
            address = :address,
            call_source = :call_source,
            product_service = :product_service,
            remarks = :remarks,
            is_completed = :is_completed,
            completed_at = CASE
                WHEN :is_completed_flag = 1 THEN COALESCE(completed_at, NOW())
                ELSE NULL
            END
        WHERE id = :id
    ");
    $update->execute([
        'client_org' => $company,
        'client_name' => $clientName,
        'contact' => $contact,
        'whatsapp' => $whatsapp,
        'email' => $email,
        'alternative_email' => $alternativeEmail,
        'website' => $website,
        'address' => $address,
        'call_source' => $sourceId,
        'product_service' => $productService,
        'remarks' => $remarks,
        'is_completed' => $isCompleted,
        'is_completed_flag' => $isCompleted,
        'id' => $id
    ]);
    // ===== Notes sync: update existing, insert new, delete removed =====
    $feedbackIds = $_POST['feedback_id1'] ?? [];
    $feedbacks = $_POST['feedback1'] ?? [];
    $feedbackDates = $_POST['feedback_date1'] ?? [];
    $followupDates = $_POST['fed_date1'] ?? [];
    $existingStmt = $con->prepare(
        "SELECT id FROM crm_leads_feedback WHERE lead_id = :lead_id"
    );
    $existingStmt->execute(['lead_id' => $id]);
    $existingIds = array_map('intval', $existingStmt->fetchAll(PDO::FETCH_COLUMN));
    $updateNote = $con->prepare("
        UPDATE crm_leads_feedback
        SET feedback = :feedback, followup_date = :followup_date
        WHERE id = :fid AND lead_id = :lead_id
    ");
    $insertNote = $con->prepare("
        INSERT INTO crm_leads_feedback
            (lead_id, feedback, feedback_date, followup_date)
        VALUES
            (:lead_id, :feedback, :feedback_date, :followup_date)
    ");
    $keepIds = [];
    if (is_array($feedbacks)) {
        foreach ($feedbacks as $index => $feedbackText) {
            $feedbackText = trim((string)$feedbackText);
            if ($feedbackText === '') {
                continue; // empty row -> if it was existing, it gets deleted below
            }
            $fid = (int)($feedbackIds[$index] ?? 0);
            $followup = cleanDate($followupDates[$index] ?? '', null);
            if ($fid > 0 && in_array($fid, $existingIds, true)) {
                $updateNote->execute([
                    'feedback' => $feedbackText,
                    'followup_date' => $followup,
                    'fid' => $fid,
                    'lead_id' => $id
                ]);
                $keepIds[] = $fid;
            } else {
                $insertNote->execute([
                    'lead_id' => $id,
                    'feedback' => $feedbackText,
                    'feedback_date' => cleanDate($feedbackDates[$index] ?? '', date('Y-m-d')),
                    'followup_date' => $followup
                ]);
            }
        }
    }
    // Delete notes that were removed from the form
    $deleteNote = $con->prepare(
        "DELETE FROM crm_leads_feedback WHERE id = :fid AND lead_id = :lead_id"
    );
    foreach (array_diff($existingIds, $keepIds) as $removeId) {
        $deleteNote->execute(['fid' => $removeId, 'lead_id' => $id]);
    }
    $con->commit();
    sendLeadUpdateResult(1, 'Lead updated successfully.');
} catch (Throwable $e) {
    if (isset($con) && $con->inTransaction()) {
        $con->rollBack();
    }
    error_log('Lead update error: ' . $e->getMessage());
    sendLeadUpdateResult(0, 'Unable to update lead. Check the server error log.');
}