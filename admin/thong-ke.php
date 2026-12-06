<?php
require_once("../both/auth_check.php");
require_once("../functions.php");
requireRole(ROLE_ADMIN);          // chỉ quản trị viên mới vào được
require_once("../controllers/CtrlThongKe.php");

/** Lớp biên UIXemThongKe (theo báo cáo): trang thống kê, chỉ nhận thao tác và hiển thị.
 *  Số liệu do controller (CtrlThongKe) lấy. */
class UIXemThongKe
{
    public $controller;

    private $conn;
    private $tuNgay, $denNgay;     // khoảng ngày đang xem
    private $loi = '';             // thông báo khi khoảng ngày không hợp lệ
    private $duLieu = [];          // số liệu thống kê do controller trả về
    private $nguongDo = 5;         // sách còn từ số này trở xuống thì tô đỏ

    public function __construct($conn)
    {
        $this->conn = $conn;
        $this->controller = new CtrlThongKe($conn);
        $this->tuNgay  = date('Y-m-01');   // mặc định: tháng hiện tại
        $this->denNgay = date('Y-m-t');
    }

    // Quản trị viên chọn "Thống kê" trên menu: lấy khoảng ngày (nếu có), lấy số liệu rồi hiển thị trang
    public function xemThongKe()
    {
        if (isset($_GET['tu_ngay']) || isset($_GET['den_ngay'])) {
            $this->chonKhoangThoiGian($_GET['tu_ngay'] ?? '', $_GET['den_ngay'] ?? '');
        }
        $this->duLieu = $this->controller->layDuLieuThongKe($this->tuNgay, $this->denNgay);
        $this->hienThiTrangThongKe();
    }

    // Quản trị viên chọn khoảng thời gian: không hợp lệ thì giữ tháng hiện tại và báo lỗi
    public function chonKhoangThoiGian($tuNgay, $denNgay)
    {
        if ($this->controller->kiemTraKhoangNgay($tuNgay, $denNgay)) {
            $this->tuNgay  = $tuNgay;
            $this->denNgay = $denNgay;
        } else {
            $this->loi = $this->controller->loi;
        }
    }

    // Hiển thị cả trang thống kê: tiêu đề, bộ lọc khoảng ngày rồi kết quả
    public function hienThiTrangThongKe()
    {
        $conn = $this->conn;   // header.php và sidebar.php dùng biến $conn này
        include("../layout/header.php");
        ?>
        <link rel="stylesheet" href="<?= BASE_URL ?>css/thong-ke.css">
        <div class="layout admin-page">
            <?php include("../layout/sidebar.php"); ?>
            <main class="main">
                <?php if ($this->loi !== ''): ?>
                    <div class="tk-loi" role="alert"><?= e($this->loi) ?></div>
                <?php endif; ?>

                <div>
                    <h1 class="tk-title">Tổng quan</h1>
                    <p class="tk-sub">Thống kê hoạt động kinh doanh của cửa hàng</p>
                </div>

                <form class="tk-filter" method="get">
                    <label for="tu_ngay">Khoảng thời gian:</label>
                    <input type="date" id="tu_ngay" name="tu_ngay" value="<?= e($this->tuNgay) ?>" required>
                    <span aria-hidden="true">–</span>
                    <input type="date" id="den_ngay" name="den_ngay" value="<?= e($this->denNgay) ?>" required aria-label="Đến ngày">
                    <button type="submit" class="tk-btn">Xem</button>
                    <span class="tk-hint">Mặc định: tháng kinh doanh hiện tại</span>
                </form>

                <?php $this->hienThiKetQuaThongKe(); ?>
            </main>
        </div>
        <?php
        include("../layout/footer.php");
    }

    // Hiển thị kết quả: 4 thẻ số liệu, biểu đồ doanh thu theo ngày và bảng sách sắp hết hàng
    public function hienThiKetQuaThongKe()
    {
        $d = $this->duLieu;
        $theoNgay = [];
        foreach ($d['theoNgay'] as $x) {
            $theoNgay[] = ['nhan' => date('d/m', strtotime($x['ngay'])), 'tien' => $x['tien']];
        }
        $tiens    = array_column($theoNgay, 'tien');
        $tienMax  = $tiens ? max($tiens) : 0;
        $dinhTruc = $this->lamTronTren($tienMax);                    // đỉnh trục tung
        $viTriCao = $tiens ? array_search($tienMax, $tiens) : -1;    // cột cao nhất (tô đậm)
        $buocNhan = max(1, (int) ceil(count($theoNgay) / 10));       // nhiều ngày thì ẩn bớt nhãn
        ?>
        <section class="tk-cards" aria-label="Số liệu tổng quan">
            <article class="tk-card">
                <h2>Doanh thu</h2>
                <p class="tk-num"><?= e(dinhDangTien($d['doanhThu'])) ?></p>
                <p class="tk-note tk-ok">Trong khoảng đã chọn</p>
            </article>
            <article class="tk-card">
                <h2>Đơn hàng mới</h2>
                <p class="tk-num"><?= e(number_format($d['donMoi'], 0, ',', '.')) ?></p>
                <p class="tk-note">Đơn đã đặt</p>
            </article>
            <article class="tk-card">
                <h2>Đơn bị hủy</h2>
                <p class="tk-num tk-bad"><?= e(number_format($d['donHuy'], 0, ',', '.')) ?></p>
                <p class="tk-note">Đơn đã hủy</p>
            </article>
            <article class="tk-card">
                <h2>Khách hàng mới</h2>
                <p class="tk-num"><?= e(number_format($d['khachMoi'], 0, ',', '.')) ?></p>
                <p class="tk-note">Tài khoản đăng ký mới</p>
            </article>
        </section>

        <div class="tk-grid">
            <section class="tk-panel" aria-labelledby="tk-h-dt">
                <h2 id="tk-h-dt">Doanh thu theo ngày</h2>
                <p class="tk-unit">Đơn vị: đồng (k = nghìn, tr = triệu)</p>
                <?php if (!$theoNgay): ?>
                    <p class="tk-empty">Không có doanh thu trong khoảng thời gian này.</p>
                <?php else: ?>
                    <div class="tk-chart">
                        <div class="tk-plot">
                            <?php foreach ([0, 0.5, 1] as $t): ?>
                                <div class="tk-line" style="bottom: <?= $t * 100 ?>%">
                                    <span><?= e($this->nhanTruc($dinhTruc * $t)) ?></span>
                                </div>
                            <?php endforeach; ?>
                            <div class="tk-bars">
                                <?php foreach ($theoNgay as $i => $c): ?>
                                    <div class="tk-col">
                                        <div class="tk-bar<?= $i === $viTriCao ? ' top' : '' ?>"
                                             style="height: <?= round($c['tien'] / $dinhTruc * 100, 2) ?>%"
                                             title="<?= e($c['nhan']) ?>: <?= e(dinhDangTien($c['tien'])) ?>"></div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <div class="tk-labels">
                            <?php foreach ($theoNgay as $i => $c): ?>
                                <span><?= $i % $buocNhan === 0 ? e($c['nhan']) : '' ?></span>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </section>

            <section class="tk-panel" aria-labelledby="tk-h-sh">
                <h2 id="tk-h-sh">Sách sắp hết hàng</h2>
                <?php if (!$d['sapHet']): ?>
                    <p class="tk-empty">Hiện chưa có sách nào sắp hết hàng.</p>
                <?php else: ?>
                    <table class="tk-table">
                        <thead>
                            <tr><th scope="col">Tên sách</th><th scope="col" class="r">Còn lại</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($d['sapHet'] as $s): ?>
                                <tr>
                                    <td><?= e($s->tenSach) ?></td>
                                    <td class="r tk-qty<?= $s->soLuongTon <= $this->nguongDo ? ' low' : '' ?>"><?= (int) $s->soLuongTon ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </section>
        </div>
        <?php
    }

    // Làm tròn lên để làm đỉnh trục tung của biểu đồ
    private function lamTronTren($v)
    {
        if ($v <= 0) {
            return 1;
        }
        $bac = pow(10, floor(log10($v)));
        return ceil($v / $bac) * $bac;
    }

    // Nhãn trên trục tung: 500000 -> "500 k", 2500000 -> "2,5 tr"
    private function nhanTruc($v)
    {
        if ($v == 0) {
            return "0";
        }
        if ($v >= 1000000) {
            return rtrim(rtrim(number_format($v / 1000000, 1, ',', '.'), '0'), ',') . " tr";
        }
        return number_format($v / 1000, 0, ',', '.') . " k";
    }
}

$ui = new UIXemThongKe($conn);
$ui->xemThongKe();