// Slider banner trang chủ: tự chuyển 5 giây, dừng khi rê chuột, có nút trước/sau và chấm.
(function () {
  var box = document.getElementById('tc-slider');
  if (!box) return;
  var slides = box.querySelectorAll('.tc-slide');
  var dots = box.querySelectorAll('.tc-dot');
  if (slides.length < 2) return;

  var cur = 0, timer = null;

  function show(i) {
    cur = (i + slides.length) % slides.length;
    slides.forEach(function (s, k) { s.classList.toggle('active', k === cur); });
    dots.forEach(function (d, k) { d.classList.toggle('active', k === cur); });
  }
  function start() {
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    stop();
    timer = setInterval(function () { show(cur + 1); }, 5000);
  }
  function stop() { if (timer) { clearInterval(timer); timer = null; } }

  box.querySelector('.prev').addEventListener('click', function () { show(cur - 1); start(); });
  box.querySelector('.next').addEventListener('click', function () { show(cur + 1); start(); });
  dots.forEach(function (d, k) { d.addEventListener('click', function () { show(k); start(); }); });
  box.addEventListener('mouseenter', stop);
  box.addEventListener('mouseleave', start);
  start();
})();
