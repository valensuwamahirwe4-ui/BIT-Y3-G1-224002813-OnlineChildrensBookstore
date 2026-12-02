<?php
namespace App\Support;

class Logger
{
    /** Private log: details for developers, never shown to the public. */
    public static function error(\Throwable $e, string $route = ''): void
    {
        $line = sprintf(
            "[%s] route=%s %s: %s in %s:%d\n%s\n",
            date('c'), $route, get_class($e), $e->getMessage(), $e->getFile(), $e->getLine(), $e->getTraceAsString()
        );
        @file_put_contents(Config::get('app', 'log_file'), $line, FILE_APPEND | LOCK_EX);
    }
}
