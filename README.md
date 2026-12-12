# RZK Gestor — CodeIgniter 4 + MySQL

Painel web leve, em português, para controle administrativo de clientes, vencimentos, pagamentos e cadastro de servidores. O projeto usa CodeIgniter 4 e MySQL. A publicação e a instalação podem ser feitas pelo navegador, sem SSH.

## O que esta primeira versão oferece

- Login de administrador com limite de tentativas por endereço IP
- Painel com clientes ativos, vencimentos dos próximos sete dias, pagamentos do mês e servidores ativos
- Central de avisos com filtros de vencimentos atrasados, de hoje, próximos sete ou 30 dias
- Cadastro, edição, busca e exclusão de clientes
- Exportação CSV de clientes respeitando os filtros aplicados na listagem
- Ficha individual com histórico de pagamentos, painel vinculado e contato rápido
- Filtros de clientes por painel, vencimento e status
- Histórico de pagamentos
- Correção e exclusão de pagamentos registrados pelo painel, com confirmação e proteção CSRF
- Consulta de pagamentos filtrada por período, cliente e forma, com totalizador dos resultados
- Cadastro manual de painéis e vínculo do cliente ao painel
- Ficha de painel com clientes, vencimentos, pagamentos e filtros
- Resumo mensal de clientes ativos e pagamentos em cada painel
- Atalhos de WhatsApp com lembrete preenchido para revisão e envio manual
- Atualização do vencimento junto com o registro de uma renovação
- Relatórios por mês, painel e forma de pagamento, com exportação CSV
- Exportação CSV dos pagamentos de cada mês, com dados do cliente e painel
- Backup SQL do banco disponível na tela de Relatórios
- Geração de backup SQL em arquivo temporário privado, com leitura em fluxo, contagem de tabelas/registros e SHA-256
- Cadastro, edição e exclusão de servidores
- Busca de servidores por nome, endereço ou provedor, com contagem por status
- Layout responsivo para celular e computador
- Proteção CSRF nos formulários e senhas de acesso com hash seguro
- Validação de campos e limites alinhados às colunas do banco de dados
- Páginas autenticadas sinalizadas para não serem armazenadas no cache do navegador
- Alteração autenticada de senha, com confirmação da senha atual e mínimo de 12 caracteres
- Encerramento de sessão via POST protegido por CSRF e cookie de sessão seguro para HTTPS
- Atualização versionada do esquema MySQL pelo navegador, com verificação de integridade e backup obrigatório
- Histórico de auditoria para alterações financeiras e administrativas, com consulta protegida no painel
- Diagnóstico autenticado e somente de leitura para requisitos PHP, extensões, HTTPS, MySQL, esquema e permissões de escrita
- Recuperação de senha por link temporário, token de uso único e entrega por SMTP configurado na hospedagem

## Requisitos da hospedagem

- PHP 8.2 ou superior
- MySQL 5.7+ ou MariaDB 10.4+
- Extensões PHP `mysqli`, `intl` e `mbstring`
- HTTPS ativado no domínio
- Domínio do site apontando para a hospedagem e HTTPS válido antes de executar o instalador
- Permissão para gravar `.env` na raiz do projeto e arquivos na pasta `writable`

## Publicação sem SSH

Esta versão inclui a distribuição oficial do CodeIgniter 4.7.7 em `system/` e seus arquivos-base. Não usa Composer nem precisa de SSH. A versão 4.7 requer PHP 8.2 ou superior. A documentação do CodeIgniter descreve a instalação manual como “download and run”, servindo a aplicação pela pasta `public`.

1. Crie um banco MySQL e usuário com permissões para esse banco pelo painel da hospedagem.
2. Extraia o ZIP na pasta do domínio. Se o painel usar `public_html`, coloque o projeto acima dela, copie o conteúdo de `public/` para `public_html/` e altere os caminhos `ROOTPATH` e `Paths.php` para apontar à pasta do projeto.
3. Configure o domínio para servir `public/` (ou `public_html/`). Mantenha `app/`, `system/`, `writable/` e `.env` fora da pasta pública.
4. Permita escrita na pasta `writable/` e na raiz do projeto apenas durante a instalação, para o instalador criar `.env`.
5. Abra `https://seudominio.com/install` ou `https://seudominio.com/install.php`, informe MySQL e crie o administrador com uma senha de pelo menos 12 caracteres. O instalador cria as tabelas e impede nova instalação se encontrar um administrador existente.
6. Apague `install.php` da raiz e `public/install.php` pelo Gerenciador de Arquivos depois da instalação.
7. Entre em `https://seudominio.com/login`.
8. Na primeira entrada após esta atualização do sistema, o painel abrirá `Banco de dados`. Baixe o backup SQL para seu computador e use **Atualizar banco**. Se a inspeção indicar vínculos inválidos ou mecanismo diferente de InnoDB, resolva a pendência antes de prosseguir. A atualização pode ser repetida com segurança se a hospedagem interromper a execução.
9. Após publicar uma nova versão com mudança de esquema, entre novamente em `Banco de dados`, baixe e guarde um backup e aplique a versão indicada na tela antes de voltar às demais funções.

## Desenvolvimento local

O instalador web cria as tabelas automaticamente. Com PHP 8.2+ e extensões necessárias, `php spark serve` inicia o servidor local; as migrations do CodeIgniter estão incluídas no projeto.

## Limites desta versão

Este MVP é um gestor administrativo. Permite cadastrar painéis manualmente e vincular clientes, mas não se conecta à API do Sigma nem provisiona, suspende ou autentica assinantes. Essas ações dependem de uma API oficial disponível. Os atalhos do WhatsApp apenas abrem uma conversa com texto preenchido; a pessoa revisa e envia a mensagem. O cadastro de servidor guarda informações administrativas como nome, provedor, endereço, porta e observações; não inclua senhas ou chaves privadas nas observações. Faça backups do MySQL pelo painel da hospedagem.

## Backup online

Entre no sistema, abra Relatórios e escolha Baixar backup SQL. A geração usa um arquivo temporário privado, transmite o SQL ao navegador em partes e remove o temporário ao terminar. Em **Banco de dados → Baixar backup SQL agora**, o painel mostra a quantidade de tabelas/registros e o SHA-256 do arquivo gerado. Guarde o backup em um local seguro, separado da hospedagem. Para restaurar, crie um banco vazio no painel da hospedagem e importe o arquivo pelo phpMyAdmin. O arquivo .env não faz parte do backup e deve ser guardado separadamente no Gerenciador de Arquivos.

## Auditoria

A tela Auditoria registra criação, edição e exclusão de clientes, pagamentos, painéis e servidores, remoções de pagamentos causadas pela exclusão de clientes, renovações, alterações de senha e eventos de entrada/saída. Ela armazena apenas os campos operacionais necessários; senha, e-mail, telefone, observações e hash de senha não são gravados no histórico.

## Diagnóstico da hospedagem

Abra **Diagnóstico** no menu para conferir HTTPS, versão/extensões do PHP, diretórios graváveis, conexão MySQL, tabelas e versão do esquema. A tela não altera arquivos ou dados e não revela credenciais. O resumo de backup é limitado à sessão atual do administrador.

## Recuperação de senha

O login oferece **Esqueci minha senha**. O link é enviado pelo SMTP configurado no `.env`, expira em 30 minutos, só pode ser usado uma vez e o banco armazena apenas o hash do token. Configure `email.*` no `.env` com os dados fornecidos pela hospedagem; nunca publique esse arquivo ou suas credenciais no GitHub. A tela Diagnóstico indica se os campos SMTP parecem preenchidos, sem revelar seus valores.

## Código e atualizações

O código-fonte oficial fica na branch `main` do GitHub. As próximas melhorias devem ser revisadas, registradas em um commit e enviadas para essa branch. O GitHub guarda e versiona o código; ele ainda não publica automaticamente no site. Até configurar uma integração segura com a hospedagem, aplique atualizações no site pelo Gerenciador de Arquivos usando o pacote de release correspondente.
