# Polling auf dem Raspberry prüfen

Im Bundle-Verzeichnis unter PowerShell ausführen

```powershell
& .\tools\Monitor-Raspberry.ps1 | Tee-Object -FilePath "$env:TEMP\coh-poll-$(Get-Date -Format yyyyMMdd-HHmmss).txt"
```

Das Skript verbindet sich mit `peter@192.168.178.49` über den Schlüssel
`C:/Users/pbd/.ssh/id_ed25519_codex_raspi`. Der Schlüssel bleibt außerhalb
des Projekts. Die Verbindung erfordert Zugriff auf das lokale Netzwerk und
Leserechte über `sudo -n mariadb` für die Datenbank `co5_solar`.
Die SSH-Konfiguration ersetzt keine Ausführungsfreigabe der Arbeitsumgebung.

Die Prüfung läuft in einer SSH-Sitzung. Sie erfasst einen Ausgangsstand
und 60 weitere Stichproben im Minutenabstand. Erst `END 60` bestätigt
den Abschluss. Ein Abbruch der Verbindung beendet die Messreihe.

Jeder Block enthält Raspberry-Zeit, Unixzeit, Status von `collect.service`,
globales Intervall in Minuten und pro Sensor folgende Spalten

1. Geräte-ID
2. Geräteintervall in Sekunden, bei 0 gilt das globale Intervall
3. Ruhezeit oder Bindestrich
4. Interne Sensor-ID
5. H für aktivierte Historie oder C für aktuellen Wert
6. Speicherverfahren der Historie
7. Unixzeit des jüngsten Datensatzes nach ID, bei fehlendem Eintrag 0

Ein neuer Zeitstempel zeigt eine Aktualisierung. Bei JSON und aktuellen
Werten kann dieselbe Zeile überschrieben werden. Bei unveränderten
Historienwerten hängt die Speicherung vom Kontrollintervall ab.
Stichproben können mehrere Aktualisierungen zusammenfassen. Die zuletzt
protokollierte Iteration kann in mehreren Blöcken dieselbe sein.
