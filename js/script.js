let receiverId = null;
let lastMessageId = 0;
let typingTimer = null;
let editingMessageId = null;
let replyMessageId = null;
let lastMessageCount = 0;

const messageSearch = document.getElementById("messageSearch");
const searchPrev = document.getElementById("searchPrev");
const searchNext = document.getElementById("searchNext");

let searchResults = [];
let currentSearchIndex = -1;

const usersList = document.getElementById("usersList");
const messages = document.getElementById("messages");
const messageInput = document.getElementById("message");
const chatName = document.getElementById("chatName");
const status = document.getElementById("status");
const themeBtn = document.getElementById("themeBtn");
const search = document.getElementById("searchUser");
const sendBtn = document.getElementById("sendBtn");
const typingBox = document.getElementById("typing");

const emojiBtn = document.getElementById("emojiBtn");
const sendBox = document.querySelector(".send-box");

const fileBtn = document.getElementById("fileBtn");
const fileInput = document.getElementById("fileInput");

/* EMOJI */

if (emojiBtn && sendBox) {
    const emojiPanel = document.createElement("div");
    emojiPanel.className = "emoji-panel hidden";

    const emojis = [
        "😀","😁","😂","🤣","😊","😍","🥰","😘",
        "😉","😎","🤔","😢","😭","😡","😱","😴",
        "👍","👎","👏","🙏","🎉","🔥","💯","❤️",
        "💙","💚","💛","🖤","🤍","💜","😇","🤖"
    ];

    emojis.forEach(emoji => {
        const span = document.createElement("span");
        span.textContent = emoji;

        span.onclick = () => {
            messageInput.value += emoji;
            messageInput.focus();
        };

        emojiPanel.appendChild(span);
    });

    sendBox.appendChild(emojiPanel);

    emojiBtn.onclick = function(e) {
        e.preventDefault();
        e.stopPropagation();
        emojiPanel.classList.toggle("hidden");
    };

    document.addEventListener("click", function(e) {
        if (!emojiPanel.contains(e.target) && !emojiBtn.contains(e.target)) {
            emojiPanel.classList.add("hidden");
        }
    });
}

/* FILES */

if (fileBtn && fileInput) {
    fileBtn.onclick = function(e) {
        e.preventDefault();

        if (receiverId == null) {
            alert("Оберіть користувача");
            return;
        }

        fileInput.click();
    };

    fileInput.onchange = function() {
        if (fileInput.files.length > 0) {
            sendMessage();
        }
    };
}

/* USERS */

loadUsers();

function loadUsers() {
    fetch("ajax/loadUsers.php?t=" + Date.now())
        .then(r => r.text())
        .then(html => {
            usersList.innerHTML = html;
            addUserEvents();
            filterUsers();
            updateChatStatus();
        });
}

function addUserEvents() {
    document.querySelectorAll(".user").forEach(user => {
        if (user.dataset.id == receiverId) {
            user.classList.add("active");
        }

        user.onclick = function () {
            document.querySelectorAll(".user").forEach(u => {
                u.classList.remove("active");
            });

            this.classList.add("active");

            receiverId = this.dataset.id;
            lastMessageId = 0;
            lastMessageCount = 0;
            replyMessageId = null;
            editingMessageId = null;

            messages.innerHTML = "";
            clearReplyBox();

            chatName.innerText = this.querySelector(".username").innerText;

            updateChatStatus();
            loadMessages();
            loadTyping();
        };
    });
}

function updateChatStatus() {
    if (!status) return;

    if (receiverId == null) {
        status.innerHTML = "Offline";
        return;
    }

    const activeUser = document.querySelector(
        `.user[data-id="${receiverId}"]`
    );

    if (!activeUser) return;

    const userStatus = activeUser.querySelector(".last-message");

    if (userStatus) {
        status.innerHTML = userStatus.innerHTML;
    }
}

/* SEARCH */

if (search) {
    search.addEventListener("input", filterUsers);
}

function filterUsers() {
    if (!search) return;

    const value = search.value.toLowerCase();

    document.querySelectorAll(".user").forEach(user => {
        user.style.display =
            user.innerText.toLowerCase().includes(value)
                ? "flex"
                : "none";
    });
}

/* MESSAGES */

function escapeHtml(text) {
    const div = document.createElement("div");
    div.textContent = text || "";
    return div.innerHTML;
}

function shortText(text) {
    if (!text) return "";

    if (text.length > 70) {
        return text.substring(0, 70) + "...";
    }

    return text;
}

function messageTemplate(msg) {

    const className = msg.mine ? "my" : "friend";

    const edited = msg.edited
        ? "<span class='edited'>(ред.)</span>"
        : "";

    const replyBlock = msg.reply_message
        ? `
            <div class="reply-preview">
                <div class="reply-author">
                    ${
                       msg.reply_mine
                        ? "Ви"
                        : escapeHtml(msg.reply_username || "Користувач")
                    }
                </div>
                <div class="reply-text">
                    ${escapeHtml(shortText(msg.reply_message))}
                </div>
            </div>
        `
        : "";

    const imageBlock = msg.image_path
        ? `
            <div class="message-image">
                <img src="${escapeHtml(msg.image_path)}" alt="Фото">
            </div>
        `
        : "";

    const fileBlock = msg.file_path
        ? `
            <a class="message-file"
               href="${escapeHtml(msg.file_path)}"
               target="_blank"
               download>
                <i class="bi bi-paperclip"></i>
                <span>${escapeHtml(msg.file_name || "Файл")}</span>
            </a>
        `
        : "";

    const reactionBlock = msg.reaction
        ? `
            <div class="message-reaction">
                ${escapeHtml(msg.reaction)}
            </div>
        `
        : "";

    let actions = "";

    if (msg.mine) {
        actions = `
            <div class="message-actions">

                <button
                    class="action-btn"
                    onclick="editMessage(${msg.id})"
                    title="Редагувати">
                    <i class="bi bi-pencil"></i>
                </button>

                <button
                    class="action-btn"
                    onclick="deleteMessage(${msg.id})"
                    title="Видалити">
                    <i class="bi bi-trash"></i>
                </button>

            </div>
        `;
    } else {
        actions = `
            <div class="message-actions friend-actions">

                <button
                    class="action-btn"
                    onclick="replyToMessage(${msg.id})"
                    title="Відповісти">
                    <i class="bi bi-reply"></i>
                </button>

            </div>

            <div class="quick-reactions">
                <span onclick="reactMessage(event, ${msg.id}, '❤️')">❤️</span>
                <span onclick="reactMessage(event, ${msg.id}, '😂')">😂</span>
                <span onclick="reactMessage(event, ${msg.id}, '👍')">👍</span>
                <span onclick="reactMessage(event, ${msg.id}, '😮')">😮</span>
                <span onclick="reactMessage(event, ${msg.id}, '😢')">😢</span>
                <span onclick="reactMessage(event, ${msg.id}, '🔥')">🔥</span>
            </div>
        `;
    }

    return `
        <div class="message ${className}" data-id="${msg.id}">

            ${actions}

            ${replyBlock}

            <div class="message-text">
                ${escapeHtml(msg.message)}
            </div>

            ${imageBlock}

            ${fileBlock}

            <div class="message-time">
                ${msg.time} ${edited}
            </div>

            ${reactionBlock}

        </div>
    `;
}

function loadMessages() {

    if (receiverId == null) return;

    fetch(
        "ajax/loadMessages.php?receiver=" +
        receiverId +
        "&t=" +
        Date.now()
    )
    .then(r => r.json())
    .then(list => {

        const serverIds = list.map(m => String(m.id));

        document.querySelectorAll(".message").forEach(block => {

            if (!serverIds.includes(block.dataset.id)) {
                block.remove();
            }

        });

        list.forEach(msg => {

            const old = document.querySelector(
                `.message[data-id="${msg.id}"]`
            );

            const html = messageTemplate(msg);

            if (!old) {

                messages.insertAdjacentHTML("beforeend", html);

            } else {

                const oldText =
                    old.querySelector(".message-text").innerText;

                const oldEdited =
                    old.querySelector(".edited") !== null;

                const oldReaction =
                    old.querySelector(".message-reaction")
                        ? old.querySelector(".message-reaction").innerText
                        : "";

                const newReaction = msg.reaction ? msg.reaction : "";

                const oldReply =
                    old.querySelector(".reply-preview")
                        ? old.querySelector(".reply-preview").innerText
                        : "";

                const newReply = msg.reply_message
                    ? (
                      msg.reply_mine
                        ? "Ви"
                        : (msg.reply_username || "Користувач")
                      ) + shortText(msg.reply_message)
                 : "";

                const oldImage =
                    old.querySelector(".message-image img")
                        ? old.querySelector(".message-image img").getAttribute("src")
                        : "";

                const newImage = msg.image_path ? msg.image_path : "";

                const oldFile =
                    old.querySelector(".message-file")
                        ? old.querySelector(".message-file").getAttribute("href")
                        : "";

                const newFile = msg.file_path ? msg.file_path : "";

                if (
                    oldText !== msg.message ||
                    oldEdited !== msg.edited ||
                    oldReaction !== newReaction ||
                    oldReply.replace(/\s/g, "") !== newReply.replace(/\s/g, "") ||
                    oldImage !== newImage ||
                    oldFile !== newFile
                ) {

                    old.outerHTML = html;

                }

            }

        });

        if (list.length > 0) {
            lastMessageId = list[list.length - 1].id;
        } else {
            lastMessageId = 0;
        }

        if (list.length > lastMessageCount) {
            messages.scrollTop = messages.scrollHeight;
        }

        lastMessageCount = list.length;

    });

}

function refreshMessage(id) {
    loadMessages();
}

/* REPLY */

function replyToMessage(id) {
    const message = document.querySelector(
        `.message[data-id="${id}"]`
    );

    if (!message) return;

    const text = message.querySelector(".message-text").innerText;

    replyMessageId = id;
    editingMessageId = null;

    showReplyBox(text);
    messageInput.focus();
}

function showReplyBox(text) {
    clearReplyBox();

    const box = document.createElement("div");
    box.className = "reply-box";
    box.id = "replyBox";

    box.innerHTML = `
        <div>
            <strong>Відповідь на повідомлення</strong>
            <div>${escapeHtml(shortText(text))}</div>
        </div>

        <button onclick="cancelReply()" title="Скасувати">
            <i class="bi bi-x-lg"></i>
        </button>
    `;

    sendBox.insertBefore(box, messageInput);
}

function clearReplyBox() {
    const old = document.getElementById("replyBox");

    if (old) {
        old.remove();
    }
}

function cancelReply() {
    replyMessageId = null;
    clearReplyBox();
}

/* REACTIONS */

function reactMessage(event, id, reaction) {
    event.preventDefault();
    event.stopPropagation();

    const fd = new FormData();

    fd.append("id", id);
    fd.append("reaction", reaction);

    fetch("ajax/reactMessage.php", {
        method: "POST",
        body: fd
    })
    .then(r => r.text())
    .then(result => {

        if (result.trim() !== "OK") {
            alert("Помилка реакції");
            return;
        }

        document.querySelectorAll(".reaction-panel").forEach(panel => {
            panel.classList.add("hidden");
        });

        loadMessages();

    });
}

/* SEND / EDIT */

sendBtn.onclick = sendMessage;

function sendMessage() {
    if (receiverId == null) {
        alert("Оберіть користувача");
        return;
    }

    const text = messageInput.value.trim();

    const selectedFile =
        fileInput && fileInput.files.length > 0
            ? fileInput.files[0]
            : null;

    if (text === "" && selectedFile === null) return;

    const fd = new FormData();
    fd.append("message", text);

    if (selectedFile !== null) {
        fd.append("file", selectedFile);
    }

    if (editingMessageId !== null) {
        const id = editingMessageId;

        fd.append("id", id);

        fetch("ajax/editMessage.php", {
            method: "POST",
            body: fd
        })
        .then(r => r.text())
        .then(result => {
            if (result.trim() !== "OK") {
                alert("Помилка редагування");
                return;
            }

            const oldMessage = document.querySelector(
                `.message[data-id="${id}"]`
            );

            if (oldMessage) {
                oldMessage.querySelector(".message-text").textContent = text;

                const time = oldMessage.querySelector(".message-time");

                if (time && !time.querySelector(".edited")) {
                    time.insertAdjacentHTML(
                        "beforeend",
                        " <span class='edited'>(ред.)</span>"
                    );
                }
            }

            refreshMessage(id);

            editingMessageId = null;
            replyMessageId = null;

            messageInput.value = "";

            if (fileInput) {
                fileInput.value = "";
            }

            messageInput.style.background = "";
            messageInput.placeholder = "Напишіть повідомлення...";

            clearReplyBox();
            loadUsers();
        });

        return;
    }

    fd.append("receiver", receiverId);

    if (replyMessageId !== null) {
        fd.append("reply_to", replyMessageId);
    }

    fetch("ajax/send.php", {
        method: "POST",
        body: fd
    })
    .then(() => {
        messageInput.value = "";

        if (fileInput) {
            fileInput.value = "";
        }

        replyMessageId = null;

        clearReplyBox();
        setTyping(0);
        loadMessages();
        loadUsers();
    });
}

/* EDIT */

function editMessage(id) {
    const message = document.querySelector(
        `.message[data-id="${id}"]`
    );

    if (!message) return;

    const text = message.querySelector(".message-text").innerText;

    editingMessageId = id;
    replyMessageId = null;

    clearReplyBox();

    messageInput.value = text;
    messageInput.focus();
    messageInput.placeholder = "Редагування повідомлення...";
}

/* DELETE */

function deleteMessage(id) {

    if (!confirm("Видалити повідомлення?")) return;

    const fd = new FormData();
    fd.append("id", id);

    fetch("ajax/deleteMessage.php", {
        method: "POST",
        body: fd
    })
    .then(r => r.text())
    .then(result => {

        if (result.trim() !== "OK") {
            alert("Помилка видалення");
            return;
        }

        const message = document.querySelector(
            '.message[data-id="' + id + '"]'
        );

        if (message) {
            message.remove();
        }

        loadUsers();

    });

}

/* ENTER + TYPING */

messageInput.addEventListener("keydown", function(e) {
    setTyping(1);

    clearTimeout(typingTimer);

    typingTimer = setTimeout(function() {
        setTyping(0);
    }, 1500);

    if (e.key === "Enter") {
        e.preventDefault();
        sendMessage();
    }
});

function setTyping(status) {
    const fd = new FormData();
    fd.append("typing", status);

    fetch("ajax/typing.php", {
        method: "POST",
        body: fd
    });
}

function loadTyping() {
    if (receiverId == null) return;

    fetch("ajax/getTyping.php?receiver=" + receiverId + "&t=" + Date.now())
        .then(r => r.text())
        .then(text => {
            typingBox.innerHTML = text;
        });
}

/* DARK MODE */

if (localStorage.getItem("theme") === "dark") {
    document.body.classList.add("dark");
    themeBtn.innerHTML = '<i class="bi bi-sun"></i>';
}

themeBtn.onclick = function() {
    document.body.classList.toggle("dark");

    if (document.body.classList.contains("dark")) {
        localStorage.setItem("theme", "dark");
        themeBtn.innerHTML = '<i class="bi bi-sun"></i>';
    } else {
        localStorage.setItem("theme", "light");
        themeBtn.innerHTML = '<i class="bi bi-moon"></i>';
    }
};

/* ACTIVITY */

function updateActivity() {
    fetch("ajax/updateActivity.php?t=" + Date.now());
}

setInterval(function() {
    loadMessages();
    loadTyping();
}, 1000);

setInterval(loadUsers, 7000);
setInterval(updateActivity, 30000);

updateActivity();

/* PIN CHAT */

function togglePin(event, userId) {

    event.stopPropagation();

    const fd = new FormData();
    fd.append("user_id", userId);

    fetch("ajax/togglePin.php", {
        method: "POST",
        body: fd
    })
    .then(r => r.text())
    .then(result => {

        if (
            result.trim() === "PINNED" ||
            result.trim() === "UNPINNED"
        ) {
            loadUsers();
        } else {
            alert("Помилка закріплення");
        }

    });
}

/* SEARCH MESSAGES */

if (messageSearch) {
    messageSearch.addEventListener("input", searchMessages);
}

if (searchNext) {
    searchNext.onclick = function(e) {
        e.preventDefault();
        moveSearch(1);
    };
}

if (searchPrev) {
    searchPrev.onclick = function(e) {
        e.preventDefault();
        moveSearch(-1);
    };
}

function searchMessages() {
    const query = messageSearch.value.trim().toLowerCase();

    document.querySelectorAll(".message").forEach(msg => {
        msg.classList.remove("search-match");
        msg.classList.remove("search-current");
    });

    searchResults = [];
    currentSearchIndex = -1;

    if (query === "") return;

    document.querySelectorAll(".message").forEach(msg => {
        const textBlock = msg.querySelector(".message-text");
        const fileBlock = msg.querySelector(".message-file span");

        const text = textBlock
            ? textBlock.innerText.toLowerCase()
            : "";

        const fileName = fileBlock
            ? fileBlock.innerText.toLowerCase()
            : "";

        if (text.includes(query) || fileName.includes(query)) {
            msg.classList.add("search-match");
            searchResults.push(msg);
        }
    });

    if (searchResults.length > 0) {
        currentSearchIndex = 0;
        focusSearchResult();
    }
}

function moveSearch(direction) {
    if (searchResults.length === 0) return;

    currentSearchIndex += direction;

    if (currentSearchIndex >= searchResults.length) {
        currentSearchIndex = 0;
    }

    if (currentSearchIndex < 0) {
        currentSearchIndex = searchResults.length - 1;
    }

    focusSearchResult();
}

function focusSearchResult() {
    document.querySelectorAll(".message").forEach(msg => {
        msg.classList.remove("search-current");
    });

    const current = searchResults[currentSearchIndex];

    if (!current) return;

    current.classList.add("search-current");

    current.scrollIntoView({
        behavior: "smooth",
        block: "center"
    });
}