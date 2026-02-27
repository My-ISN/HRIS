<?php

use App\Models\SystemModel;

$SystemModel = new SystemModel();

$xin_system = $SystemModel->where('setting_id', 1)->first();
?>

<div class="card" id="chatbox">
    <div class="card-body d-flex flex-column-reverse" id="chatHistory" style="overflow-y: scroll;">

    </div>
    <div class="card-footer d-flex flex-row">
        <div class="form-control" contenteditable id="chatInput" style="height: auto; max-height: 50vh; overflow-y: scroll;"></div>
        <button type="button" class="btn btn-primary text-nowrap ml-1" id="sendMessage">
            <i data-feather="send"></i>
        </button>
    </div>
</div>

<script src="<?= base_url() ?>/assets/js/plugins/prism-full.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/showdown/2.1.0/showdown.min.js" integrity="sha512-LhccdVNGe2QMEfI3x4DVV3ckMRe36TfydKss6mJpdHjNFiV07dFpS2xzeZedptKZrwxfICJpez09iNioiSZ3hA==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
<script>
    let chatInputEl = document.getElementById("chatInput");
    let chatHistoryEl = document.getElementById("chatHistory");
    let sendMessageEl = document.getElementById("sendMessage");

    let loopDelayMS = 500;
    
    function toHTMLEntities(str) {
        return str.replace(/[^\x00-\x7F\s\xA0]/ugm, s => "&#" + s.codePointAt(0) + ";");
    }

    function chatMessage(id, message, userId, firstName, lastName, pfp, timestamp) {
        let chatContainerEl = document.createElement('div');
        let chatBodyEl = document.createElement('div');
        let detailsEl = document.createElement('div');
        let pfpEl = document.createElement('img');
        let nameEl = document.createElement('h5');
        let deleteLinkEl = document.createElement('a');
        let deleteIconEl = document.createElement('i');
        let dateTimeEl = document.createElement('span');
        let msgDOMEl = document.createElement('div');
        let shadowDOM = msgDOMEl.attachShadow({ mode: "open" });

        let date = new Date(+timestamp * 1000);

        chatContainerEl.className = "card d-flex flex-row p-3 m-1";
        chatContainerEl.id = id;
        
        deleteLinkEl.className = "d-none";
        deleteIconEl.className = "far fa-trash-alt text-danger";

        nameEl.innerText = `${firstName} ${lastName}`.trimEnd();
        dateTimeEl.innerText = `${date.getDate().toString().padStart(2, '0')}-${(date.getMonth() + 1).toString().padStart(2, '0')}-${date.getFullYear()} ${date.getHours().toString().padStart(2, '0')}:${date.getMinutes().toString().padStart(2, '0')}:${date.getSeconds().toString().padStart(2, '0')}`;

        let converter = new showdown.Converter();
        shadowDOM.innerHTML = converter.makeHtml(message);
        shadowDOM.innerHTML += `
            <link rel="stylesheet" href="<?= base_url() ?>/assets/css/plugins/prism-one-light.css" />
            <style>
                h1, h2, h3, h4, h5, h6 {
                    font-weight: 500;
                }

                p {
                    margin: 6px 0;
                }
                
                code {
                    font-family: "Consolas", monospace !important;
                }
            </style>
        `
        
        Prism.highlightAllUnder(shadowDOM);
        
        chatBodyEl.style.width = "100%";
        chatBodyEl.style.overflow = "auto";
        
        chatContainerEl.style.display = "flex";
        chatContainerEl.style.flexDirection = "row";
        
        dateTimeEl.style.display = "inline-block";
        dateTimeEl.style.fontSize = "8pt";
        dateTimeEl.style.marginLeft = "4px";
        dateTimeEl.style.color = "#6c757d";
        nameEl.style.display = "inline-block";
        nameEl.style.margin = 0;
        
        pfpEl.src = `<?= site_url('uploads/users/thumb/') ?>${pfp}`;
        pfpEl.style.width = "40px";
        pfpEl.style.height = "40px";
        pfpEl.style.borderRadius = "50%";
        pfpEl.style.marginRight = "10px";
        
        deleteLinkEl.style.marginLeft = "8px";
        
        deleteLinkEl.onclick = () => {
            if (!confirm("yakin?")) {
                return;
            }
            
            fetch(`<?= site_url('erp/chat/yeet/') ?>${id}`, {
                method: "get",
            }).then((_) => {
                getUnread();
            })
        }
        
        chatContainerEl.onmouseenter = () => {
            deleteLinkEl.className = "";
        }
        
        chatContainerEl.onmouseleave = () => {
            deleteLinkEl.className = "d-none";
        }
        
        chatContainerEl.append(pfpEl, chatBodyEl);
        chatBodyEl.append(detailsEl, msgDOMEl);
        detailsEl.append(nameEl, dateTimeEl, deleteLinkEl);
        
        if (userId == "<?= session()->get('sup_username')["sup_user_id"] ?>")
        deleteLinkEl.append(deleteIconEl);

        return chatContainerEl;
    }

    function getAll() {
        fetch("<?= site_url("erp/chat/list/") . $comrade_id ?>", {
            method: "get",
        }).then((response) => {
            return response.json()
        }).then((json) => {
            json.forEach((chatItem) => {
                if (chatItem.yeeted_at != null) return;
                chatHistoryEl.prepend(chatMessage(chatItem.id, chatItem.message, chatItem.user_id, chatItem.first_name, chatItem.last_name, chatItem.pfp, chatItem.created_at));
            })
        })
    }

    function getUnread(playAudio = true) {
        fetch("<?= site_url("erp/chat/list/") . $comrade_id ?>/unread?mark_as_read_after=true", {
            method: "get",
        }).then(response => response.json())
        .then(json => {
            json.forEach(chatItem => {
                if (chatItem.yeeted_at != null) {
                    let deletedEl = document.getElementById(chatItem.id);
                    if (deletedEl != null) {
                        deletedEl.remove();
                    }
                    return;
                }

                if (document.getElementById(chatItem.id) == null) {
                    chatHistoryEl.prepend(chatMessage(chatItem.id, chatItem.message, chatItem.user_id, chatItem.first_name, chatItem.last_name, chatItem.pfp, chatItem.created_at));
                }
            })

            if (json.join() != "" && playAudio && json[json.length - 1]['user_id'] != "<?= session()->get('sup_username')['sup_user_id'] ?>") {
                let audio = new Audio("<?= site_url('assets/audio') ?>/<?= $xin_system["ringtone"] ?>");
                audio.play();
            }
        })
    }

    function sendMessage(message) {
        chatInputEl.innerHTML = "";

        let formdata = new FormData();
        formdata.append('message', toHTMLEntities(message));

        let csrfToken = "<?= csrf_hash() ?>";

        fetch("<?= site_url("erp/chat/store/") . $comrade_id ?>", {
            method: "post",
            headers: {
                "X-CSRF-Token": csrfToken,
            },
            body: formdata,
        }).then(async (response) => {
            // --- NEW: ERROR HANDLING FOR ROLE RESTRICTION ---
            if (!response.ok) {
                if (response.status === 403) {
                    let errorData = await response.json();
                    alert(errorData.error || "You are not authorized to chat with this user.");
                    
                    // Lock the chat input to prevent further attempts
                    chatInputEl.contentEditable = "false";
                    sendMessageEl.disabled = true;
                    return;
                }
            }
            // ------------------------------------------------
            
            getUnread(false);
        }).catch((error) => {
            console.error("Error sending message:", error);
        });
    }

    function refreshHistoryOnLoop() {
        getUnread();
        setTimeout(refreshHistoryOnLoop, loopDelayMS);
    }

    getAll();
    refreshHistoryOnLoop();

    function resizeChatbox() {
        let chatboxEl = document.getElementById("chatbox");
        chatboxEl.style.height = `${window.innerHeight - 140 - 30}px`;
    }

    window.onload = () => {
        resizeChatbox();
    }
    window.onresize = () => {
        resizeChatbox();
    }

    chatInputEl.onkeydown = (ev) => {
        if (ev.key == "Tab") {
            ev.preventDefault();
        }

        if (ev.key == "Enter" && !(ev.shiftKey || ev.ctrlKey) && chatInputEl.innerText.replace(/\s/g, '') != "") {
            ev.preventDefault();
            sendMessage(chatInputEl.innerText);
        }
    }

    sendMessageEl.onclick = () => {
        sendMessage(chatInputEl.innerText);
    }

    chatInputEl.focus();
</script>