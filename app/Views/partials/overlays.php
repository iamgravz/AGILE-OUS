<dialog id="confirm-modal" class="modal" aria-labelledby="confirm-modal-title" aria-describedby="confirm-modal-message">
    <div class="modal__box">
        <h2 id="confirm-modal-title">Please confirm</h2>
        <p id="confirm-modal-message"></p>
        <div class="modal__actions">
            <button type="button" class="btn btn--ghost" data-modal-cancel>Cancel</button>
            <button type="button" class="btn btn--danger" data-modal-confirm>Confirm</button>
        </div>
    </div>
</dialog>
<div id="toast-region" class="toast-region" role="status" aria-live="polite"></div>
<?= $this->partial('partials/cookie_notice') ?>
