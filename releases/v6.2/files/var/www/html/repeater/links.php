<?php
declare(strict_types=1);
require_once __DIR__ . '/auth.php';
function h(string $value): string { return htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); }
function defaults(): array {
    $links = [];
    for ($i=1; $i<=3; $i++) $links[] = ['id'=>"link{$i}",'enabled'=>false,'name'=>"Link {$i}",'frequency'=>'','audio_device'=>'','audio_card_id'=>'','audio_identity'=>'','cos_gpio'=>'','ptt_gpio'=>'','input_gain'=>50,'output_volume'=>50,'tot_seconds'=>100,'link_to_links'=>false,'link_to_network'=>true,'cos_active_low'=>false];
    return ['schema_version'=>1,'links'=>$links];
}
$config=defaults(); $saved=@file_get_contents('/etc/repeater/links.json'); $decoded=is_string($saved)?json_decode($saved,true):null;
if(is_array($decoded)&&isset($decoded['links'])&&is_array($decoded['links'])&&count($decoded['links'])===3) foreach($decoded['links'] as $index=>$link) if(is_array($link)) $config['links'][$index]=array_replace($config['links'][$index],$link);
$logged=is_logged_in();
$requestedTab = $_GET['tab'] ?? 'link1';
if (!in_array($requestedTab, ['master', 'link1', 'link2', 'link3'], true)) $requestedTab = 'link1';
$embedded = isset($_GET['embed']) && $_GET['embed'] === '1';
?>
<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>ProtoRadio | MultiLink Lab</title><style>
body{margin:0;background:#e9eef3;color:#1f2d3d;font-family:'Segoe UI',Arial,sans-serif}.top{background:#101820;color:#fff;padding:18px 4vw}.top a{color:#62b5ff;text-decoration:none}.wrap{max-width:1120px;margin:24px auto;padding:0 18px}.embedded{background:transparent}.embedded-wrap{max-width:none;margin:0;padding:0}.notice{border-left:4px solid #f0a500;background:#fff5d8;padding:13px 16px;margin-bottom:18px}.ok{border-color:#148943;background:#e6f7ec}.tabs{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:12px}.tabs button,.tabs a{border:0;background:#32465a;color:#fff;padding:11px 16px;cursor:pointer;text-decoration:none;font-size:13px}.tabs button.active,.tabs a.active{background:#1479c9}.panel{background:#fff;padding:20px;box-shadow:0 1px 4px #0002}.embedded .panel{box-shadow:none;padding:4px}.grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px}.field{display:flex;flex-direction:column;gap:6px}.field input,.field select{padding:10px;border:1px solid #b8c4d0;border-radius:3px}.switch{display:flex;align-items:center;gap:8px;min-height:40px}.actions{display:flex;gap:12px;align-items:center;flex-wrap:wrap;margin:18px 0}.save,.reload{background:#148943;color:#fff;border:0;padding:12px 18px;cursor:pointer;font-family:inherit}.reload{background:#1479c9}.muted,.status{color:#536373;font-size:13px}.hardware{background:#f1f6fa;border-left:4px solid #1479c9;padding:12px;margin:14px 0}@media(max-width:760px){.grid{grid-template-columns:1fr}.wrap{padding:0 10px}.embedded-wrap{padding:0}}
</style></head><body class="<?= $embedded ? 'embedded' : '' ?>">
<?php if (!$embedded): ?><header class="top"><strong>PROTORADIO</strong> &middot; Configurações <span style="float:right"><a href="index.php">Voltar ao painel</a></span></header><?php endif; ?><main class="wrap<?= $embedded ? ' embedded-wrap' : '' ?>">
<?php if (!$embedded): ?><div class="notice"><strong>MultiLink nativo:</strong> um Link marcado para ativação e configurado com USB, COS e PTT passa a retransmitir pelo SvxLink junto do Master.</div><?php endif; ?>
<?php if(($_GET['erro'] ?? '') === 'senha'): ?><div class="notice"><strong>Senha do painel incorreta.</strong> Nada foi salvo.</div><?php endif; ?>
<?php if(isset($_GET['ok'])): ?><div class="notice ok">Configuração aplicada. Apenas Links marcados para ativação, com USB, COS e PTT definidos, entram no roteamento.</div><?php endif; ?>
<?php if (!$embedded): ?><div class="tabs"><a href="index.php?page=<?=$logged?'apply':'config'?>">REPETIDOR MASTER</a><?php for($i=1;$i<=3;$i++): ?><button class="<?=$requestedTab === 'link'.$i ? 'active' : ''?>" data-tab="link<?= $i ?>">LINK <?= $i ?></button><?php endfor; ?></div><?php endif; ?>
<section class="panel" id="master"><h2>Repetidor Master</h2><p>Selecione a USB que pertence ao rádio principal. O sistema grava a porta física da USB e a resolve novamente a cada inicialização, mesmo se o ALSA trocar o número da placa.</p><div class="hardware" id="master-card">Lendo a interface de áudio atual...</div><div class="hardware"><strong>GPIOs reservados:</strong> COS, PTT e cooler do Master não aparecerão nos menus dos Links.</div><?php if(isset($_GET['master_ok'])): ?><div class="notice ok">Placa do Master salva e SvxLink reiniciado com a seleção escolhida.</div><?php elseif(isset($_GET['master_error'])): ?><div class="notice">Não foi possível aplicar a placa do Master. Confira a senha e se a USB continua conectada.</div><?php endif; ?><?php if($logged): ?><form action="master-audio-save.php" method="post" id="master-audio-form"><input type="hidden" id="master_audio_label" name="master_audio_label"><div class="grid"><label class="field">Placa USB do Master<select required id="master_audio_identity" name="master_audio_identity"><option value="">Selecionar placa...</option></select></label><label class="field">Confirme a senha do painel<input required type="password" name="confirm_pass" autocomplete="current-password"></label></div><div class="actions"><button class="save" type="submit">SALVAR PLACA DO MASTER</button></div></form><?php else: ?><p class="muted">Entre nas Configurações para fixar a placa do Master.</p><?php endif; ?><div class="actions"><button type="button" class="reload" id="reload-hardware">ATUALIZAR PLACAS E GPIOs</button><span class="status" id="hardware-status">Aguardando leitura...</span></div></section>
<form action="links-save.php" method="post" id="links-form"><input type="hidden" name="embedded" value="<?= $embedded ? '1' : '0' ?>"><input type="hidden" id="return-tab" name="return_tab" value="<?= h($requestedTab) ?>">
<?php foreach($config['links'] as $position=>$link): $number=$position+1; ?><section class="panel link-panel" id="link<?= $number ?>" hidden><h2>Link <?= $number ?></h2><input type="hidden" name="links[<?= $position ?>][id]" value="link<?= $number ?>"><input type="hidden" class="audio-id" name="links[<?= $position ?>][audio_card_id]" value="<?=h((string)$link['audio_card_id'])?>"><input type="hidden" class="audio-device" name="links[<?= $position ?>][audio_device]" value="<?=h((string)$link['audio_device'])?>"><input type="hidden" class="audio-identity" name="links[<?= $position ?>][audio_identity]" value="<?=h((string)$link['audio_identity'])?>"><div class="grid">
<label class="switch"><input type="checkbox" name="links[<?= $position ?>][enabled]" value="1" <?=!empty($link['enabled'])?'checked':''?>> Link <?= $number ?> ativo (transmite e recebe)</label><label class="field">Nome do Link<input name="links[<?= $position ?>][name]" maxlength="32" value="<?=h((string)$link['name'])?>"></label><label class="field">Frequência / descrição<input name="links[<?= $position ?>][frequency]" maxlength="24" value="<?=h((string)$link['frequency'])?>" placeholder="Ex.: VHF 146.000"></label>
<label class="field">Placa de áudio USB<select class="audio-select" data-current="<?=h((string)$link['audio_identity'])?>"><option value="">Nenhuma placa selecionada</option></select><span class="muted">O caminho USB identifica a placa mesmo se o número ALSA mudar.</span></label><label class="field">GPIO COS<select class="gpio-select" name="links[<?= $position ?>][cos_gpio]" data-current="<?=h((string)$link['cos_gpio'])?>"><option value="">Selecionar depois</option></select><span class="muted pin-note"></span></label><label class="field">GPIO PTT<select class="gpio-select" name="links[<?= $position ?>][ptt_gpio]" data-current="<?=h((string)$link['ptt_gpio'])?>"><option value="">Selecionar depois</option></select><span class="muted pin-note"></span></label>
<label class="switch"><input type="checkbox" name="links[<?= $position ?>][cos_active_low]" value="1" <?=!empty($link['cos_active_low'])?'checked':''?>> COS ativo em 0 V (deixe desmarcado: 3,3 V = recebendo)</label><span class="muted" style="grid-column:2/-1">PTT: o pino vai a 3,3 V para transmitir (fixo, para nunca transmitir durante o boot). Só aparecem pinos que ficam em 0 V no boot.</span>
<label class="field">Ganho de entrada<input type="range" min="0" max="100" name="links[<?= $position ?>][input_gain]" value="<?=h((string)$link['input_gain'])?>"></label><label class="field">Volume de saída<input type="range" min="0" max="100" name="links[<?= $position ?>][output_volume]" value="<?=h((string)$link['output_volume'])?>"></label><label class="field">TOT (segundos)<input type="number" min="10" max="600" name="links[<?= $position ?>][tot_seconds]" value="<?=h((string)$link['tot_seconds'])?>"></label>
<span class="muted" style="grid-column:1/-1">O Master e o Link sempre se ouvem: o que o Master recebe sai no Link, e o que o Link recebe sai no Master. O Link não transmite beep nem identificação.</span><label class="switch"><input type="checkbox" name="links[<?= $position ?>][link_to_links]" value="1" <?=!empty($link['link_to_links'])?'checked':''?>> Repassar também para os outros Links (vale entre Links que tenham esta opção marcada)</label><label class="switch"><input type="checkbox" name="links[<?= $position ?>][link_to_network]" value="1" <?=!empty($link['link_to_network'])?'checked':''?>> Repassar para a rede (refletor/aplicativo)</label>
</div></section><?php endforeach; ?>
<section class="panel link-panel" id="save" hidden><h2>Salvar e aplicar Links</h2><p class="muted">Salva os 3 Links de uma vez. O SvxLink reinicia e os Links marcados como ativos passam a transmitir.</p><?php if($logged): ?><label class="field" style="max-width:380px">Confirme a senha do painel<input type="password" required name="confirm_pass" autocomplete="current-password"></label><div class="actions"><button class="save" type="submit" id="save-links" disabled>SALVAR E APLICAR LINKS</button><span class="status" id="save-status"></span></div><?php else: ?><p>Para alterar, <a href="login.php?next=links.php">entre com a senha do painel</a>. A visualização permanece liberada.</p><?php endif; ?></section></form></main>
<script>
const $=id=>document.getElementById(id),all=s=>[...document.querySelectorAll(s)];
const tabs=all('[data-tab]'),panels=all('.panel'),pins=all('.gpio-select'),audios=all('.audio-select'),form=$('links-form');
let hardware=null;
function show(tab){panels.forEach(p=>p.hidden=p.id!==tab&&!(p.id==='save'&&tab.startsWith('link')));tabs.forEach(b=>b.classList.toggle('active',b.dataset.tab===tab));if(tab.startsWith('link'))$('return-tab').value=tab;}
tabs.forEach(b=>b.addEventListener('click',()=>show(b.dataset.tab)));
// O painel principal troca de aba sem recarregar, para nao perder escolhas ainda nao salvas.
addEventListener('message',e=>{if(e.origin===location.origin&&e.data&&/^link[123]$/.test(e.data.linkTab))show(e.data.linkTab);});
function option(select,value,label,selected){const el=new Option(label,value,false,selected);select.add(el);return el;}
const cardKey=c=>c.identity||('alsa:'+c.id+':'+c.number);
// Cada menu mostra so o que esta livre: o que e do Master ou de outro Link some.
function draw(){
 pins.forEach(select=>{const taken=new Set(pins.filter(o=>o!==select).map(o=>o.dataset.current).filter(Boolean));const current=select.dataset.current;
  select.innerHTML='';option(select,'','Selecionar depois',!current);
  hardware.gpio_choices.filter(g=>!taken.has(g.value)).forEach(g=>option(select,g.value,g.label,g.value===current));});
 const masterKey=(hardware.assigned_audio||{}).master||'';
 audios.forEach(select=>{const taken=new Set(audios.filter(o=>o!==select).map(o=>o.dataset.current).filter(Boolean));if(masterKey)taken.add(masterKey);const current=select.dataset.current,box=select.closest('.link-panel');
  select.innerHTML='';option(select,'','Nenhuma placa selecionada',!current);let found=!current;
  hardware.cards.filter(c=>c.is_usb&&!taken.has(cardKey(c))).forEach(c=>{const key=cardKey(c);if(key===current)found=true;const el=option(select,key,'card '+c.number+' / '+c.id+' - '+c.label+(c.has_capture&&c.has_playback?'':' (verificar entrada e saída)'),key===current);el.dataset.id=c.id;el.dataset.device=c.device;});
  if(!found){const el=option(select,current,'Placa gravada, não conectada agora',true);el.dataset.id=box.querySelector('.audio-id').value;el.dataset.device=box.querySelector('.audio-device').value;}
  const chosen=select.options[select.selectedIndex];
  box.querySelector('.audio-id').value=chosen.dataset.id||'';box.querySelector('.audio-device').value=chosen.dataset.device||'';box.querySelector('.audio-identity').value=chosen.value;});
}
// Na chegada da leitura: descarta valor que nao vale mais (pino proibido, do Master, repetido; placa do Master ou repetida).
function clean(){
 const valid=new Set(hardware.gpio_choices.map(g=>g.value)),seen=new Set();
 pins.forEach(s=>{const v=s.dataset.current;if(v&&(!valid.has(v)||seen.has(v))){s.dataset.current='';s.parentElement.querySelector('.pin-note').textContent='O pino gravado antes (GPIO '+v+') não pode ser usado. Escolha outro.';}else if(v)seen.add(v);});
 const cards=new Set([(hardware.assigned_audio||{}).master].filter(Boolean));
 audios.forEach(s=>{const v=s.dataset.current;if(v&&cards.has(v))s.dataset.current='';else if(v)cards.add(v);});
}
pins.concat(audios).forEach(s=>s.addEventListener('change',()=>{s.dataset.current=s.value;const note=s.parentElement.querySelector('.pin-note');if(note)note.textContent='';if(hardware)draw();}));
function drawMaster(data){
 const master=data.master&&data.master.card,info=$('master-card');info.textContent=master?'Master em uso: card '+master.number+' / '+master.id+' - '+master.label:'Master: a placa configurada ainda não foi localizada.';
 const select=$('master_audio_identity');if(!select)return;
 const current=master&&master.identity||'';select.innerHTML='';option(select,'','Selecionar placa...',!current);
 data.cards.filter(c=>c.is_usb&&c.has_capture&&c.has_playback&&c.identity.startsWith('/dev/snd/by-path/')).forEach(c=>{const text='card '+c.number+' / '+c.id+' - '+c.label;option(select,c.identity,text,c.identity===current).dataset.label=text;});
 select.onchange=()=>{$('master_audio_label').value=select.options[select.selectedIndex].dataset.label||'';};select.onchange();
}
function refreshHardware(){
 const state=$('hardware-status'),save=$('save-links'),status=$('save-status');state.textContent='Procurando placas e pinos...';
 return fetch('hardware-scan.php',{cache:'no-store'}).then(r=>r.json()).then(data=>{if(data.error)throw new Error(data.error);hardware=data;clean();draw();drawMaster(data);if(save)save.disabled=false;if(status)status.textContent='';state.textContent='Placas e pinos atualizados.';})
 .catch(error=>{state.textContent='Falha na leitura: '+error.message;if(status)status.textContent='Não consegui ler as placas e os pinos. Recarregue a página antes de salvar.';});
}
function problem(){
 for(const panel of all('.link-panel')){const box=panel.querySelector('input[name$="[enabled]"]');if(!box||!box.checked)continue;
  const missing=[];if(!panel.querySelector('.audio-select').value)missing.push('placa USB');if(!panel.querySelector('select[name$="[cos_gpio]"]').value)missing.push('pino COS');if(!panel.querySelector('select[name$="[ptt_gpio]"]').value)missing.push('pino PTT');
  if(missing.length)return 'LINK '+panel.id.slice(4)+' está marcado como ativo, mas falta escolher: '+missing.join(', ')+'. Complete ou desmarque. Nada foi salvo.';}
 return '';
}
form.addEventListener('submit',async event=>{
 event.preventDefault();const save=$('save-links'),status=$('save-status');if(!save||!hardware)return;
 const wrong=problem();if(wrong){status.textContent=wrong;return;}
 save.disabled=true;status.textContent='Salvando e reiniciando o SvxLink...';
 try{const res=await fetch('links-save.php',{method:'POST',body:new FormData(form),headers:{'X-Requested-With':'fetch'}});
  if(res.redirected)throw new Error('sua sessão expirou. Entre de novo no painel.');
  const data=await res.json();status.textContent=data.message;if(data.ok)form.elements.confirm_pass.value='';
 }catch(error){status.textContent='Não foi possível salvar: '+error.message;}
 save.disabled=false;
});
$('reload-hardware').addEventListener('click',refreshHardware);show(<?=json_encode($requestedTab)?>);refreshHardware();
</script>
</body></html>
