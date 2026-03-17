<?php
require_once 'includes/db.php';
require_once 'includes/auth.php';
requireLogin();

// Tính tuần hiện tại (Mon-Sun)
$today     = new DateTime();
$weekStart = clone $today;
$weekStart->modify('monday this week');
$weekEnd   = clone $weekStart;
$weekEnd->modify('+6 days');

$ws = $_GET['week_start'] ?? $weekStart->format('Y-m-d');
$we = $_GET['week_end']   ?? $weekEnd->format('Y-m-d');

// Lấy dữ liệu
$sql = "SELECT e.*, c.short_name as khach_ten, c.full_name as khach_full
        FROM entries e JOIN customers c ON c.id=e.customer_id
        WHERE e.entry_date BETWEEN ? AND ?";
$params = [$ws, $we];
if (!isAdmin()) {
    $sql .= " AND e.created_by=?";
    $params[] = currentUserId();
}
$sql .= " ORDER BY e.entry_date, c.short_name, e.id";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$entries = $stmt->fetchAll();

$numFields = ['thue','le_phi_hai_quan','phi_thc','phi_lenh','mo_tk','kiem',
              'giam_sat','van_chuyen','boc_xep_xe_nang','handling',
              'xe_om','xe_bus','chi_ngoai','ung_tien'];
$colLabels = ['THUẾ','LỆ PHÍ HQ','Phí THC','PHÍ LỆNH','MỞ TK','KIỂM',
              'Giám Sát','Vận Chuyển','Bốc Xếp/XN','Handling',
              'Xe ôm','Xe bus','CHI NGOÀI','ỨNG TIỀN'];

// Tổng theo cột
$totals = array_fill_keys($numFields, 0);
foreach ($entries as $e) {
    foreach ($numFields as $f) $totals[$f] += $e[$f];
}

// Tổng theo khách hàng
$byCustomer = [];
foreach ($entries as $e) {
    $k = $e['khach_ten'];
    if (!isset($byCustomer[$k])) $byCustomer[$k] = array_fill_keys($numFields, 0);
    foreach ($numFields as $f) $byCustomer[$k][$f] += $e[$f];
}

include 'includes/header.php';
?>

<div class="bangke-header d-flex justify-content-between align-items-center flex-wrap gap-3">
  <div>
    <h4 class="mb-1">📄 Bảng Kê Tuần</h4>
    <p class="mb-0 opacity-75">
      Từ <?= date('d/m/Y',strtotime($ws)) ?> đến <?= date('d/m/Y',strtotime($we)) ?>
    </p>
  </div>
  <form method="GET" class="d-flex gap-2 align-items-center flex-wrap">
    <div>
      <label class="text-white small">Từ ngày:</label>
      <input type="date" name="week_start" value="<?= $ws ?>"
             class="form-control form-control-sm" style="width:140px">
    </div>
    <div>
      <label class="text-white small">Đến ngày:</label>
      <input type="date" name="week_end" value="<?= $we ?>"
             class="form-control form-control-sm" style="width:140px">
    </div>
    <button type="submit" class="btn btn-light btn-sm mt-3">
      <i class="bi bi-search"></i> Xem
    </button>
  </form>
  <div class="d-flex gap-2 mt-2">
    <button class="btn btn-light btn-sm" onclick="window.print()">
      <i class="bi bi-printer"></i> In
    </button>
    <button class="btn btn-success btn-sm" onclick="exportCSV()">
      <i class="bi bi-file-earmark-excel"></i> Xuất Excel
    </button>
  </div>
</div>

<!-- Tổng hợp theo khách -->
<div class="card mb-3">
  <div class="card-header fw-bold">📊 Tổng hợp theo khách hàng</div>
  <div class="table-responsive">
  <table class="table table-bordered table-sm mb-0">
    <thead class="table-primary">
      <tr>
        <th>Khách</th>
        <?php foreach($colLabels as $l): ?><th class="text-end"><?= $l ?></th><?php endforeach; ?>
      </tr>
    </thead>
    <tbody>
    <?php foreach($byCustomer as $khach => $vals): ?>
    <tr>
      <td class="fw-semibold"><?= htmlspecialchars($khach) ?></td>
      <?php foreach($numFields as $f): ?>
      <td class="text-end <?= $f==='ung_tien'?'text-success fw-bold':'' ?>">
        <?= $vals[$f]>0 ? number_format($vals[$f],0,',','.') : '' ?>
      </td>
      <?php endforeach; ?>
    </tr>
    <?php endforeach; ?>
    </tbody>
    <tfoot class="table-warning fw-bold">
      <tr>
        <td>TỔNG CỘNG</td>
        <?php foreach($numFields as $f): ?>
        <td class="text-end"><?= $totals[$f]>0 ? number_format($totals[$f],0,',','.') : '' ?></td>
        <?php endforeach; ?>
      </tr>
    </tfoot>
  </table>
  </div>
</div>

<!-- Chi tiết từng dòng -->
<div class="card">
  <div class="card-header fw-bold">
    📋 Chi tiết (<?= count($entries) ?> dòng)
  </div>
  <div class="table-responsive" style="max-height:500px;overflow:auto">
  <table class="table table-bordered table-sm mb-0" id="detailTable" style="min-width:2000px;font-size:12px">
    <thead class="table-dark sticky-top">
      <tr>
        <th>Ngày</th><th>Khách</th><th>House B/L</th><th>Công Ty</th><th>Số Tờ Khai</th>
        <?php foreach($colLabels as $l): ?><th class="text-end"><?= $l ?></th><?php endforeach; ?>
        <th>Lý Do</th><th>Ghi Chú</th><th>Trạng Thái</th>
      </tr>
    </thead>
    <tbody>
    <?php foreach($entries as $e): ?>
    <tr class="<?= $e['status']==='approved'?'row-approved':'row-draft' ?>">
      <td><?= date('d/m/Y',strtotime($e['entry_date'])) ?></td>
      <td><?= htmlspecialchars($e['khach_ten']) ?></td>
      <td><?= htmlspecialchars($e['house_bl']) ?></td>
      <td><?= htmlspecialchars($e['cong_ty']) ?></td>
      <td><?= htmlspecialchars($e['so_to_khai']) ?></td>
      <?php foreach($numFields as $f): ?>
      <td class="text-end <?= $f==='ung_tien'?'fw-bold text-success':'' ?>">
        <?= $e[$f]>0 ? number_format($e[$f],0,',','.') : '' ?>
      </td>
      <?php endforeach; ?>
      <td><?= htmlspecialchars($e['ly_do_chi_ngoai']) ?></td>
      <td><?= htmlspecialchars($e['ghi_chu']) ?></td>
      <td><?= $e['status']==='approved'
          ? '<span class="badge bg-success">✅ Duyệt</span>'
          : '<span class="badge bg-warning text-dark">⏳ Chờ</span>' ?></td>
    </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function exportCSV() {
  const rows = [['Ngày','Khách','House B/L','Công Ty','Số Tờ Khai',
    'THUẾ','LỆ PHÍ HQ','Phí THC','PHÍ LỆNH','MỞ TK','KIỂM',
    'Giám Sát','Vận Chuyển','Bốc Xếp/XN','Handling',
    'Xe ôm','Xe bus','CHI NGOÀI','ỨNG TIỀN','Lý Do','Ghi Chú','Trạng Thái']];
  document.querySelectorAll('#detailTable tbody tr').forEach(tr => {
    const cells = [...tr.querySelectorAll('td')].map(td => `"${td.textContent.trim()}"`);
    rows.push(cells);
  });
  const csv = '\uFEFF' + rows.map(r=>r.join(',')).join('\n');
  const a = document.createElement('a');
  a.href = 'data:text/csv;charset=utf-8,' + encodeURIComponent(csv);
  a.download = `bangke_tuan_<?= $ws ?>_<?= $we ?>.csv`;
  a.click();
}
</script>
</div></body></html>