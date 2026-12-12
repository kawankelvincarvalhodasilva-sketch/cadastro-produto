<?php

declare(strict_types=1);

namespace App\Config;

final class Config
{
    /**
     * @return array{host:string,port:int,dbname:string,user:string,pass:string,password:string}
     */
    public static function dbConfig(): array
    {
        $pass = (string)(getenv('DB_PASS') ?: 'app_secret');

        return [
            'host'     => (string)(getenv('DB_HOST') ?: 'db'),
            'port'     => (int)(getenv('DB_PORT') ?: 5432),
            'dbname'   => (string)(getenv('DB_NAME') ?: 'estoque_on'),
            'user'     => (string)(getenv('DB_USER') ?: 'app_user'),
            'pass'     => $pass,
            'password' => $pass,
        ];
    }

    /** @return string[] */
    public static function corsAllowedOrigins(): array
    {
        $raw = (string)(getenv('CORS_ORIGINS') ?: 'http://localhost:8080');
        return array_values(array_filter(array_map('trim', explode(',', $raw))));
    }
}