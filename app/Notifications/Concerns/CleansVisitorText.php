<?php

namespace App\Notifications\Concerns;

/**
 * For emails to admins that repeat what a visitor typed.
 */
trait CleansVisitorText
{
    /**
     * The text without the characters that would turn it into a link, image or HTML in the email.
     */
    protected static function plain(string $text): string
    {
        return str_replace(['[', ']', '<', '>'], '', $text);
    }
}
