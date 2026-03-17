<?php
require_once 'includes/db.php';
require_once 'includes/auth.php';
requireLogin();

// Lấy tháng đang chọn
$selMonth = $_GET['month'] ?? date('Y-m');
$selDate  = $_GET['date']  ?? date('Y-m-d');

// Lấy danh sách khách hàng
$customers = $pdo->query("SELECT id, short_name, full_name FROM customers WHERE is_active=1 ORDER BY short_name")->fetchAll();

// Lấy entries của tháng (chỉ của staff hiện tại, trừ admin thấy hết)
$sql = "SELECT e.*, c.short_name as khach_ten
        FROM entries e
        JOIN customers c ON c.id = e.customer_id
        WHERE e.month_year = ?";
$params = [$selMonth];
if (!isAdmin()) {
    $sql .= " AND e.created_by = ?";
    $params[] = currentUserId();
}
$sql .= " ORDER BY e.entry_date, e.id";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$entries = $stmt->fetchAll();

include 'includes/header.php';
?>

<!-- TOOLBAR -->
<div class="d-flex align-items-center gap-3 mb-3 flex-wrap">
  <h5 class="mb-0 fw-bold"><i class="bi bi-table"></i> Nhập Chi Phí</h5>

  <form method="GET" class="d-flex gap-2 align-items-center ms-auto flex-wrap">
    <label class="fw-semibold">Tháng:</label>
    <input type="month" name="month" value="<?= $selMonth ?>"
           class="form-control form-control-sm" style="width:150px" onchange="this.form.submit()">
    <label class="fw-semibold">Ngày nhập:</label>
    <input type="date" name="date" value="<?= $selDate ?>"
           class="form-control form-control-sm" style="width:150px">
    <button type="submit" class="btn btn-outline-primary btn-sm">
      <i class="bi bi-calendar"></i> Chọn
    </button>
  </form>

  <button class="btn btn-success btn-sm" onclick="addRow()">
    <i class="bi bi-plus-lg"></i> Thêm dòng
  </button>
  <button class="btn btn-primary btn-sm" onclick="saveAll()">
    <i class="bi bi-save"></i> Lưu tất cả
  </button>
  <button class="btn btn-outline-secondary btn-sm" onclick="pasteFromExcel()">
    <i class="bi bi-clipboard"></i> Dán từ Excel
  </button>
</div>

<!-- BẢNG NHẬP -->
<div class="table-responsive" style="max-height:70vh; overflow:auto;">
<table class="table table-bordered table-sm align-middle" id="entryTable" style="min-width:2400px; font-size:13px;">
<thead class="table-dark sticky-top">
  <tr>
    <th style="width:40px">#</th>
    <th style="width:110px">NGÀY <span class="text-warning">*</span></th>
    <th style="width:90px">KHÁCH <span class="text-warning">*</span></th>
    <th style="width:120px">House B/L</th>
    <th style="width:130px">Công Ty</th>
    <th style="width:130px">Số Tờ Khai</th>
    <th style="width:100px" class="text-end">THUẾ</th>
    <th style="width:110px" class="text-end">LỆ PHÍ HQ</th>
    <th style="width:90px" class="text-end">Phí THC</th>
    <th style="width:90px" class="text-end">PHÍ LỆNH</th>
    <th style="width:80px" class="text-end">MỞ TK</th>
    <th style="width:80px" class="text-end">KIỂM</th>
    <th style="width:90px" class="text-end">Giám Sát</th>
    <th style="width:100px" class="text-end">Vận Chuyển</th>
    <th style="width:110px" class="text-end">Bốc Xếp/XN</th>
    <th style="width:90px" class="text-end">Handling</th>
    <th style="width:80px" class="text-end">Xe ôm</th>
    <th style="width:80px" class="text-end">Xe bus</th>
    <th style="width:100px" class="text-end">CHI NGOÀI</th>
    <th style="width:180px">Lý Do Chi Ngoài</th>
    <th style="width:180px">GHI CHÚ</th>
    <th style="width:110px" class="text-end text-warning">ỨNG TIỀN</th>
    <th style="width:80px">Thao tác</th>
  </tr>
</thead>
<tbody id="tbody">
<?php foreach($entries as $i => $e):
  $locked = ($e['status'] === 'approved');
  $rowClass = $locked ? 'row-approved' : 'row-draft';
?>
<tr class="<?= $rowClass ?>" data-id="<?= $e['id'] ?>" data-status="<?= $e['status'] ?>">
  <td class="text-center text-muted small"><?= $i+1 ?></td>
  <td><input type="date" class="form-control form-control-sm"
       name="entry_date" value="<?= $e['entry_date'] ?>" <?= $locked&&!isAdmin()?'disabled':'' ?>></td>
  <td>
    <select class="form-select form-select-sm" name="customer_id" <?= $locked&&!isAdmin()?'disabled':'' ?>>
      <?php foreach($customers as $c): ?>
        <option value="<?= $c['id'] ?>" <?= $c['id']==$e['customer_id']?'selected':'' ?>>
          <?= htmlspecialchars($c['short_name']) ?>
        </option>
      <?php endforeach; ?>
    </select>
  </td>
  <?php
  $textFields = ['house_bl','cong_ty','so_to_khai'];
  foreach($textFields as $f): ?>
  <td><input type="text" class="form-control form-control-sm"
       name="<?= $f ?>" value="<?= htmlspecialchars($e[$f]??'') ?>"
       <?= $locked&&!isAdmin()?'disabled':'' ?>></td>
  <?php endforeach; ?>
  <?php
  $numFields = ['thue','le_phi_hai_quan','phi_thc','phi_lenh','mo_tk',
                'kiem','giam_sat','van_chuyen','boc_xep_xe_nang',
                'handling','xe_om','xe_bus','chi_ngoai'];
  foreach($numFields as $f): ?>
  <td><input type="text" class="form-control form-control-sm text-end num-input"
       name="<?= $f ?>" value="<?= $e[$f]>0 ? number_format($e[$f],0,',','.') : '' ?>"
       <?= $locked&&!isAdmin()?'disabled':'' ?>
       oninput="formatNum(this)" onblur="formatNum(this)"></td>
  <?php endforeach; ?>
  <td><input type="text" class="form-control form-control-sm"
       name="ly_do_chi_ngoai" value="<?= htmlspecialchars($e['ly_do_chi_ngoai']??'') ?>"
       <?= $locked&&!isAdmin()?'disabled':'' ?>></td>
  <td><input type="text" class="form-control form-control-sm"
       name="ghi_chu" value="<?= htmlspecialchars($e['ghi_chu']??'') ?>"
       <?= $locked&&!isAdmin()?'disabled':'' ?>></td>
  <td><input type="text" class="form-control form-control-sm text-end num-input fw-bold"
       name="ung_tien" value="<?= $e['ung_tien']>0 ? number_format($e['ung_tien'],0,',','.') : '' ?>"
       <?= $locked&&!isAdmin()?'disabled':'' ?>
       oninput="formatNum(this)" onblur="formatNum(this)"></td>
  <td class="text-center">
    <?php if(!$locked || isAdmin()): ?>
    <button class="btn btn-danger btn-sm py-0" onclick="deleteRow(this, <?= $e['id'] ?>)">
      <i class="bi bi-trash"></i>
    </button>
    <?php else: ?>
    <span class="badge bg-success"><i class="bi bi-check-lg"></i> Duyệt</span>
    <?php endif; ?>
  </td>
</tr>
<?php endforeach; ?>
</tbody>
<tfoot>
  <tr class="table-secondary fw-bold">
    <td colspan="6" class="text-end">TỔNG:</td>
    <td id="tot_thue" class="text-end"></td>
    <td id="tot_le_phi_hai_quan" class="text-end"></td>
    <td id="tot_phi_thc" class="text-end"></td>
    <td id="tot_phi_lenh" class="text-end"></td>
    <td id="tot_mo_tk" class="text-end"></td>
    <td id="tot_kiem" class="text-end"></td>
    <td id="tot_giam_sat" class="text-end"></td>
    <td id="tot_van_chuyen" class="text-end"></td>
    <td id="tot_boc_xep_xe_nang" class="text-end"></td>
    <td id="tot_handling" class="text-end"></td>
    <td id="tot_xe_om" class="text-end"></td>
    <td id="tot_xe_bus" class="text-end"></td>
    <td id="tot_chi_ngoai" class="text-end"></td>
    <td colspan="2"></td>
    <td id="tot_ung_tien" class="text-end text-warning"></td>
    <td></td>
  </tr>
</tfoot>
</table>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// ---- Danh sách options khách hàng ----
const customers = <?= json_encode(array_column($customers, null, 'id'), JSON_UNESCAPED_UNICODE) ?>;
const customerArr = <?= json_encode($customers, JSON_UNESCAPED_UNICODE) ?>;
const defaultDate = "<?= $selDate ?>";
const currentUserId = <?= currentUserId() ?>;
const isAdmin = <?= isAdmin()?'true':'false' ?>;

const numFieldNames = ['thue','le_phi_hai_quan','phi_thc','phi_lenh','mo_tk',
                       'kiem','giam_sat','van_chuyen','boc_xep_xe_nang',
                       'handling','xe_om','xe_bus','chi_ngoai','ung_tien'];

// ---- Format số tiền ----
function formatNum(input) {
  let raw = input.value.replace(/[^\d]/g, '');
  input.value = raw ? parseInt(raw).toLocaleString('vi-VN') : '';
  calcTotals();
}

function parseNum(str) {
  return parseInt((str||'').replace(/[^\d]/g,'')) || 0;
}

// ---- Tính tổng footer ----
function calcTotals() {
  numFieldNames.forEach(f => {
    let total = 0;
    document.querySelectorAll(`#tbody input[name="${f}"]`).forEach(inp => {
      total += parseNum(inp.value);
    });
    const el = document.getElementById('tot_' + f);
    if (el) el.textContent = total > 0 ? total.toLocaleString('vi-VN') : '';
  });
}

// ---- Tạo dòng mới ----
function buildCustomerOptions(selectedId) {
  return customerArr.map(c =>
    `<option value="${c.id}" ${c.id==selectedId?'selected':''}>${c.short_name}</option>`
  ).join('');
}

function addRow(data={}) {
  const tbody = document.getElementById('tbody');
  const rowNum = tbody.rows.length + 1;
  const tr = document.createElement('tr');
  tr.className = 'row-draft';
  tr.dataset.id = 'new';
  tr.dataset.status = 'draft';

  tr.innerHTML = `
    <td class="text-center text-muted small">${rowNum}</td>
    <td><input type="date" class="form-control form-control-sm" name="entry_date"
         value="${data.entry_date||defaultDate}"></td>
    <td><select class="form-select form-select-sm" name="customer_id">
         ${buildCustomerOptions(data.customer_id||'')}
        </select></td>
    <td><input type="text" class="form-control form-control-sm" name="house_bl"
         value="${data.house_bl||''}"></td>
    <td><input type="text" class="form-control form-control-sm" name="cong_ty"
         value="${data.cong_ty||''}"></td>
    <td><input type="text" class="form-control form-control-sm" name="so_to_khai"
         value="${data.so_to_khai||''}"></td>
    ${numFieldNames.filter(f=>f!=='ung_tien').map(f=>`
    <td><input type="text" class="form-control form-control-sm text-end num-input"
         name="${f}" value="${data[f]||''}"
         oninput="formatNum(this)" onblur="formatNum(this)"></td>`).join('')}
    <td><input type="text" class="form-control form-control-sm" name="ly_do_chi_ngoai"
         value="${data.ly_do_chi_ngoai||''}"></td>
    <td><input type="text" class="form-control form-control-sm" name="ghi_chu"
         value="${data.ghi_chu||''}"></td>
    <td><input type="text" class="form-control form-control-sm text-end num-input fw-bold"
         name="ung_tien" value="${data.ung_tien||''}"
         oninput="formatNum(this)" onblur="formatNum(this)"></td>
    <td class="text-center">
      <button class="btn btn-danger btn-sm py-0" onclick="deleteRow(this, 0)">
        <i class="bi bi-trash"></i>
      </button>
    </td>`;
  tbody.appendChild(tr);
}

// ---- Xoá dòng ----
function deleteRow(btn, id) {
  if (!confirm('Xoá dòng này?')) return;
  const tr = btn.closest('tr');
  if (id > 0) {
    fetch('/ungtien/api/save_entries.php', {
      method:'POST',
      headers:{'Content-Type':'application/json'},
      body: JSON.stringify({action:'delete', id})
    }).then(r=>r.json()).then(d=>{
      if(d.success) tr.remove();
      else alert(d.message||'Lỗi xoá');
    });
  } else {
    tr.remove();
  }
  calcTotals();
}

// ---- Lưu tất cả ----
async function saveAll() {
  const rows = [];
  document.querySelectorAll('#tbody tr').forEach(tr => {
    if (tr.dataset.status === 'approved' && !isAdmin) return;
    const get = n => tr.querySelector(`[name="${n}"]`)?.value || '';
    rows.push({
      id:              tr.dataset.id === 'new' ? 0 : parseInt(tr.dataset.id),
      entry_date:      get('entry_date'),
      customer_id:     get('customer_id'),
      house_bl:        get('house_bl'),
      cong_ty:         get('cong_ty'),
      so_to_khai:      get('so_to_khai'),
      thue:            parseNum(get('thue')),
      le_phi_hai_quan: parseNum(get('le_phi_hai_quan')),
      phi_thc:         parseNum(get('phi_thc')),
      phi_lenh:        parseNum(get('phi_lenh')),
      mo_tk:           parseNum(get('mo_tk')),
      kiem:            parseNum(get('kiem')),
      giam_sat:        parseNum(get('giam_sat')),
      van_chuyen:      parseNum(get('van_chuyen')),
      boc_xep_xe_nang: parseNum(get('boc_xep_xe_nang')),
      handling:        parseNum(get('handling')),
      xe_om:           parseNum(get('xe_om')),
      xe_bus:          parseNum(get('xe_bus')),
      chi_ngoai:       parseNum(get('chi_ngoai')),
      ly_do_chi_ngoai: get('ly_do_chi_ngoai'),
      ghi_chu:         get('ghi_chu'),
      ung_tien:        parseNum(get('ung_tien')),
    });
  });

  const res = await fetch('/ungtien/api/save_entries.php', {
    method:'POST',
    headers:{'Content-Type':'application/json'},
    body: JSON.stringify({action:'saveAll', rows})
  });
  const d = await res.json();
  if (d.success) {
    showToast('✅ Đã lưu ' + d.saved + ' dòng!', 'success');
    setTimeout(()=>location.reload(), 800);
  } else {
    showToast('❌ Lỗi: ' + (d.message||''), 'danger');
  }
}

// ---- Paste từ Excel ----
function pasteFromExcel() {
  const txt = prompt('Paste dữ liệu từ Excel vào đây (Ctrl+A trong Excel → Ctrl+C → paste vào):');
  if (!txt) return;
  const lines = txt.trim().split('\n');
  const colMap = ['entry_date','customer_id','house_bl','cong_ty','so_to_khai',
                  'thue','le_phi_hai_quan','phi_thc','phi_lenh','mo_tk','kiem',
                  'giam_sat','van_chuyen','boc_xep_xe_nang','handling',
                  'xe_om','xe_bus','chi_ngoai','ly_do_chi_ngoai','ghi_chu','ung_tien'];
  lines.forEach(line => {
    const cols = line.split('\t');
    const data = {};
    colMap.forEach((f,i) => data[f] = (cols[i]||'').trim());
    // Map customer short_name -> id
    const found = customerArr.find(c => c.short_name.toLowerCase() === (data.customer_id||'').toLowerCase());
    if (found) data.customer_id = found.id;
    addRow(data);
  });
}

// ---- Toast thông báo ----
function showToast(msg, type='success') {
  const t = document.createElement('div');
  t.className = `alert alert-${type} position-fixed bottom-0 end-0 m-3 shadow`;
  t.style.zIndex = 9999;
  t.innerHTML = msg;
  document.body.appendChild(t);
  setTimeout(()=>t.remove(), 3000);
}

// Tính tổng lúc load
calcTotals();
</script>
</div>
</body>
</html>