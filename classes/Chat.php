<?php
session_start();
require_once "User.php";

if (!isset($_SESSION['user_id'], $_SESSION['role'])) {
    header("Location: login.php");
    exit;
}

$senderId = $_SESSION['user_id'];
$role = $_SESSION['role'];

if (!isset($_GET['to']) || !is_numeric($_GET['to'])) die("Invalid receiver ID");
$receiverId = (int)$_GET['to'];

$receiver = User::getById($receiverId);
if (!$receiver) die("Receiver not found");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Chat with <?= htmlspecialchars($receiver->fullName) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<style>
body {
    background: #e5ddd5;
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
}

/* Header */
.chat-header {
    background: #075E54;
    color: white;
    padding: 15px 20px;
    border-radius: 10px 10px 0 0;
    display: flex;
    align-items: center;
}
.chat-header img {
    width: 50px;
    height: 50px;
    border-radius: 50%;
    margin-right: 15px;
    object-fit: cover;
}
.chat-header h5 { margin: 0; font-weight: 600; }
.chat-header a {
    margin-left: auto;
    color: white;
    text-decoration: none;
    font-size: 1.1rem;
}

/* Chat Box */
#chat-box {
    height: 400px;
    overflow-y: auto;
    padding: 15px;
    background: #fff;
}
.message {
    margin: 8px 0;
    padding: 10px 15px;
    border-radius: 18px;
    max-width: 70%;
    display: inline-block;
}
.you { background: #dcf8c6; margin-left: auto; text-align: right; }
.other { background: #fff; border: 1px solid #ddd; text-align: left; }
.timestamp { display: block; font-size: 0.75rem; color: #888; margin-top: 2px; }

/* Input Form */
#chatForm {
    display: flex;
    gap: 10px;
    margin-top: 10px;
}
#chatForm input {
    flex: 1;
    border-radius: 20px;
    padding: 10px 15px;
}
#chatForm button {
    border-radius: 50%;
    width: 45px;
    height: 45px;
    padding: 0;
    background: #25D366;
    border: none;
    color: white;
    font-size: 1.2rem;
}
</style>
</head>
<body>
<div class="container py-4">

    <!-- Chat Header -->
    <div class="chat-header">
        <img src="https://ui-avatars.com/api/?name=<?= urlencode($receiver->fullName) ?>&background=0D8ABC&color=fff" alt="Avatar">
        <h5><?= htmlspecialchars($receiver->fullName) ?> (<?= $receiver->role ?>)</h5>
        <a href="lawyer_dashboard.php" title="Back to Dashboard">&larr; Dashboard</a>
    </div>

    <!-- Chat Box -->
    <div id="chat-box" class="mt-2"></div>

    <!-- Input -->
    <form id="chatForm">
        <input type="text" id="message" placeholder="Type a message..." required>
        <button type="submit">&#9658;</button>
    </form>
</div>

<script>
function loadMessages() {
    let params = {
        <?php if($role === 'lawyer'): ?>
        lawyer_id: <?= $senderId ?>,
        client_id: <?= $receiverId ?>
        <?php else: ?>
        lawyer_id: <?= $receiverId ?>,
        client_id: <?= $senderId ?>
        <?php endif; ?>
    };

    $.get("get_messages.php", params, function(data) {
        let html = "";
        data.forEach(msg => {
            let cssClass = (msg.sender === "<?= $role ?>") ? 'you' : 'other';
            html += `<div class="message ${cssClass}">${msg.message}<span class="timestamp">${msg.created_at}</span></div>`;
        });
        $("#chat-box").html(html);
        $("#chat-box").scrollTop($("#chat-box")[0].scrollHeight);
    }, "json");
}

$("#chatForm").submit(function(e) {
    e.preventDefault();
    let message = $("#message").val().trim();
    if(!message) return;

    let params = { message: message };
    <?php if($role === 'lawyer'): ?>
    params.lawyer_id = <?= $senderId ?>;
    params.client_id = <?= $receiverId ?>;
    <?php else: ?>
    params.lawyer_id = <?= $receiverId ?>;
    params.client_id = <?= $senderId ?>;
    <?php endif; ?>

    $.post("send_message.php", params, function(response) {
        if (response.success) {
            $("#message").val("");
            loadMessages();
        } else {
            alert("Error: " + response.error);
        }
    }, "json");
});

// Refresh messages every 2s
setInterval(loadMessages, 2000);
loadMessages();
</script>
</body>
</html>
