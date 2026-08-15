(function () {
  var root = document.getElementById("imChat");
  if (!root) return;

  var panel = document.getElementById("imChatPanel");
  var toggle = document.getElementById("imChatToggle");
  var closeBtn = document.getElementById("imChatClose");
  var messages = document.getElementById("imChatMessages");
  var welcome = document.getElementById("imChatWelcome");
  var typing = document.getElementById("imChatTyping");
  var chips = document.getElementById("imChatChips");
  var form = document.getElementById("imChatForm");
  var input = document.getElementById("imChatInput");
  var sendBtn = document.getElementById("imChatSend");
  var leadForm = document.getElementById("imChatLead");
  var badge = document.getElementById("imChatBadge");
  var sessionId = localStorage.getItem("im_chat_session") || "";
  var opened = false;
  var busy = false;

  var chipMeta = {
    "Tarifs": { icon: "&#128176;", text: "Tarifs" },
    "Demo gratuite": { icon: "&#128640;", text: "Demo gratuite" },
    "Modules": { icon: "&#128202;", text: "Modules" },
    "Ecoles": { icon: "&#127979;", text: "Ecoles" },
    "Support": { icon: "&#128736;", text: "Support" },
    "WhatsApp": { icon: "&#128172;", text: "WhatsApp" },
    "Demander un devis": { icon: "&#128221;", text: "Devis" }
  };

  function esc(s) {
    var d = document.createElement("div");
    d.textContent = s;
    return d.innerHTML;
  }

  function scrollBottom() {
    requestAnimationFrame(function () {
      messages.scrollTop = messages.scrollHeight;
    });
  }

  function hideWelcome() {
    if (welcome) welcome.hidden = true;
  }

  function showTyping(on) {
    if (!typing) return;
    typing.hidden = !on;
    if (on) scrollBottom();
  }

  function timeLabel() {
    var d = new Date();
    return ("0" + d.getHours()).slice(-2) + ":" + ("0" + d.getMinutes()).slice(-2);
  }

  function addMsg(role, text, link, linkLabel) {
    hideWelcome();
    var div = document.createElement("div");
    div.className = "im-chat-msg im-chat-msg--" + role + " im-chat-msg--in";
    var inner = "";
    if (role === "bot") {
      inner += '<span class="im-chat-msg-avatar" aria-hidden="true">IM</span>';
    }
    inner += '<div class="im-chat-msg-content"><div class="im-chat-bubble">' + esc(text);
    if (link && linkLabel) {
      var ext = link.indexOf("http") === 0 || link.indexOf("tel:") === 0;
      inner += '<a href="' + esc(link) + '" class="im-chat-action"' + (ext ? ' target="_blank" rel="noopener"' : "") + ">";
      inner += '<span>' + esc(linkLabel) + '</span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M12 5l7 7-7 7"/></svg></a>';
    }
    inner += '</div><time class="im-chat-time">' + timeLabel() + "</time></div>";
    div.innerHTML = inner;
    messages.appendChild(div);
    scrollBottom();
  }

  function setChips(list) {
    chips.innerHTML = "";
    if (!list || !list.length) return;
    list.forEach(function (label) {
      var meta = chipMeta[label] || { icon: "&#10024;", text: label };
      var b = document.createElement("button");
      b.type = "button";
      b.className = "im-chat-chip";
      b.innerHTML = '<span class="im-chat-chip-ico">' + meta.icon + '</span><span>' + esc(meta.text) + "</span>";
      b.addEventListener("click", function () { sendMessage(label); });
      chips.appendChild(b);
    });
  }

  function setBusy(on) {
    busy = on;
    if (sendBtn) sendBtn.disabled = on;
    if (input) input.disabled = on;
    root.classList.toggle("im-chat--busy", on);
  }

  function csrfToken() {
    var m = document.querySelector('meta[name="csrf-token"]');
    return m ? m.getAttribute("content") : "";
  }

  function sendMessage(text) {
    text = (text || "").trim();
    if (!text || busy) return;
    addMsg("user", text);
    input.value = "";
    leadForm.hidden = true;
    form.hidden = false;
    setBusy(true);
    showTyping(true);

    var fd = new FormData();
    fd.append("action", "message");
    fd.append("message", text);
    fd.append("csrf_token", csrfToken());
    if (sessionId) fd.append("session_id", sessionId);

    fetch("api/chat.php", { method: "POST", body: fd })
      .then(function (r) { return r.json(); })
      .then(function (data) {
        showTyping(false);
        setBusy(false);
        if (data.session_id) {
          sessionId = data.session_id;
          localStorage.setItem("im_chat_session", sessionId);
        }
        if (data.text) addMsg("bot", data.text, data.link, data.link_label);
        if (data.suggestions) setChips(data.suggestions);
        if (data.show_lead_form) leadForm.hidden = false;
      })
      .catch(function () {
        showTyping(false);
        setBusy(false);
        addMsg("bot", "Connexion impossible. Utilisez WhatsApp ou le formulaire contact.");
        setChips(["WhatsApp", "Tarifs"]);
      });
  }

  function openChat() {
    panel.hidden = false;
    root.classList.add("im-chat--open");
    toggle.setAttribute("aria-expanded", "true");
    toggle.querySelector(".im-chat-launcher-icon--open").hidden = true;
    toggle.querySelector(".im-chat-launcher-icon--close").hidden = false;
    if (badge) badge.hidden = true;
    if (!opened) {
      opened = true;
      setTimeout(function () {
        addMsg("bot", "Bonjour ! Je suis l assistant IM-SYSTEM. Comment puis-je vous accompagner aujourd hui ?");
        setChips(["Tarifs", "Demo gratuite", "Modules", "Ecoles", "Support"]);
      }, 280);
    }
    setTimeout(function () { input.focus(); }, 320);
  }

  function closeChat() {
    panel.hidden = true;
    root.classList.remove("im-chat--open");
    toggle.setAttribute("aria-expanded", "false");
    toggle.querySelector(".im-chat-launcher-icon--open").hidden = false;
    toggle.querySelector(".im-chat-launcher-icon--close").hidden = true;
  }

  toggle.addEventListener("click", function () {
    if (panel.hidden) openChat(); else closeChat();
  });
  closeBtn.addEventListener("click", closeChat);

  form.addEventListener("submit", function (e) {
    e.preventDefault();
    sendMessage(input.value);
  });

  leadForm.addEventListener("submit", function (e) {
    e.preventDefault();
    if (busy) return;
    var fd = new FormData(leadForm);
    fd.append("action", "lead");
    fd.append("csrf_token", csrfToken());
    if (sessionId) fd.append("session_id", sessionId);
    var btn = leadForm.querySelector("button");
    btn.disabled = true;
    setBusy(true);
    fetch("api/chat.php", { method: "POST", body: fd })
      .then(function (r) { return r.json(); })
      .then(function (data) {
        btn.disabled = false;
        setBusy(false);
        if (data.session_id) {
          sessionId = data.session_id;
          localStorage.setItem("im_chat_session", sessionId);
        }
        if (data.success && data.text) {
          addMsg("user", "Demande de contact envoyee");
          addMsg("bot", data.text);
          leadForm.reset();
          leadForm.hidden = true;
          form.hidden = false;
          if (data.suggestions) setChips(data.suggestions);
        } else {
          addMsg("bot", data.message || "Erreur lors de l envoi.");
        }
      })
      .catch(function () {
        btn.disabled = false;
        setBusy(false);
        addMsg("bot", "Erreur reseau. Essayez WhatsApp.");
      });
  });

  document.addEventListener("keydown", function (e) {
    if (e.key === "Escape" && !panel.hidden) closeChat();
  });
})();