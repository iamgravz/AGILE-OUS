<?php
/**
 * A one-time notice that AGILE uses only essential cookies. Hidden until app.js finds it was not closed before, so it
 * never flashes for someone who already closed it. There is nothing to accept or reject: no optional cookies exist.
 */
?>
<div class="cookie-notice" role="region" aria-label="Cookies" data-cookie-notice hidden>
    <p class="cookie-notice__text">AGILE uses only essential cookies, to keep you signed in and to protect forms. No tracking or ads. <a href="<?= e(route('privacy')) ?>#cookies">Privacy Notice</a></p>
    <button type="button" class="cookie-notice__ok" data-cookie-ok>OK</button>
</div>
