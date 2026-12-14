<?php
require_once APP_PATH . '/views/partials/icons.php';

if (!function_exists('reveal_contact')) {

    function reveal_contact(?string $phone, string $empty = '-'): string
    {
        $phone = trim((string) $phone);
        if ($phone === '') {
            return e($empty);
        }

        $tel = preg_replace('/[^0-9+]/', '', $phone);

        return '<span class="reveal-contact">'
             . '<button class="btn btn--outline reveal-contact__btn" type="button" data-reveal-contact>'
             . icon('phone') . 'Reveal Contact' . '</button>'
             . '<a class="reveal-contact__value" href="tel:' . e($tel) . '" hidden>' . e($phone) . '</a>'
             . '</span>';
    }
}
