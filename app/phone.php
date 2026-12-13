<?php
function phone_national(string $value): string
{
    $value = preg_replace('/[\s()-]+/u', '', trim($value));
    if (str_starts_with($value, '0060'))
        $value = substr($value, 4);
    elseif (str_starts_with($value, '+60'))
        $value = substr($value, 3);
    elseif (str_starts_with($value, '60') && strlen($value) >= 10)
        $value = substr($value, 2);
    if (str_starts_with($value, '0'))
        $value = substr($value, 1);
    return $value;
}
function phone_input(string $name, string $value = '', bool $required = true, string $id = ''): void
{
    static $number = 0;
    $prefix = 'my-phone-prefix-' . (++$number);
    ?><span class="phone-control"><span class="phone-prefix" id="<?= e($prefix) ?>">+60</span><input type="tel"
            name="<?= e($name) ?>" <?= $id !== '' ? 'id="' . e($id) . '"' : '' ?> value="<?= e(phone_national($value)) ?>" inputmode="tel"
            autocomplete="tel-national" maxlength="30" pattern="(?:\+?60|0)?[1-9][0-9]{7,9}"
            aria-describedby="<?= e($prefix) ?>" placeholder="e.g. 123456789" data-my-phone
            <?= $required ? 'required' : '' ?>></span>
    <?php
}
