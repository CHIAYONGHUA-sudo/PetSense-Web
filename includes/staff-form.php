<?php
// staff details form, shared by admin/add-staff.php and view/admin/view-staff.php
// the including page sets:
//   $formAction  path to admin/save-staff.php from that page
//   $returnTo    'add-staff' or 'view-staff', where save-staff.php sends the user back to on an error
//   $values      field values to show: what was typed before an error, the saved staff when editing, or []
//   $userId      the staff member's user_id when editing, 0 when adding
//   $positions   positions already in use, offered as suggestions
//   $draftId     (optional) the StaffDrafts row being continued, 0 or unset otherwise
// the @var lines tell the editor these come from the including page, so it doesn't flag them as undefined

/** @var string $formAction */
/** @var string $returnTo */
/** @var string $backLink */
/** @var array  $values */
/** @var int    $userId */
/** @var array  $positions */
$draftId = $draftId ?? 0;
$isEdit = $userId > 0;
$val = fn($key) => htmlspecialchars($values[$key] ?? '');
?>
<form action="<?= $formAction ?>" method="POST" class="staff-form">
    <input type="hidden" name="csrf" value="<?= $_SESSION['csrf'] ?>">
    <input type="hidden" name="userId" value="<?= $userId ?>">
    <input type="hidden" name="draftId" value="<?= $draftId ?>">
    <input type="hidden" name="returnTo" value="<?= $returnTo ?>">
    <input type="hidden" name="back" value="<?= htmlspecialchars($backLink) ?>">

    <div class="form-grid">
        <!-- Full Name | Phone Number -->
        <label class="field">
            <span>Staff Name</span>
            <input type="text" name="fullName" maxlength="100" autocomplete="off" value="<?= $val('fullName') ?>" required>
        </label>
        <label class="field">
            <span>Phone Number</span>
            <input type="tel" name="phoneNumber" inputmode="tel" pattern="\+?[0-9 \-]{7,19}" maxlength="20"
                title="Digits only, optionally starting with + (spaces and dashes allowed)" autocomplete="off" value="<?= $val('phoneNumber') ?>" required>
        </label>

        <!-- (Company) Position | (Company) Email -->
        <label class="field">
            <span>Position</span>
            <input type="text" name="position" list="position-options" maxlength="100" placeholder="e.g. Receptionist" autocomplete="off" value="<?= $val('position') ?>" required>
            <datalist id="position-options">
                <?php foreach ($positions as $position): ?>
                    <option value="<?= htmlspecialchars($position) ?>">
                <?php endforeach; ?>
            </datalist>
        </label>
        <label class="field">
            <span>Work Email</span>
            <input type="email" name="email" maxlength="100" autocomplete="off" value="<?= $val('email') ?>" required>
        </label>

        <!-- (Company) Username | (Company) Password -->
        <label class="field">
            <span>Username</span>
            <input type="text" name="username" maxlength="50" autocomplete="off" value="<?= $val('username') ?>" required>
        </label>
        <label class="field">
            <span>Password</span>
            <!-- stops autofilling the admin's own password -->
            <input type="password" name="password" minlength="8" autocomplete="new-password"
                placeholder="<?= $isEdit ? 'Leave blank to keep the current one' : 'At least 8 characters' ?>" <?= $isEdit ? '' : 'required' ?>>
        </label>
    </div>

    <div class="form-actions">
        <!-- Back/Cancel: the page the user came from (same Manage Users tab), see includes/back-link.php -->
        <a href="<?= htmlspecialchars($backLink) ?>" class="btn btn-secondary form-back">Back</a>
        <?php if ($isEdit): ?>
            <a href="<?= htmlspecialchars($backLink) ?>" class="btn btn-secondary">Cancel</a>
            <button type="submit" class="btn">Save Changes</button>
        <?php else: ?>
            <!-- formnovalidate: drafts can have empty fields -->
            <button type="submit" name="action" value="draft" formnovalidate class="btn btn-secondary">Draft Staff Profile</button>
            <button type="submit" name="action" value="create" class="btn">Create Staff Profile</button>
        <?php endif; ?>
    </div>
</form>
