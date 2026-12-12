# Fase 5 — Backup SQL mais confiável

## Entregue

- O backup agora é gravado em arquivo temporário privado na pasta de cache gravável e transmitido ao navegador como arquivo, evitando construir o dump inteiro na memória do PHP.
- As linhas são lidas sem buffer de tabela e gravadas progressivamente; uma falha encerra a operação e não marca o backup como pronto.
- A exportação lê dentro de uma transação e inclui tabelas e dados do MySQL, inclusive a trilha de auditoria.
- O painel guarda, na sessão do administrador, nome, tamanho, contagem de tabelas/registros e SHA-256 do arquivo gerado. O hash também vai no cabeçalho HTTP `X-RZK-Backup-SHA256`.
- O arquivo temporário recebe permissão restrita e é removido no encerramento da resposta.
- A documentação esclarece o fluxo de restauração pelo phpMyAdmin e que `.env` deve ser guardado separadamente.
- Esta fase não altera o esquema MySQL; a atualização não exige nova execução do atualizador de banco.

## Verificação e limites

- Revisão estática do fluxo de leitura em MySQLi sem buffer, escrita progressiva, geração do hash, tratamento de erro e remoção do temporário.
- `git diff --check` sem erros de whitespace.
- Sem PHP CLI e sem base de homologação nesta máquina; não foi possível validar o arquivo SQL com uma restauração real. Faça uma restauração de conferência em banco vazio antes de depender de qualquer backup de produção.
- O backup é baixado para o computador do administrador e não fica guardado na hospedagem; mantenha cópias protegidas em outro local.
