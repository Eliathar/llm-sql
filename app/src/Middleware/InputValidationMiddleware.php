<?php
declare(strict_types=1);

namespace App\Middleware;

final class InputValidationMiddleware
{
    public function handle(array $request, callable $next): mixed
    {
        // TODO: aqui se validaria: tamaño msg, encoding, campos esperados, etc.
        return $next($request);
    }
}
