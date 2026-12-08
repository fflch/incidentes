<?php

namespace Tests\Feature;

use App\Models\Alert;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class ResolvedAlertsPageTest extends TestCase
{
    use RefreshDatabase;

    private function resolvido(string $externo, array $extra = []): Alert
    {
        return Alert::create(array_merge([
            'type' => 'laravel',
            'id_externo' => $externo,
            'service_name' => 'servico-' . $externo,
            'data_ocorrencia' => now()->subDays(2),
            'mensagem' => 'Erro ' . $externo,
            'status_resolucao' => 'resolvido',
            'resolvido_em' => now()->subDay(),
        ], $extra));
    }

    public function test_lista_so_principais_e_filtra_por_periodo_e_resolvedor(): void
    {
        Gate::define('admin', fn () => true);
        $eu = User::factory()->create(['name' => 'Fulano']);
        $outro = User::factory()->create(['name' => 'Beltrano']);

        $principal = $this->resolvido('a', ['resolvido_por_id' => $eu->id]);
        $this->resolvido('filho', ['parent_id' => $principal->id, 'service_name' => 'servico-filho-oculto']);
        $this->resolvido('b', ['resolvido_por_id' => $outro->id, 'resolvido_em' => now()->subDays(20)]);
        $this->resolvido('pend', ['status_resolucao' => 'pendente', 'resolvido_em' => null]);

        $this->actingAs($eu)->get(route('alerts.resolved'))
            ->assertOk()
            ->assertSee('servico-a')
            ->assertSee('servico-b')
            ->assertSee('2 ocorrências')
            ->assertDontSee('servico-filho-oculto')
            ->assertDontSee('servico-pend');

        $this->actingAs($eu)->get(route('alerts.resolved', ['periodo' => '7d']))
            ->assertOk()->assertSee('servico-a')->assertDontSee('servico-b');

        $this->actingAs($eu)->get(route('alerts.resolved', ['resolvido_por' => $outro->id]))
            ->assertOk()->assertSee('servico-b')->assertDontSee('servico-a');
    }
}
