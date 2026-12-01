<?php

declare(strict_types=1);

namespace AdeMS\Dapur\Dashboard\Handler;

use AdeMS\Dapur\Dashboard\Beranda\Beranda;
use AdeMS\Dapur\User\Sesi;
use AdeMS\Dapur\User\TokenCsrf;
use AdeMS\Dapur\User\User;
use Laminas\Diactoros\Response\JsonResponse;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Throwable;

/**
 * POST susunan=<"a,-b,c"> menyimpan susunan beranda akun ini; POST bawaan=1 mengembalikan susunan bawaan. JSON.
 */
final class BerandaAturHandler implements RequestHandlerInterface
{
    public function __construct(private readonly Beranda $beranda)
    {
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $user = $request->getAttribute(User::class);
        $sesi = $request->getAttribute(Sesi::class);
        assert($user instanceof User && $sesi instanceof Sesi);

        $isi = (array) $request->getParsedBody();
        if (! (new TokenCsrf($sesi))->sah($isi[TokenCsrf::FIELD] ?? null)) {
            return new JsonResponse(['galat' => 'Halaman sudah kedaluwarsa. Muat ulang halaman.'], 400);
        }
        if (! $this->beranda->bisaDiatur()) {
            return new JsonResponse(['galat' => 'Susunan beranda belum bisa disimpan. Jalankan php dapur pasang.'], 503);
        }

        try {
            if (($isi['bawaan'] ?? '') === '1') {
                $this->beranda->simpan($user->id, null);
            } else {
                $susunan = is_string($isi['susunan'] ?? null) ? $isi['susunan'] : '';
                $this->beranda->simpan($user->id, array_values(array_filter(array_map('trim', explode(',', $susunan)))));
            }
        } catch (Throwable $e) {
            error_log('dapur-dashboard: susunan beranda gagal disimpan: ' . $e->getMessage());

            return new JsonResponse(['galat' => 'Susunan beranda gagal disimpan.'], 500);
        }

        return new JsonResponse(['ok' => true]);
    }
}
