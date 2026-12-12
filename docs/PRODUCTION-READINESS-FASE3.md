# Fase 3 — Integridade e atualização do banco

## Entregue

- Criada uma atualização de esquema versionada, idempotente e executável em `sistema/banco`, sem SSH.
- A tela exige o download do backup SQL antes de permitir a execução e mostra um resumo de integridade.
- A atualização preserva os registros e cria apenas a tabela de painéis (se ausente), o vínculo opcional do cliente, índices de consulta e chaves estrangeiras compatíveis.
- Antes de alterar, verifica tabelas essenciais, mecanismo InnoDB e referências de pagamento/painel sem registro correspondente. Pendências bloqueiam a execução.
- Acesso autenticado às telas funcionais é encaminhado ao atualizador enquanto a versão do banco não estiver registrada.
- Removida a criação/alteração silenciosa de tabelas de dentro das telas comuns.
- Documentado o fluxo no README.

## Aplicar na hospedagem

1. Baixe e guarde o backup SQL fora da hospedagem.
2. Publique os arquivos desta fase pelo Gerenciador de Arquivos.
3. Acesse o painel e entre com o administrador.
4. Na tela **Banco de dados**, confira a inspeção e clique em **Atualizar banco**.
5. Se houver bloqueios, não force a atualização: corrija os registros ou mecanismos apontados e repita.

## Verificação desta entrega

- Revisão estática das rotas, filtro de autenticação, controlador, atualizador, backup e chamadas antigas de alteração automática.
- `git diff --check` sem erros de whitespace.
- Não foi possível executar lint ou integração PHP/MySQL neste ambiente: PHP CLI e a base da hospedagem não estão disponíveis aqui. A atualização deve ser conferida na cópia de homologação/produção com um backup restaurável.

## Limites

O PHP MySQL executa DDL com commits implícitos. Cada etapa foi escrita para poder ser repetida caso uma execução pare no meio. A atualização de produção continua dependendo de publicar os arquivos no hosting e guardar um backup fora dele.
