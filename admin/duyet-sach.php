<?php
require_once("../both/auth_check.php");
require_once("../functions.php");
requireRole(ROLE_ADMIN);  // chỉ quản trị viên mới vào được
require_once("../controllers/CtrlDuyetSachVaQuanLyDanhMuc.php");

/** Lớp biên UIDuyetSach (theo biểu đồ lớp biên trong báo cáo): chỉ lo nhận thao tác và hiển thị.
 *  Việc duyệt sách thật sự do controller (CtrlDuyetSachVaQuanLyDanhMuc) làm. */
class UIDuyetSach
{
    public $controller;

    private $conn;                // kết nối CSDL, layout/header.php cần dùng
    private $cacTab = ['cho duyet' => 'Chờ duyệt', 'da duyet' => 'Đã duyệt', 'bi tu choi' => 'Bị từ chối'];
    private $tab = 'cho duyet';   // tab đang xem
    private $q = '';              // từ khóa tìm kiếm
    private $sachChon = null;     // cuốn sách đang xem chi tiết (null = chưa chọn)
    private $thongBao = null;     // [loại, nội dung] kết quả của lần thao tác trước

    public function __construct($conn)
    {
        $this->conn = $conn;
        $this->controller = new CtrlDuyetSachVaQuanLyDanhMuc($conn);
        if (empty($_SESSION['csrf_ds'])) {
            $_SESSION['csrf_ds'] = bin2hex(random_bytes(32));
        }
    }

    // Quản trị viên chọn "Duyệt sách" trên menu: xử lý thao tác (nếu có) rồi hiển thị trang
    public function chonDuyetSach()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->xuLyThaoTac();   // xong sẽ chuyển trang, không chạy tiếp
        }
        $this->thongBao = $_SESSION['ds_tb'] ?? null;
        unset($_SESSION['ds_tb']);

        $tab = $_GET['tab'] ?? '';
        $this->tab = isset($this->cacTab[$tab]) ? $tab : 'cho duyet';
        $this->q   = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';

        if (isset($_GET['sach'])) {
            $this->chonSach((int) $_GET['sach']);
        }

        $conn = $this->conn;   // header.php và sidebar.php dùng biến $conn này
        include("../layout/header.php");
        ?>
        <link rel="stylesheet" href="<?= BASE_URL ?>css/duyet-sach.css">
        <div class="layout admin-page">
            <?php include("../layout/sidebar.php"); ?>
            <main class="main">
                <div>
                    <h1 class="ds-title">Duyệt sách</h1>
                    <p class="ds-sub">Sách do nhân viên thêm vào chỉ hiện cho khách hàng sau khi được duyệt</p>
                </div>
                <?php if ($this->thongBao): ?>
                    <div class="ds-tb ds-tb-<?= e($this->thongBao[0]) ?>" role="status"><?= e($this->thongBao[1]) ?></div>
                <?php endif; ?>
                <?php if ($this->sachChon): $this->hienThiChiTietSach(); endif; ?>
                <?php $this->hienThiSachChoDuyet(); ?>
            </main>
        </div>
        <?php
        include("../layout/footer.php");
    }

    // Quản trị viên bấm vào một cuốn sách để xem chi tiết
    public function chonSach($maSach)
    {
        $this->sachChon = $this->controller->layChiTietSach($maSach);
        if (!$this->sachChon) {
            $this->thongBao = ['loi', 'Không tìm thấy cuốn sách này.'];
        }
    }

    // Hiển thị trang chi tiết của cuốn sách đã chọn (có nút Phê duyệt / Từ chối nếu sách còn chờ duyệt)
    public function hienThiChiTietSach()
    {
        $s = $this->sachChon;
        $quayLai = '?tab=' . urlencode($this->tab) . ($this->q !== '' ? '&q=' . urlencode($this->q) : '');
        ?>
        <section class="ds-panel ds-chitiet" id="chi-tiet">
            <div class="ds-ct-bia">
                <?php if (!empty($s->anhBia)): ?>
                    <img src="<?= BASE_URL . e($s->anhBia) ?>" alt="Bìa <?= e($s->tenSach) ?>"
                         onerror="this.outerHTML='<span class=ds-bia-trong>📖</span>'">
                <?php else: ?>
                    <span class="ds-bia-trong">📖</span>
                <?php endif; ?>
            </div>
            <div class="ds-ct-tt">
                <h2 class="ds-ct-ten"><?= e($s->tenSach) ?></h2>
                <dl class="ds-ct-luoi">
                    <dt>Tác giả</dt><dd><?= e($s->tacGia ?: '—') ?></dd>
                    <dt>Nhà xuất bản</dt><dd><?= e($s->nhaXuatBan ?: '—') ?><?= $s->namXuatBan ? ' (' . (int) $s->namXuatBan . ')' : '' ?></dd>
                    <dt>ISBN</dt><dd><?= e($s->isbn ?: '—') ?></dd>
                    <dt>Giá bán</dt><dd><?= e(dinhDangTien($s->gia)) ?></dd>
                    <dt>Danh mục</dt><dd><?= e($s->tenDanhMuc) ?></dd>
                    <dt>Ngày gửi</dt><dd><?= e(date('d/m/Y H:i', strtotime($s->ngayTao))) ?></dd>
                    <dt>Mô tả</dt><dd><?= e($s->moTa ?: '—') ?></dd>
                    <dt>Trạng thái</dt>
                    <dd>
                        <?php if ($s->trangThai === 'cho duyet'): ?><span class="ds-nhan cho">Chờ duyệt</span>
                        <?php elseif ($s->trangThai === 'da duyet'): ?><span class="ds-nhan">Đã duyệt</span>
                        <?php else: ?><span class="ds-nhan tu">Bị từ chối</span> <small class="ds-lydo-ct">Lý do: <?= e($s->lyDoTuChoi ?: '—') ?></small>
                        <?php endif; ?>
                    </dd>
                </dl>

                <?php if ($s->trangThai === 'cho duyet'): ?>
                    <div class="ds-hanhdong ds-hd-ngang">
                        <form method="post" class="ds-inline">
                            <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf_ds']) ?>">
                            <input type="hidden" name="hanh_dong" value="phe_duyet">
                            <input type="hidden" name="ma" value="<?= (int) $s->maSach ?>">
                            <button type="submit" class="ds-btn-nho">Phê duyệt</button>
                        </form>
                        <details class="ds-tuchoi">
                            <summary class="ds-btn-nho ds-do">Từ chối</summary>
                            <form method="post" class="ds-form-tuchoi">
                                <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf_ds']) ?>">
                                <input type="hidden" name="hanh_dong" value="tu_choi">
                                <input type="hidden" name="ma" value="<?= (int) $s->maSach ?>">
                                <label>Lý do từ chối *
                                    <input type="text" name="ly_do" minlength="5" maxlength="500" required>
                                </label>
                                <button type="submit" class="ds-btn-nho ds-do">Xác nhận từ chối</button>
                            </form>
                        </details>
                        <a class="ds-dong" href="<?= e($quayLai) ?>">Đóng</a>
                    </div>
                <?php else: ?>
                    <a class="ds-dong" href="<?= e($quayLai) ?>">Đóng</a>
                <?php endif; ?>
            </div>
        </section>
        <?php
    }

    // Hiển thị danh sách sách: tab, ô tìm kiếm và bảng (mặc định là tab "Chờ duyệt")
    public function hienThiSachChoDuyet()
    {
        // Số sách của từng tab, và danh sách của tab đang xem
        $dem = [];
        foreach ($this->cacTab as $khoa => $ten) {
            $dem[$khoa] = $khoa === 'cho duyet'
                ? count($this->controller->layDanhSachChoDuyet())
                : count($this->controller->layDanhSachTheoTrangThai($khoa));
        }
        $ds = $this->tab === 'cho duyet'
            ? $this->controller->layDanhSachChoDuyet()
            : $this->controller->layDanhSachTheoTrangThai($this->tab);
        if ($this->q !== '') {
            $q  = $this->q;
            $ds = array_values(array_filter($ds, function ($s) use ($q) {
                return mb_stripos($s->tenSach, $q) !== false || mb_stripos((string) $s->tacGia, $q) !== false
                    || mb_stripos((string) $s->isbn, $q) !== false;
            }));
        }
        ?>
        <nav class="ds-tabs" aria-label="Lọc theo trạng thái duyệt">
            <?php foreach ($this->cacTab as $khoa => $ten): ?>
                <a class="ds-tab<?= $khoa === $this->tab ? ' active' : '' ?>"
                   href="?tab=<?= urlencode($khoa) ?><?= $this->q !== '' ? '&q=' . urlencode($this->q) : '' ?>">
                    <?= e($ten) ?> <span class="ds-so"><?= $dem[$khoa] ?></span>
                </a>
            <?php endforeach; ?>
        </nav>

        <form class="ds-loc" method="get">
            <input type="hidden" name="tab" value="<?= e($this->tab) ?>">
            <input type="search" name="q" value="<?= e($this->q) ?>" placeholder="Tìm theo tên sách, tác giả, ISBN..." aria-label="Tìm sách">
            <button type="submit" class="ds-btn">Tìm</button>
            <?php if ($this->q !== ''): ?>
                <a class="ds-xoa-loc" href="?tab=<?= urlencode($this->tab) ?>">Xóa tìm kiếm</a>
            <?php endif; ?>
        </form>

        <section class="ds-panel">
            <p class="ds-dem">Có <b><?= count($ds) ?></b> sách trong mục "<?= e($this->cacTab[$this->tab]) ?>"</p>
            <?php if (!$ds): ?>
                <p class="ds-empty">Không có sách nào.</p>
            <?php else: ?>
                <div class="ds-cuon">
                    <table class="ds-table">
                        <thead>
                            <tr>
                                <th scope="col">Bìa</th>
                                <th scope="col">Sách</th>
                                <th scope="col">ISBN</th>
                                <th scope="col" class="r">Giá bán</th>
                                <th scope="col">Danh mục</th>
                                <th scope="col">Ngày gửi</th>
                                <th scope="col" class="r">Chi tiết</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($ds as $s): ?>
                                <tr>
                                    <td>
                                        <?php if (!empty($s->anhBia)): ?>
                                            <img class="ds-bia" src="<?= BASE_URL . e($s->anhBia) ?>" alt="Bìa <?= e($s->tenSach) ?>"
                                                 onerror="this.outerHTML='<span class=ds-bia-trong>📖</span>'">
                                        <?php else: ?>
                                            <span class="ds-bia-trong">📖</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <b><?= e($s->tenSach) ?></b>
                                        <small class="ds-phu">
                                            <?= e($s->tacGia ?: 'Chưa rõ tác giả') ?>
                                            <?php if ($s->nhaXuatBan): ?> · <?= e($s->nhaXuatBan) ?><?php endif; ?>
                                            <?php if ($s->namXuatBan): ?> (<?= (int) $s->namXuatBan ?>)<?php endif; ?>
                                        </small>
                                        <?php if ($this->tab === 'bi tu choi'): ?>
                                            <small class="ds-lydo-ct">Lý do: <?= e($s->lyDoTuChoi ?: '—') ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= e($s->isbn ?: '—') ?></td>
                                    <td class="r"><?= e(dinhDangTien($s->gia)) ?></td>
                                    <td><?= e($s->tenDanhMuc) ?></td>
                                    <td><?= e(date('d/m/Y', strtotime($s->ngayTao))) ?></td>
                                    <td class="r">
                                        <a class="ds-btn-nho" href="?tab=<?= urlencode($this->tab) ?><?= $this->q !== '' ? '&q=' . urlencode($this->q) : '' ?>&sach=<?= (int) $s->maSach ?>#chi-tiet">Xem</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
        <?php
    }

    // Quản trị viên bấm "Phê duyệt" ở trang chi tiết
    public function pheDuyet()
    {
        if ($this->controller->pheDuyetSach((int) ($_POST['ma'] ?? 0))) {
            return ['ok', 'Đã duyệt sách. Sách này đã hiện cho khách hàng.'];
        }
        return ['loi', $this->controller->loi];
    }

    // Quản trị viên nhập lý do rồi bấm "Từ chối"
    public function tuChoi($lyDo)
    {
        if ($this->controller->tuChoiSach((int) ($_POST['ma'] ?? 0), $lyDo)) {
            return ['ok', 'Đã từ chối sách.'];
        }
        return ['loi', $this->controller->loi];
    }

    // Nhận thao tác POST (Phê duyệt / Từ chối), kiểm tra mã CSRF, rồi chuyển về danh sách
    private function xuLyThaoTac()
    {
        $csrf = is_string($_POST['csrf'] ?? null) ? $_POST['csrf'] : '';
        $hanhDong = is_string($_POST['hanh_dong'] ?? null) ? $_POST['hanh_dong'] : '';
        if (!hash_equals($_SESSION['csrf_ds'], $csrf)) {
            $_SESSION['ds_tb'] = ['loi', 'Phiên làm việc đã hết hạn, vui lòng thử lại.'];
        } elseif ($hanhDong === 'phe_duyet') {
            $_SESSION['ds_tb'] = $this->pheDuyet();
        } elseif ($hanhDong === 'tu_choi') {
            $_SESSION['ds_tb'] = $this->tuChoi(is_string($_POST['ly_do'] ?? null) ? $_POST['ly_do'] : '');
        }
        header("Location: " . strtok($_SERVER['REQUEST_URI'], '?'));
        exit();
    }
}

$ui = new UIDuyetSach($conn);
$ui->chonDuyetSach();