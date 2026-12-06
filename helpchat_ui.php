<?php
session_start();
if (!isset($_SESSION['username'])) {
    header('Location: login.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <title>uDantego.pl - Czat Pomocy</title>
    <style>
        body {
            margin: 0;
            background: #1e1e1e;
            color: white;
            font-family: sans-serif;
            font-size: 14px;
        }
        #chat {
            height: 400px;
            overflow-y: auto;
            padding: 10px;
        }
        #questionForm {
            display: flex;
            border-top: 1px solid #333;
        }
        #questionInput {
            flex: 1;
            padding: 10px;
            border: none;
            background: #2a2a2a;
            color: white;
        }
        #sendBtn {
            background: #e74c3c;
            color: white;
            border: none;
            padding: 10px;
            cursor: pointer;
        }
        .message {
            margin-bottom: 10px;
        }
        .reply {
            color: #8bc34a;
        }
    </style>
</head>
<body>

<div id="chat">Wczytywanie...</div>

<form id="questionForm">
    <input type="text" id="questionInput" placeholder="Zadaj pytanie...">
    <button type="submit" id="sendBtn">Wyślij</button>
</form>

<script>
function loadChat() {
    fetch('helpchat.php')
        .then(res => res.json())
        .then(data => {
            const chatDiv = document.getElementById('chat');
            chatDiv.innerHTML = '';
            data.forEach(entry => {
                const msg = document.createElement('div');
                msg.className = 'message';
                msg.innerHTML = `<strong>${entry.username}:</strong> ${entry.question}`;
                if (entry.answer) {
                    msg.innerHTML += `<br><span class="reply"><strong>${entry.answered_by}:</strong> ${entry.answer}</span>`;
                }
                chatDiv.appendChild(msg);
            });
            chatDiv.scrollTop = chatDiv.scrollHeight;
        });
}

document.getElementById('questionForm').addEventListener('submit', e => {
    e.preventDefault();
    const input = document.getElementById('questionInput');
    const question = input.value.trim();
    if (!question) return;

    fetch('helpchat.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({ question })
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            input.value = '';
            loadChat();
        }
    });
});

loadChat();
setInterval(loadChat, 10000);
</script>

</body>
</html>
