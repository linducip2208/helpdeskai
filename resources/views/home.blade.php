<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ brand_name() }} — AI Customer Support Platform</title>
    <meta name="description" content="{{ \App\Models\Setting::get('site_description') ?: 'Satu platform untuk ticketing, live chat, omnichannel support, AI copilot, SLA, automation, dan knowledge base. Self-hosted dan kendali AI di tangan Anda.' }}">
    <meta name="theme-color" content="{{ brand_primary_color() }}">
    <link rel="icon" type="image/svg+xml" href="/icons/icon-192.svg">
    <script>
        try { document.documentElement.setAttribute('data-bs-theme', localStorage.getItem('helpdeskai-theme') || 'light'); } catch (e) {}
    </script>
    <style>
        :root { --tblr-primary: {{ brand_primary_color() }}; --hd-ink:#101828; --hd-muted:#667085; --hd-blue:#315efb; --hd-cyan:#28c6d8; --hd-line:#e8edf5; --hd-soft:#f5f8ff; }
        html { scroll-behavior:smooth; scroll-padding-top:90px; }
        body { color:var(--hd-ink); background:#fff; }
        .hd-nav { position:sticky; top:0; z-index:100; background:rgba(255,255,255,.9); backdrop-filter:blur(16px); border-bottom:1px solid rgba(232,237,245,.9); }
        .hd-nav .nav-link { color:#475467; font-weight:600; font-size:.9rem; }
        .hd-brand { color:var(--hd-ink); font-weight:800; letter-spacing:-.04em; font-size:1.25rem; }
        .hd-brand-mark { width:34px;height:34px;border-radius:11px;display:grid;place-items:center;color:#fff;background:linear-gradient(135deg,#315efb,#21bfd1);box-shadow:0 8px 20px #315efb35; }
        .hd-hero { position:relative; overflow:hidden; padding:90px 0 76px; background:radial-gradient(ellipse at 80% 15%,#dce8ff 0,transparent 36%),radial-gradient(ellipse at 10% 90%,#e7fbff 0,transparent 34%),linear-gradient(180deg,#f8faff 0%,#fff 100%); }
        .hd-eyebrow { display:inline-flex;align-items:center;gap:9px;padding:7px 12px;border:1px solid #dce6ff;background:#fff;border-radius:99px;color:#3154c9;font-size:.78rem;font-weight:750;letter-spacing:.04em; }
        .hd-dot { width:7px;height:7px;border-radius:50%;background:#22c58b;box-shadow:0 0 0 4px #22c58b20; }
        .hd-hero h1 { max-width:720px;font-size:clamp(2.65rem,5vw,4.65rem);line-height:1.04;letter-spacing:-.065em;font-weight:850;margin:22px 0; }
        .hd-gradient { background:linear-gradient(100deg,#315efb 10%,#12a8c7 90%);-webkit-background-clip:text;background-clip:text;color:transparent; }
        .hd-lead { max-width:630px;color:#5d6b82;font-size:1.15rem;line-height:1.8; }
        .hd-btn { border-radius:12px;padding:13px 19px;font-weight:750; }
        .hd-btn-primary { color:#fff;background:linear-gradient(100deg,#315efb,#2378ee);border:0;box-shadow:0 12px 24px #315efb35; }
        .hd-btn-primary:hover { color:#fff;transform:translateY(-1px);box-shadow:0 16px 30px #315efb45; }
        .hd-btn-outline { border:1px solid #d7dfed;background:#fff;color:#24324a; }
        .hd-proof { color:#758198;font-size:.84rem; }
        .hd-window { position:relative;background:#fff;border:1px solid #e4eaf4;border-radius:20px;box-shadow:0 28px 80px #243b6820;overflow:hidden;transform:perspective(1200px) rotateY(-5deg) rotateX(2deg); }
        .hd-window-top { height:45px;background:#fbfcff;border-bottom:1px solid #edf0f6;display:flex;align-items:center;padding:0 15px;gap:6px; }
        .hd-window-top i { width:8px;height:8px;border-radius:50%;background:#d6ddeb; }
        .hd-window-title { margin-left:10px;color:#8994a8;font-size:.7rem;font-weight:700; }
        .hd-dashboard { display:grid;grid-template-columns:115px 1fr;min-height:330px; }
        .hd-side { background:#17243c;padding:18px 12px;color:#aebbd0; }
        .hd-side-brand { color:#fff;font-size:.75rem;font-weight:800;margin-bottom:23px; }
        .hd-side-item { font-size:.62rem;padding:8px 9px;border-radius:7px;margin:3px 0; }
        .hd-side-item.active { background:#315efb;color:#fff; }
        .hd-main { padding:18px;background:#fbfcff;min-width:0; }
        .hd-main h3 { font-size:1rem;font-weight:800;margin:0 0 3px; }
        .hd-sub { color:#98a2b3;font-size:.62rem; }
        .hd-stat-grid { display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin:15px 0; }
        .hd-stat { background:#fff;border:1px solid #edf0f5;border-radius:9px;padding:10px; }
        .hd-stat small { color:#8a95a8;font-size:.56rem;display:block; }
        .hd-stat strong { font-size:1.1rem;display:block;margin-top:4px; }
        .hd-ticket { display:flex;align-items:center;gap:9px;background:#fff;border:1px solid #edf0f5;border-radius:8px;padding:10px;margin-top:7px; }
        .hd-avatar { width:25px;height:25px;border-radius:8px;background:#e5edff;color:#315efb;display:grid;place-items:center;font-size:.58rem;font-weight:800;flex:none; }
        .hd-ticket-copy { min-width:0;flex:1; }
        .hd-ticket-copy b { display:block;font-size:.62rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis; }
        .hd-ticket-copy small { color:#98a2b3;font-size:.54rem; }
        .hd-pill { border-radius:99px;padding:4px 7px;font-size:.5rem;font-weight:800;white-space:nowrap;background:#e9f8f1;color:#159768; }
        .hd-ai-float { position:absolute;right:-18px;bottom:27px;width:190px;background:#fff;border:1px solid #e4eaf4;border-radius:14px;padding:13px;box-shadow:0 18px 42px #243b6825; }
        .hd-ai-float b { font-size:.72rem;display:block; }
        .hd-ai-float p { color:#667085;font-size:.62rem;line-height:1.5;margin:7px 0 0; }
        .hd-section { padding:84px 0; }
        .hd-section-soft { background:#f7f9fd; }
        .hd-kicker { color:#315efb;text-transform:uppercase;letter-spacing:.13em;font-size:.72rem;font-weight:850; }
        .hd-heading { max-width:760px;margin:10px auto 14px;text-align:center;font-size:clamp(2rem,3.3vw,3rem);font-weight:850;letter-spacing:-.055em;line-height:1.12; }
        .hd-section-lead { max-width:720px;margin:0 auto;text-align:center;color:var(--hd-muted);font-size:1.03rem;line-height:1.75; }
        .hd-card { height:100%;padding:25px;border:1px solid var(--hd-line);border-radius:17px;background:#fff;transition:transform .2s,box-shadow .2s,border-color .2s; }
        .hd-card:hover { transform:translateY(-4px);border-color:#cbd8ff;box-shadow:0 16px 38px #263b6810; }
        .hd-icon { width:46px;height:46px;border-radius:13px;display:grid;place-items:center;background:#edf2ff;color:#315efb;font-size:1.25rem;margin-bottom:18px; }
        .hd-card h3 { font-size:1.05rem;font-weight:800;letter-spacing:-.02em; }
        .hd-card p { color:#667085;font-size:.91rem;line-height:1.7;margin:0; }
        .hd-feature-list { list-style:none;padding:0;margin:17px 0 0;display:grid;gap:9px; }
        .hd-feature-list li { color:#536178;font-size:.87rem;display:flex;gap:9px;align-items:flex-start; }
        .hd-check { color:#16a477;font-weight:900; }
        .hd-channel { display:flex;align-items:center;gap:12px;padding:14px 16px;background:#fff;border:1px solid var(--hd-line);border-radius:13px;height:100%; }
        .hd-channel-icon { width:38px;height:38px;display:grid;place-items:center;border-radius:11px;background:#f0f4ff;color:#315efb;font-weight:850; }
        .hd-channel b { display:block;font-size:.9rem; }
        .hd-channel small { color:#8490a3;font-size:.75rem; }
        .hd-split { display:grid;grid-template-columns:1fr 1fr;gap:48px;align-items:center; }
        .hd-panel { background:#fff;border:1px solid #e5ebf4;border-radius:18px;padding:23px;box-shadow:0 18px 50px #243b6810; }
        .hd-panel-row { display:flex;align-items:center;gap:12px;padding:13px 0;border-bottom:1px solid #eff2f7; }
        .hd-panel-row:last-child { border:0; }
        .hd-panel-row b { display:block;font-size:.83rem; }
        .hd-panel-row small { color:#8a95a8;font-size:.73rem; }
        .hd-tag { margin-left:auto;border-radius:99px;padding:5px 9px;font-size:.65rem;font-weight:800;background:#eaf8f2;color:#16865e; }
        .hd-cta { padding:65px 28px;border-radius:24px;text-align:center;color:#fff;background:radial-gradient(circle at 80% 10%,#6588ff 0,transparent 35%),linear-gradient(115deg,#172d70,#2457d9 60%,#167eaf); }
        .hd-cta h2 { font-size:clamp(2rem,3.5vw,3rem);font-weight:850;letter-spacing:-.05em; }
        .hd-footer { background:#101b31;color:#c4cee0;padding:55px 0 25px; }
        .hd-footer a { color:#c4cee0;text-decoration:none; }
        .hd-footer a:hover { color:#fff; }
        .hd-footer-title { color:#fff;font-weight:800;font-size:.83rem;margin-bottom:14px; }
        @media(max-width:991px) { .hd-hero {padding:65px 0 55px}.hd-window {transform:none;margin:25px 10px 0}.hd-ai-float {right:-8px}.hd-split {grid-template-columns:1fr;gap:28px}.hd-section {padding:65px 0} }
        @media(max-width:575px) { .hd-hero h1{font-size:2.65rem}.hd-dashboard{grid-template-columns:78px 1fr;min-height:280px}.hd-side{padding:13px 7px}.hd-side-item{font-size:.52rem;padding:7px 5px}.hd-main{padding:12px}.hd-stat-grid{gap:5px}.hd-stat{padding:7px}.hd-stat strong{font-size:.9rem}.hd-ticket{padding:7px;gap:6px}.hd-ticket-copy b{font-size:.55rem}.hd-ai-float{width:155px;right:-5px;bottom:12px}.hd-card{padding:21px}.hd-section{padding:55px 0} }
    </style>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="app-shell app-shell-public">
<header class="hd-nav">
    <nav class="container-xl navbar navbar-expand-lg py-3" aria-label="Main navigation">
        <a class="navbar-brand hd-brand d-flex align-items-center gap-2" href="{{ url('/') }}">
            <span class="hd-brand-mark" aria-hidden="true">✦</span><span>{{ brand_name() }}</span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#hdNav" aria-controls="hdNav" aria-expanded="false" aria-label="Toggle navigation"><span class="navbar-toggler-icon"></span></button>
        <div class="collapse navbar-collapse" id="hdNav">
            <ul class="navbar-nav mx-auto gap-lg-2">
                <li class="nav-item"><a class="nav-link" href="#platform">Platform</a></li>
                <li class="nav-item"><a class="nav-link" href="#ai">AI Copilot</a></li>
                <li class="nav-item"><a class="nav-link" href="#channels">Channels</a></li>
                <li class="nav-item"><a class="nav-link" href="#security">Security</a></li>
                <li class="nav-item"><a class="nav-link" href="{{ url('/knowledge-base') }}">Knowledge Base</a></li>
                <li class="nav-item"><a class="nav-link" href="{{ url('/docs') }}">Docs</a></li>
            </ul>
            <div class="d-flex align-items-center gap-2 mt-3 mt-lg-0">
                <button type="button" onclick="toggleTheme()" class="btn btn-icon btn-ghost-secondary" aria-label="Toggle dark mode" title="Toggle dark mode">◐</button>
                @auth
                    <a href="{{ url('/dashboard') }}" class="btn btn-outline-primary hd-btn">Dashboard</a>
                    @if(auth()->user()->hasRole('admin'))<a href="{{ url('/admin') }}" class="btn btn-primary hd-btn">Admin</a>@endif
                @else
                    <a href="{{ route('login') }}" class="btn btn-ghost-secondary fw-bold">Masuk</a>
                    <a href="{{ url('/contact') }}" class="btn hd-btn hd-btn-primary">Hubungi Kami <span aria-hidden="true">→</span></a>
                @endauth
            </div>
        </div>
    </nav>
</header>

<main>
<section class="hd-hero">
    <div class="container-xl">
        <div class="row align-items-center g-5">
            <div class="col-lg-6">
                <div class="hd-eyebrow"><span class="hd-dot"></span> AI-POWERED CUSTOMER SUPPORT PLATFORM</div>
                <h1>Customer support yang lebih <span class="hd-gradient">cepat, cerdas,</span> dan terkendali.</h1>
                <p class="hd-lead">Satukan tiket, live chat, email, dan berbagai kanal pelanggan dalam satu workspace. Biarkan AI membantu tim Anda memahami masalah, menyusun jawaban, dan menjaga SLA.</p>
                <div class="d-flex flex-wrap gap-3 mt-4">
                    <a href="{{ url('/contact') }}" class="btn hd-btn hd-btn-primary">Jadwalkan Demo <span aria-hidden="true">→</span></a>
                    <a href="#platform" class="btn hd-btn hd-btn-outline">Jelajahi Platform</a>
                </div>
                <div class="d-flex flex-wrap gap-3 gap-md-4 mt-4 hd-proof">
                    <span>✓ Self-hosted</span><span>✓ AI provider fleksibel</span><span>✓ Bahasa Indonesia & English</span>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="position-relative">
                    <div class="hd-window" aria-label="Illustration of the HelpDesk AI support dashboard">
                        <div class="hd-window-top"><i></i><i></i><i></i><span class="hd-window-title">HELPDESK AI / SUPPORT WORKSPACE</span></div>
                        <div class="hd-dashboard">
                            <aside class="hd-side"><div class="hd-side-brand">✦ HelpDesk AI</div><div class="hd-side-item active">▦ Overview</div><div class="hd-side-item">▤ All tickets</div><div class="hd-side-item">◉ Conversations</div><div class="hd-side-item">▧ Knowledge</div><div class="hd-side-item">⌁ Automation</div><div class="hd-side-item">▥ Analytics</div></aside>
                            <div class="hd-main">
                                <h3>Support overview</h3><div class="hd-sub">Monitor your team's customer support</div>
                                <div class="hd-stat-grid"><div class="hd-stat"><small>Open tickets</small><strong>128</strong></div><div class="hd-stat"><small>Resolved today</small><strong>46</strong></div><div class="hd-stat"><small>SLA achieved</small><strong>96%</strong></div></div>
                                <div class="d-flex justify-content-between align-items-center"><b style="font-size:.7rem">Recent tickets</b><span class="hd-sub">View all →</span></div>
                                <div class="hd-ticket"><span class="hd-avatar">AR</span><span class="hd-ticket-copy"><b>Unable to access my account</b><small>#TKT-A3B9X · Technical</small></span><span class="hd-pill">In progress</span></div>
                                <div class="hd-ticket"><span class="hd-avatar" style="background:#fff0e7;color:#d97706">NS</span><span class="hd-ticket-copy"><b>Invoice payment confirmation</b><small>#TKT-C8D2K · Billing</small></span><span class="hd-pill" style="background:#fff5df;color:#b7791f">Waiting</span></div>
                                <div class="hd-ticket"><span class="hd-avatar" style="background:#f2eaff;color:#8154c8">DK</span><span class="hd-ticket-copy"><b>Request product information</b><small>#TKT-F5M1P · General</small></span><span class="hd-pill">Open</span></div>
                            </div>
                        </div>
                    </div>
                    <div class="hd-ai-float"><div class="d-flex align-items-center gap-2"><span class="hd-icon mb-0" style="width:27px;height:27px;font-size:.8rem">✦</span><b>AI Reply Suggestion</b></div><p>“Terima kasih sudah menghubungi kami. Saya bantu periksa kendala akun Anda...”</p><small class="text-success fw-bold">● Draft siap ditinjau agen</small></div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="py-4 border-top border-bottom" style="border-color:#edf1f7!important">
    <div class="container-xl">
        <div class="row text-center g-3">
            <div class="col-6 col-md-3"><div class="fw-bold fs-3">360°</div><div class="text-muted small">Customer support workspace</div></div>
            <div class="col-6 col-md-3"><div class="fw-bold fs-3">AI</div><div class="text-muted small">Copilot & intelligent automation</div></div>
            <div class="col-6 col-md-3"><div class="fw-bold fs-3">Omnichannel</div><div class="text-muted small">Multi-channel conversations</div></div>
            <div class="col-6 col-md-3"><div class="fw-bold fs-3">Self-hosted</div><div class="text-muted small">Your infrastructure, your data</div></div>
        </div>
    </div>
</section>

<section id="platform" class="hd-section">
    <div class="container-xl">
        <div class="text-center"><div class="hd-kicker">ONE CONNECTED PLATFORM</div><h2 class="hd-heading">Semua kebutuhan support, dalam satu sistem.</h2><p class="hd-section-lead">Kurangi aplikasi yang terpisah-pisah. Kelola perjalanan pelanggan dari pertanyaan pertama sampai masalah terselesaikan.</p></div>
        <div class="row g-4 mt-4">
            <div class="col-md-6 col-lg-4"><article class="hd-card"><div class="hd-icon">▤</div><h3>Advanced Ticket Management</h3><p>Kelola seluruh permintaan pelanggan dengan alur kerja yang terstruktur dan riwayat yang lengkap.</p><ul class="hd-feature-list"><li><span class="hd-check">✓</span> Assignment, department & skill-based routing</li><li><span class="hd-check">✓</span> Prioritas, tags, custom fields & attachments</li><li><span class="hd-check">✓</span> Merge, split, approval, snooze & Kanban</li><li><span class="hd-check">✓</span> Internal notes, watchers & PDF export</li></ul></article></div>
            <div class="col-md-6 col-lg-4"><article class="hd-card"><div class="hd-icon">◉</div><h3>Live Chat & Customer Portal</h3><p>Berikan jalur komunikasi langsung dan transparan kepada pelanggan.</p><ul class="hd-feature-list"><li><span class="hd-check">✓</span> Guest live chat dan percakapan realtime</li><li><span class="hd-check">✓</span> Typing indicator, unread status & file sharing</li><li><span class="hd-check">✓</span> Konversi percakapan menjadi tiket</li><li><span class="hd-check">✓</span> Customer portal, CSAT & notification settings</li></ul></article></div>
            <div class="col-md-6 col-lg-4"><article class="hd-card"><div class="hd-icon">⌁</div><h3>SLA & Escalation Engine</h3><p>Pastikan setiap permintaan ditangani sesuai target dan prioritas bisnis.</p><ul class="hd-feature-list"><li><span class="hd-check">✓</span> First response & resolution targets</li><li><span class="hd-check">✓</span> Business hours, holidays & timezone</li><li><span class="hd-check">✓</span> Pause saat menunggu pelanggan</li><li><span class="hd-check">✓</span> Warning, breach alert & escalation rules</li></ul></article></div>
            <div class="col-md-6 col-lg-4"><article class="hd-card"><div class="hd-icon">⚙</div><h3>Workflow Automation</h3><p>Otomatiskan pekerjaan berulang dengan aturan yang dapat dikonfigurasi.</p><ul class="hd-feature-list"><li><span class="hd-check">✓</span> IF conditions → THEN actions</li><li><span class="hd-check">✓</span> Routing, assignment, tags & notifications</li><li><span class="hd-check">✓</span> Canned responses dan one-click macros</li><li><span class="hd-check">✓</span> Execution history, duration & error logs</li></ul></article></div>
            <div class="col-md-6 col-lg-4"><article class="hd-card"><div class="hd-icon">▥</div><h3>Analytics & Reporting</h3><p>Pahami performa layanan dengan metrik operasional yang terukur.</p><ul class="hd-feature-list"><li><span class="hd-check">✓</span> Ticket volume, backlog & resolution trends</li><li><span class="hd-check">✓</span> Agent performance & department workload</li><li><span class="hd-check">✓</span> SLA compliance, CSAT & QA scores</li><li><span class="hd-check">✓</span> CSV/XLSX export dan daily digest</li></ul></article></div>
            <div class="col-md-6 col-lg-4"><article class="hd-card"><div class="hd-icon">▧</div><h3>Knowledge Base & Self-Service</h3><p>Bantu pelanggan menemukan solusi tanpa harus selalu membuat tiket.</p><ul class="hd-feature-list"><li><span class="hd-check">✓</span> Artikel, FAQ & kategori bertingkat</li><li><span class="hd-check">✓</span> Draft, review, revisions & scheduled publish</li><li><span class="hd-check">✓</span> Public/internal visibility dan SEO</li><li><span class="hd-check">✓</span> AI search, feedback & failed-search analytics</li></ul></article></div>
        </div>
    </div>
</section>

<section id="ai" class="hd-section hd-section-soft">
    <div class="container-xl">
        <div class="hd-split">
            <div><div class="hd-kicker">AI COPILOT</div><h2 class="display-5 fw-bolder mt-2 mb-3" style="letter-spacing:-.05em">AI yang membantu agen bekerja lebih cerdas.</h2><p class="text-muted fs-4">Bukan chatbot tempelan. AI terintegrasi ke alur ticketing, percakapan, dan knowledge base—dengan kontrol provider, biaya, dan kebijakan data.</p>
                <ul class="hd-feature-list mt-4"><li><span class="hd-check">✓</span> <b>Auto classification:</b> kategori, departemen, dan prioritas.</li><li><span class="hd-check">✓</span> <b>Suggested replies:</b> draft jawaban berdasarkan konteks tiket dan knowledge base.</li><li><span class="hd-check">✓</span> <b>Sentiment analysis:</b> deteksi pelanggan frustrasi dan risiko eskalasi.</li><li><span class="hd-check">✓</span> <b>Knowledge RAG:</b> jawaban dengan referensi artikel dan confidence score.</li><li><span class="hd-check">✓</span> <b>Translate & rewrite:</b> ubah bahasa dan gaya jawaban.</li><li><span class="hd-check">✓</span> <b>Predictive SLA & KB gap:</b> prediksi penyelesaian dan temukan topik yang belum terdokumentasi.</li></ul>
            </div>
            <div class="hd-panel">
                <div class="d-flex align-items-center justify-content-between mb-3"><div><div class="fw-bold">AI Provider Control</div><small class="text-muted">Choose your model and manage usage</small></div><span class="hd-tag">Configurable</span></div>
                <div class="hd-panel-row"><span class="hd-icon mb-0">✦</span><div><b>OpenAI-compatible</b><small>Compatible APIs & model presets</small></div><span class="hd-tag">Available</span></div>
                <div class="hd-panel-row"><span class="hd-icon mb-0">A</span><div><b>Anthropic</b><small>Provider adapter</small></div><span class="hd-tag">Available</span></div>
                <div class="hd-panel-row"><span class="hd-icon mb-0">G</span><div><b>Google Gemini</b><small>Provider adapter</small></div><span class="hd-tag">Available</span></div>
                <div class="hd-panel-row"><span class="hd-icon mb-0">⌁</span><div><b>Priority failover</b><small>Timeouts, retries & fallback</small></div><span class="hd-tag">Built in</span></div>
                <div class="hd-panel-row"><span class="hd-icon mb-0">▥</span><div><b>Usage & cost tracking</b><small>Tokens, estimated cost & latency</small></div><span class="hd-tag">Built in</span></div>
                <p class="text-muted small mt-3 mb-0">AI provider keys dienkripsi saat disimpan. Fitur AI dapat dikonfigurasi per kemampuan, termasuk budget dan kebijakan pemrosesan konten.</p>
            </div>
        </div>
    </div>
</section>

<section id="channels" class="hd-section">
    <div class="container-xl">
        <div class="text-center"><div class="hd-kicker">OMNICHANNEL SUPPORT</div><h2 class="hd-heading">Temui pelanggan di kanal yang mereka gunakan.</h2><p class="hd-section-lead">Satukan pesan masuk ke dalam alur kerja support. Ketersediaan kanal mengikuti konfigurasi provider dan kredensial masing-masing.</p></div>
        <div class="row g-3 mt-4">
            <div class="col-6 col-md-4 col-lg-3"><div class="hd-channel"><span class="hd-channel-icon">✉</span><div><b>Email</b><small>Inbound & outbound piping</small></div></div></div>
            <div class="col-6 col-md-4 col-lg-3"><div class="hd-channel"><span class="hd-channel-icon">◉</span><div><b>Web & Widget</b><small>Website support</small></div></div></div>
            <div class="col-6 col-md-4 col-lg-3"><div class="hd-channel"><span class="hd-channel-icon">◌</span><div><b>Live Chat</b><small>Guest & authenticated</small></div></div></div>
            <div class="col-6 col-md-4 col-lg-3"><div class="hd-channel"><span class="hd-channel-icon">W</span><div><b>WhatsApp</b><small>Cloud API</small></div></div></div>
            <div class="col-6 col-md-4 col-lg-3"><div class="hd-channel"><span class="hd-channel-icon">➤</span><div><b>Telegram</b><small>Bot API</small></div></div></div>
            <div class="col-6 col-md-4 col-lg-3"><div class="hd-channel"><span class="hd-channel-icon">SMS</span><div><b>SMS</b><small>HTTP gateway</small></div></div></div>
            <div class="col-6 col-md-4 col-lg-3"><div class="hd-channel"><span class="hd-channel-icon">⌘</span><div><b>Slack</b><small>ChatOps notifications</small></div></div></div>
            <div class="col-6 col-md-4 col-lg-3"><div class="hd-channel"><span class="hd-channel-icon">T</span><div><b>Microsoft Teams</b><small>ChatOps notifications</small></div></div></div>
        </div>
    </div>
</section>

<section id="security" class="hd-section hd-section-soft">
    <div class="container-xl">
        <div class="hd-split">
            <div><div class="hd-kicker">CONTROL, SECURITY & OWNERSHIP</div><h2 class="display-5 fw-bolder mt-2 mb-3" style="letter-spacing:-.05em">Infrastruktur dan data tetap dalam kendali Anda.</h2><p class="text-muted fs-4">Deploy pada infrastruktur sendiri. Atur akses tim, integrasi, dan kebijakan AI sesuai kebutuhan organisasi.</p><a href="{{ url('/docs') }}" class="btn hd-btn hd-btn-outline mt-3">Baca dokumentasi →</a></div>
            <div class="row g-3">
                <div class="col-6"><div class="hd-card"><div class="hd-icon">⌑</div><h3>Granular RBAC</h3><p>Role dan permission untuk membatasi akses berdasarkan tanggung jawab.</p></div></div>
                <div class="col-6"><div class="hd-card"><div class="hd-icon">▣</div><h3>2FA & Audit Log</h3><p>TOTP, recovery codes, session controls dan jejak aktivitas.</p></div></div>
                <div class="col-6"><div class="hd-card"><div class="hd-icon">⌘</div><h3>Secure API</h3><p>Sanctum, scoped API keys, rate limits dan idempotency.</p></div></div>
                <div class="col-6"><div class="hd-card"><div class="hd-icon">◈</div><h3>Self-hosted</h3><p>MySQL atau SQLite, private file storage dan backup terjadwal.</p></div></div>
                <div class="col-6"><div class="hd-card"><div class="hd-icon">◐</div><h3>White-label</h3><p>Atur nama produk, logo, warna utama, tagline dan footer.</p></div></div>
                <div class="col-6"><div class="hd-card"><div class="hd-icon">▤</div><h3>Operational Health</h3><p>Health checks, readiness, queue dashboard dan Prometheus metrics.</p></div></div>
            </div>
        </div>
    </div>
</section>

<section class="hd-section">
    <div class="container-xl">
        <div class="hd-cta">
            <div class="hd-kicker" style="color:#b9d7ff">READY TO IMPROVE YOUR SUPPORT?</div>
            <h2 class="mt-3 mb-3">Ubah percakapan menjadi pengalaman pelanggan yang lebih baik.</h2>
            <p class="mx-auto mb-4" style="max-width:650px;color:#e1eaff">Lihat bagaimana HelpDesk AI dapat disesuaikan dengan proses layanan pelanggan dan infrastruktur bisnis Anda.</p>
            <div class="d-flex flex-wrap justify-content-center gap-3"><a href="{{ url('/contact') }}" class="btn btn-light hd-btn">Konsultasi & Demo →</a><a href="{{ url('/knowledge-base') }}" class="btn btn-outline-light hd-btn">Jelajahi Knowledge Base</a></div>
        </div>
    </div>
</section>
</main>

<footer class="hd-footer">
    <div class="container-xl">
        <div class="row g-4">
            <div class="col-lg-5"><a class="d-inline-flex align-items-center gap-2 text-white fw-bold fs-3 text-decoration-none" href="{{ url('/') }}"><span class="hd-brand-mark">✦</span>{{ brand_name() }}</a><p class="mt-3 mb-0 small" style="max-width:390px;color:#aab7cc">{{ brand_tagline() ?: 'AI-powered customer support platform untuk tim yang ingin bekerja lebih cepat, terukur, dan terkendali.' }}</p></div>
            <div class="col-6 col-lg-2"><div class="hd-footer-title">Platform</div><ul class="list-unstyled small d-grid gap-2"><li><a href="#platform">Features</a></li><li><a href="#ai">AI Copilot</a></li><li><a href="#channels">Channels</a></li><li><a href="#security">Security</a></li></ul></div>
            <div class="col-6 col-lg-2"><div class="hd-footer-title">Resources</div><ul class="list-unstyled small d-grid gap-2"><li><a href="{{ url('/knowledge-base') }}">Knowledge Base</a></li><li><a href="{{ url('/blog') }}">Blog</a></li><li><a href="{{ url('/docs') }}">Documentation</a></li><li><a href="{{ url('/feedback') }}">Feedback</a></li></ul></div>
            <div class="col-6 col-lg-3"><div class="hd-footer-title">Contact</div><ul class="list-unstyled small d-grid gap-2"><li><a href="{{ url('/contact') }}">Contact & Demo</a></li><li><a href="{{ route('support') }}">Support & Licensing</a></li><li><a href="{{ route('login') }}">Sign in</a></li></ul></div>
        </div>
        <div class="border-top mt-4 pt-4 d-flex flex-wrap justify-content-between gap-2 small" style="border-color:#2b3850!important;color:#8e9bb1"><span>© {{ date('Y') }} {{ brand_name() }}. All rights reserved.</span><span>Built for modern customer support teams.</span></div>
    </div>
</footer>
</body>
</html>
