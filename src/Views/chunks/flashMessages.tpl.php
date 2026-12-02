<?php
use src\Utils\Flash\FlashMessage;

/**
 * Flash messages chunk.
 * Renders success/error/warning messages from the session and clears them.
 */
return function () {
    $success = FlashMessage::get('success');
    $error = FlashMessage::get('error');
    $warning = FlashMessage::get('warning');

    $success = is_array($success) ? $success : [];
    $error = is_array($error) ? $error : [];
    $warning = is_array($warning) ? $warning : [];

    if ($success === [] && $error === [] && $warning === []) {
        return;
    }
?>
<?php foreach ($success as $msg) { ?>
    <div class="callout callout-success mt-5 mb-5 mx-0"><?= htmlspecialchars((string) $msg, ENT_QUOTES, 'UTF-8'); ?></div>
<?php } ?>
<?php foreach ($error as $msg) { ?>
    <div class="callout callout-danger mt-5 mb-5 mx-0"><?= htmlspecialchars((string) $msg, ENT_QUOTES, 'UTF-8'); ?></div>
<?php } ?>
<?php foreach ($warning as $msg) { ?>
    <div class="callout callout-warning mt-5 mb-5 mx-0"><?= htmlspecialchars((string) $msg, ENT_QUOTES, 'UTF-8'); ?></div>
<?php } ?>
<?php
};
