<?php
declare(strict_types=1);

namespace Atlantic\Cnab240\Bancos\Bradesco;

use Atlantic\Cnab240\Dtos\Remessa\DadosEmpresaDto;
use Atlantic\Cnab240\Dtos\Remessa\TributoDto;
use Atlantic\Cnab240\GeradorArquivo\RemessaAbstract;
use Atlantic\Cnab240\Layouts\BradescoLayout;


class BradescoRemessa extends RemessaAbstract
{
    private DadosEmpresaDto $dadosEmpresa;
    private string $dataGeracao;
    private string $horaGeracao;

    private $dadosBanco = [
        'codigo_banco' => '237',
        'n_versao_layout' => '089',
        'nome' => 'BRADESCO'

    ];

    public function __construct()
    {
        $this->dataGeracao = date('dmY');
        $this->horaGeracao = date('His');
    }

    /**
     * Geradar do header do arquivo
     *
     * @param  int $numeroArquivo
     * @param array $data
     * return string
     */
    private function generateHeaderArquivo(int $numeroArquivo): string
    {
        $empresa = $this->dadosEmpresa->empresa;
        $banco   = $this->dadosEmpresa->dadosBancario;

        $dadosHeaderArquivo = [
            'codigo_banco' => $this->dadosBanco['codigo_banco'],
            'lote_servico' => '0000',
            'tipo_registro' => '0',
            'tipo_inscricao' => '2',
            'cnpj' => $empresa->cnpj,
            'codigo_convenio_banco' => $banco->codigoConvenioBanco,
            'agencia' => $banco->agencia,
            'digito_agencia' => $banco->digitoAgencia,
            'conta' => $banco->conta,
            'digito_conta' => $banco->digitoConta,
            'nome_empresa' => $empresa->razaoSocial,
            'nome_banco' => $this->dadosBanco['nome'],
            'arquivo_codigo' => '1',
            'data_geracao' => $this->dataGeracao,
            'hora_geracao' => $this->horaGeracao,
            'numero_seq_arquivo' => $numeroArquivo,
            'n_versao_layout' => '089',
            'unidade_densidade' => '6250'
        ];

        return $this->generateLinha(BradescoLayout::getHeaderArquivoLayout(), $dadosHeaderArquivo);
    }


    /**
     * Gerador de header do lote
     */
    private function genareteHeaderLote(): string
    {
        $empresa = $this->dadosEmpresa->empresa;
        $banco   = $this->dadosEmpresa->dadosBancario;

        $dadosHeaderLote = [
            'codigo_banco' => $this->dadosBanco['codigo_banco'],
            'codigo_lote' => '0001',
            'tipo_registro' => '1',
            'tipo_operacao' => 'C',
            'tipo_servico' => '22',
            'forma_lancamento' => '16',
            'layout_lote' => '012',
            'complemento_registro' => '',
            'tipo_inscricao' => '2',
            'cnpj_cpf' => $empresa->cnpj,
            'codigo_convenio_banco' => $banco->codigoConvenioBanco,
            'agencia' => $banco->agencia,
            'digito_agencia' => $banco->digitoAgencia,
            'conta' => $banco->conta,
            'digito_conta' => $banco->digitoConta,
            'nome_empresa' => $empresa->razaoSocial,
            'endereco_empresa' => $empresa->endereco,
            'numero_empresa' => $empresa->numero,
            'complemento_empresa' => $empresa->complemento,
            'cidade_empresa' => $empresa->cidade,
            'cep_empresa' => $empresa->cep,
            'estado' => $empresa->uf,
            'ind_forma_pag_compr' => '01',
        ];
        return $this->generateLinha(BradescoLayout::getHeaderLoteLyout(), $dadosHeaderLote);
    }

    /**
     * Geradar da linha do lote
     *
     * @param array $data
     * return string
     */
    private function generateLote(TributoDto $tributo, int $numeroLinha): string
    {
        $dadosLote = [
            'codigo_banco' => $this->dadosBanco['codigo_banco'],
            'codigo_lote' => '0001',
            'tipo_registro' => '3',
            'numero_registro' => $numeroLinha,
            'codigo_segmento' => 'N',
            'tipo_movimento' => '0',
            'codigo_movimento' => '00',
            'numero_atribuido_empresa' => $tributo->numeroAtribuidoEmpresa,
            'numero_atribuido_banco' => '',
            'nome_contribuinte' => $tributo->contribuinte,
            'data_pagamento' => $tributo->dataPagamento,
            'valor_pagamento' => $tributo->valorTotal,
            'codigo_receita_tributo' => $tributo->codigoReceita,
            'tipo_inscricao' => '02',
            'cpf_contribuinte' => str_pad($tributo->cpf, 14, '0', STR_PAD_LEFT),
            'codigo_iden_tributo' => '16',
            'periodo_apuracao' => $tributo->periodoApuracao,
            'referencia' => $tributo->referencia,
            'valor_principal' => $tributo->valorPrincipal,
            'valor_multa' => $tributo->valorMulta,
            'valor_juros' => $tributo->valorJuros,
            'data_vencimento' => $tributo->dataVencimento,
            'uso_febraban' => '',
            'codigo_ocorrencias' => '',
        ];

        return $this->generateLinha(BradescoLayout::getLoteLayout(), $dadosLote);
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
            'codigo_banco' => $this->dadosBanco['codigo_banco'],
            'codigo_lote' => '0001',
            'tipo_registro' => '5',
            'complemento_registro' => '',
            'quantidade_registros' => count($dadosLote) + 2,
            'valor_total' => $valorTotal,
            'codigo_ocorrencia' => '',
        ];
        return $this->generateLinha(BradescoLayout::getTrailerLoteLayout(), $dadosTrailerLote);
    }

    /**
     * Gerador do trailer do arquivo.
     */
    private function generateTrailerArquivo(int $qtdLotes, int $qtdRegistros): string
    {
        $dadosTrailerArquivo = [
            'codigo_banco' => $this->dadosBanco['codigo_banco'],
            'codigo_lote' => '9999',
            'tipo_registro' => '9',
            'complemento_registro' => '',
            'quantidade_lotes' => $qtdLotes,
            'quantidade_registros' => $qtdRegistros,
        ];
        return $this->generateLinha(BradescoLayout::getTrailerArquivoLayout(), $dadosTrailerArquivo);
    }


    /**
     * Gera o arquivo de remessa completo.
     *
     * @param TributoDto[] $dadosLotes
     */
    public function generateFile(DadosEmpresaDto $dadosEmpresa, int $numeroArquivo, array $dadosLotes): string
    {
        $this->dadosEmpresa = $dadosEmpresa;

        $headerArquivo = $this->generateHeaderArquivo($numeroArquivo);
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

        // Trasnforma em windows CRLF
        return $this->transformaWindowFile($arquivo);
    }
}
