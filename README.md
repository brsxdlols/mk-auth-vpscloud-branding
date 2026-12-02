# MK-Auth VPS CLOUD

Tema de login com autenticação nativa do MK-Auth, senha visível pelo botão de olho e página de logout. Inclui rede arrastável, pause, foguete com turbo e fumaça, modo Galaxya, pouso e lançamento. Os efeitos de fundo ficam ocultos no mobile.

## Instalar ou atualizar somente o login

Execute como root no servidor MK-Auth:

```sh
curl -fsSL https://raw.githubusercontent.com/brsxdlols/mk-auth-vpscloud-branding/main/install.sh | sh -s -- --login-only
```

Atualize o navegador com Ctrl+F5. O Hotsite Provedor abre a raiz do domínio de cada sistema.

A versão `20261021-nativeprogress1` mantém o envio nativo do formulário, por clique ou Enter, com os campos de validação e token da própria página. Não busca outro formulário antes de entrar e não intercepta o envio para exigir JSON. O indicador visual “Verificando seu acesso” acompanha o envio nativo sem cancelar, atrasar ou repetir o POST. As mensagens de resultado continuam sendo as nativas do MK-Auth. O indicador é restaurado ao voltar pelo navegador e deixa de aparecer após 15 segundos se a navegação não ocorrer; esse prazo não cancela nem reenvia a autenticação. Isso corrige a etapa adicional que apresentava “Não foi possível atualizar o formulário de acesso” na versão instalada `20261008-freshvalidation1`.

O instalador preserva os scripts nativos de autenticação e cria backups em /opt/mk-auth/backups/vpscloud-branding/login-before-DATA. Configura um adaptador PHP em /var/www/vpscloud-auth-prepend.php e regras específicas para executar_login.hhvm e logout.hhvm em admin/.htaccess. Requer Apache/PHP com suporte a essas regras; usado anteriormente em consultoria.vpscloud.net.br. Correção aplicada em consultoria.vpscloud.net.br; arquivos publicados conferidos por HTTPS. O acesso completo com uma conta válida ainda precisa ser confirmado. Instalações com configuração de servidor diferente precisam validar login e logout após instalar.

## Central do Assinante

--central-only instala apenas o tema da Central e configura CPF como senha. Sem argumentos, o instalador altera login e Central. Use --login-only para manter a Central atual.

## Restaurar

Restaure os arquivos do backup para seus destinos: mk-auth.js e vpscloud-login.js em admin/scripts, vpscloud-login.css em admin/estilos, arquivos SVG em admin/img, .htaccess em admin e vpscloud-auth-prepend.php em /var/www. Caso não existisse adaptador anterior, remova o bloco BEGIN/END VPSCLOUD AUTH PRESENTATION do .htaccess para voltar ao comportamento nativo.

## Mensagens do instalador

Etapas concluidas aparecem em verde com `[OK]`; falhas aparecem em vermelho com `[ERRO]`. A mensagem final de sucesso so aparece se o instalador terminar sem erros. Se uma etapa falhar, as anteriores podem ja ter sido aplicadas; confira a mensagem e o backup indicado. Em logs sem terminal, os rotulos continuam visiveis sem codigos de cor. `NO_COLOR=1` desativa cores; `FORCE_COLOR=1` permite forca-las.

## Rodape no celular

A versao `20261112-mobilefooter1` compacta os espacamentos do login ate 767px e aproxima a tarja original do provedor do formulario, sem nome abaixo do logo e sem rodape fixo sobre o card. No celular, os links VPS CLOUD continuam dentro do card e nao se repetem na tarja. Telas muito baixas ou teclado aberto continuam permitindo rolagem. Desktop preservado.

A versao `20261112-mobilefit4` remove a barra de rolagem forcada pelo CSS nativo quando o conteudo cabe, zera as margens extras da identificacao no rodape e compacta telas de celular com ate 700px de altura. Nao oculta controles nem bloqueia a rolagem necessaria com teclado aberto, zoom ou tela muito baixa.

A versao `20261112-readable5` aumenta a legibilidade dos links, direitos autorais e tarja do provedor no celular, mantendo os links centralizados e o rodape no fim da tela.

## Entrega do jQuery por proxy/cache

O instalador do login tambem configura `/etc/apache2/conf-available/vpscloud-login-jquery-version.conf`, habilita `mod_substitute` e valida o Apache antes de recarrega-lo com `graceful`. Isso acrescenta uma versao derivada do SHA256 do proprio `admin/scripts/jquery.js` a sua referencia no HTML de `/admin/login.hhvm`, evitando reutilizar uma resposta antiga com erro do proxy para a URL sem versao. O arquivo jQuery, `login.hhvm`, `executar_login.hhvm`, a confirmacao humana e o envio nativo nao sao editados.

Requer o Apache Debian do MK-Auth e os comandos `apache2ctl`, `a2enmod`, `a2dismod`, `a2enconf` e `a2disconf`. Se essa configuracao falhar, a instalacao termina com `[ERRO]`; a configuracao Apache anterior e restaurada automaticamente quando possivel. As outras etapas da instalacao podem ja ter sido aplicadas. `--central-only` nao configura essa entrega.

O backup do login registra `jquery-delivery-state.json` e, quando existia, `vpscloud-login-jquery-version.conf`. Para reverter manualmente, consulte esse estado: restaure a configuracao anterior; se ela nao existia, desabilite somente `vpscloud-login-jquery-version` com `a2disconf`. Valide com `apache2ctl configtest` antes de `apache2ctl graceful`. O desinstalador do tema remove apenas o loader e preserva essa correcao de entrega do jQuery.
