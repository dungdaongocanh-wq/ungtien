<?php
require_once '../includes/db.php';
require_once '../includes/auth.php';
requireLogin();
header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);
$action = $data['action'] ?? '';

if ($action === 'delete') {
    $id = (int)$data['id'];
    // Không cho xoá dòng đã duyệt (trừ admin)
    $row = $pdo->prepare("SELECT status, created_by FROM entries WHERE id=?");
    $row->execute([$id]);
    $entry = $row->fetch();
    if (!$entry) { echo json_encode(['success'=>false,'message'=>'Không tìm thấy']); exit; }
    if ($entry['status']==='approved' && !isAdmin()) {
        echo json_encode(['success'=>false,'message'=>'Không thể xoá dòng đã duyệt']); exit;
    }
    if (!isAdmin() && $entry['created_by'] != currentUserId()) {
        echo json_encode(['success'=>false,'message'=>'Không có quyền']); exit;
    }
    $pdo->prepare("DELETE FROM entries WHERE id=?")->execute([$id]);
    echo json_encode(['success'=>true]); exit;
}

if ($action === 'saveAll') {
    $rows  = $data['rows'] ?? [];
    $saved = 0;
    $numFields = ['thue','le_phi_hai_quan','phi_thc','phi_lenh','mo_tk','kiem',
                  'giam_sat','van_chuyen','boc_xep_xe_nang','handling',
                  'xe_om','xe_bus','chi_ngoai','ung_tien'];

    foreach ($rows as $r) {
        // Validate tối thiểu
        if (empty($r['entry_date']) || empty($r['customer_id'])) continue;

        $id = (int)($r['id'] ?? 0);

        if ($id > 0) {
            // Cập nhật — kiểm tra quyền
            $check = $pdo->prepare("SELECT status, created_by FROM entries WHERE id=?");
            $check->execute([$id]);
            $existing = $check->fetch();
            if (!$existing) continue;
            if ($existing['status']==='approved' && !isAdmin()) continue;
            if (!isAdmin() && $existing['created_by'] != currentUserId()) continue;

            $sql = "UPDATE entries SET
                entry_date=?, customer_id=?, house_bl=?, cong_ty=?, so_to_khai=?,
                thue=?, le_phi_hai_quan=?, phi_thc=?, phi_lenh=?, mo_tk=?,
                kiem=?, giam_sat=?, van_chuyen=?, boc_xep_xe_nang=?,
                handling=?, xe_om=?, xe_bus=?, chi_ngoai=?,
                ly_do_chi_ngoai=?, ghi_chu=?, ung_tien=?
                WHERE id=?";
            $params = [
                $r['entry_date'], $r['customer_id'], $r['house_bl']??'',
                $r['cong_ty']??'', $r['so_to_khai']??'',
                (int)($r['thue']??0), (int)($r['le_phi_hai_quan']??0),
                (int)($r['phi_thc']??0), (int)($r['phi_lenh']??0),
                (int)($r['mo_tk']??0), (int)($r['kiem']??0),
                (int)($r['giam_sat']??0), (int)($r['van_chuyen']??0),
                (int)($r['boc_xep_xe_nang']??0), (int)($r['handling']??0),
                (int)($r['xe_om']??0), (int)($r['xe_bus']??0),
                (int)($r['chi_ngoai']??0),
                $r['ly_do_chi_ngoai']??'', $r['ghi_chu']??'',
                (int)($r['ung_tien']??0),
                $id
            ];
        } else {
            // Insert mới
            $sql = "INSERT INTO entries
                (entry_date, customer_id, house_bl, cong_ty, so_to_khai,
                 thue, le_phi_hai_quan, phi_thc, phi_lenh, mo_tk,
                 kiem, giam_sat, van_chuyen, boc_xep_xe_nang,
                 handling, xe_om, xe_bus, chi_ngoai,
                 ly_do_chi_ngoai, ghi_chu, ung_tien, created_by)
                VALUES (?,?,?,?,?, ?,?,?,?,?, ?,?,?,?,
                        ?,?,?,?, ?,?,?,?)";
            $params = [
                $r['entry_date'], $r['customer_id'], $r['house_bl']??'',
                $r['cong_ty']??'', $r['so_to_khai']??'',
                (int)($r['thue']??0), (int)($r['le_phi_hai_quan']??0),
                (int)($r['phi_thc']??0), (int)($r['phi_lenh']??0),
                (int)($r['mo_tk']??0), (int)($r['kiem']??0),
                (int)($r['giam_sat']??0), (int)($r['van_chuyen']??0),
                (int)($r['boc_xep_xe_nang']??0), (int)($r['handling']??0),
                (int)($r['xe_om']??0), (int)($r['xe_bus']??0),
                (int)($r['chi_ngoai']??0),
                $r['ly_do_chi_ngoai']??'', $r['ghi_chu']??'',
                (int)($r['ung_tien']??0),
                currentUserId()
            ];
        }
        $pdo->prepare($sql)->execute($params);
        $saved++;
    }
    echo json_encode(['success'=>true, 'saved'=>$saved]); exit;
}

echo json_encode(['success'=>false,'message'=>'Unknown action']);