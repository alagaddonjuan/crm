/**
 * Q4 Chat Group Call Extensions & Meeting Scheduler
 * Features:
 * 1. In-Call Text Chat & People Drawer (Ringing/Joined/Declined/No Answer, Re-ring, Invite Staff)
 * 2. Host Controls (Lock Room, End Call for All)
 * 3. Active Speaker Auto-Highlight (Web Audio AnalyserNode)
 * 4. Network Quality Signal Bars (RTCPeerConnection getStats RTT)
 * 5. In-Call Device Switcher (Microphone, Camera, Speaker)
 * 6. Background Blur / Virtual Studio Backdrop
 * 7. Call Recording (MediaRecorder) + Live Notes + AI Meeting Summary
 * 8. Schedule Meeting & Calendar (.ics) Invites
 */
(function (window, document) {
  "use strict";

  function escapeHtml(str) {
    return String(str || "")
      .replace(/&/g, "&amp;")
      .replace(/</g, "&lt;")
      .replace(/>/g, "&gt;")
      .replace(/"/g, "&quot;");
  }

  function linkify(str) {
    var safe = escapeHtml(str);
    return safe.replace(/(https?:\/\/[^\s<]+)/g, function (url) {
      return '<a href="' + url + '" target="_blank" rel="noopener noreferrer" style="color:#60a5fa;text-decoration:underline;word-break:break-all;">' + url + "</a>";
    });
  }

  function getCsrfObj() {
    var obj = {};
    if (window.PRCHAT_CSRF && window.PRCHAT_CSRF.name) {
      obj[window.PRCHAT_CSRF.name] = window.PRCHAT_CSRF.hash;
    }
    return obj;
  }

  function apiPost(url, data) {
    return $.ajax({
      url: url,
      type: "POST",
      dataType: "json",
      data: Object.assign({}, data, getCsrfObj()),
    });
  }

  function getCallEndpoint(key, path) {
    if (window.PRCHAT_CALLS && window.PRCHAT_CALLS[key]) {
      return window.PRCHAT_CALLS[key];
    }
    if (typeof admin_url === "string") {
      return admin_url + "prchat/Calls_Controller/" + path;
    }
    return "/admin/prchat/Calls_Controller/" + path;
  }

  /**
   * Reliable group chat message sender using Perfex CRM's initiateGroupChat endpoint
   */
  function sendToGroupChat(groupId, messageText) {
    if (!groupId || !messageText) return $.Deferred().reject().promise();
    var postUrl =
      (typeof prchatSettings !== "undefined" && prchatSettings.groupMessagePath)
        ? prchatSettings.groupMessagePath
        : ((typeof site_url !== "undefined" ? site_url : "/") + "prchat/Prchat_Controller/initiateGroupChat");

    var payload = Object.assign({
      group_id: groupId,
      typing: "false",
      g_message: messageText,
    }, getCsrfObj());

    return $.post(postUrl, payload).done(function (response) {
      try {
        var result = typeof response === "string" ? JSON.parse(response) : response;
        var activeGroupId = $(".chat_groups_list li.active, .chat_groups_list li.group_selector.selected").first().attr("id")
          || $("#frame .content .group_messages").attr("data-group-id");
        if (
          String(activeGroupId) === String(groupId) &&
          typeof window.createModernGroupMessage === "function" &&
          $(".group_messages .modern-messages-container").length
        ) {
          var selfInfo = window.ChatGroupCall ? window.ChatGroupCall.getSelfInfo() : { id: window.userSessionId || 0, name: "You" };
          var displayMsg = escapeHtml(messageText).replace(/\n/g, "<br>");
          var $container = $(".group_messages .modern-messages-container");
          var newId = (result && result.id) ? result.id : ("gmsg_" + Date.now());
          if ($container.find('[data-message-id="' + newId + '"]').length === 0) {
            $container.append(window.createModernGroupMessage({
              id: newId,
              sender_id: selfInfo.id || window.userSessionId,
              message: displayMsg,
              time_sent_formatted: typeof moment === "function" ? moment().format((typeof prchatSettings !== "undefined" && prchatSettings.timeFormat) || "HH:mm") : "",
              user_image: selfInfo.avatar || null,
              sender_fullname: selfInfo.name || "You",
            }));
            var $gm = $(".group_messages");
            if ($gm.length) $gm.scrollTop($gm[0].scrollHeight);
          }
        }
      } catch (_) {}
    });
  }
  window.prchatSendToGroupChat = sendToGroupChat;

  var state = {
    drawerOpen: false,
    activeTab: "chat", // 'chat' | 'people'
    unreadChat: 0,
    isRoomLocked: false,
    invitedMembers: {}, // id -> { id, name, avatar, status: 'ringing'|'joined'|'declined'|'no_answer'|'left' }
    chatMessages: [],
    transcriptLines: [],
    audioCtx: null,
    analyzers: {}, // 'self' or peerId -> { analyser, data, source, clonedTrack }
    analyzerTimer: null,
    statsTimer: null,
    noAnswerTimer: null,
    // Recording
    isRecording: false,
    mediaRecorder: null,
    recChunks: [],
    recClonedTracks: [],
    recTimer: null,
    recStartTs: 0,
    lastRecordingUrl: null,
    speechRec: null,
    recAudioCtx: null,
    // Background Blur
    isBlurOn: false,
    blurRaf: null,
    blurStream: null,
    blurVideoEl: null,
    blurCanvas: null,
    blurRawTrack: null,
  };

  function ensureDrawerStyles() {
    if (document.getElementById("prchat-grp-ext-styles")) return;
    var s = document.createElement("style");
    s.id = "prchat-grp-ext-styles";
    s.textContent =
      "@keyframes prchat-rec-pulse{0%,100%{opacity:1}50%{opacity:0.35}}" +
      ".prchat-speaking-tile{box-shadow:0 0 0 2px #10b981,0 0 20px rgba(16,185,129,0.45)!important;border-color:#10b981!important}" +
      "#chat-grp-side-drawer{width:295px;background:#111827;border-left:1px solid rgba(255,255,255,0.09);display:none;flex-direction:column;color:#f8fafc;flex-shrink:0}" +
      ".chat-grp-drawer-tabs{display:flex;border-bottom:1px solid rgba(255,255,255,0.08);background:#1e293b}" +
      ".chat-grp-drawer-tab{flex:1;padding:10px 8px;text-align:center;font-size:12px;font-weight:600;color:#94a3b8;cursor:pointer;border:none;background:transparent;border-bottom:2px solid transparent}" +
      ".chat-grp-drawer-tab.active{color:#fff;border-bottom-color:#3b82f6;background:rgba(59,130,246,0.08)}" +
      ".chat-grp-net-bars{display:inline-flex;align-items:flex-end;gap:2px;height:12px;margin-right:6px}" +
      ".chat-grp-net-bars span{width:3px;border-radius:1px;background:#475569}" +
      ".chat-grp-net-bars.good span.on{background:#10b981}" +
      ".chat-grp-net-bars.fair span.on{background:#f59e0b}" +
      ".chat-grp-net-bars.poor span.on{background:#ef4444}";
    document.head.appendChild(s);
  }

  function makeSignalBarsHtml(bars, quality) {
    var html = '<span class="chat-grp-net-bars ' + quality + '" title="Connection: ' + quality + '">';
    for (var i = 1; i <= 4; i++) {
      var h = 3 + i * 2;
      html += '<span class="' + (i <= bars ? "on" : "") + '" style="height:' + h + 'px;"></span>';
    }
    html += "</span>";
    return html;
  }

  function getMgr() {
    return window.ChatGroupCall;
  }

  function renderPeopleList() {
    var listEl = document.getElementById("chat-grp-people-list");
    if (!listEl) return;
    var mgr = getMgr();
    if (!mgr) return;

    var selfInfo = mgr.getSelfInfo();
    var html = "";

    // Host Lock / End controls if caller or host
    if (mgr.isCaller) {
      html +=
        '<div style="padding:10px 12px;background:rgba(37,99,235,0.1);border-bottom:1px solid rgba(255,255,255,0.06);display:flex;gap:8px;align-items:center;justify-content:space-between;">' +
        '<button type="button" id="chat-grp-host-lock-btn" style="flex:1;background:' + (state.isRoomLocked ? "#f59e0b" : "rgba(255,255,255,0.1)") + ";color:" + (state.isRoomLocked ? "#0f172a" : "#fff") + ';border:none;border-radius:6px;padding:6px 8px;font-size:11px;font-weight:600;cursor:pointer;">' +
        '<i class="fa ' + (state.isRoomLocked ? "fa-lock" : "fa-unlock") + '"></i> ' + (state.isRoomLocked ? "Unlock Room" : "Lock Room") +
        "</button>" +
        '<button type="button" id="chat-grp-host-endall-btn" style="background:#ef4444;color:#fff;border:none;border-radius:6px;padding:6px 10px;font-size:11px;font-weight:600;cursor:pointer;">End All</button>' +
        "</div>";
    }

    // Self row
    html +=
      '<div style="padding:10px 12px;display:flex;align-items:center;justify-content:space-between;border-bottom:1px solid rgba(255,255,255,0.05);">' +
      '<div style="display:flex;align-items:center;gap:8px;min-width:0;">' +
      '<img src="' + escapeHtml(selfInfo.avatar || "/assets/images/user-placeholder.jpg") + '" style="width:28px;height:28px;border-radius:50%;object-fit:cover;">' +
      '<div style="min-width:0;"><div style="font-size:12px;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">' + escapeHtml(selfInfo.name) + ' (You)</div>' +
      '<div style="font-size:10px;color:#10b981;">In Call' + (mgr.isCaller ? " • Host" : "") + "</div></div></div>" +
      '<span style="font-size:12px;">' + (mgr.isHandRaised ? "✋ " : "") + '<i class="fa ' + (mgr.isMuted ? "fa-microphone-slash" : "fa-microphone") + '" style="color:' + (mgr.isMuted ? "#ef4444" : "#10b981") + ';"></i></span>' +
      "</div>";

    // Joined peers
    Object.keys(mgr.peers).forEach(function (pid) {
      var p = mgr.peers[pid];
      var barsHtml = p._netHtml || makeSignalBarsHtml(4, "good");
      html +=
        '<div style="padding:10px 12px;display:flex;align-items:center;justify-content:space-between;border-bottom:1px solid rgba(255,255,255,0.05);">' +
        '<div style="display:flex;align-items:center;gap:8px;min-width:0;">' +
        '<img src="' + escapeHtml(p.avatar || "/assets/images/user-placeholder.jpg") + '" style="width:28px;height:28px;border-radius:50%;object-fit:cover;">' +
        '<div style="min-width:0;"><div style="font-size:12px;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">' + escapeHtml(p.name) + "</div>" +
        '<div style="font-size:10px;color:#10b981;">Joined' + (p.isSharingScreen ? " • Presenting" : "") + "</div></div></div>" +
        '<div style="display:flex;align-items:center;gap:6px;">' +
        barsHtml +
        (p.isHandRaised ? "<span>✋</span>" : "") +
        '<button type="button" class="chat-grp-pin-peer" data-peer="' + pid + '" title="Spotlight" style="background:rgba(255,255,255,0.08);border:none;color:#cbd5e1;border-radius:4px;width:22px;height:22px;font-size:10px;cursor:pointer;"><i class="fa fa-thumb-tack"></i></button>' +
        "</div></div>";
    });

    // Invited / Ringing / Declined / No Answer members not yet in active peers
    var invitedKeys = Object.keys(state.invitedMembers);
    invitedKeys.forEach(function (mid) {
      if (String(mid) === String(selfInfo.id) || mgr.peers[mid]) return;
      var m = state.invitedMembers[mid];
      var statusLabel = "Ringing...";
      var statusColor = "#f59e0b";
      if (m.status === "declined") { statusLabel = "Declined"; statusColor = "#ef4444"; }
      else if (m.status === "no_answer") { statusLabel = "No answer"; statusColor = "#94a3b8"; }
      else if (m.status === "left") { statusLabel = "Left call"; statusColor = "#94a3b8"; }

      html +=
        '<div style="padding:10px 12px;display:flex;align-items:center;justify-content:space-between;border-bottom:1px solid rgba(255,255,255,0.05);opacity:0.88;">' +
        '<div style="display:flex;align-items:center;gap:8px;min-width:0;">' +
        '<img src="' + escapeHtml(m.avatar || "/assets/images/user-placeholder.jpg") + '" style="width:28px;height:28px;border-radius:50%;object-fit:cover;">' +
        '<div style="min-width:0;"><div style="font-size:12px;font-weight:500;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">' + escapeHtml(m.name) + "</div>" +
        '<div style="font-size:10px;color:' + statusColor + ';">' + statusLabel + "</div></div></div>" +
        '<button type="button" class="chat-grp-rering-btn" data-id="' + mid + '" style="background:#2563eb;color:#fff;border:none;border-radius:999px;padding:3px 9px;font-size:10px;font-weight:600;cursor:pointer;"><i class="fa fa-phone"></i> Ring</button>' +
        "</div>";
    });

    listEl.innerHTML = html;

    // Bind dynamic buttons
    var lockBtn = document.getElementById("chat-grp-host-lock-btn");
    if (lockBtn) {
      lockBtn.onclick = function () {
        toggleRoomLock();
      };
    }
    var endAllBtn = document.getElementById("chat-grp-host-endall-btn");
    if (endAllBtn) {
      endAllBtn.onclick = function () {
        endCallForAll();
      };
    }
    listEl.querySelectorAll(".chat-grp-pin-peer").forEach(function (b) {
      b.onclick = function () {
        mgr.setSpotlight(b.getAttribute("data-peer"));
      };
    });
    listEl.querySelectorAll(".chat-grp-rering-btn").forEach(function (b) {
      b.onclick = function () {
        var tid = b.getAttribute("data-id");
        ringSpecificMember(tid);
      };
    });
  }

  function toggleRoomLock() {
    var mgr = getMgr();
    if (!mgr || !mgr.activeCallId) return;
    state.isRoomLocked = !state.isRoomLocked;
    var lockBadge = document.getElementById("chat-grp-lock-badge");
    if (lockBadge) lockBadge.style.display = state.isRoomLocked ? "inline-flex" : "none";
    mgr.postSignal({ signal_type: "lock", to_id: 0, signal_data: { locked: state.isRoomLocked } });
    mgr.setStatus(state.isRoomLocked ? "Room locked by host" : "Room unlocked");
    renderPeopleList();
  }

  function endCallForAll() {
    var mgr = getMgr();
    if (!mgr || !mgr.activeCallId) return;
    mgr.postSignal({ signal_type: "end-all", to_id: 0, signal_data: {} });
    mgr.cleanup();
  }

  function ringSpecificMember(targetId) {
    var mgr = getMgr();
    if (!mgr || !mgr.activeCallId || !targetId) return;
    if (state.invitedMembers[targetId]) {
      state.invitedMembers[targetId].status = "ringing";
      renderPeopleList();
    }
    apiPost(getCallEndpoint("ring_member", "ringMember"), {
      group_id: mgr.activeGroupId,
      group_name: mgr.activeGroupName,
      call_id: mgr.activeCallId,
      is_video: mgr.isVideo ? 1 : 0,
      target_id: targetId,
    }).done(function (res) {
      if (res && res.success && res.member) {
        state.invitedMembers[res.member.id] = res.member;
        renderPeopleList();
      }
      mgr.setStatus("Ringing " + ((res && res.member && res.member.name) || "member") + "...");
    });
  }

  function appendChatBubble(senderName, text, isSelf) {
    var timeStr = new Date().toLocaleTimeString([], { hour: "2-digit", minute: "2-digit" });
    state.chatMessages.push({ sender: senderName, text: text, time: timeStr });
    var list = document.getElementById("chat-grp-chat-messages");
    if (list) {
      var item = document.createElement("div");
      item.style.cssText = "margin-bottom:10px;display:flex;flex-direction:column;align-items:" + (isSelf ? "flex-end" : "flex-start") + ";";
      item.innerHTML =
        '<div style="font-size:10px;color:#94a3b8;margin-bottom:2px;">' + escapeHtml(senderName) + " • " + timeStr + "</div>" +
        '<div style="max-width:92%;padding:7px 11px;border-radius:10px;font-size:12.5px;line-height:1.4;background:' +
        (isSelf ? "#2563eb" : "#1e293b") + ';color:#f8fafc;word-break:break-word;">' + linkify(text) + "</div>";
      list.appendChild(item);
      list.scrollTop = list.scrollHeight;
    }

    if (!isSelf && (!state.drawerOpen || state.activeTab !== "chat")) {
      state.unreadChat++;
      var badge = document.getElementById("chat-grp-chat-unread");
      if (badge) {
        badge.textContent = state.unreadChat;
        badge.style.display = "inline-flex";
      }
    }
  }

  function toggleDrawer(tabName) {
    var drawer = document.getElementById("chat-grp-side-drawer");
    if (!drawer) return;

    if (state.drawerOpen && tabName === state.activeTab) {
      state.drawerOpen = false;
      drawer.style.display = "none";
      return;
    }

    state.drawerOpen = true;
    state.activeTab = tabName || "chat";
    drawer.style.display = "flex";

    var chatTabBtn = document.getElementById("chat-grp-tab-chat");
    var pplTabBtn = document.getElementById("chat-grp-tab-people");
    var chatPane = document.getElementById("chat-grp-pane-chat");
    var pplPane = document.getElementById("chat-grp-pane-people");

    if (state.activeTab === "chat") {
      if (chatTabBtn) chatTabBtn.classList.add("active");
      if (pplTabBtn) pplTabBtn.classList.remove("active");
      if (chatPane) chatPane.style.display = "flex";
      if (pplPane) pplPane.style.display = "none";
      state.unreadChat = 0;
      var badge = document.getElementById("chat-grp-chat-unread");
      if (badge) badge.style.display = "none";
    } else {
      if (pplTabBtn) pplTabBtn.classList.add("active");
      if (chatTabBtn) chatTabBtn.classList.remove("active");
      if (pplPane) pplPane.style.display = "flex";
      if (chatPane) chatPane.style.display = "none";
      renderPeopleList();
    }
  }

  function buildSideDrawer(workspaceBody) {
    var mgr = getMgr();
    var drawer = document.createElement("div");
    drawer.id = "chat-grp-side-drawer";

    var tabs = document.createElement("div");
    tabs.className = "chat-grp-drawer-tabs";
    tabs.innerHTML =
      '<button type="button" id="chat-grp-tab-chat" class="chat-grp-drawer-tab active"><i class="fa fa-comment"></i> Chat</button>' +
      '<button type="button" id="chat-grp-tab-people" class="chat-grp-drawer-tab"><i class="fa fa-users"></i> People</button>';
    drawer.appendChild(tabs);

    // Chat Pane
    var chatPane = document.createElement("div");
    chatPane.id = "chat-grp-pane-chat";
    chatPane.style.cssText = "flex:1;display:flex;flex-direction:column;min-height:0;";

    var chatList = document.createElement("div");
    chatList.id = "chat-grp-chat-messages";
    chatList.style.cssText = "flex:1;overflow-y:auto;padding:12px;font-size:12px;";
    chatList.innerHTML = '<div style="text-align:center;color:#64748b;font-size:11px;margin-top:16px;">Messages sent here appear live for everyone in this call.</div>';
    chatPane.appendChild(chatList);

    var chatForm = document.createElement("form");
    chatForm.style.cssText = "display:flex;gap:6px;padding:10px;border-top:1px solid rgba(255,255,255,0.08);background:#0f172a;";
    chatForm.innerHTML =
      '<input type="text" id="chat-grp-chat-input" placeholder="Send a note or link..." autocomplete="off" style="flex:1;background:#1e293b;border:1px solid rgba(255,255,255,0.12);border-radius:8px;color:#fff;padding:7px 10px;font-size:12px;outline:none;">' +
      '<button type="submit" style="background:#2563eb;color:#fff;border:none;border-radius:8px;padding:0 12px;cursor:pointer;"><i class="fa fa-paper-plane"></i></button>';
    chatForm.onsubmit = function (e) {
      e.preventDefault();
      var input = document.getElementById("chat-grp-chat-input");
      var val = input ? input.value.trim() : "";
      if (!val || !mgr.activeCallId) return;
      input.value = "";
      var selfInfo = mgr.getSelfInfo();
      appendChatBubble(selfInfo.name, val, true);
      mgr.postSignal({ signal_type: "chat", to_id: 0, signal_data: { text: val } });
    };
    chatPane.appendChild(chatForm);
    drawer.appendChild(chatPane);

    // People Pane
    var pplPane = document.createElement("div");
    pplPane.id = "chat-grp-pane-people";
    pplPane.style.cssText = "flex:1;display:none;flex-direction:column;min-height:0;";

    var pplList = document.createElement("div");
    pplList.id = "chat-grp-people-list";
    pplList.style.cssText = "flex:1;overflow-y:auto;";
    pplPane.appendChild(pplList);

    // Add / Invite another staff member mid-call
    var inviteFooter = document.createElement("div");
    inviteFooter.style.cssText = "padding:10px;border-top:1px solid rgba(255,255,255,0.08);background:#0f172a;";
    inviteFooter.innerHTML =
      '<div style="font-size:11px;font-weight:600;color:#94a3b8;margin-bottom:6px;"><i class="fa fa-user-plus"></i> Invite CRM Staff</div>' +
      '<div style="display:flex;gap:6px;">' +
      '<select id="chat-grp-invite-select" style="flex:1;background:#1e293b;color:#fff;border:1px solid rgba(255,255,255,0.12);border-radius:6px;padding:6px;font-size:11px;"><option value="">Loading staff...</option></select>' +
      '<button type="button" id="chat-grp-invite-go" style="background:#10b981;color:#0f172a;font-weight:700;border:none;border-radius:6px;padding:0 10px;font-size:11px;cursor:pointer;">Ring</button>' +
      "</div>";
    pplPane.appendChild(inviteFooter);
    drawer.appendChild(pplPane);

    workspaceBody.appendChild(drawer);

    tabs.querySelector("#chat-grp-tab-chat").onclick = function () {
      state.activeTab = "people"; // force switch cleanly
      toggleDrawer("chat");
    };
    tabs.querySelector("#chat-grp-tab-people").onclick = function () {
      state.activeTab = "chat";
      toggleDrawer("people");
    };

    // Load staff list for mid-call invite
    apiPost(getCallEndpoint("staff_list", "getCallStaffList"), {}).done(function (res) {
      var sel = document.getElementById("chat-grp-invite-select");
      if (!sel) return;
      if (res && res.success && res.staff) {
        var opts = '<option value="">Select staff member...</option>';
        res.staff.forEach(function (st) {
          opts += '<option value="' + st.id + '">' + escapeHtml(st.name) + "</option>";
        });
        sel.innerHTML = opts;
      }
    });

    var invBtn = document.getElementById("chat-grp-invite-go");
    if (invBtn) {
      invBtn.onclick = function () {
        var sel = document.getElementById("chat-grp-invite-select");
        var tid = sel ? sel.value : "";
        if (tid) ringSpecificMember(tid);
      };
    }
  }

  // ── Audio Level Analyzer (Active Speaker Highlight) ─────────────────
  function registerAudioStream(key, stream) {
    if (!stream || !stream.getAudioTracks().length) return;
    try {
      var AudioCtx = window.AudioContext || window.webkitAudioContext;
      if (!AudioCtx) return;
      if (!state.audioCtx) state.audioCtx = new AudioCtx();
      if (state.audioCtx.state === "suspended") {
        state.audioCtx.resume().catch(function () {});
      }
      if (state.analyzers[key]) return;
      var audioTrack = stream.getAudioTracks()[0];
      if (!audioTrack || typeof audioTrack.clone !== "function") return;
      // Clone audio track so analyzer never interferes with live WebRTC audio playback
      var clonedTrack = audioTrack.clone();
      var clonedStream = new MediaStream([clonedTrack]);
      var src = state.audioCtx.createMediaStreamSource(clonedStream);
      var analyser = state.audioCtx.createAnalyser();
      analyser.fftSize = 256;
      src.connect(analyser);
      state.analyzers[key] = { analyser: analyser, data: new Uint8Array(analyser.frequencyBinCount), source: src, clonedTrack: clonedTrack };

      if (!state.analyzerTimer) {
        state.analyzerTimer = setInterval(sampleSpeakers, 220);
      }
    } catch (_) {}
  }

  function sampleSpeakers() {
    var mgr = getMgr();
    if (!mgr || !mgr.activeCallId) return;

    Object.keys(state.analyzers).forEach(function (key) {
      var item = state.analyzers[key];
      if (!item || !item.analyser) return;
      item.analyser.getByteFrequencyData(item.data);
      var sum = 0;
      for (var i = 0; i < item.data.length; i++) sum += item.data[i];
      var avg = sum / item.data.length;

      var tile = key === "self" ? document.getElementById("chat-self-tile") : (mgr.peers[key] && mgr.peers[key].tileEl);
      var isMuted = key === "self" ? mgr.isMuted : false;
      if (tile) {
        if (!isMuted && avg > 14) {
          tile.classList.add("prchat-speaking-tile");
        } else {
          tile.classList.remove("prchat-speaking-tile");
        }
      }
    });
  }

  // ── Network Quality Monitor (getStats RTT) ─────────────────────────
  function startStatsMonitor() {
    if (state.statsTimer) clearInterval(state.statsTimer);
    state.statsTimer = setInterval(function () {
      var mgr = getMgr();
      if (!mgr || !mgr.activeCallId) return;
      Object.keys(mgr.peers).forEach(function (pid) {
        var peer = mgr.peers[pid];
        if (!peer || !peer.pc || typeof peer.pc.getStats !== "function") return;
        peer.pc.getStats().then(function (stats) {
          var rttMs = null;
          stats.forEach(function (report) {
            if (report.type === "candidate-pair" && report.nominated && typeof report.currentRoundTripTime === "number") {
              rttMs = report.currentRoundTripTime * 1000;
            }
          });
          if (rttMs !== null) {
            var bars = 4, quality = "good";
            if (rttMs > 350) { bars = 1; quality = "poor"; }
            else if (rttMs > 180) { bars = 2; quality = "fair"; }
            else if (rttMs > 80) { bars = 3; quality = "good"; }
            var html = makeSignalBarsHtml(bars, quality);
            peer._netHtml = html;
            if (peer.tileEl) {
              var slot = peer.tileEl.querySelector(".chat-peer-net-slot");
              if (!slot) {
                var mic = peer.tileEl.querySelector(".chat-peer-mic-status");
                if (mic && mic.parentNode) {
                  slot = document.createElement("span");
                  slot.className = "chat-peer-net-slot";
                  mic.parentNode.insertBefore(slot, mic);
                }
              }
              if (slot) slot.innerHTML = html;
            }
          }
        }).catch(function () {});
      });
    }, 3000);
  }

  // ── In-Call Device Switcher ────────────────────────────────────────
  function openDeviceSwitcher() {
    var mgr = getMgr();
    if (!mgr || !mgr.container) return;
    var existing = document.getElementById("chat-grp-overlay-modal");
    if (existing) existing.parentNode.removeChild(existing);

    var modal = document.createElement("div");
    modal.id = "chat-grp-overlay-modal";
    modal.style.cssText = "position:absolute;inset:0;background:rgba(9,13,22,0.82);backdrop-filter:blur(4px);z-index:30;display:flex;align-items:center;justify-content:center;padding:16px;";
    modal.innerHTML =
      '<div style="width:400px;max-width:95%;background:#1e293b;border-radius:14px;padding:18px;border:1px solid rgba(255,255,255,0.12);color:#fff;">' +
      '<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;">' +
      '<strong style="font-size:15px;"><i class="fa fa-cog" style="color:#38bdf8;"></i> Audio & Video Devices</strong>' +
      '<button type="button" id="chat-grp-dev-close" style="background:transparent;border:none;color:#94a3b8;font-size:16px;cursor:pointer;"><i class="fa fa-times"></i></button></div>' +
      '<div style="margin-bottom:12px;"><label style="display:block;font-size:11px;color:#94a3b8;margin-bottom:4px;">Microphone</label><select id="chat-grp-sel-mic" style="width:100%;background:#0f172a;color:#fff;border:1px solid rgba(255,255,255,0.15);border-radius:8px;padding:8px;font-size:12px;"></select></div>' +
      '<div style="margin-bottom:12px;"><label style="display:block;font-size:11px;color:#94a3b8;margin-bottom:4px;">Speaker / Output</label><select id="chat-grp-sel-spk" style="width:100%;background:#0f172a;color:#fff;border:1px solid rgba(255,255,255,0.15);border-radius:8px;padding:8px;font-size:12px;"></select></div>' +
      '<div style="margin-bottom:16px;"><label style="display:block;font-size:11px;color:#94a3b8;margin-bottom:4px;">Camera</label><select id="chat-grp-sel-cam" style="width:100%;background:#0f172a;color:#fff;border:1px solid rgba(255,255,255,0.15);border-radius:8px;padding:8px;font-size:12px;"></select></div>' +
      '<button type="button" id="chat-grp-dev-apply" style="width:100%;background:#2563eb;color:#fff;border:none;border-radius:8px;padding:9px;font-weight:600;cursor:pointer;">Apply Devices</button>' +
      "</div>";
    mgr.container.appendChild(modal);

    modal.querySelector("#chat-grp-dev-close").onclick = function () { modal.remove(); };

    if (navigator.mediaDevices && navigator.mediaDevices.enumerateDevices) {
      navigator.mediaDevices.enumerateDevices().then(function (devices) {
        var micSel = document.getElementById("chat-grp-sel-mic");
        var spkSel = document.getElementById("chat-grp-sel-spk");
        var camSel = document.getElementById("chat-grp-sel-cam");
        devices.forEach(function (d) {
          var opt = document.createElement("option");
          opt.value = d.deviceId;
          opt.textContent = d.label || (d.kind + " " + d.deviceId.slice(0, 5));
          if (d.kind === "audioinput" && micSel) micSel.appendChild(opt);
          else if (d.kind === "audiooutput" && spkSel) spkSel.appendChild(opt);
          else if (d.kind === "videoinput" && camSel) camSel.appendChild(opt);
        });
      });
    }

    modal.querySelector("#chat-grp-dev-apply").onclick = function () {
      var micId = document.getElementById("chat-grp-sel-mic").value;
      var spkId = document.getElementById("chat-grp-sel-spk").value;
      var camId = document.getElementById("chat-grp-sel-cam").value;

      if (spkId) {
        Object.keys(mgr.peers).forEach(function (pid) {
          var p = mgr.peers[pid];
          if (p && p.audioEl && typeof p.audioEl.setSinkId === "function") {
            p.audioEl.setSinkId(spkId).catch(function () {});
          }
        });
      }

      if (micId || camId) {
        navigator.mediaDevices.getUserMedia({
          audio: micId ? { deviceId: { exact: micId } } : true,
          video: (!mgr.isVideoOff && camId) ? { deviceId: { exact: camId } } : false,
        }).then(function (newStream) {
          var newAudio = newStream.getAudioTracks()[0];
          var newVideo = newStream.getVideoTracks()[0];

          if (newAudio && mgr.localStream) {
            mgr.localStream.getAudioTracks().forEach(function (t) { mgr.localStream.removeTrack(t); t.stop(); });
            mgr.localStream.addTrack(newAudio);
            newAudio.enabled = !mgr.isMuted;
            Object.keys(mgr.peers).forEach(function (pid) {
              var pc = mgr.peers[pid] && mgr.peers[pid].pc;
              if (!pc) return;
              var s = pc.getSenders().find(function (x) { return x.track && x.track.kind === "audio"; });
              if (s) s.replaceTrack(newAudio);
            });
          }
          if (newVideo && mgr.localStream) {
            mgr.localStream.getVideoTracks().forEach(function (t) { mgr.localStream.removeTrack(t); t.stop(); });
            mgr.localStream.addTrack(newVideo);
            if (!mgr.isSharingScreen) {
              var sv = document.getElementById("chat-self-video");
              if (sv) sv.srcObject = mgr.localStream;
              Object.keys(mgr.peers).forEach(function (pid) {
                var pc = mgr.peers[pid] && mgr.peers[pid].pc;
                if (!pc) return;
                var s = pc.getSenders().find(function (x) { return x.track && x.track.kind === "video"; });
                if (s) s.replaceTrack(newVideo);
              });
            }
          }
          mgr.setStatus("Audio/Video devices updated");
          modal.remove();
        }).catch(function () {
          modal.remove();
        });
      } else {
        modal.remove();
      }
    };
  }

  // ── Background Blur / Studio Backdrop ──────────────────────────────
  function stopBackgroundBlur() {
    state.isBlurOn = false;
    if (state.blurRaf) { cancelAnimationFrame(state.blurRaf); state.blurRaf = null; }
    if (state.blurStream) {
      state.blurStream.getTracks().forEach(function (t) { t.stop(); });
      state.blurStream = null;
    }
    var mgr = getMgr();
    if (mgr && state.blurRawTrack && !mgr.isSharingScreen) {
      Object.keys(mgr.peers).forEach(function (pid) {
        var pc = mgr.peers[pid] && mgr.peers[pid].pc;
        if (!pc) return;
        var vs = pc.getSenders().find(function (s) { return s.track && s.track.kind === "video"; });
        if (vs) vs.replaceTrack(state.blurRawTrack);
      });
      var sv = document.getElementById("chat-self-video");
      if (sv && mgr.localStream) sv.srcObject = mgr.localStream;
    }
    state.blurRawTrack = null;
    var btn = document.getElementById("chat-grp-btn-blur");
    if (btn) {
      btn.style.background = "rgba(255,255,255,0.15)";
      btn.title = "Background Blur / Studio Filter";
    }
  }

  function toggleBackgroundBlur() {
    var mgr = getMgr();
    if (!mgr || !mgr.localStream) return;
    if (state.isBlurOn) {
      stopBackgroundBlur();
      return;
    }
    var camTrack = mgr.localStream.getVideoTracks()[0];
    if (!camTrack || mgr.isVideoOff) {
      if (typeof alert_float === "function") alert_float("info", "Turn on your camera first to use background blur.");
      return;
    }

    state.isBlurOn = true;
    state.blurRawTrack = camTrack;
    var btn = document.getElementById("chat-grp-btn-blur");
    if (btn) {
      btn.style.background = "#2563eb";
      btn.title = "Turn Off Background Blur";
    }

    var v = document.createElement("video");
    v.autoplay = true;
    v.playsInline = true;
    v.muted = true;
    v.srcObject = new MediaStream([camTrack]);
    v.play().catch(function () {});

    var canvas = document.createElement("canvas");
    canvas.width = 640;
    canvas.height = 480;
    var ctx = canvas.getContext("2d");

    function startCanvasPipeline(segInstance) {
      function renderLoop() {
        if (!state.isBlurOn) return;
        if (v.readyState >= 2) {
          if (segInstance && typeof segInstance.send === "function") {
            segInstance.send({ image: v }).catch(function () {});
          } else {
            // Soft focus perimeter blur / studio vignette fallback (zero external dependencies)
            ctx.save();
            ctx.filter = "blur(10px)";
            ctx.drawImage(v, 0, 0, canvas.width, canvas.height);
            ctx.filter = "none";
            ctx.beginPath();
            ctx.ellipse(canvas.width / 2, canvas.height * 0.52, canvas.width * 0.34, canvas.height * 0.44, 0, 0, Math.PI * 2);
            ctx.clip();
            ctx.drawImage(v, 0, 0, canvas.width, canvas.height);
            ctx.restore();
          }
        }
        state.blurRaf = requestAnimationFrame(renderLoop);
      }
      renderLoop();

      var captured = canvas.captureStream(24);
      state.blurStream = captured;
      var procTrack = captured.getVideoTracks()[0];
      if (!mgr.isSharingScreen) {
        Object.keys(mgr.peers).forEach(function (pid) {
          var pc = mgr.peers[pid] && mgr.peers[pid].pc;
          if (!pc) return;
          var vs = pc.getSenders().find(function (s) { return s.track && s.track.kind === "video"; });
          if (vs) vs.replaceTrack(procTrack);
        });
        var sv = document.getElementById("chat-self-video");
        if (sv) sv.srcObject = captured;
      }
    }

    // Try MediaPipe SelfieSegmentation lazily for true person masking, falling back smoothly if offline
    if (window.SelfieSegmentation) {
      try {
        var seg = new window.SelfieSegmentation({ locateFile: function (f) { return "https://cdn.jsdelivr.net/npm/@mediapipe/selfie_segmentation/" + f; } });
        seg.setOptions({ modelSelection: 1 });
        seg.onResults(function (results) {
          if (!state.isBlurOn) return;
          ctx.save();
          ctx.clearRect(0, 0, canvas.width, canvas.height);
          ctx.drawImage(results.segmentationMask, 0, 0, canvas.width, canvas.height);
          ctx.globalCompositeOperation = "source-in";
          ctx.drawImage(results.image, 0, 0, canvas.width, canvas.height);
          ctx.globalCompositeOperation = "destination-over";
          ctx.filter = "blur(12px)";
          ctx.drawImage(results.image, 0, 0, canvas.width, canvas.height);
          ctx.restore();
        });
        startCanvasPipeline(seg);
        return;
      } catch (_) {}
    }

    startCanvasPipeline(null);
  }

  // ── Recording + Live Speech Notes + AI Meeting Summary ─────────────
  function toggleRecording() {
    if (state.isRecording) {
      stopRecording();
    } else {
      startRecording();
    }
  }

  function startRecording() {
    var mgr = getMgr();
    if (!mgr || !mgr.activeCallId || typeof MediaRecorder === "undefined") {
      if (typeof alert_float === "function") alert_float("warning", "Recording is not supported in this browser.");
      return;
    }

    try {
      var AudioCtx = window.AudioContext || window.webkitAudioContext;
      var recCtx = new AudioCtx();
      state.recAudioCtx = recCtx;
      state.recClonedTracks = [];
      var dest = recCtx.createMediaStreamDestination();

      // Clone every audio track so MediaRecorder & AudioContext never disrupt live WebRTC streams
      if (mgr.localStream) {
        mgr.localStream.getAudioTracks().forEach(function (t) {
          var ct = t.clone();
          state.recClonedTracks.push(ct);
          recCtx.createMediaStreamSource(new MediaStream([ct])).connect(dest);
        });
      }
      Object.keys(mgr.peers).forEach(function (pid) {
        var ps = mgr.peers[pid] && mgr.peers[pid].stream;
        if (ps) {
          ps.getAudioTracks().forEach(function (t) {
            var ct = t.clone();
            state.recClonedTracks.push(ct);
            recCtx.createMediaStreamSource(new MediaStream([ct])).connect(dest);
          });
        }
      });

      var combinedTracks = dest.stream.getAudioTracks().slice();
      var activeVideoTrack = null;
      if (mgr.screenStream && mgr.screenStream.getVideoTracks().length) {
        activeVideoTrack = mgr.screenStream.getVideoTracks()[0];
      } else if (mgr.spotlightId && mgr.peers[mgr.spotlightId] && mgr.peers[mgr.spotlightId].stream && mgr.peers[mgr.spotlightId].stream.getVideoTracks().length) {
        activeVideoTrack = mgr.peers[mgr.spotlightId].stream.getVideoTracks()[0];
      } else if (mgr.localStream && mgr.localStream.getVideoTracks().length && !mgr.isVideoOff) {
        activeVideoTrack = mgr.localStream.getVideoTracks()[0];
      }
      if (activeVideoTrack) {
        var cvt = activeVideoTrack.clone();
        state.recClonedTracks.push(cvt);
        combinedTracks.push(cvt);
      }

      var recStream = new MediaStream(combinedTracks);
      var mimeType = MediaRecorder.isTypeSupported("video/webm;codecs=vp8,opus")
        ? "video/webm;codecs=vp8,opus"
        : (MediaRecorder.isTypeSupported("audio/webm") ? "audio/webm" : "");
      // Cap encoding bitrates so 3-way+ calls never experience CPU/network starvation during recording
      var recOpts = { audioBitsPerSecond: 64000, videoBitsPerSecond: 900000 };
      if (mimeType) recOpts.mimeType = mimeType;
      var mr;
      try {
        mr = new MediaRecorder(recStream, recOpts);
      } catch (_) {
        mr = mimeType ? new MediaRecorder(recStream, { mimeType: mimeType }) : new MediaRecorder(recStream);
      }
      state.recChunks = [];
      mr.ondataavailable = function (ev) {
        if (ev.data && ev.data.size > 0) state.recChunks.push(ev.data);
      };
      mr.onstop = function () {
        var blob = new Blob(state.recChunks, { type: mimeType || "video/webm" });
        if (state.lastRecordingUrl) URL.revokeObjectURL(state.lastRecordingUrl);
        state.lastRecordingUrl = URL.createObjectURL(blob);
        openSummaryModal(true);
      };
      mr.start(1000);
      state.mediaRecorder = mr;
      state.isRecording = true;
      state.recStartTs = Date.now();

      var recBtn = document.getElementById("chat-grp-btn-record");
      if (recBtn) {
        recBtn.style.background = "#ef4444";
        recBtn.title = "Stop Recording";
      }
      var recBadge = document.getElementById("chat-grp-rec-badge");
      if (recBadge) recBadge.style.display = "inline-flex";

      state.recTimer = setInterval(function () {
        var s = Math.floor((Date.now() - state.recStartTs) / 1000);
        var mm = String(Math.floor(s / 60)).padStart(2, "0");
        var ss = String(s % 60).padStart(2, "0");
        var tEl = document.getElementById("chat-grp-rec-time");
        if (tEl) tEl.textContent = mm + ":" + ss;
      }, 1000);

      // Start optional SpeechRecognition live transcript notes
      var SR = window.SpeechRecognition || window.webkitSpeechRecognition;
      if (SR && !state.speechRec) {
        try {
          var sr = new SR();
          sr.continuous = true;
          sr.interimResults = false;
          sr.onresult = function (event) {
            for (var i = event.resultIndex; i < event.results.length; i++) {
              if (event.results[i].isFinal) {
                var txt = event.results[i][0].transcript.trim();
                if (txt) {
                  var speaker = mgr.getSelfInfo().name;
                  state.transcriptLines.push("[" + new Date().toLocaleTimeString([], { hour: "2-digit", minute: "2-digit" }) + "] " + speaker + ": " + txt);
                }
              }
            }
          };
          sr.onerror = function () {};
          sr.start();
          state.speechRec = sr;
        } catch (_) {}
      }
    } catch (err) {
      console.error("[ChatGroupCall] Recording failed:", err);
      if (typeof alert_float === "function") alert_float("danger", "Could not start recording.");
    }
  }

  function stopRecording() {
    state.isRecording = false;
    if (state.recTimer) { clearInterval(state.recTimer); state.recTimer = null; }
    if (state.speechRec) {
      try { state.speechRec.stop(); } catch (_) {}
      state.speechRec = null;
    }
    if (state.mediaRecorder && state.mediaRecorder.state !== "inactive") {
      try { state.mediaRecorder.stop(); } catch (_) {}
    }
    if (state.recClonedTracks && state.recClonedTracks.length) {
      state.recClonedTracks.forEach(function (t) {
        try { t.stop(); } catch (_) {}
      });
      state.recClonedTracks = [];
    }
    if (state.recAudioCtx) {
      try { state.recAudioCtx.close(); } catch (_) {}
      state.recAudioCtx = null;
    }
    var recBtn = document.getElementById("chat-grp-btn-record");
    if (recBtn) {
      recBtn.style.background = "rgba(255,255,255,0.15)";
      recBtn.title = "Record Call";
    }
    var recBadge = document.getElementById("chat-grp-rec-badge");
    if (recBadge) recBadge.style.display = "none";
  }

  function openSummaryModal(fromRecording) {
    var mgr = getMgr();
    if (!mgr || !mgr.container) return;
    var existing = document.getElementById("chat-grp-overlay-modal");
    if (existing) existing.parentNode.removeChild(existing);

    var participants = [mgr.getSelfInfo().name];
    Object.keys(mgr.peers).forEach(function (pid) { participants.push(mgr.peers[pid].name); });

    var modal = document.createElement("div");
    modal.id = "chat-grp-overlay-modal";
    modal.style.cssText = "position:absolute;inset:0;background:rgba(9,13,22,0.85);backdrop-filter:blur(4px);z-index:30;display:flex;align-items:center;justify-content:center;padding:16px;";
    modal.innerHTML =
      '<div style="width:540px;max-width:96%;background:#1e293b;border-radius:14px;padding:20px;border:1px solid rgba(255,255,255,0.12);color:#fff;max-height:90%;overflow:auto;">' +
      '<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">' +
      '<strong style="font-size:15px;">Meeting Notes, Recording & AI Summary</strong>' +
      '<button type="button" id="chat-grp-sum-close" style="background:transparent;border:none;color:#94a3b8;font-size:18px;cursor:pointer;">&times;</button></div>' +
      (fromRecording && state.lastRecordingUrl
        ? '<div style="margin-bottom:12px;padding:10px 12px;background:rgba(16,185,129,0.12);border:1px solid rgba(16,185,129,0.3);border-radius:8px;display:flex;align-items:center;justify-content:space-between;">' +
          '<span style="font-size:12px;color:#34d399;">Recording ready!</span>' +
          '<a href="' + state.lastRecordingUrl + '" download="Q4_Meeting_' + Date.now() + '.webm" style="background:#10b981;color:#0f172a;font-weight:700;padding:5px 12px;border-radius:6px;font-size:11px;text-decoration:none;">Download .webm</a></div>'
        : "") +
      '<label style="display:block;font-size:11px;color:#94a3b8;margin-bottom:4px;">Meeting Transcript / Notes (type or auto-captured)</label>' +
      '<textarea id="chat-grp-notes-input" rows="5" placeholder="Add discussion points, decisions, or action items here..." style="width:100%;background:#0f172a;color:#fff;border:1px solid rgba(255,255,255,0.14);border-radius:8px;padding:10px;font-size:12px;margin-bottom:10px;resize:vertical;">' +
      escapeHtml(state.transcriptLines.join("\n")) +
      "</textarea>" +
      '<div style="display:flex;gap:8px;margin-bottom:12px;">' +
      '<button type="button" id="chat-grp-ai-gen" style="flex:1;background:linear-gradient(135deg,#6366f1,#8b5cf6);color:#fff;border:none;border-radius:8px;padding:9px;font-weight:600;font-size:12px;cursor:pointer;">Generate AI Summary</button>' +
      '<button type="button" id="chat-grp-post-sum" style="background:#2563eb;color:#fff;border:none;border-radius:8px;padding:9px 14px;font-weight:600;font-size:12px;cursor:pointer;display:none;">Post to Group Chat</button>' +
      "</div>" +
      '<div id="chat-grp-ai-output" style="display:none;background:#0f172a;border:1px solid rgba(139,92,246,0.35);border-radius:8px;padding:12px;font-size:12px;line-height:1.5;white-space:pre-wrap;color:#e2e8f0;max-height:190px;overflow:auto;"></div>' +
      "</div>";

    mgr.container.appendChild(modal);
    modal.querySelector("#chat-grp-sum-close").onclick = function () { modal.remove(); };

    var genBtn = modal.querySelector("#chat-grp-ai-gen");
    var postBtn = modal.querySelector("#chat-grp-post-sum");
    var outEl = modal.querySelector("#chat-grp-ai-output");

    genBtn.onclick = function () {
      var notesVal = modal.querySelector("#chat-grp-notes-input").value.trim();
      var chatStr = state.chatMessages.map(function (c) { return c.sender + ": " + c.text; }).join("\n");
      var timerText = (mgr.container.querySelector("span") && mgr.container.querySelector("span:nth-child(4)") ? mgr.container.querySelector("span:nth-child(4)").textContent : "Active");

      genBtn.disabled = true;
      genBtn.textContent = "Summarizing...";

      apiPost(getCallEndpoint("summarize_meeting", "summarizeMeeting"), {
        title: mgr.activeGroupName + " Group Meeting",
        group_name: mgr.activeGroupName,
        duration: timerText,
        participants: participants.join(", "),
        transcript: notesVal,
        chat_log: chatStr,
      }).done(function (res) {
        genBtn.disabled = false;
        genBtn.textContent = "Regenerate Summary";
        if (res && res.success && res.summary) {
          outEl.textContent = res.summary;
          outEl.style.display = "block";
          postBtn.style.display = "inline-flex";
        }
      }).fail(function () {
        genBtn.disabled = false;
        genBtn.textContent = "Generate AI Summary";
      });
    };

    postBtn.onclick = function () {
      var summaryTxt = outEl.textContent.trim() || modal.querySelector("#chat-grp-notes-input").value.trim();
      if (!summaryTxt) return;
      postBtn.disabled = true;
      postBtn.textContent = "Posting...";
      sendToGroupChat(mgr.activeGroupId, summaryTxt)
        .done(function () {
          if (typeof alert_float === "function") alert_float("success", "Meeting summary posted to group chat!");
          modal.remove();
        })
        .fail(function () {
          postBtn.disabled = false;
          postBtn.textContent = "Post to Group Chat";
          if (typeof alert_float === "function") alert_float("danger", "Could not post summary to group chat. Please try again.");
        });
    };
  }

  // ── Attach Extensions to ChatGroupCall ─────────────────────────────
  function attachToGroupCallManager() {
    var mgr = window.ChatGroupCall;
    if (!mgr || mgr._ext) return;

    mgr._ext = {
      canAcceptJoin: function () {
        return !state.isRoomLocked;
      },

      onRenderUI: function (container, topbar, controlsBar, workspaceBody) {
        ensureDrawerStyles();
        state.drawerOpen = false;
        state.unreadChat = 0;
        state.isRoomLocked = false;
        state.chatMessages = [];
        state.transcriptLines = [];

        // Topbar Rec & Lock badges
        var titleBox = topbar.firstChild;
        if (titleBox) {
          var recBadge = document.createElement("span");
          recBadge.id = "chat-grp-rec-badge";
          recBadge.style.cssText = "display:none;align-items:center;gap:5px;background:rgba(239,68,68,0.2);color:#f87171;font-size:11px;font-weight:700;padding:2px 8px;border-radius:999px;border:1px solid rgba(239,68,68,0.4);";
          recBadge.innerHTML = '<span style="width:7px;height:7px;border-radius:50%;background:#ef4444;animation:prchat-rec-pulse 1s infinite;"></span> REC <span id="chat-grp-rec-time">00:00</span>';
          titleBox.appendChild(recBadge);

          var lockBadge = document.createElement("span");
          lockBadge.id = "chat-grp-lock-badge";
          lockBadge.style.cssText = "display:none;align-items:center;gap:4px;background:rgba(245,158,11,0.2);color:#fbbf24;font-size:11px;font-weight:700;padding:2px 8px;border-radius:999px;";
          lockBadge.innerHTML = '<i class="fa fa-lock"></i> Locked';
          titleBox.appendChild(lockBadge);
        }

        // Build side drawer (Chat + People tabs)
        buildSideDrawer(workspaceBody);

        // Add extension buttons into controlsBar right before Leave button
        var leaveBtn = controlsBar.lastChild;

        function makeBtn(id, html, title) {
          var b = document.createElement("button");
          b.id = id;
          b.title = title;
          b.style.cssText =
            "position:relative;width:40px;height:40px;border-radius:50%;border:none;background:rgba(255,255,255,0.15);" +
            "color:#fff;cursor:pointer;font-size:15px;display:inline-flex;align-items:center;justify-content:center;transition:background 0.15s;";
          b.innerHTML = html;
          controlsBar.insertBefore(b, leaveBtn);
          return b;
        }

        var svgs = window.PRCHAT_CALL_SVGS || {};
        var blurBtn = makeBtn("chat-grp-btn-blur", svgs.blur || "✨", "Background Blur / Studio Filter");
        blurBtn.onclick = toggleBackgroundBlur;

        var recBtn = makeBtn("chat-grp-btn-record", svgs.record || "⏺", "Record Call & Transcript");
        recBtn.onclick = toggleRecording;

        var notesBtn = makeBtn("chat-grp-btn-notes", svgs.notes || "📝", "Meeting Notes & AI Summary");
        notesBtn.onclick = function () { openSummaryModal(false); };

        var chatBtn = makeBtn(
          "chat-grp-btn-chat",
          (svgs.chat || "💬") + '<span id="chat-grp-chat-unread" style="display:none;position:absolute;top:-3px;right:-3px;background:#ef4444;color:#fff;font-size:9px;font-weight:700;min-width:16px;height:16px;border-radius:999px;align-items:center;justify-content:center;padding:0 4px;">0</span>',
          "In-Call Chat"
        );
        chatBtn.onclick = function () { toggleDrawer("chat"); };

        var pplBtn = makeBtn("chat-grp-btn-people", svgs.users || "👥", "Participants & Ring Status");
        pplBtn.onclick = function () { toggleDrawer("people"); };

        var devBtn = makeBtn("chat-grp-btn-devices", svgs.settings || "⚙", "Switch Audio / Video Devices");
        devBtn.onclick = openDeviceSwitcher;

        if (mgr.isCaller) {
          var endAllBtn = document.createElement("button");
          endAllBtn.id = "chat-grp-btn-end-all";
          endAllBtn.title = "End Meeting for Everyone";
          endAllBtn.style.cssText =
            "background:rgba(239,68,68,0.18);color:#fca5a5;border:1px solid rgba(239,68,68,0.45);border-radius:999px;padding:8px 14px;" +
            "font-weight:600;font-size:12px;display:inline-flex;align-items:center;gap:6px;cursor:pointer;";
          endAllBtn.innerHTML = (svgs.power || "") + " <span>End All</span>";
          endAllBtn.onclick = endCallForAll;
          controlsBar.appendChild(endAllBtn);
        }

        startStatsMonitor();
      },

      onInviteResponse: function (res) {
        state.invitedMembers = {};
        if (res && res.member_details && res.member_details.length) {
          res.member_details.forEach(function (m) {
            state.invitedMembers[m.id] = m;
          });
          renderPeopleList();

          if (state.noAnswerTimer) clearTimeout(state.noAnswerTimer);
          state.noAnswerTimer = setTimeout(function () {
            var changed = false;
            Object.keys(state.invitedMembers).forEach(function (mid) {
              if (state.invitedMembers[mid].status === "ringing" && !mgr.peers[mid]) {
                state.invitedMembers[mid].status = "no_answer";
                changed = true;
              }
            });
            if (changed) renderPeopleList();
          }, 45000);
        }
      },

      onLocalStream: function (stream) {
        registerAudioStream("self", stream);
      },

      onPeerTileAdded: function (peerId) {
        if (state.invitedMembers[peerId]) {
          state.invitedMembers[peerId].status = "joined";
        }
        renderPeopleList();
      },

      onPeerTrack: function (peerId, peerObj) {
        if (peerObj && peerObj.stream) {
          registerAudioStream(peerId, peerObj.stream);
        }
      },

      onSignal: function (signalType, fromId, fromName, data) {
        switch (signalType) {
          case "join":
            if (state.invitedMembers[fromId]) state.invitedMembers[fromId].status = "joined";
            renderPeopleList();
            break;
          case "leave":
            if (state.invitedMembers[fromId]) state.invitedMembers[fromId].status = "left";
            if (state.analyzers[fromId] && state.analyzers[fromId].clonedTrack) {
              try { state.analyzers[fromId].clonedTrack.stop(); } catch (_) {}
            }
            delete state.analyzers[fromId];
            renderPeopleList();
            break;
          case "decline":
            if (state.invitedMembers[fromId]) state.invitedMembers[fromId].status = "declined";
            renderPeopleList();
            break;
          case "mute":
          case "hand":
            renderPeopleList();
            break;
          case "chat":
            if (data && data.text) {
              appendChatBubble(fromName || "Peer", data.text, false);
            }
            break;
          case "lock":
            state.isRoomLocked = !!(data && data.locked);
            var lockBadge = document.getElementById("chat-grp-lock-badge");
            if (lockBadge) lockBadge.style.display = state.isRoomLocked ? "inline-flex" : "none";
            mgr.setStatus(state.isRoomLocked ? "Host locked this room" : "Host unlocked this room");
            break;
          case "locked":
            if (typeof alert_float === "function") alert_float("warning", "This meeting room is currently locked by the host.");
            mgr.cleanup();
            break;
          case "end-all":
            if (typeof alert_float === "function") alert_float("info", "Meeting ended by " + (fromName || "host"));
            mgr.cleanup();
            break;
        }
      },

      onCleanup: function () {
        if (state.isRecording) stopRecording();
        if (state.isBlurOn) stopBackgroundBlur();
        if (state.analyzerTimer) { clearInterval(state.analyzerTimer); state.analyzerTimer = null; }
        if (state.statsTimer) { clearInterval(state.statsTimer); state.statsTimer = null; }
        if (state.noAnswerTimer) { clearTimeout(state.noAnswerTimer); state.noAnswerTimer = null; }
        Object.keys(state.analyzers).forEach(function (k) {
          if (state.analyzers[k] && state.analyzers[k].clonedTrack) {
            try { state.analyzers[k].clonedTrack.stop(); } catch (_) {}
          }
        });
        if (state.audioCtx) { try { state.audioCtx.close(); } catch (_) {} state.audioCtx = null; }
        state.analyzers = {};
        state.invitedMembers = {};
        state.drawerOpen = false;
        state.isRoomLocked = false;
      },
    };
  }

  // Attach immediately and re-verify on DOMReady
  attachToGroupCallManager();
  document.addEventListener("DOMContentLoaded", attachToGroupCallManager);

  // ── Schedule Meeting & Calendar (.ics) UI ──────────────────────────
  var PrchatMeetingScheduler = {
    openModal: function (groupId, groupName) {
      if (!groupId) {
        var $ag = $("#frame ul.chat_groups_list li.active, .chat_groups_list li.group_selector.selected").first();
        groupId = $ag.attr("id");
      }
      if (!groupId) {
        if (typeof alert_float === "function") alert_float("warning", "Please select a group first");
        return;
      }
      if (!groupName) {
        var $g = $("#frame ul.chat_groups_list li#" + groupId);
        groupName = ($g.find(".group_name_main, .group_name").first().text() || $g.attr("data-channel") || "Group #" + groupId).replace(/^presence-/, "").trim();
      }

      var old = document.getElementById("prchat-schedule-meeting-modal");
      if (old) old.remove();

      // Default to next 30-min block
      var d = new Date(Date.now() + 30 * 60000);
      d.setMinutes(d.getMinutes() - (d.getMinutes() % 15));
      var pad = function (n) { return String(n).padStart(2, "0"); };
      var defaultDt = d.getFullYear() + "-" + pad(d.getMonth() + 1) + "-" + pad(d.getDate()) + "T" + pad(d.getHours()) + ":" + pad(d.getMinutes());

      var wrap = document.createElement("div");
      wrap.id = "prchat-schedule-meeting-modal";
      wrap.style.cssText = "position:fixed;inset:0;background:rgba(15,23,42,0.72);backdrop-filter:blur(4px);z-index:10000005;display:flex;align-items:center;justify-content:center;padding:16px;";
      wrap.innerHTML =
        '<div style="width:430px;max-width:95vw;background:#1e293b;border-radius:14px;padding:22px;color:#fff;border:1px solid rgba(255,255,255,0.12);box-shadow:0 24px 64px rgba(0,0,0,0.5);">' +
        '<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;">' +
        '<strong style="font-size:16px;"><i class="fa fa-calendar-plus-o" style="color:#38bdf8;margin-right:6px;"></i> Schedule Group Meeting</strong>' +
        '<button type="button" id="prchat-sched-close" style="background:transparent;border:none;color:#94a3b8;font-size:18px;cursor:pointer;"><i class="fa fa-times"></i></button></div>' +
        '<div style="margin-bottom:12px;"><label style="display:block;font-size:12px;color:#94a3b8;margin-bottom:5px;">Group</label>' +
        '<div style="background:#0f172a;padding:8px 12px;border-radius:8px;font-size:13px;font-weight:600;color:#38bdf8;"><i class="fa fa-users"></i> ' + escapeHtml(groupName) + "</div></div>" +
        '<div style="margin-bottom:12px;"><label style="display:block;font-size:12px;color:#94a3b8;margin-bottom:5px;">Meeting Title</label>' +
        '<input type="text" id="prchat-sched-title" value="' + escapeHtml(groupName + " Team Sync") + '" style="width:100%;background:#0f172a;color:#fff;border:1px solid rgba(255,255,255,0.15);border-radius:8px;padding:9px 12px;font-size:13px;"></div>' +
        '<div style="margin-bottom:12px;"><label style="display:block;font-size:12px;color:#94a3b8;margin-bottom:5px;">Date & Time</label>' +
        '<input type="datetime-local" id="prchat-sched-dt" value="' + defaultDt + '" style="width:100%;background:#0f172a;color:#fff;border:1px solid rgba(255,255,255,0.15);border-radius:8px;padding:9px 12px;font-size:13px;"></div>' +
        '<div style="margin-bottom:18px;display:flex;gap:14px;">' +
        '<label style="display:flex;align-items:center;gap:6px;font-size:13px;cursor:pointer;"><input type="radio" name="prchat_sched_type" value="1" checked> Video Call</label>' +
        '<label style="display:flex;align-items:center;gap:6px;font-size:13px;cursor:pointer;"><input type="radio" name="prchat_sched_type" value="0"> Voice Call</label></div>' +
        '<button type="button" id="prchat-sched-submit" style="width:100%;background:#2563eb;color:#fff;border:none;border-radius:8px;padding:11px;font-weight:700;font-size:13px;cursor:pointer;"><i class="fa fa-calendar-check-o"></i> Create Invite & Notify Group</button>' +
        "</div>";

      document.body.appendChild(wrap);
      wrap.querySelector("#prchat-sched-close").onclick = function () { wrap.remove(); };

      var subBtn = wrap.querySelector("#prchat-sched-submit");
      subBtn.onclick = function () {
        var title = wrap.querySelector("#prchat-sched-title").value.trim() || (groupName + " Meeting");
        var dtVal = wrap.querySelector("#prchat-sched-dt").value;
        var isVid = wrap.querySelector("input[name='prchat_sched_type']:checked").value === "1";

        if (!dtVal) return;
        subBtn.disabled = true;
        subBtn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Scheduling...';

        apiPost(getCallEndpoint("schedule_meeting", "scheduleMeeting"), {
          group_id: groupId,
          group_name: groupName,
          title: title,
          scheduled_at: dtVal,
          is_video: isVid ? 1 : 0,
        }).done(function (res) {
          if (res && res.success) {
            // Post clean invite card to the group chat
            var msgTag = "[MEETING_INVITE:" + (isVid ? "video" : "voice") + ":" + groupId + ":" + encodeURIComponent(res.title) + ":" + encodeURIComponent(res.scheduled_at) + ":" + res.call_id + "]";
            sendToGroupChat(groupId, msgTag);
            if (navigator.clipboard && res.join_url) {
              navigator.clipboard.writeText(res.join_url).catch(function () {});
            }
            if (res.ics_content) {
              PrchatMeetingScheduler.downloadIcs(res.ics_content, res.title.replace(/[^a-zA-Z0-9_-]/g, "_") + ".ics");
            }
            if (typeof alert_float === "function") {
              alert_float("success", "Meeting scheduled, link copied & calendar (.ics) downloaded!");
            }
            wrap.remove();
          } else {
            subBtn.disabled = false;
            subBtn.textContent = "Create Invite & Notify Group";
          }
        }).fail(function () {
          subBtn.disabled = false;
          subBtn.textContent = "Create Invite & Notify Group";
        });
      };
    },

    downloadIcs: function (icsText, filename) {
      var blob = new Blob([icsText], { type: "text/calendar;charset=utf-8" });
      var url = URL.createObjectURL(blob);
      var a = document.createElement("a");
      a.href = url;
      a.download = filename || "Q4_Meeting.ics";
      document.body.appendChild(a);
      a.click();
      setTimeout(function () {
        if (a.parentNode) a.parentNode.removeChild(a);
        URL.revokeObjectURL(url);
      }, 200);
    },

    downloadInviteIcs: function (title, scheduledAt, groupId, callId, isVideo) {
      var ts = Date.parse(scheduledAt.replace(" ", "T")) || Date.now();
      var fmt = function (d) { return new Date(d).toISOString().replace(/[-:]/g, "").split(".")[0] + "Z"; };
      var joinUrl = window.location.origin + "/admin/prchat/Prchat_Controller/chat_full_view?tab=groups&group=" + groupId + "&join_call=" + encodeURIComponent(callId) + "&video=" + (isVideo ? "1" : "0");
      var ics = "BEGIN:VCALENDAR\r\nVERSION:2.0\r\nPRODID:-//Q4ILTD//Q4 Chat Meeting//EN\r\nBEGIN:VEVENT\r\n" +
        "UID:" + callId + "@q4chat\r\nDTSTAMP:" + fmt(Date.now()) + "\r\nDTSTART:" + fmt(ts) + "\r\nDTEND:" + fmt(ts + 3600000) + "\r\n" +
        "SUMMARY:" + title + "\r\nDESCRIPTION:Join Q4 Chat Meeting: " + joinUrl + "\r\nLOCATION:" + joinUrl + "\r\nEND:VEVENT\r\nEND:VCALENDAR\r\n";
      this.downloadIcs(ics, title.replace(/[^a-zA-Z0-9_-]/g, "_") + ".ics");
    },
  };

  window.PrchatMeetingScheduler = PrchatMeetingScheduler;
})(window, document);
