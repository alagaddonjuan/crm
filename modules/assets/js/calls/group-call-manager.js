/**
 * Q4 Chat Group Call Manager
 * Native In-CRM Multi-Party WebRTC Group Voice & Video Calling
 * Supports active dialing/ringing across group members, video grid, screen sharing, and audio/video controls.
 */
(function (window, document) {
  "use strict";

  function getIceServers() {
    if (typeof window.getPrchatIceServers === "function") {
      return window.getPrchatIceServers();
    }
    return [
      { urls: ["stun:stun.l.google.com:19302", "stun:stun1.l.google.com:19302", "stun:openrelay.metered.ca:80"] },
      {
        urls: [
          "turn:openrelay.metered.ca:80",
          "turn:openrelay.metered.ca:443",
          "turn:openrelay.metered.ca:443?transport=tcp",
          "turns:openrelay.metered.ca:443?transport=tcp",
        ],
        username: "openrelayproject",
        credential: "openrelayproject",
      },
    ];
  }

  function getCsrfData() {
    var data = {};
    if (window.PRCHAT_CSRF && window.PRCHAT_CSRF.name) {
      data[window.PRCHAT_CSRF.name] = window.PRCHAT_CSRF.hash;
    }
    return data;
  }

  function postData(url, params) {
    var fullParams = Object.assign({}, params, getCsrfData());
    return $.ajax({
      url: url,
      type: "POST",
      dataType: "json",
      data: fullParams,
    });
  }

  var SVGS = {
    micOn: '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 1a3 3 0 0 0-3 3v8a3 3 0 0 0 6 0V4a3 3 0 0 0-3-3z"/><path d="M19 10v2a7 7 0 0 1-14 0v-2"/><line x1="12" y1="19" x2="12" y2="23"/><line x1="8" y1="23" x2="16" y2="23"/></svg>',
    micOff: '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="1" y1="1" x2="23" y2="23"/><path d="M9 9v3a3 3 0 0 0 5.12 2.12M15 9.34V4a3 3 0 0 0-5.94-.6"/><path d="M17 16.95A7 7 0 0 1 5 12v-2m14 0v2a7 7 0 0 1-.11 1.23"/><line x1="12" y1="19" x2="12" y2="23"/><line x1="8" y1="23" x2="16" y2="23"/></svg>',
    camOn: '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="23 7 16 12 23 17 23 7"/><rect x="1" y="5" width="15" height="14" rx="2" ry="2"/></svg>',
    camOff: '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 16v1a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2h2m5.66 0H14a2 2 0 0 1 2 2v3.34l1 1L23 7v10"/><line x1="1" y1="1" x2="23" y2="23"/></svg>',
    screen: '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="3" width="20" height="14" rx="2" ry="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/></svg>',
    stop: '<svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><rect x="5" y="5" width="14" height="14" rx="2"/></svg>',
    smile: '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M8 14s1.5 2 4 2 4-2 4-2"/><line x1="9" y1="9" x2="9.01" y2="9"/><line x1="15" y1="9" x2="15.01" y2="9"/></svg>',
    record: '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="4" fill="currentColor"/></svg>',
    notes: '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>',
    chat: '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>',
    users: '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>',
    blur: '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l1.912 5.813a2 2 0 0 0 1.275 1.275L21 12l-5.813 1.912a2 2 0 0 0-1.275 1.275L12 21l-1.912-5.813a2 2 0 0 0-1.275-1.275L3 12l5.813-1.912a2 2 0 0 0 1.275-1.275L12 3z"/></svg>',
    settings: '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>',
    muteAll: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"/><line x1="23" y1="9" x2="17" y2="15"/><line x1="17" y1="9" x2="23" y2="15"/></svg>',
    hangup: '<svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M12 9c-1.6 0-3.15.25-4.6.72v3.1c0 .39-.23.74-.56.9-.98.49-1.87 1.12-2.66 1.85-.18.18-.43.28-.7.28-.28 0-.53-.11-.71-.29L.29 13.08c-.18-.17-.29-.42-.29-.7 0-.28.11-.53.29-.71C3.34 8.78 7.46 7 12 7s8.66 1.78 11.71 4.67c.18.18.29.43.29.71 0 .28-.11.53-.29.71l-2.48 2.48c-.18.18-.43.29-.71.29-.27 0-.52-.11-.7-.28-.79-.74-1.69-1.36-2.67-1.85-.33-.16-.56-.5-.56-.9v-3.1C15.15 9.25 13.6 9 12 9z"/></svg>',
    minimize: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="5" y1="12" x2="19" y2="12"/></svg>',
    restore: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="5" y="7" width="12" height="12" rx="1"/><path d="M9 7V5a1 1 0 0 1 1-1h9a1 1 0 0 1 1 1v9a1 1 0 0 1-1 1h-2"/></svg>',
    expand: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 3 21 3 21 9"/><polyline points="9 21 3 21 3 15"/><line x1="21" y1="3" x2="14" y2="10"/><line x1="3" y1="21" x2="10" y2="14"/></svg>',
    compress: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="4 14 10 14 10 20"/><polyline points="20 10 14 10 14 4"/><line x1="14" y1="10" x2="21" y2="3"/><line x1="3" y1="21" x2="10" y2="14"/></svg>',
    pin: '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 17v5"/><path d="M9 10.76a2 2 0 0 1-1.11 1.79l-1.78.9A2 2 0 0 0 5 15.24V16a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1v-.76a2 2 0 0 0-1.11-1.79l-1.78-.9A2 2 0 0 1 15 10.76V7a1 1 0 0 1 1-1 2 2 0 0 0 0-4H8a2 2 0 0 0 0 4 1 1 0 0 1 1 1z"/></svg>',
    power: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18.36 6.64a9 9 0 1 1-12.73 0"/><line x1="12" y1="2" x2="12" y2="12"/></svg>',
  };
  window.PRCHAT_CALL_SVGS = SVGS;

  var ChatGroupCall = {
    activeCallId: null,
    activeGroupId: null,
    activeGroupName: "",
    isVideo: false,
    isCaller: false,
    localStream: null,
    screenStream: null,
    isMuted: false,
    isVideoOff: false,
    isSharingScreen: false,
    isHandRaised: false,
    isMinimized: false,
    isFullscreen: false,
    spotlightId: null,
    sharingPeerId: null,
    peers: {}, // peerId -> { pc, name, avatar, stream, pendingCandidates, tileEl, videoEl, audioEl, isSharingScreen, isHandRaised }
    timerInterval: null,
    dialingAudio: null,
    container: null,
    gridEl: null,
    statusEl: null,
    participantCountEl: null,

    getSelfInfo: function () {
      var staffId = window.userSessionId || (typeof current_user !== "undefined" ? current_user.staffid : null) || 0;
      var staffName = "";
      try {
        if (typeof current_user !== "undefined" && current_user) {
          staffName = ((current_user.firstname || "") + " " + (current_user.lastname || "")).trim();
        }
      } catch (_) {}
      if (!staffName) {
        staffName = $("body").find("#sidepanel #profile .wrap p, .staff-profile-name").first().text().trim() || "You";
      }
      var avatar = $("body").find("#sidepanel #profile #profile-img, #sidepanel #profile .wrap img").first().attr("src") || "";
      return { id: parseInt(staffId, 10), name: staffName, avatar: avatar };
    },

    /**
     * Start a new group call (Caller)
     */
    start: function (groupId, groupName, isVideo, optionalCallId) {
      var self = this;
      if (self.activeCallId) {
        if (typeof alert_float === "function") {
          alert_float("warning", "You are already in a call.");
        }
        return;
      }

      var callId = optionalCallId || ("grp_call_" + groupId + "_" + Date.now());
      self.activeCallId = callId;
      self.activeGroupId = groupId;
      self.activeGroupName = groupName || "Group #" + groupId;
      self.isVideo = !!isVideo;
      self.isCaller = true;
      self.peers = {};
      self.isMuted = false;
      self.isVideoOff = !isVideo;
      self.isSharingScreen = false;
      self.isHandRaised = false;
      self.isMinimized = false;
      self.isFullscreen = false;
      self.spotlightId = null;
      self.sharingPeerId = null;

      // Acquire media
      var constraints = {
        audio: true,
        video: isVideo ? { width: { ideal: 640 }, height: { ideal: 480 } } : false,
      };

      navigator.mediaDevices
        .getUserMedia(constraints)
        .catch(function (err) {
          console.warn("[ChatGroupCall] Video/Audio failed, retrying audio only:", err);
          return navigator.mediaDevices.getUserMedia({ audio: true, video: false });
        })
        .then(function (stream) {
          self.localStream = stream;
          self.isVideoOff = stream.getVideoTracks().length === 0;
          self.renderUI();
          self.addSelfTile();
          self.startDialingChime();
          self.setStatus("Dialing group members... waiting for others to join");

          // Dispatch startGroupCall signaling to backend
          var startUrl = (window.PRCHAT_CALLS && window.PRCHAT_CALLS.start_group_call) || (admin_url ? admin_url("prchat/Calls_Controller/startGroupCall") : "/admin/prchat/Calls_Controller/startGroupCall");
          postData(startUrl, {
            group_id: groupId,
            group_name: self.activeGroupName,
            call_id: callId,
            is_video: isVideo ? 1 : 0,
          }).done(function (res) {
            console.log("[ChatGroupCall] Group invite sent to members:", res);
            if (self._ext && typeof self._ext.onInviteResponse === "function") {
              self._ext.onInviteResponse(res);
            }
          });
        })
        .catch(function (err) {
          console.error("[ChatGroupCall] Media access error:", err);
          self.cleanup();
          if (typeof alert_float === "function") {
            alert_float("danger", "Could not access microphone/camera. Please check permissions.");
          }
        });
    },

    /**
     * Join an existing group call (Callee after accepting)
     */
    join: function (groupId, groupName, isVideo, callId) {
      var self = this;
      if (self.activeCallId && self.activeCallId === callId) {
        return; // already in this call
      }
      if (self.activeCallId) {
        self.leave();
      }

      self.activeCallId = callId;
      self.activeGroupId = groupId;
      self.activeGroupName = groupName || "Group #" + groupId;
      self.isVideo = !!isVideo;
      self.isCaller = false;
      self.peers = {};
      self.isMuted = false;
      self.isVideoOff = !isVideo;
      self.isSharingScreen = false;
      self.isHandRaised = false;
      self.isMinimized = false;
      self.isFullscreen = false;
      self.spotlightId = null;
      self.sharingPeerId = null;

      var constraints = {
        audio: true,
        video: isVideo ? { width: { ideal: 640 }, height: { ideal: 480 } } : false,
      };

      navigator.mediaDevices
        .getUserMedia(constraints)
        .catch(function (err) {
          console.warn("[ChatGroupCall] Video/Audio failed, retrying audio only:", err);
          return navigator.mediaDevices.getUserMedia({ audio: true, video: false });
        })
        .then(function (stream) {
          self.localStream = stream;
          self.isVideoOff = stream.getVideoTracks().length === 0;
          self.renderUI();
          self.addSelfTile();
          self.setStatus("Connecting to group call...");

          // Announce join to room
          var selfInfo = self.getSelfInfo();
          self.postSignal({
            signal_type: "join",
            group_id: groupId,
            call_id: callId,
            to_id: 0, // broadcast
            signal_data: JSON.stringify({
              name: selfInfo.name,
              avatar: selfInfo.avatar,
              isVideo: isVideo,
            }),
          });
        })
        .catch(function (err) {
          console.error("[ChatGroupCall] Media access error:", err);
          self.cleanup();
          if (typeof alert_float === "function") {
            alert_float("danger", "Could not access microphone/camera.");
          }
        });
    },

    /**
     * Handle incoming group call invite from Pusher
     */
    incomingInvite: function (payload) {
      var self = this;
      if (!payload || !payload.call_id) return;

      var selfInfo = self.getSelfInfo();
      if (parseInt(payload.caller_id, 10) === selfInfo.id) {
        return; // Ignore own invite
      }

      // If already in this call, ignore
      if (self.activeCallId === payload.call_id) {
        return;
      }

      var callerName = payload.caller_name || "Staff";
      var groupName = payload.group_name || "Group #" + payload.group_id;
      var isVideo = !!(payload.is_video === true || payload.is_video === 1 || payload.is_video === "1");

      if (window.ChatCallUI && typeof window.ChatCallUI.showIncomingCall === "function") {
        window.ChatCallUI.showIncomingCall(
          callerName + ' (' + groupName + ')',
          function () {
            // Accepted
            self.join(payload.group_id, groupName, isVideo, payload.call_id);
          },
          function () {
            // Declined
            self.postSignal({
              signal_type: "decline",
              to_id: payload.caller_id,
              group_id: payload.group_id,
              call_id: payload.call_id,
            });
          },
          {
            avatarUrl: payload.caller_avatar,
            isVideo: isVideo,
          }
        );
      }
    },

    /**
     * Handle incoming group signal from Pusher
     */
    handleSignal: function (payload) {
      var self = this;
      if (!payload || !self.activeCallId) return;
      if (payload.call_id && payload.call_id !== self.activeCallId) return;

      var selfInfo = self.getSelfInfo();
      var fromId = parseInt(payload.from_id, 10);
      if (fromId === selfInfo.id) return; // ignore self

      var signalType = payload.signal_type;
      var signalData = payload.signal_data;
      if (typeof signalData === "string") {
        try {
          signalData = JSON.parse(signalData);
        } catch (_) {}
      }

      console.log("[ChatGroupCall] Signal received:", signalType, "from:", fromId);

      switch (signalType) {
        case "join":
          if (self._ext && typeof self._ext.canAcceptJoin === "function" && !self._ext.canAcceptJoin(fromId)) {
            self.postSignal({ signal_type: "locked", to_id: fromId, signal_data: { by: self.getSelfInfo().name } });
            return;
          }
          self.stopDialingChime();
          self.setStatus("In call");
          self.initiatePeerConnection(fromId, payload.from_name, payload.from_avatar);
          if (self._ext && typeof self._ext.onSignal === "function") {
            self._ext.onSignal("join", fromId, payload.from_name, signalData);
          }
          // Sync our current state (muted, hand raised, screen share) to newly joined peer
          setTimeout(function () {
            if (!self.activeCallId) return;
            if (self.isMuted) {
              self.postSignal({ signal_type: "mute", to_id: fromId, signal_data: { isMuted: true } });
            }
            if (self.isHandRaised) {
              self.postSignal({ signal_type: "hand", to_id: fromId, signal_data: { raised: true } });
            }
            if (self.isSharingScreen) {
              self.postSignal({ signal_type: "screen", to_id: fromId, signal_data: { isSharing: true } });
            }
          }, 400);
          break;

        case "offer":
          self.stopDialingChime();
          self.setStatus("In call");
          self.handleOffer(fromId, payload.from_name, payload.from_avatar, signalData);
          if (self._ext && typeof self._ext.onSignal === "function") {
            self._ext.onSignal("offer", fromId, payload.from_name, signalData);
          }
          break;

        case "answer":
          self.handleAnswer(fromId, signalData);
          break;

        case "ice":
          self.handleIceCandidate(fromId, signalData);
          break;

        case "leave":
          self.removePeer(fromId);
          if (self._ext && typeof self._ext.onSignal === "function") {
            self._ext.onSignal("leave", fromId, payload.from_name, signalData);
          }
          break;

        case "mute":
          self.updatePeerMute(fromId, signalData && signalData.isMuted);
          if (self._ext && typeof self._ext.onSignal === "function") {
            self._ext.onSignal("mute", fromId, payload.from_name, signalData);
          }
          break;

        case "mute-all":
          self.handleRemoteMuteAll(payload.from_name || "Host");
          break;

        case "reaction":
          self.handleIncomingReaction(fromId, payload.from_name, signalData);
          break;

        case "hand":
          self.updatePeerHand(fromId, payload.from_name, !!(signalData && signalData.raised));
          if (self._ext && typeof self._ext.onSignal === "function") {
            self._ext.onSignal("hand", fromId, payload.from_name, signalData);
          }
          break;

        case "screen":
          self.updatePeerScreenShare(fromId, payload.from_name, !!(signalData && signalData.isSharing));
          break;

        case "decline":
          console.log("[ChatGroupCall] Peer declined:", fromId);
          if (self._ext && typeof self._ext.onSignal === "function") {
            self._ext.onSignal("decline", fromId, payload.from_name, signalData);
          }
          break;

        default:
          if (self._ext && typeof self._ext.onSignal === "function") {
            self._ext.onSignal(signalType, fromId, payload.from_name, signalData);
          }
          break;
      }
    },

    /**
     * Post a signal to backend relay
     */
    postSignal: function (data) {
      var self = this;
      var signalUrl = (window.PRCHAT_CALLS && window.PRCHAT_CALLS.group_signal) || (admin_url ? admin_url("prchat/Calls_Controller/groupSignal") : "/admin/prchat/Calls_Controller/groupSignal");
      var params = {
        group_id: self.activeGroupId,
        call_id: self.activeCallId,
        to_id: data.to_id || 0,
        signal_type: data.signal_type,
        signal_data: typeof data.signal_data === "object" ? JSON.stringify(data.signal_data) : data.signal_data || "",
      };
      if (!params.to_id && self.peers) {
        params.peer_ids = Object.keys(self.peers).join(",");
      }
      return postData(signalUrl, params);
    },

    /**
     * Create RTCPeerConnection for a remote peer
     */
    createPeerConnection: function (peerId, name, avatar) {
      var self = this;
      var pc = new RTCPeerConnection({
        iceServers: getIceServers(),
        iceCandidatePoolSize: 4,
      });
      var peerObj = {
        pc: pc,
        name: name || "Staff #" + peerId,
        avatar: avatar || "",
        stream: null,
        pendingCandidates: [],
        tileEl: null,
        videoEl: null,
        audioEl: null,
        isSharingScreen: false,
        isHandRaised: false,
      };
      self.peers[peerId] = peerObj;

      // Add local stream tracks (use active screen share track if currently sharing)
      var activeScreenTrack = (self.isSharingScreen && self.screenStream) ? self.screenStream.getVideoTracks()[0] : null;
      if (self.localStream) {
        self.localStream.getAudioTracks().forEach(function (track) {
          pc.addTrack(track, self.localStream);
        });
        if (!activeScreenTrack) {
          self.localStream.getVideoTracks().forEach(function (track) {
            pc.addTrack(track, self.localStream);
          });
        }
      }
      if (activeScreenTrack && self.screenStream) {
        pc.addTrack(activeScreenTrack, self.screenStream);
      }

      // Handle remote tracks
      pc.ontrack = function (event) {
        console.log("[ChatGroupCall] Remote track from peer", peerId, event.track.kind);
        if (event.streams && event.streams[0]) {
          peerObj.stream = event.streams[0];
        } else if (event.track) {
          if (!peerObj.stream) peerObj.stream = new MediaStream();
          if (!peerObj.stream.getTrackById(event.track.id)) {
            peerObj.stream.addTrack(event.track);
          }
        }
        if (peerObj.videoEl) {
          if (peerObj.videoEl.srcObject !== peerObj.stream) {
            peerObj.videoEl.srcObject = peerObj.stream;
          }
          if (peerObj.videoEl.paused) {
            peerObj.videoEl.play().catch(function () {});
          }
        }
        if (peerObj.audioEl) {
          peerObj.audioEl.muted = false;
          peerObj.audioEl.volume = 1.0;
          if (peerObj.audioEl.srcObject !== peerObj.stream) {
            peerObj.audioEl.srcObject = peerObj.stream;
          }
          if (peerObj.audioEl.paused) {
            peerObj.audioEl.play().catch(function () {});
          }
        }
        if (event.track) {
          event.track.onunmute = function () {
            if (event.track.kind === "audio" && peerObj.audioEl) {
              peerObj.audioEl.muted = false;
              peerObj.audioEl.volume = 1.0;
              if (peerObj.audioEl.srcObject !== peerObj.stream) {
                peerObj.audioEl.srcObject = peerObj.stream;
              }
              if (peerObj.audioEl.paused) {
                peerObj.audioEl.play().catch(function () {});
              }
            }
            self.updatePeerTile(peerId);
          };
        }
        self.updatePeerTile(peerId);
        if (self._ext && typeof self._ext.onPeerTrack === "function") {
          self._ext.onPeerTrack(peerId, peerObj);
        }
      };

      // Handle ICE candidates
      pc.onicecandidate = function (event) {
        if (event.candidate) {
          self.postSignal({
            signal_type: "ice",
            to_id: peerId,
            signal_data: event.candidate,
          });
        }
      };

      pc.onconnectionstatechange = function () {
        console.log("[ChatGroupCall] Peer", peerId, "connection state:", pc.connectionState);
        if (pc.connectionState === "connected") {
          if (peerObj._disconnectTimer) {
            clearTimeout(peerObj._disconnectTimer);
            peerObj._disconnectTimer = null;
          }
          if (peerObj.audioEl && peerObj.audioEl.paused && peerObj.audioEl.srcObject) {
            peerObj.audioEl.play().catch(function () {});
          }
        } else if (pc.connectionState === "disconnected" || pc.connectionState === "failed") {
          if (pc.connectionState === "failed" && typeof pc.restartIce === "function") {
            try { pc.restartIce(); } catch (_) {}
          }
          if (!peerObj._disconnectTimer) {
            var graceMs = pc.connectionState === "failed" ? 8000 : 15000;
            peerObj._disconnectTimer = setTimeout(function () {
              peerObj._disconnectTimer = null;
              if (peerObj.pc && (peerObj.pc.connectionState === "disconnected" || peerObj.pc.connectionState === "failed" || peerObj.pc.connectionState === "closed")) {
                // Attempt one soft ICE restart before giving up
                if (typeof peerObj.pc.restartIce === "function" && peerObj.pc.connectionState === "disconnected") {
                  try { peerObj.pc.restartIce(); } catch (_) {}
                  return;
                }
                self.removePeer(peerId);
              }
            }, graceMs);
          }
        } else if (pc.connectionState === "closed") {
          self.removePeer(peerId);
        }
      };

      self.addPeerTile(peerId, name, avatar);
      return peerObj;
    },

    /**
     * Peer joins -> existing peer sends offer
     */
    initiatePeerConnection: function (peerId, name, avatar) {
      var self = this;
      var peerObj = self.peers[peerId] || self.createPeerConnection(peerId, name, avatar);
      peerObj.pc
        .createOffer()
        .then(function (offer) {
          return peerObj.pc.setLocalDescription(offer);
        })
        .then(function () {
          self.postSignal({
            signal_type: "offer",
            to_id: peerId,
            signal_data: peerObj.pc.localDescription,
          });
        })
        .catch(function (err) {
          console.error("[ChatGroupCall] Error creating offer for peer", peerId, err);
        });
    },

    /**
     * Receive offer -> send answer
     */
    handleOffer: function (peerId, name, avatar, offerData) {
      var self = this;
      var peerObj = self.peers[peerId] || self.createPeerConnection(peerId, name, avatar);
      var rtcDesc = new RTCSessionDescription(offerData);

      peerObj.pc
        .setRemoteDescription(rtcDesc)
        .then(function () {
          // Flush pending candidates
          if (peerObj.pendingCandidates && peerObj.pendingCandidates.length) {
            peerObj.pendingCandidates.forEach(function (c) {
              peerObj.pc.addIceCandidate(c).catch(function () {});
            });
            peerObj.pendingCandidates = [];
          }
          return peerObj.pc.createAnswer();
        })
        .then(function (answer) {
          return peerObj.pc.setLocalDescription(answer);
        })
        .then(function () {
          self.postSignal({
            signal_type: "answer",
            to_id: peerId,
            signal_data: peerObj.pc.localDescription,
          });
        })
        .catch(function (err) {
          console.error("[ChatGroupCall] Error handling offer from peer", peerId, err);
        });
    },

    /**
     * Receive answer
     */
    handleAnswer: function (peerId, answerData) {
      var self = this;
      var peerObj = self.peers[peerId];
      if (!peerObj || !peerObj.pc) return;
      var rtcDesc = new RTCSessionDescription(answerData);

      peerObj.pc
        .setRemoteDescription(rtcDesc)
        .then(function () {
          if (peerObj.pendingCandidates && peerObj.pendingCandidates.length) {
            peerObj.pendingCandidates.forEach(function (c) {
              peerObj.pc.addIceCandidate(c).catch(function () {});
            });
            peerObj.pendingCandidates = [];
          }
        })
        .catch(function (err) {
          console.error("[ChatGroupCall] Error setting remote description from answer", err);
        });
    },

    /**
     * Receive ICE candidate
     */
    handleIceCandidate: function (peerId, candidateData) {
      var self = this;
      var peerObj = self.peers[peerId];
      if (!peerObj) return;

      var candidate = new RTCIceCandidate(candidateData);
      if (peerObj.pc && peerObj.pc.remoteDescription && peerObj.pc.remoteDescription.type) {
        peerObj.pc.addIceCandidate(candidate).catch(function (e) {
          console.warn("[ChatGroupCall] addIceCandidate failed:", e);
        });
      } else {
        peerObj.pendingCandidates.push(candidate);
      }
    },

    /**
     * Update peer mute badge
     */
    updatePeerMute: function (peerId, isMuted) {
      var self = this;
      var peerObj = self.peers[peerId];
      if (peerObj && peerObj.tileEl) {
        var micIcon = peerObj.tileEl.querySelector(".chat-peer-mic-status");
        if (micIcon) {
          micIcon.innerHTML = isMuted ? SVGS.micOff : SVGS.micOn;
          micIcon.style.color = isMuted ? "#ef4444" : "#10b981";
        }
      }
    },

    /**
     * Remove peer from call
     */
    removePeer: function (peerId) {
      var self = this;
      var peerObj = self.peers[peerId];
      if (peerObj) {
        if (peerObj._disconnectTimer) {
          clearTimeout(peerObj._disconnectTimer);
          peerObj._disconnectTimer = null;
        }
        if (peerObj.pc) {
          try {
            peerObj.pc.close();
          } catch (_) {}
        }
        if (peerObj.tileEl && peerObj.tileEl.parentNode) {
          peerObj.tileEl.parentNode.removeChild(peerObj.tileEl);
        }
        delete self.peers[peerId];
        if (String(self.spotlightId) === String(peerId)) {
          self.spotlightId = null;
        }
        if (String(self.sharingPeerId) === String(peerId)) {
          self.sharingPeerId = null;
        }
        self.updateGridDimensions();
      }
    },

    /**
     * Toggle local microphone
     */
    toggleMute: function (forceMute) {
      var self = this;
      if (!self.localStream) return;
      var audioTracks = self.localStream.getAudioTracks();
      if (!audioTracks.length) return;

      self.isMuted = typeof forceMute === "boolean" ? forceMute : !self.isMuted;
      audioTracks.forEach(function (t) {
        t.enabled = !self.isMuted;
      });

      var btn = document.getElementById("chat-grp-btn-mic");
      if (btn) {
        btn.innerHTML = self.isMuted ? SVGS.micOff : SVGS.micOn;
        btn.style.background = self.isMuted ? "#ef4444" : "rgba(255,255,255,0.15)";
        btn.title = self.isMuted ? "Unmute Microphone" : "Mute Microphone";
      }

      var selfMic = document.getElementById("chat-self-mic-status");
      if (selfMic) {
        selfMic.innerHTML = self.isMuted ? SVGS.micOff : SVGS.micOn;
        selfMic.style.color = self.isMuted ? "#ef4444" : "#10b981";
      }

      // Notify peers
      self.postSignal({
        signal_type: "mute",
        to_id: 0,
        signal_data: { isMuted: self.isMuted },
      });
    },

    /**
     * Mute all participants in the group call
     */
    muteAll: function () {
      var self = this;
      if (!self.activeCallId) return;
      var selfInfo = self.getSelfInfo();
      self.postSignal({
        signal_type: "mute-all",
        to_id: 0,
        signal_data: { by: selfInfo.name },
      });
      self.setStatus("Muted all other participants");
      setTimeout(function () {
        if (self.activeCallId && self.statusEl && self.statusEl.textContent === "Muted all other participants") {
          self.setStatus(Object.keys(self.peers).length > 0 ? "In call" : "Dialing group members... waiting for others to join");
        }
      }, 3000);
    },

    handleRemoteMuteAll: function (byName) {
      var self = this;
      if (!self.isMuted) {
        self.toggleMute(true);
      }
      self.setStatus("Muted by " + (byName || "host") + " — click mic to unmute");
    },

    /**
     * Raise / lower hand
     */
    toggleHandRaise: function () {
      var self = this;
      if (!self.activeCallId) return;
      self.isHandRaised = !self.isHandRaised;

      var btn = document.getElementById("chat-grp-btn-hand");
      if (btn) {
        btn.style.background = self.isHandRaised ? "#f59e0b" : "rgba(255,255,255,0.15)";
        btn.style.color = self.isHandRaised ? "#0f172a" : "#fff";
        btn.title = self.isHandRaised ? "Lower Hand" : "Raise Hand";
      }

      var selfBadge = document.getElementById("chat-self-hand-badge");
      if (selfBadge) {
        selfBadge.style.display = self.isHandRaised ? "inline-flex" : "none";
      }

      self.postSignal({
        signal_type: "hand",
        to_id: 0,
        signal_data: { raised: self.isHandRaised },
      });
    },

    updatePeerHand: function (peerId, peerName, raised) {
      var self = this;
      var peerObj = self.peers[peerId];
      if (!peerObj) return;
      peerObj.isHandRaised = !!raised;
      if (peerObj.tileEl) {
        var badge = peerObj.tileEl.querySelector(".chat-peer-hand-badge");
        if (badge) badge.style.display = raised ? "inline-flex" : "none";
      }
      if (raised) {
        self.setStatus((peerName || peerObj.name) + " raised their hand");
      }
    },

    /**
     * In-call emoji reactions & emotions
     */
    sendReaction: function (emoji) {
      var self = this;
      if (!emoji || !self.activeCallId) return;
      var selfInfo = self.getSelfInfo();
      var selfTile = document.getElementById("chat-self-tile");
      self.spawnReaction(emoji, "You", selfTile);
      self.postSignal({
        signal_type: "reaction",
        to_id: 0,
        signal_data: { emoji: emoji, name: selfInfo.name },
      });
    },

    handleIncomingReaction: function (peerId, peerName, data) {
      var self = this;
      if (!data || !data.emoji) return;
      var peerObj = self.peers[peerId];
      var tile = peerObj ? peerObj.tileEl : null;
      self.spawnReaction(data.emoji, peerName || (peerObj && peerObj.name) || "Peer", tile);
    },

    spawnReaction: function (emoji, senderName, tileEl) {
      if (window.ChatCallUI && typeof window.ChatCallUI.showFloatingReaction === "function") {
        window.ChatCallUI.showFloatingReaction(emoji, senderName, tileEl || this.container);
      }
      if (tileEl) {
        var badge = tileEl.querySelector(".chat-tile-reaction-badge");
        if (badge) {
          badge.textContent = emoji;
          badge.style.display = "inline-flex";
          clearTimeout(badge._hideTimer);
          badge._hideTimer = setTimeout(function () {
            badge.style.display = "none";
          }, 3000);
        }
      }
    },

    /**
     * Spotlight / Full-size stage control
     */
    setSpotlight: function (targetId) {
      var self = this;
      if (self.spotlightId && String(self.spotlightId) === String(targetId)) {
        self.spotlightId = null;
      } else {
        self.spotlightId = targetId;
      }
      self.updateGridDimensions();
    },

    updatePeerScreenShare: function (peerId, peerName, isSharing) {
      var self = this;
      var peerObj = self.peers[peerId];
      if (!peerObj) return;
      peerObj.isSharingScreen = !!isSharing;

      if (peerObj.videoEl) {
        peerObj.videoEl.style.objectFit = isSharing ? "contain" : "cover";
        peerObj.videoEl.style.background = isSharing ? "#000" : "";
      }
      if (peerObj.tileEl) {
        var scrBadge = peerObj.tileEl.querySelector(".chat-peer-screen-badge");
        if (scrBadge) scrBadge.style.display = isSharing ? "inline-flex" : "none";
      }

      if (isSharing) {
        self.sharingPeerId = peerId;
        self.spotlightId = peerId; // Automatically spotlight shared screen at full stage size!
        self.setStatus((peerName || peerObj.name) + " is sharing their screen");
      } else {
        if (String(self.sharingPeerId) === String(peerId)) {
          self.sharingPeerId = null;
        }
        if (String(self.spotlightId) === String(peerId)) {
          self.spotlightId = null;
        }
        self.setStatus("In call");
      }
      self.updatePeerTile(peerId);
      self.updateGridDimensions();
    },

    /**
     * Toggle local camera
     */
    toggleVideo: function () {
      var self = this;
      if (!self.localStream) return;
      var videoTracks = self.localStream.getVideoTracks();

      if (!videoTracks.length) {
        // Was started with audio only, try to upgrade with camera
        navigator.mediaDevices
          .getUserMedia({ video: { width: { ideal: 640 }, height: { ideal: 480 } } })
          .then(function (vStream) {
            var newVideoTrack = vStream.getVideoTracks()[0];
            self.localStream.addTrack(newVideoTrack);
            self.isVideoOff = false;

            // Add to all peer connections and renegotiate SDP
            Object.keys(self.peers).forEach(function (pId) {
              var p = self.peers[pId];
              if (p && p.pc) {
                var senders = p.pc.getSenders ? p.pc.getSenders() : [];
                var existing = senders.find(function (s) { return s.track && s.track.kind === "video"; });
                if (existing) {
                  existing.replaceTrack(newVideoTrack);
                } else {
                  p.pc.addTrack(newVideoTrack, self.localStream);
                  self.initiatePeerConnection(parseInt(pId, 10), p.name, p.avatar);
                }
              }
            });

            var selfVideo = document.getElementById("chat-self-video");
            if (selfVideo) {
              selfVideo.srcObject = self.localStream;
              selfVideo.style.display = "block";
            }
            var selfAvatar = document.getElementById("chat-self-avatar-fallback");
            if (selfAvatar) selfAvatar.style.display = "none";

            var btn = document.getElementById("chat-grp-btn-video");
            if (btn) {
              btn.innerHTML = SVGS.camOn;
              btn.style.background = "rgba(255,255,255,0.15)";
              btn.title = "Turn Camera Off";
            }
          })
          .catch(function (e) {
            console.warn("[ChatGroupCall] Camera upgrade failed:", e);
          });
        return;
      }

      self.isVideoOff = !self.isVideoOff;
      videoTracks.forEach(function (t) {
        t.enabled = !self.isVideoOff;
      });

      var selfVideo = document.getElementById("chat-self-video");
      var selfAvatar = document.getElementById("chat-self-avatar-fallback");
      if (selfVideo && selfAvatar && !self.isSharingScreen) {
        if (self.isVideoOff) {
          selfVideo.style.display = "none";
          selfAvatar.style.display = "flex";
        } else {
          selfVideo.style.display = "block";
          selfAvatar.style.display = "none";
        }
      }

      var btn = document.getElementById("chat-grp-btn-video");
      if (btn) {
        btn.innerHTML = self.isVideoOff ? SVGS.camOff : SVGS.camOn;
        btn.style.background = self.isVideoOff ? "#ef4444" : "rgba(255,255,255,0.15)";
        btn.title = self.isVideoOff ? "Turn Camera On" : "Turn Camera Off";
      }
    },

    /**
     * Share screen
     */
    toggleScreenShare: function () {
      var self = this;
      if (self.isSharingScreen) {
        self.stopScreenShare();
        return;
      }

      if (!navigator.mediaDevices || !navigator.mediaDevices.getDisplayMedia) {
        if (typeof alert_float === "function") {
          alert_float("warning", "Screen sharing is not supported by your browser.");
        }
        return;
      }

      navigator.mediaDevices
        .getDisplayMedia({ video: true, audio: true })
        .then(function (stream) {
          self.screenStream = stream;
          self.isSharingScreen = true;
          self.sharingPeerId = "self";
          self.spotlightId = "self";

          var screenTrack = stream.getVideoTracks()[0];
          screenTrack.onended = function () {
            self.stopScreenShare();
          };

          // Replace or add track in all peer connections (renegotiate if audio-only call)
          Object.keys(self.peers).forEach(function (pId) {
            var peer = self.peers[pId];
            if (peer && peer.pc) {
              var senders = peer.pc.getSenders ? peer.pc.getSenders() : [];
              var videoSender = senders.find(function (s) {
                return s.track && s.track.kind === "video";
              });
              if (videoSender) {
                videoSender.replaceTrack(screenTrack);
              } else {
                peer.pc.addTrack(screenTrack, stream);
                self.initiatePeerConnection(parseInt(pId, 10), peer.name, peer.avatar);
              }
            }
          });

          // Show screen un-mirrored and un-cropped in self tile & spotlight stage
          var selfVideo = document.getElementById("chat-self-video");
          if (selfVideo) {
            selfVideo.srcObject = stream;
            selfVideo.style.display = "block";
            selfVideo.style.transform = "none";
            selfVideo.style.objectFit = "contain";
            selfVideo.style.background = "#000";
          }
          var selfAvatar = document.getElementById("chat-self-avatar-fallback");
          if (selfAvatar) selfAvatar.style.display = "none";

          var selfScrBadge = document.getElementById("chat-self-screen-badge");
          if (selfScrBadge) selfScrBadge.style.display = "inline-flex";

          var btn = document.getElementById("chat-grp-btn-screen");
          if (btn) {
            btn.innerHTML = SVGS.stop;
            btn.style.background = "#2563eb";
            btn.title = "Stop Sharing Screen";
          }

          self.postSignal({
            signal_type: "screen",
            to_id: 0,
            signal_data: { isSharing: true },
          });
          self.updateGridDimensions();
        })
        .catch(function (err) {
          console.warn("[ChatGroupCall] Screen share error/cancelled:", err);
        });
    },

    stopScreenShare: function () {
      var self = this;
      if (!self.isSharingScreen) return;
      self.isSharingScreen = false;
      if (self.sharingPeerId === "self") self.sharingPeerId = null;
      if (self.spotlightId === "self") self.spotlightId = null;

      if (self.screenStream) {
        self.screenStream.getTracks().forEach(function (t) {
          t.stop();
        });
        self.screenStream = null;
      }

      var cameraTrack = self.localStream ? self.localStream.getVideoTracks()[0] : null;

      // Restore camera track in peer connections
      Object.keys(self.peers).forEach(function (pId) {
        var peer = self.peers[pId];
        if (peer && peer.pc) {
          var senders = peer.pc.getSenders();
          var videoSender = senders.find(function (s) {
            return s.track && s.track.kind === "video";
          });
          if (videoSender) {
            if (cameraTrack) {
              videoSender.replaceTrack(cameraTrack);
            } else {
              try { videoSender.replaceTrack(null); } catch (_) {}
            }
          }
        }
      });

      var selfVideo = document.getElementById("chat-self-video");
      var selfAvatar = document.getElementById("chat-self-avatar-fallback");
      if (selfVideo && self.localStream) {
        selfVideo.srcObject = self.localStream;
        selfVideo.style.transform = "scaleX(-1)";
        selfVideo.style.objectFit = "cover";
        selfVideo.style.background = "";
        if (self.isVideoOff) {
          selfVideo.style.display = "none";
          if (selfAvatar) selfAvatar.style.display = "flex";
        } else {
          selfVideo.style.display = "block";
          if (selfAvatar) selfAvatar.style.display = "none";
        }
      }

      var selfScrBadge = document.getElementById("chat-self-screen-badge");
      if (selfScrBadge) selfScrBadge.style.display = "none";

      var btn = document.getElementById("chat-grp-btn-screen");
      if (btn) {
        btn.innerHTML = SVGS.screen;
        btn.style.background = "rgba(255,255,255,0.15)";
        btn.title = "Share Screen";
      }

      self.postSignal({
        signal_type: "screen",
        to_id: 0,
        signal_data: { isSharing: false },
      });
      self.updateGridDimensions();
    },

    /**
     * Leave call
     */
    leave: function () {
      var self = this;
      if (!self.activeCallId) return;

      self.postSignal({
        signal_type: "leave",
        to_id: 0,
      });

      self.cleanup();
    },

    cleanup: function () {
      var self = this;
      self.stopDialingChime();

      if (self.timerInterval) {
        clearInterval(self.timerInterval);
        self.timerInterval = null;
      }

      if (self.screenStream) {
        self.screenStream.getTracks().forEach(function (t) {
          t.stop();
        });
        self.screenStream = null;
      }

      if (self.localStream) {
        self.localStream.getTracks().forEach(function (t) {
          t.stop();
        });
        self.localStream = null;
      }

      Object.keys(self.peers).forEach(function (pId) {
        var p = self.peers[pId];
        if (p && p.pc) {
          try {
            p.pc.close();
          } catch (_) {}
        }
      });
      self.peers = {};

      if (self._ext && typeof self._ext.onCleanup === "function") {
        try { self._ext.onCleanup(); } catch (_) {}
      }

      if (self.container && self.container.parentNode) {
        self.container.parentNode.removeChild(self.container);
      }
      self.container = null;
      self.gridEl = null;

      self.activeCallId = null;
      self.activeGroupId = null;
      self.activeGroupName = "";
      self.isSharingScreen = false;
      self.isMuted = false;
      self.isVideoOff = false;
      self.isHandRaised = false;
      self.spotlightId = null;
      self.sharingPeerId = null;
    },

    startDialingChime: function () {
      var self = this;
      try {
        if (!self.dialingAudio) {
          var audioCtx = new (window.AudioContext || window.webkitAudioContext)();
          var osc = null;
          var gain = null;
          var isPlaying = false;
          var chimeInterval = null;

          function playBeep() {
            if (!self.activeCallId || Object.keys(self.peers).length > 0) {
              if (chimeInterval) clearInterval(chimeInterval);
              return;
            }
            try {
              osc = audioCtx.createOscillator();
              gain = audioCtx.createGain();
              osc.type = "sine";
              osc.frequency.setValueAtTime(440, audioCtx.currentTime); // 440 Hz
              gain.gain.setValueAtTime(0.05, audioCtx.currentTime);
              gain.gain.exponentialRampToValueAtTime(0.001, audioCtx.currentTime + 1.2);
              osc.connect(gain);
              gain.connect(audioCtx.destination);
              osc.start();
              osc.stop(audioCtx.currentTime + 1.2);
            } catch (_) {}
          }

          playBeep();
          chimeInterval = setInterval(playBeep, 3000);
          self.dialingAudio = {
            stop: function () {
              if (chimeInterval) clearInterval(chimeInterval);
              try {
                audioCtx.close();
              } catch (_) {}
            },
          };
        }
      } catch (_) {}
    },

    stopDialingChime: function () {
      var self = this;
      if (self.dialingAudio && typeof self.dialingAudio.stop === "function") {
        self.dialingAudio.stop();
        self.dialingAudio = null;
      }
    },

    setStatus: function (msg) {
      var self = this;
      if (self.statusEl) {
        self.statusEl.textContent = msg;
      }
    },

    /**
     * Render Full Call UI
     */
    renderUI: function () {
      var self = this;
      var old = document.getElementById("chat-group-call-container");
      if (old && old.parentNode) old.parentNode.removeChild(old);

      var container = document.createElement("div");
      container.id = "chat-group-call-container";
      container.style.cssText =
        "position:fixed;top:50%;left:50%;transform:translate(-50%,-50%);width:960px;height:640px;max-width:98vw;max-height:96vh;" +
        "background:#0f172a;border-radius:16px;box-shadow:0 30px 80px rgba(0,0,0,0.7);" +
        "z-index:10000000;display:flex;flex-direction:column;overflow:hidden;border:1px solid rgba(255,255,255,0.12);" +
        "font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;";
      self.container = container;

      // Top bar (draggable)
      var topbar = document.createElement("div");
      topbar.id = "chat-grp-topbar";
      topbar.style.cssText =
        "height:50px;background:#1e293b;display:flex;align-items:center;justify-content:space-between;" +
        "padding:0 16px;border-bottom:1px solid rgba(255,255,255,0.08);color:#fff;cursor:grab;user-select:none;-webkit-user-select:none;flex-shrink:0;";

      var titleBox = document.createElement("div");
      titleBox.style.cssText = "display:flex;align-items:center;gap:10px;font-weight:600;font-size:14px;min-width:0;";
      titleBox.innerHTML =
        '<span style="background:#2563eb;color:#fff;font-size:11px;font-weight:700;padding:3px 8px;border-radius:5px;letter-spacing:0.5px;flex-shrink:0;">Q4ILTD</span> ' +
        '<span style="color:#38bdf8;display:inline-flex;align-items:center;flex-shrink:0;">' + SVGS.users + '</span> ' +
        '<span style="font-weight:600;font-size:14px;color:#f8fafc;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">' + self.activeGroupName + '</span>';

      var timerEl = document.createElement("span");
      timerEl.style.cssText = "font-size:12px;color:#94a3b8;font-weight:500;background:rgba(255,255,255,0.06);padding:2px 8px;border-radius:4px;flex-shrink:0;";
      timerEl.textContent = "00:00";
      titleBox.appendChild(timerEl);

      var participantCount = document.createElement("span");
      participantCount.style.cssText = "font-size:11px;color:#38bdf8;background:rgba(56,189,248,0.1);padding:2px 8px;border-radius:4px;flex-shrink:0;";
      participantCount.textContent = "1 participant";
      self.participantCountEl = participantCount;
      titleBox.appendChild(participantCount);

      var actionsBox = document.createElement("div");
      actionsBox.style.cssText = "display:flex;align-items:center;gap:8px;flex-shrink:0;";

      self.isFullscreen = false;
      self.isMinimized = false;

      var minBtn = document.createElement("button");
      minBtn.id = "chat-grp-btn-minimize";
      minBtn.style.cssText = "background:rgba(255,255,255,0.1);border:none;border-radius:6px;width:32px;height:32px;color:#fff;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;";
      minBtn.innerHTML = SVGS.minimize;
      minBtn.title = "Minimize & Work in CRM";
      minBtn.onclick = function () {
        self.toggleMinimize();
      };
      actionsBox.appendChild(minBtn);

      var fsBtn = document.createElement("button");
      fsBtn.id = "chat-grp-btn-fs";
      fsBtn.style.cssText = "background:rgba(255,255,255,0.1);border:none;border-radius:6px;width:32px;height:32px;color:#fff;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;";
      fsBtn.innerHTML = SVGS.expand;
      fsBtn.title = "Fullscreen";
      fsBtn.onclick = function () {
        self.toggleFullscreen();
      };
      actionsBox.appendChild(fsBtn);

      topbar.appendChild(titleBox);
      topbar.appendChild(actionsBox);
      container.appendChild(topbar);

      // Drag logic on topbar (works in both normal & minimized mode)
      (function initGroupDrag() {
        var dragging = false, startX = 0, startY = 0, origLeft = 0, origTop = 0;
        topbar.addEventListener("mousedown", function (e) {
          if (self.isFullscreen) return;
          if (e.target && (e.target.closest("button") || e.target.tagName === "BUTTON" || e.target.tagName === "I")) return;
          dragging = true;
          var rect = container.getBoundingClientRect();
          origLeft = rect.left;
          origTop = rect.top;
          startX = e.clientX;
          startY = e.clientY;
          container.style.left = origLeft + "px";
          container.style.top = origTop + "px";
          container.style.right = "auto";
          container.style.bottom = "auto";
          container.style.transform = "none";
          topbar.style.cursor = "grabbing";
          e.preventDefault();
        });
        document.addEventListener("mousemove", function (e) {
          if (!dragging || !self.container) return;
          var nextLeft = origLeft + (e.clientX - startX);
          var nextTop = origTop + (e.clientY - startY);
          var maxL = Math.max(0, window.innerWidth - 80);
          var maxT = Math.max(0, window.innerHeight - 50);
          container.style.left = Math.max(0, Math.min(nextLeft, maxL)) + "px";
          container.style.top = Math.max(0, Math.min(nextTop, maxT)) + "px";
        });
        document.addEventListener("mouseup", function () {
          if (dragging) {
            dragging = false;
            topbar.style.cursor = "grab";
          }
        });
      })();

      // Status Bar
      var statusBanner = document.createElement("div");
      statusBanner.id = "chat-grp-status-banner";
      statusBanner.style.cssText =
        "background:#0f172a;color:#94a3b8;font-size:12px;padding:6px 20px;border-bottom:1px solid rgba(255,255,255,0.05);display:flex;align-items:center;gap:8px;flex-shrink:0;";
      statusBanner.innerHTML = '<i class="fa fa-circle" style="font-size:8px;color:#10b981;"></i> <span id="chat-grp-status-text">Connected</span>';
      container.appendChild(statusBanner);
      self.statusEl = statusBanner.querySelector("#chat-grp-status-text");

      // Body wrapper (Grid + optional Side Drawer)
      var workspaceBody = document.createElement("div");
      workspaceBody.id = "chat-grp-workspace-body";
      workspaceBody.style.cssText = "flex:1;display:flex;min-height:0;overflow:hidden;position:relative;";

      // Video Grid Area
      var grid = document.createElement("div");
      grid.id = "chat-group-call-grid";
      grid.style.cssText =
        "flex:1;background:#090d16;padding:12px;display:grid;gap:12px;overflow:auto;align-items:stretch;justify-items:stretch;min-height:0;";
      self.gridEl = grid;
      workspaceBody.appendChild(grid);
      container.appendChild(workspaceBody);

      // Bottom Controls Bar
      var controlsBar = document.createElement("div");
      controlsBar.id = "chat-grp-controls-bar";
      controlsBar.style.cssText =
        "min-height:64px;background:#1e293b;display:flex;align-items:center;justify-content:center;flex-wrap:wrap;gap:10px;" +
        "border-top:1px solid rgba(255,255,255,0.08);padding:10px 16px;flex-shrink:0;";

      function makeCtrlBtn(id, iconHtml, title, bg) {
        var b = document.createElement("button");
        b.id = id;
        b.title = title;
        b.style.cssText =
          "width:40px;height:40px;border-radius:50%;border:none;background:" + (bg || "rgba(255,255,255,0.15)") +
          ";color:#fff;cursor:pointer;font-size:15px;display:inline-flex;align-items:center;justify-content:center;transition:background 0.15s,transform 0.1s;";
        b.innerHTML = iconHtml;
        return b;
      }

      // Mic Button
      var micBtn = makeCtrlBtn("chat-grp-btn-mic", SVGS.micOn, "Mute / Unmute Microphone");
      micBtn.onclick = function () {
        self.toggleMute();
      };
      controlsBar.appendChild(micBtn);

      // Video Button
      var vidBtn = makeCtrlBtn(
        "chat-grp-btn-video",
        self.isVideoOff ? SVGS.camOff : SVGS.camOn,
        self.isVideoOff ? "Turn Camera On" : "Turn Camera Off",
        self.isVideoOff ? "#ef4444" : "rgba(255,255,255,0.15)"
      );
      vidBtn.onclick = function () {
        self.toggleVideo();
      };
      controlsBar.appendChild(vidBtn);

      // Screen Share Button
      var scrBtn = makeCtrlBtn("chat-grp-btn-screen", SVGS.screen, "Share Screen");
      scrBtn.onclick = function () {
        self.toggleScreenShare();
      };
      controlsBar.appendChild(scrBtn);

      // Raise Hand Button
      var handBtn = makeCtrlBtn("chat-grp-btn-hand", '<span style="font-size:17px;line-height:1;">✋</span>', "Raise / Lower Hand");
      handBtn.onclick = function () {
        self.toggleHandRaise();
      };
      controlsBar.appendChild(handBtn);

      // Reactions / Emotions Button
      var reactBtn = makeCtrlBtn("chat-grp-btn-react", SVGS.smile, "Send Emotion / Reaction");
      reactBtn.onclick = function (e) {
        e.stopPropagation();
        if (window.ChatCallUI && typeof window.ChatCallUI.openReactionPopover === "function") {
          window.ChatCallUI.openReactionPopover(reactBtn, function (emoji) {
            self.sendReaction(emoji);
          });
        } else {
          self.sendReaction("👍");
        }
      };
      controlsBar.appendChild(reactBtn);

      // Mute All Button
      var muteAllBtn = document.createElement("button");
      muteAllBtn.id = "chat-grp-btn-mute-all";
      muteAllBtn.title = "Mute All Participants";
      muteAllBtn.style.cssText =
        "height:38px;border-radius:999px;border:1px solid rgba(255,255,255,0.18);background:rgba(255,255,255,0.1);color:#fff;cursor:pointer;font-size:12px;font-weight:600;padding:0 14px;display:inline-flex;align-items:center;gap:6px;transition:background 0.15s;";
      muteAllBtn.innerHTML = SVGS.muteAll + ' <span>Mute All</span>';
      muteAllBtn.onclick = function () {
        self.muteAll();
      };
      controlsBar.appendChild(muteAllBtn);

      // Leave Call Button
      var leaveBtn = document.createElement("button");
      leaveBtn.style.cssText =
        "background:#ef4444;color:#fff;border:none;border-radius:999px;padding:9px 20px;" +
        "font-weight:600;font-size:13px;display:inline-flex;align-items:center;gap:8px;cursor:pointer;" +
        "box-shadow:0 4px 16px rgba(239,68,68,0.4);transition:background 0.15s;";
      leaveBtn.innerHTML = SVGS.hangup + ' <span>Leave</span>';
      leaveBtn.onclick = function () {
        self.leave();
      };
      controlsBar.appendChild(leaveBtn);

      container.appendChild(controlsBar);

      // Resize handle (bottom-right corner)
      var resizeGrip = document.createElement("div");
      resizeGrip.id = "chat-grp-resize-handle";
      resizeGrip.title = "Drag to resize";
      resizeGrip.style.cssText =
        "position:absolute;bottom:2px;right:2px;width:16px;height:16px;cursor:nwse-resize;z-index:10;opacity:0.6;" +
        "background:linear-gradient(135deg,transparent 50%,rgba(255,255,255,0.45) 50%);border-radius:0 0 12px 0;";
      container.appendChild(resizeGrip);
      (function initResize() {
        var resizing = false, startX = 0, startY = 0, startW = 0, startH = 0;
        resizeGrip.addEventListener("mousedown", function (e) {
          if (self.isFullscreen || self.isMinimized) return;
          resizing = true;
          var rect = container.getBoundingClientRect();
          startW = rect.width;
          startH = rect.height;
          startX = e.clientX;
          startY = e.clientY;
          container.style.left = rect.left + "px";
          container.style.top = rect.top + "px";
          container.style.right = "auto";
          container.style.bottom = "auto";
          container.style.transform = "none";
          e.preventDefault();
          e.stopPropagation();
        });
        document.addEventListener("mousemove", function (e) {
          if (!resizing || !self.container) return;
          var w = Math.max(420, Math.min(window.innerWidth - 20, startW + (e.clientX - startX)));
          var h = Math.max(320, Math.min(window.innerHeight - 20, startH + (e.clientY - startY)));
          container.style.width = w + "px";
          container.style.height = h + "px";
        });
        document.addEventListener("mouseup", function () {
          resizing = false;
        });
      })();

      document.body.appendChild(container);

      // Start timer
      var startTs = Date.now();
      self.timerInterval = setInterval(function () {
        var sec = Math.floor((Date.now() - startTs) / 1000);
        var m = Math.floor(sec / 60);
        var s = sec % 60;
        timerEl.textContent = (m < 10 ? "0" + m : m) + ":" + (s < 10 ? "0" + s : s);
      }, 1000);

      self.updateGridDimensions();
      if (self._ext && typeof self._ext.onRenderUI === "function") {
        self._ext.onRenderUI(container, topbar, controlsBar, workspaceBody);
      }
    },

    toggleFullscreen: function () {
      var self = this;
      if (!self.container) return;
      if (self.isMinimized) {
        self.restore();
      }
      self.isFullscreen = !self.isFullscreen;
      var fsBtn = document.getElementById("chat-grp-btn-fs");
      if (self.isFullscreen) {
        self.container.style.width = "100vw";
        self.container.style.height = "100vh";
        self.container.style.maxWidth = "100vw";
        self.container.style.maxHeight = "100vh";
        self.container.style.top = "0";
        self.container.style.left = "0";
        self.container.style.right = "auto";
        self.container.style.bottom = "auto";
        self.container.style.transform = "none";
        self.container.style.borderRadius = "0";
        if (fsBtn) fsBtn.innerHTML = SVGS.compress;
      } else {
        self.container.style.width = "960px";
        self.container.style.height = "640px";
        self.container.style.maxWidth = "98vw";
        self.container.style.maxHeight = "96vh";
        self.container.style.top = "50%";
        self.container.style.left = "50%";
        self.container.style.right = "auto";
        self.container.style.bottom = "auto";
        self.container.style.transform = "translate(-50%,-50%)";
        self.container.style.borderRadius = "16px";
        if (fsBtn) fsBtn.innerHTML = SVGS.expand;
      }
    },

    /**
     * Add local self tile
     */
    addSelfTile: function () {
      var self = this;
      if (!self.gridEl) return;

      var selfInfo = self.getSelfInfo();
      var tile = document.createElement("div");
      tile.id = "chat-self-tile";
      tile.style.cssText =
        "position:relative;background:#1e293b;border-radius:12px;overflow:hidden;border:1px solid rgba(255,255,255,0.08);width:100%;height:100%;display:flex;align-items:center;justify-content:center;min-height:140px;";

      // Video element
      var video = document.createElement("video");
      video.id = "chat-self-video";
      video.autoplay = true;
      video.playsInline = true;
      video.muted = true; // self must be muted locally
      video.style.cssText = "width:100%;height:100%;object-fit:cover;transform:scaleX(-1);display:" + (self.isVideoOff ? "none" : "block") + ";";
      if (self.localStream) {
        video.srcObject = self.localStream;
      }
      tile.appendChild(video);

      // Avatar fallback
      var avatarFallback = document.createElement("div");
      avatarFallback.id = "chat-self-avatar-fallback";
      avatarFallback.style.cssText =
        "position:absolute;inset:0;display:" + (self.isVideoOff ? "flex" : "none") + ";flex-direction:column;align-items:center;justify-content:center;background:#1e293b;gap:12px;";

      var avImg = document.createElement("img");
      avImg.src = selfInfo.avatar || "/assets/images/user-placeholder.jpg";
      avImg.style.cssText = "width:72px;height:72px;border-radius:50%;border:2px solid #38bdf8;object-fit:cover;";
      avatarFallback.appendChild(avImg);

      var avName = document.createElement("div");
      avName.style.cssText = "color:#f8fafc;font-size:14px;font-weight:600;";
      avName.textContent = selfInfo.name;
      avatarFallback.appendChild(avName);

      tile.appendChild(avatarFallback);

      // Top-left status badges (Hand Raised / Screen Sharing / Reaction)
      var topBadges = document.createElement("div");
      topBadges.style.cssText = "position:absolute;top:8px;left:8px;display:flex;align-items:center;gap:6px;z-index:4;";
      topBadges.innerHTML =
        '<span id="chat-self-hand-badge" style="display:none;background:#f59e0b;color:#0f172a;font-size:11px;font-weight:700;padding:3px 8px;border-radius:999px;box-shadow:0 2px 8px rgba(0,0,0,0.4);">✋ Hand Raised</span>' +
        '<span id="chat-self-screen-badge" style="display:none;background:#2563eb;color:#fff;font-size:11px;font-weight:600;padding:3px 8px;border-radius:999px;">🖥️ Sharing Screen</span>' +
        '<span class="chat-tile-reaction-badge" style="display:none;background:rgba(15,23,42,0.85);font-size:20px;padding:3px 8px;border-radius:999px;"></span>';
      tile.appendChild(topBadges);

      // Top-right Pin / Expand button
      var tileActions = document.createElement("div");
      tileActions.style.cssText = "position:absolute;top:8px;right:8px;display:flex;gap:6px;z-index:4;";
      var pinBtn = document.createElement("button");
      pinBtn.type = "button";
      pinBtn.title = "Spotlight / Expand";
      pinBtn.style.cssText = "background:rgba(15,23,42,0.7);border:1px solid rgba(255,255,255,0.15);border-radius:6px;width:28px;height:28px;color:#fff;cursor:pointer;display:flex;align-items:center;justify-content:center;";
      pinBtn.innerHTML = SVGS.pin;
      pinBtn.onclick = function (ev) {
        ev.stopPropagation();
        self.setSpotlight("self");
      };
      var tileFsBtn = document.createElement("button");
      tileFsBtn.type = "button";
      tileFsBtn.title = "Toggle Fullscreen";
      tileFsBtn.style.cssText = "background:rgba(15,23,42,0.7);border:1px solid rgba(255,255,255,0.15);border-radius:6px;width:28px;height:28px;color:#fff;cursor:pointer;display:flex;align-items:center;justify-content:center;";
      tileFsBtn.innerHTML = SVGS.expand;
      tileFsBtn.onclick = function (ev) {
        ev.stopPropagation();
        self.spotlightId = "self";
        self.updateGridDimensions();
        if (!self.isFullscreen) self.toggleFullscreen();
        else self.toggleFullscreen();
      };
      tileActions.appendChild(pinBtn);
      tileActions.appendChild(tileFsBtn);
      tile.appendChild(tileActions);

      // Name & mic overlay
      var overlay = document.createElement("div");
      overlay.style.cssText =
        "position:absolute;bottom:8px;left:8px;right:8px;display:flex;align-items:center;justify-content:space-between;" +
        "background:rgba(15,23,42,0.7);backdrop-filter:blur(4px);padding:4px 10px;border-radius:6px;font-size:12px;color:#fff;z-index:4;";
      overlay.innerHTML =
        '<span>' + selfInfo.name + ' <small style="color:#94a3b8;">(You)</small></span>' +
        '<span id="chat-self-mic-status" style="display:inline-flex;align-items:center;color:' + (self.isMuted ? "#ef4444" : "#10b981") + ';">' + (self.isMuted ? SVGS.micOff : SVGS.micOn) + '</span>';
      tile.appendChild(overlay);

      self.gridEl.appendChild(tile);
      self.updateGridDimensions();
      if (self._ext && typeof self._ext.onLocalStream === "function") {
        self._ext.onLocalStream(self.localStream);
      }
    },

    /**
     * Add peer tile
     */
    addPeerTile: function (peerId, name, avatar) {
      var self = this;
      if (!self.gridEl) return;

      var peerObj = self.peers[peerId];
      if (!peerObj) return;

      var tile = document.createElement("div");
      tile.id = "chat-peer-tile-" + peerId;
      tile.style.cssText =
        "position:relative;background:#1e293b;border-radius:12px;overflow:hidden;border:1px solid rgba(255,255,255,0.08);width:100%;height:100%;display:flex;align-items:center;justify-content:center;min-height:140px;";

      // Video element (muted so autoplay policy never stalls multi-party video; audio plays via dedicated <audio> element)
      var video = document.createElement("video");
      video.autoplay = true;
      video.playsInline = true;
      video.muted = true;
      video.style.cssText = "width:100%;height:100%;object-fit:cover;display:block;";
      tile.appendChild(video);
      peerObj.videoEl = video;

      // Audio element
      var audio = document.createElement("audio");
      audio.autoplay = true;
      audio.muted = false;
      tile.appendChild(audio);
      peerObj.audioEl = audio;

      // Avatar fallback
      var avatarFallback = document.createElement("div");
      avatarFallback.className = "chat-peer-avatar-fallback";
      avatarFallback.style.cssText =
        "position:absolute;inset:0;display:none;flex-direction:column;align-items:center;justify-content:center;background:#1e293b;gap:12px;";

      var avImg = document.createElement("img");
      avImg.src = avatar || "/assets/images/user-placeholder.jpg";
      avImg.style.cssText = "width:72px;height:72px;border-radius:50%;border:2px solid #38bdf8;object-fit:cover;";
      avatarFallback.appendChild(avImg);

      var avName = document.createElement("div");
      avName.style.cssText = "color:#f8fafc;font-size:14px;font-weight:600;";
      avName.textContent = name || "Staff #" + peerId;
      avatarFallback.appendChild(avName);

      tile.appendChild(avatarFallback);

      // Top-left badges
      var topBadges = document.createElement("div");
      topBadges.style.cssText = "position:absolute;top:8px;left:8px;display:flex;align-items:center;gap:6px;z-index:4;";
      topBadges.innerHTML =
        '<span class="chat-peer-hand-badge" style="display:none;background:#f59e0b;color:#0f172a;font-size:11px;font-weight:700;padding:3px 8px;border-radius:999px;box-shadow:0 2px 8px rgba(0,0,0,0.4);">✋ Hand Raised</span>' +
        '<span class="chat-peer-screen-badge" style="display:none;background:#2563eb;color:#fff;font-size:11px;font-weight:600;padding:3px 8px;border-radius:999px;">🖥️ Sharing Screen</span>' +
        '<span class="chat-tile-reaction-badge" style="display:none;background:rgba(15,23,42,0.85);font-size:20px;padding:3px 8px;border-radius:999px;"></span>';
      tile.appendChild(topBadges);

      // Top-right Pin / Fullscreen buttons
      var tileActions = document.createElement("div");
      tileActions.style.cssText = "position:absolute;top:8px;right:8px;display:flex;gap:6px;z-index:4;";
      var pinBtn = document.createElement("button");
      pinBtn.type = "button";
      pinBtn.title = "Spotlight / Expand";
      pinBtn.style.cssText = "background:rgba(15,23,42,0.7);border:1px solid rgba(255,255,255,0.15);border-radius:6px;width:28px;height:28px;color:#fff;cursor:pointer;display:flex;align-items:center;justify-content:center;";
      pinBtn.innerHTML = SVGS.pin;
      pinBtn.onclick = function (ev) {
        ev.stopPropagation();
        self.setSpotlight(peerId);
      };
      var tileFsBtn = document.createElement("button");
      tileFsBtn.type = "button";
      tileFsBtn.title = "Fullscreen";
      tileFsBtn.style.cssText = "background:rgba(15,23,42,0.7);border:1px solid rgba(255,255,255,0.15);border-radius:6px;width:28px;height:28px;color:#fff;cursor:pointer;display:flex;align-items:center;justify-content:center;";
      tileFsBtn.innerHTML = SVGS.expand;
      tileFsBtn.onclick = function (ev) {
        ev.stopPropagation();
        self.spotlightId = peerId;
        self.updateGridDimensions();
        self.toggleFullscreen();
      };
      tileActions.appendChild(pinBtn);
      tileActions.appendChild(tileFsBtn);
      tile.appendChild(tileActions);

      // Name & mic overlay
      var overlay = document.createElement("div");
      overlay.style.cssText =
        "position:absolute;bottom:8px;left:8px;right:8px;display:flex;align-items:center;justify-content:space-between;" +
        "background:rgba(15,23,42,0.7);backdrop-filter:blur(4px);padding:4px 10px;border-radius:6px;font-size:12px;color:#fff;z-index:4;";
      overlay.innerHTML =
        '<span>' + (name || "Staff #" + peerId) + '</span>' +
        '<span class="chat-peer-mic-status" style="display:inline-flex;align-items:center;gap:4px;color:#10b981;">' + SVGS.micOn + '</span>';
      tile.appendChild(overlay);

      peerObj.tileEl = tile;
      self.gridEl.appendChild(tile);
      self.updateGridDimensions();
      if (self._ext && typeof self._ext.onPeerTileAdded === "function") {
        self._ext.onPeerTileAdded(peerId, peerObj);
      }
    },

    updatePeerTile: function (peerId) {
      var self = this;
      var peerObj = self.peers[peerId];
      if (!peerObj || !peerObj.tileEl) return;

      var videoTracks = peerObj.stream ? peerObj.stream.getVideoTracks() : [];
      var hasVideo = videoTracks.length > 0 && videoTracks[0].enabled && videoTracks[0].readyState === "live";
      var fallback = peerObj.tileEl.querySelector(".chat-peer-avatar-fallback");
      if (fallback && peerObj.videoEl) {
        if (!hasVideo && !peerObj.isSharingScreen) {
          peerObj.videoEl.style.display = "none";
          fallback.style.display = "flex";
        } else {
          peerObj.videoEl.style.display = "block";
          fallback.style.display = "none";
        }
      }
    },

    updateGridDimensions: function () {
      var self = this;
      if (!self.gridEl) return;

      var peerIds = Object.keys(self.peers);
      var totalTiles = 1 + peerIds.length;
      if (self.participantCountEl) {
        self.participantCountEl.textContent = totalTiles + (totalTiles === 1 ? " participant" : " participants");
      }

      var allTiles = [];
      var selfTile = document.getElementById("chat-self-tile");
      if (selfTile) allTiles.push({ id: "self", el: selfTile });
      peerIds.forEach(function (pid) {
        if (self.peers[pid] && self.peers[pid].tileEl) {
          allTiles.push({ id: pid, el: self.peers[pid].tileEl });
        }
      });

      // Reset inline grid placement
      allTiles.forEach(function (t) {
        t.el.style.gridColumn = "";
        t.el.style.gridRow = "";
        t.el.style.minHeight = "160px";
      });

      // Presentation / Spotlight stage layout when someone shares screen or is pinned
      var spotEntry = null;
      if (self.spotlightId) {
        spotEntry = allTiles.find(function (t) { return String(t.id) === String(self.spotlightId); });
      }

      if (spotEntry) {
        if (totalTiles <= 1) {
          self.gridEl.style.gridTemplateColumns = "1fr";
          self.gridEl.style.gridTemplateRows = "1fr";
          spotEntry.el.style.gridColumn = "1";
          spotEntry.el.style.gridRow = "1";
        } else {
          var sideCount = totalTiles - 1;
          self.gridEl.style.gridTemplateColumns = "1fr 210px";
          self.gridEl.style.gridTemplateRows = "repeat(" + sideCount + ", minmax(110px, 1fr))";
          spotEntry.el.style.gridColumn = "1";
          spotEntry.el.style.gridRow = "1 / span " + sideCount;
          allTiles.forEach(function (t) {
            if (t !== spotEntry) {
              t.el.style.gridColumn = "2";
              t.el.style.gridRow = "auto";
              t.el.style.minHeight = "110px";
            }
          });
        }
        return;
      }

      if (totalTiles <= 1) {
        self.gridEl.style.gridTemplateColumns = "1fr";
        self.gridEl.style.gridTemplateRows = "1fr";
      } else if (totalTiles === 2) {
        self.gridEl.style.gridTemplateColumns = "repeat(2, 1fr)";
        self.gridEl.style.gridTemplateRows = "1fr";
      } else if (totalTiles <= 4) {
        self.gridEl.style.gridTemplateColumns = "repeat(2, 1fr)";
        self.gridEl.style.gridTemplateRows = "repeat(2, 1fr)";
      } else {
        self.gridEl.style.gridTemplateColumns = "repeat(3, 1fr)";
        self.gridEl.style.gridTemplateRows = "repeat(2, 1fr)";
      }
    },

    minimize: function () {
      var self = this;
      if (!self.container || self.isMinimized) return;
      self.isMinimized = true;
      self.isFullscreen = false;

      var statusBanner = document.getElementById("chat-grp-status-banner");
      if (statusBanner) statusBanner.style.display = "none";
      var bodyWrap = document.getElementById("chat-grp-workspace-body");
      if (bodyWrap) bodyWrap.style.display = "none";
      if (self.gridEl) self.gridEl.style.display = "none";

      self.container.style.width = "390px";
      self.container.style.height = "auto";
      self.container.style.maxWidth = "96vw";
      self.container.style.maxHeight = "96vh";
      self.container.style.top = "auto";
      self.container.style.left = "auto";
      self.container.style.right = "20px";
      self.container.style.bottom = "20px";
      self.container.style.transform = "none";
      self.container.style.borderRadius = "14px";

      var minBtn = document.getElementById("chat-grp-btn-minimize");
      if (minBtn) {
        minBtn.innerHTML = SVGS.restore;
        minBtn.title = "Restore Call Window";
      }
      var fsBtn = document.getElementById("chat-grp-btn-fs");
      if (fsBtn) {
        fsBtn.innerHTML = SVGS.expand;
      }
    },

    restore: function () {
      var self = this;
      if (!self.container || !self.isMinimized) return;
      self.isMinimized = false;

      var statusBanner = document.getElementById("chat-grp-status-banner");
      if (statusBanner) statusBanner.style.display = "flex";
      var bodyWrap = document.getElementById("chat-grp-workspace-body");
      if (bodyWrap) bodyWrap.style.display = "flex";
      if (self.gridEl) self.gridEl.style.display = "grid";

      self.container.style.width = "960px";
      self.container.style.height = "640px";
      self.container.style.maxWidth = "98vw";
      self.container.style.maxHeight = "96vh";
      self.container.style.top = "50%";
      self.container.style.left = "50%";
      self.container.style.right = "auto";
      self.container.style.bottom = "auto";
      self.container.style.transform = "translate(-50%,-50%)";
      self.container.style.borderRadius = "16px";

      var minBtn = document.getElementById("chat-grp-btn-minimize");
      if (minBtn) {
        minBtn.innerHTML = SVGS.minimize;
        minBtn.title = "Minimize & Work in CRM";
      }
    },

    toggleMinimize: function () {
      if (this.isMinimized) {
        this.restore();
      } else {
        this.minimize();
      }
    },
  };

  window.ChatGroupCall = ChatGroupCall;

  // Clean exit only when top window unloads (never inside CRM workspace iframe)
  window.addEventListener("beforeunload", function () {
    if (window.name === "prchat-crm-workspace-iframe" || (window.frameElement && window.frameElement.id === "prchat-crm-workspace-iframe")) {
      return;
    }
    if (ChatGroupCall.activeCallId) {
      ChatGroupCall.leave();
    }
  });
})(window, document);

