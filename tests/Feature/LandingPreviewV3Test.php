<?php

namespace Tests\Feature;

use Tests\TestCase;

class LandingPreviewV3Test extends TestCase
{
    public function test_landing_preview_returns_v4_sections_and_copy(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('id="hero"', false);
        $response->assertSee('id="trust"', false);
        $response->assertSee('id="compare"', false);
        $response->assertSee('id="faq"', false);
        $response->assertSee('id="protocol"', false);
        $response->assertDontSee('id="community"', false);
        $response->assertDontSee('id="open-source"', false);
        $response->assertSee('An open education protocol for humans and agents.', false);
        $response->assertSee('KlassApp is an education protocol that runs in the tools educationists already use.', false);
        $response->assertSee('Protocol Cores', false);
        $response->assertSee('Built the way real infrastructure should be', false);
        $response->assertSee('Provable', false);
        $response->assertSee('Coming', false);
        $response->assertSee('Stated direction. Not a live feature yet.', false);
        $response->assertSee('What we actually address', false);
        $response->assertSee('Just tell Toshi what you need, in plain language, and it does the rest', false);
        $response->assertSee('View the source on GitHub', false);
        $response->assertSee('Try it on WhatsApp', false);
        $response->assertSee('Request early access', false);
        $response->assertSee('https://wa.me/256793844906?text=demo', false);
        $response->assertSee('https://github.com/KlassApp-Foundation/KlassApp', false);
        $response->assertSee('Self-hosting after security review', false);
        $response->assertDontSee('Start free', false);
        $response->assertDontSee('Get notified when we open source', false);
        $response->assertDontSee('Self-hostable', false);
        $response->assertSee('application/ld+json', false);
        $response->assertSee('Do parents need to download an app?', false);
        $response->assertSee('One protocol layer. Toshi orchestrates WhatsApp, Drive, and Slack', false);
        $response->assertSee('Toshi · Connector Orchestration', false);
        $response->assertSee('Protocol path', false);
        $response->assertSee('Through the WhatsApp connector', false);
        $response->assertDontSee('One intelligence layer orchestrating three perspectives on the same school.', false);
        $response->assertSee('klassapp-horizontal-light.svg', false);
        $response->assertSee('navbar-logo-img', false);
        // landing-d1 hero: Ledger dot ground replaces the vintage paper, deckle and depth layers.
        $response->assertSee('ledger-dots-fine', false);
        // The hero preview names a sample school, so the honesty line sits beside it, word for word.
        $response->assertSee('Hillcrest Primary Academy', false);
        // Hero intro line: admins work in the dashboard; Slack is in testing (owner decision, 2026-12-07).
        $response->assertSee('<p class="hero-sub">Admins manage school operations in the dashboard (Slack is in testing), teachers enter marks from spreadsheets, and parents receive', false);
        $response->assertDontSee('Admins manage school operations in Slack', false);

        // Hero tools come from the one tool-states file: only live tools show without a state label.
        $response->assertDontSee('aria-label="Connected tools"', false);
        $response->assertSee('<span class="tool-name">Slack</span><span class="tool-state">In testing</span>', false);
        $response->assertSee('<span class="tool-name">SMS</span><span class="tool-state">Planned</span>', false);
        $response->assertSee('<span class="tool-name">Drive</span><span class="tool-state">Planned</span>', false);
        $response->assertSee('<span class="tool-name">WhatsApp</span></li>', false);
        $response->assertSee('<p class="hero-note">Illustrative of real product capability. Not sourced from a named school.</p>', false);
        $response->assertDontSee('hero-bg-vintage', false);
        $response->assertDontSee('hero-deckle', false);
        $response->assertDontSee('hero-depth', false);
        $response->assertSee('id="toshiTower"', false);
        $response->assertSee('class="toshi-tower reveal"', false);
        $response->assertSee('images/brand/models/anthropic-mark.svg', false);
        $response->assertSee('images/brand/models/openai-mark.svg', false);
        $response->assertSee('images/brand/models/xai-grok-mark.svg', false);
        $response->assertSee('images/brand/models/google-gemini-mark.svg', false);
        $response->assertSee('images/brand/models/moonshot-kimi-mark.svg', false);
        $response->assertSee('images/brand/models/zhipu-zai-mark.svg', false);
        $this->assertStringNotContainsString('deepseek', strtolower($response->getContent()));
        $response->assertDontSee('toshi-visual-hub', false);
        $response->assertDontSee('toshi-visual-core', false);
        $response->assertSee('images/klassapp-logo.svg', false);
        $response->assertSee('Human in the loop', false);
        $response->assertSee('Before consequential writes, Toshi asks for confirmation', false);
        $response->assertDontSee('protocol-visual', false);
        $response->assertDontSee('class="mesh"', false);
        $response->assertDontSee('mesh-hub-mark', false);
        $response->assertSee('Not just software. A protocol.', false);
        $response->assertSee('Open Source', false);
        $response->assertSee('The source is public on GitHub; supported self-hosting opens after an independent security review', false);
        $response->assertSee("An open education protocol for humans and agents.", false);
        $response->assertSee('site-footer', false);
        $response->assertSee('site-footer-wordmark', false);
        $response->assertDontSee('Stay in the loop', false);
        $response->assertDontSee('footer-columns', false);
        $response->assertSee('build/assets/landing-preview-', false);
        $response->assertDontSee('Q1 2027', false);
        $response->assertDontSee('ds-kpi-card', false);
        $this->assertStringNotContainsString("\u{2014}", $response->getContent());

        // Mobile nav + compare cards + real legal footer links (Sep 2026 mobile bugfix)
        $response->assertSee('id="navbarMobileToggle"', false);
        $response->assertSee('id="navbarMobilePanel"', false);
        // Compare section rebuilt (debox): band rows with per-cell mobile labels.
        $response->assertSee('compare-band', false);
        $response->assertSee('compare-band-cell', false);
        $response->assertDontSee('compare-table-wrap', false);
        $response->assertSee('href="'.url('/terms').'"', false);
        $response->assertSee('href="'.url('/privacy').'"', false);
        $response->assertDontSee('/terms-of-service', false);
        $response->assertDontSee('/privacy-policy', false);
        $content = $response->getContent();
        $this->assertStringNotContainsString('href="#">Terms</a>', $content);
        $this->assertStringNotContainsString('href="#">Privacy</a>', $content);

        // landing-d1 hero: one frame, four role screens, role tabs and a pause control.
        $response->assertSee('id="heroFrame"', false);
        $response->assertSee('id="heroRoleTabs"', false);
        $response->assertSee('id="heroPlay"', false);
        foreach (['parent', 'teacher', 'admin', 'head'] as $role) {
            $response->assertSee('data-screen="'.$role.'"', false);
            $response->assertSee('class="hero-tab'.($role === 'parent' ? ' is-on' : '').'" data-role="'.$role.'"', false);
        }
        $response->assertSee('Pause preview', false);
        $response->assertSee('Report card · Term 2', false);
        $response->assertSee('Mathematics · Term 2 test', false);
        $response->assertSee('Needs attention', false);
        $response->assertSee('How many learners are absent today?', false);
        // The old three-card deck, its dots and the hero connector card are gone (rule 51).
        $response->assertDontSee('id="heroRoleDeck"', false);
        $response->assertDontSee('id="heroRoleDots"', false);
        $response->assertDontSee('hero-role-card', false);
        $response->assertDontSee('connector-float', false);
        $response->assertDontSee('Teacher · Drive', false);
        // Toshi is the K mark in the hero, as everywhere else.
        $response->assertSee('images/klassapp-icon.svg', false);
        $response->assertSee('brand-mark--whatsapp', false);
        $response->assertSee('brand-mark--slack', false);
        $response->assertSee('brand-mark--drive', false);
        $response->assertSee('fill="#25D366"', false);
        $response->assertSee('fill="#E01E5A"', false);
        $response->assertSee('fill="#0066da"', false);
        // Generic Lucide-style approximations must not remain for WA/Drive/Slack connectors
        $this->assertStringNotContainsString('stroke="#16A34A" stroke-width="2"><path d="M21 11.5a8.38', $content);
        $response->assertSee('https://x.com/Klass_App', false);
        $response->assertDontSee('https://x.com/klassapp', false);
        $response->assertSee('https://github.com/KlassApp-Foundation', false);
        $this->assertStringNotContainsString('href="#" class="site-footer-social"', $content);

        // Canonical DESIGN_SYSTEM type + parchment (Piece 1 marketing alignment)
        $response->assertSee('family=Sora', false);
        $response->assertSee('family=DM+Sans', false);
        $this->assertStringNotContainsString('Bricolage', $content);
        $this->assertStringNotContainsString('family=Inter', $content);

        $css = file_get_contents(resource_path('css/landing-preview.css'));
        $this->assertMatchesRegularExpression('/--text-primary:\s*#1E293B/i', $css);
        $this->assertMatchesRegularExpression('/--paper-base:\s*#FAFAF5/i', $css);
        $this->assertMatchesRegularExpression("/--font-display:\\s*'Sora'/i", $css);
        $this->assertMatchesRegularExpression("/--font-body:\\s*'DM Sans'/i", $css);
        $this->assertDoesNotMatchRegularExpression('/Bricolage/i', $css);
        $this->assertDoesNotMatchRegularExpression("/--font-body:\\s*'Inter'/i", $css);
        $this->assertDoesNotMatchRegularExpression('/--paper-base:\\s*#F5F0E6/i', $css);

        // landing-d1 hero CSS: role-sized frame, K-mark Toshi avatar; old hero rules deleted.
        $this->assertMatchesRegularExpression('/\.hero-frame\[data-role="admin"\]\s*\{/', $css);
        $this->assertMatchesRegularExpression('/\.hs-toshi\s*\{[^}]*border:\s*1px solid var\(--brand-accent\)/s', $css);
        $this->assertDoesNotMatchRegularExpression('/\.hero-(role-card|device-frame|bg-vintage|layer)\b/', $css);
        // Tower v2 animation set replaced the v1 agent-core keyframes.
        $this->assertMatchesRegularExpression('/@keyframes toshiDrift/', $css);
        $this->assertMatchesRegularExpression('/\.toshi-tower\s*\{/', $css);
        $this->assertStringNotContainsString('var(--d-', $css);
    }
}
