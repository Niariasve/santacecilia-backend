<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Copy of the personal data a resident can download (RF-AU-04).
 *
 * Only records created by or about the resident. Secrets, tokens and stored files are never included.
 */
class ExportarDatosPersonales
{
    public function para(User $user): array
    {
        return [
            'generated_at' => now()->toIso8601String(),
            'notice' => 'Esta copia no incluye archivos (fotos y comprobantes), contraseñas ni datos de otras personas.',
            'account' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'email_verified_at' => $this->date($user->email_verified_at),
                'phone' => $user->phone,
                'phone_verified_at' => $this->date($user->phone_verified_at),
                'cedula' => $user->cedula,
                'emergency_contact' => $user->emergency_contact_name === null ? null : [
                    'name' => $user->emergency_contact_name,
                    'phone' => $user->emergency_contact_phone,
                    'relationship' => $user->emergency_contact_relationship,
                ],
                'created_at' => $this->date($user->created_at),
            ],
            'legal_acceptances' => $this->rows(
                DB::table('user_legal_acceptances')->where('user_id', $user->id)->orderBy('accepted_at')->orderBy('id')
                    ->get(['terms_version', 'privacy_version', 'accepted_at']),
                ['accepted_at'],
            ),
            'villas' => $this->rows(
                DB::table('villa_ownerships')->join('villas', 'villas.id', '=', 'villa_ownerships.villa_id')
                    ->where('villa_ownerships.user_id', $user->id)->orderBy('villa_ownerships.id')
                    ->get(['villas.id', 'villas.stage', 'villas.block', 'villas.number', 'villa_ownerships.started_at', 'villa_ownerships.ended_at']),
                ['started_at', 'ended_at'],
            ),
            'claims' => $this->claims($user),
            'payments' => $this->payments($user),
            'publications' => [
                'reactions' => $this->rows(
                    DB::table('reacciones')->where('user_id', $user->id)->orderBy('publicacion_id')->get(['publicacion_id', 'tipo']),
                ),
                'acknowledgements' => $this->rows(
                    DB::table('enterados')->where('user_id', $user->id)->orderBy('publicacion_id')->get(['publicacion_id', 'confirmado_en']),
                    ['confirmado_en'],
                ),
                'comments' => $this->rows(
                    DB::table('comentarios')->where('user_id', $user->id)->where('de_administracion', false)->orderBy('id')
                        ->selectRaw('id, publicacion_id, texto, creado_en, (oculto_en is not null) as oculto')->get(),
                    ['creado_en'],
                ),
                'reports' => $this->rows(
                    DB::table('reportes_comentario')->where('user_id', $user->id)->orderBy('comentario_id')
                        ->get(['comentario_id', 'motivo', 'detalle', 'creado_en']),
                    ['creado_en'],
                ),
            ],
        ];
    }

    private function claims(User $user): array
    {
        $claims = DB::table('reclamos')->where('user_id', $user->id)->orderBy('id')->get([
            'id', 'villa_id', 'categoria_id', 'asunto', 'descripcion', 'en_area_comun', 'referencia', 'estado', 'prioridad',
            'respuesta', 'calificacion', 'comentario_calificacion', 'creado_en',
        ]);
        $ids = $claims->pluck('id');
        $messages = DB::table('mensajes_reclamo')->whereIn('reclamo_id', $ids)->orderBy('id')->get()->groupBy('reclamo_id');
        $events = DB::table('eventos_reclamo')->whereIn('reclamo_id', $ids)->orderBy('id')->get()->groupBy('reclamo_id');

        return $claims->map(fn (object $claim): array => [
            ...$this->row($claim, ['creado_en']),
            'en_area_comun' => (bool) $claim->en_area_comun,
            'messages' => $this->rows(
                ($messages[$claim->id] ?? collect())->map(fn (object $message): object => (object) [
                    'texto' => $message->texto,
                    'from_administration' => (bool) $message->de_administracion,
                    'creado_en' => $message->creado_en,
                ]),
                ['creado_en'],
            ),
            'timeline' => $this->rows(
                ($events[$claim->id] ?? collect())->map(fn (object $event): object => (object) [
                    'estado' => $event->estado, 'detalle' => $event->detalle, 'creado_en' => $event->creado_en,
                ]),
                ['creado_en'],
            ),
        ])->all();
    }

    private function payments(User $user): array
    {
        $payments = DB::table('pagos')->where('user_id', $user->id)->orderBy('id')
            ->get(['id', 'villa_id', 'tipo', 'estado', 'motivo', 'enviado_en', 'decidido_en']);
        $charges = DB::table('cargos_pago')->whereIn('pago_id', $payments->pluck('id'))->orderBy('cargo_id')->get()->groupBy('pago_id');

        return $payments->map(fn (object $payment): array => [
            ...$this->row($payment, ['enviado_en', 'decidido_en']),
            'cargo_ids' => ($charges[$payment->id] ?? collect())->pluck('cargo_id')->all(),
        ])->all();
    }

    /** @param iterable<object> $rows */
    private function rows(iterable $rows, array $dates = []): array
    {
        $result = [];
        foreach ($rows as $row) {
            $result[] = $this->row($row, $dates);
        }

        return $result;
    }

    private function row(object $row, array $dates): array
    {
        $values = (array) $row;
        foreach ($dates as $column) {
            $values[$column] = $this->date($values[$column] ?? null);
        }
        if (array_key_exists('oculto', $values)) {
            $values['oculto'] = (bool) $values['oculto'];
        }

        return $values;
    }

    private function date(mixed $value): ?string
    {
        return $value === null ? null : Carbon::parse($value)->toIso8601String();
    }
}
