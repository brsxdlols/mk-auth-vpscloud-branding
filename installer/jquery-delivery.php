<?php

/* Version the native jQuery URL in the HTML response, never in protected files. */
function vpscloudJqueryDeliveryConfig($version)
{
    if (!preg_match('/^[a-zA-Z0-9_-]+$/D', $version)) {
        throw new RuntimeException('Versao invalida para o jQuery nativo.');
    }
    return "# VPSCLOUD NATIVE JQUERY DELIVERY\n"
        . "<LocationMatch \"^/admin/login[.]hhvm$\">\n"
        . "    AddOutputFilterByType SUBSTITUTE text/html\n"
        . "    Substitute 's|src=\"scripts/jquery.js\"|src=\"scripts/jquery.js?v=$version\"|n'\n"
        . "</LocationMatch>\n";
}

function vpscloudApacheCommand($command)
{
    $output = [];
    exec($command . ' 2>&1', $output, $status);
    if ($status !== 0) {
        throw new RuntimeException('Falha na configuracao Apache: ' . implode("\n", $output));
    }
}

function installNativeJqueryDelivery($snapshot)
{
    $jquery = '/opt/mk-auth/admin/scripts/jquery.js';
    $available = '/etc/apache2/conf-available/vpscloud-login-jquery-version.conf';
    $enabled = '/etc/apache2/conf-enabled/vpscloud-login-jquery-version.conf';
    $module = '/etc/apache2/mods-enabled/substitute.load';
    if (!function_exists('exec') || !is_file($jquery)) {
        throw new RuntimeException('Nao foi possivel configurar a entrega do jQuery nativo.');
    }
    foreach (['apache2ctl', 'a2enmod', 'a2dismod', 'a2enconf', 'a2disconf'] as $command) {
        if (!is_executable('/usr/sbin/' . $command)) {
            throw new RuntimeException('Comando Apache ausente: ' . $command);
        }
    }
    $hash = hash_file('sha256', $jquery);
    if ($hash === false) throw new RuntimeException('Falha ao conferir o jQuery nativo.');
    $configuration = vpscloudJqueryDeliveryConfig('vpscloud-jq-' . substr($hash, 0, 12));
    $previous = is_file($available) ? file_get_contents($available) : null;
    if ($previous === false) throw new RuntimeException('Falha ao ler configuracao Apache anterior.');
    $hadEnabled = file_exists($enabled) || is_link($enabled);
    $hadModule = file_exists($module) || is_link($module);
    if ($previous === $configuration && $hadEnabled && $hadModule) {
        vpscloudApacheCommand('/usr/sbin/apache2ctl configtest');
        return;
    }
    if ($previous !== null && !copy($available, $snapshot . '/vpscloud-login-jquery-version.conf')) {
        throw new RuntimeException('Falha ao criar backup da configuracao de entrega do jQuery.');
    }
    $state = json_encode(['had_configuration' => $previous !== null,
        'had_enabled' => $hadEnabled, 'had_module' => $hadModule]);
    if (file_put_contents($snapshot . '/jquery-delivery-state.json', $state . "\n") === false) {
        throw new RuntimeException('Falha ao registrar estado anterior do Apache.');
    }
    try {
        if (file_put_contents($available, $configuration) === false || !chmod($available, 0644)) {
            throw new RuntimeException('Falha ao salvar configuracao de entrega do jQuery.');
        }
        vpscloudApacheCommand('/usr/sbin/a2enmod substitute');
        vpscloudApacheCommand('/usr/sbin/a2enconf vpscloud-login-jquery-version');
        vpscloudApacheCommand('/usr/sbin/apache2ctl configtest');
        vpscloudApacheCommand('/usr/sbin/apache2ctl graceful');
    } catch (Throwable $error) {
        // Restore the prior state before any attempt to reload the old config.
        try {
            if ($previous !== null) {
                if (file_put_contents($available, $previous) === false) {
                    throw new RuntimeException('Falha ao restaurar configuracao anterior.');
                }
            }
            if (!$hadEnabled) vpscloudApacheCommand('/usr/sbin/a2disconf vpscloud-login-jquery-version');
            if ($previous === null && is_file($available) && !unlink($available)) {
                throw new RuntimeException('Falha ao remover configuracao incompleta.');
            }
            if (!$hadModule) vpscloudApacheCommand('/usr/sbin/a2dismod substitute');
            vpscloudApacheCommand('/usr/sbin/apache2ctl configtest');
            vpscloudApacheCommand('/usr/sbin/apache2ctl graceful');
        } catch (Throwable $restoreError) {
            throw new RuntimeException($error->getMessage() . ' Restauracao incompleta: '
                . $restoreError->getMessage() . ' Backup: ' . $snapshot);
        }
        throw $error;
    }
}
