# Plano do RZK Gestor — 10 fases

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
| 9 | Cobrança integrada: Pix automático e link de pagamento enviado ao cliente | Planejada |
| 10 | Homologação, restauração comprovada, checklist de entrada em produção e publicação final | Planejada |

## Escopo da fase 9

- Escolher um provedor de pagamentos com API oficial e suporte a Pix e links de cobrança.
- Criar cobranças por cliente e plano; salvar o identificador externo e o estado da cobrança, sem armazenar dados de cartão.
- Receber confirmação/estorno por webhook validado e idempotente para registrar pagamentos automaticamente.
- Permitir copiar/compartilhar o link para o cliente pelos canais disponíveis. Envio automatizado por WhatsApp depende de integração e credenciais do canal; sem isso, o gestor pode disponibilizar o link para envio manual.
- Confirmar o provedor e suas credenciais no início da fase. Não se escolhe nem simula um processador sem acesso à conta/API real.

## Escopo da fase 10

Validar em ambiente de homologação com a mesma hospedagem, testar restauração do backup, revisar HTTPS e permissões, confirmar os fluxos críticos e publicar uma versão identificada. Automatização de implantação depende de integração segura com o provedor da hospedagem.
