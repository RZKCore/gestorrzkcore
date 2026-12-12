# Fase 4 — Trilha de auditoria

## Entregue

- Registradas criações, alterações e exclusões de clientes, pagamentos, painéis e servidores.
- Renovação do vencimento e alteração de senha também entram no histórico.
- Exclusão de cliente registra os pagamentos que serão removidos pela regra de cascata do banco.
- As gravações do histórico são feitas na mesma transação que a alteração correspondente. Se a auditoria falhar, a operação é revertida.
- Adicionada a tela autenticada **Auditoria**, com filtros por área, ação e período; mostra os 200 eventos mais recentes.
- Os detalhes não guardam senha/hash, contato do cliente ou observações. A tabela recebe a IP que originou a ação.
- A próxima versão do atualizador web cria `audit_logs` sem SSH e antes de liberar as telas normais.

## Publicação

Depois de publicar o código, o painel encaminha ao atualizador de banco. Baixe o backup solicitado, aplique a atualização e então confira a tela **Auditoria** pelo menu lateral.

## Verificação e limites

- Revisão estática das transações de escrita e dos dados passados ao registrador.
- `git diff --check` não apontou erros de whitespace.
- Sem PHP CLI ou conexão MySQL de homologação neste ambiente; portanto não foi possível executar lint PHP nem validar as novas transações com a hospedagem.
- O histórico é mantido no mesmo banco e precisa ser incluído nos backups regulares. Uma pessoa com acesso direto ao banco ainda pode alterar ou apagar esses registros; isso não é um log imutável externo.
