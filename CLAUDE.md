# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

PHP library for generating and reading CNAB240 payment files for Brazilian DARF (federal tax) payments. Supports Itaú (code 341) and Bradesco (code 237). Requires PHP 8.2+.

## Commands

```bash
# Install dependencies
composer install

# Run all tests
./vendor/bin/phpunit tests/

# Run a single test file
./vendor/bin/phpunit tests/Bancos/Itau/ItauRemessaTest.php

# Run a single test method
./vendor/bin/phpunit --filter testGenerateHeader tests/Bancos/Itau/ItauRemessaTest.php
```

## Architecture

The library follows a clean separation of concerns across four layers:

### 1. Interfaces (`src/Interfaces/`)
- `RemessaInterface` — single method `generateFile(DadosEmpresaDto $dadosEmpresa, int $numeroArquivo, array $dadosLotes): string` (`$dadosLotes` is `TributoDto[]`)
- `RemessaReaderInterface` — single method `ler(string $caminhoArquivo): RetornoArquivoDto`

The public API is **DTO-based** (see `src/Dtos/`), not associative arrays. Every DTO is `final readonly`. Input DTOs (`Dtos\Remessa\*`) have a static `fromArray()` for migrating legacy array callers; output DTOs (`Dtos\Retorno\*`) implement `JsonSerializable` and expose `toArray()`.

### 2. Layouts (`src/Layouts/`)
Each bank has a layout class that returns arrays of field definitions. Each field definition includes `name`, `length`, `type` (`numeric` or `alpha`), and `value`. The 240-character CNAB line is assembled by iterating these definitions in order.

Layout methods per bank:
- `getHeaderArquivoLayout()` — file header
- `getHeaderLoteLyout()` — batch header
- `getLoteLayout()` — detail/payment record
- `getTrailerLoteLayout()` — batch trailer
- `getTrailerArquivoLayout()` — file trailer

### 3. Abstract Base + Bank Implementations (`src/GeradorArquivo/`, `src/Bancos/`)
`RemessaAbstract` provides:
- `generateLinha(array $layout, array $data): string` — pads each field to its defined length (`STR_PAD_LEFT` with zeros for numeric, `STR_PAD_RIGHT` with spaces for alpha) and concatenates them into a 240-char line
- `transformaWindowFile(string $content): string` — normalizes line endings to CRLF

Bank classes (`BradescoRemessa`, `ItauRemessa`) extend `RemessaAbstract` and implement `RemessaInterface`. Each maps the input DTOs to its own layout field names, and a public `generateFile()` orchestrates the segments.

Reader classes (`BradescoRetornoReader`, `ItauRetornoReader`) extend `RetornoReaderAbstract` (`src/Leitura/`) and interpret `.ret` files into a `RetornoArquivoDto`: values converted to reais, dates to `DD/MM/AAAA`, and occurrence codes decoded via `OcorrenciaBradescoHelper` (FEBRABAN G059 table). `RetornoReaderAbstract` centralizes file loading, position extraction, and conversions; each bank implements only `montarEmpresa/montarLote/montarPagamentos/montarTotais`.

### 4. Factories (`src/Factory/`)
```php
RemessaFactory::create('itau');       // ItauRemessa
RemessaFactory::create('bradesco');   // BradescoRemessa
RemessaReaderFactory::create('itau'); // ItauRetornoReader  -> ->ler(): RetornoArquivoDto
```
Both factories throw `\InvalidArgumentException` for unknown banks.

## Adding a New Bank

1. Create `src/Layouts/NovoBancoLayout.php` with all five layout methods
2. Create `src/Bancos/NovoBanco/NovoBancoRemessa.php` extending `RemessaAbstract` and implementing `RemessaInterface` (map `DadosEmpresaDto`/`TributoDto` to layout keys)
3. Create `src/Bancos/NovoBanco/NovoBancoRetornoReader.php` extending `RetornoReaderAbstract`
4. Register both in `RemessaFactory` and `RemessaReaderFactory`

## Key Data Structures (DTOs)

**Input — `Dtos\Remessa\DadosEmpresaDto`** passed to `generateFile()`:
- `EmpresaDto` — `razaoSocial, cnpj, endereco, numero, bairro, cep, complemento, cidade, uf`
- `DadosBancarioDto` — `agencia, conta, digito` (Bradesco also: `digitoAgencia, digitoConta, codigoConvenioBanco`)

**Input — `Dtos\Remessa\TributoDto[]`** as `$dadosLotes` (DARF). The constructor takes **domain-natural types and validates/converts internally** (fails on the first error with `Exceptions\ValidacaoException`):
- Money enters as **reais (`float`, e.g. `2500.50`)** → stored as **int cents** (`valorPrincipal, valorTotal, valorJuros, valorMulta`).
- **`valorTotal` must equal `valorPrincipal + valorJuros + valorMulta`** — checked in int cents (exact, no float drift). A divergence throws `ValidacaoException` naming `valorTotal` and showing the parcels vs. the informed total.
- Dates enter as **`DateTimeInterface`** → stored as `DDMMAAAA` strings (`periodoApuracao, dataVencimento, dataPagamento`).
- `documento` (CPF/CNPJ, masked or not) → normalized digits in `cpf` + `tipoInscricao` (`Enums\TipoInscricao`) deduced by length via `ValueObjects\Documento`.
- Plain strings: `contribuinte` (truncated to 30), `codigoReceita` (≤4 digits), `identificacaoTributo` (2 digits, `02`=DARF), `referencia` (≤17), `numeroAtribuidoEmpresa` (≤20).

**Overflow policy — truncate vs. throw.** Free-text fields are **truncated** to the layout width in the DTO constructor via `UtilHelper::truncar()` (`mb_substr`, never cuts a multibyte char in half — a broken byte would make `removerAcentuacao()`'s `iconv` return `false` and blank the field): `EmpresaDto::LIMITES` (`razaoSocial` 30, `endereco` 30, `numero` 5, `complemento` 15, `cidade` 20) and `TributoDto::LIMITE_CONTRIBUINTE` (30). Identifiers and codes still **throw** `ValidacaoException` on overflow — truncating them would silently produce a *different* value: documento, `cep`, `uf`, `codigoReceita`, `identificacaoTributo`, `referencia`, `numeroAtribuidoEmpresa`, and all of `DadosBancarioDto` (agência, conta, dígitos, convênio). Money and date rules always throw.

Public properties expose the canonical form (int cents / `DDMMAAAA` / `TipoInscricao` enum) consumed by the bank generators. `TributoDto::fromArray()` keeps the legacy shape (**int cents + `DDMMAAAA` strings**) but routes through the same validation.

**Output — `Dtos\Retorno\RetornoArquivoDto`** from `ler()`:
`tipoArquivo`, `EmpresaDto`, `LoteDto`, `PagamentoDto[]`, `TotaisDto`. `PagamentoDto` carries values **in reais** (float), dates `DD/MM/AAAA`, `OcorrenciaDto[]`, `status` (efetivado/agendado/rejeitado/cancelado/excluido) and `sucesso` (bool). Helpers: `->pagamentosComSucesso()`, `->pagamentosRejeitados()`, `->ehRetorno()`.

Every DTO has `fromArray()` (input) / `toArray()` (output) for migrating legacy array callers.

## Helpers

`UtilHelper::removerAcentuacao(string $value): string` — strips accents via `iconv` + regex. Always called on alpha fields before padding. Numeric fields get `(string)` cast before `str_pad`.

`UtilHelper::truncar(string $value, int $limite): string` — cuts a text field to the layout width with `mb_substr`. Used by the input DTOs; callers should **not** pre-truncate (the DTOs already do it).

## File Format

Fixed-width 240-character lines, CRLF endings. Structure per file:
```
Header Arquivo
  Header Lote
    Segmento N (one per payment)
  Trailer Lote
Trailer Arquivo
```
