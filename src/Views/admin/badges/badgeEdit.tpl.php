<?php
use src\Utils\Flash\FlashMessage;
use src\Utils\Uri\SimpleRouter;
$badge = $view->badge ?? null;
$levels = $view->levels ?? [];
?>
<div class="content2-pagetitle">
    <img src="/images/blue/merit_badge.png" class="icon32 align-middle" alt="" />&nbsp;
    <?= tr('badge_edit'); ?>
</div>
<div class="content2-container">

    <?php $view->callChunk('flashMessages'); ?>

    <?php $fieldErrors = FlashMessage::get('form_field_error'); if (!is_array($fieldErrors)) { $fieldErrors = []; } ?>

    <form id="badgeEditForm" method="post" action="<?= SimpleRouter::getLink('Admin.BadgesAdmin', 'save', (int) ($badge['id'] ?? 0)); ?>"></form>

    <div class="mb-10">
        <div class="d-flex align-items-center">
            <label for="badge_name" class="w-25 flex-shrink-0 mr-10"><?= tr('name_label'); ?> (max 30)</label>
            <?php $nameError = (string) ($fieldErrors['name'] ?? ''); ?>
            <input id="badge_name" form="badgeEditForm" type="text" name="name" maxlength="30" value="<?= htmlspecialchars($badge['name'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" class="form-control flex-grow-1<?= $nameError !== '' ? ' is-invalid' : ''; ?>" <?= $nameError !== '' ? 'aria-invalid="true" aria-describedby="badge_name_error"' : ''; ?> />
        </div>
        <?php if ($nameError !== '') { ?>
            <div id="badge_name_error" class="form-field-error"><?= htmlspecialchars($nameError, ENT_QUOTES, 'UTF-8'); ?></div>
        <?php } ?>
    </div>

    <div class="mb-10">
        <div class="d-flex align-items-center">
            <label for="badge_category" class="w-25 flex-shrink-0 mr-10"><?= tr('category_label'); ?></label>
            <?php $categoryError = (string) ($fieldErrors['category_id'] ?? ''); ?>
            <select id="badge_category" form="badgeEditForm" name="category_id" class="form-control flex-grow-1<?= $categoryError !== '' ? ' is-invalid' : ''; ?>">
                <?php foreach (($view->categories ?? []) as $cat) { ?>
                <option value="<?= (int) $cat['id']; ?>" <?= ((int)($badge['category_id'] ?? 0) === (int)$cat['id']) ? 'selected' : ''; ?>>
                    <?= htmlspecialchars($cat['name'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
                </option>
                <?php } ?>
            </select>
        </div>
        <?php if ($categoryError !== '') { ?>
            <div id="badge_category_error" class="form-field-error"><?= htmlspecialchars($categoryError, ENT_QUOTES, 'UTF-8'); ?></div>
        <?php } ?>
    </div>

    <div class="mb-10">
        <div class="d-flex align-items-center">
            <label for="badge_sequence" class="w-25 flex-shrink-0 mr-10"><?= tr('sequence'); ?> (1-100000)</label>
            <?php $sequenceError = (string) ($fieldErrors['sequence'] ?? ''); ?>
            <input id="badge_sequence" form="badgeEditForm" type="number" name="sequence" value="<?= (int) ($badge['sequence'] ?? 0); ?>" class="form-control flex-grow-1<?= $sequenceError !== '' ? ' is-invalid' : ''; ?>" <?= $sequenceError !== '' ? 'aria-invalid="true" aria-describedby="badge_sequence_error"' : ''; ?> />
        </div>
        <?php if ($sequenceError !== '') { ?>
            <div id="badge_sequence_error" class="form-field-error"><?= htmlspecialchars($sequenceError, ENT_QUOTES, 'UTF-8'); ?></div>
        <?php } ?>
    </div>

    <div class="mb-10">
        <div class="d-flex align-items-center">
            <label for="badge_long_name" class="w-25 flex-shrink-0 mr-10"><?= tr('long_name'); ?> (max 255)</label>
            <?php $longNameError = (string) ($fieldErrors['long_name'] ?? ''); ?>
            <input id="badge_long_name" form="badgeEditForm" type="text" name="long_name" maxlength="255" value="<?= htmlspecialchars($badge['long_name'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" class="form-control flex-grow-1<?= $longNameError !== '' ? ' is-invalid' : ''; ?>" />
        </div>
        <?php if ($longNameError !== '') { ?>
            <div id="badge_long_name_error" class="form-field-error"><?= htmlspecialchars($longNameError, ENT_QUOTES, 'UTF-8'); ?></div>
        <?php } ?>
    </div>

    <div class="mb-10">
        <div class="d-flex align-items-center">
            <label for="badge_active" class="w-25 flex-shrink-0 mr-10"><?= tr('active'); ?></label>
            <input id="badge_active" form="badgeEditForm" type="checkbox" name="active" <?= !empty($badge['active']) ? 'checked' : ''; ?> />
        </div>
    </div>

    <div class="mb-10">
        <div class="d-flex align-items-center">
            <label for="badge_visible_in_map" class="w-25 flex-shrink-0 mr-10"><?= tr('visible_in_map'); ?></label>
            <input id="badge_visible_in_map" form="badgeEditForm" type="checkbox" name="visible_in_map" <?= !empty($badge['visible_in_map']) ? 'checked' : ''; ?> />
        </div>
    </div>

    <div class="mb-10">
        <div class="d-flex align-items-center">
            <label for="badge_display_restricted" class="w-25 flex-shrink-0 mr-10"><?= tr('display_restricted'); ?></label>
            <input id="badge_display_restricted" form="badgeEditForm" type="checkbox" name="display_restricted" <?= !empty($badge['display_restricted']) ? 'checked' : ''; ?> />
        </div>
    </div>

    <div class="mb-10">
        <div class="d-flex align-items-center">
            <label for="badge_is_obtainable" class="w-25 flex-shrink-0 mr-10"><?= tr('is_obtainable'); ?></label>
            <input id="badge_is_obtainable" form="badgeEditForm" type="checkbox" name="is_obtainable" <?= !empty($badge['is_obtainable']) ? 'checked' : ''; ?> />
        </div>
    </div>

    <div class="mb-10">
        <div class="d-flex align-items-center">
            <label for="badge_show_positions_list" class="w-25 flex-shrink-0 mr-10"><?= tr('show_positions_list'); ?></label>
            <input id="badge_show_positions_list" form="badgeEditForm" type="checkbox" name="show_positions_list" <?= !empty($badge['show_positions_list']) ? 'checked' : ''; ?> />
        </div>
    </div>

    <div class="mb-10">
        <div class="d-flex align-items-center">
            <label for="badge_show_positions_map" class="w-25 flex-shrink-0 mr-10"><?= tr('show_positions_map'); ?></label>
            <input id="badge_show_positions_map" form="badgeEditForm" type="checkbox" name="show_positions_map" <?= !empty($badge['show_positions_map']) ? 'checked' : ''; ?> />
        </div>
    </div>

    <h3 class="mt-20"><?= tr('default_image'); ?></h3>
    <?php if (!empty($badge['picture'])) { ?>
        <img data-badge-image src="<?= htmlspecialchars($badge['picture'][0] === '/' ? $badge['picture'] : '/' . $badge['picture'], ENT_QUOTES, 'UTF-8'); ?>" alt="" />
    <?php } else { ?>
        <img data-badge-image src="" alt="" class="hidden" />
    <?php } ?>
    <?php if (isset($view->badgeImageUploadModelJson)) { ?>
    <div id="badge-image-upload-root"
         data-badge-image-upload="1"
         data-badge-id="<?= (int) ($badge['id'] ?? 0); ?>"
         data-upload-model="<?= htmlspecialchars((string) $view->badgeImageUploadModelJson, ENT_QUOTES, 'UTF-8'); ?>"
         data-ln-preview="<?= htmlspecialchars(tr('preview'), ENT_QUOTES, 'UTF-8'); ?>"
         data-ln-delete="<?= htmlspecialchars(tr('delete'), ENT_QUOTES, 'UTF-8'); ?>"
         data-ln-none="brak"></div>
    <button type="button" class="blue-button-small badge-image-upload-btn mt-10" data-badge-id="<?= (int) ($badge['id'] ?? 0); ?>"><?= tr('add_image'); ?></button>
    <?php } ?>

    <h3 class="mt-20"><?= tr('levels'); ?></h3>
    <table class="table table-striped full-width">
        <thead>
            <tr>
                <th><?= tr('level'); ?></th>
                <th><?= tr('name_label'); ?></th>
                <th><?= tr('threshold'); ?></th>
                <th><?= tr('image'); ?></th>
                <th><?= tr('options'); ?></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($levels as $lvl) { ?>
            <tr>
                <td><?= (int) ($lvl['level'] ?? 0); ?></td>
                <td>
                    <input type="text" form="badgeEditForm" name="level_name[<?= (int) ($lvl['level'] ?? 0); ?>]" maxlength="30" value="<?= htmlspecialchars($lvl['name'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" class="form-control" />
                </td>
                <td><?= (int) ($lvl['threshold'] ?? 0); ?></td>
                <td data-level-image="<?= (int) ($lvl['level'] ?? 0); ?>">
                    <?php if (!empty($lvl['picture'])) { ?>
                        <a href="<?= htmlspecialchars($lvl['picture'][0] === '/' ? $lvl['picture'] : '/' . $lvl['picture'], ENT_QUOTES, 'UTF-8'); ?>" target="_blank"><?= tr('preview'); ?></a>
                    <?php } else { ?>
                        <?= tr('none'); ?>
                    <?php } ?>
                </td>
                <td>
                    <button type="button" class="blue-button-small badge-level-upload-btn" data-badge-id="<?= (int) ($badge['id'] ?? 0); ?>" data-level="<?= (int) ($lvl['level'] ?? 0); ?>"><?= tr('add_image'); ?></button>
                    <?php if (!empty($lvl['picture'])) { ?>
                        <form method="post" action="<?= SimpleRouter::getLink('Admin.BadgesAdmin', 'deleteLevelImage', [(int) ($badge['id'] ?? 0), (int) ($lvl['level'] ?? 0)]); ?>" data-confirm="Confirm delete image from badge level?">
                            <button type="submit" class="blue-button-small" data-confirm="Confirm delete image from badge level?"><?= tr('delete_image'); ?></button>
                        </form>
                    <?php } ?>
                </td>
            </tr>
            <?php } ?>
        </tbody>
    </table>

    <div class="mt-10 d-flex align-items-center flex-wrap">
        <button type="submit" form="badgeEditForm" class="blue-button-small mr-10"><?= tr('save'); ?></button>
        <a class="orange-button-small mr-10" href="<?= SimpleRouter::getLink('Admin.BadgesAdmin'); ?>"><?= tr('back'); ?></a>
    </div>

    <?php if (isset($view->badgeLevelImageUploadModelJson)) { ?>
    <div id="badge-level-upload-root"
         data-badge-level-upload="1"
         data-badge-id="<?= (int) ($badge['id'] ?? 0); ?>"
         data-upload-model="<?= htmlspecialchars((string) $view->badgeLevelImageUploadModelJson, ENT_QUOTES, 'UTF-8'); ?>"
         data-ln-preview="<?= htmlspecialchars(tr('preview'), ENT_QUOTES, 'UTF-8'); ?>"
         data-ln-delete="<?= htmlspecialchars(tr('delete'), ENT_QUOTES, 'UTF-8'); ?>"
         data-ln-none="brak"></div>
    <?php } ?>
</div>
