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
use App\Models\CirculoLancamento;
use App\Models\CirculoResumo;
use App\Models\Escritorio;
use App\Models\Evento;
use App\Models\Importacao;
use App\Models\Negociacao;
use App\Models\Orcamento;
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
        $orcamentos = Scope::isEspecificador() ? null : Orcamento::stats($vendedorId);
        $eventos = Scope::isEspecificador() ? null : Evento::stats($vendedorId);
        $circulo = Scope::isEspecificador() ? null : CirculoResumo::stats($vendedorId);
        $importacoes = Scope::isEspecificador() ? null : Importacao::stats($vendedorId);
        $circuloTopArquitetos = Scope::isEspecificador() ? [] : CirculoResumo::ranking('arquiteto', $vendedorId, 1);
        $circuloTopEscritorios = Scope::isEspecificador() ? [] : CirculoResumo::ranking('escritorio', $vendedorId, 1);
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
                'orcamentos_rascunhos' => $orcamentos['rascunhos'] ?? null,
                'orcamentos_enviados' => $orcamentos['enviados'] ?? null,
                'orcamentos_aprovados' => $orcamentos['aprovados'] ?? null,
                'orcamentos_recusados' => $orcamentos['recusados'] ?? null,
                'orcamentos_valor_enviado' => $orcamentos['valor_enviado'] ?? null,
                'orcamentos_valor_aprovado_mes' => $orcamentos['valor_aprovado_mes'] ?? null,
                'eventos_agendados' => $eventos['agendados'] ?? null,
                'eventos_realizados' => $eventos['realizados'] ?? null,
                'eventos_cancelados' => $eventos['cancelados'] ?? null,
                'eventos_convites_pendentes' => $eventos['convites_pendentes'] ?? null,
                'eventos_convites_confirmados' => $eventos['convites_confirmados'] ?? null,
                'eventos_presencas_confirmadas' => $eventos['presencas_confirmadas'] ?? null,
                'eventos_custo_previsto_abertos' => $eventos['custo_previsto_abertos'] ?? null,
                'eventos_custo_realizado_realizados' => $eventos['custo_realizado_realizados'] ?? null,
                'circulo_participantes' => $circulo['participantes'] ?? null,
                'circulo_pontos_validos' => $circulo['pontos_validos'] ?? null,
                'circulo_lancamentos_mes' => Scope::isEspecificador() ? null : CirculoLancamento::launchesThisMonth($vendedorId),
                'circulo_top_arquiteto' => $circuloTopArquitetos[0]['entidade_nome'] ?? null,
                'circulo_top_escritorio' => $circuloTopEscritorios[0]['entidade_nome'] ?? null,
                'importacoes_mes' => $importacoes['importacoes_mes'] ?? null,
                'importacoes_com_erro' => $importacoes['importacoes_com_erro'] ?? null,
                'importacoes_linhas_mes' => $importacoes['linhas_importadas_mes'] ?? null,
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
