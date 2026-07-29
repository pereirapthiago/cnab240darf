<?php
declare(strict_types=1);

namespace Atlantic\Cnab240\Leitura;

use Atlantic\Cnab240\Dtos\Retorno\EmpresaDto;
use Atlantic\Cnab240\Dtos\Retorno\LoteDto;
use Atlantic\Cnab240\Dtos\Retorno\OcorrenciaDto;
use Atlantic\Cnab240\Dtos\Retorno\RetornoArquivoDto;
use Atlantic\Cnab240\Dtos\Retorno\TotaisDto;
use Atlantic\Cnab240\Helpers\OcorrenciaBradescoHelper;
use Atlantic\Cnab240\Interfaces\RemessaReaderInterface;
use Exception;

/**
 * Base para leitores interpretados de arquivos de retorno (.ret) CNAB240.
 *
 * Concentra a leitura do arquivo, a extração por posição e as conversões comuns
 * (centavos → reais, datas, ocorrências). Cada banco implementa apenas o mapeamento
 * dos seus campos para os DTOs de domínio.
 */
abstract class RetornoReaderAbstract implements RemessaReaderInterface
{
    protected string $filePath;

    /** @var array<int, string> */
    protected array $fileLines = [];

    /**
     * Lê o arquivo de retorno e devolve os objetos de domínio.
     *
     * @throws Exception
     */
    public function ler(string $caminhoArquivo): RetornoArquivoDto
    {
        $this->filePath = $caminhoArquivo;
        $this->loadFile();

        return new RetornoArquivoDto(
            tipoArquivo: $this->tipoArquivo(),
            empresa: $this->montarEmpresa(),
            lote: $this->montarLote(),
            pagamentos: $this->montarPagamentos(),
            totais: $this->montarTotais(),
            numeroArquivo: $this->numeroArquivo(),
        );
    }

    /**
     * Número sequencial do arquivo (NSA), lido do header de arquivo.
     *
     * Devolve `null` por padrão porque o campo não é universal: a FEBRABAN o
     * posiciona em 158-163, mas o layout SISPAG do Itaú usa essa faixa como
     * zeros. Bancos que carregam o número sobrescrevem este método — inventar um
     * valor onde o arquivo não tem seria pior que devolver nada, já que o
     * consumidor usa o NSA para conferir a qual remessa o arquivo corresponde.
     */
    protected function numeroArquivo(): ?string
    {
        return null;
    }

    abstract protected function montarEmpresa(): EmpresaDto;

    abstract protected function montarLote(): LoteDto;

    /**
     * @return \Atlantic\Cnab240\Dtos\Retorno\PagamentoDto[]
     */
    abstract protected function montarPagamentos(): array;

    abstract protected function montarTotais(): TotaisDto;

    /**
     * Carrega o arquivo e valida a quantidade mínima de linhas.
     *
     * @throws Exception
     */
    protected function loadFile(): void
    {
        if (!file_exists($this->filePath)) {
            throw new Exception('Arquivo não encontrado: ' . $this->filePath);
        }

        $linhas = file($this->filePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

        if ($linhas === false || count($linhas) < 4) {
            throw new Exception('Arquivo com formato inválido ou linhas insuficientes.');
        }

        $this->fileLines = $linhas;
    }

    /**
     * Determina se o arquivo é de retorno (arquivo_codigo = 2 na posição 143) ou remessa.
     *
     * @throws Exception
     */
    protected function tipoArquivo(): string
    {
        return substr($this->linhaPorTipo('0'), 142, 1) === '2' ? 'retorno' : 'remessa';
    }

    /**
     * Localiza a primeira linha cujo tipo de registro (posição 8) coincide.
     *
     * @throws Exception
     */
    protected function linhaPorTipo(string $tipoRegistro): string
    {
        foreach ($this->fileLines as $linha) {
            if (substr($linha, 7, 1) === $tipoRegistro) {
                return $linha;
            }
        }

        throw new Exception('Registro do tipo "' . $tipoRegistro . '" não encontrado no arquivo.');
    }

    /**
     * Percorre as linhas de detalhe (tipo 3) de um determinado segmento.
     *
     * @return array<int, array<string, string>> Cada linha extraída conforme o layout.
     */
    protected function linhasDetalhe(string $segmento, array $layout): array
    {
        $registros = [];
        foreach ($this->fileLines as $linha) {
            if (substr($linha, 7, 1) === '3' && substr($linha, 13, 1) === $segmento) {
                $registros[] = $this->extrair($linha, $layout);
            }
        }

        return $registros;
    }

    /**
     * Extrai os campos de uma linha de acordo com um layout (name => conteúdo cru).
     *
     * @param array<int, array{start: int, length: int, name: string}> $layout
     * @return array<string, string>
     */
    protected function extrair(string $linha, array $layout): array
    {
        $dados = [];
        foreach ($layout as $campo) {
            $dados[$campo['name']] = substr($linha, $campo['start'] - 1, $campo['length']);
        }

        return $dados;
    }

    /**
     * Nome da classe helper que decodifica o campo de ocorrências do banco.
     *
     * Por padrão utiliza a tabela FEBRABAN G059 ({@see OcorrenciaBradescoHelper}).
     * Bancos com codificação própria (ex.: Itaú) devem sobrescrever este método
     * retornando o seu decodificador. O helper precisa expor a mesma API estática:
     * `parseCampo()`, `statusConsolidado()` e as constantes `STATUS_*`.
     *
     * @return class-string
     */
    protected function ocorrenciaHelperClass(): string
    {
        return OcorrenciaBradescoHelper::class;
    }

    /**
     * Decodifica o campo de ocorrências (10 chars) em uma lista de OcorrenciaDto.
     *
     * @return OcorrenciaDto[]
     */
    protected function montarOcorrencias(string $campo): array
    {
        $helper = $this->ocorrenciaHelperClass();

        return array_map(
            fn (array $o) => new OcorrenciaDto($o['codigo'], $o['descricao'], $o['status']),
            $helper::parseCampo($campo)
        );
    }

    /**
     * Consolida o status de negócio a partir das ocorrências.
     *
     * @param OcorrenciaDto[] $ocorrencias
     */
    protected function statusConsolidado(array $ocorrencias): string
    {
        $helper = $this->ocorrenciaHelperClass();

        return $helper::statusConsolidado(
            array_map(fn (OcorrenciaDto $o) => $o->status, $ocorrencias)
        );
    }

    /**
     * Indica se o status representa um pagamento aceito (efetivado ou agendado).
     */
    protected function ehSucesso(string $status): bool
    {
        $helper = $this->ocorrenciaHelperClass();

        return in_array(
            $status,
            [$helper::STATUS_EFETIVADO, $helper::STATUS_AGENDADO],
            true
        );
    }

    /**
     * Converte um valor em centavos (string numérica) para reais.
     */
    protected function centavosParaReais(string $valor): float
    {
        $valor = trim($valor);

        return $valor === '' ? 0.0 : ((int) $valor) / 100;
    }

    /**
     * Converte uma data DDMMAAAA para DD/MM/AAAA. Retorna null se vazia/zerada.
     */
    protected function formatarData(string $data): ?string
    {
        $data = trim($data);

        if ($data === '' || (int) $data === 0 || strlen($data) !== 8) {
            return null;
        }

        return substr($data, 0, 2) . '/' . substr($data, 2, 2) . '/' . substr($data, 4, 4);
    }
}
