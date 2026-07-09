<?php
declare(strict_types=1);

namespace Atlantic\Cnab240\Bancos\Itau;

use Atlantic\Cnab240\Dtos\Retorno\EmpresaDto;
use Atlantic\Cnab240\Dtos\Retorno\LoteDto;
use Atlantic\Cnab240\Dtos\Retorno\PagamentoDto;
use Atlantic\Cnab240\Dtos\Retorno\TotaisDto;
use Atlantic\Cnab240\Helpers\OcorrenciaItauHelper;
use Atlantic\Cnab240\Layouts\ItauLayout;
use Atlantic\Cnab240\Leitura\RetornoReaderAbstract;

/**
 * Leitor interpretado do arquivo de retorno (.ret) do Itaú - CNAB240,
 * serviço de Pagamento de Tributos (Segmento N / DARF).
 *
 * Entrega uma estrutura de domínio ({@see \Atlantic\Cnab240\Dtos\Retorno\RetornoArquivoDto})
 * com valores em reais, datas DD/MM/AAAA e ocorrências decodificadas segundo a
 * tabela própria do Itaú (NOTA 8 do manual técnico SISPAG CNAB240, maio/2022),
 * via {@see OcorrenciaItauHelper}.
 */
class ItauRetornoReader extends RetornoReaderAbstract
{
    protected function ocorrenciaHelperClass(): string
    {
        return OcorrenciaItauHelper::class;
    }

    protected function montarEmpresa(): EmpresaDto
    {
        $ha = $this->extrair($this->linhaPorTipo('0'), ItauLayout::getHeaderArquivoLayout());
        $hl = $this->extrair($this->linhaPorTipo('1'), ItauLayout::getHeaderLoteLyout());

        return new EmpresaDto(
            nome: trim($ha['nome_empresa']),
            tipoInscricao: trim($ha['tipo_inscricao']),
            cnpj: trim($ha['cnpj']),
            codigoConvenioBanco: '',
            agencia: trim($ha['agencia']),
            digitoAgencia: '',
            conta: trim($ha['conta']),
            digitoConta: trim($ha['dac']),
            endereco: trim($hl['endereco_empresa']),
            numero: trim($hl['numero_empresa']),
            complemento: trim($hl['complemento_empresa']),
            cidade: trim($hl['cidade_empresa']),
            cep: trim($hl['cep_empresa']),
            uf: trim($hl['estado']),
        );
    }

    protected function montarLote(): LoteDto
    {
        $hl = $this->extrair($this->linhaPorTipo('1'), ItauLayout::getHeaderLoteLyout());

        return new LoteDto(
            codigoLote: trim($hl['codigo_lote']),
            tipoServico: trim($hl['tipo_pagamento']),
            formaLancamento: trim($hl['forma_pagamento']),
        );
    }

    protected function montarPagamentos(): array
    {
        $pagamentos = [];

        foreach ($this->linhasDetalhe('N', ItauLayout::getLoteLayout()) as $c) {
            $ocorrencias = $this->montarOcorrencias($c['codigo_ocorrencia']);
            $status = $this->statusConsolidado($ocorrencias);

            $pagamentos[] = new PagamentoDto(
                numeroRegistro: (int) $c['numero_registro'],
                numeroAtribuidoEmpresa: trim($c['numero_doc_atribuido_empresa']),
                numeroAtribuidoBanco: trim($c['nosso_numero']),
                contribuinte: trim($c['contribuinte']),
                codigoReceita: trim($c['codigo_receita']),
                tipoInscricao: trim($c['tipo_inscricao']),
                inscricaoContribuinte: trim($c['cpf']),
                periodoApuracao: $this->formatarData($c['periodo_apuracao']),
                referencia: trim($c['referencia']),
                dataVencimento: $this->formatarData($c['data_vencimento']),
                dataPagamento: $this->formatarData($c['data_pagamento']),
                valorPrincipal: $this->centavosParaReais($c['valor_principal']),
                valorMulta: $this->centavosParaReais($c['valor_multa']),
                valorJuros: $this->centavosParaReais($c['valor_juros']),
                valorPagamento: $this->centavosParaReais($c['valor_total']),
                ocorrencias: $ocorrencias,
                status: $status,
                sucesso: $this->ehSucesso($status),
            );
        }

        return $pagamentos;
    }

    protected function montarTotais(): TotaisDto
    {
        $tl = $this->extrair($this->linhaPorTipo('5'), ItauLayout::getTrailerLoteLayout());
        $ta = $this->extrair($this->linhaPorTipo('9'), ItauLayout::getTrailerArquivoLayout());

        return new TotaisDto(
            quantidadeRegistros: (int) $tl['quantidade_registros'],
            valorTotal: $this->centavosParaReais($tl['valor_total']),
            quantidadeLotes: (int) $ta['quantidade_lotes'],
            quantidadeRegistrosArquivo: (int) $ta['quantidade_registros'],
        );
    }
}
