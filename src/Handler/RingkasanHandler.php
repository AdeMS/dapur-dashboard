<?php

declare(strict_types=1);

namespace AdeMS\Dapur\Dashboard\Handler;

use AdeMS\Dapur\Dashboard\Beranda\Beranda;
use AdeMS\Dapur\Dashboard\Tampilan;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Halaman Ringkasan dashboard: judul dan kartu-kartu beranda (Beranda). Peringatan "Database perlu diperbarui" untuk
 * admin super kini berupa pemberitahuan di atas kartu (Beranda\PemberitahuanDatabase).
 */
final class RingkasanHandler implements RequestHandlerInterface
{
    public function __construct(
        private readonly Tampilan $tampilan,
        private readonly Beranda $beranda,
    ) {
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        return $this->tampilan->halaman('dashboard::ringkasan', $request, [
            'beranda' => $this->beranda->render($request),
        ]);
    }
}
