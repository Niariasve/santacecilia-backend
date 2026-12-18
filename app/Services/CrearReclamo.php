<?php

namespace App\Services;

use App\Models\CategoriaReclamo;
use App\Models\Reclamo;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class CrearReclamo
{
    public function __construct(private readonly Bitacora $bitacora, private readonly Notificaciones $notificaciones)
    {
    }

    /**
     * The caller has already checked that the villa belongs to the resident.
     *
     * @param array<int, UploadedFile> $fotos
     */
    public function __invoke(User $residente, array $datos, CategoriaReclamo $categoria, array $fotos): Reclamo
    {
        $rutas = [];

        try {
            foreach ($fotos as $foto) {
                $ruta = $foto->store('reclamos', Reclamo::DISK);
                abort_if($ruta === false, 503, 'No pudimos guardar las fotos. Inténtalo de nuevo.');
                $rutas[] = $ruta;
            }

            return DB::transaction(function () use ($residente, $datos, $categoria, $rutas): Reclamo {
                $reclamo = Reclamo::query()->create([
                    ...$datos,
                    'user_id' => $residente->id,
                    'categoria_id' => $categoria->id,
                    'estado' => Reclamo::NUEVO,
                    'plazo_horas' => $categoria->plazo_horas,
                    'vence_en' => now()->addHours($categoria->plazo_horas),
                    'creado_en' => now(),
                ]);
                foreach ($rutas as $orden => $ruta) {
                    $reclamo->fotos()->create(['ruta' => $ruta, 'orden' => $orden]);
                }
                $reclamo->registrarEvento($residente->id);
                $this->bitacora->registrar($residente->id, 'reclamo.creado', 'reclamo', $reclamo->id, nuevo: [
                    'estado' => $reclamo->estado, 'categoria_id' => $categoria->id, 'villa_id' => $reclamo->villa_id,
                ]);
                $this->notificaciones->avisarAdministracion("Nuevo reclamo #{$reclamo->id}", $reclamo->asunto, $reclamo);

                return $reclamo;
            });
        } catch (\Throwable $exception) {
            // Keep no orphan file when the claim could not be saved.
            Storage::disk(Reclamo::DISK)->delete($rutas);

            throw $exception;
        }
    }
}
