<?php
require '../../../connect.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo "Invalid request method";
    exit;
}

$award_name = trim($_POST['award_name'] ?? '');
$start_date = trim($_POST['start_date'] ?? '');
$deadline = trim($_POST['deadline'] ?? '');
$status = strtolower(trim($_POST['status'] ?? ''));
$remarks = trim($_POST['remarks'] ?? '');
$award_received = strtolower(trim($_POST['award_received'] ?? 'no'));
$contact_name = trim($_POST['contact_name'] ?? '');
$contact_no = trim($_POST['contact_no'] ?? '');
$email = trim($_POST['email'] ?? '');

$allowedStatuses = ['submitted', 'not selected', 'on process'];
$allowedAwardFlags = ['yes', 'no'];
$allowedExt = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

if ($award_name === '') {
    echo "Award Name is required";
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
if (!in_array($award_received, $allowedAwardFlags, true)) {
    echo "Invalid Award value selected";
    exit;
}
if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo "Invalid Email format";
    exit;
}

$uploadedImages = [];
if ($award_received === 'yes') {
    if (empty($_FILES['award_images']['name'][0])) {
        echo "Please upload at least one image when Award is Yes";
        exit;
    }

    $uploadDir = __DIR__ . '/uploads/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    $fileCount = count($_FILES['award_images']['name']);
    for ($i = 0; $i < $fileCount; $i++) {
        $origName = $_FILES['award_images']['name'][$i] ?? '';
        $tmpName = $_FILES['award_images']['tmp_name'][$i] ?? '';
        $errCode = $_FILES['award_images']['error'][$i] ?? UPLOAD_ERR_NO_FILE;

        if ($errCode === UPLOAD_ERR_NO_FILE || $origName === '') {
            continue;
        }
        if ($errCode !== UPLOAD_ERR_OK) {
            echo "Error uploading image: " . htmlspecialchars($origName);
            exit;
        }

        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        if (!in_array($ext, $allowedExt, true) || @getimagesize($tmpName) === false) {
            echo "Invalid image file (allowed: JPG, PNG, GIF, WEBP): " . htmlspecialchars($origName);
            exit;
        }

        $safeBase = preg_replace('/[^A-Za-z0-9._-]/', '_', basename($origName));
        $newFilename = time() . '_' . uniqid() . '_' . $safeBase;

        if (!move_uploaded_file($tmpName, $uploadDir . $newFilename)) {
            echo "Failed to save uploaded image: " . htmlspecialchars($origName);
            exit;
        }
        $uploadedImages[] = $newFilename;
    }

    if (empty($uploadedImages)) {
        echo "Please upload at least one image when Award is Yes";
        exit;
    }
}

$remarksVal = $remarks !== '' ? $remarks : null;
$awardImagesVal = ($award_received === 'yes' && !empty($uploadedImages)) ? json_encode($uploadedImages) : null;
$contactNameVal = $contact_name !== '' ? $contact_name : null;
$contactNoVal = $contact_no !== '' ? $contact_no : null;
$emailVal = $email !== '' ? $email : null;

$sql = "INSERT INTO awards_master 
        (award_name, start_date, deadline, status, remarks, award_received, award_images, contact_name, contact_no, email) 
        VALUES 
        (:award_name, :start_date, :deadline, :status, :remarks, :award_received, :award_images, :contact_name, :contact_no, :email)";

$stmt = $con->prepare($sql);
$stmt->bindValue(':award_name', $award_name, PDO::PARAM_STR);
$stmt->bindValue(':start_date', $start_date, PDO::PARAM_STR);
$stmt->bindValue(':deadline', $deadline, PDO::PARAM_STR);
$stmt->bindValue(':status', $status, PDO::PARAM_STR);
$stmt->bindValue(':remarks', $remarksVal, $remarksVal === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
$stmt->bindValue(':award_received', $award_received, PDO::PARAM_STR);
$stmt->bindValue(':award_images', $awardImagesVal, $awardImagesVal === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
$stmt->bindValue(':contact_name', $contactNameVal, $contactNameVal === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
$stmt->bindValue(':contact_no', $contactNoVal, $contactNoVal === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
$stmt->bindValue(':email', $emailVal, $emailVal === null ? PDO::PARAM_NULL : PDO::PARAM_STR);

if ($stmt->execute()) {
    echo "Successfully inserted";
} else {
    $err = $stmt->errorInfo();
    echo "Error inserting record: " . ($err[2] ?? 'Unknown error');
}
?>