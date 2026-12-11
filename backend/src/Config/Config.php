<?php

declare(strict_types=1);

namespace App\Config;

final class Config
{
    /** @return array{host:string,port:string,dbname:string,user:string,pass:string} */
    public static function dbConfig(): array
    {
        return [
            'host'   => getenv('DB_HOST') ?: 'db',
            'port'   => getenv('DB_PORT') ?: '5432',
            'dbname' => getenv('DB_NAME') ?: 'produtos_db',
            'user'   => getenv('DB_USER') ?: 'app_user',
            'pass'   => getenv('DB_PASS') ?: 'app_password',
        ];
    }

    /** @return string[] */
    public static function corsAllowedOrigins(): array
    {
        $raw = getenv('CORS_ALLOWED_ORIGINS') ?: 'http://localhost:8080,http://127.0.0.1:8080';
        return array_values(array_filter(array_map('trim', explode(',', $raw))));
    }
}