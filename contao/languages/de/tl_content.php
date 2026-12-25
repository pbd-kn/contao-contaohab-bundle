<?php

$GLOBALS['TL_LANG']['tl_content']['coh_ki_service_tier'] = ['OpenAI-Verarbeitungstarif', 'Gilt für Planung und Auswertung. Verfügbarkeit und Kosten hängen von Modell und Projekt ab. Flex kann das Zeitlimit überschreiten.'];
$GLOBALS['TL_LANG']['tl_content']['coh_ki_service_tiers'] = [
    'auto' => 'auto – Projekteinstellung',
    'default' => 'default – Standard',
    'flex' => 'flex – Günstiger, variable Wartezeit',
    'fast' => 'fast – Schneller gegen Aufpreis',
    'ultrafast' => 'ultrafast – Nur mit Freischaltung',
    'scale' => 'scale – Scale Tier',
    'priority' => 'priority – Entspricht fast',
];

$GLOBALS['TL_LANG']['tl_content']['coh_ki_model_legend'] = 'KI-Modell und Anfragen';
$GLOBALS['TL_LANG']['tl_content']['coh_ki_chat_legend'] = 'Fragen und Gesprächsverlauf';
$GLOBALS['TL_LANG']['tl_content']['coh_ki_test_mode'] = ['KI-Testmodus', 'Zeigt den Messplan und die Raspberry-Ergebnisse an und führt die Abfrage und KI-Auswertung erst nach Bestätigung aus.'];
$GLOBALS['TL_LANG']['tl_content']['coh_ki_model'] = ['OpenAI-Modell', 'Modellkennung für dieses Element. Leer lassen, um OPENAI_MODEL vom Server zu verwenden. Hier keinen API-Schlüssel eintragen.'];
$GLOBALS['TL_LANG']['tl_content']['coh_ki_timeout'] = ['Zeitlimit in Sekunden', 'Maximale Dauer je OpenAI-Anfrage (5–300 Sekunden).'];
$GLOBALS['TL_LANG']['tl_content']['coh_ki_plan_tokens'] = ['Ausgabetokens für den Messplan', 'Obergrenze für die Planung (256–32.000 Tokens).'];
$GLOBALS['TL_LANG']['tl_content']['coh_ki_summary_tokens'] = ['Ausgabetokens für die Auswertung', 'Obergrenze für die sprachliche Auswertung (128–16.000 Tokens).'];
$GLOBALS['TL_LANG']['tl_content']['coh_ki_retries'] = ['Korrekturversuche', 'Zusätzliche Anfragen bei ungültigen Messplänen (0–5). Jeder Versuch kann Kosten verursachen.'];
$GLOBALS['TL_LANG']['tl_content']['coh_ki_question_length'] = ['Maximale Fragelänge', 'Zeichen pro Frage (1–10.000).'];
$GLOBALS['TL_LANG']['tl_content']['coh_ki_turns'] = ['Gesprächsrunden', 'Anzahl gespeicherter Fragen mit Antworten (1–30). Längere Verläufe können die API-Kosten erhöhen.'];
$GLOBALS['TL_LANG']['tl_content']['coh_ki_context_length'] = ['Kontextlänge je Antwort', 'Maximale Anzahl Zeichen je früherer Antwort für Folgefragen (1–5.000). Die Anzeige bleibt vollständig.'];
$GLOBALS['TL_LANG']['tl_content']['coh_ki_idle_minutes'] = ['Verlauf behalten (Minuten)', 'Inaktivität bis zum Verwerfen des Verlaufs (1–1.440 Minuten). Die Sitzung kann früher enden.'];
$GLOBALS['TL_LANG']['tl_content']['coh_ki_approval_minutes'] = ['Freigabefrist (Minuten)', 'Gültigkeit der aktuellen Vorschau und Auswertung (1–60 Minuten), höchstens bis zum Gesprächsende.'];

$GLOBALS['TL_LANG']['tl_content']['coh_history_default_unit'] = [
    'Standardzeitraum',
    'Startansicht des History-Diagramms. Eine Auswahl im Frontend hat Vorrang.',
];
$GLOBALS['TL_LANG']['tl_content']['coh_history_units'] = [
    'day' => 'Tag',
    'week' => 'Woche',
    'month' => 'Monat',
    'year' => 'Jahr',
];

$GLOBALS['TL_LANG']['tl_content']['km271_legend'] = 'Buderus KM271';
$GLOBALS['TL_LANG']['tl_content']['coh_modbus_write'] = [
    'Modbus-Schreibdialog aktivieren',
    'Erlaubt angemeldeten Frontend-Mitgliedern, freigegebene Einstellungen der ausgewählten IQBox-/Wechselrichtersensoren nach Vorschau und Bestätigung zu schreiben.',
];
$GLOBALS['TL_LANG']['tl_content']['coh_km271_write_preview'] = [
    'KM271-Schreibdialog aktivieren',
    'Kennzeichnet freigegebene Werte mit einem Bleistift und ermöglicht Prüfung und bestätigtes Schreiben im Dialog.',
];
