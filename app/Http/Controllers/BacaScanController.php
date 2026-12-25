<?php

namespace App\Http\Controllers;

use App\Services\Baca\PembacaanScan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Hasil baca dan pratinjau hanya untuk petugas yang mengunggah scan-nya, termasuk bagi Admin lain. */
class BacaScanController extends Controller
{
    public function status(Request $request, string $id): JsonResponse
    {
        $this->pemilik($request, $id);

        return response()->json(PembacaanScan::status($id))->header('Cache-Control', 'private, no-store');
    }

    public function lewati(Request $request, string $id): Response
    {
        $this->pemilik($request, $id);
        PembacaanScan::lewati($id);

        return response()->noContent();
    }

    public function pratinjau(Request $request, string $id): BinaryFileResponse
    {
        $this->pemilik($request, $id);
        $f = PembacaanScan::sumber($id);
        abort_unless($f, 404);

        return response()->file($f, [
            'Content-Type' => ['pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'png' => 'image/png'][pathinfo($f, PATHINFO_EXTENSION)],
            'Content-Disposition' => 'inline; filename="pratinjau.'.pathinfo($f, PATHINFO_EXTENSION).'"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    private function pemilik(Request $request, string $id): void
    {
        abort_unless(PembacaanScan::milik($id, $request->user()), 404);
    }
}
