<?php

use Illuminate\Support\Facades\Storage;

it('mengirim svg sebagai unduhan dan gambar lain apa adanya', function () {
    Storage::fake('public');
    Storage::disk('public')->put('a/x.SVG', '<svg xmlns="http://www.w3.org/2000/svg"/>');
    Storage::disk('public')->put('a/x.png', 'png');

    $this->get('/media/a/x.SVG')
        ->assertOk()
        ->assertHeader('Content-Disposition', 'attachment')
        ->assertHeader('X-Content-Type-Options', 'nosniff');

    $this->get('/media/a/x.png')->assertOk()->assertHeaderMissing('Content-Disposition');
});

it('tidak menyajikan berkas pengajuan lewat rute media publik', function (string $path) {
    Storage::fake('public');
    Storage::disk('public')->put('dinas/rakaca-submissions/a.pdf', 'rahasia');

    $this->get($path)->assertNotFound();
})->with(['/media/dinas/rakaca-submissions/a.pdf', '/media/dinas/%2572akaca-submissions/a.pdf']);
