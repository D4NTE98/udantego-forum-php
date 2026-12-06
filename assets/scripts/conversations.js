document.addEventListener("DOMContentLoaded", function () {
    const messageForm = document.getElementById("message-form");
    const messageInput = document.getElementById("message-input");
    const conversationId = new URLSearchParams(window.location.search).get('conversation_id');
    const userId = 1; // Pobierz z sesji PHP
    const typingIndicator = document.getElementById("typing-indicator");

    // ✅ Wysyłanie wiadomości
    if (messageForm) {
        messageForm.addEventListener("submit", function (e) {
            e.preventDefault();
            let message = messageInput.value.trim();

            if (!message) return;

            fetch('func/send_message.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `conversation_id=${conversationId}&message=${encodeURIComponent(message)}`
            }).then(response => response.text()).then(() => {
                messageInput.value = '';
            });
        });
    }

    // ✅ Wskaźnik "użytkownik pisze..."
    if (messageInput) {
        messageInput.addEventListener("input", function () {
            fetch('func/update_typing.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `conversation_id=${conversationId}&user_id=${userId}&typing=1`
            });

            setTimeout(() => {
                fetch('func/update_typing.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: `conversation_id=${conversationId}&user_id=${userId}&typing=0`
                });
            }, 2000);
        });
    }

    function checkTypingStatus() {
        fetch(`func/check_typing.php?conversation_id=${conversationId}&user_id=${userId}`)
            .then(response => response.json())
            .then(data => {
                if (typingIndicator) {
                    typingIndicator.style.display = data.typing ? "block" : "none";
                }
            });
    }

    setInterval(checkTypingStatus, 2000);

    // ✅ Tworzenie nowej konwersacji
    const startButton = document.getElementById("start-new-conversation");

    if (startButton) {
        startButton.addEventListener("click", function () {
            const titleElement = document.getElementById("conversation-title");
            const receiverElement = document.getElementById("receiver-id");
            const messageElement = document.getElementById("conversation-message");

            if (!titleElement || !receiverElement || !messageElement) {
                console.error("Brakuje jednego z wymaganych pól formularza!");
                return;
            }

            const title = titleElement.value.trim();
            const receiver_id = receiverElement.value.trim();
            const message = messageElement.value.trim();

            if (!title || !receiver_id || !message) {
                alert("Wypełnij wszystkie pola!");
                return;
            }

            fetch("func/conversations_create.php", {
                method: "POST",
                headers: { "Content-Type": "application/x-www-form-urlencoded" },
                body: `title=${encodeURIComponent(title)}&receiver_id=${encodeURIComponent(receiver_id)}&message=${encodeURIComponent(message)}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    window.location.href = `conversations.php?conversation_id=${data.conversation_id}`;
                } else {
                    alert("Błąd: " + data.error);
                }
            })
            .catch(error => console.error("Błąd:", error));
        });
    }
});
