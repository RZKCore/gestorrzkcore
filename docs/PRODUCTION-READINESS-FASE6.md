# Fase 6 — Diagnóstico operacional

## Entregue

- Adicionada a tela autenticada **Diagnóstico**, somente de leitura.
- Exibe estado de HTTPS, versão PHP, extensões exigidas, pastas `writable` usadas pela aplicação, conexão e versão do MySQL, tabelas esperadas, versão do esquema e cookies seguros.
- Mostra fuso horário e limite de memória do PHP, além do resumo do backup da sessão atual.
- Não exibe host, usuário, senha, conteúdo do `.env`, nem mensagens internas do banco.
- Falhas de conexão aparecem como instruções gerais; detalhes ficam apenas no log privado da hospedagem.
- Não há alteração de esquema ou de dados nesta fase.

## Verificação e limites

- Revisão estática da rota autenticada, das verificações locais e do escape de conteúdo exibido.
- `git diff --check` sem erros de whitespace.
- Não foi possível validar a tela contra a hospedagem ou executar lint PHP neste ambiente, pois não há PHP CLI nem acesso ao banco de produção.
- O estado do backup é da sessão atual, não um histórico persistente. A página é uma checagem rápida, não monitoramento contínuo nem alerta automático.
