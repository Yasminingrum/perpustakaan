<?php

namespace App\Providers;

use App\Repositories\Eloquent\EloquentAnggotaRepository;
use App\Repositories\Eloquent\EloquentJenisKoleksiRepository;
use App\Repositories\Eloquent\EloquentKoleksiRepository;
use App\Repositories\Eloquent\EloquentPeminjamanRepository;
use App\Repositories\Eloquent\EloquentPetugasRepository;
use App\Repositories\Interfaces\AnggotaRepositoryInterface;
use App\Repositories\Interfaces\JenisKoleksiRepositoryInterface;
use App\Repositories\Interfaces\KoleksiRepositoryInterface;
use App\Repositories\Interfaces\PeminjamanRepositoryInterface;
use App\Repositories\Interfaces\PetugasRepositoryInterface;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\ServiceProvider;

/**
 * Mendaftarkan pasangan interface dan implementasi repository ke service container.
 */
class AppServiceProvider extends ServiceProvider
{
    /**
     * Pasangan interface repository dan implementasi Eloquent-nya.
     *
     * @var array<class-string, class-string>
     */
    public array $bindings = [
        PeminjamanRepositoryInterface::class => EloquentPeminjamanRepository::class,
        KoleksiRepositoryInterface::class => EloquentKoleksiRepository::class,
        AnggotaRepositoryInterface::class => EloquentAnggotaRepository::class,
        JenisKoleksiRepositoryInterface::class => EloquentJenisKoleksiRepository::class,
        PetugasRepositoryInterface::class => EloquentPetugasRepository::class,
    ];

    /**
     * Mendaftarkan layanan aplikasi.
     */
    public function register(): void
    {
        // Binding repository didaftarkan lewat property $bindings di atas.
    }

    /**
     * Menyiapkan layanan aplikasi setelah semua provider terdaftar.
     */
    public function boot(): void
    {
        Date::use(CarbonImmutable::class); // now() dan today() menghasilkan tanggal yang tidak dapat diubah
    }
}
