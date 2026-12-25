<?php

namespace App\Http\Middleware;

use App\Services\Baca\PembacaanScan;
use App\Services\Backup;
use App\Services\PengindeksScan;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class PetugasAktif
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user() && ! $request->user()->aktif) {
            Auth::logout();
            $request->session()->invalidate();

            $request->session()->flash('info', 'Akun ini sudah dinonaktifkan. Hubungi Admin.');

            return new RedirectResponse(route('login'));
        }

        if ($request->user() && $request->isMethod('GET') && ! app()->runningUnitTests()) {
            Backup::picuHarian();
            PembacaanScan::bersihkanBerkala();
            PengindeksScan::picuBerkala();
        }

        return $next($request);
    }
}
