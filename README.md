# MídiaTV Player 1.1 Beta
Aplicativo Android (7.0 ou superior), sem dependências externas além do WebView do sistema. Suporta Android TV e TV Box com WebView atualizado. Usa o mesmo MídiaTV 3.2.3 hospedado no Northflank. Não altera o painel web.

## Novidades 1.1
- Recuperação de carregamento inicial travado (60 s) e de WebView sem resposta (120 s).
- Retentativas ao recuperar a rede quando há erro de página; não reinicia a reprodução saudável.
- Sem zoom manual ou expansão de texto pelo sistema; preserva o dimensionamento da programação web, inclusive o ajuste sem cortes e as paredes de telas.
- Mantém o armazenamento e o pareamento dentro do aplicativo, sem limpar cache. A assinatura beta independente pode exigir reinstalar e parear novamente.

## Teste
1. Instale o APK assinado da compilação e abra o aplicativo uma vez.
2. Pareie o código de oito dígitos no painel. É um novo armazenamento de navegador, então a migração do Fully Kiosk exige parear uma vez novamente.
3. Configure a TV Box para permitir autostart, se existir. A tecla Voltar ou Menu abre as opções. Em uma TV dedicada, é possível selecionar o MídiaTV como app de tela inicial se o Android permitir. Para voltar ao launcher original, use as configurações do Android.
4. Teste reinício, desligamento total e retorno de energia; confirme imagem, vídeo, relógio, cache offline e retorno de rede. O APK não consegue ligar fisicamente a TV nem garantir abertura automática se o firmware bloquear ou a TV Box não religar após falta de energia.
5. Não desinstale o Fully Kiosk antes de validar o novo player.

A reprodução offline depende do cache persistente do player web e de WebView compatível. Nenhuma mídia está embutida no APK. O app não ignora certificados TLS nem abre sites externos.
## Compilação
SDK Android 34 + build-tools 34.0.0 e JDK 17; execute bash build.sh. O APK beta é assinado com chave de teste gerada na compilação; uma futura compilação independente pode exigir reinstalação. Para produção, definir uma chave de assinatura privada permanente, fora do repositório.

## Artefato beta
O APK assinado e seu SHA-256 são publicados nos artefatos da compilação GitHub Actions e na release de teste 1.1-beta, depois que a compilação e a verificação de assinatura passarem. O funcionamento real deve ser validado em TV Box.
