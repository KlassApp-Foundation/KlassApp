<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>KlassApp: An open education protocol for humans and agents.</title>
    <meta name="description" content="KlassApp is an education protocol that runs in the tools educationists already use. Admins work in the dashboard (Slack is in testing), teachers enter marks from spreadsheets, and parents get school updates on WhatsApp through Toshi, the school's AI assistant.">
    <meta property="og:title" content="KlassApp: An open education protocol for humans and agents.">
    <meta property="og:description" content="KlassApp is an education protocol that runs in the tools educationists already use. Admins work in the dashboard (Slack is in testing), teachers enter marks from spreadsheets, and parents get school updates on WhatsApp through Toshi, the school's AI assistant.">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="KlassApp: An open education protocol for humans and agents.">
    <meta name="twitter:description" content="KlassApp is an education protocol that runs in the tools educationists already use. Admins work in the dashboard (Slack is in testing), teachers enter marks from spreadsheets, and parents get school updates on WhatsApp through Toshi, the school's AI assistant.">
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
      <p class="hero-sub">Admins manage school operations in the dashboard (Slack is in testing), teachers enter marks from spreadsheets, and parents receive their children's school updates on WhatsApp, all by chatting in natural language with Toshi, your school's AI assistant.</p>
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
                <div class="hs-head-text"><span class="hs-title">Riverside School</span><span class="hs-sub">School updates</span></div>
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
        @include('partials.landing-tools', ['class' => 'hero-tools'])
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
  {{-- landing-d1 S2: copy and the tool row on the left; the orchestration ledger on the right. --}}
  <div class="ledger-dots ledger-dots-edge" aria-hidden="true"></div>
  <div class="ledger-dots ledger-dots-foot" aria-hidden="true"></div>
  <div class="container connectors-inner">
    <div class="connectors-copy paper-under">
      <h2>Works with what you already use</h2>
      <p>KlassApp doesn't replace your tools. It connects them into a single intelligent layer.</p>
      @include('partials.landing-tools', ['class' => 'connectors-tools'])
    </div>
    {{-- Each row says what the connector does in the product today (owner, 2026-12-04: no claim the product cannot back). --}}
    <div class="connectors-ledger paper-under">
      <div class="connectors-ledger-head">
        <span class="connectors-ledger-title">Connector status</span>
        <span class="ka-badge is-ok">3 live</span>
      </div>
      <div class="ka-table-wrap">
        <table class="ka-table connectors-table">
          <thead><tr><th scope="col">Connector</th><th scope="col">What it does today</th><th scope="col">Status</th></tr></thead>
          <tbody>
            @foreach ([
              ['whatsapp', 'WhatsApp', 'Fee reminders to linked parents; fees, attendance and report cards on request', 'Live', 'is-ok'],
              ['email', 'Email', 'Invitations, setup links and sign-in codes', 'Live', 'is-ok'],
              ['calendar', 'Calendar', 'The school calendar of events and holidays, inside KlassApp', 'Live', 'is-ok'],
              ['slack', 'Slack', 'Toshi reads and posts as a connected admin', 'In testing', 'is-quiet'],
              ['drive', 'Google Drive', 'Storing reports and records in Drive', 'Planned', 'is-quiet'],
              ['sms', 'SMS', 'A fallback for parents without WhatsApp', 'Planned', 'is-quiet'],
            ] as [$tool, $name, $activity, $status, $tone])
              <tr>
                <td class="ct-name" data-label="Connector"><span class="ct-mark">@include('partials.landing-tool-icon', ['tool' => $tool])</span>{{ $name }}</td>
                <td class="ct-activity" data-label="What it does today">{{ $activity }}</td>
                <td class="ct-status" data-label="Status"><span class="ka-badge {{ $tone }}">{{ $status }}</span></td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </div>
  </div>
</section>

<section class="toshi" id="toshi">
  <div class="ledger-dots ledger-dots-fine toshi-dots-fine" aria-hidden="true"></div>
  <div class="ledger-dots ledger-dots-mid toshi-dots-mid" aria-hidden="true"></div>
  <div class="container toshi-inner">
    <div class="toshi-head paper-under">
      <span class="toshi-kicker">AI Agent</span>
      <h2>Meet Toshi. Your school's AI agent.</h2>
      <p>Not a chatbot. An action-taking agent that understands education workflows and works on your school's own records, with a Yes from you before it writes.</p>
    </div>

    {{-- Chat demo: steps through ask, Yes, done every 2.2s; reduced motion shows the done state. --}}
    <div class="toshi-chat paper-under" id="toshiChat" data-step="3" role="img" aria-label="Example: Toshi asks for a Yes before recording a fee payment">
      <div class="tc-who" aria-hidden="true"><span class="tc-av is-lg"><img src="{{ asset('images/klassapp-icon.svg') }}" alt="" width="20" height="20"></span>Toshi</div>
      <div class="tc-thread" aria-hidden="true">
        <div class="tc-msg is-me">Record a cash payment of 120 for Amina Reyes, Primary Five · A, for tuition.</div>
        <div class="tc-step" data-from="1"><div class="tc-row"><span class="tc-av" aria-hidden="true"><img src="{{ asset('images/klassapp-icon.svg') }}" alt="" width="17" height="17"></span><div class="tc-col"><div class="tc-msg">I will record a payment of 120 for Amina Reyes (Primary Five · A) against Tuition, paid in cash today. Shall I go ahead?</div><div class="tc-ask" data-only="1"><span class="btn btn-primary btn-sm">Yes</span><span class="btn btn-outline btn-sm">No</span></div></div></div></div>
        <div class="tc-step" data-from="2"><div class="tc-msg is-me">Yes</div></div>
        <div class="tc-step" data-from="3"><div class="tc-row"><span class="tc-av" aria-hidden="true"><img src="{{ asset('images/klassapp-icon.svg') }}" alt="" width="17" height="17"></span><div class="tc-col"><div class="tc-msg">Done. The payment is recorded for Amina Reyes.</div><div><span class="ka-badge is-ok">Saved to fees</span></div></div></div></div>
      </div>
    </div>

    @include('partials.landing-toshi-tower')

    <ul class="toshi-caps">
      <li class="toshi-cap"><span class="toshi-cap-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 13l4 4L19 7"/></svg></span><div><h3>Human in the loop</h3><p>Before consequential writes, Toshi asks for confirmation. You approve, then it acts. Creation tools stay on an explicit Yes/No gate so a person remains in control.</p></div></li>
      <li class="toshi-cap"><span class="toshi-cap-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0z"/></svg></span><div><h3>Role-Aware</h3><p>Toshi adapts its responses based on who's asking: teacher, parent, admin, or student. Each role gets exactly what they need.</p></div></li>
      <li class="toshi-cap"><span class="toshi-cap-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg></span><div><h3>Multi-Channel</h3><p>Toshi works in the dashboard for every role. Parents reach the school on WhatsApp, and a Slack connection for admins is in testing.</p></div></li>
      <li class="toshi-cap"><span class="toshi-cap-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg></span><div><h3>Action-Taking</h3><p>Doesn't just answer questions: adds learners and staff, records marks, attendance and payments, and sets up terms, exams and timetables.</p></div></li>
      <li class="toshi-cap"><span class="toshi-cap-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg></span><div><h3>Context-Aware</h3><p>Answers from your school's live records (learners, classes, fees, attendance and marks) and uses your school's grading scale.</p></div></li>
      <li class="toshi-cap"><span class="toshi-cap-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 4v16m8-8H4"/></svg></span><div><h3>Extensible</h3><p>Connectors use MCP. Slack is the first, in testing, and new connectors follow the same path.</p></div></li>
      <li class="toshi-cap"><span class="toshi-cap-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg></span><div><h3>Safe by Design</h3><p>Role-based access, an audit trail of every action Toshi takes, and human-in-the-loop approvals. Toshi never acts without clear boundaries and oversight.</p></div></li>
    </ul>
  </div>
</section>

<section class="how-it-works" id="how-it-works">
  <div class="ledger-dots ledger-dots-edge" aria-hidden="true"></div>
  <div class="ledger-dots ledger-dots-foot" aria-hidden="true"></div>
  <div class="container hw-inner">
    <div class="hw-head paper-under">
      <h2>How it works</h2>
      <p>One protocol layer. The dashboard and WhatsApp share one school record, so every role sees the same school through the channel they already use.</p>
    </div>

    @php
      $hwRoleIcon = '<svg viewBox="0 0 24 24" fill="none" stroke="#166534" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0z"/></svg>';
      $hwModels = [['anthropic', 'Anthropic'], ['openai', 'OpenAI'], ['google-gemini', 'Gemini'], ['xai-grok', 'Grok'], ['moonshot-kimi', 'Kimi'], ['zhipu-zai', 'GLM']];
    @endphp
    {{-- The stage: tools feed the KlassApp core, Toshi sits on top and acts for the roles. A fixed 1120×650
         drawing scaled to the column (JS sets --hw-s); phones crop to the core and list the rest below. --}}
    <div class="hw-flow">
      <p class="hw-caption">Where Toshi sits and how a message moves.</p>
      <div class="hw-stage-wrap">
        <div class="ledger-dots hw-stage-dots" aria-hidden="true"></div>
        <figure class="hw-fit" id="howStage" role="img" aria-label="Toshi on top of KlassApp. WhatsApp, Email and the school calendar connect to the KlassApp core today; Slack is in testing, and SMS and Drive are planned. Toshi sits above the core and works for parents, teachers and admins.">
          <div class="hw-stage" aria-hidden="true">
            <svg class="hw-art" viewBox="0 0 1120 650" width="1120" height="650" aria-hidden="true" focusable="false"><defs><linearGradient id="hw-tL" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#4ADE80"/><stop offset="1" stop-color="#22C55E"/></linearGradient><linearGradient id="hw-tR" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#22C55E"/><stop offset="1" stop-color="#16A34A"/></linearGradient><linearGradient id="hw-tT" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#86EFAC"/><stop offset="1" stop-color="#4ADE80"/></linearGradient><radialGradient id="hw-pool"><stop offset="0" stop-color="#4ADE80" stop-opacity=".6"/><stop offset="1" stop-color="#4ADE80" stop-opacity="0"/></radialGradient><filter id="hw-bl" x="-30%" y="-60%" width="160%" height="220%"><feGaussianBlur stdDeviation="14"/></filter></defs><g class="hw-wires"><path d="M234 112 C384 112 342 425 462 425" fill="none" stroke="#94A3B8" stroke-width="2" stroke-linecap="round" stroke-dasharray="1 7"/><path d="M196 232 C346 232 342 442 462 442" fill="none" stroke="#94A3B8" stroke-width="2" stroke-linecap="round" stroke-dasharray="1 7"/><path d="M196 352 C346 352 342 459 462 459" fill="none" stroke="#94A3B8" stroke-width="2" stroke-linecap="round" stroke-dasharray="1 7"/><path d="M234 472 C384 472 342 476 462 476" fill="none" stroke="#94A3B8" stroke-width="2" stroke-linecap="round" stroke-dasharray="1 7"/><path d="M911 342 C761 342 784 422 664 422" fill="none" stroke="#94A3B8" stroke-width="2" stroke-linecap="round" stroke-dasharray="1 7"/><path d="M911 462 C761 462 784 446 664 446" fill="none" stroke="#94A3B8" stroke-width="2" stroke-linecap="round" stroke-dasharray="1 7"/><path d="M356 82 C430 82 420 362 488 362" fill="none" stroke="#94A3B8" stroke-width="2" stroke-linecap="round" stroke-dasharray="1 7"/><path d="M890 212 C800 212 746 360 636 360" fill="none" stroke="#94A3B8" stroke-width="2" stroke-linecap="round" stroke-dasharray="1 7"/><circle cx="462" cy="425" r="3.5" fill="#94A3B8"/><circle cx="462" cy="442" r="3.5" fill="#94A3B8"/><circle cx="462" cy="459" r="3.5" fill="#94A3B8"/><circle cx="462" cy="476" r="3.5" fill="#94A3B8"/><circle cx="664" cy="422" r="3.5" fill="#94A3B8"/><circle cx="664" cy="446" r="3.5" fill="#94A3B8"/><circle cx="488" cy="362" r="3.5" fill="#94A3B8"/><circle cx="636" cy="360" r="3.5" fill="#94A3B8"/></g><path d="M560 538 L560 586" fill="none" stroke="#94A3B8" stroke-width="2" stroke-linecap="round" stroke-dasharray="1 7"/><circle cx="560" cy="538" r="3.5" fill="#94A3B8"/><ellipse cx="560" cy="494" rx="170" ry="46" fill="#0F172A" opacity=".30" filter="url(#hw-bl)"/><polygon points="450,400 560,455 560,535 450,480" fill="#1E293B"/><polygon points="670,400 560,455 560,535 670,480" fill="#0F172A"/><polygon points="560,345 670,400 560,455 450,400" fill="#243044"/><ellipse cx="560" cy="400" rx="92" ry="46" fill="url(#hw-pool)"/><g fill="none" stroke="#22C55E" stroke-opacity=".8" stroke-width="1.2" stroke-linejoin="round"><polygon points="450,400 560,455 560,535 450,480"/><polygon points="670,400 560,455 560,535 670,480"/><polygon points="560,345 670,400 560,455 450,400"/></g><polygon points="480,330 560,370 560,440 480,400" fill="url(#hw-tL)"/><polygon points="640,330 560,370 560,440 640,400" fill="url(#hw-tR)"/><polygon points="560,290 640,330 560,370 480,330" fill="url(#hw-tT)" stroke="#FFFFFF" stroke-opacity=".9" stroke-width="1.6" stroke-linejoin="round"/><g transform="matrix(1 .5 0 1 480 330)"><rect x="14" y="12" width="52" height="42" rx="6" fill="#FFFFFF" opacity=".96"/><g class="hw-mg is-first" style="--d:0s" transform="translate(40 33) scale(1.15) translate(-12 -12)"><path d="M12 3v18M4.2 7.5l15.6 9M19.8 7.5L4.2 16.5" fill="none" stroke="#166534" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></g><g class="hw-mg" style="--d:4s" transform="translate(40 33) scale(1.15) translate(-12 -12)"><path d="M12 2c1 6 4 9 10 10-6 1-9 4-10 10-1-6-4-9-10-10 6-1 9-4 10-10z" fill="#166534" stroke="none"/></g><g class="hw-mg" style="--d:8s" transform="translate(40 33) scale(1.15) translate(-12 -12)"><path d="M8 5v14M8 12l8-7M10.5 10.5L17 19" fill="none" stroke="#166534" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></g></g><g transform="matrix(1 -.5 0 1 560 370)"><rect x="14" y="12" width="52" height="42" rx="6" fill="#FFFFFF" opacity=".96"/><g class="hw-mg is-first" style="--d:0s" transform="translate(40 33) scale(1.15) translate(-12 -12)"><path d="M12 3l7.8 4.5v9L12 21l-7.8-4.5v-9zM12 9l3 1.7v3.6L12 16l-3-1.7v-3.6z" fill="none" stroke="#166534" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></g><g class="hw-mg" style="--d:4s" transform="translate(40 33) scale(1.15) translate(-12 -12)"><path d="M12 3a9 9 0 100 18 9 9 0 000-18zM7 17L17 7" fill="none" stroke="#166534" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></g><g class="hw-mg" style="--d:8s" transform="translate(40 33) scale(1.15) translate(-12 -12)"><path d="M6 6h12L6 18h12" fill="none" stroke="#166534" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></g></g><ellipse class="hw-sw" cx="560" cy="330" rx="150" ry="75" fill="none" stroke="#4ADE80" stroke-width="3"/><ellipse class="hw-sw is-b" cx="560" cy="330" rx="150" ry="75" fill="none" stroke="#86EFAC" stroke-width="2"/></svg>
            @php $hwAt = ['whatsapp' => [160, 112], 'email' => [122, 232], 'slack' => [122, 352], 'sms' => [160, 472], 'drive' => [985, 342], 'calendar' => [985, 462]]; @endphp
            @foreach (require resource_path('views/partials/landing-tools-data.php') as $tool)
              <div class="hw-ch{{ $tool['state'] ? ' is-later' : '' }}" style="left:{{ $hwAt[$tool['key']][0] }}px;top:{{ $hwAt[$tool['key']][1] }}px">@include('partials.landing-tool-icon', ['tool' => $tool['key']])<span>{{ $tool['name'] }}</span>@if ($tool['state'])<span class="tool-state{{ $tool['state'] === 'In testing' ? ' is-testing' : '' }}">{{ $tool['state'] }}</span>@endif</div>
            @endforeach
            @foreach ([['Parent', 330, 62], ['Teacher', 940, 212], ['Admin', 560, 606]] as [$role, $x, $y])
              <div class="role-pill hw-rl" style="left:{{ $x }}px;top:{{ $y }}px">{!! $hwRoleIcon !!}{{ $role }}</div>
            @endforeach
            <span class="hw-lb is-toshi" style="left:690px;top:270px">Toshi</span>
            <span class="hw-lb" style="left:692px;top:500px">KlassApp core</span>
            @foreach ([['o', 'M234 112 C384 112 342 425 462 425', '0s'], ['o', 'M196 352 C346 352 342 459 462 459', '0.1s'], ['o', 'M234 472 C384 472 342 476 462 476', '0.2s'], ['o', 'M911 462 C761 462 784 446 664 446', '0.3s'], ['i', 'M196 232 C346 232 342 442 462 442', '0s'], ['i', 'M911 342 C761 342 784 422 664 422', '0.12s']] as [$dir, $path, $d])
              <i class="hw-pk is-{{ $dir }}" style="offset-path:path('{{ $path }}');--d:{{ $d }}"></i>
            @endforeach
            @foreach ([['o', '0s'], ['o', '0.25s'], ['i', '0.1s'], ['i', '0.35s']] as [$dir, $d])
              <i class="hw-pk is-{{ $dir }} is-phone" style="offset-path:path('M560 538 L560 600');--d:{{ $d }}"></i>
            @endforeach
            <div class="hw-coinw"><div class="hw-csh"></div><div class="hw-coin"><img src="{{ asset('images/klassapp-icon-reversed.svg') }}" alt="" width="24" height="24"></div></div>
          </div>
        </figure>
      </div>
      <div class="hw-phone-lists" aria-hidden="true">
        <span class="hw-list-head">Connectors</span>
        @include('partials.landing-tools', ['class' => 'hw-tools'])
        <span class="hw-list-head">Roles</span>
        <div class="hw-roles">
          @foreach (['Parent', 'Teacher', 'Admin'] as $role)
            <span class="role-pill">{!! $hwRoleIcon !!}{{ $role }}</span>
          @endforeach
        </div>
      </div>
      <ul class="hw-models" aria-label="Models Toshi runs on">
        <li class="hw-list-head">Runs on</li>
        @foreach ($hwModels as [$file, $name])
          <li class="model-pill"><img src="{{ asset('images/brand/models/'.$file.'-mark.svg') }}" alt="" width="16" height="16">{{ $name }}</li>
        @endforeach
      </ul>
    </div>

    {{-- Three roles, three channels. The previews are decorative; the points carry the content. --}}
    <article class="hw-role is-parent">
      <h3 class="hw-role-title"><span>01</span>Parent on WhatsApp</h3>
      <div class="hw-preview" aria-hidden="true">
        <div class="chat-head"><x-brand.whatsapp /><span>Riverside School</span></div>
        <div class="tc-msg"><b>Fee reminder</b><br>Hello, Amina's Term 2 fees are 120. Please contact the school finance office to pay.</div>
        <div class="tc-msg is-me">Thank you. Can I also have her Term 2 report card?</div>
        <div class="tc-msg"><b>Report card</b><br>Amina's Term 2 report card is attached.<span class="hw-doc">Report card, Term 2</span></div>
      </div>
      <p class="hw-sample">Illustrative of real product capability. Not sourced from a named school.</p>
      <ul class="hw-points paper-under">
        <li><h4>Fee reminder</h4><p>Each week, and daily once fees are overdue, KlassApp sends linked parents a WhatsApp reminder that lists the term's fees and points them to the finance office.</p></li>
        <li><h4>Report card on request</h4><p>A parent asks on WhatsApp and receives the child's report card as a PDF. Fees and attendance are one message away too.</p></li>
        <li><h4>Protocol path</h4><p class="hw-path">One connected flow: WhatsApp message → KlassApp core → the school's own records → reply on WhatsApp.</p></li>
      </ul>
    </article>

    <article class="hw-role is-teacher">
      <h3 class="hw-role-title"><span>02</span>Teacher on the dashboard</h3>
      <ul class="hw-points paper-under">
        <li><h4>Attendance register</h4><p>Teachers take the class register on the dashboard: present or absent, one tap per learner.</p></li>
        <li><h4>Report cards from approved marks</h4><p>Subject teachers enter marks, the class teacher approves each subject or sends it back with a note, and report cards are built from the approved marks.</p></li>
        <li><h4>Protocol path</h4><p class="hw-path">One connected flow: marks on the dashboard → class teacher approval → report card → parent on WhatsApp, on request.</p></li>
      </ul>
      <div class="hw-preview" aria-hidden="true">
        <span class="hw-preview-title">Primary Four Attendance</span>
        <div class="hs-kpis is-3">
          <div class="hs-kpi"><span class="hs-kpi-icon is-green"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0z"/></svg></span><b>38</b><span>Present</span></div>
          <div class="hs-kpi"><span class="hs-kpi-icon is-amber"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg></span><b>3</b><span>Absent</span></div>
          <div class="hs-kpi"><span class="hs-kpi-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg></span><b>41</b><span>On the register</span></div>
        </div>
        <div class="hs-group">
          <span class="hs-group-title">Marks to review <span>3</span></span>
          <div class="hs-group-rows">
            <div class="hs-listrow"><div><span class="hs-listrow-title">Mathematics</span><span class="hs-listrow-meta">Submitted</span></div><span class="ka-badge is-warn">Review</span></div>
            <div class="hs-listrow"><div><span class="hs-listrow-title">English</span><span class="hs-listrow-meta">Approved</span></div><span class="ka-badge is-ok">Approved</span></div>
            <div class="hs-listrow"><div><span class="hs-listrow-title">Science</span><span class="hs-listrow-meta">Note sent to the subject teacher</span></div><span class="ka-badge is-quiet">Sent back</span></div>
          </div>
        </div>
      </div>
    </article>

    <article class="hw-role is-admin">
      <h3 class="hw-role-title"><span>03</span>Admin on Dashboard</h3>
      <ul class="hw-points paper-under">
        <li><h4>Weekly digest</h4><p>A weekly school summary of attendance, fees and parent messages, prepared by Toshi for the school's leadership.</p><p class="hw-direction">Stated direction. Not a live feature yet.</p></li>
        <li><h4>Term planning</h4><p>Before each term, enrolment, staffing and fee figures drawn from past terms, ready to review on the dashboard.</p><p class="hw-direction">Stated direction. Not a live feature yet.</p></li>
        <li><h4>Protocol path</h4><p class="hw-path">One connected flow today: attendance, fees and marks → dashboard summary → Toshi answers in plain language, with a Yes before every write. A Slack route for admins is in testing.</p></li>
      </ul>
      <div class="hw-preview" aria-hidden="true">
        <div class="hs-card hw-dash">
          <div class="hw-digest-head"><span class="hw-digest-mark"><img src="{{ asset('images/klassapp-icon-reversed.svg') }}" alt="" width="18" height="18"></span><div><span class="hw-dash-title">Admin · Weekly digest</span><span class="hw-digest-meta">School summary · Week 12 · Riverside School</span></div><span class="ka-badge is-ok">Toshi · Ready</span></div>
          <div class="hs-kpis is-3">
            <div class="hs-kpi"><span class="hs-kpi-icon is-green"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0z"/></svg></span><b>94%</b><span>Attendance</span></div>
            <div class="hs-kpi"><span class="hs-kpi-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg></span><b>72%</b><span>Fees</span></div>
            <div class="hs-kpi"><span class="hs-kpi-icon is-amber"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg></span><b>1.2k</b><span>Messages</span></div>
          </div>
          @foreach ([['Attendance', '94%', 94], ['Fee collection', '72%', 72]] as [$label, $value, $pct])
            <div class="hw-meter"><div><span>{{ $label }}</span><b>{{ $value }}</b></div><span class="hw-bar"><i style="width:{{ $pct }}%"></i></span></div>
          @endforeach
          <div class="hw-digest-plan"><b>Term planning pack</b><span>Enrolment and staffing draft · Slack ping <span class="ka-badge is-warn">In testing</span></span></div>
        </div>
      </div>
      <p class="hw-sample">Stated direction. Not a live feature yet.</p>
    </article>
  </div>
</section>


<section class="trust" id="trust">
  <div class="ledger-dots ledger-dots-dark-edge" aria-hidden="true"></div>
  <div class="ledger-dots ledger-dots-dark-foot" aria-hidden="true"></div>
  <div class="container trust-inner">
    <div class="trust-head">
      <span class="trust-kicker">Protocol Cores</span>
      <h2>Built the way real infrastructure should be</h2>
      <p>Five commitments that shape how KlassApp is built: four live platform primitives, and one honest forward direction.</p>
    </div>

    @php
      $tick = '<svg viewBox="0 0 24 24" fill="none" stroke="#4ADE80" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="%s"/></svg>';
      $arrow = '<svg viewBox="0 0 24 24" fill="none" stroke="#94A3B8" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>';
    @endphp
    <div class="pillars">
      <article class="pillar">
        <div class="pillar-art" aria-hidden="true">
          <span class="pillar-lock"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg></span>
          <span class="pillar-lines"><i></i><i></i><i></i></span>
        </div>
        <span class="pillar-label">{!! sprintf($tick, 'M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z') !!}Secure</span>
        <h3>Protected by design</h3>
        <p>Access controls are built into the platform itself, not added as an afterthought: every sign-in has a role, and every record belongs to one school.</p>
      </article>
      <article class="pillar">
        <div class="pillar-art is-steps" aria-hidden="true"><i></i><i></i><i></i></div>
        <span class="pillar-label">{!! sprintf($tick, 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4') !!}Managed</span>
        <h3>No server to run</h3>
        <p>KlassApp runs on managed cloud hosting, so your school has no server to install, patch or look after.</p>
      </article>
      <article class="pillar">
        <div class="pillar-art is-scope" aria-hidden="true">
          <span><b>Parent</b>{!! $arrow !!}<b class="is-on">Own children</b></span>
          <span><b>School</b>{!! $arrow !!}<b class="is-on">Own records</b></span>
        </div>
        <span class="pillar-label">{!! sprintf($tick, 'M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z') !!}Private</span>
        <h3>Scoped by default</h3>
        <p>Parents see only their own children, in the parent portal, in Toshi and on WhatsApp. Each school's records stay with that school. These are rules in the platform, not settings you have to configure.</p>
      </article>
      <article class="pillar">
        <div class="pillar-art is-marks" aria-hidden="true">
          @foreach (require resource_path('views/partials/landing-tools-data.php') as $tool)
            @if (in_array($tool['key'], ['whatsapp', 'slack', 'drive'], true))
              <span class="pillar-mark{{ $tool['state'] ? ' is-later' : '' }}">@include('partials.landing-tool-icon', ['tool' => $tool['key']])</span>
            @endif
          @endforeach
        </div>
        <span class="pillar-label">{!! sprintf($tick, 'M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1') !!}Interoperable</span>
        <h3>Tools you already use</h3>
        <p>Parents reach the school on WhatsApp today. A Slack connection for admins is in testing, and Google Drive is planned.</p>
      </article>
    </div>

    <article class="pillar-future">
      <div class="pillar-future-copy">
        <span class="pillar-label is-amber">Provable <span class="ka-badge is-quiet">Coming</span></span>
        <h3>Cryptographically verifiable records</h3>
        <p>Marks, attendance and fee payments are already kept term by term and year by year. We are building toward records that are cryptographically provable, so a transcript can be verified as authentic without anyone having to take our word for it.</p>
        <p class="pillar-note">Stated direction. Not a live feature yet.</p>
      </div>
      <div class="pillar-terms" aria-hidden="true">
        <span>{!! sprintf(str_replace('stroke-width="2"', 'stroke-width="3"', $tick), 'M5 13l4 4L19 7') !!}Term 1</span>
        <span>{!! sprintf(str_replace('stroke-width="2"', 'stroke-width="3"', $tick), 'M5 13l4 4L19 7') !!}Term 2</span>
        <span class="is-next">Term 3</span>
      </div>
    </article>
  </div>
</section>

<section class="compare" id="compare">
  <div class="ledger-dots ledger-dots-edge" aria-hidden="true"></div>
  <div class="ledger-dots ledger-dots-foot" aria-hidden="true"></div>
  <div class="container compare-inner">
    <div class="compare-head paper-under">
      <h2>What we actually address</h2>
      <p class="lead">Illustrative of real product capability. Not sourced from a named school.</p>
    </div>
    @php
      $cmpIcon = fn ($d) => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="'.$d.'"/></svg>';
      $cmpRows = [
        ['M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z', 'Fee reminders mean phone calls and follow-up visits',
         'M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z', 'Fee reminders go to linked parents on WhatsApp, weekly, then daily once a balance is overdue'],
        ['M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z', 'Report cards are printed and sent home, sometimes lost along the way',
         'M5 13l4 4L19 7', 'Parents ask for a report card on WhatsApp and get it there'],
        ['M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z', 'Setting up a new term means days of spreadsheet work',
         'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4', 'A guided setup in the dashboard creates your classes, streams and class teachers'],
        ['M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4', 'Every setup step means filling out forms, one field at a time',
         'M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z', 'Tell Toshi what you need in plain language: it adds terms, exams, staff and learners, and asks for a Yes before it saves'],
      ];
    @endphp
    <div class="ka-table-wrap compare-wrap">
      <table class="ka-table compare-table">
        <thead><tr><th scope="col">Before</th><th scope="col">After</th></tr></thead>
        <tbody>
          @foreach ($cmpRows as [$beforeIcon, $before, $afterIcon, $after])
            <tr>
              <td class="cmp-before" data-label="Before"><div class="cmp-cell"><span class="cmp-icon">{!! $cmpIcon($beforeIcon) !!}</span><span>{{ $before }}</span></div></td>
              <td class="cmp-after" data-label="After"><div class="cmp-cell"><span class="cmp-icon">{!! $cmpIcon($afterIcon) !!}</span><span>{{ $after }}</span></div></td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </div>
</section>


<section class="faq" id="faq">
  <div class="ledger-dots ledger-dots-edge" aria-hidden="true"></div>
  <div class="ledger-dots ledger-dots-foot" aria-hidden="true"></div>
  <div class="container faq-inner">
    <div class="faq-head paper-under">
      <h2>FAQ</h2>
      <div class="faq-chat" aria-hidden="true">
        <div class="chat-head"><x-brand.whatsapp /><span>Riverside School</span></div>
        <div class="tc-msg">Hello, Amina's Term 2 report card is ready.</div>
        <div class="tc-msg is-me">Thank you!</div>
      </div>
      <p class="faq-sample">Illustrative of real product capability. Not sourced from a named school.</p>
    </div>
    @php
      $faqs = [
        ['Do parents need to download an app?', 'No. Parents use WhatsApp, which most families already have: fee reminders arrive there, and they can ask for fees, attendance and report cards. A parent portal also works in any browser.'],
        ['What if our school doesn\'t have separate class streams?', 'KlassApp works the same way whether your school has one class per grade or several streams. Streams are entirely optional.'],
        ['Is our students\' data safe?', 'Yes. Access is limited by design. Parents see only their own children, and each school\'s records stay with that school.'],
        ['Can we try it before committing?', 'Yes. KlassApp has a free plan, and setup starts on it, so you can see how it works before choosing a paid plan.'],
      ];
    @endphp
    <div class="faq-list">
      @foreach ($faqs as $i => [$q, $a])
        <details class="faq-item" name="faq" @if ($i === 0) open @endif>
          <summary><h3>{{ $q }}</h3><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 9l-7 7-7-7"/></svg></summary>
          <p>{{ $a }}</p>
        </details>
      @endforeach
    </div>
  </div>
</section>

<section class="protocol" id="protocol">
  <div class="ledger-dots ledger-dots-edge" aria-hidden="true"></div>
  <div class="ledger-dots ledger-dots-foot" aria-hidden="true"></div>
  <div class="container protocol-inner">
    <div class="protocol-head paper-under">
      <h2>Not just software. A protocol.</h2>
      <p>KlassApp is open infrastructure: MIT licensed, designed to be extended, and open to contributions from the education community.</p>
    </div>
    @php $pIcon = fn ($d) => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="'.$d.'"/></svg>'; @endphp
    <div class="protocol-cards">
      <article class="hs-card protocol-card">
        <div class="protocol-art is-lines" aria-hidden="true"><i></i><i></i><i></i><span class="ka-badge is-ok">MIT</span></div>
        <h3><span class="protocol-icon">{!! $pIcon('M10 20l4-16m4 4l4 4-4 4M6 16l-4-4 4-4') !!}</span>Open Source</h3>
        <p>MIT licensed, and the source is public on GitHub. Supported self-hosting opens after an independent security review.</p>
      </article>
      <article class="hs-card protocol-card">
        <div class="protocol-art" aria-hidden="true">
          @foreach ([['anthropic', 'Anthropic'], ['openai', 'OpenAI'], ['google-gemini', 'Gemini'], ['xai-grok', 'Grok']] as [$file, $name])
            <span class="model-pill"><img src="{{ asset('images/brand/models/'.$file.'-mark.svg') }}" alt="" width="16" height="16">{{ $name }}</span>
          @endforeach
        </div>
        <h3><span class="protocol-icon">{!! $pIcon('M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1') !!}</span>MCP connectors</h3>
        <p>Toshi connects to other tools through the Model Context Protocol (MCP). Slack is the first connector, in testing. Toshi can run on models from several providers.</p>
      </article>
      <article class="hs-card protocol-card">
        <div class="protocol-art" aria-hidden="true"><span class="protocol-tag">Connectors</span><span class="protocol-tag">Translations</span><span class="protocol-tag">Features</span></div>
        <h3><span class="protocol-icon">{!! $pIcon('M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z') !!}</span>Community-Driven</h3>
        <p>Contributions are welcome: connectors, translations and features. The contributing guide on GitHub explains how.</p>
      </article>
    </div>
  </div>
</section>

@php
  $isSalesLead = request('source') === 'sales';
  $demoSourcePage = $isSalesLead ? 'sales' : 'landing-v2#demo';
  $tickIcon = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 13l4 4L19 7"/></svg>';
@endphp
<section class="demo-section" id="demo">
  <div class="ledger-dots ledger-dots-edge" aria-hidden="true"></div>
  <div class="ledger-dots ledger-dots-foot" aria-hidden="true"></div>
  <div class="container demo-inner">
    <div class="demo-copy paper-under">
      <h2>{{ $isSalesLead ? 'Talk to sales' : 'Book a demo' }}</h2>
      <p>{{ $isSalesLead
          ? 'Tell us about your school and we will follow up with pricing and next steps. Our team replies within one working day.'
          : 'See KlassApp in action with a short walkthrough for your school. Our team replies within one working day.' }}</p>
      <ul class="demo-checks">
        <li><span class="demo-check">{!! $tickIcon !!}</span>A walkthrough of the dashboard, WhatsApp flows and Toshi</li>
        <li><span class="demo-check">{!! $tickIcon !!}</span>Setup guidance for classes, staff and parent invites</li>
        <li><span class="demo-check">{!! $tickIcon !!}</span>Straight answers on data access, hosting and pricing</li>
      </ul>
      <div class="demo-preview" aria-hidden="true">
        <div class="hs-kpis">
          <div class="hs-kpi"><span class="hs-kpi-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg></span><b>412</b><span>Learners</span></div>
          <div class="hs-kpi"><span class="hs-kpi-icon is-green"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg></span><b>7</b><span>Absent today</span></div>
        </div>
        <div class="tc-row"><span class="tc-av is-lg"><img src="{{ asset('images/klassapp-icon.svg') }}" alt="" width="20" height="20"></span><div class="tc-msg">Seven learners are absent today, across three classes.</div></div>
      </div>
      <p class="demo-sample">Illustrative of real product capability. Not sourced from a named school.</p>
    </div>

    <div class="demo-panel">
      @if(session('demo_request_success'))
        <div class="demo-success" data-testid="demo-success" role="status">
          <div class="demo-success-banner">
            <span class="demo-check">{!! $tickIcon !!}</span>
            <div>
              <h3>Thank you, we have your request.</h3>
              <p>Our team will reach out shortly to arrange a walkthrough for your school.</p>
            </div>
          </div>
          @if(config('services.demo.booking_url'))
            <a href="{{ config('services.demo.booking_url') }}" target="_blank" rel="noopener noreferrer" class="btn btn-primary demo-btn" data-testid="demo-booking-button">Pick a time for a call</a>
          @else
            <p class="demo-note">We will email you with next steps.</p>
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
          @foreach ([
            ['school', 'school_name', 'text', 'School name', true, 'organization'],
            ['name', 'contact_name', 'text', 'Your name', true, 'name'],
            ['email', 'email', 'email', 'Email', true, 'email'],
            ['phone', 'phone', 'tel', 'Phone', true, 'tel'],
            ['district', 'district', 'text', 'Region or district', false, 'address-level2'],
          ] as [$id, $field, $type, $label, $required, $auto])
            <div class="demo-field">
              <label for="demo-{{ $id }}">{{ $label }}@unless ($required) <span class="demo-optional">(optional)</span>@endunless</label>
              <input id="demo-{{ $id }}" type="{{ $type }}" name="{{ $field }}" value="{{ old($field) }}" autocomplete="{{ $auto }}" @if ($required) required @endif @error($field) aria-invalid="true" aria-describedby="demo-{{ $id }}-err" @enderror>
              @error($field)<p class="demo-err" id="demo-{{ $id }}-err">{{ $message }}</p>@enderror
            </div>
          @endforeach
          <div class="demo-field">
            <label for="demo-message">Anything we should know? <span class="demo-optional">(optional)</span></label>
            <textarea id="demo-message" name="message" rows="3">{{ old('message') }}</textarea>
          </div>
          <button type="submit" class="btn btn-primary demo-btn" data-testid="demo-submit">Request a demo</button>
          <span class="demo-note">We only use this to arrange your demo.</span>
        </form>
      @endif
    </div>
  </div>
</section>

<footer class="site-footer">
  <div class="ledger-dots ledger-dots-dark-edge" aria-hidden="true"></div>
  <div class="ledger-dots ledger-dots-dark-foot" aria-hidden="true"></div>
  <div class="container site-footer-inner">
    <div class="site-footer-row">
      <div class="site-footer-brand">
        <a href="{{ url('/') }}" class="site-footer-home" aria-label="KlassApp home"><img src="{{ asset('images/landing/klassapp-horizontal-reversed.svg') }}" alt="" class="site-footer-logo" width="181" height="36"></a>
        <p class="site-footer-tagline">An open education protocol for humans and agents.</p>
      </div>
      <nav class="site-footer-links" aria-label="Footer">
        <a href="{{ url('/terms') }}">Terms</a>
        <a href="{{ url('/privacy') }}">Privacy</a>
        <a href="/docs/community/">Docs</a>
        <a href="{{ url('/') }}#demo">Contact</a>
      </nav>
      <div class="site-footer-socials">
        <a href="https://x.com/Klass_App" class="site-footer-social" aria-label="KlassApp on X" rel="noopener noreferrer" target="_blank"><svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M18.901 1.153h3.68l-8.04 9.19L24 22.846h-7.406l-5.8-7.584-6.638 7.584H.474l8.6-9.83L0 1.154h7.594l5.243 6.932ZM17.61 20.644h2.039L6.486 3.24H4.298Z"/></svg></a>
        <a href="https://github.com/KlassApp-Foundation" class="site-footer-social" aria-label="KlassApp on GitHub" rel="noopener noreferrer" target="_blank"><svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 .5C5.65.5.5 5.65.5 12a11.5 11.5 0 007.86 10.92c.58.1.79-.25.79-.56v-2c-3.2.7-3.87-1.37-3.87-1.37-.52-1.33-1.28-1.69-1.28-1.69-1.05-.71.08-.7.08-.7 1.16.08 1.77 1.19 1.77 1.19 1.03 1.77 2.7 1.26 3.36.96.1-.75.4-1.26.73-1.55-2.55-.29-5.24-1.28-5.24-5.68 0-1.26.45-2.28 1.19-3.09-.12-.29-.52-1.46.11-3.05 0 0 .97-.31 3.17 1.18a11 11 0 015.77 0c2.2-1.49 3.17-1.18 3.17-1.18.63 1.59.23 2.76.11 3.05.74.81 1.19 1.83 1.19 3.09 0 4.41-2.69 5.39-5.25 5.67.41.36.78 1.06.78 2.14v3.17c0 .31.21.67.8.56A11.5 11.5 0 0023.5 12C23.5 5.65 18.35.5 12 .5z"/></svg></a>
        <a href="{{ url('/') }}#demo" class="site-footer-social" aria-label="Contact KlassApp"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg></a>
      </div>
    </div>
    <hr class="site-footer-rule">
    <p class="site-footer-copy">&copy; {{ date('Y') }} KlassApp. All rights reserved.</p>
  </div>
</footer>

</body>
</html>
