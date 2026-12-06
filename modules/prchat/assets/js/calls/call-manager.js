/*
 * CallManager – WebRTC 1:1 calls with Pusher signaling.
 * URLs come from window.PRCHAT_CALLS (set by PHP admin_url, always absolute).
 * CSRF token from window.PRCHAT_CSRF.
 */
(function (window) {
  "use strict";

  // Build ICE servers list with custom TURN (if configured), Google STUN, and Metered OpenRelay TURN
  function getIceServers() {
    var servers = [];

    // 1. Custom TURN server configured in CRM Settings -> CRM Chat -> Calls
    if (window.CHAT_CALLS_TURN_URL && typeof window.CHAT_CALLS_TURN_URL === "string" && window.CHAT_CALLS_TURN_URL.trim() !== "") {
      var rawUrls = window.CHAT_CALLS_TURN_URL.split(/[\r\n,;]+/).map(function (u) { return u.trim(); }).filter(Boolean);
      var parsedUrls = [];
      rawUrls.forEach(function (u) {
        if (!/^turns?:/i.test(u) && !/^stun:/i.test(u)) {
          parsedUrls.push("turn:" + u);
        } else {
          parsedUrls.push(u);
        }
      });
      if (parsedUrls.length > 0) {
        var customTurn = { urls: parsedUrls };
        if (window.CHAT_CALLS_TURN_USERNAME && window.CHAT_CALLS_TURN_USERNAME.trim() !== "") {
          customTurn.username = window.CHAT_CALLS_TURN_USERNAME.trim();
        }
        if (window.CHAT_CALLS_TURN_CREDENTIAL && window.CHAT_CALLS_TURN_CREDENTIAL.trim() !== "") {
          customTurn.credential = window.CHAT_CALLS_TURN_CREDENTIAL.trim();
        }
        servers.unshift(customTurn);
      }
    }

    // 2. High-reliability public STUN servers
    servers.push({
      urls: [
        "stun:stun.l.google.com:19302",
        "stun:stun1.l.google.com:19302",
        "stun:stun2.l.google.com:19302",
        "stun:stun.cloudflare.com:3478",
        "stun:openrelay.metered.ca:80",
      ],
    });

    // 3. OpenRelay free TURN servers (handles symmetric NAT across home, mobile & office networks)
    servers.push(
      {
        urls: [
          "turn:openrelay.metered.ca:80",
          "turn:openrelay.metered.ca:443",
          "turn:openrelay.metered.ca:443?transport=tcp",
          "turns:openrelay.metered.ca:443?transport=tcp",
        ],
        username: "openrelayproject",
        credential: "openrelayproject",
      }
    );

    return servers;
  }
  window.getPrchatIceServers = getIceServers;

  // Global AudioContext for browser autoplay unlocking & Web Audio fallback
  var _prchatAudioCtx = null;
  function getAudioContext() {
    if (!_prchatAudioCtx && (window.AudioContext || window.webkitAudioContext)) {
      try {
        var AudioCtx = window.AudioContext || window.webkitAudioContext;
        _prchatAudioCtx = new AudioCtx();
      } catch (e) {}
    }
    if (_prchatAudioCtx && _prchatAudioCtx.state === "suspended") {
      _prchatAudioCtx.resume().catch(function () {});
    }
    return _prchatAudioCtx;
  }

  // Unlock browser audio upon any user click or touch
  function unlockAudioEngine() {
    getAudioContext();
    var remoteAudio = document.getElementById("chat-call-remote");
    if (remoteAudio && remoteAudio.srcObject) {
      remoteAudio.muted = false;
      remoteAudio.play().catch(function () {});
    }
  }
  window.addEventListener("click", unlockAudioEngine, { passive: true });
  window.addEventListener("touchend", unlockAudioEngine, { passive: true });

  function prchatCallTrace() {
    var on =
      window.PRCHAT_DEBUG_CALLS === true ||
      (typeof localStorage !== "undefined" &&
        localStorage.getItem("prchat_debug_calls") === "1");
    if (!on) return;
    var args = Array.prototype.slice.call(arguments);
    args.unshift("[prchat-call]");
    console.log.apply(console, args);
  }
  window.prchatCallTrace = prchatCallTrace;

  function getUrl(key, fallback) {
    return (window.PRCHAT_CALLS && window.PRCHAT_CALLS[key]) || fallback || "";
  }

  function appendCsrf(body) {
    if (window.PRCHAT_CSRF) {
      body +=
        "&" +
        encodeURIComponent(PRCHAT_CSRF.name) +
        "=" +
        encodeURIComponent(PRCHAT_CSRF.hash);
    }
    return body;
  }

  function postSignal(url, body) {
    return window.fetch(url, {
      method: "POST",
      headers: {
        "Content-Type": "application/x-www-form-urlencoded",
        "X-Requested-With": "XMLHttpRequest",
      },
      body: appendCsrf(body),
    });
  }

  function CallManager(signaling) {
    this.signaling = signaling;
    this.pc = null;
    this.localStream = null;
    this.remoteStream = null;
    this._acquiringMedia = null;
    this._webAudioSource = null;
    this._boundAudioTrackId = null;
    this._boundVideoTrackId = null;
    this._audioHealthTimer = null;
    this._iceWatchTimer = null;
    this._renegotiating = false;
    this._makingOffer = false;
    this.onRemoteTrack = function () {};
    this.onLocalTrack = null;
    this.onStateChange = function () {};
    this.isVideo = false;
    this.selfId = null;
    this.peerId = null;
    this.pendingCandidates = [];
    this.pendingCandidatesByPeer = {};
    this.remoteDescriptionSet = false;
    this.muted = false;
    this.hasEnded = false;
    this.audioInputId = null;
    this.audioOutputId = null;
    this.recipientType = "staff";
    this.callerType = "staff";
    this.isCaller = false;
  }

  // Show a non-intrusive clickable banner only if browser autoplay genuinely blocked remote audio
  CallManager.prototype._showAudioUnlockPrompt = function (audioEl) {
    try {
      if (document.getElementById("prchat-audio-unlock-banner")) return;
      var btn = document.createElement("button");
      btn.id = "prchat-audio-unlock-banner";
      btn.type = "button";
      btn.textContent = "🔊 Tap to enable call audio";
      btn.style.cssText =
        "position:fixed;top:18px;left:50%;transform:translateX(-50%);z-index:10000020;" +
        "background:#10b981;color:#fff;border:none;border-radius:999px;padding:10px 18px;" +
        "font-size:13px;font-weight:700;cursor:pointer;box-shadow:0 8px 24px rgba(0,0,0,0.35);";
      btn.onclick = function () {
        getAudioContext();
        if (audioEl) {
          audioEl.muted = false;
          audioEl.volume = 1.0;
          audioEl.play().catch(function () {});
        }
        if (btn.parentNode) btn.parentNode.removeChild(btn);
      };
      document.body.appendChild(btn);
    } catch (_) {}
  };

  CallManager.prototype._removeAudioUnlockPrompt = function () {
    try {
      var btn = document.getElementById("prchat-audio-unlock-banner");
      if (btn && btn.parentNode) btn.parentNode.removeChild(btn);
    } catch (_) {}
  };

  // ── Remote Media Binding (Guarantees Audio + Video Playback) ────────
  CallManager.prototype._bindRemoteAudio = function (stream, track) {
    var self = this;
    try {
      var audio = document.getElementById("chat-call-remote");
      if (!audio) {
        audio = document.createElement("audio");
        audio.id = "chat-call-remote";
        audio.autoplay = true;
        audio.playsInline = true;
        audio.setAttribute("playsinline", "true");
        audio.style.display = "none";
        document.body.appendChild(audio);
      }
      audio.muted = false;
      audio.volume = 1.0;

      var audioTracks = stream ? stream.getAudioTracks() : [];
      if (audioTracks.length === 0 && track && track.kind === "audio") {
        audioTracks = [track];
      }

      if (audioTracks.length > 0) {
        var primaryTrack = audioTracks[0];
        var sameTrackBound =
          self._boundAudioTrackId === primaryTrack.id &&
          audio.srcObject &&
          typeof audio.srcObject.getAudioTracks === "function" &&
          audio.srcObject.getAudioTracks().some(function (t) {
            return t.id === primaryTrack.id && t.readyState === "live";
          });

        if (!sameTrackBound) {
          self._boundAudioTrackId = primaryTrack.id;
          audio.srcObject = new MediaStream(audioTracks);
        }

        if (self.audioOutputId && typeof audio.setSinkId === "function") {
          audio.setSinkId(self.audioOutputId).catch(function () {});
        }

        if (audio.paused || !sameTrackBound) {
          var p = audio.play();
          if (p && typeof p.then === "function") {
            p.then(function () {
              self._removeAudioUnlockPrompt();
            }).catch(function (err) {
              prchatCallTrace("HTML Audio play deferred/blocked:", err && err.message);
              if (err && err.name === "NotAllowedError") {
                self._showAudioUnlockPrompt(audio);
              }
            });
          }
        }
      }
    } catch (e) {
      console.warn("[prchat-call] _bindRemoteAudio error:", e);
    }
  };

  CallManager.prototype._bindRemoteVideo = function (stream, track) {
    try {
      var pip = document.getElementById("chat-call-pip");
      if (!pip && window.ChatCallUI && typeof window.ChatCallUI.upgradeVoiceToVideoView === "function") {
        window.ChatCallUI.upgradeVoiceToVideoView();
        pip = document.getElementById("chat-call-pip");
      }
      var video = document.getElementById("chat-call-remote-video");
      if (!video) {
        video = document.createElement("video");
        video.id = "chat-call-remote-video";
        video.autoplay = true;
        video.playsInline = true;
        video.setAttribute("playsinline", "true");
        video.muted = true; // Muted so video autoplay is never blocked by browser policy
        if (pip) {
          pip.insertBefore(video, pip.firstChild);
        } else {
          document.body.appendChild(video);
        }
      } else if (pip && video.parentNode !== pip) {
        pip.insertBefore(video, pip.firstChild);
      }

      var videoTracks = stream ? stream.getVideoTracks() : [];
      if (videoTracks.length === 0 && track && track.kind === "video") {
        videoTracks = [track];
      }

      if (videoTracks.length > 0) {
        var primaryVid = videoTracks[0];
        var sameVid =
          this._boundVideoTrackId === primaryVid.id &&
          video.srcObject &&
          typeof video.srcObject.getVideoTracks === "function" &&
          video.srcObject.getVideoTracks().some(function (t) {
            return t.id === primaryVid.id && t.readyState === "live";
          });
        if (!sameVid) {
          this._boundVideoTrackId = primaryVid.id;
          video.srcObject = new MediaStream(videoTracks);
        }
        video.style.display = "block";
        if (video.paused || !sameVid) {
          var vp = video.play();
          if (vp && typeof vp.catch === "function") {
            vp.catch(function (err) {
              prchatCallTrace("Remote video play deferred:", err && err.message);
            });
          }
        }
      }
    } catch (e) {
      console.warn("[prchat-call] _bindRemoteVideo error:", e);
    }
  };

  CallManager.prototype._ensureRemoteMediaPlayback = function () {
    if (!this.remoteStream) return;
    this._bindRemoteAudio(this.remoteStream);
    if (this.isVideo || this.remoteStream.getVideoTracks().length > 0) {
      this._bindRemoteVideo(this.remoteStream);
    }
  };

  // ── Local Media Acquisition & Attachment ───────────────────────────
  CallManager.prototype.attachLocalStream = function (stream) {
    if (!stream) return;
    var self = this;
    if (this.hasEnded || !this.pc) {
      stream.getTracks().forEach(function (t) { t.stop(); });
      return;
    }

    if (this.localStream && this.localStream !== stream) {
      this.localStream.getTracks().forEach(function (t) {
        if (stream.getTracks().indexOf(t) === -1) {
          t.stop();
        }
      });
    }
    this.localStream = stream;

    // Attach or replace tracks on peer connection
    var senders = self.pc.getSenders ? self.pc.getSenders() : [];
    var transceivers = self.pc.getTransceivers ? self.pc.getTransceivers() : [];
    var addedNewTrack = false;
    stream.getTracks().forEach(function (track) {
      if (self.muted && track.kind === "audio") {
        track.enabled = false;
      }
      var existingSender = null;
      for (var i = 0; i < senders.length; i++) {
        var s = senders[i];
        if (s && s.track && s.track.kind === track.kind) {
          existingSender = s;
          break;
        }
      }
      if (!existingSender && transceivers.length) {
        for (var j = 0; j < transceivers.length; j++) {
          var tr = transceivers[j];
          var rxKind = tr && tr.receiver && tr.receiver.track && tr.receiver.track.kind;
          if (rxKind === track.kind && tr.sender && !tr.sender.track) {
            existingSender = tr.sender;
            try {
              if (tr.direction === "recvonly" || tr.direction === "inactive") {
                tr.direction = "sendrecv";
              }
            } catch (_) {}
            break;
          }
        }
      }
      if (existingSender && typeof existingSender.replaceTrack === "function") {
        existingSender.replaceTrack(track).catch(function (err) {
          console.warn("[prchat-call] replaceTrack error:", err);
        });
      } else {
        try {
          self.pc.addTrack(track, stream);
          addedNewTrack = true;
        } catch (e) {
          console.warn("[prchat-call] addTrack error:", e);
        }
      }
    });

    // If tracks arrived AFTER signaling already sent an offer/answer, renegotiate so the peer hears audio
    if (
      addedNewTrack &&
      self.pc.localDescription &&
      self.pc.signalingState === "stable" &&
      !self._renegotiating
    ) {
      setTimeout(function () {
        if (self.pc && !self.hasEnded && self.pc.signalingState === "stable") {
          self.renegotiate();
        }
      }, 150);
    }

    // Remove permission prompt overlay if visible
    var promptEl = document.getElementById("chat-call-media-prompt");
    if (promptEl && promptEl.parentNode) {
      promptEl.parentNode.removeChild(promptEl);
    }
    var arrowEl = document.getElementById("chat-call-permission-arrow");
    if (arrowEl && arrowEl.parentNode) {
      arrowEl.parentNode.removeChild(arrowEl);
    }

    // Ensure local preview video is inside #chat-call-pip for video calls
    if (this.isVideo && stream.getVideoTracks().length > 0) {
      try {
        var pip = document.getElementById("chat-call-pip");
        var localVideo = document.getElementById("chat-call-local-video");
        if (!localVideo) {
          localVideo = document.createElement("video");
          localVideo.id = "chat-call-local-video";
          localVideo.autoplay = true;
          localVideo.playsInline = true;
          localVideo.setAttribute("playsinline", "true");
          localVideo.muted = true;
          (pip || document.body).appendChild(localVideo);
        } else if (pip && localVideo.parentNode !== pip) {
          pip.appendChild(localVideo);
        }
        localVideo.muted = true;
        localVideo.srcObject = stream;
        localVideo.style.display = "block";
        localVideo.play().catch(function () {});
      } catch (e) {}
    }

    if (typeof this.onLocalTrack === "function") {
      try {
        this.onLocalTrack(stream);
      } catch (e) {
        console.warn("[prchat-call] onLocalTrack error:", e);
      }
    }
  };

  CallManager.prototype._acquireAndAttachMedia = function (isVideo) {
    var self = this;
    var hasLiveAudio =
      this.localStream &&
      this.localStream.getAudioTracks().some(function (t) {
        return t.readyState === "live";
      });
    var hasLiveVideo =
      !isVideo ||
      (this.localStream &&
        this.localStream.getVideoTracks().some(function (t) {
          return t.readyState === "live";
        }));
    if (this.localStream && hasLiveAudio && hasLiveVideo) {
      this.attachLocalStream(this.localStream);
      return Promise.resolve(this.localStream);
    }
    if (this.localStream && !hasLiveAudio) {
      try {
        this.localStream.getTracks().forEach(function (t) { t.stop(); });
      } catch (_) {}
      this.localStream = null;
    }
    if (this._acquiringMedia) {
      return this._acquiringMedia;
    }
    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
      return Promise.reject(new Error("getUserMedia not supported in this browser"));
    }

    var defaultAudio = {
      echoCancellation: true,
      noiseSuppression: true,
      autoGainControl: true,
    };
    var audioConstraint = this.audioInputId
      ? {
          deviceId: { exact: this.audioInputId },
          echoCancellation: true,
          noiseSuppression: true,
          autoGainControl: true,
        }
      : defaultAudio;

    var constraints = {
      audio: audioConstraint,
      video: isVideo ? { width: { ideal: 640 }, height: { ideal: 480 }, facingMode: "user" } : false,
    };

    this._acquiringMedia = navigator.mediaDevices
      .getUserMedia(constraints)
      .catch(function (err) {
        // Fallback 1: retry with default audio device if selected deviceId failed/busy
        if (self.audioInputId) {
          self.audioInputId = null;
          return navigator.mediaDevices.getUserMedia({
            audio: defaultAudio,
            video: constraints.video,
          });
        }
        throw err;
      })
      .catch(function (err) {
        // Fallback 2: if video failed (no webcam / camera in use), still acquire microphone audio
        if (isVideo) {
          console.warn("[prchat-call] Video getUserMedia failed, falling back to audio-only:", err && err.name);
          return navigator.mediaDevices.getUserMedia({ audio: defaultAudio, video: false });
        }
        throw err;
      })
      .then(function (stream) {
        self._acquiringMedia = null;
        self.attachLocalStream(stream);
        return stream;
      })
      .catch(function (err) {
        self._acquiringMedia = null;
        console.warn("[prchat-call] _acquireAndAttachMedia failed:", err);
        throw err;
      });

    return this._acquiringMedia;
  };

  CallManager.prototype._getPendingForPeer = function (peerId) {
    var key = String(peerId || this.peerId || "");
    if (!key) return this.pendingCandidates;
    if (!this.pendingCandidatesByPeer) this.pendingCandidatesByPeer = {};
    if (!this.pendingCandidatesByPeer[key]) this.pendingCandidatesByPeer[key] = [];
    return this.pendingCandidatesByPeer[key];
  };

  CallManager.prototype.resetPendingCandidates = function (peerId) {
    var key = String(peerId || "");
    if (key && this.pendingCandidatesByPeer) {
      delete this.pendingCandidatesByPeer[key];
    }
    this.pendingCandidates = [];
  };

  CallManager.prototype._flushPendingCandidates = function () {
    var self = this;
    if (!self.pc || !self.pc.remoteDescription || !self.pc.remoteDescription.type) return;
    var list = self._getPendingForPeer(self.peerId);
    if (list.length) {
      var toApply = list.splice(0, list.length);
      toApply.forEach(function (c) {
        if (self.pc) {
          self.pc.addIceCandidate(new RTCIceCandidate(c)).catch(function () {});
        }
      });
    }
    if (self.pendingCandidates && self.pendingCandidates.length) {
      var legacy = self.pendingCandidates.splice(0, self.pendingCandidates.length);
      legacy.forEach(function (c) {
        if (self.pc) {
          self.pc.addIceCandidate(new RTCIceCandidate(c)).catch(function () {});
        }
      });
    }
  };

  CallManager.prototype._scheduleAudioHealthCheck = function () {
    var self = this;
    if (self._audioHealthTimer) {
      clearTimeout(self._audioHealthTimer);
      self._audioHealthTimer = null;
    }
    self._audioHealthTimer = setTimeout(function () {
      self._audioHealthTimer = null;
      if (self.hasEnded || !self.pc) return;
      self._ensureRemoteMediaPlayback();
      if (typeof self.pc.getStats !== "function") return;
      self.pc.getStats().then(function (stats) {
        if (self.hasEnded || !self.pc) return;
        var inboundPackets = 0;
        var outboundPackets = 0;
        stats.forEach(function (report) {
          if (report.type === "inbound-rtp" && report.kind === "audio") {
            inboundPackets += Number(report.packetsReceived || 0);
          }
          if (report.type === "outbound-rtp" && report.kind === "audio") {
            outboundPackets += Number(report.packetsSent || 0);
          }
        });
        prchatCallTrace("Audio stats check:", { inboundPackets: inboundPackets, outboundPackets: outboundPackets, ice: self.pc.iceConnectionState });
        if ((inboundPackets === 0 || outboundPackets === 0) && (self.isCaller || self.pc.iceConnectionState === "disconnected" || self.pc.iceConnectionState === "failed")) {
          if (self.localStream && !self.localStream.getAudioTracks().some(function (t) { return t.readyState === "live"; })) {
            self._acquireAndAttachMedia(self.isVideo).catch(function () {});
          }
          if (self.pc.signalingState === "stable") {
            console.warn("[prchat-call] Audio packets 0 after connect — triggering ICE restart renegotiation");
            self.renegotiate({ iceRestart: true });
          }
        }
      }).catch(function () {});
    }, 3500);
  };

  // ── PeerConnection Initialization ─────────────────────────────────
  CallManager.prototype._createPeer = function () {
    prchatCallTrace("_createPeer", "self", this.selfId, "peer", this.peerId);
    var self = this;
    if (this._audioHealthTimer) {
      clearTimeout(this._audioHealthTimer);
      this._audioHealthTimer = null;
    }
    if (this._iceWatchTimer) {
      clearTimeout(this._iceWatchTimer);
      this._iceWatchTimer = null;
    }
    if (this.pc) {
      try { this.pc.close(); } catch (e) {}
    }
    this._boundAudioTrackId = null;
    this._boundVideoTrackId = null;
    this.remoteStream = new MediaStream();

    var pc = new RTCPeerConnection({
      iceServers: getIceServers(),
      iceCandidatePoolSize: 4,
    });

    pc.onicecandidate = function (e) {
      if (!e.candidate) {
        prchatCallTrace("ICE gathering complete");
        return;
      }
      var url = getUrl("ice");
      if (!url) {
        console.error("[prchat-call] PRCHAT_CALLS.ice not set");
        return;
      }
      var body =
        "from_id=" + encodeURIComponent(self.selfId) +
        "&to_id=" + encodeURIComponent(self.peerId) +
        "&candidate=" + encodeURIComponent(JSON.stringify(e.candidate));
      if (self.recipientType) {
        body += "&recipient_type=" + encodeURIComponent(self.recipientType);
      }
      postSignal(url, body).then(function (r) {
        prchatCallTrace("iceCandidate HTTP", r.status);
      }).catch(function (err) {
        console.error("[prchat-call] iceCandidate fetch error", err);
      });
    };

    pc.ontrack = function (ev) {
      prchatCallTrace("ontrack: kind=" + (ev.track && ev.track.kind) + ", id=" + (ev.track && ev.track.id));
      if (!self.remoteStream) {
        self.remoteStream = new MediaStream();
      }

      var remoteStream = (ev.streams && ev.streams[0]) ? ev.streams[0] : null;
      if (remoteStream) {
        self.remoteStream = remoteStream;
      } else if (ev.track) {
        if (!self.remoteStream.getTrackById(ev.track.id)) {
          self.remoteStream.addTrack(ev.track);
        }
      }

      // Bind audio and video immediately
      if (!ev.track || ev.track.kind === "audio") {
        self._bindRemoteAudio(self.remoteStream, ev.track);
      }
      if (ev.track && ev.track.kind === "video") {
        self._bindRemoteVideo(self.remoteStream, ev.track);
      }

      // Re-trigger playback as soon as media packets unmute the track
      if (ev.track) {
        ev.track.onunmute = function () {
          prchatCallTrace("remote track onunmute:", ev.track.kind);
          if (ev.track.kind === "audio") {
            self._bindRemoteAudio(self.remoteStream, ev.track);
          } else if (ev.track.kind === "video") {
            self._bindRemoteVideo(self.remoteStream, ev.track);
          }
          try {
            self.onRemoteTrack(self.remoteStream, ev.track);
          } catch (e) {}
        };
      }

      try {
        self.onRemoteTrack(self.remoteStream, ev.track);
      } catch (e) {
        console.warn("[prchat-call] onRemoteTrack callback error:", e);
      }
    };

    pc.onconnectionstatechange = function () {
      prchatCallTrace("connectionState:", pc.connectionState);
      console.log("[prchat-call] PeerConnection state:", pc.connectionState);
      if (pc.connectionState === "connected") {
        if (self._iceWatchTimer) {
          clearTimeout(self._iceWatchTimer);
          self._iceWatchTimer = null;
        }
        self._ensureRemoteMediaPlayback();
        self._scheduleAudioHealthCheck();
      } else if (pc.connectionState === "failed" || pc.connectionState === "disconnected") {
        if (!self._iceWatchTimer && !self.hasEnded) {
          var delay = pc.connectionState === "failed" ? 1200 : 4500;
          self._iceWatchTimer = setTimeout(function () {
            self._iceWatchTimer = null;
            if (!self.hasEnded && self.pc && (self.pc.connectionState === "failed" || self.pc.connectionState === "disconnected")) {
              if (self.isCaller || self.pc.connectionState === "failed") {
                self.renegotiate({ iceRestart: true });
              }
            }
          }, delay);
        }
      }
    };

    pc.oniceconnectionstatechange = function () {
      prchatCallTrace("iceConnectionState:", pc.iceConnectionState);
      console.log("[prchat-call] ICE Connection state:", pc.iceConnectionState);
      if (pc.iceConnectionState === "connected" || pc.iceConnectionState === "completed") {
        self._ensureRemoteMediaPlayback();
        self._scheduleAudioHealthCheck();
        if (typeof pc.getStats === "function") {
          pc.getStats().then(function (stats) {
            stats.forEach(function (report) {
              if (report.type === "candidate-pair" && (report.state === "succeeded" || report.nominated)) {
                var localCand = stats.get(report.localCandidateId);
                var remoteCand = stats.get(report.remoteCandidateId);
                var localType = localCand ? localCand.candidateType : "unknown";
                var remoteType = remoteCand ? remoteCand.candidateType : "unknown";
                var isRelayed = localType === "relay" || remoteType === "relay";
                console.log(
                  "%c[prchat-call] WebRTC Connected! Route: " + (isRelayed ? "RELAY (Metered TURN Active)" : "DIRECT P2P") + " (" + localType + " -> " + remoteType + ")",
                  "color: " + (isRelayed ? "#10b981" : "#3b82f6") + "; font-weight: bold; font-size: 13px;"
                );
              }
            });
          }).catch(function () {});
        }
      } else if (pc.iceConnectionState === "failed") {
        console.warn("[prchat-call] ICE Connection failed – sending ICE restart offer...");
        if (self.pc && self.pc.signalingState === "stable") {
          self.renegotiate({ iceRestart: true });
        }
      }
    };

    this.pc = pc;
  };

  CallManager.prototype._getMedia = function (isVideo) {
    this.isVideo = !!isVideo;
    return this._acquireAndAttachMedia(this.isVideo);
  };

  // ── Outgoing Call (Caller) ─────────────────────────────────────────
  CallManager.prototype.call = function (selfId, peerId, isVideo, opts) {
    var self = this;
    selfId = parseInt(selfId, 10);
    peerId = parseInt(peerId, 10);
    prchatCallTrace("call() OUTGOING", "self=" + selfId, "peer=" + peerId, "video=" + !!isVideo);

    if (!selfId || selfId < 1) {
      console.error("[prchat-call] Invalid selfId", selfId);
      return Promise.reject(new Error("Invalid self id"));
    }
    if (!peerId || peerId < 1) {
      console.error("[prchat-call] Invalid peerId", peerId);
      return Promise.reject(new Error("Invalid peer id – select a contact"));
    }
    if (selfId === peerId) {
      return Promise.reject(new Error("Cannot call yourself"));
    }

    var startUrl = getUrl("start");
    if (!startUrl) {
      console.error("[prchat-call] PRCHAT_CALLS.start not set – cannot place call");
      return Promise.reject(new Error("PRCHAT_CALLS.start not configured"));
    }

    this.selfId = selfId;
    this.peerId = peerId;
    this.isVideo = !!isVideo;
    this.isCaller = true;
    this.hasEnded = false;
    this.remoteDescriptionSet = false;
    this.resetPendingCandidates(peerId);
    this.recipientType = (opts && opts.recipientType) || "staff";
    this.callerType = (opts && opts.callerType) || "staff";

    unlockAudioEngine();
    this._createPeer();

    // Acquire microphone/camera first so tracks are bound into the PeerConnection before creating offer
    return this._acquireAndAttachMedia(this.isVideo)
      .catch(function (err) {
        console.warn("[prchat-call] Initial media acquire notice:", err);
        return null;
      })
      .then(function () {
        if (self.hasEnded || !self.pc) return Promise.reject(new Error("Call cancelled"));
        // Guarantee an audio sendrecv transceiver exists even if mic is delayed
        if (self.pc.getTransceivers && !self.pc.getTransceivers().some(function (t) { return t.receiver && t.receiver.track && t.receiver.track.kind === "audio"; })) {
          try { self.pc.addTransceiver("audio", { direction: "sendrecv" }); } catch (_) {}
        }
        return self.pc.createOffer({
          offerToReceiveAudio: true,
          offerToReceiveVideo: !!isVideo,
        });
      })
      .then(function (offer) {
        if (self.hasEnded || !self.pc) return Promise.reject(new Error("Call cancelled"));
        prchatCallTrace("createOffer OK, sdp length=" + (offer.sdp ? offer.sdp.length : 0));
        return self.pc.setLocalDescription(offer).then(function () { return offer; });
      })
      .then(function (offer) {
        if (self.hasEnded) return Promise.reject(new Error("Call cancelled"));
        var body =
          "from_id=" + encodeURIComponent(selfId) +
          "&to_id=" + encodeURIComponent(peerId) +
          "&is_video=" + (isVideo ? "1" : "0") +
          "&sdp=" + encodeURIComponent(JSON.stringify(offer));
        if (opts && opts.recipientType) {
          body += "&recipient_type=" + encodeURIComponent(opts.recipientType);
        }
        if (opts && opts.callerType) {
          body += "&caller_type=" + encodeURIComponent(opts.callerType);
        }
        prchatCallTrace("POST startCall →", startUrl);
        return postSignal(startUrl, body);
      })
      .then(function (res) {
        prchatCallTrace("startCall HTTP", res.status);
        return res.text().then(function (t) {
          if (!res.ok) {
            console.error("[prchat-call] startCall failed", res.status, t.slice(0, 200));
            return Promise.reject(new Error("startCall HTTP " + res.status));
          }
          var json;
          try { json = JSON.parse(t); } catch (e) { json = { success: false, _raw: t }; }
          prchatCallTrace("startCall OK", json);
          return json;
        });
      });
  };

  // ── Incoming Call (Callee Answers) ─────────────────────────────────
  CallManager.prototype.answer = function (selfId, peerId, offerSdp, opts) {
    var self = this;
    prchatCallTrace("answer() INCOMING", "self=" + selfId, "peer=" + peerId);

    this.selfId = parseInt(selfId, 10) || selfId;
    this.peerId = parseInt(peerId, 10) || peerId;
    this.isCaller = false;
    this.hasEnded = false;
    this.remoteDescriptionSet = false;
    // IMPORTANT: Do NOT clear queued ICE candidates arrived during ringing!
    this.recipientType = (opts && opts.recipientType) || "staff";
    this.callerType = (opts && opts.callerType) || "staff";
    this.isVideo = !!(
      (opts && opts.isVideo) ||
      (offerSdp && offerSdp.sdp && offerSdp.sdp.indexOf("m=video") !== -1)
    );

    unlockAudioEngine();
    this._createPeer();

    // Acquire microphone/camera immediately on click of Accept
    var mediaPromise = this._acquireAndAttachMedia(this.isVideo).catch(function () {
      return null;
    });

    return this.pc
      .setRemoteDescription(new RTCSessionDescription(offerSdp))
      .then(function () {
        prchatCallTrace("setRemoteDescription(offer) OK");
        self.remoteDescriptionSet = true;
        self._flushPendingCandidates();

        // Wait up to 12s for microphone/camera so tracks are bound into answer SDP
        return Promise.race([
          mediaPromise,
          new Promise(function (resolve) { setTimeout(resolve, 12000); }),
        ]);
      })
      .then(function () {
        if (self.hasEnded || !self.pc) return Promise.reject(new Error("Call cancelled before createAnswer"));
        if (self.pc.getTransceivers) {
          self.pc.getTransceivers().forEach(function (tr) {
            if (tr && tr.receiver && tr.receiver.track && tr.receiver.track.kind === "audio" && tr.direction === "recvonly") {
              try { tr.direction = "sendrecv"; } catch (_) {}
            }
          });
        }
        return self.pc.createAnswer();
      })
      .then(function (answer) {
        prchatCallTrace("createAnswer OK, sdp length=" + (answer.sdp ? answer.sdp.length : 0));
        return self.pc.setLocalDescription(answer).then(function () {
          return answer;
        });
      })
      .then(function (answer) {
        self._ensureRemoteMediaPlayback();
        var url = getUrl("answer");
        if (!url) return Promise.reject(new Error("PRCHAT_CALLS.answer not set"));
        var body =
          "from_id=" + encodeURIComponent(self.selfId) +
          "&to_id=" + encodeURIComponent(self.peerId) +
          "&sdp=" + encodeURIComponent(JSON.stringify(answer)) +
          "&is_video=" + (self.isVideo ? "1" : "0");
        if (self.recipientType) body += "&recipient_type=" + encodeURIComponent(self.recipientType);
        if (self.callerType) body += "&caller_type=" + encodeURIComponent(self.callerType);
        prchatCallTrace("POST answerCall →", url);
        return postSignal(url, body);
      })
      .then(function (res) {
        prchatCallTrace("answerCall HTTP", res.status);
        return res.text().then(function (t) {
          if (!res.ok) return Promise.reject(new Error("answerCall HTTP " + res.status));
          var json;
          try { json = JSON.parse(t); } catch (e) { json = { success: false, _raw: t }; }
          prchatCallTrace("answerCall OK", json);
          return json;
        });
      });
  };

  CallManager.prototype.handleRemoteAnswer = function (answerSdp) {
    var self = this;
    prchatCallTrace("handleRemoteAnswer");
    if (!this.pc) return Promise.resolve();
    return this.pc
      .setRemoteDescription(new RTCSessionDescription(answerSdp))
      .then(function () {
        prchatCallTrace("setRemoteDescription(answer) OK");
        self.remoteDescriptionSet = true;
        self._flushPendingCandidates();
        if (self.localStream) {
          self.attachLocalStream(self.localStream);
        }
        self._ensureRemoteMediaPlayback();
      });
  };

  CallManager.prototype.addIceCandidate = function (candidate, fromId) {
    if (!candidate || (!candidate.candidate && !candidate.sdpMid && candidate.sdpMLineIndex === undefined)) {
      return Promise.resolve();
    }
    var peerKey = fromId || this.peerId;
    if (peerKey && this.peerId && String(peerKey) !== String(this.peerId)) {
      this._getPendingForPeer(peerKey).push(candidate);
      return Promise.resolve();
    }
    if (!this.pc || !this.pc.remoteDescription || !this.pc.remoteDescription.type) {
      prchatCallTrace("addIceCandidate queued");
      this._getPendingForPeer(peerKey).push(candidate);
      return Promise.resolve();
    }
    prchatCallTrace("addIceCandidate apply");
    return this.pc.addIceCandidate(new RTCIceCandidate(candidate)).catch(function (e) {
      console.warn("[prchat-call] addIceCandidate failed:", e);
    });
  };

  // ── Hangup & Teardown ───────────────────────────────────────────────
  CallManager.prototype.hangup = function () {
    prchatCallTrace("hangup()", "peer=" + this.peerId);
    if (this.hasEnded) return;
    this.hasEnded = true;
    try {
      var url = getUrl("hangup");
      if (url && this.selfId && this.peerId) {
        var body =
          "from_id=" + encodeURIComponent(this.selfId) +
          "&to_id=" + encodeURIComponent(this.peerId);
        if (this.recipientType) body += "&recipient_type=" + encodeURIComponent(this.recipientType);
        postSignal(url, body).catch(function (e) {
          console.warn("[prchat-call] hangup signal failed:", e);
        });
      }
    } catch (e) {
      console.warn("[prchat-call] hangup error:", e);
    }
    this._cleanup();
    try {
      window.dispatchEvent(
        new CustomEvent("prchat-call-ended", {
          detail: { self: this.selfId, peer: this.peerId },
        })
      );
    } catch (e) {
      console.warn("[prchat-call] hangup dispatch error:", e);
    }
  };

  CallManager.prototype.endFromRemote = function () {
    if (this.hasEnded) return;
    this.hasEnded = true;
    this._cleanup();
    try {
      window.dispatchEvent(
        new CustomEvent("prchat-call-ended", {
          detail: { self: this.selfId, peer: this.peerId, fromRemote: true },
        })
      );
    } catch (e) {
      console.warn("[prchat-call] endFromRemote dispatch error:", e);
    }
  };

  CallManager.prototype._cleanup = function () {
    if (this._audioHealthTimer) {
      clearTimeout(this._audioHealthTimer);
      this._audioHealthTimer = null;
    }
    if (this._iceWatchTimer) {
      clearTimeout(this._iceWatchTimer);
      this._iceWatchTimer = null;
    }
    this._removeAudioUnlockPrompt();
    if (this._webAudioSource) {
      try { this._webAudioSource.disconnect(); } catch (e) {}
      this._webAudioSource = null;
    }
    if (this.pc) {
      try {
        this.pc.getSenders().forEach(function (s) {
          if (s.track) s.track.stop();
        });
      } catch (e) {
        console.warn("[prchat-call] cleanup getSenders error:", e);
      }
      this.pc.close();
      this.pc = null;
    }
    if (this.localStream) {
      this.localStream.getTracks().forEach(function (t) {
        t.stop();
      });
      this.localStream = null;
    }
    this.remoteStream = null;
    this._acquiringMedia = null;
    this._boundAudioTrackId = null;
    this._boundVideoTrackId = null;
    this.pendingCandidates = [];
    this.pendingCandidatesByPeer = {};
    this._renegotiating = false;

    var audio = document.getElementById("chat-call-remote");
    if (audio) {
      audio.pause();
      audio.srcObject = null;
    }
    var video = document.getElementById("chat-call-remote-video");
    if (video) {
      video.pause();
      video.srcObject = null;
    }
    var localVideo = document.getElementById("chat-call-local-video");
    if (localVideo) {
      localVideo.pause();
      localVideo.srcObject = null;
    }
  };

  CallManager.prototype.setMuted = function (muted) {
    this.muted = !!muted;
    if (this.localStream) {
      this.localStream.getAudioTracks().forEach(function (t) {
        t.enabled = !muted;
      });
    }
    if (this.pc && this.pc.getSenders) {
      this.pc.getSenders().forEach(function (s) {
        if (s.track && s.track.kind === "audio") {
          s.track.enabled = !muted;
        }
      });
    }
    try {
      var url = getUrl("mute_status");
      if (url && this.selfId && this.peerId) {
        var body =
          "from_id=" + encodeURIComponent(this.selfId) +
          "&to_id=" + encodeURIComponent(this.peerId) +
          "&is_muted=" + (this.muted ? "1" : "0");
        if (this.recipientType) body += "&recipient_type=" + encodeURIComponent(this.recipientType);
        postSignal(url, body).catch(function () {});
      }
    } catch (e) {}
  };

  CallManager.prototype.isMuted = function () {
    return !!this.muted;
  };

  CallManager.prototype.setAudioInputDevice = function (deviceId) {
    this.audioInputId = deviceId;
    if (!this.localStream) return Promise.resolve();
    var self = this;
    return navigator.mediaDevices
      .getUserMedia({
        audio: { deviceId: { exact: deviceId } },
        video: self.isVideo,
      })
      .then(function (newStream) {
        self.attachLocalStream(newStream);
      });
  };

  CallManager.prototype.setAudioOutputDevice = function (deviceId) {
    this.audioOutputId = deviceId;
    var audio = document.getElementById("chat-call-remote");
    if (audio && typeof audio.setSinkId === "function") {
      return audio.setSinkId(deviceId);
    }
    return Promise.resolve();
  };

  /**
   * Send live emoji reaction during 1-on-1 call
   */
  CallManager.prototype.sendReaction = function (emoji) {
    var self = this;
    if (!emoji || self.hasEnded || !self.selfId || !self.peerId) return Promise.resolve();
    if (window.ChatCallUI && typeof window.ChatCallUI.showFloatingReaction === "function") {
      window.ChatCallUI.showFloatingReaction(emoji, "You");
    }
    var url = getUrl("reaction");
    if (!url) return Promise.resolve();
    var body =
      "from_id=" + encodeURIComponent(self.selfId) +
      "&to_id=" + encodeURIComponent(self.peerId) +
      "&emoji=" + encodeURIComponent(emoji);
    if (self.recipientType) body += "&recipient_type=" + encodeURIComponent(self.recipientType);
    return postSignal(url, body).catch(function (err) {
      console.warn("[prchat-call] sendReaction error:", err);
    });
  };

  /**
   * Handle incoming emoji reaction during 1-on-1 call
   */
  CallManager.prototype.handleReaction = function (payload) {
    if (!payload || !payload.emoji) return;
    if (window.ChatCallUI && typeof window.ChatCallUI.showFloatingReaction === "function") {
      window.ChatCallUI.showFloatingReaction(payload.emoji, payload.from_name || "Peer");
    }
  };

  /**
   * Mid-call SDP renegotiation (e.g., upgrading Voice Call, ICE restart, or Screen Share)
   */
  CallManager.prototype.renegotiate = function (options) {
    var self = this;
    options = options || {};
    if (!self.pc || self.hasEnded || !self.selfId || !self.peerId) {
      return Promise.resolve();
    }
    if (self._renegotiating || self._makingOffer) {
      return Promise.resolve();
    }
    var url = getUrl("renegotiate");
    if (!url) {
      console.warn("[prchat-call] PRCHAT_CALLS.renegotiate not set");
      return Promise.resolve();
    }
    self._renegotiating = true;
    self._makingOffer = true;
    prchatCallTrace("renegotiate creating offer...", options.iceRestart ? "iceRestart" : "");
    var offerOpts = options.iceRestart ? { iceRestart: true } : undefined;
    return self.pc
      .createOffer(offerOpts)
      .then(function (offer) {
        if (!self.pc || self.hasEnded) return;
        return self.pc.setLocalDescription(offer);
      })
      .then(function () {
        if (!self.pc || self.hasEnded || !self.pc.localDescription) return;
        var body =
          "from_id=" + encodeURIComponent(self.selfId) +
          "&to_id=" + encodeURIComponent(self.peerId) +
          "&sdp=" + encodeURIComponent(JSON.stringify(self.pc.localDescription));
        if (self.recipientType) body += "&recipient_type=" + encodeURIComponent(self.recipientType);
        if (self.callerType) body += "&caller_type=" + encodeURIComponent(self.callerType);
        return postSignal(url, body);
      })
      .catch(function (err) {
        console.warn("[prchat-call] renegotiate error:", err);
      })
      .then(function () {
        self._makingOffer = false;
        self._renegotiating = false;
      });
  };

  /**
   * Handle incoming mid-call renegotiation offer/answer (with glare rollback protection)
   */
  CallManager.prototype.handleRenegotiate = function (payload) {
    var self = this;
    if (!self.pc || self.hasEnded || !payload || !payload.sdp) return Promise.resolve();
    if (String(payload.from_id) !== String(self.peerId)) return Promise.resolve();

    var desc = typeof payload.sdp === "string" ? JSON.parse(payload.sdp) : payload.sdp;
    prchatCallTrace("handleRenegotiate", desc.type);

    if (desc.type === "offer") {
      var polite = !self.isCaller;
      var offerCollision = self._makingOffer || self.pc.signalingState !== "stable";
      if (offerCollision && !polite) {
        prchatCallTrace("handleRenegotiate ignoring colliding offer (impolite/caller)");
        return Promise.resolve();
      }
      var prepPromise = offerCollision
        ? Promise.all([
            self.pc.setLocalDescription({ type: "rollback" }).catch(function () {}),
            self.pc.setRemoteDescription(new RTCSessionDescription(desc)),
          ])
        : self.pc.setRemoteDescription(new RTCSessionDescription(desc));

      return prepPromise
        .then(function () {
          self.remoteDescriptionSet = true;
          self._flushPendingCandidates();
          return self.pc.createAnswer();
        })
        .then(function (answer) {
          return self.pc.setLocalDescription(answer);
        })
        .then(function () {
          self._ensureRemoteMediaPlayback();
          var url = getUrl("renegotiate");
          if (!url) return;
          var body =
            "from_id=" + encodeURIComponent(self.selfId) +
            "&to_id=" + encodeURIComponent(self.peerId) +
            "&sdp=" + encodeURIComponent(JSON.stringify(self.pc.localDescription));
          if (self.recipientType) body += "&recipient_type=" + encodeURIComponent(self.recipientType);
          if (self.callerType) body += "&caller_type=" + encodeURIComponent(self.callerType);
          return postSignal(url, body);
        })
        .catch(function (err) {
          console.warn("[prchat-call] handleRenegotiate offer error:", err);
        });
    } else if (desc.type === "answer") {
      if (self.pc.signalingState === "stable") {
        return Promise.resolve();
      }
      return self.pc
        .setRemoteDescription(new RTCSessionDescription(desc))
        .then(function () {
          self.remoteDescriptionSet = true;
          self._flushPendingCandidates();
          self._ensureRemoteMediaPlayback();
        })
        .catch(function (err) {
          console.warn("[prchat-call] handleRenegotiate answer error:", err);
        });
    }
    return Promise.resolve();
  };

  // ── Backward Compatibility Bridge ─────────────────────────────────
  function ChatSignalingClient(opts) {
    this.opts = opts || {};
  }
  function ChatCallManager(signaling) {
    return new CallManager(signaling);
  }

  window.CallManager = CallManager;
  window.ChatCallManager = ChatCallManager;
  window.ChatSignalingClient = ChatSignalingClient;
})(window);
