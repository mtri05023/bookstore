(function () {
    const chatbox = document.querySelector('[data-chatbox]');
    if (!chatbox) {
        return;
    }

    const toggleButton = chatbox.querySelector('[data-chat-toggle]');
    const closeButton = chatbox.querySelector('[data-chat-close]');
    const panel = chatbox.querySelector('[data-chat-panel]');
    const messages = chatbox.querySelector('[data-chat-messages]');
    const form = chatbox.querySelector('[data-chat-form]');
    const input = chatbox.querySelector('[data-chat-input]');

    function openChat() {
        chatbox.classList.add('open');
        if (input) {
            input.focus();
        }
    }

    function closeChat() {
        chatbox.classList.remove('open');
    }

    function addMessage(text, type) {
        const message = document.createElement('div');
        message.className = 'chat-message ' + type;
        message.textContent = text;
        messages.appendChild(message);
        messages.scrollTop = messages.scrollHeight;
    }

    async function askBot(question) {
        const response = await fetch('api/chatbot.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
            },
            body: new URLSearchParams({ message: question }),
        });

        if (!response.ok) {
            throw new Error('Request failed');
        }

        return response.json();
    }

    toggleButton.addEventListener('click', function () {
        if (chatbox.classList.contains('open')) {
            closeChat();
        } else {
            openChat();
        }
    });

    closeButton.addEventListener('click', closeChat);

    form.addEventListener('submit', async function (event) {
        event.preventDefault();

        const question = input.value.trim();
        if (question === '') {
            return;
        }

        addMessage(question, 'user');
        input.value = '';

        try {
            const data = await askBot(question);
            addMessage(data.reply || 'Xin lỗi, tôi chưa thể trả lời câu hỏi này.', 'bot');
        } catch (error) {
            addMessage('Hệ thống hỗ trợ đang bận. Bạn vui lòng thử lại sau.', 'bot');
        }
    });
})();
