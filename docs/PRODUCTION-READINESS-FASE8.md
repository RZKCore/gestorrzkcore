# Fase 8 — Recuperação de senha por e-mail

## Entregue

- Adicionados os fluxos públicos de solicitação e redefinição de senha, ambos protegidos por CSRF e sem cache.
- A resposta de solicitação não revela se o e-mail existe. Pedidos são limitados por IP e por endereço.
- Token aleatório de uso único, válido por 30 minutos; somente o SHA-256 é guardado no MySQL. Tokens antigos são invalidados depois do envio de um link novo, e linhas expiradas antigas são limpas.
- O e-mail é enviado por SMTP. Host, usuário, senha, porta e remetente vêm do `.env`, fora do GitHub. O `.env.example` mostra apenas valores fictícios.
- A senha nova precisa ter pelo menos 12 caracteres. A troca e a marcação do token usado são atômicas e registradas na auditoria.
- A página Diagnóstico indica se a URL pública HTTPS e a configuração SMTP estão preenchidas, sem revelar credenciais.
- Atualizador web versão `20261212_003_password_reset` cria a tabela de tokens sem SSH.

## Aplicar

Depois de publicar os arquivos, entre no painel e aplique a atualização de banco se a tela encaminhar para `/sistema/banco`. Configure o SMTP real no `.env` usando os dados da hospedagem e confira **Diagnóstico**. Os segredos nunca devem ser enviados ao GitHub nem compartilhados no chat.

O indicador SMTP do diagnóstico confirma que os campos estão preenchidos, mas não prova que o provedor aceitou o envio. Faça uma solicitação com a conta administradora e confirme que recebeu e usou o link.

## Limites e verificação

- Revisão estática de tokens, rate limit, resposta anti-enumeração e transação de troca de senha.
- `git diff --check` sem erros de whitespace.
- Sem SMTP, PHP CLI ou produção conectada nesta máquina; não foi possível testar entrega real. A recuperação só funciona depois de configurar e validar o SMTP da hospedagem.
