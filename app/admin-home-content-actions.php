<?php
// Included only after admin_required() and check_csrf().
$scope = scalar_value($_POST, 'home_scope');
$current = homepage_section($scope);
$values = ['eyebrow' => text_input('eyebrow', 100), 'title' => text_input('title', 160), 'text' => text_input('text', 1500), 'active' => isset($_POST['active']) ? '1' : '0'];
if ($scope !== 'intro') {
    $link = text_input('link', 500);
    if (!homepage_valid_link($link))
        throw new FormValidationException('Use an internal index.php destination.', ['link' => 'Use an internal destination, for example index.php?page=catalog.']);
    $values += ['image_alt' => text_input('image_alt', 180), 'button_text' => text_input('button_text', 80), 'link' => $link];
    $values['image'] = upload('image', $current['image'], true);
    $values['mobile_image'] = isset($_POST['clear_mobile']) ? '' : upload('mobile_image', $current['mobile_image']);
}
db()->beginTransaction();
try {
    foreach ($values as $field => $value)
        query('INSERT INTO settings(setting_key,setting_value) VALUES(?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)', ['home_' . $scope . '_' . $field, $value]);
    db()->commit();
} catch (Throwable $e) {
    if (db()->inTransaction())
        db()->rollBack();
    throw $e;
}
flash('Homepage section saved.');
go('admin', ['section' => 'content', 'home_scope' => $scope]);
