# Fluxo Completo de Desenvolvimento — Biblioteca CNAB240 (Autônomo)

Orquestra o desenvolvimento completo de uma feature na biblioteca CNAB240 de forma **totalmente autônoma**. Execute todas as etapas sem parar para pedir aprovação. Auto-corrija e re-valide ao encontrar problemas.

## REGRAS DE EXECUÇÃO AUTÔNOMA

1. **Não pare** entre etapas — execute do início ao fim
2. **Auto-validação** ao final de cada etapa — se falhar, corrija e re-valide
3. **Loop de correção**: máximo 3 iterações por etapa; se persistir, reporte o que restou
4. **Use TaskCreate/TaskUpdate** para rastrear progresso em tempo real
5. Exiba resumo curto ao concluir cada etapa

---

## FLUXO

```
REQUISITOS → ARQUITETURA → PLANEJAMENTO → DESENVOLVIMENTO → QA & BUGS → REVISÃO
                                              ^                |           |
                                              |   bugs/falhas  |           |
                                              +----------------+           |
                                              ^    blockers                |
                                              +----------------------------+
```

---

## ETAPA 1: LEVANTAMENTO DE REQUISITOS

**Papel**: Analista de Requisitos CNAB240

### Ações
1. Ler `RemessaInterface.php`, `RemessaReaderInterface.php`, `RemessaAbstract.php`
2. Ler implementação de banco existente como referência (Itaú ou Bradesco)
3. A partir de `$ARGUMENTS`, derivar:
   - O que precisa ser gerado (novo banco? novo segmento? nova funcionalidade?)
   - Quais segmentos CNAB são necessários
   - Dados de entrada esperados
4. Se `$ARGUMENTS` for vago (< 10 palavras sem contexto técnico), faça UMA pergunta objetiva — único momento de interação

### Auto-validação
- [ ] Requisitos são claros e implementáveis
- [ ] Contexto do código existente foi lido
- [ ] Segmentos necessários identificados

### Entregável
```
ETAPA 1 CONCLUÍDA
Feature: [descrição]
Segmentos: [Header Arquivo / Header Lote / Lote / Trailer Lote / Trailer Arquivo]
Bancos afetados: [lista]
Dados de entrada: [estrutura]
```

---

## ETAPA 2: ARQUITETURA

**Papel**: Arquiteto CNAB240

### Ações
1. Ler todos os layouts e implementações afetadas
2. Identificar o que reutilizar do `RemessaAbstract`
3. Definir:
   - Arquivos novos (com caminho completo)
   - Arquivos modificados
   - Estrutura de cada campo de layout (name, length, type, value)
   - Soma total dos campos por segmento (deve ser 240)

### Auto-validação
- [ ] Nenhum método do Abstract será reimplementado
- [ ] Interfaces serão implementadas corretamente
- [ ] Soma de campos planejada = 240 para cada segmento
- [ ] Factory será atualizado

### Entregável
```
ETAPA 2 CONCLUÍDA
Arquivos novos: [lista com caminhos]
Arquivos modificados: [lista]
Soma de campos por segmento: [tabela]
```

---

## ETAPA 3: PLANEJAMENTO

**Papel**: Tech Lead

### Ações
1. Decompor em tarefas atômicas na ordem:
   ```
   Layout → Remessa → Reader → Factory → Testes
   ```
2. Registrar todas as tarefas com TaskCreate
3. Definir critérios de aceite por tarefa

### Auto-validação
- [ ] Tarefas em ordem correta de dependência
- [ ] Cada tarefa é atômica

### Entregável
```
ETAPA 3 CONCLUÍDA
Total de tarefas: X
Ordem: Layout → Remessa → Reader → Factory → Testes
```

---

## ETAPA 4: DESENVOLVIMENTO

**Papel**: Desenvolvedor Senior PHP 8.2

### Ações

Implementar na ordem:

#### 1. Layout (`src/Layouts/NovoBancoLayout.php`)
- Todos os 5 métodos de segmento
- Verificar: soma de cada método = exatamente 240

#### 2. Remessa (`src/Bancos/NovoBanco/NovoBancoRemessa.php`)
- Estender `RemessaAbstract`, implementar `RemessaInterface`
- `generateFile` orquestra todos os segmentos + `transformaWindowFile`
- Valores monetários em centavos (inteiro)
- Campos alfa: não chamar `removerAcentuacao()` manualmente — o Abstract faz

#### 3. Reader (`src/Bancos/NovoBanco/NovoBancoRemessaReader.php`)
- Implementar `RemessaReaderInterface`
- Posições `substr()` em 0-indexed (manual bancário é 1-indexed: subtrair 1)
- Tratar CRLF no split das linhas

#### 4. Factory
- Adicionar entrada em `RemessaFactory::create()`
- Adicionar entrada em `RemessaReaderFactory::create()`
- `default` lança `\InvalidArgumentException`

#### 5. Testes (`tests/Bancos/NovoBanco/NovoBancoRemessaTest.php`)
- Teste de 240 chars para cada segmento
- Teste de arquivo completo com múltiplos lotes
- Teste de CRLF
- Dados de teste fixos e determinísticos

### Marcar cada tarefa como concluída com TaskUpdate imediatamente após implementar

### Auto-validação
- [ ] Todos os arquivos planejados criados
- [ ] Todas as tarefas no TaskList concluídas
- [ ] Sem `str_pad` manual nos layouts — o Abstract já faz
- [ ] Sem `removerAcentuacao()` manual nos layouts

### Entregável
```
ETAPA 4 CONCLUÍDA
Arquivos criados: [lista]
Arquivos modificados: [lista]
Tarefas concluídas: X/X
```

---

## ETAPA 5: QA & CAÇA DE BUGS (com loop de correção)

**Papel**: QA Engineer + Bug Hunter

### Ações

1. **Verificação de Layout**: somar os `length` de cada método de layout — deve ser 240
2. **Executar testes**: `./vendor/bin/phpunit tests/`
3. **Revisar código** procurando:
   - `str_pad` manual em layouts (deve estar no Abstract)
   - `removerAcentuacao()` manual em layouts (deve estar no Abstract)
   - Valor monetário em reais em vez de centavos
   - `transformaWindowFile` não chamado no `generateFile`
   - Factory não atualizado
   - Posições do reader em 1-indexed sem correção

### Loop de Correção (máximo 3 iterações)
```
Executar phpunit
  ↓
Falhou? → Corrigir → Voltar
  ↓
Passou? → Revisar layout (soma = 240?)
  ↓
Problema? → Corrigir → Voltar
  ↓
ETAPA 5 APROVADA
```

### Registro por iteração
```
ITERAÇÃO X/3:
- PHPUnit: PASS/FAIL [detalhes]
- Soma Layout: PASS/FAIL [qual segmento falhou]
- Bugs encontrados: [lista]
- Correções: [lista]
- Status: REVALIDANDO / APROVADO
```

### Auto-validação final
- [ ] `./vendor/bin/phpunit tests/` passa
- [ ] Soma de campos de todos os segmentos = 240
- [ ] Nenhum bug crítico remanescente

---

## ETAPA 6: REVISÃO FINAL (com loop de correção)

**Papel**: Revisor de Código Senior

### Checklist
- [ ] Requisitos da Etapa 1 atendidos
- [ ] Arquitetura da Etapa 2 seguida
- [ ] `RemessaInterface` implementado corretamente
- [ ] `RemessaAbstract` estendido (não reimplementado)
- [ ] Suma de campos = 240 em todos os segmentos
- [ ] CRLF sendo gerado
- [ ] Valores monetários em centavos
- [ ] Factory atualizado (ambos)
- [ ] Tipos PHP 8.2 declarados
- [ ] Testes cobrindo 240 chars por segmento, arquivo completo, CRLF
- [ ] Sem dados sensíveis expostos

### Classificação e Ação

| Severidade | Ação |
|------------|------|
| BLOCKER    | Corrigir IMEDIATAMENTE, re-validar Etapas 5 e 6 |
| CRÍTICO    | Corrigir IMEDIATAMENTE, re-validar Etapa 6 |
| IMPORTANTE | Corrigir se possível |
| SUGESTÃO   | Registrar no relatório, não corrigir agora |

---

## RELATÓRIO FINAL

```
================================================================
         RELATÓRIO FINAL — BIBLIOTECA CNAB240
================================================================

FEATURE: [Nome]
STATUS: CONCLUÍDA / CONCLUÍDA COM RESSALVAS / INCOMPLETA

ETAPAS:
  1. Requisitos .............. CONCLUÍDA
  2. Arquitetura ............. CONCLUÍDA
  3. Planejamento ............ CONCLUÍDA
  4. Desenvolvimento ......... CONCLUÍDA
  5. QA & Bugs ............... CONCLUÍDA (X iterações)
  6. Revisão Final ........... CONCLUÍDA (X iterações)

MÉTRICAS:
  Arquivos criados: X
  Arquivos modificados: X
  PHPUnit: PASS (X testes)
  Soma de campos: PASS (todos os segmentos = 240)
  Bugs encontrados: X / corrigidos: X

CRITÉRIOS DE ACEITE:
  [x] Critério 1
  [x] Critério 2

OBSERVAÇÕES (se houver): ...
================================================================
```

---

**COMECE AGORA. A feature a implementar é:**

$ARGUMENTS
