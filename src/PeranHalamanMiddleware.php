<?php

declare(strict_types=1);

namespace AdeMS\Dapur\Dashboard;

use AdeMS\Dapur\User\Middleware\WajibMasukMiddleware;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Menjaga halaman modul yang memakai syarat 'peran': user lain mendapat 403 di dalam kerangka dashboard. Menu yang
 * tersembunyi saja tidak cukup, karena alamat halaman tetap bisa diketik langsung. Dipasang sesudah WajibMasuk.
 */
final class PeranHalamanMiddleware implements MiddlewareInterface
{
    public function __construct(
        private readonly string $peran,
        private readonly Tampilan $tampilan,
    ) {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if (Pengaturan::boleh($this->peran, $request->getAttribute(WajibMasukMiddleware::ATRIBUT_PERAN))) {
            return $handler->handle($request);
        }

        return $this->tampilan->halaman('dashboard::terlarang', $request, [], 403);
    }
}
