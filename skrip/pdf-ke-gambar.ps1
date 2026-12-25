# Mengubah satu halaman sumber.pdf menjadi hal-N.png memakai pembaca PDF bawaan Windows.
param([Parameter(Mandatory)][string]$Folder, [Parameter(Mandatory)][int]$Halaman)
$ErrorActionPreference = 'Stop'
try {
    Add-Type -AssemblyName System.Runtime.WindowsRuntime
    [void][Windows.Data.Pdf.PdfDocument, Windows.Data.Pdf, ContentType = WindowsRuntime]
    [void][Windows.Storage.StorageFile, Windows.Storage, ContentType = WindowsRuntime]
    [void][Windows.Storage.Streams.InMemoryRandomAccessStream, Windows.Storage.Streams, ContentType = WindowsRuntime]
    $cara = [System.WindowsRuntimeSystemExtensions].GetMethods() | Where-Object { $_.Name -eq 'AsTask' -and $_.GetParameters().Count -eq 1 }
    $denganHasil = @($cara | Where-Object { $_.GetParameters()[0].ParameterType.Name -eq 'IAsyncOperation`1' })[0]
    $tanpaHasil = @($cara | Where-Object { $_.GetParameters()[0].ParameterType.Name -eq 'IAsyncAction' })[0]
    function Wait-Hasil($Operasi, [type]$Tipe) { $t = $denganHasil.MakeGenericMethod($Tipe).Invoke($null, @($Operasi)); $t.Wait(); $t.Result }

    $file = Wait-Hasil ([Windows.Storage.StorageFile]::GetFileFromPathAsync((Join-Path $Folder 'sumber.pdf'))) ([Windows.Storage.StorageFile])
    $pdf = Wait-Hasil ([Windows.Data.Pdf.PdfDocument]::LoadFromFileAsync($file)) ([Windows.Data.Pdf.PdfDocument])
    if ($Halaman -gt $pdf.PageCount) { exit 0 }
    $hal = $pdf.GetPage($Halaman - 1)
    $opsi = New-Object Windows.Data.Pdf.PdfPageRenderOptions
    # 300 dpi, dengan sisi terpanjang tidak lebih dari A4
    $skala = [Math]::Min(300 / 96, 3508 / [Math]::Max($hal.Size.Width, $hal.Size.Height))
    $opsi.DestinationWidth = [uint32][Math]::Round($hal.Size.Width * $skala)
    $opsi.DestinationHeight = [uint32][Math]::Round($hal.Size.Height * $skala)
    $aliran = New-Object Windows.Storage.Streams.InMemoryRandomAccessStream
    $tanpaHasil.Invoke($null, @($hal.RenderToStreamAsync($aliran, $opsi))).Wait()
    $baca = [System.IO.WindowsRuntimeStreamExtensions]::AsStreamForRead($aliran)
    $baca.Position = 0
    $tulis = [IO.File]::Create((Join-Path $Folder "hal-$Halaman.png"))
    try { $baca.CopyTo($tulis) } finally { $tulis.Dispose() }
    exit 0
} catch { exit 1 }
