<!DOCTYPE html>
<html lang="en">
<head>
    <title><?php echo htmlspecialchars($pageTitle); ?> - Srishringarr</title>
    <?php include __DIR__ . '/../partials/head.php'; ?>
    <?php include __DIR__ . '/../partials/shadcn_styles.php'; ?>
    <style>
        .console-log {
            height: 360px;
            overflow-y: auto;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 14px;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        .chat-bubble {
            max-width: 82%;
            padding: 9px 13px;
            border-radius: 10px;
            font-size: 12.5px;
            line-height: 1.45;
            white-space: pre-wrap;
            word-break: break-word;
        }
        .chat-bubble-agent {
            align-self: flex-start;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            color: #0f172a;
        }
        .chat-bubble-user {
            align-self: flex-end;
            background: #0f172a;
            color: #ffffff;
        }
        .chat-bubble-sys {
            align-self: center;
            background: #f1f5f9;
            border: 1px solid #e2e8f0;
            color: #64748b;
            font-size: 11px;
            padding: 4px 10px;
            border-radius: 9999px;
        }
        .voice-pulse {
            width: 10px;
            height: 10px;
            border-radius: 9999px;
            background: #94a3b8;
            display: inline-block;
        }
        .voice-pulse.live {
            background: #16a34a;
            box-shadow: 0 0 0 4px rgba(22, 163, 74, 0.16);
        }
        .voice-pulse.connecting {
            background: #d97706;
        }
        .voice-table { table-layout: fixed; width: 100%; }
        .voice-table th, .voice-table td { vertical-align: top !important; padding: 10px 12px !important; }
        .provider-switch-btn {
            padding: 4px 10px; border-radius: 5px; font-size: 11.5px; font-weight: 500;
            cursor: pointer; border: none; background: transparent; color: #475569 !important; transition: all 0.12s ease;
        }
        .provider-switch-btn:hover { color: #0f172a !important; background: #f8fafc; }
        .provider-switch-btn.active { background: #0f172a !important; color: #ffffff !important; }
    </style>
</head>
<body class="bg-slate-50 font-sans text-slate-900">
    <?php
        $tab = $tab ?? 'console';
        $settings = $settings ?? [];
        $sarvamSettings = $sarvamSettings ?? [];
        $activeProvider = $activeProvider ?? 'elevenlabs';
        $sarvamSpeakers = $sarvamSpeakers ?? [];
        $sarvamLanguages = $sarvamLanguages ?? [];
        $stats = $stats ?? [];
        $calls = $calls ?? [];
        $appointments = $appointments ?? [];
        $recentLeads = $recentLeads ?? [];
        $webhookUrls = $webhookUrls ?? [];
        $toolToken = $toolToken ?? '';
        $preselectLead = $preselectLead ?? null;
        $isElReady = !empty($settings['elevenlabs_api_key']) && !empty($settings['elevenlabs_agent_id']);
        $isSarvamModelReady = !empty($sarvamSettings['sarvam_api_key']);
        $isSarvamSamvaadReady = ($isSarvamModelReady || !empty($sarvamSettings['sarvam_samvaad_api_key']))
            && !empty($sarvamSettings['sarvam_org_id']) && !empty($sarvamSettings['sarvam_workspace_id']) && !empty($sarvamSettings['sarvam_app_id']);
        $isReady = $activeProvider === 'sarvam' ? $isSarvamModelReady : $isElReady;
        $avgDur = (int)($stats['avg_duration'] ?? 0);
        $avgDurLabel = $avgDur >= 60 ? (intdiv($avgDur, 60) . 'm ' . sprintf('%02ds', $avgDur % 60)) : ($avgDur . 's');
    ?>
    <div class="flex min-h-screen">
        <?php include __DIR__ . '/../partials/sidebar.php'; ?>

        <div class="flex-1 flex flex-col min-w-0 overflow-hidden">
            <?php include __DIR__ . '/../partials/topbar.php'; ?>

            <main class="flex-1 overflow-y-auto p-5 lg:p-6">
                <div class="page-container">

                    <!-- Page Header -->
                    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 mb-5">
                        <div class="min-w-0">
                            <div class="flex items-center gap-2.5 flex-wrap">
                                <h1 class="text-xl font-semibold text-slate-900 tracking-tight">Voice AI Studio</h1>
                                <span class="shadcn-badge">
                                    <span class="status-dot <?php echo $isReady ? 'status-dot-ok' : 'status-dot-warn'; ?>"></span>
                                    <?php echo $isReady ? 'Tara Ready (In-Admin Control)' : 'API Setup Needed'; ?>
                                </span>
                            </div>
                            <p class="text-xs text-slate-500 mt-1">Test live voice/chat with Tara, play MP3 recordings, read transcripts, manage Vile Parle trials, and edit Tara's script — entirely inside <code>new_admin</code>.</p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            <!-- Hybrid Voice Provider Switcher -->
                            <div class="inline-flex items-center rounded-md border border-slate-200 bg-white p-0.5 gap-0.5" title="Switch active AI calling provider">
                                <button type="button" onclick="switchVoiceProvider('elevenlabs')" class="provider-switch-btn <?php echo $activeProvider === 'elevenlabs' ? 'active' : ''; ?>">
                                    ElevenLabs <span class="opacity-75">~₹9.3/m</span>
                                </button>
                                <button type="button" onclick="switchVoiceProvider('sarvam')" class="provider-switch-btn <?php echo $activeProvider === 'sarvam' ? 'active' : ''; ?>">
                                    Sarvam AI <span class="opacity-75">~₹3/m</span>
                                </button>
                            </div>
                            <a href="index.php?controller=leads" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm">
                                <i class="fa-solid fa-users"></i> Back to Leads CRM
                            </a>
                            <button type="button" id="btn-sync-calls-top" onclick="syncCallsFromElevenLabs(this)" class="shadcn-btn shadcn-btn-primary shadcn-btn-sm">
                                <i class="fa-solid fa-arrows-rotate"></i> Sync Calls &amp; Recordings
                            </button>
                        </div>
                    </div>

                    <!-- 4 KPI Cards (Unified Shadcn Slate) -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 mb-5">
                        <div class="shadcn-stat-card">
                            <div>
                                <p class="text-[11px] font-medium uppercase tracking-wider text-slate-500">Total AI Calls</p>
                                <p class="text-2xl font-semibold text-slate-900 mt-0.5"><?php echo number_format((int)($stats['calls_total'] ?? 0)); ?></p>
                                <p class="text-[11px] text-slate-500 mt-0.5">Avg length: <?php echo htmlspecialchars($avgDurLabel); ?></p>
                            </div>
                            <div class="shadcn-icon-box"><i class="fa-solid fa-phone-volume"></i></div>
                        </div>
                        <div class="shadcn-stat-card">
                            <div>
                                <p class="text-[11px] font-medium uppercase tracking-wider text-slate-500">MP3 Recordings</p>
                                <p class="text-2xl font-semibold text-slate-900 mt-0.5"><?php echo number_format((int)($stats['calls_with_audio'] ?? 0)); ?></p>
                                <p class="text-[11px] text-slate-500 mt-0.5">Private auth-protected storage</p>
                            </div>
                            <div class="shadcn-icon-box"><i class="fa-solid fa-headphones"></i></div>
                        </div>
                        <div class="shadcn-stat-card">
                            <div>
                                <p class="text-[11px] font-medium uppercase tracking-wider text-slate-500">Upcoming Trials</p>
                                <p class="text-2xl font-semibold text-slate-900 mt-0.5"><?php echo number_format((int)($stats['appts_upcoming'] ?? 0)); ?></p>
                                <p class="text-[11px] text-slate-500 mt-0.5"><?php echo (int)($stats['appts_completed'] ?? 0); ?> completed</p>
                            </div>
                            <div class="shadcn-icon-box"><i class="fa-solid fa-calendar-check"></i></div>
                        </div>
                        <div class="shadcn-stat-card">
                            <div>
                                <p class="text-[11px] font-medium uppercase tracking-wider text-slate-500">CRM Leads Ready</p>
                                <p class="text-2xl font-semibold text-slate-900 mt-0.5"><?php echo number_format((int)($stats['leads_total'] ?? 0)); ?></p>
                                <p class="text-[11px] text-slate-500 mt-0.5">Live SKU &amp; closed-Mon checks</p>
                            </div>
                            <div class="shadcn-icon-box"><i class="fa-solid fa-address-book"></i></div>
                        </div>
                    </div>

                    <!-- Navigation Tabs -->
                    <div class="shadcn-tabs mb-5">
                        <a href="index.php?controller=voice_ai&tab=console" class="shadcn-tab <?php echo $tab === 'console' ? 'active' : ''; ?>">
                            <i class="fa-solid fa-microphone-lines"></i> Live Test Console
                        </a>
                        <a href="index.php?controller=voice_ai&tab=todos" class="shadcn-tab <?php echo $tab === 'todos' ? 'active' : ''; ?>">
                            <i class="fa-solid fa-list-check"></i> AI To-Dos (<?php echo (int)($stats['todos_open'] ?? 0); ?>)
                        </a>
                        <a href="index.php?controller=voice_ai&tab=calls" class="shadcn-tab <?php echo $tab === 'calls' ? 'active' : ''; ?>">
                            <i class="fa-solid fa-wave-square"></i> Calls &amp; Recordings (<?php echo (int)($stats['calls_total'] ?? 0); ?>)
                        </a>
                        <a href="index.php?controller=voice_ai&tab=trials" class="shadcn-tab <?php echo $tab === 'trials' ? 'active' : ''; ?>">
                            <i class="fa-solid fa-calendar-days"></i> Booked Trials (<?php echo (int)($stats['appts_upcoming'] ?? 0); ?>)
                        </a>
                        <a href="index.php?controller=voice_ai&tab=script" class="shadcn-tab <?php echo $tab === 'script' ? 'active' : ''; ?>">
                            <i class="fa-solid fa-sliders"></i> Tara's Script &amp; Voice
                        </a>
                        <a href="index.php?controller=voice_ai&tab=settings" class="shadcn-tab <?php echo $tab === 'settings' ? 'active' : ''; ?>">
                            <i class="fa-solid fa-gear"></i> Phones &amp; Settings
                        </a>
                    </div>

                    <!-- ====================================================== -->
                    <!-- TAB 1: LIVE IN-ADMIN TEST CONSOLE (VOICE + TEXT CHAT)  -->
                    <!-- ====================================================== -->
                    <?php if ($tab === 'console'): ?>
                        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
                            <div class="lg:col-span-2 shadcn-card mb-0">
                                <div class="shadcn-card-header py-3">
                                    <div class="flex items-center gap-2.5">
                                        <span id="conn-pulse" class="voice-pulse"></span>
                                        <div>
                                            <h2 class="text-sm font-semibold text-slate-900">
                                                <?php echo $activeProvider === 'sarvam' ? 'Tara Live — Sarvam AI (Hinglish Voice + Gemini)' : 'Tara Live — ElevenLabs (Browser Mic Test)'; ?>
                                            </h2>
                                            <p id="conn-status-label" class="text-[11px] text-slate-500">
                                                <?php echo $activeProvider === 'sarvam'
                                                    ? ($isSarvamModelReady ? 'Sarvam Bulbul/Saaras + Gemini ready — record voice turn or type below.' : 'Add Sarvam API Key in Phones & Settings to enable Sarvam voice replies.')
                                                    : 'Browser mic simulator — to dial real +91 phones, link Exotel/Plivo SIP in Phones & Settings.'; ?>
                                            </p>
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <?php if ($activeProvider === 'sarvam'): ?>
                                            <button type="button" id="btn-sarvam-mic" onclick="toggleSarvamMic(this)" class="shadcn-btn shadcn-btn-primary shadcn-btn-sm">
                                                <i class="fa-solid fa-microphone"></i> Record Voice Turn
                                            </button>
                                            <button type="button" onclick="resetSarvamChat()" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm">Reset</button>
                                        <?php else: ?>
                                            <button type="button" id="btn-toggle-mute" onclick="toggleMicMute()" disabled class="shadcn-btn shadcn-btn-outline shadcn-btn-sm">
                                                <i class="fa-solid fa-microphone"></i> Mute
                                            </button>
                                            <button type="button" id="btn-start-voice" onclick="startConsoleSession(true)" class="shadcn-btn shadcn-btn-primary shadcn-btn-sm">
                                                <i class="fa-solid fa-headset"></i> Test on My Mic
                                            </button>
                                            <button type="button" id="btn-start-chat" onclick="startConsoleSession(false)" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm">
                                                <i class="fa-solid fa-comments"></i> Chat Only
                                            </button>
                                            <button type="button" id="btn-end-session" onclick="endConsoleSession()" disabled class="shadcn-btn shadcn-btn-outline shadcn-btn-sm">
                                                <i class="fa-solid fa-phone-slash"></i> End
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="shadcn-card-body space-y-3">
                                    <div id="console-log" class="console-log">
                                        <div class="chat-bubble chat-bubble-sys">
                                            Active Provider: <strong><?php echo $activeProvider === 'sarvam' ? 'Sarvam AI (~₹3–₹3.5/min)' : 'ElevenLabs (~₹9.3/min)'; ?></strong>.
                                            <?php echo $activeProvider === 'sarvam'
                                                ? 'Speak or type in English / Hindi / Hinglish / Marathi / Gujarati — Sarvam Saaras + Gemini + Bulbul replies with audio!'
                                                : 'Click <strong>Test on My Mic</strong> to test Tara on your own mic or <strong>Chat Only</strong> to type silently.'; ?>
                                        </div>
                                    </div>
                                    <audio id="sarvam-audio-player" class="hidden"></audio>
                                    <form onsubmit="event.preventDefault(); <?php echo $activeProvider === 'sarvam' ? 'sendSarvamText();' : 'sendConsoleText();'; ?>" class="flex gap-2">
                                        <input type="text" id="console-text-input" placeholder="Type a message to Tara (e.g. 'Check rent price and stock for lehenga FM5328')..." class="shadcn-input flex-1 text-xs h-9">
                                        <button type="submit" id="btn-send-text" class="shadcn-btn shadcn-btn-primary shadcn-btn-sm h-9 px-4">Send</button>
                                    </form>
                                </div>
                            </div>

                            <!-- Right Sidebar: Simulate Lead Context + Quick Prompts -->
                            <div class="space-y-4">
                                <div class="shadcn-card mb-0">
                                    <div class="shadcn-card-header py-3">
                                        <h3 class="text-sm font-semibold text-slate-900">Simulate Calling a Lead</h3>
                                    </div>
                                    <div class="shadcn-card-body space-y-2.5 text-xs">
                                        <p class="text-slate-500">Pick a real lead so Tara greets her with her name, SKU, and event date.</p>
                                        <select id="sim-lead-select" class="shadcn-select text-xs h-9">
                                            <option value="">-- Generic Inbound Caller --</option>
                                            <?php if ($preselectLead): ?>
                                                <option value="<?php echo (int)$preselectLead['id']; ?>" selected><?php echo htmlspecialchars($preselectLead['name'] . ' · ' . $preselectLead['phone'] . ($preselectLead['product_sku'] ? ' (' . $preselectLead['product_sku'] . ')' : '')); ?></option>
                                            <?php endif; ?>
                                            <?php foreach ($recentLeads as $rl): ?>
                                                <?php if ($preselectLead && (int)$rl['id'] === (int)$preselectLead['id']) continue; ?>
                                                <option value="<?php echo (int)$rl['id']; ?>"><?php echo htmlspecialchars($rl['name'] . ' · ' . $rl['phone'] . ($rl['product_sku'] ? ' (' . $rl['product_sku'] . ')' : '')); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <div class="text-[11px] text-slate-500 pt-1">
                                            After ending the session, click <strong>Sync Calls &amp; Recordings</strong> to pull the MP3 recording &amp; transcript straight into the <strong>Calls &amp; Recordings</strong> tab (webhooks also sync automatically on production).
                                        </div>
                                    </div>
                                </div>

                                <div class="shadcn-card mb-0">
                                    <div class="shadcn-card-header py-3">
                                        <h3 class="text-sm font-semibold text-slate-900">Quick Test Prompts</h3>
                                    </div>
                                    <div class="shadcn-card-body space-y-1.5">
                                        <button type="button" onclick="quickPrompt('Check rent price and stock for lehenga FM5328')" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm w-full justify-start text-left">Check SKU FM5328 price &amp; stock</button>
                                        <button type="button" onclick="quickPrompt('Can I book a Vile Parle studio trial for next Monday at 3 PM?')" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm w-full justify-start text-left">Test Closed-Monday Guard</button>
                                        <button type="button" onclick="quickPrompt('Haan mujhe bridal lehenga rent karna hai, Sangeet aur Wedding dono ke liye')" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm w-full justify-start text-left">Test Hinglish Conversation</button>
                                        <button type="button" onclick="quickPrompt('What is your Vile Parle studio address and timings?')" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm w-full justify-start text-left">Verify Showroom Address &amp; Hours</button>
                                    </div>
                                </div>
                            </div>
                        </div>

                    <!-- ====================================================== -->
                    <!-- TAB 1B: GEMINI AI ACTION TO-DOS                        -->
                    <!-- ====================================================== -->
                    <?php elseif ($tab === 'todos'): ?>
                        <div class="shadcn-card">
                            <div class="shadcn-card-header py-3">
                                <div>
                                    <h2 class="text-sm font-semibold text-slate-900">Gemini Auto-Generated To-Dos &amp; Next Steps</h2>
                                    <p class="text-[11px] text-slate-500">Created automatically from every AI call transcript — WhatsApp product options, quotes, video calls &amp; studio follow-ups.</p>
                                </div>
                                <button type="button" onclick="syncCallsFromElevenLabs(this)" class="shadcn-btn shadcn-btn-primary shadcn-btn-sm">
                                    <i class="fa-solid fa-sparkles"></i> Sync &amp; Generate To-Dos
                                </button>
                            </div>
                            <div class="p-4 space-y-2.5 text-xs">
                                <?php if (empty($todos)): ?>
                                    <div class="text-center py-8 text-slate-500">No AI To-Dos yet. Click <strong>Sync &amp; Generate To-Dos</strong> or run <strong>Refine with Gemini</strong> on any call in Calls &amp; Recordings.</div>
                                <?php else: ?>
                                    <?php foreach ($todos as $td): ?>
                                        <?php
                                            $tdDigits = preg_replace('/\D+/', '', (string)($td['lead_phone'] ?? ''));
                                            if (strlen($tdDigits) === 10) $tdDigits = '91' . $tdDigits;
                                            $tdWa = ($tdDigits !== '' && !empty($td['whatsapp_draft']))
                                                ? ('https://wa.me/' . $tdDigits . '?text=' . rawurlencode((string)$td['whatsapp_draft']))
                                                : '';
                                            $isDone = ($td['status'] ?? 'open') === 'done';
                                        ?>
                                        <div class="p-3.5 rounded-lg border border-slate-200 bg-white flex flex-col lg:flex-row lg:items-center justify-between gap-3 <?php echo $isDone ? 'opacity-60' : ''; ?>">
                                            <div class="min-w-0 space-y-1">
                                                <div class="flex flex-wrap items-center gap-1.5">
                                                    <span class="shadcn-badge uppercase"><?php echo htmlspecialchars((string)$td['action_type']); ?></span>
                                                    <span class="shadcn-badge"><?php echo htmlspecialchars((string)$td['priority']); ?> priority</span>
                                                    <?php if (!empty($td['due_date'])): ?><span class="text-[11px] text-slate-500">Due: <?php echo htmlspecialchars((string)$td['due_date']); ?></span><?php endif; ?>
                                                    <?php if ($isDone): ?><span class="shadcn-badge">Done</span><?php endif; ?>
                                                </div>
                                                <div class="font-semibold text-slate-900 <?php echo $isDone ? 'line-through' : ''; ?>"><?php echo htmlspecialchars((string)$td['title']); ?></div>
                                                <div class="text-[11px] text-slate-500">
                                                    Lead: <strong class="text-slate-700"><?php echo htmlspecialchars((string)($td['lead_name'] ?: 'Unlinked Caller')); ?></strong>
                                                    <?php if (!empty($td['lead_phone'])): ?> · <?php echo htmlspecialchars((string)$td['lead_phone']); ?><?php endif; ?>
                                                    <?php if (!empty($td['lead_location'])): ?> · <?php echo htmlspecialchars((string)$td['lead_location']); ?><?php endif; ?>
                                                    <?php if (!empty($td['lead_event_date'])): ?> · Event: <?php echo htmlspecialchars((string)$td['lead_event_date']); ?><?php endif; ?>
                                                </div>
                                                <?php if (!empty($td['whatsapp_draft'])): ?>
                                                    <div class="mt-1.5 p-2 rounded bg-slate-50 border border-slate-200 text-[11px] text-slate-700"><?php echo htmlspecialchars((string)$td['whatsapp_draft']); ?></div>
                                                <?php endif; ?>
                                            </div>
                                            <div class="flex flex-wrap items-center gap-1.5 shrink-0">
                                                <?php if (!empty($td['suggested_sku_query'])): ?>
                                                    <a href="index.php?controller=product&action=index&search=<?php echo rawurlencode((string)$td['suggested_sku_query']); ?>" target="_blank" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm"><i class="fa-solid fa-magnifying-glass"></i> Find "<?php echo htmlspecialchars((string)$td['suggested_sku_query']); ?>"</a>
                                                <?php endif; ?>
                                                <?php if ($tdWa !== ''): ?>
                                                    <a href="<?php echo htmlspecialchars($tdWa); ?>" target="_blank" rel="noopener noreferrer" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm"><i class="fa-brands fa-whatsapp"></i> Send WhatsApp</a>
                                                <?php endif; ?>
                                                <?php if (!$isDone): ?>
                                                    <button type="button" onclick="updateTodoStatus(<?php echo (int)$td['id']; ?>, 'done', this)" class="shadcn-btn shadcn-btn-primary shadcn-btn-sm"><i class="fa-solid fa-check"></i> Mark Done</button>
                                                <?php else: ?>
                                                    <button type="button" onclick="updateTodoStatus(<?php echo (int)$td['id']; ?>, 'open', this)" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm">Reopen</button>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>

                    <!-- ====================================================== -->
                    <!-- TAB 2: CALL RECORDINGS & TRANSCRIPTS                   -->
                    <!-- ====================================================== -->
                    <?php elseif ($tab === 'calls'): ?>
                        <div class="shadcn-card">
                            <div class="shadcn-card-header py-3">
                                <div>
                                    <h2 class="text-sm font-semibold text-slate-900">All AI Voice Calls, MP3 Recordings &amp; Transcripts</h2>
                                    <p class="text-[11px] text-slate-500">Recordings stream securely via auth-protected PHP endpoint — never publicly accessible.</p>
                                </div>
                                <button type="button" onclick="syncCallsFromElevenLabs(this)" class="shadcn-btn shadcn-btn-primary shadcn-btn-sm">
                                    <i class="fa-solid fa-arrows-rotate"></i> Pull Latest Calls from ElevenLabs
                                </button>
                            </div>
                            <div class="overflow-x-auto">
                                <table class="shadcn-table voice-table">
                                    <colgroup>
                                        <col style="width: 18%;">
                                        <col style="width: 12%;">
                                        <col style="width: 28%;">
                                        <col style="width: 28%;">
                                        <col style="width: 14%;">
                                    </colgroup>
                                    <thead>
                                        <tr>
                                            <th>Caller / Lead</th>
                                            <th>Status &amp; Time</th>
                                            <th>AI Summary &amp; Transcript</th>
                                            <th>Audio Recording</th>
                                            <th class="text-right">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($calls)): ?>
                                            <tr>
                                                <td colspan="5" class="py-10 text-center text-slate-500">
                                                    No calls synced yet. Run a test in <strong>Live Test Console</strong> or click <strong>Pull Latest Calls from ElevenLabs</strong> above.
                                                </td>
                                            </tr>
                                        <?php else: ?>
                                            <?php foreach ($calls as $c): ?>
                                                <?php
                                                    $dur = (int)($c['duration_secs'] ?? 0);
                                                    $durLbl = $dur >= 60 ? (intdiv($dur, 60) . 'm ' . sprintf('%02ds', $dur % 60)) : ($dur . 's');
                                                ?>
                                                <tr>
                                                    <td>
                                                        <div class="font-semibold text-slate-900"><?php echo htmlspecialchars((string)($c['lead_name'] ?: $c['caller_phone'] ?: 'Test / Browser Caller')); ?></div>
                                                        <?php if (!empty($c['caller_phone'])): ?>
                                                            <div class="text-[11px] text-slate-600"><?php echo htmlspecialchars((string)$c['caller_phone']); ?></div>
                                                        <?php endif; ?>
                                                        <div class="text-[10px] text-slate-400 mt-0.5 font-mono truncate" title="<?php echo htmlspecialchars((string)$c['conversation_id']); ?>"><?php echo htmlspecialchars((string)$c['conversation_id']); ?></div>
                                                    </td>
                                                    <td>
                                                        <div class="flex flex-wrap gap-1">
                                                            <span class="shadcn-badge"><?php echo htmlspecialchars((string)$c['status']); ?></span>
                                                            <span class="shadcn-badge"><?php echo ($c['provider'] ?? 'elevenlabs') === 'sarvam' ? 'Sarvam AI' : 'ElevenLabs'; ?></span>
                                                        </div>
                                                        <div class="text-[11px] text-slate-600 mt-1 uppercase"><?php echo htmlspecialchars((string)$c['direction']); ?> · <?php echo $durLbl; ?></div>
                                                        <div class="text-[10px] text-slate-400 mt-0.5"><?php echo htmlspecialchars(substr((string)$c['created_at'], 0, 16)); ?></div>
                                                    </td>
                                                    <td>
                                                        <p class="text-slate-800 text-[12px] leading-snug"><?php echo htmlspecialchars((string)($c['summary'] ?: $c['failure_reason'] ?: 'No summary available yet.')); ?></p>
                                                        <?php if (!empty($c['transcript_text'])): ?>
                                                            <details class="mt-1.5">
                                                                <summary class="cursor-pointer text-[11px] font-medium text-slate-700 hover:text-slate-900">Read Full Transcript</summary>
                                                                <pre class="mt-1.5 p-2.5 rounded bg-slate-50 border border-slate-200 text-[11px] text-slate-700 whitespace-pre-wrap font-sans max-h-48 overflow-y-auto"><?php echo htmlspecialchars((string)$c['transcript_text']); ?></pre>
                                                            </details>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <?php if (!empty($c['has_audio'])): ?>
                                                            <audio controls preload="none" src="<?php echo htmlspecialchars((string)$c['audio_url']); ?>" class="w-full h-8"></audio>
                                                        <?php else: ?>
                                                            <span class="text-[11px] text-slate-400">No MP3 saved</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td class="text-right">
                                                        <div class="flex flex-col items-end gap-1.5">
                                                            <button type="button" onclick="analyzeCallWithGemini(<?php echo (int)$c['id']; ?>, this)" class="shadcn-btn shadcn-btn-primary shadcn-btn-sm"><i class="fa-solid fa-sparkles"></i> AI To-Dos</button>
                                                            <?php if ((int)$c['lead_id'] > 0): ?>
                                                                <a href="index.php?controller=leads&q=<?php echo rawurlencode((string)($c['caller_phone'] ?: $c['lead_name'])); ?>" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm">Open Lead</a>
                                                            <?php endif; ?>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                    <!-- ====================================================== -->
                    <!-- TAB 3: BOOKED TRIALS & APPOINTMENTS                    -->
                    <!-- ====================================================== -->
                    <?php elseif ($tab === 'trials'): ?>
                        <div class="shadcn-card mb-4">
                            <div class="shadcn-card-header py-3">
                                <h2 class="text-sm font-semibold text-slate-900">Add Studio Trial / Video Call Manually</h2>
                                <span class="shadcn-badge">Vile Parle East · Closed Mondays</span>
                            </div>
                            <div class="shadcn-card-body">
                                <form onsubmit="event.preventDefault(); createTrialAppointment();" class="grid grid-cols-1 md:grid-cols-6 gap-2.5 text-xs items-end">
                                    <div>
                                        <label class="shadcn-label text-[11px]">Customer Name *</label>
                                        <input type="text" id="t-name" required placeholder="e.g. Riya Patel" class="shadcn-input h-8 py-1 text-xs">
                                    </div>
                                    <div>
                                        <label class="shadcn-label text-[11px]">Phone *</label>
                                        <input type="text" id="t-phone" required placeholder="98..." class="shadcn-input h-8 py-1 text-xs">
                                    </div>
                                    <div>
                                        <label class="shadcn-label text-[11px]">Date (Tue–Sun) *</label>
                                        <input type="date" id="t-date" required class="shadcn-input h-8 py-1 text-xs">
                                    </div>
                                    <div>
                                        <label class="shadcn-label text-[11px]">Slot</label>
                                        <select id="t-slot" class="shadcn-select h-8 py-0 text-xs">
                                            <?php foreach (['11:30 AM', '12:30 PM', '2:00 PM', '3:30 PM', '5:00 PM', '6:30 PM'] as $sl): ?>
                                                <option value="<?php echo $sl; ?>"><?php echo $sl; ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="shadcn-label text-[11px]">Type &amp; SKU</label>
                                        <div class="grid grid-cols-2 gap-1.5">
                                            <select id="t-type" class="shadcn-select h-8 py-0 text-[11px]">
                                                <option value="studio_trial">Studio</option>
                                                <option value="video_call">Video</option>
                                            </select>
                                            <input type="text" id="t-sku" placeholder="SKU" class="shadcn-input h-8 py-1 text-xs">
                                        </div>
                                    </div>
                                    <button type="submit" class="shadcn-btn shadcn-btn-primary shadcn-btn-sm h-8">Book Trial</button>
                                </form>
                            </div>
                        </div>

                        <div class="shadcn-card">
                            <div class="overflow-x-auto">
                                <table class="shadcn-table voice-table">
                                    <colgroup>
                                        <col style="width: 22%;">
                                        <col style="width: 18%;">
                                        <col style="width: 18%;">
                                        <col style="width: 16%;">
                                        <col style="width: 12%;">
                                        <col style="width: 14%;">
                                    </colgroup>
                                    <thead>
                                        <tr>
                                            <th>Customer</th>
                                            <th>Date &amp; Slot</th>
                                            <th>Type &amp; SKU</th>
                                            <th>Notes</th>
                                            <th>Status</th>
                                            <th class="text-right">Update</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($appointments)): ?>
                                            <tr><td colspan="6" class="py-10 text-center text-slate-500">No booked trials yet. Trials booked by Tara automatically appear here.</td></tr>
                                        <?php else: ?>
                                            <?php foreach ($appointments as $a): ?>
                                                <tr>
                                                    <td>
                                                        <div class="font-semibold text-slate-900"><?php echo htmlspecialchars((string)$a['customer_name']); ?></div>
                                                        <div class="text-[11px] text-slate-600"><?php echo htmlspecialchars((string)$a['customer_phone']); ?></div>
                                                    </td>
                                                    <td>
                                                        <div class="font-medium text-slate-900"><?php echo htmlspecialchars((string)$a['appointment_date']); ?></div>
                                                        <div class="text-[11px] text-slate-500"><?php echo htmlspecialchars((string)$a['slot_time']); ?></div>
                                                    </td>
                                                    <td>
                                                        <span class="shadcn-badge"><?php echo $a['appointment_type'] === 'video_call' ? 'Video Call' : 'Studio Trial'; ?></span>
                                                        <?php if (!empty($a['product_sku'])): ?><div class="text-[11px] text-slate-600 mt-1">SKU: <?php echo htmlspecialchars((string)$a['product_sku']); ?></div><?php endif; ?>
                                                    </td>
                                                    <td class="text-[11.5px] text-slate-600"><?php echo htmlspecialchars((string)($a['notes'] ?: '-')); ?></td>
                                                    <td>
                                                        <span class="shadcn-badge"><?php echo htmlspecialchars((string)$a['status']); ?></span>
                                                        <div class="text-[10px] text-slate-400 mt-1">via <?php echo htmlspecialchars((string)$a['source']); ?></div>
                                                    </td>
                                                    <td class="text-right">
                                                        <select onchange="updateApptStatus(<?php echo (int)$a['id']; ?>, this.value)" class="shadcn-select h-7 py-0 px-2 text-[11px]">
                                                            <?php foreach (['scheduled' => 'Scheduled', 'completed' => 'Completed', 'cancelled' => 'Cancelled'] as $sk => $sv): ?>
                                                                <option value="<?php echo $sk; ?>" <?php echo $a['status'] === $sk ? 'selected' : ''; ?>><?php echo $sv; ?></option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                    <!-- ====================================================== -->
                    <!-- TAB 4: TARA'S BRAIN, SCRIPT & VOICE EDITOR             -->
                    <!-- ====================================================== -->
                    <?php elseif ($tab === 'script'): ?>
                        <div class="shadcn-card">
                            <div class="shadcn-card-header py-3">
                                <div>
                                    <h2 class="text-sm font-semibold text-slate-900">Edit Tara's Live Script, Prompt &amp; Voice Parameters</h2>
                                    <p class="text-[11px] text-slate-500">Pulls &amp; publishes changes directly to ElevenLabs via API — no external dashboard login required.</p>
                                </div>
                                <div class="flex gap-2">
                                    <button type="button" onclick="loadAgentConfig()" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm">Reload Live Config</button>
                                    <button type="button" id="btn-push-agent" onclick="saveAgentConfig()" class="shadcn-btn shadcn-btn-primary shadcn-btn-sm">Push Live to Tara</button>
                                </div>
                            </div>
                            <div class="shadcn-card-body space-y-4 text-xs">
                                <div id="script-status-msg" class="hidden p-3 rounded-lg bg-slate-50 border border-slate-200 text-slate-700"></div>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                    <div>
                                        <label class="shadcn-label">Agent Name</label>
                                        <input type="text" id="ag-name" class="shadcn-input text-xs">
                                    </div>
                                    <div class="grid grid-cols-2 gap-2">
                                        <div>
                                            <label class="shadcn-label">LLM Model</label>
                                            <input type="text" id="ag-llm" class="shadcn-input text-xs" placeholder="gemini-3.5-flash">
                                        </div>
                                        <div>
                                            <label class="shadcn-label">Max Call Secs</label>
                                            <input type="number" id="ag-max-dur" class="shadcn-input text-xs" min="60" max="1800">
                                        </div>
                                    </div>
                                </div>
                                <div>
                                    <label class="shadcn-label">First Greeting Message (with recording disclosure)</label>
                                    <textarea id="ag-first-msg" rows="2" class="shadcn-textarea text-xs"></textarea>
                                </div>
                                <div>
                                    <label class="shadcn-label">Full System Prompt (Rules, Sales Script, Language &amp; Tool Instructions)</label>
                                    <textarea id="ag-prompt" rows="12" class="shadcn-textarea text-xs font-mono leading-relaxed"></textarea>
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-4 gap-3 pt-1">
                                    <div>
                                        <label class="shadcn-label">Temperature (0–1)</label>
                                        <input type="number" step="0.05" min="0" max="1" id="ag-temp" class="shadcn-input text-xs">
                                    </div>
                                    <div>
                                        <label class="shadcn-label">Voice Stability (0–1)</label>
                                        <input type="number" step="0.05" min="0" max="1" id="ag-stability" class="shadcn-input text-xs">
                                    </div>
                                    <div>
                                        <label class="shadcn-label">Voice Similarity (0–1)</label>
                                        <input type="number" step="0.05" min="0" max="1" id="ag-similarity" class="shadcn-input text-xs">
                                    </div>
                                    <div>
                                        <label class="shadcn-label">Speaking Speed (0.7–1.2)</label>
                                        <input type="number" step="0.05" min="0.7" max="1.2" id="ag-speed" class="shadcn-input text-xs">
                                    </div>
                                </div>
                            </div>
                        </div>

                    <!-- ====================================================== -->
                    <!-- TAB 5: PHONE NUMBERS, OUTBOUND DIALER & SETTINGS       -->
                    <!-- ====================================================== -->
                    <?php else: ?>
                        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                            <!-- Connection Credentials -->
                            <div class="shadcn-card mb-0">
                                <div class="shadcn-card-header py-3">
                                    <h2 class="text-sm font-semibold text-slate-900">ElevenLabs Connection Settings</h2>
                                    <button type="button" onclick="checkProdWebhook()" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm">Test Webhook</button>
                                </div>
                                <form onsubmit="event.preventDefault(); saveVoiceSettings();" class="shadcn-card-body space-y-3 text-xs">
                                    <div>
                                        <label class="shadcn-label">ElevenLabs Agent ID</label>
                                        <input type="text" id="s-agent-id" value="<?php echo htmlspecialchars((string)($settings['elevenlabs_agent_id'] ?? '')); ?>" class="shadcn-input text-xs">
                                    </div>
                                    <div>
                                        <label class="shadcn-label">ElevenLabs API Key <?php echo !empty($settings['elevenlabs_api_key']) ? '<span class="shadcn-badge ml-1">Configured</span>' : ''; ?></label>
                                        <input type="password" id="s-api-key" placeholder="Leave blank to keep existing key" class="shadcn-input text-xs">
                                    </div>
                                    <div>
                                        <label class="shadcn-label">Post-Call Webhook Secret (HMAC) <?php echo !empty($settings['elevenlabs_webhook_secret']) ? '<span class="shadcn-badge ml-1">Configured</span>' : ''; ?></label>
                                        <input type="password" id="s-webhook-secret" placeholder="Leave blank to keep existing secret" class="shadcn-input text-xs">
                                    </div>
                                    <div>
                                        <label class="shadcn-label">Custom Tool Token (<code>X-Voice-Token</code>)</label>
                                        <div class="flex gap-2">
                                            <input type="text" id="s-tool-token" readonly value="<?php echo htmlspecialchars($toolToken); ?>" class="shadcn-input text-xs font-mono bg-slate-50">
                                            <button type="button" onclick="copyText(document.getElementById('s-tool-token').value, 'Token copied!')" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm">Copy</button>
                                        </div>
                                    </div>
                                    <div>
                                        <label class="shadcn-label">Default Phone Number ID (Exotel/Plivo/Twilio SIP)</label>
                                        <input type="text" id="s-phone-id" value="<?php echo htmlspecialchars((string)($settings['elevenlabs_phone_number_id'] ?? '')); ?>" placeholder="phnum_... (once SIP trunk is connected)" class="shadcn-input text-xs">
                                    </div>
                                    <div class="flex gap-2 pt-1">
                                        <button type="submit" class="shadcn-btn shadcn-btn-primary shadcn-btn-sm">Save Settings</button>
                                        <button type="button" onclick="if(confirm('Regenerate X-Voice-Token? Update ElevenLabs secret after changing.')) saveVoiceSettings(true)" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm">Regenerate Token</button>
                                    </div>
                                    <div id="webhook-health-out" class="hidden p-2.5 rounded bg-slate-50 border border-slate-200 text-[11px] font-mono"></div>
                                </form>
                            </div>

                            <!-- Outbound Phone Dialer + Sarvam AI Settings -->
                            <div class="space-y-4">
                                <!-- Sarvam AI Settings Card -->
                                <div class="shadcn-card mb-0">
                                    <div class="shadcn-card-header py-3">
                                        <div>
                                            <h2 class="text-sm font-semibold text-slate-900">Sarvam AI Settings (~₹3.00–₹3.50/min · Native Hinglish)</h2>
                                            <p class="text-[11px] text-slate-500">Use <code>bulbul</code> + <code>saaras:v4</code> for instant browser voice &amp; Samvaad for real +91 phone calls.</p>
                                        </div>
                                        <span class="shadcn-badge"><?php echo $isSarvamSamvaadReady ? 'Samvaad Ready' : ($isSarvamModelReady ? 'Model API Ready' : 'Key Needed'); ?></span>
                                    </div>
                                    <form onsubmit="event.preventDefault(); saveSarvamSettings();" class="shadcn-card-body space-y-2.5 text-xs">
                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                            <div>
                                                <label class="shadcn-label text-[11px]">Sarvam Model API Key <?php echo $isSarvamModelReady ? '<span class="shadcn-badge ml-1">Set</span>' : ''; ?></label>
                                                <input type="password" id="sv-api-key" placeholder="api-subscription-key (blank keeps)" class="shadcn-input h-8 py-1 text-xs">
                                            </div>
                                            <div>
                                                <label class="shadcn-label text-[11px]">Samvaad Key (optional if same)</label>
                                                <input type="password" id="sv-samvaad-key" placeholder="X-API-Key (blank keeps)" class="shadcn-input h-8 py-1 text-xs">
                                            </div>
                                        </div>
                                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                                            <div>
                                                <label class="shadcn-label text-[11px]">Voice Speaker</label>
                                                <select id="sv-speaker" class="shadcn-select h-8 py-0 text-xs">
                                                    <?php foreach ($sarvamSpeakers as $sk => $sv): ?>
                                                        <option value="<?php echo htmlspecialchars($sk); ?>" <?php echo ($sarvamSettings['sarvam_speaker'] ?? 'anushka') === $sk ? 'selected' : ''; ?>><?php echo htmlspecialchars($sv); ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                            <div>
                                                <label class="shadcn-label text-[11px]">Language</label>
                                                <select id="sv-language" class="shadcn-select h-8 py-0 text-xs">
                                                    <?php foreach ($sarvamLanguages as $lk => $lv): ?>
                                                        <option value="<?php echo htmlspecialchars($lk); ?>" <?php echo ($sarvamSettings['sarvam_language'] ?? 'hi-IN') === $lk ? 'selected' : ''; ?>><?php echo htmlspecialchars($lv); ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                            <div>
                                                <label class="shadcn-label text-[11px]">TTS Model / Pace</label>
                                                <div class="grid grid-cols-2 gap-1">
                                                    <select id="sv-tts-model" class="shadcn-select h-8 py-0 text-[11px]">
                                                        <option value="bulbul:v3" <?php echo ($sarvamSettings['sarvam_tts_model'] ?? 'bulbul:v3') === 'bulbul:v3' ? 'selected' : ''; ?>>v3</option>
                                                        <option value="bulbul:v4-flash" <?php echo ($sarvamSettings['sarvam_tts_model'] ?? '') === 'bulbul:v4-flash' ? 'selected' : ''; ?>>v4-flash</option>
                                                    </select>
                                                    <input type="number" step="0.05" min="0.5" max="2" id="sv-pace" value="<?php echo htmlspecialchars((string)($sarvamSettings['sarvam_pace'] ?? '1.15')); ?>" class="shadcn-input h-8 py-1 text-xs">
                                                </div>
                                            </div>
                                        </div>
                                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-2 pt-1 border-t border-slate-100">
                                            <input type="text" id="sv-org-id" value="<?php echo htmlspecialchars((string)($sarvamSettings['sarvam_org_id'] ?? '')); ?>" placeholder="Samvaad Org ID" class="shadcn-input h-8 py-1 text-xs">
                                            <input type="text" id="sv-ws-id" value="<?php echo htmlspecialchars((string)($sarvamSettings['sarvam_workspace_id'] ?? '')); ?>" placeholder="Workspace ID" class="shadcn-input h-8 py-1 text-xs">
                                            <input type="text" id="sv-app-id" value="<?php echo htmlspecialchars((string)($sarvamSettings['sarvam_app_id'] ?? '')); ?>" placeholder="App ID" class="shadcn-input h-8 py-1 text-xs">
                                            <input type="text" id="sv-app-ver" value="<?php echo htmlspecialchars((string)($sarvamSettings['sarvam_app_version'] ?? '1')); ?>" placeholder="App Ver (1)" class="shadcn-input h-8 py-1 text-xs">
                                            <input type="text" id="sv-conn-id" value="<?php echo htmlspecialchars((string)($sarvamSettings['sarvam_connection_id'] ?? '')); ?>" placeholder="Connection ID" class="shadcn-input h-8 py-1 text-xs">
                                            <input type="text" id="sv-agent-phone" value="<?php echo htmlspecialchars((string)($sarvamSettings['sarvam_agent_phone'] ?? '')); ?>" placeholder="Agent +91 / 140xx" class="shadcn-input h-8 py-1 text-xs">
                                        </div>
                                        <button type="submit" class="shadcn-btn shadcn-btn-primary shadcn-btn-sm">Save Sarvam AI Settings</button>
                                    </form>
                                </div>

                                <div class="shadcn-card mb-0">
                                    <div class="shadcn-card-header py-3">
                                        <h2 class="text-sm font-semibold text-slate-900">Connected Phone Numbers &amp; Outbound Dialer</h2>
                                        <button type="button" onclick="loadPhoneNumbers()" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm">Refresh EL Numbers</button>
                                    </div>
                                    <div class="shadcn-card-body space-y-3 text-xs">
                                        <div id="phone-numbers-list" class="p-3 rounded bg-slate-50 border border-slate-200 text-slate-600">
                                            Active Provider: <strong><?php echo $activeProvider === 'sarvam' ? 'Sarvam AI Samvaad' : 'ElevenLabs'; ?></strong>. Click <strong>Refresh EL Numbers</strong> to check ElevenLabs SIP numbers.
                                        </div>
                                        <form onsubmit="event.preventDefault(); placeOutboundCall();" class="space-y-2.5 pt-2 border-t border-slate-100">
                                            <div class="font-semibold text-slate-900">Place Real Outbound Call (via Active Provider: <?php echo $activeProvider === 'sarvam' ? 'Sarvam AI' : 'ElevenLabs'; ?>)</div>
                                            <div class="grid grid-cols-2 gap-2">
                                                <input type="text" id="dial-to" placeholder="+91 98..." class="shadcn-input h-8 py-1 text-xs">
                                                <select id="dial-provider" class="shadcn-select h-8 py-0 text-xs">
                                                    <option value="active">Active (<?php echo $activeProvider === 'sarvam' ? 'Sarvam AI' : 'ElevenLabs SIP'; ?>)</option>
                                                    <option value="sarvam">Force Sarvam AI Samvaad</option>
                                                    <option value="sip">Force ElevenLabs SIP Trunk</option>
                                                    <option value="twilio">Force ElevenLabs Twilio</option>
                                                </select>
                                            </div>
                                            <button type="submit" class="shadcn-btn shadcn-btn-primary shadcn-btn-sm w-full">Call Real Phone (+91)</button>
                                        </form>
                                    </div>
                                </div>

                                <div class="shadcn-card mb-0">
                                    <div class="shadcn-card-header py-3">
                                        <h2 class="text-sm font-semibold text-slate-900">Live Webhook Endpoints</h2>
                                    </div>
                                    <div class="shadcn-card-body space-y-2 text-xs">
                                        <?php foreach ($webhookUrls as $label => $u): ?>
                                            <div class="p-2 rounded bg-slate-50 border border-slate-200 flex items-center justify-between gap-2">
                                                <div class="min-w-0">
                                                    <div class="text-[10.5px] font-semibold text-slate-700"><?php echo htmlspecialchars($label); ?></div>
                                                    <div class="text-[10px] font-mono text-slate-500 truncate"><?php echo htmlspecialchars($u); ?></div>
                                                </div>
                                                <button type="button" onclick="copyText(<?php echo htmlspecialchars(json_encode($u)); ?>, 'URL copied!')" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm shrink-0">Copy</button>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>

                </div>
            </main>
        </div>
    </div>

    <div id="vai-toast" class="fixed bottom-5 right-5 z-[60] hidden px-4 py-2.5 rounded-lg bg-slate-900 text-white text-xs font-medium shadow-lg"></div>

    <script>
        const VAI_AJAX = 'index.php?controller=voice_ai&action=ajax';
        let vaiToastTimer = null;

        // WebSocket & WebAudio state for Live Test Console
        let ws = null;
        let audioCtx = null;
        let micStream = null;
        let micNode = null;
        let micMuted = false;
        let nextPlayTime = 0;
        let activeSources = [];
        let outputSampleRate = 16000;
        let wsInitPromise = null;
        let wsInitResolve = null;
        let streamingAgentBubble = null;

        function showToast(msg) {
            const el = document.getElementById('vai-toast');
            if (!el) return;
            el.textContent = msg;
            el.classList.remove('hidden');
            clearTimeout(vaiToastTimer);
            vaiToastTimer = setTimeout(() => el.classList.add('hidden'), 3000);
        }
        function copyText(t, msg) {
            navigator.clipboard?.writeText(t).then(() => showToast(msg || 'Copied!'));
        }
        function appendBubble(kind, text) {
            const log = document.getElementById('console-log');
            if (!log || !text) return;
            const d = document.createElement('div');
            d.className = 'chat-bubble ' + (kind === 'agent' ? 'chat-bubble-agent' : (kind === 'user' ? 'chat-bubble-user' : 'chat-bubble-sys'));
            d.textContent = text;
            log.appendChild(d);
            log.scrollTop = log.scrollHeight;
        }
        function setConnState(state, label) {
            const p = document.getElementById('conn-pulse');
            const l = document.getElementById('conn-status-label');
            if (p) p.className = 'voice-pulse ' + (state === 'live' ? 'live' : (state === 'connecting' ? 'connecting' : ''));
            if (l) l.textContent = label;
            const isConnected = state === 'live' || state === 'connecting';
            document.getElementById('btn-start-voice') && (document.getElementById('btn-start-voice').disabled = isConnected);
            document.getElementById('btn-start-chat') && (document.getElementById('btn-start-chat').disabled = isConnected);
            document.getElementById('btn-end-session') && (document.getElementById('btn-end-session').disabled = !isConnected);
        }

        // Audio helpers (PCM 16kHz Int16 encode/decode)
        function floatTo16BitBase64(float32Arr, inRate, outRate = 16000) {
            let samples = float32Arr;
            if (inRate !== outRate) {
                const ratio = inRate / outRate;
                const newLen = Math.max(1, Math.round(float32Arr.length / ratio));
                samples = new Float32Array(newLen);
                for (let i = 0; i < newLen; i++) {
                    samples[i] = float32Arr[Math.min(float32Arr.length - 1, Math.floor(i * ratio))];
                }
            }
            const buf = new ArrayBuffer(samples.length * 2);
            const view = new DataView(buf);
            for (let i = 0; i < samples.length; i++) {
                const s = Math.max(-1, Math.min(1, samples[i]));
                view.setInt16(i * 2, s < 0 ? s * 0x8000 : s * 0x7FFF, true);
            }
            const bytes = new Uint8Array(buf);
            let bin = '';
            for (let i = 0; i < bytes.byteLength; i++) bin += String.fromCharCode(bytes[i]);
            return btoa(bin);
        }

        function playPcmBase64(b64) {
            if (!audioCtx || !b64) return;
            try {
                const bin = atob(b64);
                const len = Math.floor(bin.length / 2);
                const floats = new Float32Array(len);
                for (let i = 0; i < len; i++) {
                    let v = bin.charCodeAt(i * 2) | (bin.charCodeAt(i * 2 + 1) << 8);
                    if (v >= 0x8000) v -= 0x10000;
                    floats[i] = v / 32768;
                }
                const buffer = audioCtx.createBuffer(1, len, outputSampleRate);
                buffer.getChannelData(0).set(floats);
                const src = audioCtx.createBufferSource();
                src.buffer = buffer;
                src.connect(audioCtx.destination);
                const now = audioCtx.currentTime;
                if (nextPlayTime < now) nextPlayTime = now;
                src.start(nextPlayTime);
                nextPlayTime += buffer.duration;
                activeSources.push(src);
                src.onended = () => { activeSources = activeSources.filter(x => x !== src); };
            } catch (e) {}
        }

        function clearAudioQueue() {
            activeSources.forEach(s => { try { s.stop(); } catch (e) {} });
            activeSources = [];
            nextPlayTime = audioCtx ? audioCtx.currentTime : 0;
        }

        async function startConsoleSession(withMic = true) {
            endConsoleSession(true);
            setConnState('connecting', 'Connecting to Tara via secure signed URL...');
            const leadId = document.getElementById('sim-lead-select')?.value || '';

            try {
                const res = await fetch(`${VAI_AJAX}&act=signed_url${leadId ? '&lead_id=' + encodeURIComponent(leadId) : ''}`);
                const data = await res.json();
                if (!data.ok) throw new Error(data.error || 'Could not start session');

                if (withMic) {
                    audioCtx = new (window.AudioContext || window.webkitAudioContext)();
                    if (audioCtx.state === 'suspended') await audioCtx.resume();
                    micStream = await navigator.mediaDevices.getUserMedia({ audio: { echoCancellation: true, noiseSuppression: true } });
                }

                ws = new WebSocket(data.signed_url);
                wsInitPromise = new Promise(r => { wsInitResolve = r; });
                streamingAgentBubble = null;
                ws.onopen = () => {
                    const init = {
                        type: 'conversation_initiation_client_data',
                        dynamic_variables: {},
                    };
                    if (!withMic) {
                        init.conversation_config_override = { conversation: { text_only: true } };
                    }
                    if (data.lead) {
                        init.dynamic_variables.lead_id = String(data.lead.id || '');
                        init.dynamic_variables.customer_name = String(data.lead.name || '');
                        init.dynamic_variables.customer_phone = String(data.lead.phone || '');
                    }
                    ws.send(JSON.stringify(init));
                    setConnState('live', withMic ? 'Connected — Microphone Live (speak English / Hindi / Hinglish)' : 'Connected — Text Chat Mode');
                    appendBubble('sys', withMic ? 'Live voice call connected! Speak anytime.' : 'Live text chat connected!');

                    if (withMic && micStream && audioCtx) {
                        const src = audioCtx.createMediaStreamSource(micStream);
                        micNode = audioCtx.createScriptProcessor(4096, 1, 1);
                        micNode.onaudioprocess = (e) => {
                            if (micMuted || !ws || ws.readyState !== 1) return;
                            const b64 = floatTo16BitBase64(e.inputBuffer.getChannelData(0), audioCtx.sampleRate, 16000);
                            ws.send(JSON.stringify({ user_audio_chunk: b64 }));
                        };
                        src.connect(micNode);
                        micNode.connect(audioCtx.destination);
                        micMuted = false;
                        const mb = document.getElementById('btn-toggle-mute');
                        if (mb) { mb.disabled = false; mb.innerHTML = '<i class="fa-solid fa-microphone"></i> Mute'; }
                    }
                };

                ws.onmessage = (evt) => {
                    let msg;
                    try { msg = JSON.parse(evt.data); } catch (e) { return; }
                    if (msg.type === 'ping') {
                        const eid = msg.ping_event?.event_id ?? msg.event_id;
                        ws.send(JSON.stringify({ type: 'pong', event_id: eid }));
                    } else if (msg.type === 'conversation_initiation_metadata') {
                        const fmt = String(msg.conversation_initiation_metadata_event?.agent_output_audio_format || 'pcm_16000');
                        const m = fmt.match(/(\d{4,5})/);
                        if (m) outputSampleRate = parseInt(m[1], 10);
                        if (wsInitResolve) { wsInitResolve(); wsInitResolve = null; }
                    } else if (msg.type === 'audio' || msg.type === 'audio_event') {
                        const b64 = msg.audio_event?.audio_base_64 || msg.audio_base_64 || '';
                        if (withMic && b64) playPcmBase64(b64);
                    } else if (msg.type === 'interruption') {
                        clearAudioQueue();
                        streamingAgentBubble = null;
                    } else if (msg.type === 'user_transcript') {
                        const t = msg.user_transcription_event?.user_transcript || '';
                        if (t) appendBubble('user', t);
                    } else if (msg.type === 'agent_chat_response_part') {
                        const part = msg.text_response_part || {};
                        if (part.type === 'start') {
                            streamingAgentBubble = document.createElement('div');
                            streamingAgentBubble.className = 'chat-bubble chat-bubble-agent';
                            streamingAgentBubble.textContent = '';
                            document.getElementById('console-log')?.appendChild(streamingAgentBubble);
                        } else if (part.type === 'delta' && streamingAgentBubble) {
                            streamingAgentBubble.textContent += (part.text || '');
                            const log = document.getElementById('console-log');
                            if (log) log.scrollTop = log.scrollHeight;
                        } else if (part.type === 'stop') {
                            // Keep streamingAgentBubble reference until final agent_response reconciles it
                        }
                    } else if (msg.type === 'agent_response') {
                        const t = msg.agent_response_event?.agent_response || '';
                        if (t) {
                            const log = document.getElementById('console-log');
                            if (streamingAgentBubble) {
                                streamingAgentBubble.textContent = t;
                                streamingAgentBubble = null;
                            } else if (log && log.lastElementChild?.classList.contains('chat-bubble-agent') && log.lastElementChild.textContent.trim() === t.trim()) {
                                // Already rendered verbatim by streaming chunks
                            } else {
                                appendBubble('agent', t);
                            }
                        }
                    } else if (msg.type === 'agent_response_correction') {
                        const t = msg.agent_response_correction_event?.corrected_agent_response || '';
                        const log = document.getElementById('console-log');
                        if (t && log && log.lastElementChild?.classList.contains('chat-bubble-agent')) {
                            log.lastElementChild.textContent = t;
                        }
                    } else if (msg.type === 'error') {
                        appendBubble('sys', 'Agent error: ' + JSON.stringify(msg));
                    }
                };

                ws.onerror = () => {
                    appendBubble('sys', 'WebSocket error occurred.');
                    endConsoleSession(true);
                };
                ws.onclose = () => {
                    setConnState('idle', 'Session ended. Click Sync Calls & Recordings to pull recording & transcript.');
                    cleanupAudio();
                };
            } catch (err) {
                setConnState('idle', 'Failed to connect: ' + err.message);
                appendBubble('sys', 'Error: ' + err.message);
                cleanupAudio();
            }
        }

        function cleanupAudio() {
            clearAudioQueue();
            if (micNode) { try { micNode.disconnect(); } catch (e) {} micNode = null; }
            if (micStream) { micStream.getTracks().forEach(t => t.stop()); micStream = null; }
            if (audioCtx) { try { audioCtx.close(); } catch (e) {} audioCtx = null; }
            const mb = document.getElementById('btn-toggle-mute');
            if (mb) mb.disabled = true;
        }

        function endConsoleSession(silent = false) {
            if (ws) { try { ws.close(); } catch (e) {} ws = null; }
            cleanupAudio();
            if (!silent) appendBubble('sys', 'Call ended.');
            setConnState('idle', 'Disconnected — start Voice Call (Mic) or Text Chat session below.');
        }

        function toggleMicMute() {
            micMuted = !micMuted;
            const mb = document.getElementById('btn-toggle-mute');
            if (mb) mb.innerHTML = micMuted ? '<i class="fa-solid fa-microphone-slash"></i> Unmute' : '<i class="fa-solid fa-microphone"></i> Mute';
        }

        async function sendConsoleText() {
            const inp = document.getElementById('console-text-input');
            const text = inp ? inp.value.trim() : '';
            if (!text) return;
            inp.value = '';
            if (!ws || ws.readyState !== 1) {
                await startConsoleSession(false);
                if (wsInitPromise) {
                    await Promise.race([wsInitPromise, new Promise(r => setTimeout(r, 4000))]);
                }
            }
            if (ws && ws.readyState === 1) {
                appendBubble('user', text);
                ws.send(JSON.stringify({ type: 'user_message', text }));
            }
        }

        function quickPrompt(text) {
            const inp = document.getElementById('console-text-input');
            if (inp) {
                inp.value = text;
                if (typeof ACTIVE_VOICE_PROVIDER !== 'undefined' && ACTIVE_VOICE_PROVIDER === 'sarvam') {
                    sendSarvamText();
                } else {
                    sendConsoleText();
                }
            }
        }

        // --- Sync Calls & Recordings from ElevenLabs ---
        async function syncCallsFromElevenLabs(btn) {
            const orig = btn ? btn.innerHTML : '';
            if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Syncing...'; }
            try {
                const res = await fetch(`${VAI_AJAX}&act=sync_conversations`, { method: 'POST' });
                const data = await res.json();
                if (!data.ok) throw new Error(data.error || 'Sync failed');
                showToast(`Synced ${data.synced} call(s), ${data.audio_saved} MP3(s), created ${data.todos_created || 0} AI To-Do(s)`);
                const curTab = new URLSearchParams(window.location.search).get('tab');
                if (curTab === 'calls' || curTab === 'todos') {
                    setTimeout(() => window.location.reload(), 700);
                }
            } catch (err) {
                showToast('Sync Error: ' + err.message);
            } finally {
                if (btn) { btn.disabled = false; btn.innerHTML = orig; }
            }
        }

        async function analyzeCallWithGemini(callId, btn) {
            const orig = btn ? btn.innerHTML : '';
            if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Analyzing...'; }
            try {
                const res = await fetch(`${VAI_AJAX}&act=analyze_call`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ call_id: callId, force: true }),
                });
                const data = await res.json();
                if (!data.ok) throw new Error(data.error || 'Gemini analysis failed');
                showToast(`Created ${data.todos_created} AI To-Do(s)${data.booked_appt ? ' & booked ' + data.booked_appt : ''}!`);
                setTimeout(() => window.location.href = 'index.php?controller=voice_ai&tab=todos', 700);
            } catch (err) {
                showToast('Error: ' + err.message);
                if (btn) { btn.disabled = false; btn.innerHTML = orig; }
            }
        }

        async function updateTodoStatus(id, status, btn) {
            if (btn) btn.disabled = true;
            try {
                const res = await fetch(`${VAI_AJAX}&act=update_todo`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ id, status }),
                });
                const data = await res.json();
                if (!data.ok) throw new Error(data.error || 'Update failed');
                showToast(data.message);
                setTimeout(() => window.location.reload(), 450);
            } catch (err) {
                showToast('Error: ' + err.message);
                if (btn) btn.disabled = false;
            }
        }

        // --- Appointments ---
        async function createTrialAppointment() {
            try {
                const res = await fetch(`${VAI_AJAX}&act=create_appointment`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        customer_name: document.getElementById('t-name').value.trim(),
                        customer_phone: document.getElementById('t-phone').value.trim(),
                        appointment_date: document.getElementById('t-date').value,
                        slot_time: document.getElementById('t-slot').value,
                        appointment_type: document.getElementById('t-type').value,
                        product_sku: document.getElementById('t-sku').value.trim(),
                    }),
                });
                const data = await res.json();
                if (!data.ok) throw new Error(data.error || 'Booking failed');
                showToast(data.message);
                setTimeout(() => window.location.reload(), 600);
            } catch (err) { showToast('Error: ' + err.message); }
        }

        async function updateApptStatus(id, status) {
            try {
                const res = await fetch(`${VAI_AJAX}&act=update_appointment`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ id, status }),
                });
                const data = await res.json();
                if (!data.ok) throw new Error(data.error || 'Update failed');
                showToast(data.message);
            } catch (err) { showToast('Error: ' + err.message); }
        }

        // --- Script / Agent Editor ---
        async function loadAgentConfig() {
            const msg = document.getElementById('script-status-msg');
            if (msg) { msg.classList.remove('hidden'); msg.textContent = 'Fetching live Tara configuration from ElevenLabs...'; }
            try {
                const res = await fetch(`${VAI_AJAX}&act=get_agent_config`);
                const data = await res.json();
                if (!data.ok) throw new Error(data.error || 'Load failed');
                const a = data.agent || {};
                document.getElementById('ag-name').value = a.name || '';
                document.getElementById('ag-llm').value = a.llm || '';
                document.getElementById('ag-max-dur').value = a.max_duration_secs || 600;
                document.getElementById('ag-first-msg').value = a.first_message || '';
                document.getElementById('ag-prompt').value = a.prompt || '';
                document.getElementById('ag-temp').value = a.temperature ?? 0.5;
                document.getElementById('ag-stability').value = a.stability ?? 0.5;
                document.getElementById('ag-similarity').value = a.similarity_boost ?? 0.8;
                document.getElementById('ag-speed').value = a.speed ?? 1.0;
                if (msg) msg.textContent = `Loaded live agent ${a.agent_id} (${a.llm || 'default LLM'}).`;
            } catch (err) {
                if (msg) msg.textContent = 'Error loading config: ' + err.message;
            }
        }

        async function saveAgentConfig() {
            const btn = document.getElementById('btn-push-agent');
            const msg = document.getElementById('script-status-msg');
            if (btn) btn.disabled = true;
            try {
                const res = await fetch(`${VAI_AJAX}&act=save_agent_config`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        name: document.getElementById('ag-name').value.trim(),
                        llm: document.getElementById('ag-llm').value.trim(),
                        max_duration_secs: parseInt(document.getElementById('ag-max-dur').value || '600', 10),
                        first_message: document.getElementById('ag-first-msg').value,
                        prompt: document.getElementById('ag-prompt').value,
                        temperature: parseFloat(document.getElementById('ag-temp').value || '0.5'),
                        stability: parseFloat(document.getElementById('ag-stability').value || '0.5'),
                        similarity_boost: parseFloat(document.getElementById('ag-similarity').value || '0.8'),
                        speed: parseFloat(document.getElementById('ag-speed').value || '1.0'),
                    }),
                });
                const data = await res.json();
                if (!data.ok) throw new Error(data.error || 'Publish failed');
                showToast(data.message);
                if (msg) { msg.classList.remove('hidden'); msg.textContent = data.message; }
            } catch (err) {
                showToast('Error: ' + err.message);
                if (msg) { msg.classList.remove('hidden'); msg.textContent = 'Error: ' + err.message; }
            } finally {
                if (btn) btn.disabled = false;
            }
        }

        // --- Settings & Phone Numbers ---
        async function saveVoiceSettings(regen = false) {
            try {
                const res = await fetch(`${VAI_AJAX}&act=save_settings`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        elevenlabs_agent_id: document.getElementById('s-agent-id').value.trim(),
                        elevenlabs_api_key: document.getElementById('s-api-key').value.trim(),
                        elevenlabs_webhook_secret: document.getElementById('s-webhook-secret').value.trim(),
                        elevenlabs_phone_number_id: document.getElementById('s-phone-id').value.trim(),
                        regenerate_token: !!regen,
                    }),
                });
                const data = await res.json();
                if (!data.ok) throw new Error(data.error || 'Save failed');
                if (data.voice_tool_token) document.getElementById('s-tool-token').value = data.voice_tool_token;
                showToast(data.message);
            } catch (err) { showToast('Error: ' + err.message); }
        }

        async function loadPhoneNumbers() {
            const box = document.getElementById('phone-numbers-list');
            box.textContent = 'Loading phone numbers from ElevenLabs...';
            try {
                const res = await fetch(`${VAI_AJAX}&act=phone_numbers`);
                const data = await res.json();
                if (!data.ok) throw new Error(data.error || 'Failed');
                const nums = data.numbers || [];
                if (!nums.length) {
                    box.innerHTML = 'No phone numbers connected yet. You can still test live in <strong>Live Test Console</strong> or connect an Exotel/Plivo SIP trunk once your 022 / 140xx number is provisioned.';
                    return;
                }
                box.innerHTML = nums.map(n => `
                    <div class="p-2 rounded bg-white border border-slate-200 flex items-center justify-between gap-2 mb-1.5">
                        <div>
                            <strong class="text-slate-900">${escHtml(n.phone_number || n.label || '')}</strong>
                            <span class="text-slate-500 ml-1">${escHtml(n.provider || '')}</span>
                            <div class="text-[10px] font-mono text-slate-400">${escHtml(n.phone_number_id || '')}</div>
                        </div>
                        <button type="button" onclick="document.getElementById('s-phone-id').value='${escHtml(n.phone_number_id || '')}'; showToast('Selected phone number ID');" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm">Use</button>
                    </div>`).join('');
            } catch (err) {
                box.textContent = 'Error: ' + err.message;
            }
        }

        async function placeOutboundCall() {
            const chosen = document.getElementById('dial-provider').value;
            const payload = {
                to_number: document.getElementById('dial-to').value.trim(),
                phone_number_id: document.getElementById('s-phone-id').value.trim(),
                provider: chosen === 'twilio' ? 'twilio' : 'sip',
            };
            if (chosen === 'sarvam') payload.provider_engine = 'sarvam';
            else if (chosen === 'sip' || chosen === 'twilio') payload.provider_engine = 'elevenlabs';
            try {
                const res = await fetch(`${VAI_AJAX}&act=place_call`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload),
                });
                const data = await res.json();
                if (!data.ok) throw new Error(data.error || 'Call failed');
                showToast(data.message);
            } catch (err) { showToast('Call Error: ' + err.message); }
        }

        // --- Hybrid Provider Switch + Sarvam AI Live Voice/Chat ---
        const ACTIVE_VOICE_PROVIDER = <?php echo json_encode($activeProvider); ?>;
        let sarvamHistory = [];
        let sarvamRecorder = null;
        let sarvamChunks = [];

        async function switchVoiceProvider(provider) {
            try {
                const res = await fetch(`${VAI_AJAX}&act=set_provider`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ provider }),
                });
                const data = await res.json();
                if (!data.ok) throw new Error(data.error || 'Switch failed');
                showToast(data.message);
                setTimeout(() => window.location.reload(), 450);
            } catch (err) { showToast('Error: ' + err.message); }
        }

        async function saveSarvamSettings() {
            try {
                const res = await fetch(`${VAI_AJAX}&act=save_sarvam_settings`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        sarvam_api_key: document.getElementById('sv-api-key').value.trim(),
                        sarvam_samvaad_api_key: document.getElementById('sv-samvaad-key').value.trim(),
                        sarvam_speaker: document.getElementById('sv-speaker').value,
                        sarvam_language: document.getElementById('sv-language').value,
                        sarvam_tts_model: document.getElementById('sv-tts-model').value,
                        sarvam_pace: document.getElementById('sv-pace').value,
                        sarvam_org_id: document.getElementById('sv-org-id').value.trim(),
                        sarvam_workspace_id: document.getElementById('sv-ws-id').value.trim(),
                        sarvam_app_id: document.getElementById('sv-app-id').value.trim(),
                        sarvam_app_version: document.getElementById('sv-app-ver').value.trim(),
                        sarvam_connection_id: document.getElementById('sv-conn-id').value.trim(),
                        sarvam_agent_phone: document.getElementById('sv-agent-phone').value.trim(),
                    }),
                });
                const data = await res.json();
                if (!data.ok) throw new Error(data.error || 'Save failed');
                showToast(data.message);
                setTimeout(() => window.location.reload(), 550);
            } catch (err) { showToast('Error: ' + err.message); }
        }

        function resetSarvamChat() {
            sarvamHistory = [];
            const log = document.getElementById('console-log');
            if (log) log.innerHTML = '<div class="chat-bubble chat-bubble-sys">Sarvam AI conversation reset. Speak or type below.</div>';
        }

        function playSarvamAudio(b64, mime) {
            if (!b64) return;
            const player = document.getElementById('sarvam-audio-player');
            if (!player) return;
            player.src = `data:${mime || 'audio/wav'};base64,${b64}`;
            player.play().catch(() => {});
        }

        async function sendSarvamText() {
            const inp = document.getElementById('console-text-input');
            const text = inp ? inp.value.trim() : '';
            if (!text) return;
            inp.value = '';
            appendBubble('user', text);
            sarvamHistory.push({ role: 'user', text });
            const leadId = document.getElementById('sim-lead-select')?.value || 0;
            setConnState('connecting', 'Sarvam + Gemini thinking & generating Indian voice...');
            try {
                const res = await fetch(`${VAI_AJAX}&act=sarvam_chat_turn`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ text, lead_id: parseInt(leadId || '0', 10), history: sarvamHistory }),
                });
                const data = await res.json();
                if (!data.ok) throw new Error(data.error || 'Sarvam reply failed');
                appendBubble('agent', data.reply_text);
                sarvamHistory.push({ role: 'agent', text: data.reply_text });
                if (data.audio_base64) playSarvamAudio(data.audio_base64, data.audio_mime);
                if (data.tts_warning) appendBubble('sys', 'TTS note: ' + data.tts_warning);
                setConnState('live', `Sarvam AI ready (${data.language || 'hi-IN'}${data.catalog_hit ? ' · live SKU matched' : ''})`);
            } catch (err) {
                appendBubble('sys', 'Error: ' + err.message);
                setConnState('idle', 'Sarvam error — check API key in Phones & Settings.');
            }
        }

        async function toggleSarvamMic(btn) {
            if (sarvamRecorder && sarvamRecorder.state === 'recording') {
                sarvamRecorder.stop();
                btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Processing...';
                btn.disabled = true;
                return;
            }
            try {
                const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
                sarvamChunks = [];
                sarvamRecorder = new MediaRecorder(stream);
                sarvamRecorder.ondataavailable = (e) => { if (e.data.size > 0) sarvamChunks.push(e.data); };
                sarvamRecorder.onstop = async () => {
                    stream.getTracks().forEach(t => t.stop());
                    const blob = new Blob(sarvamChunks, { type: sarvamRecorder.mimeType || 'audio/webm' });
                    const fd = new FormData();
                    fd.append('audio', blob, 'turn.webm');
                    fd.append('lead_id', document.getElementById('sim-lead-select')?.value || '0');
                    fd.append('history', JSON.stringify(sarvamHistory));
                    setConnState('connecting', 'Transcribing with Sarvam Saaras v4 -> Gemini -> Bulbul TTS...');
                    try {
                        const res = await fetch(`${VAI_AJAX}&act=sarvam_chat_turn`, { method: 'POST', body: fd });
                        const data = await res.json();
                        if (!data.ok) throw new Error(data.error || 'Voice turn failed');
                        appendBubble('user', data.user_text);
                        appendBubble('agent', data.reply_text);
                        sarvamHistory.push({ role: 'user', text: data.user_text });
                        sarvamHistory.push({ role: 'agent', text: data.reply_text });
                        if (data.audio_base64) playSarvamAudio(data.audio_base64, data.audio_mime);
                        if (data.tts_warning) appendBubble('sys', 'TTS note: ' + data.tts_warning);
                        setConnState('live', `Sarvam AI ready (${data.language || 'codemix'})`);
                    } catch (err) {
                        appendBubble('sys', 'Error: ' + err.message);
                        setConnState('idle', 'Sarvam voice turn failed.');
                    } finally {
                        btn.disabled = false;
                        btn.innerHTML = '<i class="fa-solid fa-microphone"></i> Record Voice Turn';
                    }
                };
                sarvamRecorder.start();
                btn.innerHTML = '<i class="fa-solid fa-stop"></i> Stop &amp; Send';
                setConnState('live', 'Recording your voice turn (English / Hindi / Hinglish)...');
            } catch (err) {
                showToast('Mic Error: ' + err.message);
            }
        }

        async function checkProdWebhook() {
            const out = document.getElementById('webhook-health-out');
            out.classList.remove('hidden');
            out.textContent = 'Checking https://srishringarr.com/API/v1/voice-agent-webhook.php...';
            try {
                const res = await fetch(`${VAI_AJAX}&act=check_webhook`);
                const data = await res.json();
                if (!data.ok) throw new Error(data.error || 'Check failed');
                out.textContent = JSON.stringify(data.status, null, 2);
            } catch (err) { out.textContent = 'Error: ' + err.message; }
        }

        function escHtml(s) {
            const d = document.createElement('div');
            d.textContent = s == null ? '' : String(s);
            return d.innerHTML;
        }

        <?php if ($tab === 'script'): ?>
            loadAgentConfig();
        <?php endif; ?>
    </script>
</body>
</html>
