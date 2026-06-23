<?php

declare(strict_types=1);

namespace App\Services;

class ImportacaoTemplateService
{
    private const TEMPLATES = [
        'vendedores' => [
            'label' => 'Vendedores',
            'headers' => ['nome', 'email', 'telefone', 'ativo'],
        ],
        'escritorios' => [
            'label' => 'Escritorios',
            'headers' => ['vendedor_email', 'vendedor_id', 'nome', 'telefone', 'email', 'instagram', 'site', 'cidade', 'uf', 'endereco', 'observacoes', 'ativo'],
        ],
        'arquitetos' => [
            'label' => 'Especificadores',
            'headers' => ['vendedor_email', 'vendedor_id', 'escritorio_nome', 'escritorio_id', 'nome', 'email', 'telefone', 'cidade', 'uf', 'ativo'],
        ],
        'clientes' => [
            'label' => 'Clientes',
            'headers' => ['vendedor_email', 'vendedor_id', 'arquiteto_email', 'arquiteto_id', 'nome', 'documento', 'telefone', 'email', 'instagram', 'cidade', 'uf', 'endereco', 'origem', 'observacoes', 'ativo'],
        ],
        'produtos' => [
            'label' => 'Produtos',
            'headers' => ['sku', 'nome', 'descricao', 'categoria', 'unidade', 'preco_unitario', 'pecas_por_m2', 'ativo'],
        ],
    ];

    public function all(): array
    {
        return self::TEMPLATES;
    }

    public function exists(string $type): bool
    {
        return isset(self::TEMPLATES[$type]);
    }

    public function label(string $type): string
    {
        return self::TEMPLATES[$type]['label'] ?? $type;
    }

    public function headers(string $type): array
    {
        return self::TEMPLATES[$type]['headers'] ?? [];
    }

    public function csv(string $type): ?string
    {
        if (!$this->exists($type)) {
            return null;
        }

        return implode(',', $this->headers($type)) . "\n";
    }

    public function filename(string $type): string
    {
        return 'template_importacao_' . $type . '.csv';
    }
}
