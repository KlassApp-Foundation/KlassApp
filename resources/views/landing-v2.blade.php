<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>KlassApp: An open education protocol for humans and agents.</title>
    <meta name="description" content="KlassApp is an education protocol that runs in the tools educationists already use. Admins work in Slack, teachers enter marks from spreadsheets, and parents get school updates on WhatsApp through Toshi, the school's AI assistant.">
    <meta property="og:title" content="KlassApp: An open education protocol for humans and agents.">
    <meta property="og:description" content="KlassApp is an education protocol that runs in the tools educationists already use. Admins work in Slack, teachers enter marks from spreadsheets, and parents get school updates on WhatsApp through Toshi, the school's AI assistant.">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="KlassApp: An open education protocol for humans and agents.">
    <meta name="twitter:description" content="KlassApp is an education protocol that runs in the tools educationists already use. Admins work in Slack, teachers enter marks from spreadsheets, and parents get school updates on WhatsApp through Toshi, the school's AI assistant.">
    <link rel="canonical" href="{{ url()->current() }}">
    <script type="application/ld+json">
    {
      "@@context": "https://schema.org",
      "@type": "Organization",
      "name": "KlassApp",
      "url": "{{ url('/') }}",
      "description": "KlassApp is an education protocol that runs in the tools educationists already use.",
      "sameAs": ["https://github.com/KlassApp-Foundation/KlassApp"]
    }
    </script>

    @include('layouts.partials.favicon')

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Sora:wght@400;600;700;800&family=DM+Sans:ital,wght@0,400;0,500;0,600;0,700&display=swap" rel="stylesheet">

    @vite(['resources/css/landing-preview.css', 'resources/js/landing-preview.js'])
</head>
<body>
<div class="announce" id="announceBar" role="region" aria-label="Announcement">
  <p class="announce-text">The source is public on GitHub; supported self-hosting opens after an independent security review.</p>
  <button type="button" class="announce-close" id="announceClose" aria-label="Dismiss announcement">&times;</button>
</div>
{{-- Live cutover: landing-d1 (Direction 1, Ledger) on /. Legacy /landing-preview redirects here. --}}
<nav class="navbar" id="navbar" aria-label="Main">
  <div class="navbar-inner">
    <a href="{{ url('/') }}" class="navbar-logo" aria-label="KlassApp home">
      <img src="{{ asset('images/klassapp-horizontal-light.svg') }}" alt="KlassApp" class="navbar-logo-img" width="133" height="32" />
    </a>
    <ul class="navbar-links">
      <li><a href="#connectors">Integrations</a></li>
      <li><a href="#toshi">Toshi</a></li>
      <li><a href="#how-it-works">How it works</a></li>
      <li><a href="#trust">Protocol Cores</a></li>
      <li><a href="#compare">What we address</a></li>
      <li><a href="#faq">FAQ</a></li>
    </ul>
    <a href="{{ route('early-access.show') }}" class="btn btn-primary navbar-cta">Request early access</a>
    <button type="button" class="navbar-mobile-toggle" id="navbarMobileToggle" aria-label="Menu" aria-expanded="false" aria-controls="navbarMobilePanel">
      <svg class="icon-open" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
      <svg class="icon-close" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
    </button>
  </div>
  <div class="navbar-mobile-panel" id="navbarMobilePanel" hidden>
    <ul class="navbar-mobile-links">
      <li><a href="#connectors">Integrations</a></li>
      <li><a href="#toshi">Toshi</a></li>
      <li><a href="#how-it-works">How it works</a></li>
      <li><a href="#trust">Protocol Cores</a></li>
      <li><a href="#compare">What we address</a></li>
      <li><a href="#faq">FAQ</a></li>
    </ul>
    <a href="{{ route('early-access.show') }}" class="btn btn-primary navbar-mobile-cta">Request early access</a>
  </div>
</nav>

<section class="hero" id="hero">
  {{-- Ledger dot ground (landing-d1): a fine grid that opens around the copy, a coarser grid at the foot. --}}
  <div class="ledger-dots ledger-dots-fine" aria-hidden="true"></div>
  <div class="ledger-dots ledger-dots-mid" aria-hidden="true"></div>
  <div class="container hero-inner">
    <div class="hero-copy paper-under">
      <p class="hero-kicker">An open education protocol for humans and agents.</p>
      <h1>KlassApp is an education protocol that runs in the tools educationists already use.</h1>
      <a href="{{ route('early-access.show') }}" class="btn btn-primary btn-lg hero-cta-phone">Request early access</a>
      <p class="hero-sub">Admins manage school operations in Slack, teachers enter marks from spreadsheets, and parents receive their children's school updates on WhatsApp, all by chatting in natural language with Toshi, your school's AI assistant.</p>
      <ul class="hero-pills" aria-label="Commitments">
        <li>Free and open (MIT)</li>
        <li>Self-hosting after security review</li>
        <li>MCP-compatible</li>
      </ul>
      <div class="hero-actions">
        <a href="{{ route('early-access.show') }}" class="btn btn-primary btn-lg hero-cta-wide">Request early access</a>
        <a href="https://wa.me/256793844906?text=demo" target="_blank" rel="noopener noreferrer" class="btn btn-outline btn-lg">Try it on WhatsApp</a>
        <a href="https://github.com/KlassApp-Foundation/KlassApp" target="_blank" rel="noopener noreferrer" class="text-link">View the source on GitHub</a>
      </div>
    </div>

    {{-- Role preview (landing-d1 hero): one frame that resizes per role; tabs pick the role, auto-advance every 5s. --}}
    <div class="hero-preview">
      <div class="hero-orbit">
        <div class="hero-stage">
          <div class="hero-frame" id="heroFrame" data-role="parent" aria-hidden="true">

            <div class="hero-screen is-on" data-screen="parent">
              <div class="hs-head">
                <x-brand.whatsapp class="hs-head-mark" />
                <div class="hs-head-text"><span class="hs-title">Hillcrest Primary Academy</span><span class="hs-sub">School updates</span></div>
              </div>
              <div class="hs-body">
                <div class="hs-bubble">Hello, Amina's Term 2 report card is ready.</div>
                <div class="hs-card">
                  <div class="hs-card-top"><span class="hs-card-title">Report card · Term 2</span><span class="hs-badge">Released</span></div>
                  <div class="hs-card-meta">Amina Reyes · Primary Five · A</div>
                  <div class="hs-line"><span>Mathematics</span><b>82</b></div>
                  <div class="hs-line"><span>English</span><b>76</b></div>
                  <div class="hs-line"><span>Science</span><b>79</b></div>
                  <div class="hs-line"><span>Art</span><b>–</b></div>
                </div>
              </div>
            </div>

            <div class="hero-screen" data-screen="teacher">
              <div class="hs-head hs-head-stack">
                <span class="hs-title">Primary Five · A</span>
                <span class="hs-sub">Mathematics · Term 2 test</span>
              </div>
              <div class="hs-rows">
                <div class="hs-mark"><div class="hs-mark-who"><span class="hs-mark-name">Amina Reyes</span><span class="hs-mark-num">KLS0010001</span><span class="hs-save is-saved">✓ Saved</span></div><span class="hs-nomark">–</span><span class="hs-field">82</span></div>
                <div class="hs-mark"><div class="hs-mark-who"><span class="hs-mark-name">Noah Bennett</span><span class="hs-mark-num">KLS0010002</span><span class="hs-save is-saved">✓ Saved</span></div><span class="hs-nomark">–</span><span class="hs-field">74</span></div>
                <div class="hs-mark"><div class="hs-mark-who"><span class="hs-mark-name">Priya Shah</span><span class="hs-mark-num">KLS0010003</span><span class="hs-save">Not entered</span></div><span class="hs-nomark">–</span><span class="hs-field is-blank"></span></div>
                <div class="hs-mark"><div class="hs-mark-who"><span class="hs-mark-name">Lucas Moreau</span><span class="hs-mark-num">KLS0010004</span><span class="hs-save is-saved">✓ Saved · no mark</span></div><span class="hs-nomark is-on">–</span><span class="hs-field is-nomark">–</span></div>
              </div>
            </div>

            <div class="hero-screen" data-screen="admin">
              <div class="hs-chrome"><i></i><i></i><i></i><span>Dashboard</span></div>
              <div class="hs-dash">
                <span class="hs-dash-title">Dashboard</span>
                <div class="hs-kpis">
                  <div class="hs-kpi"><span class="hs-kpi-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0z"/></svg></span><b>412</b><span>Learners</span></div>
                  <div class="hs-kpi"><span class="hs-kpi-icon is-green"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg></span><b>14</b><span>Classes</span></div>
                  <div class="hs-kpi"><span class="hs-kpi-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg></span><b>12 of 14</b><span>Reports released</span></div>
                  <div class="hs-kpi"><span class="hs-kpi-icon is-green"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg></span><b>7</b><span>Absent today</span></div>
                </div>
                <div class="hs-group">
                  <span class="hs-group-title">Needs attention <span>2</span></span>
                  <div class="hs-group-rows">
                    <div class="hs-listrow"><div><span class="hs-listrow-title">Primary Four · B</span><span class="hs-listrow-meta">Mathematics marks not entered</span></div><span class="hs-more">⋯</span></div>
                    <div class="hs-listrow"><div><span class="hs-listrow-title">Primary Two · A</span><span class="hs-listrow-meta">Attendance: Not recorded</span></div><span class="hs-more">⋯</span></div>
                  </div>
                </div>
              </div>
            </div>

            <div class="hero-screen" data-screen="head">
              <div class="hs-head">
                <span class="hs-toshi"><img src="{{ asset('images/klassapp-icon.svg') }}" alt="" width="24" height="24"></span>
                <span class="hs-title">Toshi</span>
              </div>
              <div class="hs-body">
                <div class="hs-bubble is-out">How many learners are absent today?</div>
                <div class="hs-bubble">7 of 412 learners are absent today. Four are in Primary Two · A.</div>
                <div class="hs-card is-tight">
                  <span class="hs-card-title">Attendance · Today</span>
                  <div class="hs-line is-plain"><span>Present</span><b>405</b></div>
                  <div class="hs-line is-plain"><span>Absent</span><b>7</b></div>
                  <div class="hs-line is-plain"><span>Not recorded</span><b>0</b></div>
                  <span class="hs-card-meta">Source: today's register</span>
                </div>
              </div>
            </div>
          </div>
          <p class="hero-screen-label" id="heroScreenLabel">WhatsApp</p>
        </div>
        <ul class="hero-tools" aria-label="Connected tools">
          <li class="hero-tool" style="--d:0s"><span class="hero-tool-well"><x-brand.whatsapp /></span><span class="hero-tool-name">WhatsApp</span></li>
          <li class="hero-tool" style="--d:.7s"><span class="hero-tool-well"><svg viewBox="0 0 24 24" fill="none" stroke="#1E293B" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg></span><span class="hero-tool-name">Email</span></li>
          <li class="hero-tool" style="--d:1.4s"><span class="hero-tool-well"><x-brand.slack /></span><span class="hero-tool-name">Slack</span></li>
          <li class="hero-tool" style="--d:2.1s"><span class="hero-tool-well"><svg viewBox="0 0 24 24" fill="none" stroke="#15803D" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg></span><span class="hero-tool-name">SMS</span></li>
          <li class="hero-tool" style="--d:2.8s"><span class="hero-tool-well"><x-brand.google-drive /></span><span class="hero-tool-name">Drive</span></li>
          <li class="hero-tool" style="--d:3.5s"><span class="hero-tool-well"><svg viewBox="0 0 24 24" fill="none" stroke="#1E6FD9" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg></span><span class="hero-tool-name">Calendar</span></li>
        </ul>
      </div>
      <div class="hero-controls">
        <div class="hero-tabs" id="heroRoleTabs" role="group" aria-label="Preview role">
          <button type="button" class="hero-tab is-on" data-role="parent" data-label="WhatsApp" aria-pressed="true">Parent<span class="hero-tab-bar"><span></span></span></button>
          <button type="button" class="hero-tab" data-role="teacher" data-label="Marks entry" aria-pressed="false">Teacher<span class="hero-tab-bar"><span></span></span></button>
          <button type="button" class="hero-tab" data-role="admin" data-label="Dashboard" aria-pressed="false">Admin<span class="hero-tab-bar"><span></span></span></button>
          <button type="button" class="hero-tab" data-role="head" data-label="Toshi" aria-pressed="false">Head<span class="hero-tab-bar"><span></span></span></button>
        </div>
        <button type="button" class="hero-play" id="heroPlay">Pause preview</button>
        <p class="hero-note">Illustrative of real product capability. Not sourced from a named school.</p>
      </div>
    </div>
  </div>
</section>

<section class="trust-strip" aria-label="Open-source and platform commitments">
  <div class="ledger-dots ledger-dots-edge" aria-hidden="true"></div>
  <div class="ledger-dots ledger-dots-foot" aria-hidden="true"></div>
  <div class="container trust-strip-inner paper-under">
    <span class="trust-strip-item"><span class="trust-strip-tile" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 13l4 4L19 7"/></svg></span>MIT · Open Source</span>
    <span class="trust-strip-item"><span class="trust-strip-tile" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg></span>Self-hosting after security review</span>
    <span class="trust-strip-item"><span class="trust-strip-tile" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M13 10V3L4 14h7v7l9-11h-7z"/></svg></span>MCP-compatible</span>
    <a class="text-link trust-strip-gh" href="https://github.com/KlassApp-Foundation/KlassApp" target="_blank" rel="noopener noreferrer"><svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 .297c-6.63 0-12 5.373-12 12 0 5.303 3.438 9.8 8.205 11.385.6.113.82-.258.82-.577 0-.285-.01-1.04-.015-2.04-3.338.724-4.042-1.61-4.042-1.61C4.422 18.07 3.633 17.7 3.633 17.7c-1.087-.744.084-.729.084-.729 1.205.084 1.838 1.236 1.838 1.236 1.07 1.835 2.809 1.305 3.495.998.108-.776.417-1.305.76-1.605-2.665-.3-5.466-1.332-5.466-5.93 0-1.31.465-2.38 1.235-3.22-.135-.303-.54-1.523.105-3.176 0 0 1.005-.322 3.3 1.23.96-.267 1.98-.399 3-.405 1.02.006 2.04.138 3 .405 2.28-1.552 3.285-1.23 3.285-1.23.645 1.653.24 2.873.12 3.176.765.84 1.23 1.91 1.23 3.22 0 4.61-2.805 5.625-5.475 5.92.42.36.81 1.096.81 2.22 0 1.606-.015 2.896-.015 3.286 0 .315.21.69.825.57C20.565 22.092 24 17.592 24 12.297c0-6.627-5.373-12-12-12"/></svg>KlassApp-Foundation/KlassApp</a>
  </div>
</section>

<section class="connectors" id="connectors">
  <div class="container">
    <div class="connectors-header reveal">
      <h2>Works with what you already use</h2>
      <p>KlassApp doesn't replace your tools. It connects them into a single intelligent layer.</p>
    </div>

    <div class="orchestration-panel reveal">
      <div class="panel-chrome">
        <div class="panel-chrome-left">
          <div class="panel-dots"><span></span><span></span><span></span></div>
          <div class="panel-title">Toshi · Connector Orchestration</div>
        </div>
        <div class="panel-status"><span class="status-dot"></span> 6 active</div>
      </div>
      <div class="panel-body">
        <div class="panel-table-header">
          <span>Connector</span>
          <span>Latest activity</span>
          <span>Today</span>
          <span>Status</span>
        </div>
        <div class="panel-row">
          <div class="panel-connector"><div class="panel-connector-icon whatsapp brand-well"><x-brand.whatsapp /></div> WhatsApp</div>
          <div class="panel-flow"><strong>Fee reminder</strong> sent to 24 parents · P.4 group</div>
          <div class="panel-metric">142 msg</div>
          <span class="panel-badge live">Live</span>
        </div>
        <div class="panel-row">
          <div class="panel-connector"><div class="panel-connector-icon drive brand-well"><x-brand.google-drive /></div> Google Drive</div>
          <div class="panel-flow"><strong>Weekly report</strong> uploaded to /reports/term-2/</div>
          <div class="panel-metric">8 files</div>
          <span class="panel-badge sync">Sync</span>
        </div>
        <div class="panel-row">
          <div class="panel-connector"><div class="panel-connector-icon slack brand-well"><x-brand.slack /></div> Slack</div>
          <div class="panel-flow"><strong>#staff-alerts</strong> · 3 absences flagged for review</div>
          <div class="panel-metric">12 posts</div>
          <span class="panel-badge live">Live</span>
        </div>
        <div class="panel-row">
          <div class="panel-connector"><div class="panel-connector-icon email"><svg viewBox="0 0 24 24" fill="none" stroke="var(--brand-blue)" stroke-width="2"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="M22 7l-10 7L2 7"/></svg></div> Email</div>
          <div class="panel-flow"><strong>Newsletter draft</strong> ready for headteacher approval</div>
          <div class="panel-metric">1 draft</div>
          <span class="panel-badge idle">Queue</span>
        </div>
        <div class="panel-row">
          <div class="panel-connector"><div class="panel-connector-icon sms"><svg viewBox="0 0 24 24" fill="none" stroke="var(--brand-green)" stroke-width="2"><path d="M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z"/></svg></div> SMS</div>
          <div class="panel-flow"><strong>SMS fallback</strong> for 2 parents without WhatsApp</div>
          <div class="panel-metric">2 sent</div>
          <span class="panel-badge live">Live</span>
        </div>
        <div class="panel-row">
          <div class="panel-connector"><div class="panel-connector-icon calendar"><svg viewBox="0 0 24 24" fill="none" stroke="var(--brand-blue)" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg></div> Calendar</div>
          <div class="panel-flow"><strong>Parent-teacher meetings</strong> scheduled next week</div>
          <div class="panel-metric">18 events</div>
          <span class="panel-badge sync">Sync</span>
        </div>
      </div>
    </div>

    <div class="connector-grid-compact reveal reveal-delay-1">
      <div class="connector-chip"><x-brand.whatsapp /> WhatsApp</div>
      <div class="connector-chip"><x-brand.google-drive /> Drive</div>
      <div class="connector-chip"><x-brand.slack /> Slack</div>
      <div class="connector-chip"><svg viewBox="0 0 24 24" fill="none" stroke="var(--brand-blue)" stroke-width="2"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="M22 7l-10 7L2 7"/></svg> Email</div>
      <div class="connector-chip"><svg viewBox="0 0 24 24" fill="none" stroke="var(--brand-green)" stroke-width="2"><path d="M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z"/></svg> SMS</div>
      <div class="connector-chip"><svg viewBox="0 0 24 24" fill="none" stroke="var(--brand-blue)" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg> Calendar</div>
    </div>
  </div>
</section>

<section class="toshi" id="toshi">
  <div class="container">
    <div class="toshi-header reveal">
      <div class="toshi-badge">AI Agent</div>
      <h2>Meet <span class="toshi-name">Toshi</span>. Your school's AI agent.</h2>
      <p>Not a chatbot. An action-taking agent that understands education workflows and orchestrates across every connected tool.</p>
    </div>

    @include('partials.landing-toshi-tower')

    <div class="toshi-hitl reveal" role="note">
      <div class="toshi-hitl-icon" aria-hidden="true">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M9 12l2 2 4-4"/><path d="M12 22c5.523 0 10-4.477 10-10S17.523 2 12 2 2 6.477 2 12s4.477 10 10 10z"/></svg>
      </div>
      <div class="toshi-hitl-body">
        <strong>Human in the loop</strong>
        <p>Before consequential writes, Toshi asks for confirmation. You approve, then it acts. Creation tools stay on an explicit Yes/No gate so a person remains in control.</p>
      </div>
    </div>

    <div class="toshi-grid">
      <div class="toshi-card reveal reveal-delay-1"><div class="toshi-card-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><circle cx="12" cy="8" r="4"/><path d="M6 20v-1a6 6 0 0112 0v1"/></svg></div><h3>Role-Aware</h3><p>Toshi adapts its responses based on who's asking: teacher, parent, admin, or student. Each role gets exactly what they need.</p></div>
      <div class="toshi-card reveal reveal-delay-2"><div class="toshi-card-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 014 10 15.3 15.3 0 01-4 10 15.3 15.3 0 01-4-10 15.3 15.3 0 014-10z"/></svg></div><h3>Multi-Channel</h3><p>Works across WhatsApp, email, Slack, SMS, and the dashboard simultaneously. One agent, every channel your school uses.</p></div>
      <div class="toshi-card violet-accent reveal reveal-delay-3"><div class="toshi-card-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg></div><h3>Action-Taking</h3><p>Doesn't just answer questions: sends messages, generates reports, updates records, and schedules follow-ups automatically.</p></div>
      <div class="toshi-card amber-accent reveal reveal-delay-4"><div class="toshi-card-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M12 2a7 7 0 017 7c0 2.5-1.5 4.5-3 6l-1.5 2.5a1 1 0 01-1.7 0L11 15c-1.5-1.5-3-3.5-3-6a7 7 0 017-7z"/><circle cx="12" cy="9" r="2"/></svg></div><h3>Context-Aware</h3><p>Remembers term dates, student histories, school policies, and communication patterns. Every interaction builds on the last.</p></div>
      <div class="toshi-card reveal reveal-delay-5"><div class="toshi-card-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M12 22v-5"/><path d="M9 8V2"/><path d="M15 8V2"/><path d="M18 8v5a6 6 0 01-12 0V8z"/></svg></div><h3>Extensible</h3><p>Connect new tools through MCP servers or custom connectors. Toshi's capabilities grow with your school's needs.</p></div>
      <div class="toshi-card violet-accent reveal reveal-delay-5"><div class="toshi-card-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg></div><h3>Safe by Design</h3><p>Role-based access, audit trails, and human-in-the-loop approvals. Toshi never acts without clear boundaries and oversight.</p></div>
    </div>
  </div>
</section>

<section class="how-it-works" id="how-it-works">
  <div class="container">
    <div class="how-header reveal">
      <h2>How it works</h2>
      <p>One protocol layer. Toshi orchestrates WhatsApp, Drive, and Slack as a single connected system, so every role sees the same school through the channel they already use.</p>
    </div>

    <div class="how-flow" id="how-flow">
      <div class="ac-tower reveal" id="agentCore">
        <div class="ac-fit" id="agentCoreFit">
          <div class="ac-stage" id="agentCoreStage">
            <div class="ac-art">
              <svg viewBox="0 0 1120 600" role="img" aria-labelledby="ac-tt ac-td">
                <title id="ac-tt">Toshi on top of KlassApp</title>
                <desc id="ac-td">WhatsApp, Email, Slack, SMS, Drive and Calendar feed the KlassApp core. Toshi sits above it and acts for parents, teachers and admins.</desc>
                <defs>
                  <linearGradient id="ac-gIn" x1="0" y1="0" x2="1" y2="0"><stop offset="0" class="ac-stop-green" stop-opacity=".18"/><stop offset=".55" class="ac-stop-green" stop-opacity=".42"/><stop offset="1" class="ac-stop-green" stop-opacity=".72"/></linearGradient>
                  <linearGradient id="ac-bIn" x1="0" y1="0" x2="1" y2="0"><stop offset="0" class="ac-stop-blue" stop-opacity=".16"/><stop offset=".55" class="ac-stop-blue" stop-opacity=".38"/><stop offset="1" class="ac-stop-blue" stop-opacity=".66"/></linearGradient>
                  <linearGradient id="ac-vIn" x1="0" y1="0" x2="1" y2="0"><stop offset="0" class="ac-stop-violet" stop-opacity=".16"/><stop offset=".55" class="ac-stop-violet" stop-opacity=".38"/><stop offset="1" class="ac-stop-violet" stop-opacity=".66"/></linearGradient>
                  <linearGradient id="ac-aIn" x1="0" y1="0" x2="1" y2="0"><stop offset="0" class="ac-stop-amber" stop-opacity=".16"/><stop offset=".55" class="ac-stop-amber" stop-opacity=".38"/><stop offset="1" class="ac-stop-amber" stop-opacity=".66"/></linearGradient>
                  <linearGradient id="ac-gOut" x1="0" y1="0" x2="1" y2="0"><stop offset="0" class="ac-stop-green" stop-opacity=".70"/><stop offset=".5" class="ac-stop-green" stop-opacity=".42"/><stop offset="1" class="ac-stop-green" stop-opacity=".36"/></linearGradient>
                  <linearGradient id="ac-bOut" x1="0" y1="0" x2="1" y2="0"><stop offset="0" class="ac-stop-blue" stop-opacity=".66"/><stop offset=".5" class="ac-stop-blue" stop-opacity=".40"/><stop offset="1" class="ac-stop-blue" stop-opacity=".34"/></linearGradient>
                  <linearGradient id="ac-aOut" x1="0" y1="0" x2="1" y2="0"><stop offset="0" class="ac-stop-amber" stop-opacity=".66"/><stop offset=".5" class="ac-stop-amber" stop-opacity=".38"/><stop offset="1" class="ac-stop-amber" stop-opacity=".32"/></linearGradient>
                  <linearGradient id="ac-coreTop" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#1E293B"/><stop offset="1" stop-color="#0F172A"/></linearGradient>
                  <linearGradient id="ac-coreL" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#1E293B"/><stop offset="1" stop-color="#0F172A"/></linearGradient>
                  <linearGradient id="ac-tTop" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#2DD46A"/><stop offset=".42" stop-color="#22C55E"/><stop offset="1" stop-color="#16A34A"/></linearGradient>
                  <linearGradient id="ac-tL" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#22C55E"/><stop offset="1" stop-color="#16A34A"/></linearGradient>
                  <radialGradient id="ac-bloomG"><stop offset="0" stop-color="#22C55E" stop-opacity=".28"/><stop offset=".32" stop-color="#22C55E" stop-opacity=".12"/><stop offset=".55" stop-color="#8B5CF6" stop-opacity=".06"/><stop offset=".72" stop-color="#8B5CF6" stop-opacity="0"/></radialGradient>
                  <radialGradient id="ac-pool"><stop offset="0" stop-color="#22C55E" stop-opacity=".55"/><stop offset="1" stop-color="#22C55E" stop-opacity="0"/></radialGradient>
                  <linearGradient id="ac-beam" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#22C55E" stop-opacity=".7"/><stop offset="1" stop-color="#22C55E" stop-opacity="0"/></linearGradient>
                  <radialGradient id="ac-groundG"><stop offset="0" stop-color="#0F172A" stop-opacity=".10"/><stop offset="1" stop-color="#0F172A" stop-opacity="0"/></radialGradient>
                </defs>
                <ellipse cx="560" cy="548" rx="210" ry="26" fill="url(#ac-groundG)"/>
                <path d="M410 390 L560 465 L560 535 L410 460 Z" fill="url(#ac-coreL)"/>
                <path d="M560 465 L710 390 L710 460 L560 535 Z" fill="#0F172A"/>
                <path d="M410 390 L560 315 L710 390 L560 465 Z" fill="url(#ac-coreTop)"/>
                <path d="M410 390 L560 315 L710 390 L560 465 Z" fill="none" stroke="#22C55E" stroke-opacity=".45" stroke-width="1"/>
                <path d="M560 465 L560 535" stroke="#22C55E" stroke-opacity=".3" stroke-width="1"/>
                <ellipse class="ac-bloom ac-land" cx="560" cy="390" rx="92" ry="46" fill="url(#ac-pool)"/>
                <rect x="554" y="330" width="12" height="60" fill="url(#ac-beam)" opacity=".6"/>
                <circle class="ac-bloom" cx="560" cy="262" r="150" fill="url(#ac-bloomG)"/>
                <g class="ac-bounce">
                  <path d="M460 250 L560 300 L560 356 L460 306 Z" fill="url(#ac-tL)"/>
                  <path d="M560 300 L660 250 L660 306 L560 356 Z" fill="#16A34A"/>
                  <path d="M460 250 L560 200 L660 250 L560 300 Z" fill="url(#ac-tTop)"/>
                  <path d="M460 250 L560 200 L660 250" fill="none" stroke="#fff" stroke-opacity=".35" stroke-width="1"/>
                  <ellipse cx="560" cy="248" rx="30" ry="15" fill="#0F172A" opacity=".18"/>
                  <g transform="matrix(1 .5 0 1 460 250)"><rect x="10" y="9" width="80" height="38" rx="4" fill="#fff" fill-opacity=".94"/><rect x="10" y="9" width="80" height="38" rx="4" fill="none" stroke="#0F172A" stroke-opacity=".12"/><image class="ac-scr" id="ac-scrL" href="{{ asset('images/brand/models/anthropic-mark.svg') }}" x="37" y="15" width="26" height="26"/></g>
                  <g transform="matrix(1 -.5 0 1 560 300)"><rect x="10" y="9" width="80" height="38" rx="4" fill="#fff" fill-opacity=".94"/><rect x="10" y="9" width="80" height="38" rx="4" fill="none" stroke="#0F172A" stroke-opacity=".12"/><image class="ac-scr" id="ac-scrR" href="{{ asset('images/brand/models/openai-mark.svg') }}" x="37" y="15" width="26" height="26"/></g>
                </g>
                <ellipse id="ac-shock" cx="560" cy="390" rx="92" ry="46" fill="none" stroke="#22C55E" stroke-width="2" opacity="0"/>
                <g id="ac-sig" aria-hidden="true"></g>
              </svg>
              <div class="ac-bounce ac-kb" aria-hidden="true">
                <div class="ac-coin"><div class="ac-spin"><img class="f" src="{{ asset('images/klassapp-icon.svg') }}" alt="KlassApp"><img class="b" src="{{ asset('images/klassapp-icon.svg') }}" alt=""></div></div>
                <div class="ac-kshadow"></div>
              </div>
            </div>
            <div class="ac-nodes">
              <div class="ac-ch ac-node ac-n-green" data-n="WhatsApp" style="left:60px;top:70px"><span class="ac-ico ac-brand-well"><x-brand.whatsapp /></span><span>WhatsApp</span></div>
              <div class="ac-ch ac-node" data-n="Email" style="left:30px;top:232px"><span class="ac-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="M22 7l-10 7L2 7"/></svg></span><span>Email</span></div>
              <div class="ac-ch ac-node ac-n-violet" data-n="Slack" style="left:110px;top:382px"><span class="ac-ico ac-brand-well"><x-brand.slack /></span><span>Slack</span></div>
              <div class="ac-ch ac-node ac-n-green" data-n="SMS" style="left:236px;top:510px"><span class="ac-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z"/></svg></span><span>SMS</span></div>
              <div class="ac-ch ac-node ac-n-amber" data-n="Drive" style="left:770px;top:64px"><span class="ac-ico ac-brand-well"><x-brand.google-drive /></span><span>Drive</span></div>
              <div class="ac-ch ac-node" data-n="Calendar" style="left:880px;top:474px"><span class="ac-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg></span><span>Calendar</span></div>
              <div class="ac-role ac-node ac-n-green" data-n="Parent" style="left:262px;top:124px"><span class="ac-role-dot"></span>Parent</div>
              <div class="ac-role ac-node" data-n="Teacher" style="left:872px;top:262px"><span class="ac-role-dot"></span>Teacher</div>
              <div class="ac-role ac-node ac-n-amber" data-n="Admin" style="left:716px;top:540px"><span class="ac-role-dot"></span>Admin</div>
            </div>
          </div>
        </div>
        <div class="ac-models" id="agentCoreModels" aria-label="Models Toshi runs on"><b>Runs on</b>
          <span><img src="{{ asset('images/brand/models/anthropic-mark.svg') }}" alt="" width="16" height="16">Anthropic</span><span><img src="{{ asset('images/brand/models/openai-mark.svg') }}" alt="" width="16" height="16">OpenAI</span><span><img src="{{ asset('images/brand/models/google-gemini-mark.svg') }}" alt="" width="16" height="16">Gemini</span><span><img src="{{ asset('images/brand/models/xai-grok-mark.svg') }}" alt="" width="16" height="16">Grok</span><span><img src="{{ asset('images/brand/models/moonshot-kimi-mark.svg') }}" alt="" width="16" height="16">Kimi</span><span><img src="{{ asset('images/brand/models/zhipu-zai-mark.svg') }}" alt="" width="16" height="16">GLM</span></div>
      </div>

      <div class="how-columns">
        <!-- 01 Parent -->
        <div class="how-column reveal reveal-delay-1">
          <div class="how-preview" aria-hidden="true">
            <div class="ui-chrome">
              <span class="ui-dot"></span><span class="ui-dot"></span><span class="ui-dot"></span>
              <span class="ui-chrome-title">WhatsApp · Parent</span>
            </div>
            <div class="wa-body">
              <div class="wa-header">
                <div class="wa-avatar"><img src="{{ asset('images/klassapp-icon.svg') }}" alt="" width="14" height="14"></div>
                <div>
                  <div class="wa-name">KlassApp · Toshi</div>
                  <div class="wa-status">online</div>
                </div>
              </div>
              <div class="wa-bubble in">
                <strong>Fee reminder</strong>: Nakato has a balance of UGX 85,000 for Term 2.
                <span class="link">Pay securely →</span>
                <span class="wa-time">7:02 AM</span>
              </div>
              <div class="wa-bubble out">
                Received, thank you. Paying tonight.
                <span class="wa-time">7:14 AM ✓✓</span>
              </div>
              <div class="wa-bubble in">
                Nakato was marked absent today (P.4). Reply with a reason and I’ll notify the teacher.
                <span class="wa-chip">Absentee alert</span>
                <span class="wa-time">8:21 AM</span>
              </div>
            </div>
          </div>

          <div class="how-column-body">
            <div class="how-column-num">01</div>
            <div class="how-column-label">
              <span class="role-icon parent">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#16A34A" stroke-width="2"><circle cx="12" cy="8" r="4"/><path d="M6 20v-1a6 6 0 0112 0v1"/></svg>
              </span>
              Parent on WhatsApp
            </div>
            <div class="how-steps">
              <div class="how-step" data-delay="0">
                <span class="how-step-dot"></span>
                <div class="how-step-title"><span class="how-step-num">01</span> Fee reminder</div>
                <p>Through the WhatsApp connector, Toshi sends a gentle fee balance reminder in the parent's preferred language, with a payment link.</p>
              </div>
              <div class="how-step" data-delay="400">
                <span class="how-step-dot"></span>
                <div class="how-step-title"><span class="how-step-num">02</span> Absentee alert</div>
                <p>When a child is marked absent, Toshi messages the parent on WhatsApp and relays any reply back to the teacher dashboard, keeping both sides on the same protocol path.</p>
              </div>
              <div class="how-step orchestrate" data-delay="800">
                <span class="how-step-dot"></span>
                <div class="how-step-title"><span class="how-step-num">03</span> Protocol path</div>
                <p>One connected flow: WhatsApp → SMS fallback → Dashboard notification → Teacher update.</p>
              </div>
            </div>
          </div>
        </div>

        <!-- 02 Teacher -->
        <div class="how-column reveal reveal-delay-2">
          <div class="how-preview" aria-hidden="true">
            <div class="ui-chrome">
              <span class="ui-dot"></span><span class="ui-dot"></span><span class="ui-dot"></span>
              <span class="ui-chrome-title">KlassApp · P.4 Attendance</span>
            </div>
            <div class="teach-shell">
              <div class="teach-side">
                <img class="teach-side-mark" src="{{ asset('images/klassapp-icon.svg') }}" alt="" width="16" height="16">
                <div class="teach-nav-dot active"></div>
                <div class="teach-nav-dot"></div>
                <div class="teach-nav-dot"></div>
              </div>
              <div class="teach-main">
                <div class="teach-kpis">
                  <div class="kpi-chip">
                    <div class="label">Present</div>
                    <div class="val green">38</div>
                  </div>
                  <div class="kpi-chip">
                    <div class="label">Absent</div>
                    <div class="val amber">3</div>
                  </div>
                  <div class="kpi-chip">
                    <div class="label">Late</div>
                    <div class="val blue">1</div>
                  </div>
                </div>
                <div class="teach-table">
                  <div class="teach-table-head">
                    <span>Student</span><span>Status</span><span></span>
                  </div>
                  <div class="teach-row">
                    <span class="name">Nakato A.</span>
                    <span class="status">Absent</span>
                    <span class="action">Review</span>
                  </div>
                  <div class="teach-row">
                    <span class="name">Okello J.</span>
                    <span class="status">Absent</span>
                    <span class="action">Review</span>
                  </div>
                  <div class="teach-row">
                    <span class="name">Auma S.</span>
                    <span class="status">Absent</span>
                    <span class="action">Draft</span>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <div class="how-column-body">
            <div class="how-column-num">02</div>
            <div class="how-column-label">
              <span class="role-icon teacher">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#1E6FD9" stroke-width="2"><path d="M2 3h6a4 4 0 014 4v14a3 3 0 00-3-3H2z"/><path d="M22 3h-6a4 4 0 00-4 4v14a3 3 0 013-3h7z"/></svg>
              </span>
              Teacher
            </div>
            <div class="how-steps">
              <div class="how-step" data-delay="200">
                <span class="how-step-dot"></span>
                <div class="how-step-title"><span class="how-step-num">01</span> Attendance summary</div>
                <p>From the dashboard, Toshi compiles daily attendance, identifies patterns, and drafts absence follow-ups for teacher review before the protocol sends them.</p>
              </div>
              <div class="how-step" data-delay="600">
                <span class="how-step-dot"></span>
                <div class="how-step-title"><span class="how-step-num">02</span> Report generation</div>
                <p>End-of-term reports are auto-generated from grade data, reviewed by the teacher, stored in Drive, then delivered to parents on email and WhatsApp.</p>
              </div>
              <div class="how-step orchestrate" data-delay="1000">
                <span class="how-step-dot"></span>
                <div class="how-step-title"><span class="how-step-num">03</span> Protocol path</div>
                <p>One connected flow: Dashboard input → Google Drive storage → Parent delivery → Archive.</p>
              </div>
            </div>
          </div>
        </div>

        <!-- 03 Admin -->
        <div class="how-column reveal reveal-delay-3">
          <div class="how-preview" aria-hidden="true">
            <div class="ui-chrome">
              <span class="ui-dot"></span><span class="ui-dot"></span><span class="ui-dot"></span>
              <span class="ui-chrome-title">Admin · Weekly digest</span>
            </div>
            <div class="admin-stage">
              <div class="admin-stack">
                <div class="admin-float">
                  <div class="float-kicker">Toshi · Ready</div>
                  <div class="float-title">Term planning pack</div>
                  <div class="float-meta">Enrolment + staffing draft · PDF → Drive · Slack ping</div>
                </div>
                <div class="admin-panel">
                  <div class="panel-title">School summary · Week 12</div>
                  <div class="admin-kpis">
                    <div class="kpi-chip">
                      <div class="label">Attend.</div>
                      <div class="val green">94%</div>
                    </div>
                    <div class="kpi-chip">
                      <div class="label">Fees</div>
                      <div class="val amber">72%</div>
                    </div>
                    <div class="kpi-chip">
                      <div class="label">Msgs</div>
                      <div class="val blue">1.2k</div>
                    </div>
                  </div>
                  <div class="admin-bar-row">
                    <div class="admin-bar-label"><span>Attendance</span><span>94%</span></div>
                    <div class="admin-bar-track"><div class="admin-bar-fill blue"></div></div>
                    <div class="admin-bar-label"><span>Fee collection</span><span>72%</span></div>
                    <div class="admin-bar-track"><div class="admin-bar-fill green"></div></div>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <div class="how-column-body">
            <div class="how-column-num">03</div>
            <div class="how-column-label">
              <span class="role-icon admin">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#1E6FD9" stroke-width="2"><rect x="3" y="3" width="7" height="9"/><rect x="14" y="3" width="7" height="5"/><rect x="14" y="12" width="7" height="9"/><rect x="3" y="16" width="7" height="5"/></svg>
              </span>
              Admin on Dashboard
            </div>
            <div class="how-steps">
              <div class="how-step" data-delay="300">
                <span class="how-step-dot"></span>
                <div class="how-step-title"><span class="how-step-num">01</span> Weekly digest</div>
                <p>Toshi generates a weekly school summary (attendance, fees, communication metrics), emails leadership, and files the same packet to Drive in one orchestration.</p>
              </div>
              <div class="how-step" data-delay="700">
                <span class="how-step-dot"></span>
                <div class="how-step-title"><span class="how-step-num">02</span> Term planning</div>
                <p>Before each term, Toshi prepares enrolment projections, staffing suggestions, and fee structure recommendations from historical data, ready to share across Slack and the dashboard.</p>
              </div>
              <div class="how-step orchestrate" data-delay="1100">
                <span class="how-step-dot"></span>
                <div class="how-step-title"><span class="how-step-num">03</span> Protocol path</div>
                <p>One connected flow: Multi-source data → Analysis → Slack alert → PDF report → Calendar event.</p>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="container">
    <div class="shots reveal">
      <div class="shots-head">
        <h3>Real screenshots from the app</h3>
        <p>Captured from a local KlassApp instance: the actual dashboard, a records module, and the Toshi assistant.</p>
      </div>
      <div class="shots-grid">
        <x-landing.app-shot
          :src="asset('images/landing/app-dashboard.webp')"
          alt="KlassApp school-admin dashboard for a demo school: term and enrolment summary, a WhatsApp feature card, the Finish school setup checklist, and the Toshi panel listing each setup step"
          title="KlassApp · Dashboard"
          url="klassapp.xyz/admin/dashboard" />
        <x-landing.app-shot
          :src="asset('images/landing/app-books.webp')"
          alt="KlassApp library books page: a searchable table of school textbooks with title, author, category, code and quantity"
          title="KlassApp · Library records"
          url="klassapp.xyz/admin/library/books" />
        <x-landing.app-shot
          :src="asset('images/landing/app-fees.webp')"
          alt="KlassApp fee payments page: amounts collected and outstanding, students in arrears and collection rate, above a table of payments by student, class, amount, method and status"
          title="KlassApp · Fees &amp; payments"
          url="klassapp.xyz/admin/fees/payments" />
      </div>
    </div>
  </div>
</section>


<section class="trust" id="trust">
  <div class="container">
    <div class="trust-header">
      <div class="reveal">
        <div class="trust-kicker">Protocol Cores</div>
        <h2>Built the way real infrastructure should be</h2>
        <p class="lead">Five commitments that shape how KlassApp is built: four live platform primitives, and one honest forward direction.</p>
      </div>
    </div>

    <div class="pillars pillars-5">
      <article class="pillar reveal">
        <div class="pillar-top">
          <div class="pillar-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0110 0v4"/></svg>
          </div>
          <div>
            <div class="pillar-label">Secure</div>
            <h3>Protected by design</h3>
          </div>
        </div>
        <p class="pillar-blurb">Your school's data is protected by design, not by promise. Access controls are built into the platform itself, not added as an afterthought.</p>
      </article>

      <article class="pillar reveal reveal-delay-1">
        <div class="pillar-top">
          <div class="pillar-icon blue" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M3 12h4l3-9 4 18 3-9h4"/></svg>
          </div>
          <div>
            <div class="pillar-label">Scalable</div>
            <h3>Grows with your school</h3>
          </div>
        </div>
        <p class="pillar-blurb">KlassApp runs on modern cloud infrastructure that grows with your school, from a single classroom to an entire district, without anyone having to manage a server.</p>
      </article>

      <article class="pillar reveal reveal-delay-2">
        <div class="pillar-top">
          <div class="pillar-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
          </div>
          <div>
            <div class="pillar-label">Private</div>
            <h3>Scoped by default</h3>
          </div>
        </div>
        <p class="pillar-blurb">Parents see only their own children. Teachers see only the students in their own classes. These are not settings you have to configure. They are the platform primitives.</p>
      </article>

      <article class="pillar reveal reveal-delay-3">
        <div class="pillar-top">
          <div class="pillar-icon blue" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><circle cx="12" cy="12" r="3"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
          </div>
          <div>
            <div class="pillar-label">Interoperable</div>
            <h3>Tools you already use</h3>
          </div>
        </div>
        <p class="pillar-blurb">KlassApp connects to the tools your community already uses: WhatsApp, Drive, Slack. No need to learn new tools.</p>
      </article>

      <article class="pillar pillar-future reveal reveal-delay-4">
        <div class="pillar-top">
          <div class="pillar-icon amber" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M12 22v-5"/><path d="M9 8V2"/><path d="M15 8V2"/><path d="M18 8v5a6 6 0 01-12 0V8z"/></svg>
          </div>
          <div>
            <div class="pillar-label">Provable <span class="pillar-badge" title="Forward direction, not a shipped feature today">Coming</span></div>
            <h3>Cryptographically verifiable records</h3>
          </div>
        </div>
        <p class="pillar-blurb">Student records are recorded progressively, term by term, year by year. We're building toward records that are cryptographically provable, so a transcript can be verified as authentic without anyone having to take our word for it.</p>
        <p class="pillar-note">Stated direction. Not a live feature yet.</p>
      </article>
    </div>
  </div>
</section>

<section class="compare" id="compare">
  <div class="container">
    <div class="compare-header reveal">
      <h2>What we actually address</h2>
      <p class="lead">Illustrative of real product capability. Not sourced from a named school.</p>
    </div>
    <div class="compare-band reveal" role="list">
      <div class="compare-band-head" aria-hidden="true">
        <span class="compare-label">Before</span>
        <span class="compare-label compare-label-after">KlassApp way</span>
      </div>
      <div class="compare-band-row" role="listitem">
        <div class="compare-band-cell">
          <span class="compare-label compare-label-mobile">Before</span>
          <p>Fee reminders mean phone calls and follow-up visits</p>
        </div>
        <div class="compare-band-cell">
          <span class="compare-label compare-label-mobile">KlassApp way</span>
          <p>Automated reminders on WhatsApp, email, or Telegram, whichever channel your parents already use</p>
        </div>
      </div>
      <div class="compare-band-row" role="listitem">
        <div class="compare-band-cell">
          <span class="compare-label compare-label-mobile">Before</span>
          <p>Report cards are printed and sent home, sometimes lost along the way</p>
        </div>
        <div class="compare-band-cell">
          <span class="compare-label compare-label-mobile">KlassApp way</span>
          <p>Parents get results the moment marks are finalized, on their connected channels</p>
        </div>
      </div>
      <div class="compare-band-row" role="listitem">
        <div class="compare-band-cell">
          <span class="compare-label compare-label-mobile">Before</span>
          <p>Setting up a new term means days of spreadsheet work</p>
        </div>
        <div class="compare-band-cell">
          <span class="compare-label compare-label-mobile">KlassApp way</span>
          <p>A guided setup configures classes and streams in minutes, through any connected channel</p>
        </div>
      </div>
      <div class="compare-band-row" role="listitem">
        <div class="compare-band-cell">
          <span class="compare-label compare-label-mobile">Before</span>
          <p>Every setup step means filling out forms, one field at a time</p>
        </div>
        <div class="compare-band-cell">
          <span class="compare-label compare-label-mobile">KlassApp way</span>
          <p>Just tell Toshi what you need, in plain language, and it does the rest</p>
        </div>
      </div>
    </div>
  </div>
</section>


<section class="faq" id="faq">
  <div class="container">
    <div class="faq-header reveal">
      <h2>FAQ</h2>
    </div>
    <div class="faq-list">
      <details class="faq-item reveal">
        <summary>Do parents need to download an app?<svg class="faq-chev" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg></summary>
        <p>No. Everything works through WhatsApp, a tool most families already use every day.</p>
      </details>
      <details class="faq-item reveal reveal-delay-1">
        <summary>What if our school doesn't have separate class streams?<svg class="faq-chev" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg></summary>
        <p>KlassApp works the same way whether your school has one class per grade or several streams. Streams are entirely optional.</p>
      </details>
      <details class="faq-item reveal reveal-delay-2">
        <summary>Is our students' data safe?<svg class="faq-chev" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg></summary>
        <p>Yes. Access is limited by design. Parents see only their own children, teachers see only their own students.</p>
      </details>
      <details class="faq-item reveal reveal-delay-3">
        <summary>Can we try it before committing?<svg class="faq-chev" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg></summary>
        <p>Yes. KlassApp has a free tier so you can set up your school and see how it works before choosing a paid plan.</p>
      </details>
    </div>
  </div>
</section>

<section class="protocol" id="protocol">
  <div class="container">
    <div class="protocol-layout">
      <div class="protocol-left">
        <div class="protocol-header reveal">
          <h2>Not just software. A protocol.</h2>
          <p>KlassApp is open infrastructure: designed to be extended, self-hosted when we open source, and shaped by the education community.</p>
        </div>
      </div>
      <div class="protocol-grid">
        <div class="protocol-card protocol-blue reveal reveal-delay-1"><div class="protocol-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0110 0v4"/></svg></div><div class="protocol-card-body"><h3>Open Source</h3><p>MIT licensed. Source and self-hosting will open publicly after an independent security review. No vendor lock-in.</p></div></div>
        <div class="protocol-card protocol-violet reveal reveal-delay-2"><div class="protocol-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M12 22v-5"/><path d="M9 8V2"/><path d="M15 8V2"/><path d="M18 8v5a6 6 0 01-12 0V8z"/></svg></div><div class="protocol-card-body"><h3>MCP Compatible</h3><p>Model Context Protocol support means any MCP-compatible AI can connect. Bring your own models.</p></div></div>
        <div class="protocol-card protocol-amber reveal reveal-delay-3"><div class="protocol-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87"/><path d="M16 3.13a4 4 0 010 7.75"/></svg></div><div class="protocol-card-body"><h3>Community-Driven</h3><p>Built by educators and engineers. Contributions welcome: connectors, translations, features.</p></div></div>
      </div>
    </div>
  </div>
</section>


@php
  $isSalesLead = request('source') === 'sales';
  $demoSourcePage = $isSalesLead ? 'sales' : 'landing-v2#demo';
@endphp
<section class="demo-section" id="demo">
  <div class="container">
    <div class="demo-layout">
      <div class="demo-header reveal">
        <h2>{{ $isSalesLead ? 'Talk to sales' : 'Book a demo' }}</h2>
        <p>{{ $isSalesLead
          ? 'Tell us about your school and we will follow up with pricing and next steps. Our team replies within one working day.'
          : 'See KlassApp in action with a short walkthrough for your school. Our team replies within one working day.' }}</p>
        <ul class="demo-checks">
          <li>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M8.5 12.5l2.5 2.5 4.5-6"/></svg>
            <span>A walkthrough of the dashboard, WhatsApp flows and Toshi</span>
          </li>
          <li>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M8.5 12.5l2.5 2.5 4.5-6"/></svg>
            <span>Setup guidance for classes, staff and parent invites</span>
          </li>
          <li>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M8.5 12.5l2.5 2.5 4.5-6"/></svg>
            <span>Straight answers on data access, hosting and pricing</span>
          </li>
        </ul>
      </div>

      <div class="demo-panel">
        @if(session('demo_request_success'))
        <div class="demo-success" data-testid="demo-success">
          <h3>Thank you, we have your request.</h3>
          <p>Our team will reach out shortly to arrange a walkthrough for your school.</p>
          @if(config('services.demo.booking_url'))
          <p>
            <a href="{{ config('services.demo.booking_url') }}" target="_blank" rel="noopener noreferrer" class="btn btn-primary" data-testid="demo-booking-button">Pick a time for a call</a>
          </p>
          @else
          <p>We will email you with next steps.</p>
          @endif
        </div>
        @else
        <form class="demo-form" method="POST" action="{{ url('/demo-request') }}" data-testid="demo-form">
          @csrf
          <input type="hidden" name="source_page" value="{{ $demoSourcePage }}">
          <div class="demo-hp" aria-hidden="true">
            <label for="demo-website">Website</label>
            <input type="text" id="demo-website" name="website" tabindex="-1" autocomplete="off" data-lpignore="true" data-1p-ignore="true" data-form-type="other">
          </div>
          <div class="demo-grid">
            <div class="demo-field">
              <label for="demo-school">School name</label>
              <input id="demo-school" type="text" name="school_name" value="{{ old('school_name') }}" required>
              @error('school_name')<p class="demo-err">{{ $message }}</p>@enderror
            </div>
            <div class="demo-field">
              <label for="demo-name">Your name</label>
              <input id="demo-name" type="text" name="contact_name" value="{{ old('contact_name') }}" required>
              @error('contact_name')<p class="demo-err">{{ $message }}</p>@enderror
            </div>
            <div class="demo-field">
              <label for="demo-email">Email</label>
              <input id="demo-email" type="email" name="email" value="{{ old('email') }}" required>
              @error('email')<p class="demo-err">{{ $message }}</p>@enderror
            </div>
            <div class="demo-field">
              <label for="demo-phone">Phone</label>
              <input id="demo-phone" type="tel" name="phone" value="{{ old('phone') }}" required>
              @error('phone')<p class="demo-err">{{ $message }}</p>@enderror
            </div>
            <div class="demo-field demo-field-full">
              <label for="demo-district">District <span class="demo-optional">(optional)</span></label>
              <input id="demo-district" type="text" name="district" value="{{ old('district') }}">
            </div>
            <div class="demo-field demo-field-full">
              <label for="demo-message">Anything we should know? <span class="demo-optional">(optional)</span></label>
              <textarea id="demo-message" name="message" rows="3">{{ old('message') }}</textarea>
            </div>
          </div>
          <div class="demo-actions">
            <button type="submit" class="btn btn-primary" data-testid="demo-submit">Request a demo</button>
            <span class="demo-note">We only use this to arrange your demo.</span>
          </div>
        </form>
        @endif
      </div>
    </div>
  </div>
</section>


{{-- Production footer block from resources/views/landing.blade.php (footer only; no Stay-in-the-loop newsletter). --}}
<footer class="site-footer">
  <div class="site-footer-wordmark" aria-hidden="true">KlassApp</div>
  <div class="container site-footer-inner">
    <div class="site-footer-row">
      <div class="site-footer-brand">
        <a href="{{ url('/') }}" aria-label="KlassApp home">
          <img src="{{ asset('images/klassapp-logo-primary.svg') }}" alt="KlassApp" class="site-footer-logo" width="56" height="56" />
        </a>
        <p class="site-footer-tagline">An open education protocol for humans and agents.</p>
      </div>
      <nav class="site-footer-links" aria-label="Footer">
        <a href="{{ url('/terms') }}">Terms</a>
        <a href="{{ url('/privacy') }}">Privacy</a>
        <a href="/docs/community/">Docs</a>
        <a href="{{ url('/') }}#demo">Contact</a>
      </nav>
      <div class="site-footer-socials">
        <a href="https://x.com/Klass_App" class="site-footer-social" aria-label="KlassApp on X" rel="noopener noreferrer" target="_blank">𝕏</a>
        <a href="https://github.com/KlassApp-Foundation" class="site-footer-social" aria-label="KlassApp on GitHub" rel="noopener noreferrer" target="_blank">GH</a>
        <a href="{{ url('/') }}#demo" class="site-footer-social" aria-label="Contact KlassApp">✉</a>
      </div>
    </div>
    <div class="site-footer-copy">&copy; {{ date('Y') }} KlassApp. All rights reserved.</div>
  </div>
</footer>

</body>
</html>
