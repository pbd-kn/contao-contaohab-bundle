<?php

$GLOBALS['TL_LANG']['tl_content']['coh_ki_service_tier'] = ['OpenAI service tier', 'Applies to planning and summaries. Availability and prices depend on the model and project. Flex may exceed the timeout.'];
$GLOBALS['TL_LANG']['tl_content']['coh_ki_service_tiers'] = [
    'auto' => 'auto – Project setting',
    'default' => 'default – Standard',
    'flex' => 'flex – Lower cost, variable wait',
    'fast' => 'fast – Faster at extra cost',
    'ultrafast' => 'ultrafast – Requires special access',
    'scale' => 'scale – Scale Tier',
    'priority' => 'priority – Alias for fast',
];

$GLOBALS['TL_LANG']['tl_content']['coh_ki_model_legend'] = 'AI model and requests';
$GLOBALS['TL_LANG']['tl_content']['coh_ki_chat_legend'] = 'Questions and conversation history';
$GLOBALS['TL_LANG']['tl_content']['coh_ki_test_mode'] = ['AI test mode', 'Shows the measurement plan and Raspberry results and requires confirmation for the query and AI summary.'];
$GLOBALS['TL_LANG']['tl_content']['coh_ki_model'] = ['OpenAI model', 'Model ID for this element. Leave blank to use OPENAI_MODEL from the server. Do not enter an API key here.'];
$GLOBALS['TL_LANG']['tl_content']['coh_ki_timeout'] = ['Timeout in seconds', 'Maximum duration of each OpenAI request (5–300 seconds).'];
$GLOBALS['TL_LANG']['tl_content']['coh_ki_plan_tokens'] = ['Output tokens for the measurement plan', 'Maximum tokens for planning (256–32,000).'];
$GLOBALS['TL_LANG']['tl_content']['coh_ki_summary_tokens'] = ['Output tokens for the summary', 'Maximum tokens for the written summary (128–16,000).'];
$GLOBALS['TL_LANG']['tl_content']['coh_ki_retries'] = ['Correction attempts', 'Additional requests for invalid measurement plans (0–5). Each attempt may incur charges.'];
$GLOBALS['TL_LANG']['tl_content']['coh_ki_question_length'] = ['Maximum question length', 'Characters per question (1–10,000).'];
$GLOBALS['TL_LANG']['tl_content']['coh_ki_turns'] = ['Conversation turns', 'Number of questions and answers retained (1–30). Longer histories may increase API costs.'];
$GLOBALS['TL_LANG']['tl_content']['coh_ki_context_length'] = ['Context length per response', 'Maximum characters from each earlier response sent for follow-up questions (1–5,000). Displayed answers remain complete.'];
$GLOBALS['TL_LANG']['tl_content']['coh_ki_idle_minutes'] = ['History retention (minutes)', 'Idle time before conversation history expires (1–1,440 minutes). The session may end earlier.'];
$GLOBALS['TL_LANG']['tl_content']['coh_ki_approval_minutes'] = ['Approval period (minutes)', 'Validity of the current preview and summary request (1–60 minutes), limited to the conversation lifetime.'];

$GLOBALS['TL_LANG']['tl_content']['coh_history_default_unit'] = [
    'Default period',
    'Initial view of the history chart. A selection in the frontend takes precedence.',
];
$GLOBALS['TL_LANG']['tl_content']['coh_history_units'] = [
    'day' => 'Day',
    'week' => 'Week',
    'month' => 'Month',
    'year' => 'Year',
];

$GLOBALS['TL_LANG']['tl_content']['km271_legend'] = 'Buderus KM271';
$GLOBALS['TL_LANG']['tl_content']['coh_modbus_write'] = [
    'Enable Modbus write dialog',
    'Allows logged-in frontend members to preview and confirm changes to permitted settings of the selected IQBox/inverter sensors.',
];
$GLOBALS['TL_LANG']['tl_content']['coh_km271_write_preview'] = [
    'Enable KM271 write dialog',
    'Marks enabled values with a pencil and provides preview and confirmed writing in a dialog.',
];
