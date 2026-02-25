/**
 * Ad Timer Tracking System
 *
 * SECURITY PRINCIPLES:
 * - All unlocking is controlled server-side (PHP sessions)
 * - JavaScript only manages UI state and timing
 * - No sensitive data is stored client-side
 * - Tab visibility is used to ensure ad is being viewed
 */

// Global state management
const adTracker = {
  // Reference to the opened ad window
  adWindow: null,

  // Countdown state
  timeLeft: 10, // 10 seconds requirement
  countdownInterval: null,
  isTimerRunning: false,
  isCompleted: false,

  // Configuration
  config: {
    requiredSeconds: 10,
    checkInterval: 500, // ms for monitoring ad window
    countdownUpdate: 1000, // ms for timer updates
  },
};

/**
 * Opens the ad URL in a new tab and initializes tracking
 * SECURITY: Uses window.open with _blank to ensure new tab
 */
function openAd() {
  // Prevent multiple ad windows
  if (adTracker.adWindow && !adTracker.adWindow.closed) {
    console.warn("Ad window is already open");
    return;
  }

  try {
    // Open ad in new tab - this is the ONLY place we open the ad
    adTracker.adWindow = window.open(
      window.AD_GATE_CONFIG.adUrl,
      "_blank",
      "noopener,noreferrer",
    );

    if (!adTracker.adWindow) {
      // Browser may block popup
      showError("Please allow popups to view the ad");
      return;
    }

    // Reset tracking state for new ad session
    resetTimer();

    // Start monitoring the ad window
    startAdWindowMonitor();

    // Update UI to show ad is open
    updateAdStatus("Ad opened in new tab. Switch to it to start timer.");
  } catch (error) {
    console.error("Failed to open ad:", error);
    showError("Could not open ad. Please try again.");
  }
}

/**
 * Monitors the ad window to detect when it's closed
 * SECURITY: Regular checks ensure we know if user closes ad early
 */
function startAdWindowMonitor() {
  const monitor = setInterval(() => {
    // Check if ad window reference exists and is still open
    if (!adTracker.adWindow || adTracker.adWindow.closed) {
      clearInterval(monitor);

      // Ad was closed before completion
      if (!adTracker.isCompleted) {
        resetTimer();
        updateAdStatus("Ad closed early. Timer reset.");
      }
    }
  }, adTracker.config.checkInterval);
}

/**
 * Starts the countdown timer
 * SECURITY: Only starts when conditions are met (tab hidden, ad open)
 */
function startTimer() {
  // Prevent starting if already running or completed
  if (adTracker.isTimerRunning || adTracker.isCompleted) {
    return;
  }

  // CRITICAL SECURITY CHECK: Only start if ad window is still open
  if (!adTracker.adWindow || adTracker.adWindow.closed) {
    console.warn("Cannot start timer: ad window not open");
    return;
  }

  // CRITICAL SECURITY CHECK: Only start if OUR tab is hidden (user is viewing ad)
  if (document.visibilityState !== "hidden") {
    console.warn("Cannot start timer: this tab is visible");
    return;
  }

  console.log("Timer started - user is viewing ad");
  adTracker.isTimerRunning = true;

  // Update UI immediately
  updateTimerDisplay();

  // Start countdown interval
  adTracker.countdownInterval = setInterval(() => {
    adTracker.timeLeft--;
    updateTimerDisplay();

    // Check completion
    if (adTracker.timeLeft <= 0) {
      completeTimer();
    }

    // CONTINUOUS SECURITY CHECK: Stop if ad is closed during countdown
    if (!adTracker.adWindow || adTracker.adWindow.closed) {
      console.log("Ad closed during countdown - resetting");
      resetTimer();
      updateAdStatus("Ad closed during viewing. Timer reset.");
    }
  }, adTracker.config.countdownUpdate);
}

/**
 * Pauses the countdown timer
 * SECURITY: Stops timing when user returns to original tab
 */
function pauseTimer() {
  if (!adTracker.isTimerRunning) {
    return;
  }

  console.log("Timer paused - user returned to this tab");
  clearInterval(adTracker.countdownInterval);
  adTracker.countdownInterval = null;
  adTracker.isTimerRunning = false;

  updateTimerDisplay();
}

/**
 * Resets the countdown timer to initial state
 * SECURITY: Called when ad is closed early or conditions change
 */
function resetTimer() {
  // Clear any running interval
  if (adTracker.countdownInterval) {
    clearInterval(adTracker.countdownInterval);
    adTracker.countdownInterval = null;
  }

  // Reset all state
  adTracker.timeLeft = adTracker.config.requiredSeconds;
  adTracker.isTimerRunning = false;
  adTracker.isCompleted = false;

  // Hide unlock button
  const refreshBtn = document.getElementById("refreshBtn");
  if (refreshBtn) refreshBtn.style.display = "none";

  // Reset UI
  updateTimerDisplay();
}

/**
 * Completes the timer and enables unlock
 * SECURITY: This only shows UI button - NO ACTUAL UNLOCKING
 */
function completeTimer() {
  console.log("Timer completed successfully");

  // Stop timer
  clearInterval(adTracker.countdownInterval);
  adTracker.countdownInterval = null;
  adTracker.isTimerRunning = false;
  adTracker.isCompleted = true;

  // Update UI to show completion
  updateTimerDisplay();

  // CRITICAL: Only show refresh button - unlocking happens server-side
  const refreshContainer = document.getElementById("refreshContainer");
  if (refreshContainer) {
    refreshContainer.style.display = "block";
    updateAdStatus(
      '✅ Ad viewing complete! Click "Refresh & Unlock" to continue.',
    );
  }
}

/**
 * Updates the timer display in the UI
 */
function updateTimerDisplay() {
  const timerElement = document.getElementById("timerSeconds");
  const progressElement = document.getElementById("timerProgress");
  const statusElement = document.getElementById("timerStatus");
  const timerDisplay = document.getElementById("timerDisplay");

  if (!timerElement || !progressElement || !statusElement || !timerDisplay) {
    return;
  }

  // Show/hide timer display based on state
  if (adTracker.isTimerRunning || adTracker.isCompleted) {
    timerDisplay.style.display = "block";
  }

  // Update seconds
  timerElement.textContent = adTracker.timeLeft;

  // Update progress bar
  const percentage =
    ((adTracker.config.requiredSeconds - adTracker.timeLeft) /
      adTracker.config.requiredSeconds) *
    100;
  progressElement.style.width = `${Math.min(100, percentage)}%`;

  // Update status text
  if (adTracker.isCompleted) {
    statusElement.textContent = "✅ Timer completed!";
    statusElement.style.color = "#48bb78";
  } else if (adTracker.isTimerRunning) {
    statusElement.textContent = "⏳ Timer running...";
    statusElement.style.color = "#4299e1";
  } else {
    statusElement.textContent = "⏸️ Timer paused";
    statusElement.style.color = "#ed8936";
  }
}

/**
 * Updates the ad status message
 */
function updateAdStatus(message) {
  const statusElement = document.getElementById("adInstructions");
  if (statusElement) {
    const p = document.createElement("p");
    p.style.color = "#666";
    p.style.fontStyle = "italic";
    p.textContent = message;

    // Remove old status if exists
    const oldStatus = statusElement.querySelector(".status-message");
    if (oldStatus) oldStatus.remove();

    p.className = "status-message";
    statusElement.appendChild(p);
  }
}

/**
 * Shows error messages to the user
 */
function showError(message) {
  const errorElement = document.getElementById("errorMessage");
  if (errorElement) {
    errorElement.textContent = message;
    errorElement.style.display = "block";

    // Auto-hide error after 5 seconds
    setTimeout(() => {
      errorElement.style.display = "none";
    }, 5000);
  }
}

/**
 * MAIN EVENT LISTENERS
 * ====================
 * These handle the visibility state changes for secure tracking
 */

// Listen for tab visibility changes (CRITICAL FOR SECURITY)
document.addEventListener("visibilitychange", () => {
  console.log("Visibility changed:", document.visibilityState);

  // SECURITY RULE 1: Start timer only when our tab is hidden AND ad is open
  if (document.visibilityState === "hidden") {
    // Verify ad window is still open before starting
    if (adTracker.adWindow && !adTracker.adWindow.closed) {
      startTimer();
    }
  }
  // SECURITY RULE 2: Pause timer when our tab becomes visible again
  else {
    pauseTimer();
  }
});

/**
 * Initialize the ad tracker
 * This should be called when the page loads
 */
function initAdTracker() {
  // Reset any existing state
  resetTimer();

  // Set up click handler for ad button
  const adButton = document.getElementById("openAdBtn");
  if (adButton) {
    // Use parent container click for better UX
    const container = adButton.closest('div[style*="cursor: pointer"]');
    if (container) {
      container.addEventListener("click", openAd);
    }
  }

  console.log("Ad tracker initialized - waiting for ad click");
}

// Auto-initialize when DOM is loaded
if (document.readyState === "loading") {
  document.addEventListener("DOMContentLoaded", initAdTracker);
} else {
  initAdTracker();
}

// Export for testing if needed
if (typeof module !== "undefined" && module.exports) {
  module.exports = {
    adTracker,
    openAd,
    startTimer,
    pauseTimer,
    resetTimer,
    initAdTracker,
  };
}
