# Read-only monitoring. Keep the private key outside this project.
$ErrorActionPreference = 'Stop'
$key = "$env:USERPROFILE/.ssh/id_ed25519_codex_raspi"
$target = 'peter@192.168.178.49'
$remote = @'
set -eu
start=$SECONDS
for i in $(seq 0 60); do
    delay=$((start+60*i-SECONDS))
    if [ "$delay" -gt 0 ]; then sleep "$delay"; fi
    echo "CHECK $i $(date '+%F %T %s') $(systemctl is-active collect.service)"
    sudo -n mariadb -BN co5_solar <<'SQL'
SELECT cfgID, cfgValue FROM tl_coh_cfgcollect WHERE cfgID='pollTime';
SELECT g.geraeteID, g.pollInterval,
       IF(g.pollQuietTime='1',CONCAT(g.pollQuietFrom,'-',g.pollQuietTo),'-'),
       s.id, IF(s.isHistory='1','H','C'), s.history,
       COALESCE((SELECT v.tstamp FROM tl_coh_sensorvalue v
                 WHERE v.sensor=s.id ORDER BY v.id DESC LIMIT 1),0)
FROM tl_coh_geraete g LEFT JOIN tl_coh_sensors s ON s.sensorSource=g.geraeteID
ORDER BY g.geraeteID,s.id;
SQL
    tail -n 100 /home/peter/coh/logs/sensor-collect.log | grep -Eo 'Abruf #[0-9]+ .*|Iteration: [0-9]+ [0-9.: ]+anz. sensor \([0-9]+\) Sleep \(Sekunden\): [0-9]+' | tail -1
    echo "END $i"
done
'@
$remote | ssh -i $key -o BatchMode=yes -o ConnectTimeout=10 -o ServerAliveInterval=20 $target "tr -d '\r' | bash -s"
if ($LASTEXITCODE -ne 0) { throw "SSH monitoring failed ($LASTEXITCODE)" }
