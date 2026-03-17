<?php
require_once 'includes/db.php';
require_once 'includes/auth.php';
requireAdmin();

// Xử lý duyệt POST
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['action'])) {
    $ids = array_map('intval', $_POST['ids'] ?? []);
    if ($ids) {
        if ($_POST['action']==='approve') {
            $in = implode(',', $ids);
            $pdo->prepare("UPDATE entries SET status='approved', approved_by=?, approved_at=NOW()
                           WHERE id IN ($in) AND status='draft'")
                ->execute([currentUserId()]);
            $msg = ['type'=>'success','text'=>'✅ Đã duyệt '.count($ids).' dòng'];
        } elseif ($_POST['action']==='unapprove') {
            $in = implode(',', $ids);
            $pdo->prepare("UPDATE entries SET status='draft', approved_by=NULL, approved_at=NULL
                           WHERE id IN ($in)")
                ->execute([]);
            $msg = ['type'=>'warning','text'=>'↩️ Đã huỷ duyệt '.count($ids).' dòng'];
        }
    }
}

$selMonth = $_GET['month'] ?? date('Y-m');
$stmt = $pdo->prepare("
    SELECT e.*, c.short_name as khach_ten, u.full_name as staff_name
    FROM entries e
    JOIN customers c ON c.id=e.customer_id
    JOIN users u ON u.id=e.created_by
    WHERE e.month_year=?
    ORDER BY e.entry_date, e.id
");
$stmt->execute([$selMonth]);
$entries = $stmt->fetchAll();

include 'includes/header.php';
?>

<div class="d-flex align-items-center gap-3 mb-3">
  <h5 class="mb-0 fw-bold"><i class="bi bi-check2-circle"></i> Duyệt Chi Phí</h5>
  <form method="GET" class="d-flex gap-2 ms-auto">
    <input type="month" name="month" value="<?= $selMonth ?>"
           class="form-control form-control-sm" style="width:150px" onchange="this.form.submit()">
  </form>
</div>

<?php if(isset($msg)): ?>
<div class="alert alert-<?= $msg['type'] ?> alert-dismissible">
  <?= $msg['text'] ?> <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<form method="POST">
<div class="d-flex gap-2 mb-2">
  <button type="submit" name="action" value="approve"
          class="btn btn-success btn-sm" onclick="return confirm('Duyệt các dòng đã chọn?')">
    <i class="bi bi-check-lg"></i> Duyệt đã chọn
  </button>
  <button type="submit" name="action" value="unapprove"
          class="btn btn-warning btn-sm" onclick="return confirm('Huỷ duyệt?')">
    <i class="bi bi-arrow-counterclockwise"></i> Huỷ duyệt
  </button>
  <button type="button" class="btn btn-outline-secondary btn-sm" onclick="selectAll(true)">Chọn tất cả</button>
  <button type="button" class="btn btn-outline-secondary btn-sm" onclick="selectAll(false)">Bỏ chọn</button>
</div>

<div class="table-responsive" style="max-height:75vh;overflow:auto">
<table class="table table-bordered table-sm align-middle" style="min-width:2200px;font-size:12px">
<thead class="table-dark sticky-top">
  <tr>
    <th><input type="checkbox" id="chkAll" onchange="selectAll(this.checked)"></th>
    <th>Ngày</th><th>Khách</th><th>House B/L</th><th>Công Ty</th><th>Số Tờ Khai</th>
    <th class="text-end">THUẾ</th><th class="text-end">LỆ PHÍ HQ</th>
    <th class="text-end">Phí THC</th><th class="text-end">PHÍ LỆNH</th>
    <th class="text-end">MỞ TK</th><th class="text-end">KIỂM</th>
    <th class="text-end">Giám Sát</th><th class="text-end">Vận Chuyển</th>
    <th class="text-end">Bốc Xếp/XN</th><th class="text-end">Handling</th>
    <th class="text-end">Xe ôm</th><th class="text-end">Xe bus</th>
    <th class="text-end">CHI NGOÀI</th>
    <th>Lý Do</th><th>Ghi Chú</th>
    <th class="text-end text-warning">ỨNG TIỀN</th>
    <th>Staff</th><th>Trạng thái</th>
  </tr>
</thead>
<tbody>
<?php foreach($entries as $e):
  $approved = $e['status']==='approved';
  $rowCls = $approved ? 'row-approved' : 'row-draft';
  $numF = ['thue','le_phi_hai_quan','phi_thc','phi_lenh','mo_tk','kiem',
           'giam_sat','van_chuyen','boc_xep_xe_nang','handling',
           'xe_om','xe_bus','chi_ngoai'];
?>
<tr class="<?= $rowCls ?>">
  <td><input type="checkbox" name="ids[]" value="<?= $e['id'] ?>"></td>
  <td><?= date('d/m/Y', strtotime($e['entry_date'])) ?></td>
  <td><strong><?= htmlspecialchars($e['khach_ten']) ?></strong></td>
  <td><?= htmlspecialchars($e['house_bl']) ?></td>
  <td><?= htmlspecialchars($e['cong_ty']) ?></td>
  <td><?= htmlspecialchars($e['so_to_khai']) ?></td>
  <?php foreach($numF as $f): ?>
  <td class="text-end"><?= $e[$f]>0 ? number_format($e[$f],0,',','.') : '' ?></td>
  <?php endforeach; ?>
  <td><?= htmlspecialchars($e['ly_do_chi_ngoai']) ?></td>
  <td><?= htmlspecialchars($e['ghi_chu']) ?></td>
  <td class="text-end fw-bold text-success"><?= $e['ung_tien']>0 ? number_format($e['ung_tien'],0,',','.') : '' ?></td>
  <td><?= htmlspecialchars($e['staff_name']) ?></td>
  <td class="text-center">
    <?php if($approved): ?>
      <span class="badge bg-success">✅ Đã duyệt</span>
    <?php else: ?>
      <span class="badge bg-warning text-dark">⏳ Chờ duyệt</span>
    <?php endif; ?>
  </td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>
</form>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function selectAll(v) {
  document.querySelectorAll('input[name="ids[]"]').forEach(c=>c.checked=v);
}
</script>
</div></body></html>