<?php

declare(strict_types=1);

namespace AdeMS\Dapur\Dashboard\Handler;

use AdeMS\Dapur\Dashboard\Beranda\Beranda;
use Laminas\Diactoros\Response\HtmlResponse;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * GET ?nama=<kartu>&... mengembalikan HTML satu kartu beranda (tanpa layout), agar kartu bisa memuat ulang dirinya sendiri
 * (mis. memilih bulan lain di kartu itu) tanpa memuat ulang seluruh halaman. Query lainnya diteruskan ke kartu.
 */
final class BerandaKartuHandler implements RequestHandlerInterface
{
    public function __construct(private readonly Beranda $beranda)
    {
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $nama = $request->getQueryParams()['nama'] ?? null;
        $html = is_string($nama) ? $this->beranda->kartuHtml($request, $nama) : null;

        return $html === null
            ? new HtmlResponse('', 404, ['Cache-Control' => 'no-store'])
            : new HtmlResponse($html, 200, ['Cache-Control' => 'no-store']);
    }
}
