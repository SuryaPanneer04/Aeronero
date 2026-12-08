<?php
include 'connect.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }

$menuid = isset($_POST['menuid']) ? (int)$_POST['menuid'] : 0;
$uname  = isset($_SESSION['username']) ? $_SESSION['username'] : '';
$userrole = isset($_SESSION['userrole']) ? $_SESSION['userrole'] : '';

$submenus = [];

if ($uname !== '' && $menuid > 0) {
    // User ku custom access irukka nu paaru
    $cm = $con->prepare("SELECT user_id, custom_menu FROM z_user_master WHERE user_name = ? LIMIT 1");
    $cm->execute([$uname]);
    $urow = $cm->fetch(PDO::FETCH_ASSOC);

    if ($urow && $urow['custom_menu'] == 1) {
        // Custom (user level) access
        $stmt = $con->prepare("
            SELECT zmsm.name, zmsm.call_method
            FROM z_masters_sub_menu zmsm
            JOIN z_user_role_detail zurd ON zurd.submenu_id = zmsm.id
            WHERE zmsm.status = '1'
              AND zurd.user_id = ?
              AND zurd.menu_id = ?
              AND zurd.view_only = '1' AND zurd.edit_only = '1' AND zurd.all_only = '1'
            ORDER BY zmsm.id ASC");
        $stmt->execute([$urow['user_id'], $menuid]);
    } else {
        // Default role access
        $stmt = $con->prepare("
            SELECT zmsm.name, zmsm.call_method
            FROM z_masters_sub_menu zmsm
            JOIN z_role_detail zrd ON zrd.submenu_id = zmsm.id
            WHERE zmsm.status = '1'
              AND zrd.code = ?
              AND zrd.menu_id = ?
              AND zrd.view_only = '1' AND zrd.edit_only = '1' AND zrd.all_only = '1'
            ORDER BY zmsm.id ASC");
        $stmt->execute([$userrole, $menuid]);
    }

    while ($res = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $submenus[] = $res;
    }
}

echo json_encode($submenus);
?>