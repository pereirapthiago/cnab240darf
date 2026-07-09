<?php
declare(strict_types=1);

namespace Atlantic\Cnab240\Dtos\Remessa;

use Atlantic\Cnab240\Enums\TipoInscricao;
use Atlantic\Cnab240\Exceptions\ValidacaoException;
use Atlantic\Cnab240\ValueObjects\Documento;

/**
 * Dados cadastrais da empresa pagadora (entrada para geração de remessa).
 *
 * O construtor valida e normaliza os dados já na construção, falhando no
 * primeiro erro com {@see ValidacaoException} — evitando a geração de um arquivo
 * silenciosamente incorreto, no mesmo padrão do {@see TributoDto}.
 *
 * São obrigatórios apenas os campos que ambos os bancos sempre utilizam
 * (`razaoSocial` e o documento). Os demais são validados por formato somente
 * quando preenchidos, de modo a não rejeitar casos legítimos que variam de banco
 * para banco (ex.: campos de endereço).
 */
final readonly class EmpresaDto
{
    /** Razão social (máx. 30 caracteres). */
    public string $razaoSocial;

    /** Somente dígitos: 11 (CPF) ou 14 (CNPJ) da conta debitada. */
    public string $cnpj;

    /** Deduzido a partir do documento. */
    public TipoInscricao $tipoInscricao;

    /** Logradouro (máx. 30 caracteres). */
    public string $endereco;

    /** Número do local (máx. 5 caracteres). */
    public string $numero;

    /** Bairro (não possui posição própria no layout; apenas cadastral). */
    public string $bairro;

    /** CEP: somente dígitos (8 posições) quando preenchido. */
    public string $cep;

    /** Complemento do endereço (máx. 15 caracteres). */
    public string $complemento;

    /** Cidade (máx. 20 caracteres). */
    public string $cidade;

    /** Sigla da UF (2 letras) quando preenchida. */
    public string $uf;

    public function __construct(
        string $razaoSocial,
        string $cnpj,
        string $endereco = '',
        string $numero = '',
        string $bairro = '',
        string $cep = '',
        string $complemento = '',
        string $cidade = '',
        string $uf = '',
    ) {
        $razaoSocial = trim($razaoSocial);
        if ($razaoSocial === '') {
            throw ValidacaoException::campo('razaoSocial', 'não pode ser vazio');
        }
        if (mb_strlen($razaoSocial) > 30) {
            throw ValidacaoException::campo('razaoSocial', 'máximo de 30 caracteres');
        }

        $documento = Documento::de($cnpj, 'cnpj');

        $endereco = trim($endereco);
        if (mb_strlen($endereco) > 30) {
            throw ValidacaoException::campo('endereco', 'máximo de 30 caracteres');
        }

        $numero = trim($numero);
        if (mb_strlen($numero) > 5) {
            throw ValidacaoException::campo('numero', 'máximo de 5 caracteres');
        }

        $complemento = trim($complemento);
        if (mb_strlen($complemento) > 15) {
            throw ValidacaoException::campo('complemento', 'máximo de 15 caracteres');
        }

        $cidade = trim($cidade);
        if (mb_strlen($cidade) > 20) {
            throw ValidacaoException::campo('cidade', 'máximo de 20 caracteres');
        }

        $cep = preg_replace('/\D/', '', trim($cep)) ?? '';
        if ($cep !== '' && strlen($cep) !== 8) {
            throw ValidacaoException::campo('cep', 'deve conter 8 dígitos');
        }

        $uf = strtoupper(trim($uf));
        if ($uf !== '' && preg_match('/^[A-Z]{2}$/', $uf) !== 1) {
            throw ValidacaoException::campo('uf', 'deve conter 2 letras');
        }

        $this->razaoSocial   = $razaoSocial;
        $this->cnpj          = $documento->numero;
        $this->tipoInscricao = $documento->tipoInscricao;
        $this->endereco      = $endereco;
        $this->numero        = $numero;
        $this->bairro        = trim($bairro);
        $this->cep           = $cep;
        $this->complemento   = $complemento;
        $this->cidade        = $cidade;
        $this->uf            = $uf;
    }

    /**
     * Cria a DTO a partir do array legado ($dadosEmpresa['Empresa']).
     *
     * Mantém a semântica antiga, mas agora roteia pela mesma validação do
     * construtor.
     *
     * @param array<string, mixed> $dados
     * @throws ValidacaoException
     */
    public static function fromArray(array $dados): self
    {
        return new self(
            razaoSocial: (string) ($dados['razaoSocial'] ?? ''),
            cnpj: (string) ($dados['cnpj'] ?? ''),
            endereco: (string) ($dados['endereco'] ?? ''),
            numero: (string) ($dados['numero'] ?? ''),
            bairro: (string) ($dados['bairro'] ?? ''),
            cep: (string) ($dados['cep'] ?? ''),
            complemento: (string) ($dados['complemento'] ?? ''),
            cidade: (string) ($dados['cidade'] ?? ''),
            uf: (string) ($dados['uf'] ?? ''),
        );
    }
}
