<?php
session_start();
if (!isset($_SESSION['username'])) {
    header('Location: login.php');
    exit;
}
$username = $_SESSION['username'];
?>


<script>
(() => {
    const isAdmin = <?= json_encode($username === 'admin') ?>;
    const chatMessages = document.getElementById('chatMessages');
    const chatField = document.getElementById('chatField');
    const sendBtn = document.getElementById('sendBtn');
    const chatBox = document.getElementById('helpChat');
    const toggleBtn = document.getElementById('toggleBtn');
    const chatHeader = document.getElementById('chatHeader');

    function fetchChat() {
        fetch('func/chat_api.php')
            .then(r => r.json())
            .then(data => {
                chatMessages.innerHTML = '';
                data.forEach((msg, i) => {
                    let msgDiv = document.createElement('div');
                    msgDiv.style.marginBottom = '10px';

                    let questionHTML = `<b>${escapeHtml(msg.username)}:</b> ${escapeHtml(msg.question)}`;
                    msgDiv.innerHTML = `<div>${questionHTML}</div>`;

                    if (msg.answer) {
                        let who = msg.answered_by === 'admin' ? 'Admin' : (msg.answered_by === 'bot' ? 'Bot' : '');
                        msgDiv.innerHTML += `<div style="margin-left:10px; color:#c8e6c9;"><i>${who}:</i> ${escapeHtml(msg.answer)}</div>`;
                    } else if (isAdmin) {
                        // Admin controls
                        const adminDiv = document.createElement('div');
                        adminDiv.style.marginTop = '5px';

                        const botBtn = document.createElement('button');
                        botBtn.textContent = 'Bot 🔁';
                        botBtn.style.marginRight = '5px';
                        botBtn.onclick = () => botReply(msg.id);

                        const answerBtn = document.createElement('button');
                        answerBtn.textContent = 'Odpowiedz ✍️';
                        answerBtn.onclick = () => {
                            const reply = prompt('Odpowiedź admina:');
                            if (reply) adminReply(msg.id, reply);
                        };

                        adminDiv.appendChild(botBtn);
                        adminDiv.appendChild(answerBtn);
                        msgDiv.appendChild(adminDiv);
                    }

                    chatMessages.appendChild(msgDiv);
                });
                chatMessages.scrollTop = chatMessages.scrollHeight;
            });
    }

    function sendQuestion() {
        const question = chatField.value.trim();
        if (!question) return;
        fetch('func/chat_api.php', {
            method: 'POST',
            body: JSON.stringify({ question }),
            headers: { 'Content-Type': 'application/json' }
        }).then(() => {
            chatField.value = '';
            fetchChat();
        });
    }

    function adminReply(id, reply) {
        fetch('func/chat_api.php', {
            method: 'POST',
            body: JSON.stringify({ reply, id }),
            headers: { 'Content-Type': 'application/json' }
        }).then(() => fetchChat());
    }

    function botReply(id) {
        fetch('func/chat_api.php', {
            method: 'POST',
            body: JSON.stringify({ botReply: true, id }),
            headers: { 'Content-Type': 'application/json' }
        }).then(() => fetchChat());
    }

    function escapeHtml(text) {
        return text.replace(/[&<>"']/g, function (m) {
            return ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#39;'
            })[m];
        });
    }

    sendBtn.onclick = sendQuestion;
    chatField.addEventListener('keydown', e => {
        if (e.key === 'Enter') sendQuestion();
    });

    toggleBtn.onclick = () => {
        if (chatMessages.style.display === 'none') {
            chatMessages.style.display = 'block';
            document.getElementById('chatInput').style.display = 'flex';
            toggleBtn.textContent = '×';
        } else {
            chatMessages.style.display = 'none';
            document.getElementById('chatInput').style.display = 'none';
            toggleBtn.textContent = '+';
        }
    };

    fetchChat();
    setInterval(fetchChat, 10000);
})();
</script>
