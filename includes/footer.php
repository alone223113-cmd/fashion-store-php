<?php
// includes/footer.php
$prefix = isset($isAdmin) ? '../' : '';
?>
<footer class="footer">
    <div class="container">
        <div class="footer-grid">
            <!-- Brand -->
            <div>
                <div class="footer-logo">
                    <?= SITE_NAME ?>
                </div>
                <p class="footer-desc">Nơi thời trang gặp phong cách. Chúng tôi mang đến những bộ trang phục đẳng cấp,
                    hiện đại và xu hướng nhất cho bạn.</p>
                <div class="footer-social">
                    <a href="#" class="social-btn" title="Facebook">f</a>
                    <a href="#" class="social-btn" title="Instagram">📷</a>
                    <a href="#" class="social-btn" title="TikTok">♪</a>
                    <a href="#" class="social-btn" title="YouTube">▶</a>
                </div>
            </div>
            <!-- Links -->
            <div>
                <div class="footer-col-title">Danh mục</div>
                <div class="footer-links">
                    <a href="<?= $prefix ?>shop.php?category=ao-nam">Áo Nam</a>
                    <a href="<?= $prefix ?>shop.php?category=quan-nam">Quần Nam</a>
                    <a href="<?= $prefix ?>shop.php?category=ao-nu">Áo Nữ</a>
                    <a href="<?= $prefix ?>shop.php?category=quan-nu">Quần Nữ</a>
                    <a href="<?= $prefix ?>shop.php?category=phu-kien">Phụ Kiện</a>
                </div>
            </div>
            <!-- Support -->
            <div>
                <div class="footer-col-title">Hỗ trợ</div>
                <div class="footer-links">
                    <a href="#">Chính sách đổi trả</a>
                    <a href="#">Hướng dẫn size</a>
                    <a href="#">Phương thức thanh toán</a>
                    <a href="#">Theo dõi đơn hàng</a>
                    <a href="#">Liên hệ</a>
                </div>
            </div>
            <!-- Newsletter -->
            <div>
                <div class="footer-col-title">Nhận ưu đãi</div>
                <p style="color:var(--text-muted);font-size:0.88rem;margin-bottom:14px;line-height:1.7">
                    Đăng ký để nhận thông báo về bộ sưu tập mới và ưu đãi độc quyền.
                </p>
                <div class="footer-newsletter-input">
                    <input type="email" placeholder="Email của bạn...">
                    <button class="btn btn-primary btn-sm">Đăng ký</button>
                </div>
                <div style="margin-top:20px;font-size:0.82rem;color:var(--text-muted)">
                    <div style="margin-bottom:6px">📍 123 Đường Thời Trang, Q.1, TP.HCM</div>
                    <div style="margin-bottom:6px">📞 0900 123 456</div>
                    <div>✉️ hello@luxefashion.vn</div>
                </div>
            </div>
        </div>
    </div>
    <div class="footer-bottom">
        <div class="container" style="display:flex;justify-content:space-between;align-items:center;width:100%">
            <span>© 2026 <?= SITE_NAME ?></span>
            <div style="display:flex;gap:16px">
                <a href="#" style="color:var(--text-muted);font-size:0.83rem">Chính sách bảo mật</a>
                <a href="#" style="color:var(--text-muted);font-size:0.83rem">Điều khoản sử dụng</a>
            </div>
        </div>
    </div>
</footer>
<script src="<?= $prefix ?>assets/js/main.js"></script>
</body>

</html>