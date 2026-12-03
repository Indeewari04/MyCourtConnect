<?php
session_start();
require_once __DIR__ . "/classes/User.php";

if (!isset($_SESSION['user_id'], $_SESSION['role'])) {
    header("Location: login.php");
    exit;
}

$senderId = $_SESSION['user_id'];
$role = $_SESSION['role'];

$receiver = null;
$error = null;

// Validate ?to= parameter
if (!isset($_GET['to']) || !is_numeric($_GET['to'])) {
    $error = "Invalid receiver ID.";
} else {
    $receiverId = (int)$_GET['to'];
    $receiver = User::getById($receiverId);
    if (!$receiver) {
        $error = "Receiver not found.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Chat | LegalConnect</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<style>
:root {
    --primary: #6c5ce7;
    --primary-gradient: linear-gradient(135deg, #6c5ce7 0%, #8a3ffc 100%);
    --secondary: #a29bfe;
    --dark-bg: #121826;
    --dark-card: #1a2035;
    --dark-border: #2a3047;
    --text-primary: #f8f9fa;
    --text-secondary: #adb5bd;
    --success: #00b894;
    --danger: #ff7675;
    --you-msg: #6c5ce7;
    --other-msg: #2a3047;
    --border-radius: 12px;
    --box-shadow: 0 10px 30px rgba(0, 0, 0, 0.25);
    --transition: all 0.3s ease;
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    background: var(--dark-bg);
    font-family: 'Inter', 'Segoe UI', sans-serif;
    height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 20px;
    color: var(--text-primary);
}

.chat-container {
    width: 100%;
    max-width: 1000px;
    height: 90vh;
    background: var(--dark-card);
    display: flex;
    flex-direction: column;
    border-radius: var(--border-radius);
    box-shadow: var(--box-shadow);
    overflow: hidden;
    border: 1px solid var(--dark-border);
}

.chat-header {
    background: var(--dark-card);
    padding: 16px 24px;
    display: flex;
    align-items: center;
    border-bottom: 1px solid var(--dark-border);
}

.chat-header img {
    width: 48px;
    height: 48px;
    border-radius: 50%;
    object-fit: cover;
    margin-right: 16px;
    border: 2px solid var(--primary);
}

.user-info {
    flex: 1;
}

.user-info h5 {
    margin: 0;
    font-weight: 600;
    color: var(--text-primary);
    font-size: 18px;
}

.user-info p {
    margin: 0;
    color: var(--text-secondary);
    font-size: 14px;
}

.status {
    display: flex;
    align-items: center;
    font-size: 13px;
    color: var(--text-secondary);
    margin-top: 2px;
}

.status-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: var(--success);
    margin-right: 6px;
}

.chat-header a {
    display: inline-flex;
    align-items: center;
    color: var(--text-secondary);
    text-decoration: none;
    padding: 8px 16px;
    border-radius: 8px;
    transition: var(--transition);
    font-weight: 500;
    background: rgba(255, 255, 255, 0.05);
}

.chat-header a:hover {
    background: rgba(255, 255, 255, 0.1);
    color: var(--text-primary);
}

#chat-box {
    flex: 1;
    overflow-y: auto;
    padding: 24px;
    background: var(--dark-bg);
    display: flex;
    flex-direction: column;
    gap: 16px;
    background-image: 
        radial-gradient(circle at 25% 25%, rgba(108, 92, 231, 0.05) 0%, transparent 50%),
        radial-gradient(circle at 75% 75%, rgba(162, 155, 254, 0.05) 0%, transparent 50%);
}

.message {
    display: flex;
    max-width: 75%;
    animation: fadeIn 0.3s ease;
}

@keyframes fadeIn {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
}

.you {
    align-self: flex-end;
}

.other {
    align-self: flex-start;
}

.message-bubble {
    padding: 12px 16px;
    border-radius: 18px;
    position: relative;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
}

.you .message-bubble {
    background: var(--primary-gradient);
    color: white;
    border-bottom-right-radius: 6px;
}

.other .message-bubble {
    background: var(--other-msg);
    color: var(--text-primary);
    border-bottom-left-radius: 6px;
    border: 1px solid var(--dark-border);
}

.timestamp {
    display: block;
    font-size: 11px;
    margin-top: 6px;
    opacity: 0.8;
}

.you .timestamp {
    text-align: right;
}

.chat-input-container {
    padding: 16px 24px;
    background: var(--dark-card);
    border-top: 1px solid var(--dark-border);
    display: flex;
    align-items: center;
}

.chat-input-wrapper {
    display: flex;
    align-items: center;
    background: var(--dark-bg);
    border-radius: 24px;
    padding: 0 16px;
    flex: 1;
    border: 1px solid var(--dark-border);
}

.chat-input-wrapper input {
    flex: 1;
    border: none;
    background: transparent;
    padding: 14px 0;
    outline: none;
    font-size: 15px;
    color: var(--text-primary);
}

.chat-input-wrapper input::placeholder {
    color: var(--text-secondary);
}

.chat-input-wrapper button {
    background: var(--primary-gradient);
    border: none;
    width: 42px;
    height: 42px;
    border-radius: 50%;
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: var(--transition);
    box-shadow: 0 4px 10px rgba(108, 92, 231, 0.3);
}

.chat-input-wrapper button:hover {
    transform: scale(1.05);
    box-shadow: 0 6px 15px rgba(108, 92, 231, 0.4);
}

.error-container {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 40px;
    text-align: center;
    height: 100%;
    background: var(--dark-bg);
}

.error-icon {
    font-size: 48px;
    color: var(--danger);
    margin-bottom: 16px;
}

.error-container h3 {
    color: var(--text-primary);
    margin-bottom: 12px;
}

.error-container p {
    color: var(--text-secondary);
    margin-bottom: 24px;
    max-width: 400px;
}

.error-container a {
    display: inline-flex;
    align-items: center;
    background: var(--primary-gradient);
    color: white;
    text-decoration: none;
    padding: 10px 20px;
    border-radius: 8px;
    font-weight: 500;
    transition: var(--transition);
    box-shadow: 0 4px 10px rgba(108, 92, 231, 0.3);
}

.error-container a:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 15px rgba(108, 92, 231, 0.4);
}

/* Scrollbar styling */
#chat-box::-webkit-scrollbar {
    width: 6px;
}

#chat-box::-webkit-scrollbar-track {
    background: transparent;
}

#chat-box::-webkit-scrollbar-thumb {
    background: var(--dark-border);
    border-radius: 3px;
}

#chat-box::-webkit-scrollbar-thumb:hover {
    background: var(--primary);
}

/* Message animations */
.message {
    opacity: 0;
    animation: messageAppear 0.3s ease forwards;
}

@keyframes messageAppear {
    from {
        opacity: 0;
        transform: translateY(10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.you .message-bubble {
    animation: youMessageAppear 0.3s ease forwards;
}

@keyframes youMessageAppear {
    from {
        opacity: 0;
        transform: translateX(20px);
    }
    to {
        opacity: 1;
        transform: translateX(0);
    }
}

.other .message-bubble {
    animation: otherMessageAppear 0.3s ease forwards;
}

@keyframes otherMessageAppear {
    from {
        opacity: 0;
        transform: translateX(-20px);
    }
    to {
        opacity: 1;
        transform: translateX(0);
    }
}

/* Responsive adjustments */
@media (max-width: 768px) {
    body {
        padding: 10px;
        height: auto;
    }
    
    .chat-container {
        height: 95vh;
        border-radius: 12px;
    }
    
    .chat-header {
        padding: 12px 16px;
    }
    
    #chat-box {
        padding: 16px;
    }
    
    .message {
        max-width: 85%;
    }
    
    .chat-input-container {
        padding: 12px 16px;
    }
}

/* Typing indicator */
.typing-indicator {
    display: inline-flex;
    align-items: center;
    padding: 8px 12px;
    background: var(--other-msg);
    border-radius: 18px;
    margin-bottom: 8px;
    border: 1px solid var(--dark-border);
}

.typing-dot {
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: var(--text-secondary);
    margin: 0 2px;
    animation: typingAnimation 1.4s infinite ease-in-out;
}

.typing-dot:nth-child(1) {
    animation-delay: 0s;
}

.typing-dot:nth-child(2) {
    animation-delay: 0.2s;
}

.typing-dot:nth-child(3) {
    animation-delay: 0.4s;
}

@keyframes typingAnimation {
    0%, 60%, 100% {
        transform: translateY(0);
    }
    30% {
        transform: translateY(-5px);
    }
}
</style>
</head>
<body>
<div class="chat-container">
    <?php if($error): ?>
        <!-- Error state -->
        <div class="error-container">
            <div class="error-icon">
                <i class="fas fa-exclamation-circle"></i>
            </div>
            <h3>Unable to start chat</h3>
            <p><?= htmlspecialchars($error) ?></p>
            <a href="<?= ($role === 'lawyer') ? 'lawyer_dashboard.php' : 'client_dashboard.php' ?>">
                <i class="fas fa-arrow-left me-2"></i> Return to Dashboard
            </a>
        </div>
    <?php else: ?>
        <!-- Chat Header -->
        <div class="chat-header">
            <img src="https://ui-avatars.com/api/?name=<?= urlencode($receiver->fullName) ?>&background=6c5ce7&color=fff" alt="Avatar">
            <div class="user-info">
                <h5><?= htmlspecialchars($receiver->fullName) ?></h5>
                <div class="status">
                    <span class="status-dot"></span>
                    <span>Online</span>
                </div>
            </div>
            <a href="<?= ($role === 'lawyer') ? 'lawyer_dashboard.php' : 'client_dashboard.php' ?>">
                <i class="fas fa-arrow-left me-2"></i> Back
            </a>
        </div>

        <!-- Messages -->
        <div id="chat-box"></div>

        <!-- Input -->
        <form id="chatForm" class="chat-input-container">
            <div class="chat-input-wrapper">
                <input type="text" id="message" placeholder="Type your message..." required>
                <button type="submit" id="send-button">
                    <i class="fas fa-paper-plane"></i>
                </button>
            </div>
        </form>
    <?php endif; ?>
</div>

<?php if(!$error): ?>
<script>
function loadMessages() {
    let params = {
        <?php if($role === 'lawyer'): ?>
        lawyer_id: <?= $senderId ?>,
        client_id: <?= $receiverId ?>,
        <?php else: ?>
        lawyer_id: <?= $receiverId ?>,
        client_id: <?= $senderId ?>,
        <?php endif; ?>
    };

    $.get("get_messages.php", params, function(data) {
        let html = "";
        data.forEach(msg => {
            const isYou = msg.sender_role === "<?= $role ?>";
            const time = new Date(msg.created_at).toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'});
            
            html += `
                <div class="message ${isYou ? 'you' : 'other'}">
                    <div class="message-bubble">
                        ${msg.message}
                        <span class="timestamp">${time}</span>
                    </div>
                </div>
            `;
        });
        $("#chat-box").html(html);
        $("#chat-box").scrollTop($("#chat-box")[0].scrollHeight);
    }, "json").fail(function() {
        console.error("Failed to load messages");
    });
}

$("#chatForm").submit(function(e) {
    e.preventDefault();
    let message = $("#message").val().trim();
    if(!message) return;

    // Add sending animation
    $("#send-button").html('<i class="fas fa-circle-notch fa-spin"></i>');
    
    let params = { message: message };
    <?php if($role === 'lawyer'): ?>
    params.lawyer_id = <?= $senderId ?>;
    params.client_id = <?= $receiverId ?>;
    <?php else: ?>
    params.lawyer_id = <?= $receiverId ?>;
    params.client_id = <?= $senderId ?>;
    <?php endif; ?>

    $.post("send_message.php", params, function(response) {
        $("#send-button").html('<i class="fas fa-paper-plane"></i>');
        
        if (response.success) {
            $("#message").val("");
            loadMessages();
        } else {
            alert("Error: " + response.error);
        }
    }, "json").fail(function() {
        $("#send-button").html('<i class="fas fa-paper-plane"></i>');
        alert("Failed to send message. Please try again.");
    });
});

// Load messages every 2 seconds
setInterval(loadMessages, 2000);
loadMessages();

// Focus input field on load
$(document).ready(function() {
    $("#message").focus();
});
</script>
<?php endif; ?>
</body>
</html>