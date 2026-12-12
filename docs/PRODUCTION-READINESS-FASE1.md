# RZK Gestor — diagnóstico de produção, Fase 1

Data do levantamento: 12/12/2026

## Escopo

Leitura estática da cópia local do projeto em `D:\GESTOR RZKCORE`: estrutura CodeIgniter, configuração, autenticação, instalador, regras do servidor web, banco esperado e instruções de publicação.

## Situação inicial

- A pasta de trabalho não contém um repositório Git (`.git`).
- O `.env` de produção não está presente nesta cópia, portanto não foram lidas nem expostas credenciais.
- O [repositório GitHub informado](https://github.com/RZKCore/gestorrzkcore) estava vazio quando consultado; não há código remoto para comparar nesta etapa.
- Não há conexão com a hospedagem, banco de produção ou painel do provedor nesta sessão.

## Correções aplicadas nesta fase

1. **Tentativas de login:** limite de cinco tentativas por endereço IP em uma janela de cinco minutos, usando o serviço de cache/throttler do CodeIgniter; o contador é limpo após login válido.
2. **Instalador:** exige HTTPS, valida domínio, host e porta, eleva a senha inicial mínima para 12 caracteres e não permite reinstalar sobre um banco que já contenha administrador.
3. **Bloqueio pós-instalação:** a presença de `installed.lock` ou `.env` desativa o formulário do instalador; o banco também é conferido para impedir nova criação de administrador se o arquivo de bloqueio sumir.
4. **Configuração de instalação:** grava `.env` por substituição atômica e preserva a configuração caso a gravação opcional do arquivo de bloqueio falhe.
5. **Cookies:** cookies de segurança são marcados como `Secure` em ambiente de produção; cookies da sessão mantêm `HttpOnly` e `SameSite=Lax`.
6. **Arquivos internos:** adicionada regra de negação para acesso web direto à pasta `app/`; a regra da raiz também nega `.env*`, `.git*`, `composer.json` e arquivos de documentação.
7. **Requisito PHP:** alinhada a restrição do `composer.json` ao PHP 8.2 ou superior documentado para esta distribuição do CodeIgniter.
8. **Acesso HTTP ao instalador:** requisições sem HTTPS são encaminhadas para HTTPS antes da exibição do formulário; os cookies temporários do instalador usam `Secure`, `HttpOnly` e `SameSite=Lax`.

## Pendências para liberar produção

- Instalar e revisar em uma cópia de homologação com a mesma versão PHP e configuração da hospedagem real.
- Conferir HTTPS, URL base, permissões de `writable/`, extensões PHP, conexão MySQL e política de backup no provedor.
- Executar validação ponta a ponta dos fluxos de login, clientes, pagamentos, relatórios, exportação, backup e restauração.
- Definir trilha de auditoria para alterações financeiras e política de retenção/restauração de backups.
- Revisar migrações de banco para que futuras versões possam ser aplicadas sem alterações de esquema durante uma visita comum ao painel.
- Decidir se o produto continuará restrito a um administrador ou precisará de múltiplas contas e perfis de acesso.
- Criar repositório versionado com branches e tags de release antes de manter novas versões.
- Executar verificação sintática PHP e validação funcional em ambiente com PHP/CodeIgniter; não foi possível fazer lint nesta máquina porque o PHP CLI não está instalado.

## Limite desta conclusão

Esta fase melhora controles locais, mas **não certifica o sistema como pronto para produção**. A liberação depende das pendências acima, sobretudo da validação em homologação e de um backup restaurável. Nenhum arquivo foi enviado ao site remoto nesta fase.
