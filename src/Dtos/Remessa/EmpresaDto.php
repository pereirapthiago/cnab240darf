<?php
declare(strict_types=1);

namespace Atlantic\Cnab240\Dtos\Remessa;

use Atlantic\Cnab240\Enums\TipoInscricao;
use Atlantic\Cnab240\Exceptions\ValidacaoException;
use Atlantic\Cnab240\Helpers\UtilHelper;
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
 *
 * Campos de texto livre que excedem a posição do layout são **truncados**
 * (ver {@see self::LIMITES}), não rejeitados: o corte não altera o pagamento e
 * é o que o gerador sempre fez. Já documento, CEP e UF continuam lançando
 * exceção — cortar um identificador o transformaria em outro dado.
 */
final readonly class EmpresaDto
{
    /**
     * Posições disponíveis no layout para cada campo de texto livre. Valores
     * mais longos são truncados na construção.
     *
     * @var array<string, int>
     */
    private const LIMITES = [
        'razaoSocial' => 30,
        'endereco'    => 30,
        'numero'      => 5,
        'complemento' => 15,
        'cidade'      => 20,
    ];

    /** Razão social truncada em 30 caracteres. */
    public string $razaoSocial;

    /** Somente dígitos: 11 (CPF) ou 14 (CNPJ) da conta debitada. */
    public string $cnpj;

    /** Deduzido a partir do documento. */
    public TipoInscricao $tipoInscricao;

    /** Logradouro truncado em 30 caracteres. */
    public string $endereco;

    /** Número do local truncado em 5 caracteres. */
    public string $numero;

    /** Bairro (não possui posição própria no layout; apenas cadastral). */
    public string $bairro;

    /** CEP: somente dígitos (8 posições) quando preenchido. */
    public string $cep;

    /** Complemento do endereço truncado em 15 caracteres. */
    public string $complemento;

    /** Cidade truncada em 20 caracteres. */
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

        $documento = Documento::de($cnpj, 'cnpj');

        $cep = preg_replace('/\D/', '', trim($cep)) ?? '';
        if ($cep !== '' && strlen($cep) !== 8) {
            throw ValidacaoException::campo('cep', 'deve conter 8 dígitos');
        }

        $uf = strtoupper(trim($uf));
        if ($uf !== '' && preg_match('/^[A-Z]{2}$/', $uf) !== 1) {
            throw ValidacaoException::campo('uf', 'deve conter 2 letras');
        }

        $this->razaoSocial   = self::truncar($razaoSocial, 'razaoSocial');
        $this->cnpj          = $documento->numero;
        $this->tipoInscricao = $documento->tipoInscricao;
        $this->endereco      = self::truncar($endereco, 'endereco');
        $this->numero        = self::truncar($numero, 'numero');
        $this->bairro        = trim($bairro);
        $this->cep           = $cep;
        $this->complemento   = self::truncar($complemento, 'complemento');
        $this->cidade        = self::truncar($cidade, 'cidade');
        $this->uf            = $uf;
    }

    /** Corta o campo no limite do layout (ver {@see self::LIMITES}). */
    private static function truncar(string $valor, string $campo): string
    {
        return UtilHelper::truncar(trim($valor), self::LIMITES[$campo]);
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
