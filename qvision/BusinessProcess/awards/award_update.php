<?php
require '../../../connect.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo "Invalid request method";
    exit;
}

$id = intval($_POST['id'] ?? 0);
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

if ($id <= 0) {
    echo "Invalid award ID";
    exit;
}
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

// Fetch existing images for this record
$existingStmt = $con->prepare("SELECT award_images FROM awards_master WHERE id = :id");
$existingStmt->bindValue(':id', $id, PDO::PARAM_INT);
$existingStmt->execute();
$existingRow = $existingStmt->fetch(PDO::FETCH_ASSOC);

if (!$existingRow) {
    echo "Award record not found";
    exit;
}

$existingImages = [];
if (!empty($existingRow['award_images'])) {
    $decoded = json_decode($existingRow['award_images'], true);
    if (is_array($decoded)) {
        $existingImages = $decoded;
    }
}

$uploadDir = __DIR__ . '/uploads/';
$finalImages = [];
$removedImages = [];

if ($award_received === 'yes') {
    $requestedKeep = isset($_POST['keep_images']) && is_array($_POST['keep_images']) ? $_POST['keep_images'] : [];
    foreach ($existingImages as $oldImg) {
        if (in_array($oldImg, $requestedKeep, true)) {
            $finalImages[] = $oldImg;
        } else {
            $removedImages[] = $oldImg;
        }
    }

    if (!empty($_FILES['award_images']['name'][0])) {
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
            $finalImages[] = $newFilename;
        }
    }

    if (empty($finalImages)) {
        echo "Please upload at least one image when Award is Yes";
        exit;
    }
} else {
    $removedImages = $existingImages;
}

$remarksVal = $remarks !== '' ? $remarks : null;
$awardImagesVal = ($award_received === 'yes' && !empty($finalImages)) ? json_encode($finalImages) : null;
$contactNameVal = $contact_name !== '' ? $contact_name : null;
$contactNoVal = $contact_no !== '' ? $contact_no : null;
$emailVal = $email !== '' ? $email : null;

$sql = "UPDATE awards_master SET 
        award_name = :award_name, 
        start_date = :start_date, 
        deadline = :deadline, 
        status = :status, 
        remarks = :remarks, 
        award_received = :award_received, 
        award_images = :award_images, 
        contact_name = :contact_name, 
        contact_no = :contact_no, 
        email = :email 
        WHERE id = :id";

$stmt = $con->prepare($sql);
$stmt->bindValue(':id', $id, PDO::PARAM_INT);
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
    foreach ($removedImages as $rmFile) {
        $rmPath = $uploadDir . basename($rmFile);
        if (is_file($rmPath)) {
            @unlink($rmPath);
        }
    }
    echo "Successfully updated";
} else {
    $err = $stmt->errorInfo();
    echo "Error updating record: " . ($err[2] ?? 'Unknown error');
}
?>