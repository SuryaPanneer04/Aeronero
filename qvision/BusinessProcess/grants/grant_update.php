<?php
require '../../../connect.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo "Invalid request method";
    exit;
}

// Retrieve and sanitize data from the AJAX POST request
$id = intval($_POST['id'] ?? 0); // The hidden ID field passed from the edit form
$grant_name = trim($_POST['grant_name'] ?? '');
$country = trim($_POST['country'] ?? '');
$start_date = trim($_POST['start_date'] ?? '');
$deadline = trim($_POST['deadline'] ?? '');
$status = strtolower(trim($_POST['status'] ?? ''));
$remarks = trim($_POST['remarks'] ?? '');
$amountRaw = trim($_POST['amount'] ?? '');
$contact_name = trim($_POST['contact_name'] ?? '');
$contact_no = trim($_POST['contact_no'] ?? '');
$email = trim($_POST['email'] ?? '');

$allowedStatuses = ['submitted', 'not selected', 'on process'];

if ($id <= 0) {
    echo "Invalid grant ID";
    exit;
}
if ($grant_name === '') {
    echo "Grant Name is required";
    exit;
}
if ($country === '') {
    echo "Country is required";
    exit;
}
if ($start_date === '') {
    echo "Start Date is required";
    exit;
}
if ($deadline === '') {
    echo "Deadline is required";
    exit;
}
if ($deadline < $start_date) {
    echo "Deadline cannot be earlier than Start Date";
    exit;
}
if (!in_array($status, $allowedStatuses, true)) {
    echo "Invalid Status selected";
    exit;
}
if ($amountRaw === '' || !is_numeric($amountRaw) || floatval($amountRaw) < 0) {
    echo "Valid Grant Amount is required";
    exit;
}
if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo "Invalid Email format";
    exit;
}

$amount = number_format((float)$amountRaw, 2, '.', '');
$remarksVal = $remarks !== '' ? $remarks : null;
$contactNameVal = $contact_name !== '' ? $contact_name : null;
$contactNoVal = $contact_no !== '' ? $contact_no : null;
$emailVal = $email !== '' ? $email : null;

// Prepare the SQL UPDATE statement using PDO to prevent SQL injection
$sql = "UPDATE grants_master SET 
        grant_name = :grant_name, 
        country = :country, 
        start_date = :start_date, 
        deadline = :deadline, 
        status = :status, 
        remarks = :remarks, 
        amount = :amount, 
        contact_name = :contact_name, 
        contact_no = :contact_no, 
        email = :email 
        WHERE id = :id";

$stmt = $con->prepare($sql);

// Bind the parameters
$stmt->bindValue(':id', $id, PDO::PARAM_INT);
$stmt->bindValue(':grant_name', $grant_name, PDO::PARAM_STR);
$stmt->bindValue(':country', $country, PDO::PARAM_STR);
$stmt->bindValue(':start_date', $start_date, PDO::PARAM_STR);
$stmt->bindValue(':deadline', $deadline, PDO::PARAM_STR);
$stmt->bindValue(':status', $status, PDO::PARAM_STR);
$stmt->bindValue(':remarks', $remarksVal, $remarksVal === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
$stmt->bindValue(':amount', $amount, PDO::PARAM_STR);
$stmt->bindValue(':contact_name', $contactNameVal, $contactNameVal === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
$stmt->bindValue(':contact_no', $contactNoVal, $contactNoVal === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
$stmt->bindValue(':email', $emailVal, $emailVal === null ? PDO::PARAM_NULL : PDO::PARAM_STR);

// Execute the query
if ($stmt->execute()) {
    echo "Successfully updated";
} else {
    $err = $stmt->errorInfo();
    echo "Error updating record: " . ($err[2] ?? 'Unknown error');
}
?>