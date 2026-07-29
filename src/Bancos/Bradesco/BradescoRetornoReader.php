<?php
declare(strict_types=1);

namespace Atlantic\Cnab240\Bancos\Bradesco;

use Atlantic\Cnab240\Dtos\Retorno\EmpresaDto;
use Atlantic\Cnab240\Dtos\Retorno\LoteDto;
use Atlantic\Cnab240\Dtos\Retorno\PagamentoDto;
use Atlantic\Cnab240\Dtos\Retorno\TotaisDto;
use Atlantic\Cnab240\Layouts\BradescoLayout;
use Atlantic\Cnab240\Leitura\RetornoReaderAbstract;

/**
 * Leitor interpretado do arquivo de retorno (.ret) do Bradesco - MULTIPAG CNAB240,
 * serviço de Pagamento de Tributos (Segmento N / DARF).
 *
 * Entrega uma estrutura de domínio ({@see \Atlantic\Cnab240\Dtos\Retorno\RetornoArquivoDto})
 * com valores em reais, datas DD/MM/AAAA e ocorrências (G059) decodificadas.
 */
class BradescoRetornoReader extends RetornoReaderAbstract
{
    protected function montarEmpresa(): EmpresaDto
    {
        $ha = $this->extrair($this->linhaPorTipo('0'), BradescoLayout::getHeaderArquivoLayout());
        $hl = $this->extrair($this->linhaPorTipo('1'), BradescoLayout::getHeaderLoteLyout());

        return new EmpresaDto(
            nome: trim($ha['nome_empresa']),
            tipoInscricao: trim($ha['tipo_inscricao']),
            cnpj: trim($ha['cnpj']),
            codigoConvenioBanco: trim($ha['codigo_convenio_banco']),
            agencia: trim($ha['agencia']),
            digitoAgencia: trim($ha['digito_agencia']),
            conta: trim($ha['conta']),
            digitoConta: trim($ha['digito_conta']),
            endereco: trim($hl['endereco_empresa']),
            numero: trim($hl['numero_empresa']),
            complemento: trim($hl['complemento_empresa']),
            cidade: trim($hl['cidade_empresa']),
            cep: trim($hl['cep_empresa']),
            uf: trim($hl['estado']),
        );
    }

    /**
     * O MULTIPAG carrega o NSA nas posições 158-163 do header de arquivo, no
     * campo `numero_seq_arquivo` — é o número da remessa a que este retorno
     * responde.
     */
    protected function numeroArquivo(): ?string
    {
        $header = $this->extrair($this->linhaPorTipo('0'), BradescoLayout::getHeaderArquivoLayout());
        $numero = trim($header['numero_seq_arquivo'] ?? '');

        return $numero !== '' ? $numero : null;
    }

    protected function montarLote(): LoteDto
    {
        $hl = $this->extrair($this->linhaPorTipo('1'), BradescoLayout::getHeaderLoteLyout());

        return new LoteDto(
            codigoLote: trim($hl['codigo_lote']),
            tipoServico: trim($hl['tipo_servico']),
            formaLancamento: trim($hl['forma_lancamento']),
        );
    }

    protected function montarPagamentos(): array
    {
        $pagamentos = [];

        foreach ($this->linhasDetalhe('N', BradescoLayout::getLoteLayout()) as $c) {
            $ocorrencias = $this->montarOcorrencias($c['codigo_ocorrencias']);
            $status = $this->statusConsolidado($ocorrencias);

            $pagamentos[] = new PagamentoDto(
                numeroRegistro: (int) $c['numero_registro'],
                numeroAtribuidoEmpresa: trim($c['numero_atribuido_empresa']),
                numeroAtribuidoBanco: trim($c['numero_atribuido_banco']),
                contribuinte: trim($c['nome_contribuinte']),
                codigoReceita: trim($c['codigo_receita_tributo']),
                tipoInscricao: trim($c['tipo_inscricao']),
                inscricaoContribuinte: trim($c['cpf_contribuinte']),
                periodoApuracao: $this->formatarData($c['periodo_apuracao']),
                referencia: trim($c['referencia']),
                dataVencimento: $this->formatarData($c['data_vencimento']),
                dataPagamento: $this->formatarData($c['data_pagamento']),
                valorPrincipal: $this->centavosParaReais($c['valor_principal']),
                valorMulta: $this->centavosParaReais($c['valor_multa']),
                valorJuros: $this->centavosParaReais($c['valor_juros']),
                valorPagamento: $this->centavosParaReais($c['valor_pagamento']),
                ocorrencias: $ocorrencias,
                status: $status,
                sucesso: $this->ehSucesso($status),
            );
        }

        return $pagamentos;
    }

    protected function montarTotais(): TotaisDto
    {
        $tl = $this->extrair($this->linhaPorTipo('5'), BradescoLayout::getTrailerLoteLayout());
        $ta = $this->extrair($this->linhaPorTipo('9'), BradescoLayout::getTrailerArquivoLayout());

        return new TotaisDto(
            quantidadeRegistros: (int) $tl['quantidade_registros'],
            valorTotal: $this->centavosParaReais($tl['valor_total']),
            quantidadeLotes: (int) $ta['quantidade_lotes'],
            quantidadeRegistrosArquivo: (int) $ta['quantidade_registros'],
        );
    }
}
