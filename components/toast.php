<?php
$flashToast = $_SESSION["flash_toast"] ?? null;
unset($_SESSION["flash_toast"]);

$toastMessage =
    is_array($flashToast) && is_string($flashToast["message"] ?? null)
        ? $flashToast["message"]
        : "";
$toastType = is_array($flashToast) && ($flashToast["type"] ?? "") === "error" ? "error" : "success";
?>
<div id="app-toast" class="app-toast" role="status" aria-live="polite"
    <?php if ($toastMessage !== ""): ?>
    data-message="<?= htmlspecialchars($toastMessage, ENT_QUOTES, "UTF-8") ?>"
    data-type="<?= $toastType ?>"
    <?php endif; ?>></div>
<script src="/iBHIMS/Assets/js/toast.js?v=1"></script>