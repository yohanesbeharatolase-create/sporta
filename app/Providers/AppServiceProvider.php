<?php

namespace App\Providers;

use App\Http\Middleware\PetugasAktif;
use App\Models\LogAktivitas;
use App\Models\User;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Console\Events\CommandStarting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::define('admin', fn (User $user) => $user->admin() && $user->aktif);
        Livewire::addPersistentMiddleware([PetugasAktif::class]);

        Event::listen(Login::class, fn (Login $e) => LogAktivitas::catat('akses', 'login', user: $e->user));
        Event::listen(Logout::class, fn (Logout $e) => $e->user && LogAktivitas::catat('akses', 'logout', request()->boolean('otomatis') ? 'Keluar otomatis karena tidak ada aktivitas' : null, $e->user));

        // Pengaman: perintah penghapus basis data ditolak bila sudah ada akun atau surat.
        Event::listen(CommandStarting::class, function (CommandStarting $e) {
            if (! in_array($e->command, ['migrate:fresh', 'migrate:refresh', 'migrate:reset', 'migrate:rollback', 'db:wipe'], true)) {
                return;
            }
            if (str_ends_with((string) DB::getDatabaseName(), "_test")) {
                return;
            }
            if (Schema::hasTable('users') && DB::table('users')->exists()) {
                fwrite(STDERR, "DITOLAK: basis data berisi data nyata. Perintah {$e->command} akan menghapusnya.\n");
                exit(1);
            }
        });
    }
}
