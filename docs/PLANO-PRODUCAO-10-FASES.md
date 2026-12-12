# Plano do RZK Gestor — 11 fases

| Fase | Entrega | Estado |
|---|---|---|
| 1 | Proteções de publicação, instalador, cookies e tentativas de login | Concluída |
| 2 | Validação de entradas, formulários e páginas privadas | Concluída |
| 3 | Atualização versionada do MySQL pelo navegador | Concluída |
| 4 | Auditoria de ações administrativas e financeiras | Concluída |
| 5 | Backup SQL em fluxo, com contagem e SHA-256 | Concluída |
| 6 | Diagnóstico operacional da hospedagem | Concluída |
| 7 | Histórico de acessos bem-sucedidos e falhos | Concluída |
| 8 | Recuperação de senha por e-mail com token temporário | Implementada; falta configurar e validar SMTP na hospedagem |
| 9 | Atualizador seguro pelo navegador, sem editar arquivos nem usar SSH | Próxima |
| 10 | Cobrança integrada: Pix automático e link de pagamento enviado ao cliente | Planejada; provedor pendente |
| 11 | Homologação, restauração comprovada e checklist de produção | Planejada |

## Escopo da fase 9

- Administrador confere e aplica uma versão pelo próprio painel web.
- O atualizador só aceita pacotes oficiais com versão, integridade e compatibilidade verificadas.
- Exige backup, coloca o sistema em manutenção durante a troca, registra o resultado e oferece recuperação se a aplicação falhar.
- Não guarda senha do GitHub ou da hospedagem no código. Publicação automática só será ativada se houver forma segura de autenticar a origem.
- O processo deve funcionar em hospedagem compartilhada, sem SSH; permissões e extensões necessárias serão exibidas antes de iniciar.

## Escopo da fase 10

- Escolher um provedor de pagamentos com API oficial e suporte a Pix e links de cobrança.
- Criar cobranças por cliente e plano; salvar o identificador externo e o estado da cobrança, sem armazenar dados de cartão.
- Receber confirmação/estorno por webhook validado e idempotente para registrar pagamentos automaticamente.
- Permitir copiar/compartilhar o link para o cliente pelos canais disponíveis. Envio automatizado por WhatsApp depende de integração e credenciais do canal; sem isso, o gestor pode disponibilizar o link para envio manual.
- Confirmar o provedor e suas credenciais no início da fase. Não se escolhe nem simula um processador sem acesso à conta/API real.
- As melhorias devem ser aplicáveis pelo próprio painel web. O administrador não deve precisar abrir ou editar arquivos no servidor nem usar SSH.

## Escopo da fase 11

Validar em ambiente de homologação na mesma hospedagem, testar restauração do backup, revisar HTTPS e permissões e confirmar os fluxos críticos. Publicar uma versão final identificada depois que os critérios forem atendidos.
