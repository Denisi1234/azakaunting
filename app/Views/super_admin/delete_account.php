<details class="sa-delete-account">
    <summary class="text-danger">Delete account</summary>
    <?= form_open($action, ['class' => 'border rounded bg-white p-3 mt-2']) ?>
        <?= form_hidden(array_map('strval', $identifiers)) ?>
        <p class="mb-2"><?= esc($description) ?></p>
        <label class="form-label d-block mb-2">
            Your platform password
            <input type="password" name="current_password" class="form-control form-control-sm" autocomplete="current-password" required>
        </label>
        <label class="form-label d-block mb-3">
            Type DELETE to confirm
            <input type="text" name="confirmation" class="form-control form-control-sm" pattern="DELETE" autocomplete="off" required>
        </label>
        <button type="submit" class="btn btn-sm btn-danger">Delete permanently</button>
    <?= form_close() ?>
</details>
