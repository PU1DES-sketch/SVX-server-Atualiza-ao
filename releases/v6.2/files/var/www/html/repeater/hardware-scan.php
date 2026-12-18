<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');

$output = [];
$code = 1;
exec('sudo /usr/local/bin/repeater-multilink-hardware scan 2>&1', $output, $code);
if ($code !== 0) {
    http_response_code(503);
    echo json_encode(['error' => 'Nao foi possivel ler o hardware da repetidora.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$json = implode("\n", $output);
$hardware = json_decode($json, true);
if (json_last_error() !== JSON_ERROR_NONE) {
    http_response_code(503);
    echo json_encode(['error' => 'Leitura de hardware invalida.'], JSON_UNESCAPED_UNICODE);
    exit;
}

// Keep USB interfaces exclusive: the browser needs every saved assignment so
// it can hide Master/other Link cards from the current Link selector.
$assigned = [];
$masterConfig = json_decode((string)@file_get_contents('/etc/repeater/config.json'), true);
if (is_array($masterConfig) && !empty($masterConfig['master_audio_identity'])) {
    $assigned['master'] = (string)$masterConfig['master_audio_identity'];
}
if (empty($assigned['master']) && isset($hardware['master']['card']['identity'])) {
    $assigned['master'] = (string)$hardware['master']['card']['identity'];
}
$linksConfig = json_decode((string)@file_get_contents('/etc/repeater/links.json'), true);
if (is_array($linksConfig) && isset($linksConfig['links']) && is_array($linksConfig['links'])) {
    foreach ($linksConfig['links'] as $link) {
        if (is_array($link) && !empty($link['id']) && !empty($link['audio_identity'])) {
            $assigned[(string)$link['id']] = (string)$link['audio_identity'];
        }
    }
}
$hardware['assigned_audio'] = $assigned;
echo json_encode($hardware, JSON_UNESCAPED_UNICODE);
