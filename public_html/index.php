<?php

declare(strict_types=1);

use App\Controllers\AuthController;
use App\Controllers\ArquitetoController;
use App\Controllers\AtividadeController;
use App\Controllers\ClienteController;
use App\Controllers\CirculoCategoriaController;
use App\Controllers\CirculoController;
use App\Controllers\CirculoLancamentoController;
use App\Controllers\CirculoRegraController;
use App\Controllers\DashboardController;
use App\Controllers\EscritorioController;
use App\Controllers\EventoController;
use App\Controllers\EventoConviteController;
use App\Controllers\EventoOrcamentoController;
use App\Controllers\FunilController;
use App\Controllers\FunilEtapaController;
use App\Controllers\HistoricoComercialController;
use App\Controllers\ImportacaoController;
use App\Controllers\NegociacaoController;
use App\Controllers\OrcamentoController;
use App\Controllers\OrcamentoItemController;
use App\Controllers\PerfilController;
use App\Controllers\ProdutoController;
use App\Controllers\RelatorioController;
use App\Controllers\ReuniaoController;
use App\Controllers\TentativaReuniaoController;
use App\Controllers\UsuarioController;
use App\Controllers\VendedorController;
use App\Core\Auth;
use App\Core\Response;
use App\Core\Router;

define('BASE_PATH', dirname(__DIR__));

spl_autoload_register(function (string $class): void {
    $prefix = 'App\\';

    if (strncmp($prefix, $class, strlen($prefix)) !== 0) {
        return;
    }

    $relativeClass = substr($class, strlen($prefix));
    $file = BASE_PATH . '/app/' . str_replace('\\', '/', $relativeClass) . '.php';

    if (is_file($file)) {
        require $file;
    }
});

$appConfig = require BASE_PATH . '/config/app.php';
date_default_timezone_set($appConfig['timezone']);

$secureCookie = $appConfig['env'] === 'production';

session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'domain' => '',
    'secure' => $secureCookie,
    'httponly' => true,
    'samesite' => 'Lax',
]);

ini_set('session.use_strict_mode', '1');
session_start();

if ($appConfig['debug']) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    error_reporting(E_ALL & ~E_DEPRECATED & ~E_STRICT);
}

$router = new Router();

$router->get('/', function (): void {
    Response::redirect(Auth::check() ? '/dashboard' : '/login');
});

$router->get('/login', [AuthController::class, 'showLogin']);
$router->post('/login', [AuthController::class, 'login']);
$router->post('/logout', [AuthController::class, 'logout']);
$router->get('/dashboard', [DashboardController::class, 'index']);
$router->get('/relatorios', [RelatorioController::class, 'index']);

$router->get('/funil', [FunilController::class, 'index']);
$router->get('/funil/etapas', [FunilEtapaController::class, 'index']);
$router->get('/funil/etapas/nova', [FunilEtapaController::class, 'create']);
$router->post('/funil/etapas', [FunilEtapaController::class, 'store']);
$router->get('/funil/etapas/{id}/editar', [FunilEtapaController::class, 'edit']);
$router->post('/funil/etapas/{id}', [FunilEtapaController::class, 'update']);
$router->post('/funil/etapas/{id}/desativar', [FunilEtapaController::class, 'deactivate']);
$router->post('/funil/etapas/{id}/ativar', [FunilEtapaController::class, 'activate']);

$router->get('/negociacoes', [NegociacaoController::class, 'index']);
$router->get('/negociacoes/nova', [NegociacaoController::class, 'create']);
$router->post('/negociacoes', [NegociacaoController::class, 'store']);
$router->get('/negociacoes/{id}', [NegociacaoController::class, 'show']);
$router->get('/negociacoes/{id}/editar', [NegociacaoController::class, 'edit']);
$router->post('/negociacoes/{id}', [NegociacaoController::class, 'update']);
$router->post('/negociacoes/{id}/etapa', [NegociacaoController::class, 'changeStage']);
$router->post('/negociacoes/{id}/ganhar', [NegociacaoController::class, 'win']);
$router->post('/negociacoes/{id}/perder', [NegociacaoController::class, 'lose']);
$router->post('/negociacoes/{id}/reabrir', [NegociacaoController::class, 'reopen']);
$router->post('/negociacoes/{id}/desativar', [NegociacaoController::class, 'deactivate']);
$router->post('/negociacoes/{id}/ativar', [NegociacaoController::class, 'activate']);
$router->get('/negociacoes/{id}/atividades/nova', [AtividadeController::class, 'createFromNegociacao']);
$router->post('/negociacoes/{id}/atividades', [AtividadeController::class, 'storeFromNegociacao']);
$router->get('/negociacoes/{id}/tentativas-reuniao/nova', [TentativaReuniaoController::class, 'createFromNegociacao']);
$router->post('/negociacoes/{id}/tentativas-reuniao', [TentativaReuniaoController::class, 'storeFromNegociacao']);
$router->get('/negociacoes/{id}/reunioes/nova', [ReuniaoController::class, 'createFromNegociacao']);
$router->post('/negociacoes/{id}/reunioes', [ReuniaoController::class, 'storeFromNegociacao']);
$router->get('/negociacoes/{id}/orcamentos/novo', [OrcamentoController::class, 'createFromNegociacao']);
$router->post('/negociacoes/{id}/orcamentos', [OrcamentoController::class, 'storeFromNegociacao']);

$router->get('/atividades', [AtividadeController::class, 'index']);
$router->get('/atividades/nova', [AtividadeController::class, 'create']);
$router->post('/atividades', [AtividadeController::class, 'store']);
$router->get('/atividades/{id}/editar', [AtividadeController::class, 'edit']);
$router->post('/atividades/{id}', [AtividadeController::class, 'update']);
$router->post('/atividades/{id}/realizar', [AtividadeController::class, 'complete']);
$router->post('/atividades/{id}/cancelar', [AtividadeController::class, 'cancel']);
$router->post('/atividades/{id}/desativar', [AtividadeController::class, 'deactivate']);
$router->post('/atividades/{id}/ativar', [AtividadeController::class, 'activate']);

$router->get('/tentativas-reuniao', [TentativaReuniaoController::class, 'index']);
$router->get('/tentativas-reuniao/nova', [TentativaReuniaoController::class, 'create']);
$router->post('/tentativas-reuniao', [TentativaReuniaoController::class, 'store']);
$router->get('/tentativas-reuniao/{id}/editar', [TentativaReuniaoController::class, 'edit']);
$router->post('/tentativas-reuniao/{id}', [TentativaReuniaoController::class, 'update']);
$router->post('/tentativas-reuniao/{id}/desativar', [TentativaReuniaoController::class, 'deactivate']);
$router->post('/tentativas-reuniao/{id}/ativar', [TentativaReuniaoController::class, 'activate']);

$router->get('/reunioes', [ReuniaoController::class, 'index']);
$router->get('/reunioes/nova', [ReuniaoController::class, 'create']);
$router->post('/reunioes', [ReuniaoController::class, 'store']);
$router->get('/reunioes/{id}', [ReuniaoController::class, 'show']);
$router->get('/reunioes/{id}/editar', [ReuniaoController::class, 'edit']);
$router->post('/reunioes/{id}', [ReuniaoController::class, 'update']);
$router->post('/reunioes/{id}/realizar', [ReuniaoController::class, 'complete']);
$router->post('/reunioes/{id}/cancelar', [ReuniaoController::class, 'cancel']);
$router->post('/reunioes/{id}/desativar', [ReuniaoController::class, 'deactivate']);
$router->post('/reunioes/{id}/ativar', [ReuniaoController::class, 'activate']);

$router->get('/historico-comercial', [HistoricoComercialController::class, 'index']);

$router->get('/produtos', [ProdutoController::class, 'index']);
$router->get('/produtos/novo', [ProdutoController::class, 'create']);
$router->post('/produtos', [ProdutoController::class, 'store']);
$router->get('/produtos/{id}/editar', [ProdutoController::class, 'edit']);
$router->post('/produtos/{id}', [ProdutoController::class, 'update']);
$router->post('/produtos/{id}/desativar', [ProdutoController::class, 'deactivate']);
$router->post('/produtos/{id}/ativar', [ProdutoController::class, 'activate']);

$router->get('/orcamentos', [OrcamentoController::class, 'index']);
$router->get('/orcamentos/novo', [OrcamentoController::class, 'create']);
$router->post('/orcamentos', [OrcamentoController::class, 'store']);
$router->get('/orcamentos/{id}', [OrcamentoController::class, 'show']);
$router->get('/orcamentos/{id}/editar', [OrcamentoController::class, 'edit']);
$router->post('/orcamentos/{id}', [OrcamentoController::class, 'update']);
$router->post('/orcamentos/{id}/enviar', [OrcamentoController::class, 'send']);
$router->post('/orcamentos/{id}/aprovar', [OrcamentoController::class, 'approve']);
$router->post('/orcamentos/{id}/recusar', [OrcamentoController::class, 'refuse']);
$router->post('/orcamentos/{id}/cancelar', [OrcamentoController::class, 'cancel']);
$router->post('/orcamentos/{id}/duplicar', [OrcamentoController::class, 'duplicate']);
$router->post('/orcamentos/{id}/itens', [OrcamentoItemController::class, 'store']);
$router->get('/orcamentos/{id}/itens/{itemId}/editar', [OrcamentoItemController::class, 'edit']);
$router->post('/orcamentos/{id}/itens/{itemId}', [OrcamentoItemController::class, 'update']);
$router->post('/orcamentos/{id}/itens/{itemId}/remover', [OrcamentoItemController::class, 'remove']);

$router->get('/eventos', [EventoController::class, 'index']);
$router->get('/eventos/novo', [EventoController::class, 'create']);
$router->post('/eventos', [EventoController::class, 'store']);
$router->get('/eventos/{id}', [EventoController::class, 'show']);
$router->get('/eventos/{id}/editar', [EventoController::class, 'edit']);
$router->post('/eventos/{id}', [EventoController::class, 'update']);
$router->post('/eventos/{id}/cancelar', [EventoController::class, 'cancel']);
$router->post('/eventos/{id}/realizar', [EventoController::class, 'complete']);
$router->post('/eventos/{id}/desativar', [EventoController::class, 'deactivate']);
$router->post('/eventos/{id}/ativar', [EventoController::class, 'activate']);

$router->get('/eventos/{id}/convites', [EventoConviteController::class, 'index']);
$router->get('/eventos/{id}/convites/novo', [EventoConviteController::class, 'create']);
$router->post('/eventos/{id}/convites', [EventoConviteController::class, 'store']);
$router->get('/eventos/{id}/convites/{conviteId}/editar', [EventoConviteController::class, 'edit']);
$router->post('/eventos/{id}/convites/{conviteId}', [EventoConviteController::class, 'update']);
$router->post('/eventos/{id}/convites/{conviteId}/confirmar', [EventoConviteController::class, 'confirm']);
$router->post('/eventos/{id}/convites/{conviteId}/recusar', [EventoConviteController::class, 'refuse']);
$router->post('/eventos/{id}/convites/{conviteId}/presente', [EventoConviteController::class, 'present']);
$router->post('/eventos/{id}/convites/{conviteId}/ausente', [EventoConviteController::class, 'absent']);
$router->post('/eventos/{id}/convites/{conviteId}/desativar', [EventoConviteController::class, 'deactivate']);
$router->post('/eventos/{id}/convites/{conviteId}/ativar', [EventoConviteController::class, 'activate']);

$router->get('/eventos/{id}/orcamento', [EventoOrcamentoController::class, 'index']);
$router->get('/eventos/{id}/orcamento/novo', [EventoOrcamentoController::class, 'create']);
$router->post('/eventos/{id}/orcamento', [EventoOrcamentoController::class, 'store']);
$router->get('/eventos/{id}/orcamento/{orcamentoId}/editar', [EventoOrcamentoController::class, 'edit']);
$router->post('/eventos/{id}/orcamento/{orcamentoId}', [EventoOrcamentoController::class, 'update']);
$router->post('/eventos/{id}/orcamento/{orcamentoId}/cancelar', [EventoOrcamentoController::class, 'cancel']);
$router->post('/eventos/{id}/orcamento/{orcamentoId}/desativar', [EventoOrcamentoController::class, 'deactivate']);
$router->post('/eventos/{id}/orcamento/{orcamentoId}/ativar', [EventoOrcamentoController::class, 'activate']);

$router->get('/circulo', [CirculoController::class, 'index']);
$router->get('/circulo/ranking', [CirculoController::class, 'ranking']);
$router->get('/circulo/ranking/arquitetos', [CirculoController::class, 'rankingArchitects']);
$router->get('/circulo/ranking/escritorios', [CirculoController::class, 'rankingOffices']);
$router->get('/circulo/arquitetos/{id}', [CirculoController::class, 'architect']);
$router->get('/circulo/escritorios/{id}', [CirculoController::class, 'office']);
$router->get('/circulo/lancamentos', [CirculoLancamentoController::class, 'index']);
$router->get('/circulo/lancamentos/novo', [CirculoLancamentoController::class, 'create']);
$router->post('/circulo/lancamentos', [CirculoLancamentoController::class, 'store']);
$router->post('/circulo/lancamentos/{id}/estornar', [CirculoLancamentoController::class, 'reverse']);
$router->get('/circulo/regras', [CirculoRegraController::class, 'index']);
$router->get('/circulo/regras/nova', [CirculoRegraController::class, 'create']);
$router->post('/circulo/regras', [CirculoRegraController::class, 'store']);
$router->get('/circulo/regras/{id}/editar', [CirculoRegraController::class, 'edit']);
$router->post('/circulo/regras/{id}', [CirculoRegraController::class, 'update']);
$router->post('/circulo/regras/{id}/desativar', [CirculoRegraController::class, 'deactivate']);
$router->post('/circulo/regras/{id}/ativar', [CirculoRegraController::class, 'activate']);
$router->get('/circulo/categorias', [CirculoCategoriaController::class, 'index']);
$router->get('/circulo/categorias/nova', [CirculoCategoriaController::class, 'create']);
$router->post('/circulo/categorias', [CirculoCategoriaController::class, 'store']);
$router->get('/circulo/categorias/{id}/editar', [CirculoCategoriaController::class, 'edit']);
$router->post('/circulo/categorias/{id}', [CirculoCategoriaController::class, 'update']);
$router->post('/circulo/categorias/{id}/desativar', [CirculoCategoriaController::class, 'deactivate']);
$router->post('/circulo/categorias/{id}/ativar', [CirculoCategoriaController::class, 'activate']);
$router->post('/circulo/recalcular', [CirculoController::class, 'recalculateAll']);
$router->post('/circulo/arquitetos/{id}/recalcular', [CirculoController::class, 'recalculateArchitect']);
$router->post('/circulo/escritorios/{id}/recalcular', [CirculoController::class, 'recalculateOffice']);

$router->get('/importacoes', [ImportacaoController::class, 'index']);
$router->get('/importacoes/nova', [ImportacaoController::class, 'create']);
$router->post('/importacoes/preview', [ImportacaoController::class, 'preview']);
$router->get('/importacoes/templates/{tipo}', [ImportacaoController::class, 'template']);
$router->get('/importacoes/{id}', [ImportacaoController::class, 'show']);
$router->post('/importacoes/{id}/confirmar', [ImportacaoController::class, 'confirm']);
$router->post('/importacoes/{id}/cancelar', [ImportacaoController::class, 'cancel']);

$router->get('/usuarios', [UsuarioController::class, 'index']);
$router->get('/usuarios/novo', [UsuarioController::class, 'create']);
$router->post('/usuarios', [UsuarioController::class, 'store']);
$router->get('/usuarios/{id}/editar', [UsuarioController::class, 'edit']);
$router->post('/usuarios/{id}', [UsuarioController::class, 'update']);
$router->post('/usuarios/{id}/desativar', [UsuarioController::class, 'deactivate']);
$router->post('/usuarios/{id}/ativar', [UsuarioController::class, 'activate']);
$router->get('/usuarios/{id}/senha', [UsuarioController::class, 'password']);
$router->post('/usuarios/{id}/senha', [UsuarioController::class, 'updatePassword']);

$router->get('/vendedores', [VendedorController::class, 'index']);
$router->get('/vendedores/novo', [VendedorController::class, 'create']);
$router->post('/vendedores', [VendedorController::class, 'store']);
$router->get('/vendedores/{id}/editar', [VendedorController::class, 'edit']);
$router->post('/vendedores/{id}', [VendedorController::class, 'update']);
$router->post('/vendedores/{id}/desativar', [VendedorController::class, 'deactivate']);
$router->post('/vendedores/{id}/ativar', [VendedorController::class, 'activate']);

$router->get('/escritorios', [EscritorioController::class, 'index']);
$router->get('/escritorios/novo', [EscritorioController::class, 'create']);
$router->post('/escritorios', [EscritorioController::class, 'store']);
$router->get('/escritorios/{id}/editar', [EscritorioController::class, 'edit']);
$router->post('/escritorios/{id}', [EscritorioController::class, 'update']);
$router->post('/escritorios/{id}/desativar', [EscritorioController::class, 'deactivate']);
$router->post('/escritorios/{id}/ativar', [EscritorioController::class, 'activate']);

$router->get('/arquitetos', [ArquitetoController::class, 'index']);
$router->get('/arquitetos/novo', [ArquitetoController::class, 'create']);
$router->post('/arquitetos', [ArquitetoController::class, 'store']);
$router->get('/arquitetos/{id}/editar', [ArquitetoController::class, 'edit']);
$router->post('/arquitetos/{id}', [ArquitetoController::class, 'update']);
$router->post('/arquitetos/{id}/desativar', [ArquitetoController::class, 'deactivate']);
$router->post('/arquitetos/{id}/ativar', [ArquitetoController::class, 'activate']);

$router->get('/clientes', [ClienteController::class, 'index']);
$router->get('/clientes/novo', [ClienteController::class, 'create']);
$router->post('/clientes', [ClienteController::class, 'store']);
$router->get('/clientes/{id}/editar', [ClienteController::class, 'edit']);
$router->post('/clientes/{id}', [ClienteController::class, 'update']);
$router->post('/clientes/{id}/desativar', [ClienteController::class, 'deactivate']);
$router->post('/clientes/{id}/ativar', [ClienteController::class, 'activate']);

$router->get('/perfil', [PerfilController::class, 'show']);

$router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $_SERVER['REQUEST_URI'] ?? '/');
