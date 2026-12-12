# Fase 7 — Atividade de acesso

## Entregue

- Entradas bem-sucedidas, tentativas de entrada sem sucesso e saídas entram na trilha de auditoria.
- O evento de falha não grava e-mail digitado, senha ou hash; guarda horário, IP e o identificador da conta apenas quando ela existe.
- A tela Auditoria mostra totais de acessos aceitos e falhos nas últimas 24 horas e permite filtrar os eventos de acesso.
- A gravação de auditoria é ignorada com segurança se a tabela ainda não existir, como durante a transição de uma instalação antiga.
- Não há alteração no esquema nesta fase; usa a tabela criada na Fase 4.

## Verificação e limites

- Revisão estática do login, logout, gravador de auditoria e filtros do histórico.
- `git diff --check` sem erros de whitespace.
- Não há PHP CLI nem conexão com produção nesta máquina; não foi possível executar uma validação ponta a ponta.
- Eventos só começam a ser coletados depois de publicar esta versão. Tentativas bloqueadas antes da validação de credenciais não são registradas para evitar gravação excessiva em caso de ataque.
