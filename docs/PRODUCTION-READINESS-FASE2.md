# RZK Gestor — segurança da aplicação, Fase 2

Data: 12/12/2026

## Revisão realizada

- Rotas de administração explicitamente protegidas pelo filtro de autenticação; mutações expostas como POST e protegidas pelo filtro CSRF global.
- Login usa consulta parametrizada, senha armazenada com `password_hash`, sessão regenerada no sucesso e limite de tentativas adicionado na Fase 1.
- Formulários e saídas revisados: dados de clientes, pagamentos, painéis e servidores são escapados nas telas; exportações CSV já neutralizam fórmulas de planilha.
- Foram adicionados limites de campo, validação de vencimento/valor/forma de pagamento, verificação de vínculo com painel e validação de URL HTTP/HTTPS.
- Páginas autenticadas agora enviam cabeçalhos para impedir cache de dados do painel.
- Alteração de senha exige senha atual, nova senha diferente da atual e confirmação; falha ao salvar deixa de ser apresentada como sucesso.
- Hash de senha pode ser atualizado para o algoritmo padrão vigente quando o usuário entra com sucesso.

## Resultado

As correções desta fase estão no código local. O PHP CLI não está disponível nesta máquina, portanto não foi possível executar lint PHP ou validação de aplicação. Nenhum teste foi executado. A revisão foi estática e não substitui uma auditoria externa.

## Ainda necessário antes da liberação

- Validar os limites com o banco real em homologação, especialmente cadastros legados que possam conter valores fora das novas regras.
- Testar manualmente todos os formulários e confirmar que a hospedagem tem a pasta `writable/cache` gravável para o limitador de login.
- Confirmar políticas de acesso e se o produto seguirá com apenas uma conta administrativa.
