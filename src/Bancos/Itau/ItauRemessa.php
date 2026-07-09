<?php
declare(strict_types=1);

namespace Atlantic\Cnab240\Bancos\Itau;

use Atlantic\Cnab240\Dtos\Remessa\DadosEmpresaDto;
use Atlantic\Cnab240\Dtos\Remessa\TributoDto;
use Atlantic\Cnab240\GeradorArquivo\RemessaAbstract;
use Atlantic\Cnab240\Layouts\ItauLayout;

class ItauRemessa extends RemessaAbstract
{
    private DadosEmpresaDto $dadosEmpresa;
    private string $dataGeracao;
    private string $horaGeracao;

    public function __construct()
    {
        $this->dataGeracao = date('dmY');
        $this->horaGeracao = date('His');
    }

    /**
     * Gerador do header do arquivo.
     */
    private function generateHeaderArquivo(): string
    {
        $empresa = $this->dadosEmpresa->empresa;
        $banco   = $this->dadosEmpresa->dadosBancario;

        $dadosHeaderArquivo = [
            'codigo_banco' => '341',
            'tipo_registro' => '0',
            'layout_arquivo' => '080',
            'tipo_inscricao' => '2',
            'nome_banco' => 'ITAU',
            'arquivo_codigo' => '1',
            'lote_servico' => '0000',
            'cnpj' => $empresa->cnpj,
            'agencia' => $banco->agencia,
            'conta' => $banco->conta,
            'nome_empresa' => $empresa->razaoSocial,
            'data_geracao' => $this->dataGeracao,
            'hora_geracao' => $this->horaGeracao,
        ];
        return $this->generateLinha(ItauLayout::getHeaderArquivoLayout(), $dadosHeaderArquivo);
    }

    /**
     * Gerador do header do lote.
     */
    private function genareteHeaderLote(): string
    {
        $empresa = $this->dadosEmpresa->empresa;
        $banco   = $this->dadosEmpresa->dadosBancario;

        $dadosHeaderLote = [
            'codigo_banco' => '341',
            'codigo_lote' => '0001',
            'tipo_registro' => '1',
            'tipo_operacao' => 'C',
            'tipo_pagamento' => '22',
            'forma_pagamento' => '16',
            'layout_lote' => '030',
            'complemento_registro' => '',
            'tipo_inscricao' => '2',
            'cnpj_cpf' => $empresa->cnpj,
            'complemento_registro2' => '',
            'agencia' => $banco->agencia,
            'complemento_registro3' => '',
            'conta' => $banco->conta,
            'complemento_registro4' => '',
            'dac' => $banco->digito,
            'nome_empresa' => $empresa->razaoSocial,
            'finalidade_lote' => '',
            'historico_cc' => '',
            'endereco_empresa' => $empresa->endereco,
            'numero_empresa' => $empresa->numero,
            'complemento_empresa' => $empresa->complemento,
            'cidade_empresa' => $empresa->cidade,
            'cep_empresa' => $empresa->cep,
            'estado' => $empresa->uf,
            'complemento_registro5' => '',
            'codigo_ocorrencia' => ''
        ];
        return $this->generateLinha(ItauLayout::getHeaderLoteLyout(), $dadosHeaderLote);
    }

    /**
     * Gerador da linha do lote (Segmento N / DARF).
     */
    private function generateLote(TributoDto $tributo, int $numeroLinha): string
    {
        $dadosLote = [
            'codigo_banco' => '341',
            'codigo_lote' => '0001',
            'tipo_registro' => '3',
            'numero_registro' => str_pad((string) $numeroLinha, 5, '0', STR_PAD_LEFT),
            'codigo_segmento' => 'N',
            'tipo_movimento' => '000',
            'identificacao_tributo' => $tributo->identificacaoTributo,
            'codigo_receita' => $tributo->codigoReceita,
            'tipo_inscricao' => $tributo->tipoInscricao->value,
            'cpf' => $tributo->cpf,
            'periodo_apuracao' => $tributo->periodoApuracao,
            'referencia' => $tributo->referencia,
            'valor_principal' => $tributo->valorPrincipal,
            'valor_multa' => $tributo->valorMulta,
            'valor_juros' => $tributo->valorJuros,
            'valor_total' => $tributo->valorTotal,
            'data_vencimento' => $tributo->dataVencimento,
            'data_pagamento' => $tributo->dataPagamento,
            'contribuinte' => $tributo->contribuinte,
            'numero_doc_atribuido_empresa' => $tributo->numeroAtribuidoEmpresa,
            'codigo_ocorrencia' => ''
        ];
        return $this->generateLinha(ItauLayout::getLoteLayout(), $dadosLote);
    }

    /**
     * Gerador do trailer do lote.
     *
     * @param TributoDto[] $dadosLote
     */
    private function generateTrailerLote(array $dadosLote): string
    {
        $valorTotal = array_reduce($dadosLote, fn ($carry, TributoDto $item) => $carry + $item->valorTotal, 0);

        $dadosTrailerLote = [
            'codigo_banco' => '341',
            'codigo_lote' => '0001',
            'tipo_registro' => '5',
            'complemento_registro' => '',
            'quantidade_registros' => count($dadosLote) + 2,
            'valor_total' => $valorTotal,
            'total_outras_ent' => '',
            'total_valores_multa_mora' => '',
            'total_valor_arrecadado' => '',
            'complemento_registro2' => '',
            'codigo_ocorrencia' => '',
        ];
        return $this->generateLinha(ItauLayout::getTrailerLoteLayout(), $dadosTrailerLote);
    }

    /**
     * Gerador do trailer do arquivo.
     */
    private function generateTrailerArquivo(int $qtdLotes, int $qtdRegistros): string
    {
        $dadosTrailerArquivo = [
            'codigo_banco' => '341',
            'codigo_lote' => '9999',
            'tipo_registro' => '9',
            'complemento_registro' => '',
            'quantidade_lotes' => $qtdLotes,
            'quantidade_registros' => $qtdRegistros,
            'complemento_registro2' => '',
        ];
        return $this->generateLinha(ItauLayout::getTrailerArquivoLayout(), $dadosTrailerArquivo);
    }

    /**
     * Gera o arquivo de remessa completo.
     *
     * @param TributoDto[] $dadosLotes
     */
    public function generateFile(DadosEmpresaDto $dadosEmpresa, int $numeroArquivo, array $dadosLotes): string
    {
        $this->dadosEmpresa = $dadosEmpresa;

        $headerArquivo = $this->generateHeaderArquivo();
        $headerLote = $this->genareteHeaderLote();
        $l = '';
        $totalRegistros = 0;
        foreach ($dadosLotes as $lote) {
            $totalRegistros++;
            $l .= $this->generateLote($lote, $totalRegistros) . PHP_EOL;
        }
        $trailerLote = $this->generateTrailerLote($dadosLotes);
        $trailerArquivo = $this->generateTrailerArquivo(1, $totalRegistros + 4);

        $arquivo = $headerArquivo . PHP_EOL;
        $arquivo .= $headerLote . PHP_EOL;
        $arquivo .= $l;
        $arquivo .= $trailerLote . PHP_EOL;
        $arquivo .= $trailerArquivo . PHP_EOL;

        // Transforma em quebras de linha Windows (CRLF)
        return $this->transformaWindowFile($arquivo);
    }
}
