<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\GestionFacturas;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class FacturasTest extends PagosTestCase
{
    private User $accountant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->accountant = User::factory()->create();
        DB::table('user_roles')->insert(['user_id' => $this->accountant->id, 'role' => 'accountant']);
    }

    public function test_the_xml_fills_the_number_and_date_and_the_resident_downloads_both(): void
    {
        $charge = $this->cargo('2026-11');
        $this->getJson("/api/v1/cargos/{$charge->id}/factura")->assertNotFound()
            ->assertJsonPath('message', 'La factura aún no está disponible.');
        $this->assertSame([$charge->id], $this->service()->sinFactura($this->accountant, '2026-11')->pluck('id')->all());

        $this->service()->cargar($this->accountant, $charge, $this->pdf(), $this->xml(wrapped: true));

        $this->getJson("/api/v1/cargos/{$charge->id}/factura")->assertOk()
            ->assertJsonPath('data.numero', '001-002-000000371')
            ->assertJsonPath('data.fecha_emision', '2026-11-06')
            ->assertJsonPath('data.xml_url', fn (?string $url) => $url !== null);
        $this->getJson("/api/v1/villas/{$this->villa->id}/estado-cuenta")->assertJsonPath('data.cargos.0.factura.tiene_xml', true);
        $this->assertTrue($this->service()->sinFactura($this->accountant, '2026-11')->isEmpty());
        $this->assertSame([$charge->id], $this->service()->conFactura($this->accountant, '2026-11')->pluck('id')->all());
    }

    public function test_replacing_keeps_a_single_invoice_and_audits_the_previous_one(): void
    {
        $charge = $this->cargo('2026-11');
        $this->assertInvalid('numero', fn () => $this->service()->cargar($this->accountant, $charge, $this->pdf()));
        $this->service()->cargar($this->accountant, $charge, $this->pdf(), numero: '001-001-000000001', fecha: '2026-11-05');

        $this->service()->cargar($this->accountant, $charge, $this->pdf(), numero: '001-001-000000002', fecha: '2026-11-07');

        $this->assertDatabaseCount('facturas', 1);
        $entry = DB::table('bitacora')->where('accion', 'factura.reemplazada')->sole();
        $this->assertSame('001-001-000000001', json_decode($entry->valor_anterior, true)['numero']);
        $this->assertCount(2, Storage::disk('local')->allFiles('facturas'));
    }

    public function test_bad_files_are_refused_with_nothing_stored(): void
    {
        $charge = $this->cargo('2026-11');

        $this->assertInvalid('pdf', fn () => $this->service()->cargar(
            $this->accountant,
            $charge,
            UploadedFile::fake()->image('a.jpg'),
            numero: '1',
            fecha: '2026-11-05',
        ));
        foreach (['<factura/>', 'no es xml', '<!DOCTYPE factura [<!ENTITY a "b">]><factura/>'] as $content) {
            $this->assertInvalid('xml', fn () => $this->service()->cargar(
                $this->accountant,
                $charge,
                $this->pdf(),
                UploadedFile::fake()->createWithContent('f.xml', $content),
            ));
        }
        $utf16 = "\xFF\xFE".mb_convert_encoding('<!DOCTYPE factura [<!ENTITY a "123">]><factura/>', 'UTF-16LE', 'UTF-8');
        $impossible = str_replace('06/11/2026', '31/02/2026', $this->xml()->get());
        foreach ([$utf16, $impossible] as $content) {
            $this->assertInvalid('xml', fn () => $this->service()->cargar(
                $this->accountant,
                $charge,
                $this->pdf(),
                UploadedFile::fake()->createWithContent('f.xml', $content),
            ));
        }
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_foreign_invoices_are_hidden_and_only_the_accountant_uploads(): void
    {
        $foreign = $this->villaFor(User::factory()->create(), '2');
        $charge = $this->cargo('2026-11', ['villa_id' => $foreign->id]);
        $this->service()->cargar($this->accountant, $charge, $this->pdf(), $this->xml());

        $this->getJson("/api/v1/cargos/{$charge->id}/factura")->assertNotFound();
        foreach ([$this->admin, $this->resident] as $user) {
            try {
                $this->service()->cargar($user, $charge, $this->pdf(), $this->xml());
                $this->fail('Upload was allowed.');
            } catch (AuthorizationException) {
                $this->assertDatabaseCount('facturas', 1);
            }
        }
    }

    private function service(): GestionFacturas
    {
        return app(GestionFacturas::class);
    }

    private function pdf(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('factura.pdf', "%PDF-1.4\n%%EOF\n");
    }

    private function xml(bool $wrapped = false): UploadedFile
    {
        $invoice = '<factura><infoTributaria><estab>001</estab><ptoEmi>002</ptoEmi><secuencial>000000371</secuencial></infoTributaria>'
            .'<infoFactura><fechaEmision>06/11/2026</fechaEmision></infoFactura></factura>';
        $content = $wrapped ? "<autorizacion><comprobante><![CDATA[{$invoice}]]></comprobante></autorizacion>" : $invoice;

        return UploadedFile::fake()->createWithContent('factura.xml', '<?xml version="1.0" encoding="UTF-8"?>'.$content);
    }

    private function assertInvalid(string $field, \Closure $action): void
    {
        try {
            $action();
            $this->fail("Expected an error on {$field}.");
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey($field, $exception->errors());
        }
    }
}
