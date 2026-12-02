<?php

declare(strict_types=1);

namespace src\Utils\Flash;

/**
 * Simple session-based flash message helper.
 */
class FlashMessage
{
    private const SESSION_KEY = '_flash_messages';

    /**
     * Store a flash message of a given type.
     *
     * @param string       $type    Message type (success, error, warning, ...).
     * @param string|array $message Message text or list of messages.
     */
    public static function set(string $type, string|array $message): void
    {
        if (! isset($_SESSION)) {
            return;
        }
        if (! isset($_SESSION[self::SESSION_KEY]) || ! is_array($_SESSION[self::SESSION_KEY])) {
            $_SESSION[self::SESSION_KEY] = [];
        }
        if (is_string($message)) {
            $message = [$message];
        }
        $_SESSION[self::SESSION_KEY][$type] = $message;
    }

    /**
     * Read a flash message of a given type (read-and-clear).
     *
     * @param string $type Message type.
     * @return mixed
     */
    public static function get(string $type): mixed
    {
        if (! isset($_SESSION[self::SESSION_KEY]) || ! is_array($_SESSION[self::SESSION_KEY])) {
            return null;
        }
        $value = $_SESSION[self::SESSION_KEY][$type] ?? null;
        if (array_key_exists($type, $_SESSION[self::SESSION_KEY])) {
            unset($_SESSION[self::SESSION_KEY][$type]);
        }
        return $value;
    }

    /**
     * Check whether a flash message of a given type exists.
     *
     * @param string $type Message type.
     * @return bool
     */
    public static function has(string $type): bool
    {
        return self::get($type) !== null;
    }

    /**
     * Clear a flash message of a given type.
     *
     * @param string $type Message type.
     */
    public static function clear(string $type): void
    {
        if (isset($_SESSION[self::SESSION_KEY]) && is_array($_SESSION[self::SESSION_KEY])) {
            unset($_SESSION[self::SESSION_KEY][$type]);
        }
    }

    /**
     * Clear all flash messages.
     *
     * @return void
     */
    public static function clearAll(): void
    {
        if (isset($_SESSION[self::SESSION_KEY])) {
            unset($_SESSION[self::SESSION_KEY]);
        }
    }
}
