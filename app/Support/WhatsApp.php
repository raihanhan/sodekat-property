<?php

namespace App\Support;

final class WhatsApp
{
    /**
     * Click-to-chat link with a pre-filled, URL-encoded message. Opening it only
     * prepares a message in the visitor's WhatsApp; nothing is sent or stored.
     */
    public static function chatUrl(string $number, string $message): string
    {
        return 'https://wa.me/'.rawurlencode($number).'?text='.rawurlencode($message);
    }

    public static function isValidNumber(?string $number): bool
    {
        return $number !== null && preg_match('/^62[0-9]{7,13}$/', $number) === 1;
    }
}
