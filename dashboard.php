<?php
require_once 'includes/db.php';
require_once 'includes/auth.php';
requireLogin();

$month = date('Y-m');

// Thống kê nhanh
if (isAdmin()) {
    $stats = $pdo->prepare("
        SELECT
          COUNT(*) as total,
          SUM(CASE WHEN status='draft' THEN 1 ELSE 0 END) as draft,
          SUM(CASE WHEN status='approved' THEN 1 ELSE 0 END) as approved,
          SUM(ung_tien) as total_ung
        FROM entries WHERE month_year=?
    ");
} else {
    $stats = $pdo->prepare("
        SELECT
          COUNT(*) as total,
          SUM(CASE WHEN status='draft' THEN 1 ELSE 0 END) as draft,
          SUM(CASE WHEN status='approved' THEN 1 ELSE 0 END) as approved,
          SUM(ung_tien) as total_ung
        FROM entries WHERE month_year=? AND created_by=?
    ");
}
$params = isAdmin() ? [$month] : [$month, currentUserId()];
$stats->execute($params);
$s = $stats->fetch();

include 'includes/header.php';
?>

<div class="row g-3 mb-4">
  <div class="col-md-3">
    <div class="card stat-card text-center p-3">
      <div style="font-size:2.5rem">📋</div>
      <div class="fs-2 fw-bold"><?= $s['total'] ?></div>
      <div class="text-muted">Tổng dòng tháng này</div>
    </div>
  </div>
  <div class="col-md-3">
    <div class="card stat-card text-center p-3" style="border-left:4px solid #f08">
      <div style="font-size:2.5rem">⏳</div>
      <div class="fs-2 fw-bold text-danger"><?= $s['draft'] ?></div>
      <div class="text-muted">Chờ duyệt</div>
    </div>
  </div>
  <div class="col-md-3">
    <div class="card stat-card text-center p-3" style="border-left:4px solid #0d6">
      <div style="font-size:2.5rem">✅</div>
      <div class="fs-2 fw-bold text-success"><?= $s['approved'] ?></div>
      <div class="text-muted">Đã duyệt</div>
    </div>
  </div>
  <div class="col-md-3">
    <div class="card stat-card text-center p-3" style="border-left:4px solid #fa0">
      <div style="font-size:2.5rem">💰</div>
      <div class="fs-4 fw-bold text-warning"><?= number_format($s['total_ung']??0,0,',','.') ?></div>
      <div class="text-muted">Tổng ứng tiền (VNĐ)</div>
    </div>
  </div>
</div>

<div class="row g-3">
  <div class="col-md-4">
    <div class="card p-3">
      <h6 class="fw-bold">⚡ Thao tác nhanh</h6>
      <div class="d-grid gap-2 mt-2">
        <a href="/ungtien/nhap.php" class="btn btn-primary">
          <i class="bi bi-plus-circle"></i> Nhập Chi Phí Hôm Nay
        </a>
        <a href="/ungtien/bangke.php" class="btn btn-outline-info">
          <i class="bi bi-file-earmark-text"></i> Tạo Bảng Kê Tuần
        </a>
        <?php if(isAdmin()): ?>
        <a href="/ungtien/duyet.php" class="btn btn-outline-success">
          <i class="bi bi-check2-circle"></i> Duyệt Chi Phí
        </a>
        <?php endif; ?>
      </div>
    </div>
  </div>
  <div class="col-md-8">
    <div class="card p-3">
      <h6 class="fw-bold">📅 Dòng gần nhất (5 dòng)</h6>
      <?php
      $recent = $pdo->prepare("
          SELECT e.*, c.short_name as khach_ten
          FROM entries e JOIN customers c ON c.id=e.customer_id
          WHERE " . (isAdmin() ? "1=1" : "e.created_by=?") . "
          ORDER BY e.created_at DESC LIMIT 5
      ");
      $recent->execute(isAdmin() ? [] : [currentUserId()]);
      $rows = $recent->fetchAll();
      ?>
      <table class="table table-sm mt-2">
        <thead><tr>
          <th>Ngày</th><th>Khách</th><th>House B/L</th>
          <th class="text-end">Ứng Tiền</th><th>Trạng thái</th>
        </tr></thead>
        <tbody>
        <?php foreach($rows as $r): ?>
        <tr class="<?= $r['status']==='approved'?'row-approved':'row-draft' ?>">
          <td><?= date('d/m',strtotime($r['entry_date'])) ?></td>
          <td><?= htmlspecialchars($r['khach_ten']) ?></td>
          <td><?= htmlspecialchars($r['house_bl']) ?></td>
          <td class="text-end"><?= $r['ung_tien']>0?number_format($r['ung_tien'],0,',','.'):'' ?></td>
          <td><?= $r['status']==='approved'
              ? '<span class="badge bg-success">✅ Duyệt</span>'
              : '<span class="badge bg-warning text-dark">⏳ Chờ</span>' ?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</div></body></html>