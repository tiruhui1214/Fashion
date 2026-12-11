<?php
function new_in_selection_available(): bool {
    static $available;
    if ($available === null) {
        $available = one("SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='products' AND COLUMN_NAME='new_in_at'") !== null;
    }
    return $available;
}
