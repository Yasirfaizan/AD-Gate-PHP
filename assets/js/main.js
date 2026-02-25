/**
 * AD TIMER SYSTEM - Strict Tab Visibility Countdown
 * =====================================================
 * Timer ONLY counts when user is on the AD TAB (original tab is HIDDEN)
 * Timer PAUSES when user switches back to original tab
 * Timer RESETS when ad tab is closed
 * Timer shows in BROWSER TAB TITLE for visibility when hovering/switching tabs
 * UNLOCKS DIRECTLY on index.php (no unlock.php redirect needed)
 */

(function () {
  "use strict";

  const TIMER_DURATION = 10; // 10 seconds
  const ORIGINAL_PAGE_TITLE = document.title; // Store original title

  let timerStartTime = null;
  let timerInterval = null;
  let adWindow = null;
  let timeRemaining = TIMER_DURATION;
  let isTabVisible = !document.hidden; // true = original tab visible, false = on ad tab
  let timerStarted = false;
  let pausedTime = 0;
  let lastPauseTime = null;

  // DOM elements
  let timerDisplay,
    timerSeconds,
    timerProgress,
    timerStatus,
    refreshContainer,
    adInstructions;

  document.addEventListener("DOMContentLoaded", function () {
    console.log("[Timer] Page loaded, initializing ad-gate timer system");

    // Cache DOM elements
    timerDisplay = document.getElementById("timerDisplay");
    timerSeconds = document.getElementById("timerSeconds");
    timerProgress = document.getElementById("timerProgress");
    timerStatus = document.getElementById("timerStatus");
    refreshContainer = document.getElementById("refreshContainer");
    adInstructions = document.getElementById("adInstructions");

    if (!timerDisplay) {
      console.error("[Timer] Timer display element not found!");
      return;
    }

    // Handle ad button click - open ad in new tab and start timer
    const openAdBtn = document.getElementById("openAdBtn");
    if (openAdBtn) {
      openAdBtn.addEventListener("click", function (e) {
        e.preventDefault();
        startAdFlow();
      });
    } else {
      console.error("[Timer] Ad button not found!");
    }

    /* =====================================================
       ✅ ADDED LOGIC: DIV CLICK OPENS AD (NO CODE MODIFIED)
       ===================================================== */
    const adClickArea = document.getElementById("adClickArea");
    if (adClickArea) {
      adClickArea.addEventListener("click", function (e) {
        e.preventDefault();
        startAdFlow(); // reuse existing logic
      });
    }
    /* ================== END ADDITION ================== */

    // Listen for tab visibility changes (user switching tabs)
    document.addEventListener("visibilitychange", handleVisibilityChange);

    // Monitor ad window every 500ms to detect if it was closed
    setInterval(monitorAdWindow, 500);

    console.log("[Timer] Timer system initialized - waiting for ad click");
  });

  /**
   * START AD FLOW: Open ad in new tab and begin monitoring
   */
  function startAdFlow() {
    console.log("[Timer] Starting ad flow...");

    // Open sponsor ad directly in new tab
    adWindow = window.open(
      "https://zerads.com/ad/adc.php?bid=35569&ref=9059&hash=6072&p=1&t=cc",
      "_blank",
    );

    if (!adWindow) {
      console.error("[Timer] Failed to open ad window - popup may be blocked");
      alert("Please allow popups to view the sponsor ad.");
      return;
    }

    console.log("[Timer] Ad tab opened, starting timer...");

    // Hide instructions, show timer
    if (adInstructions) adInstructions.style.display = "none";
    timerDisplay.style.display = "block";

    // Start timer
    timerStarted = true;
    timerStartTime = Date.now();
    pausedTime = 0;
    timeRemaining = TIMER_DURATION;

    // Start counting interval (100ms accuracy)
    startTimer();

    // Update UI immediately
    updateTimerUI();
  }

  function startTimer() {
    if (timerInterval) clearInterval(timerInterval);

    timerInterval = setInterval(() => {
      if (adWindow && adWindow.closed) {
        timeRemaining = TIMER_DURATION;
        updateTimerUI();
        updateTabTitle(); // Update tab title
        return;
      }

      if (!isTabVisible) {
        const now = Date.now();
        const elapsed = (now - timerStartTime - pausedTime) / 1000;
        timeRemaining = Math.max(0, TIMER_DURATION - elapsed);

        updateTimerUI();
        updateTabTitle(); // Update tab title

        if (timeRemaining <= 0) {
          completeTimer();
        }
      }
    }, 100);
  }

  /**
   * UPDATE TAB TITLE - Shows timer countdown in browser tab
   * This makes the timer visible when hovering over or switching tabs
   */
  function updateTabTitle() {
    if (!timerStarted) {
      document.title = ORIGINAL_PAGE_TITLE;
      return;
    }

    const seconds = Math.ceil(timeRemaining);

    if (seconds <= 0) {
      document.title = "✅ Ready to Unlock!";
    } else if (isTabVisible) {
      document.title = `⏸️ ${seconds}s - Paused (Switch to ad tab)`;
    } else {
      document.title = `⏱️ ${seconds}s remaining - Keep ad tab open`;
    }
  }

  function updateTimerUI() {
    if (!timerDisplay || !timerSeconds) return;

    timerSeconds.textContent = Math.ceil(timeRemaining);

    const progressPercent = (timeRemaining / TIMER_DURATION) * 100;
    if (timerProgress) {
      timerProgress.style.width = progressPercent + "%";
    }

    if (timerStatus) {
      if (isTabVisible) {
        timerStatus.textContent = "⏸️ Timer paused - Switch to ad tab";
      } else {
        timerStatus.textContent = "✅ Timer counting - Stay on ad tab";
      }
    }
  }

  function completeTimer() {
    if (timerInterval) clearInterval(timerInterval);

    if (timerStatus) {
      timerStatus.textContent = "✅ Complete! Click button to unlock";
    }

    if (refreshContainer) {
      refreshContainer.style.display = "block";
    }

    // Update tab title to show completion
    document.title = "✅ Ready to Unlock! - Click to Continue";

    setupUnlockHandlers();
  }

  function handleVisibilityChange() {
    isTabVisible = !document.hidden;

    if (isTabVisible) {
      lastPauseTime = Date.now();
    } else {
      if (lastPauseTime) {
        pausedTime += Date.now() - lastPauseTime;
        lastPauseTime = null;
      }
    }

    updateTimerUI();
    updateTabTitle(); // Update tab title when switching tabs
  }

  function monitorAdWindow() {
    if (!timerStarted || !adWindow) return;

    if (adWindow.closed && timeRemaining > 0) {
      timeRemaining = TIMER_DURATION;
      updateTimerUI();
      updateTabTitle(); // Update tab title when ad window closes
    }
  }

  /**
   * ✅ UPDATED: Direct unlock on index.php (no unlock.php redirect)
   * Submits the form to unlock content on the same page
   */
  function setupUnlockHandlers() {
    const refreshContainer = document.getElementById("refreshContainer");
    if (!refreshContainer) return;

    const button = refreshContainer.querySelector("button");
    if (!button) return;

    // DO NOT prevent default - let form submit naturally
    button.addEventListener("click", function (e) {
      console.log("[Timer] Unlock button clicked - submitting form...");
      // Form will submit naturally since we're not calling e.preventDefault()
    });
  }

  // Reset tab title when user navigates away
  window.addEventListener("beforeunload", function () {
    document.title = ORIGINAL_PAGE_TITLE;
  });
})();
