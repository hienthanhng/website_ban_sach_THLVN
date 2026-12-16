<?php
require_once __DIR__ . '/inc/du-lieu.php';
$tieuDe = 'Hỗ trợ và tư vấn';
$moTa   = 'Khung chat trực tiếp với khách hàng: xem hội thoại, phản hồi nhanh và đính kèm sách đề xuất.';

// Danh sách tất cả khách hàng đã từng nhắn hỗ trợ (ưu tiên khách đang có tin chờ phản hồi)
$dsKhachChat = truyVan(
    $conn,
    "SELECT k.MaKhachHang, k.HoTen, k.SoDienThoai, t.Email,
            COUNT(y.MaYeuCauHoTro) AS TongTin,
            SUM(CASE WHEN y.TrangThai IN ('moi', 'dang xu ly') THEN 1 ELSE 0 END) AS SoCho,
            MAX(y.NgayTao) AS LanCuoi,
            (SELECT y2.NoiDung FROM YeuCauHoTro y2
              WHERE y2.MaKhachHang = k.MaKhachHang
              ORDER BY y2.NgayTao DESC, y2.MaYeuCauHoTro DESC LIMIT 1) AS TinCuoi,
            (SELECT y3.PhanHoi FROM YeuCauHoTro y3
              WHERE y3.MaKhachHang = k.MaKhachHang
              ORDER BY y3.NgayTao DESC, y3.MaYeuCauHoTro DESC LIMIT 1) AS PhanHoiCuoi
       FROM KhachHang k
       JOIN TaiKhoan t ON t.MaTaiKhoan = k.MaKhachHang
       JOIN YeuCauHoTro y ON y.MaKhachHang = k.MaKhachHang
      GROUP BY k.MaKhachHang, k.HoTen, k.SoDienThoai, t.Email
      ORDER BY (SUM(CASE WHEN y.TrangThai IN ('moi', 'dang xu ly') THEN 1 ELSE 0 END) > 0) DESC,
               MAX(GREATEST(y.NgayTao, IFNULL(y.NgayPhanHoi, y.NgayTao))) DESC,
               k.MaKhachHang ASC"
);

// Tương thích cả ?kh=<MaKhachHang> lẫn ?ma=<MaYeuCauHoTro> (link cũ)
$khChon = max(0, (int)($_GET['kh'] ?? 0));
if ($khChon === 0 && !empty($_GET['ma'])) {
    $rMa = truyVan($conn, "SELECT MaKhachHang FROM YeuCauHoTro WHERE MaYeuCauHoTro = ? LIMIT 1", 'i', [(int)$_GET['ma']]);
    if ($rMa) {
        $khChon = (int)$rMa[0]['MaKhachHang'];
    }
}
if ($khChon === 0 && $dsKhachChat) {
    $khChon = (int)$dsKhachChat[0]['MaKhachHang'];
}

$khachHienTai = null;
foreach ($dsKhachChat as $k) {
    if ((int)$k['MaKhachHang'] === $khChon) {
        $khachHienTai = $k;
        break;
    }
}

$hoiThoai = $khachHienTai ? truyVan(
    $conn,
    "SELECT y.MaYeuCauHoTro, y.TieuDe, y.NoiDung, y.NgayTao, y.TrangThai,
            y.PhanHoi, y.NgayPhanHoi, y.MaSach,
            n.HoTen AS TenNhanVien, s.TenSach
       FROM YeuCauHoTro y
       LEFT JOIN NhanVien n ON n.MaNhanVien = y.MaNhanVien
       LEFT JOIN Sach s     ON s.MaSach     = y.MaSach
      WHERE y.MaKhachHang = ?
      ORDER BY y.NgayTao ASC, y.MaYeuCauHoTro ASC",
    'i',
    [(int)$khachHienTai['MaKhachHang']]
) : [];

require __DIR__ . '/inc/dau.php';
?>
<style>
.st-chat-wrap {
    display: grid;
    grid-template-columns: 310px 1fr;
    gap: 16px;
    align-items: stretch;
    min-height: 540px;
}
.st-chat-list {
    background: #fff;
    border-radius: 16px;
    display: flex;
    flex-direction: column;
    overflow: hidden;
    border: 1px solid #dce8f8;
}
.st-chat-list-head {
    padding: 14px 16px;
    border-bottom: 1px solid var(--line);
    display: flex;
    flex-direction: column;
    gap: 8px;
}
.st-chat-list-head h2 {
    margin: 0;
    font-size: 16px;
}
.st-chat-items {
    flex: 1;
    overflow-y: auto;
    max-height: 540px;
}
.st-chat-item {
    width: 100%;
    border: 0;
    border-bottom: 1px solid var(--line);
    background: #fff;
    padding: 12px 14px;
    display: flex;
    align-items: center;
    gap: 10px;
    text-align: left;
    cursor: pointer;
}
.st-chat-item:hover { background: #f4f8ff; }
.st-chat-item.active { background: #eaf3ff; border-left: 4px solid var(--primary); padding-left: 10px; }
.st-chat-av {
    width: 38px; height: 38px; border-radius: 50%;
    background: var(--primary); color: #fff;
    display: flex; align-items: center; justify-content: center;
    font-size: 13px; font-weight: 700; flex-shrink: 0;
}
.st-chat-info { flex: 1; min-width: 0; }
.st-chat-info strong { display: block; font-size: 14px; color: var(--text); }
.st-chat-info small {
    display: block; font-size: 12px; color: var(--muted);
    white-space: nowrap; overflow: hidden; text-overflow: ellipsis; margin-top: 2px;
}
.st-chat-unread {
    min-width: 22px; height: 22px; padding: 0 6px; border-radius: 999px;
    background: #d93025; color: #fff; font-size: 11px; font-weight: 700;
    display: inline-flex; align-items: center; justify-content: center;
}

.st-chat-main {
    background: #fff;
    border-radius: 16px;
    border: 1px solid #dce8f8;
    display: flex;
    flex-direction: column;
    overflow: hidden;
}
.st-chat-main-head {
    padding: 14px 18px;
    border-bottom: 1px solid var(--line);
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    flex-wrap: wrap;
}
.st-chat-main-head h2 { margin: 0; font-size: 17px; }
.st-chat-main-head small { color: var(--muted); font-size: 12.5px; }
.st-chat-body {
    flex: 1;
    min-height: 320px;
    max-height: 430px;
    overflow-y: auto;
    padding: 16px;
    background: #f4f8ff;
    display: flex;
    flex-direction: column;
    gap: 10px;
}
.st-msg {
    max-width: 78%;
    padding: 10px 14px;
    border-radius: 14px;
    font-size: 13.5px;
    line-height: 1.45;
    white-space: pre-wrap;
    overflow-wrap: anywhere;
}
.st-msg.khach {
    align-self: flex-start;
    background: #fff;
    color: var(--text);
    border: 1px solid #d6e6fb;
    border-bottom-left-radius: 4px;
}
.st-msg.nv {
    align-self: flex-end;
    background: var(--primary);
    color: #fff;
    border-bottom-right-radius: 4px;
}
.st-msg-meta {
    display: block;
    margin-top: 5px;
    font-size: 11px;
    opacity: 0.78;
}
.st-msg-chip {
    display: inline-block;
    margin-top: 6px;
    padding: 3px 8px;
    border-radius: 6px;
    background: rgba(255, 255, 255, 0.2);
    font-size: 12px;
    font-weight: 600;
}
.st-msg-status {
    align-self: flex-start;
    font-size: 11.5px;
    padding: 3px 10px;
    border-radius: 999px;
    background: #FEF3C7;
    color: #B45309;
    font-weight: 600;
}

.st-chat-compose {
    padding: 12px 16px;
    border-top: 1px solid var(--line);
    background: #fff;
    display: flex;
    flex-direction: column;
    gap: 10px;
}
.st-chat-compose textarea { min-height: 68px; }
.st-chat-actions {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 10px;
}
@media (max-width: 960px) {
    .st-chat-wrap { grid-template-columns: 1fr; }
    .st-chat-items { max-height: 220px; }
}
</style>

<?php if (!$dsKhachChat): ?>
    <section class="card">
        <div class="alert info">Hiện chưa có khách hàng nào gửi tin nhắn hỗ trợ hoặc tư vấn.</div>
    </section>
<?php else: ?>
    <div class="st-chat-wrap">
        <!-- Cột trái: Danh sách khách hàng chat -->
        <aside class="st-chat-list">
            <div class="st-chat-list-head">
                <h2>Khách hàng cần hỗ trợ (<?= count($dsKhachChat) ?>)</h2>
                <input type="text" id="locKhachChat" placeholder="Tìm tên khách hàng...">
            </div>
            <div class="st-chat-items" id="dsKhachChat">
                <?php foreach ($dsKhachChat as $k):
                    $isActive = (int)$k['MaKhachHang'] === (int)$khChon;
                    $tinCuoi  = trim((string)$k['TinCuoi']) !== '' ? $k['TinCuoi'] : ($k['PhanHoiCuoi'] ?? '');
                ?>
                    <button type="button"
                            class="st-chat-item<?= $isActive ? ' active' : '' ?>"
                            data-kh="<?= (int)$k['MaKhachHang'] ?>"
                            data-name="<?= e(mb_strtolower($k['HoTen'])) ?>">
                        <span class="st-chat-av"><?= e(chuCaiDau($k['HoTen'])) ?></span>
                        <span class="st-chat-info">
                            <strong><?= e($k['HoTen']) ?> <small style="display:inline;font-weight:500">#<?= (int)$k['MaKhachHang'] ?></small></strong>
                            <small><?= e($tinCuoi !== '' ? $tinCuoi : 'Chưa có nội dung') ?></small>
                        </span>
                        <?php if ((int)$k['SoCho'] > 0): ?>
                            <span class="st-chat-unread"><?= (int)$k['SoCho'] ?></span>
                        <?php endif; ?>
                    </button>
                <?php endforeach; ?>
            </div>
        </aside>

        <!-- Cột phải: Khung chat phản hồi khách hàng -->
        <section class="st-chat-main">
            <div class="st-chat-main-head" id="staffChatHead">
                <div>
                    <h2 id="chatKhachTen"><?= e($khachHienTai['HoTen'] ?? '') ?></h2>
                    <small id="chatKhachMeta">
                        #<?= (int)($khachHienTai['MaKhachHang'] ?? 0) ?>
                        · <?= e($khachHienTai['SoDienThoai'] ?: 'Chưa có SĐT') ?>
                        · <?= e($khachHienTai['Email'] ?? '') ?>
                    </small>
                </div>
                <a class="btn" id="chatTraCuuLink"
                   href="khachhang-tra-cuu.php?q=<?= urlencode($khachHienTai['HoTen'] ?? '') ?>"
                   style="padding:7px 14px;font-size:13px">Tra cứu đơn khách</a>
            </div>

            <div class="st-chat-body" id="staffChatBody">
                <?php foreach ($hoiThoai as $tin): ?>
                    <?php if (trim((string)$tin['NoiDung']) !== ''): ?>
                        <div class="st-msg khach">
                            <?= e($tin['NoiDung']) ?>
                            <span class="st-msg-meta">
                                Khách · <?= e(date('H:i d/m/Y', strtotime($tin['NgayTao']))) ?>
                            </span>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($tin['PhanHoi'])): ?>
                        <div class="st-msg nv">
                            <?= e($tin['PhanHoi']) ?>
                            <?php if (!empty($tin['TenSach'])): ?>
                                <span class="st-msg-chip">📖 Đã đề xuất: <?= e($tin['TenSach']) ?></span>
                            <?php endif; ?>
                            <span class="st-msg-meta">
                                <?= e($tin['TenNhanVien'] ?: $nhanVien['ten']) ?> · <?= e(date('H:i d/m/Y', strtotime($tin['NgayPhanHoi']))) ?>
                            </span>
                        </div>
                    <?php elseif ($tin['TrangThai'] === 'dang xu ly'): ?>
                        <div class="st-msg-status">⏳ Đang đánh dấu tìm sách phù hợp</div>
                    <?php else: ?>
                        <div class="st-msg-status">● Chờ phản hồi</div>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>

            <form class="st-chat-compose" id="staffChatForm">
                <?= csrfField() ?>
                <input type="hidden" name="ma_khach_hang" id="chatMaKhach" value="<?= (int)$khChon ?>">

                <div id="staffChatFlash" class="alert" style="display:none;padding:9px 12px;font-size:13px"></div>

                <details id="boxDeXuatSach">
                    <summary style="cursor:pointer;font-size:13px;font-weight:700;color:var(--primary)">
                        📚 Đính kèm sách đề xuất (tùy chọn)
                    </summary>
                    <div style="margin-top:8px">
                        <input type="text" id="timSachChat" placeholder="Gõ tên sách hoặc tác giả để lọc...">
                        <div class="chk-list" id="dsSachChat" style="max-height:170px">
                            <?php foreach ($sachs as $s): ?>
                                <label>
                                    <input type="checkbox" name="sach[]" value="<?= e($s['ma']) ?>">
                                    <span><?= e($s['ten']) ?><small><?= e($s['tacGia']) ?> – <?= tien($s['gia']) ?></small></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </details>

                <textarea name="noiDung" id="staffChatInput" maxlength="1500"
                          placeholder="Nhập nội dung phản hồi cho khách hàng... (Enter để gửi, Shift+Enter xuống dòng)"></textarea>

                <div class="st-chat-actions">
                    <button class="btn gray" type="button" id="btnGhiNhanChat" style="padding:8px 14px;font-size:13px">
                        ⏳ Đang tìm sách phù hợp
                    </button>
                    <button class="btn fill" type="submit" id="btnGuiChat" style="padding:9px 20px;font-size:14px">
                        Gửi phản hồi →
                    </button>
                </div>
            </form>
        </section>
    </div>

    <script>
    (function () {
        var activeKh   = <?= (int)$khChon ?>;
        var csrfToken  = <?= json_encode(csrfToken()) ?>;
        var myName     = <?= json_encode($nhanVien['ten']) ?>;
        var listEl     = document.getElementById('dsKhachChat');
        var bodyEl     = document.getElementById('staffChatBody');
        var formEl     = document.getElementById('staffChatForm');
        var inputEl    = document.getElementById('staffChatInput');
        var khInputEl  = document.getElementById('chatMaKhach');
        var flashEl    = document.getElementById('staffChatFlash');
        var tenEl      = document.getElementById('chatKhachTen');
        var metaEl     = document.getElementById('chatKhachMeta');
        var traCuuEl   = document.getElementById('chatTraCuuLink');
        var locKhInput = document.getElementById('locKhachChat');
        var timSachInp = document.getElementById('timSachChat');

        if (bodyEl) bodyEl.scrollTop = bodyEl.scrollHeight;

        function esc(s) {
            return String(s || '').replace(/[&<>"']/g, function (c) {
                return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];
            });
        }
        function fmtTime(s) {
            if (!s) return '';
            var d = new Date(s.replace(' ', 'T'));
            if (isNaN(d.getTime())) return s;
            var p = function (n) { return n < 10 ? '0' + n : '' + n; };
            return p(d.getHours()) + ':' + p(d.getMinutes()) + ' ' + p(d.getDate()) + '/' + p(d.getMonth() + 1) + '/' + d.getFullYear();
        }
        function showFlash(ok, msg) {
            if (!msg) { flashEl.style.display = 'none'; return; }
            flashEl.className = 'alert ' + (ok ? 'success' : 'error');
            flashEl.textContent = msg;
            flashEl.style.display = 'block';
            setTimeout(function () { flashEl.style.display = 'none'; }, 3500);
        }

        function renderCustomers(customers) {
            if (!listEl || !customers) return;
            var q = (locKhInput.value || '').trim().toLowerCase();
            var html = '';
            customers.forEach(function (c) {
                if (q && c.hoTen.toLowerCase().indexOf(q) === -1 && String(c.maKhach).indexOf(q) === -1) return;
                var cls = 'st-chat-item' + (c.maKhach === activeKh ? ' active' : '');
                html += '<button type="button" class="' + cls + '" data-kh="' + c.maKhach + '" data-name="' + esc(c.hoTen.toLowerCase()) + '">' +
                        '<span class="st-chat-av">' + esc(c.chuCai) + '</span>' +
                        '<span class="st-chat-info"><strong>' + esc(c.hoTen) + ' <small style="display:inline;font-weight:500">#' + c.maKhach + '</small></strong>' +
                        '<small>' + esc(c.tinCuoi || 'Chưa có nội dung') + '</small></span>' +
                        (c.soCho > 0 ? '<span class="st-chat-unread">' + c.soCho + '</span>' : '') +
                        '</button>';
                if (c.maKhach === activeKh) {
                    tenEl.textContent = c.hoTen;
                    metaEl.textContent = '#' + c.maKhach + ' · ' + (c.sdt || 'Chưa có SĐT') + ' · ' + (c.email || '');
                    traCuuEl.href = 'khachhang-tra-cuu.php?q=' + encodeURIComponent(c.hoTen);
                }
            });
            listEl.innerHTML = html;
        }

        function renderMessages(messages) {
            if (!bodyEl) return;
            var html = '';
            (messages || []).forEach(function (m) {
                if (m.NoiDung && String(m.NoiDung).trim() !== '') {
                    html += '<div class="st-msg khach">' + esc(m.NoiDung) +
                            '<span class="st-msg-meta">Khách · ' + esc(fmtTime(m.NgayTao)) + '</span></div>';
                }
                if (m.PhanHoi) {
                    html += '<div class="st-msg nv">' + esc(m.PhanHoi);
                    if (m.TenSach) {
                        html += '<span class="st-msg-chip">📖 Đã đề xuất: ' + esc(m.TenSach) + '</span>';
                    }
                    html += '<span class="st-msg-meta">' + esc(m.TenNhanVien || myName) + ' · ' + esc(fmtTime(m.NgayPhanHoi)) + '</span></div>';
                } else if (m.TrangThai === 'dang xu ly') {
                    html += '<div class="st-msg-status">⏳ Đang đánh dấu tìm sách phù hợp</div>';
                } else {
                    html += '<div class="st-msg-status">● Chờ phản hồi</div>';
                }
            });
            bodyEl.innerHTML = html;
            bodyEl.scrollTop = bodyEl.scrollHeight;
        }

        function taiHoiThoai(maKh) {
            activeKh = maKh;
            khInputEl.value = String(maKh);
            fetch('api-ho-tro.php?kh=' + encodeURIComponent(maKh), { credentials: 'same-origin' })
                .then(function (r) { return r.json(); })
                .then(function (d) {
                    if (d && d.ok) {
                        renderCustomers(d.customers);
                        renderMessages(d.messages);
                    }
                })
                .catch(function () {});
        }

        listEl.addEventListener('click', function (e) {
            var btn = e.target.closest('.st-chat-item[data-kh]');
            if (!btn) return;
            var kh = parseInt(btn.getAttribute('data-kh'), 10);
            if (!kh) return;
            if (window.history && window.history.replaceState) {
                window.history.replaceState(null, '', 'khachhang-ho-tro-tu-van.php?kh=' + kh);
            }
            taiHoiThoai(kh);
        });

        locKhInput.addEventListener('input', function () {
            var q = (locKhInput.value || '').trim().toLowerCase();
            listEl.querySelectorAll('.st-chat-item').forEach(function (b) {
                var n = b.getAttribute('data-name') || '';
                var id = b.getAttribute('data-kh') || '';
                b.style.display = (!q || n.indexOf(q) !== -1 || id.indexOf(q) !== -1) ? 'flex' : 'none';
            });
        });

        if (timSachInp) {
            timSachInp.addEventListener('input', function () {
                var tu = timSachInp.value.toLowerCase();
                document.querySelectorAll('#dsSachChat label').forEach(function (lbl) {
                    lbl.style.display = lbl.textContent.toLowerCase().indexOf(tu) !== -1 ? 'flex' : 'none';
                });
            });
        }

        function guiHanhDong(hanhDong) {
            var fd = new FormData();
            fd.append('csrf_staff', csrfToken);
            fd.append('ma_khach_hang', String(activeKh));
            fd.append('hanhDong', hanhDong);
            if (hanhDong === 'gui') {
                fd.append('noiDung', inputEl.value || '');
                document.querySelectorAll('#dsSachChat input[type="checkbox"]:checked').forEach(function (cb) {
                    fd.append('sach[]', cb.value);
                });
            }

            fetch('api-ho-tro.php', { method: 'POST', body: fd, credentials: 'same-origin' })
                .then(function (r) { return r.json(); })
                .then(function (d) {
                    if (d && d.ok) {
                        if (hanhDong === 'gui') {
                            inputEl.value = '';
                            document.querySelectorAll('#dsSachChat input[type="checkbox"]:checked').forEach(function (cb) {
                                cb.checked = false;
                            });
                            var box = document.getElementById('boxDeXuatSach');
                            if (box) box.open = false;
                        }
                        renderCustomers(d.customers);
                        renderMessages(d.messages);
                        showFlash(true, d.thongBao || 'Đã cập nhật.');
                    } else {
                        showFlash(false, (d && d.loi) ? d.loi : 'Không thực hiện được.');
                    }
                })
                .catch(function () {
                    showFlash(false, 'Lỗi kết nối, vui lòng thử lại.');
                });
        }

        formEl.addEventListener('submit', function (e) {
            e.preventDefault();
            guiHanhDong('gui');
        });
        document.getElementById('btnGhiNhanChat').addEventListener('click', function () {
            guiHanhDong('ghinho');
        });
        inputEl.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                guiHanhDong('gui');
            }
        });

        // Tự động làm mới mỗi 10 giây để nhận tin nhắn mới của khách hàng
        setInterval(function () {
            if (activeKh > 0) {
                taiHoiThoai(activeKh);
            }
        }, 10000);
    })();
    </script>
<?php endif; ?>
<?php require __DIR__ . '/inc/cuoi.php'; ?>
