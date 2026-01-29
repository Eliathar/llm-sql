<?php
namespace App\Services;

use App\Services\LogService;

/*
use App\Service\Logger;

Logger::info("Estoy en un sitio raro", ["session" => $sessionId]);

*/

final class Logger
{
    private static ?LogService $instance = null;

    public static function get(): LogService
    {
        if (!self::$instance) {
            self::$instance = new LogService();
        }
        return self::$instance;
    }

    // opcional: atajo para no escribir get()->info()
    public static function info(string $msg, array $ctx = []): void
    {
        self::get()->info($msg, $ctx);
    }

    public static function error(string $msg, array $ctx = []): void
    {
        self::get()->error($msg, $ctx);
    }
}
