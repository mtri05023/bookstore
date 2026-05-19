<footer class="site-footer">
    <div class="container">
        <p>&copy; <?php echo date('Y'); ?> Bookstore. Demo PHP thuan voi XAMPP.</p>
    </div>
</footer>

<div class="chatbox" data-chatbox>
    <button class="chatbox-toggle" type="button" data-chat-toggle aria-label="Mở hỗ trợ Bookstore">
        Chat
    </button>

    <section class="chatbox-panel" data-chat-panel aria-label="Hỗ trợ Bookstore">
        <header class="chatbox-header">
            <div>
                <strong>Hỗ trợ Bookstore</strong>
                <span>Trả lời tự động</span>
            </div>
            <button type="button" data-chat-close aria-label="Đóng chatbox">×</button>
        </header>

        <div class="chatbox-messages" data-chat-messages>
            <div class="chat-message bot">
                Xin chào! Tôi có thể hỗ trợ bạn tìm sách, đặt hàng, thanh toán hoặc sử dụng mã khuyến mãi.
            </div>
        </div>

        <form class="chatbox-form" data-chat-form>
            <input type="text" data-chat-input placeholder="Nhập câu hỏi của bạn..." autocomplete="off">
            <button type="submit">Gửi</button>
        </form>
    </section>
</div>

<script src="assets/js/chatbot.js"></script>
</body>
</html>
