/**
 * Q4 Chat Persistent Call Workspace
 * Keeps 1-on-1 Audio, 1-on-1 Video, Group Calls, and Screen Sharing alive continuously
 * when the user clicks around other pages in Perfex CRM (Projects, Tasks, Invoices, Dashboard, etc.).
 */
(function (window, document) {
  "use strict";

  var isWorkspaceIframe =
    window.name === "prchat-crm-workspace-iframe" ||
    (window.frameElement && window.frameElement.id === "prchat-crm-workspace-iframe");

  window.IS_PRCHAT_WORKSPACE_FRAME = !!isWorkspaceIframe;
  if (isWorkspaceIframe) {
    return;
  }

  var initialUrl = window.location.href;
  var initialTitle = document.title;
  var workspaceEl = null;
  var iframeEl = null;
  var isWorkspaceVisible = false;

  function isCallActive() {
    if (window.__CHAT_CALL_STATE && window.__CHAT_CALL_STATE !== "idle") {
      return true;
    }
    if (window.ChatGroupCall && window.ChatGroupCall.activeCallId) {
      return true;
    }
    if (
      window.__chatCallManager &&
      window.__chatCallManager.pc &&
      !window.__chatCallManager.hasEnded &&
      window.__chatCallManager.pc.connectionState !== "closed"
    ) {
      return true;
    }
    return false;
  }

  function shouldInterceptLink(a, e) {
    if (!a || e.button !== 0 || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) {
      return null;
    }
    var rawHref = (a.getAttribute("href") || "").trim();
    if (
      !rawHref ||
      rawHref.charAt(0) === "#" ||
      /^javascript:/i.test(rawHref) ||
      /^mailto:/i.test(rawHref) ||
      /^tel:/i.test(rawHref)
    ) {
      return null;
    }
    var target = (a.getAttribute("target") || "").trim().toLowerCase();
    if (target === "_blank" || a.hasAttribute("download")) {
      return null;
    }
    if (
      a.hasAttribute("data-toggle") ||
      a.hasAttribute("data-bs-toggle") ||
      a.getAttribute("role") === "tab"
    ) {
      return null;
    }
    if (
      a.closest(
        "#chat-call-pip, #chat-call-voice-bar, #chat-group-call-container, #chat-call-modal-root, #chat-call-device-root, #contacts, .chat_contacts_list, .chat_groups_list, .chat_clients_list"
      )
    ) {
      return null;
    }

    try {
      var parsed = new URL(a.href, window.location.href);
      if (parsed.origin !== window.location.origin) {
        return null;
      }
      if (/\/logout\b/i.test(parsed.pathname)) {
        return null;
      }
      if (/\/(download|export|pdf)\b/i.test(parsed.pathname)) {
        return null;
      }
      if (parsed.pathname.indexOf("/admin") === -1) {
        return null;
      }
      return parsed.href;
    } catch (_) {
      return null;
    }
  }

  function compactCallUiForBrowsing() {
    try {
      if (
        window.ChatGroupCall &&
        window.ChatGroupCall.activeCallId &&
        typeof window.ChatGroupCall.minimize === "function"
      ) {
        window.ChatGroupCall.minimize();
      }
      if (
        window.ChatCallUI &&
        typeof window.ChatCallUI.compactForWorkspace === "function"
      ) {
        window.ChatCallUI.compactForWorkspace();
      }
    } catch (_) {}
  }

  function attachIframeHooks() {
    if (!iframeEl) return;
    try {
      var iWin = iframeEl.contentWindow;
      var iDoc = iframeEl.contentDocument || (iWin && iWin.document);
      if (!iWin || !iDoc) return;

      var currentIframeUrl = iWin.location.href;
      if (currentIframeUrl && currentIframeUrl !== "about:blank") {
        if (iDoc.title) document.title = iDoc.title;
        try {
          window.history.replaceState(
            { prchatWorkspace: true, url: currentIframeUrl },
            iDoc.title || "",
            currentIframeUrl
          );
        } catch (_) {}
      }

      if (!iDoc.__prchatHooked) {
        iDoc.__prchatHooked = true;
        iDoc.addEventListener(
          "click",
          function (ev) {
            var a = ev.target && ev.target.closest ? ev.target.closest("a[href]") : null;
            if (!a) return;
            var rawHref = (a.getAttribute("href") || "").trim();
            if (!rawHref || rawHref.charAt(0) === "#" || /^javascript:/i.test(rawHref)) {
              return;
            }
            var parsed;
            try {
              parsed = new URL(a.href, iWin.location.href);
            } catch (_) {
              return;
            }

            // Always allow logout in top frame
            if (/\/logout\b/i.test(parsed.pathname)) {
              ev.preventDefault();
              window.top.location.href = parsed.href;
              return;
            }

            // If call has already ended and user navigates normally inside workspace, cleanly exit workspace
            if (
              !isCallActive() &&
              !ev.ctrlKey &&
              !ev.metaKey &&
              !ev.shiftKey &&
              !a.hasAttribute("target") &&
              !a.hasAttribute("download") &&
              !a.hasAttribute("data-toggle") &&
              !a.hasAttribute("data-bs-toggle") &&
              parsed.origin === window.location.origin
            ) {
              ev.preventDefault();
              window.top.location.href = parsed.href;
              return;
            }

            // While call is active, clicking Q4 Chat full view returns seamlessly to the live parent chat_full_view
            if (
              isCallActive() &&
              initialUrl.indexOf("chat_full_view") !== -1 &&
              parsed.pathname.indexOf("chat_full_view") !== -1
            ) {
              ev.preventDefault();
              closeWorkspace();
              try {
                window.history.pushState(
                  { prchatWorkspace: false, url: initialUrl },
                  initialTitle,
                  initialUrl
                );
              } catch (_) {}
            }
          },
          true
        );
      }
    } catch (_) {}
  }

  function ensureWorkspace() {
    if (workspaceEl && iframeEl) return;

    workspaceEl = document.createElement("div");
    workspaceEl.id = "prchat-crm-workspace";
    workspaceEl.style.cssText =
      "position:fixed;top:0;left:0;right:0;bottom:0;z-index:99990;background:#f8fafc;display:none;";

    iframeEl = document.createElement("iframe");
    iframeEl.id = "prchat-crm-workspace-iframe";
    iframeEl.name = "prchat-crm-workspace-iframe";
    iframeEl.style.cssText = "width:100%;height:100%;border:none;display:block;background:#f8fafc;";
    iframeEl.addEventListener("load", attachIframeHooks);

    workspaceEl.appendChild(iframeEl);
    document.body.appendChild(workspaceEl);
  }

  function openUrl(url, skipPushState) {
    if (!url) return;

    compactCallUiForBrowsing();

    if (
      initialUrl.indexOf("chat_full_view") !== -1 &&
      url.indexOf("chat_full_view") !== -1
    ) {
      closeWorkspace();
      if (!skipPushState) {
        try {
          window.history.pushState({ prchatWorkspace: false, url: initialUrl }, initialTitle, initialUrl);
        } catch (_) {}
      }
      return;
    }

    ensureWorkspace();
    workspaceEl.style.display = "block";
    isWorkspaceVisible = true;
    iframeEl.src = url;

    if (!skipPushState) {
      try {
        window.history.pushState({ prchatWorkspace: true, url: url }, "", url);
      } catch (_) {}
    }
  }

  function closeWorkspace() {
    if (workspaceEl) {
      workspaceEl.style.display = "none";
    }
    isWorkspaceVisible = false;
    document.title = initialTitle;
  }

  // Capture-phase click interceptor: only intercepts when a call is actively running
  document.addEventListener(
    "click",
    function (e) {
      if (!isCallActive()) return;
      var a = e.target && e.target.closest ? e.target.closest("a[href]") : null;
      if (!a) return;
      var targetUrl = shouldInterceptLink(a, e);
      if (!targetUrl) return;

      e.preventDefault();
      e.stopPropagation();
      openUrl(targetUrl, false);
    },
    true
  );

  // Sync browser Back / Forward cleanly while workspace is active
  window.addEventListener("popstate", function (e) {
    if (!isWorkspaceVisible && !isCallActive()) return;
    if (e.state && e.state.prchatWorkspace && e.state.url) {
      openUrl(e.state.url, true);
    } else if (isWorkspaceVisible) {
      closeWorkspace();
    }
  });

  window.PrchatCallWorkspace = {
    isCallActive: isCallActive,
    openUrl: openUrl,
    closeWorkspace: closeWorkspace,
  };
})(window, document);
