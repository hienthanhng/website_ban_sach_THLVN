<?php
// Khung chat tư vấn & hỗ trợ nổi ở góc phải dưới (dùng cho khách hàng & khách vãng lai).
$chatLaKhach = !empty($_SESSION['user_id']) && ($_SESSION['role'] ?? '') === ROLE_CUSTOMER;
$chatCsrf    = csrfToken();
$ch          = thongTinCuaHang();
?>
<style>
.chat-fab {
  position: fixed; right: 22px; bottom: 22px; z-index: 90;
  display: inline-flex; align-items: center; gap: 8px;
  padding: 12px 18px; border: 0; border-radius: 999px;
  background: var(--blue-600, #1e6fd9); color: #fff;
  font: inherit; font-size: 14px; font-weight: 700;
  box-shadow: 0 8px 24px rgba(15, 47, 92, .25);
}
.chat-fab:hover { background: var(--blue-700, #1859b0); }
.chat-fab-dot {
  min-width: 19px; height: 19px; padding: 0 5px;
  border-radius: 999px; background: var(--red, #d93025); color: #fff;
  font-size: 11px; font-weight: 700; line-height: 19px; text-align: center;
}
.chat-box[hidden] { display: none; }
.chat-box {
  position: fixed; right: 22px; bottom: 78px; z-index: 95;
  width: 360px; max-width: calc(100vw - 24px); height: 470px; max-height: calc(100vh - 110px);
  display: flex; flex-direction: column;
  background: #fff; border: 1px solid #cfe0f7; border-radius: 16px;
  box-shadow: 0 14px 36px rgba(15, 47, 92, .22); overflow: hidden;
}
.chat-head {
  display: flex; align-items: center; justify-content: space-between; gap: 10px;
  padding: 13px 16px; background: linear-gradient(120deg, #124b96, #2878d2); color: #fff;
}
.chat-head strong { display: block; font-size: 15px; }
.chat-head small { display: block; font-size: 11.5px; opacity: .9; }
.chat-close {
  width: 30px; height: 30px; border: 0; border-radius: 50%;
  background: rgba(255, 255, 255, .18); color: #fff; font-size: 16px; line-height: 1;
}
.chat-close:hover { background: rgba(255, 255, 255, .3); }
.chat-body {
  flex: 1; overflow-y: auto; padding: 14px; background: #f4f8ff;
  display: flex; flex-direction: column; gap: 10px;
}
.chat-msg {
  max-width: 85%; padding: 9px 12px; border-radius: 12px;
  font-size: 13.5px; line-height: 1.45; white-space: pre-wrap; overflow-wrap: anywhere;
}
.chat-msg.user {
  align-self: flex-end; background: var(--blue-600, #1e6fd9); color: #fff;
  border-bottom-right-radius: 4px;
}
.chat-msg.staff {
  align-self: flex-start; background: #fff; color: var(--text, #1b2a3d);
  border: 1px solid #d6e6fb; border-bottom-left-radius: 4px;
}
.chat-msg-meta { display: block; margin-top: 4px; font-size: 11px; opacity: .78; }
.chat-msg-status {
  align-self: flex-start; font-size: 11.5px; color: var(--text-2, #3b5578);
  background: #e8f1ff; padding: 4px 10px; border-radius: 999px;
}
.chat-book-link {
  display: inline-block; margin-top: 6px; padding: 4px 8px; border-radius: 6px;
  background: #eaf3ff; color: #1859b0; font-size: 12px; font-weight: 700;
}
.chat-book-link:hover { text-decoration: underline; }
.chat-foot {
  padding: 10px; background: #fff; border-top: 1px solid #dce8f8;
  display: flex; flex-direction: column; gap: 6px;
}
.chat-foot-row { display: flex; gap: 8px; align-items: flex-end; }
.chat-foot textarea {
  flex: 1; min-width: 0; resize: none; padding: 8px 10px;
  border: 1px solid #cfe0f7; border-radius: 10px; font: inherit; font-size: 13px;
}
.chat-foot textarea:focus { outline: 2px solid var(--blue-600, #1e6fd9); border-color: transparent; }
.chat-send {
  padding: 9px 14px; border: 0; border-radius: 10px;
  background: var(--blue-600, #1e6fd9); color: #fff; font-weight: 700; font-size: 13px;
}
.chat-send:hover { background: var(--blue-700, #1859b0); }
.chat-send:disabled { opacity: .6; cursor: wait; }
.chat-err { font-size: 12px; color: var(--red, #d93025); }
.chat-guest {
  margin: auto; text-align: center; padding: 16px; color: var(--text-2, #3b5578); font-size: 13.5px; line-height: 1.5;
}
.chat-guest-btns { display: flex; gap: 8px; justify-content: center; margin-top: 12px; }
.chat-guest-btns a {
  padding: 8px 14px; border-radius: 8px; font-size: 13px; font-weight: 700;
  background: var(--blue-600, #1e6fd9); color: #fff;
}
.chat-guest-btns a.alt { background: #fff; color: var(--blue-600, #1e6fd9); border: 1px solid var(--blue-600, #1e6fd9); }
@media (max-width: 520px) {
  .chat-box { right: 12px; bottom: 72px; width: calc(100vw - 24px); }
  .chat-fab { right: 14px; bottom: 14px; }
}
</style>

<button type="button" class="chat-fab" id="chatFab" aria-expanded="false" aria-controls="chatBox">
  <span>💬 Tư vấn &amp; Hỗ trợ</span>
  <span class="chat-fab-dot" id="chatReplyCount" hidden>0</span>
</button>

<section class="chat-box" id="chatBox" hidden aria-label="Khung chat tư vấn và hỗ trợ">
  <header class="chat-head">
    <div>
      <strong>Tư vấn &amp; Hỗ trợ trực tuyến</strong>
      <small><?= e($ch['gioLam']) ?></small>
    </div>
    <button type="button" class="chat-close" id="chatClose" aria-label="Đóng khung chat">✕</button>
  </header>

  <div class="chat-body" id="chatBody">
    <?php if (!$chatLaKhach): ?>
      <div class="chat-guest">
        <p>Xin chào! Bạn cần tư vấn tìm sách hay hỗ trợ đơn hàng?</p>
        <p>Hãy đăng nhập tài khoản khách hàng để nhắn tin trực tiếp với nhân viên.</p>
        <div class="chat-guest-btns">
          <a href="<?= BASE_URL ?>both/login.php">Đăng nhập</a>
          <a class="alt" href="<?= BASE_URL ?>both/signup.php">Đăng ký</a>
        </div>
      </div>
    <?php else: ?>
      <div class="chat-guest">Đang tải hội thoại...</div>
    <?php endif; ?>
  </div>

  <?php if ($chatLaKhach): ?>
  <form class="chat-foot" id="chatForm">
    <div class="chat-err" id="chatErr" hidden></div>
    <div class="chat-foot-row">
      <textarea id="chatInput" rows="2" maxlength="1000" placeholder="Nhập câu hỏi tư vấn sách hoặc hỗ trợ... (Enter để gửi)" required></textarea>
      <button type="submit" class="chat-send" id="chatSend">Gửi</button>
    </div>
  </form>
  <?php endif; ?>
</section>

<script>
(function () {
  var fab   = document.getElementById('chatFab');
  var box   = document.getElementById('chatBox');
  var close = document.getElementById('chatClose');
  var body  = document.getElementById('chatBody');
  var form  = document.getElementById('chatForm');
  var input = document.getElementById('chatInput');
  var send  = document.getElementById('chatSend');
  var errEl = document.getElementById('chatErr');
  var dot   = document.getElementById('chatReplyCount');
  var pollTimer = null;
  var laKhach = <?= $chatLaKhach ? 'true' : 'false' ?>;

  function esc(s) {
    return String(s || '').replace(/[&<>"']/g, function (c) {
      return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];
    });
  }

  function dinhDangGio(s) {
    if (!s) return '';
    var d = new Date(s.replace(' ', 'T'));
    if (isNaN(d.getTime())) return s;
    var p = function (n) { return n < 10 ? '0' + n : '' + n; };
    return p(d.getHours()) + ':' + p(d.getMinutes()) + ' ' + p(d.getDate()) + '/' + p(d.getMonth() + 1);
  }

  function render(messages) {
    if (!body || !laKhach) return;
    if (!messages || !messages.length) {
      body.innerHTML = '<div class="chat-guest">Chào bạn! Hãy nhắn cho chúng tôi tên sách, thể loại hoặc vấn đề bạn cần hỗ trợ nhé.</div>';
      if (dot) dot.hidden = true;
      return;
    }

    var repliedCount = 0;
    var html = '';
    messages.forEach(function (m) {
      if (m.NoiDung && String(m.NoiDung).trim() !== '') {
        html += '<div class="chat-msg user">' + esc(m.NoiDung) +
                '<span class="chat-msg-meta">' + esc(dinhDangGio(m.NgayTao)) + '</span></div>';
      }
      if (m.PhanHoi) {
        repliedCount++;
        var nv = m.TenNhanVien ? m.TenNhanVien : 'Nhân viên hỗ trợ';
        html += '<div class="chat-msg staff"><b>' + esc(nv) + ':</b>\n' + esc(m.PhanHoi);
        if (m.MaSach && m.TenSach) {
          html += '<div><a class="chat-book-link" href="<?= BASE_URL ?>customer/chi-tiet-sach.php?id=' + parseInt(m.MaSach, 10) + '">📖 Xem sách: ' + esc(m.TenSach) + '</a></div>';
        }
        html += '<span class="chat-msg-meta">' + esc(dinhDangGio(m.NgayPhanHoi)) + '</span></div>';
      } else if (m.TrangThai === 'dang xu ly') {
        html += '<div class="chat-msg-status">⏳ Nhân viên đang kiểm tra và tìm sách phù hợp...</div>';
      } else {
        html += '<div class="chat-msg-status">✓ Đã gửi, đang chờ nhân viên phản hồi...</div>';
      }
    });
    body.innerHTML = html;
    body.scrollTop = body.scrollHeight;

    if (dot) {
      if (repliedCount > 0) {
        dot.textContent = repliedCount > 99 ? '99+' : String(repliedCount);
        dot.hidden = false;
      } else {
        dot.hidden = true;
      }
    }
  }

  function taiHoiThoai() {
    if (!laKhach) return;
    fetch('<?= BASE_URL ?>customer/api-ho-tro.php', { credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (d) { if (d && d.ok) render(d.messages); })
      .catch(function () {});
  }

  function moChat(mo) {
    box.hidden = !mo;
    fab.setAttribute('aria-expanded', mo ? 'true' : 'false');
    if (mo) {
      taiHoiThoai();
      if (input) input.focus();
      if (!pollTimer && laKhach) {
        pollTimer = setInterval(taiHoiThoai, 12000);
      }
    } else if (pollTimer) {
      clearInterval(pollTimer);
      pollTimer = null;
    }
  }

  window.moChatHoTro = function () { moChat(true); };

  fab.addEventListener('click', function () { moChat(box.hidden); });
  close.addEventListener('click', function () { moChat(false); });

  if (laKhach) {
    taiHoiThoai();
  }

  if (form) {
    input.addEventListener('keydown', function (e) {
      if (e.key === 'Enter' && !e.shiftKey) {
        e.preventDefault();
        form.requestSubmit ? form.requestSubmit() : send.click();
      }
    });

    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var txt = (input.value || '').trim();
      if (!txt) return;
      errEl.hidden = true;
      send.disabled = true;

      var fd = new FormData();
      fd.append('csrf_staff', '<?= e($chatCsrf) ?>');
      fd.append('noi_dung', txt);

      fetch('<?= BASE_URL ?>customer/api-ho-tro.php', {
        method: 'POST',
        body: fd,
        credentials: 'same-origin'
      })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        send.disabled = false;
        if (d && d.ok) {
          input.value = '';
          render(d.messages);
        } else {
          errEl.textContent = (d && d.loi) ? d.loi : 'Không gửi được tin nhắn.';
          errEl.hidden = false;
        }
      })
      .catch(function () {
        send.disabled = false;
        errEl.textContent = 'Lỗi kết nối, vui lòng thử lại.';
        errEl.hidden = false;
      });
    });
  }
})();
</script>
