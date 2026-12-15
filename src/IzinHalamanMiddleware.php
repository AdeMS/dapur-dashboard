<?php

declare(strict_types=1);

namespace AdeMS\Dapur\Dashboard;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Menjaga halaman modul yang memakai syarat 'izin': user tanpa izin itu mendapat 403 di dalam kerangka dashboard,
 * sehingga menu yang tersembunyi dan alamat yang diketik langsung selalu sepakat. Dipasang sesudah WajibMasuk.
 */
final class IzinHalamanMiddleware implements MiddlewareInterface
{
    /** @param list<string> $izin cukup memiliki salah satunya */
    public function __construct(
        private readonly array $izin,
        private readonly Tampilan $tampilan,
        private readonly ?PenjagaIzin $penjaga,
    ) {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if (self::boleh($this->penjaga, $request, $this->izin)) {
            return $handler->handle($request);
        }

        return $this->tampilan->halaman('dashboard::terlarang', $request, ['karenaIzin' => true], 403);
    }

    /**
     * Syarat izin halaman dan menu: cukup salah satu. Tanpa penjaga, yang membutuhkan izin tertutup.
     *
     * @param list<string>|null $izin null = tanpa syarat
     */
    public static function boleh(?PenjagaIzin $penjaga, ServerRequestInterface $request, ?array $izin): bool
    {
        foreach ($izin ?? [] as $i) {
            if ($penjaga?->boleh($request, $i) === true) {
                return true;
            }
        }

        return $izin === null;
    }
}
