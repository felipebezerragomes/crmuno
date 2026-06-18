<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Permission;
use App\Core\Response;
use App\Core\Scope;
use App\Models\Arquiteto;
use App\Models\Atividade;
use App\Models\Cliente;
use App\Models\Escritorio;
use App\Models\Negociacao;
use App\Models\Reuniao;
use App\Models\TentativaReuniao;
use App\Models\Vendedor;

class DashboardController
{
    public function index(): void
    {
        Auth::requireLogin();

        $vendedorId = Scope::isVendedor() ? Scope::vendedorId() : null;
        $negociacoes = Scope::isEspecificador() ? null : Negociacao::stats($vendedorId);
        $atividades = Scope::isEspecificador() ? null : Atividade::stats($vendedorId);
        $reunioes = Scope::isEspecificador() ? null : Reuniao::stats($vendedorId);
        $tentativasRecentes = Scope::isEspecificador() ? null : TentativaReuniao::countLastSevenDays($vendedorId);

        Response::view('pages/dashboard', [
            'title' => 'Dashboard',
            'user' => Auth::user(),
            'permissions' => Permission::forCurrentUser(),
            'counts' => [
                'vendedores' => Scope::isAdmin() ? Vendedor::countActive() : null,
                'escritorios' => Escritorio::countActive($vendedorId),
                'arquitetos' => Arquiteto::countActive($vendedorId),
                'clientes' => Cliente::countActive($vendedorId),
                'negociacoes_abertas' => $negociacoes['abertas'] ?? null,
                'negociacoes_valor_aberto' => $negociacoes['valor_aberto'] ?? null,
                'negociacoes_ganhas' => $negociacoes['ganhas'] ?? null,
                'negociacoes_perdidas' => $negociacoes['perdidas'] ?? null,
                'atividades_pendentes' => $atividades['pendentes'] ?? null,
                'atividades_vencidas' => $atividades['vencidas'] ?? null,
                'reunioes_agendadas' => $reunioes['agendadas'] ?? null,
                'reunioes_realizadas' => $reunioes['realizadas'] ?? null,
                'tentativas_7_dias' => $tentativasRecentes,
            ],
            'diagnostics' => [
                'php_version' => PHP_VERSION,
                'pdo_mysql' => extension_loaded('pdo_mysql'),
                'database' => Database::check(),
                'session' => session_status() === PHP_SESSION_ACTIVE,
            ],
        ]);
    }
}
