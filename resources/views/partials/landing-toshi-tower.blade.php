{{-- Toshi on the KlassApp core (landing-d1 D1-Toshi). Desktop: a CSS orbit, tools on the inner ring and
     models on the outer ring, light running in from the tools and out to the roles. Phone: a small ring,
     then the tools and models as lists (the orbit is hidden on phones, decision 2026-11-22). --}}
@php
  $toshiTools = require resource_path('views/partials/landing-tools-data.php');
  $toshiModels = [['anthropic', 'Anthropic'], ['openai', 'OpenAI'], ['google-gemini', 'Gemini'], ['xai-grok', 'Grok'], ['moonshot-kimi', 'Kimi'], ['zhipu-zai', 'GLM']];
  $roleIcon = '<svg viewBox="0 0 24 24" fill="none" stroke="#15803D" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0z"/></svg>';
@endphp
<div class="toshi-tower reveal" id="toshiTower">
  <figure class="tw-figure" role="img" aria-label="Toshi at the centre of the KlassApp core. On the inner ring are the connectors: WhatsApp, Email and Calendar work today, Slack is in testing, and SMS and Drive are planned. On the outer ring are the models Toshi can run on: Anthropic, OpenAI, Gemini, Grok, Kimi and GLM. Light travels from the connectors into Toshi and out to parents, teachers and admins.">
    <div class="tw" aria-hidden="true">
      <div class="tw-ctr">
        @foreach ([-38, 0, 38] as $i => $a)
          <div class="tw-sp" style="--a:{{ $a }}deg"><i class="tw-sl"></i><i class="tw-pk is-out" style="--d:{{ 2.6 + $i * 0.9 }}s"></i></div>
        @endforeach
        <div class="tw-ring tw-r2">
          @foreach ($toshiModels as $i => [$file, $name])
            <div class="tw-it" style="--a:{{ 30 + $i * 60 }}deg"><div class="tw-u is-model"><span class="tw-mk is-model"><img src="{{ asset('images/brand/models/'.$file.'-mark.svg') }}" alt="" width="18" height="18"><b>{{ $name }}</b></span></div></div>
          @endforeach
        </div>
        <div class="tw-ring tw-r1">
          @foreach ($toshiTools as $i => $tool)
            <div class="tw-it" style="--a:{{ $i * 60 }}deg"><div class="tw-u{{ $tool['state'] ? ' is-later' : '' }}"><span class="tw-mk">@include('partials.landing-tool-icon', ['tool' => $tool['key']])</span><span class="tw-nm">{{ $tool['name'] }}</span>@if ($tool['state'])<span class="tool-state">{{ $tool['state'] }}</span>@endif</div></div>
          @endforeach
          @foreach (range(0, 5) as $i)
            <div class="tw-sp is-in" style="--a:{{ $i * 60 }}deg"><i class="tw-pk" style="--d:{{ number_format($i * 0.85, 2) }}s"></i></div>
          @endforeach
        </div>
        <div class="tw-core"><img src="{{ asset('images/klassapp-icon-reversed.svg') }}" alt="" width="34" height="34"><span>Toshi</span></div>
        <div class="tw-cap">on the KlassApp core</div>
      </div>
      @foreach ([['Parent', 152, 140], ['Teacher', 340, 75], ['Admin', 528, 140]] as [$role, $x, $y])
        <div class="role-pill tw-role" style="left:{{ $x }}px;top:{{ $y }}px">{!! $roleIcon !!}{{ $role }}</div>
      @endforeach
    </div>
    <div class="tw-legend" aria-hidden="true"><span><i></i>Connectors, inner ring</span><span><i></i>Runs on, outer ring</span></div>
  </figure>

  {{-- Phone: the same facts as a small ring and two lists. --}}
  <div class="tw-mini" aria-hidden="true">
    <span class="tw-mini-ring"></span>
    @foreach ([[100, 38], [154, 69], [154, 131], [100, 162], [46, 131], [46, 69]] as [$x, $y])
      <i class="tw-mini-dot" style="left:{{ $x }}px;top:{{ $y }}px"></i>
    @endforeach
    <span class="tw-mini-core"><img src="{{ asset('images/klassapp-icon-reversed.svg') }}" alt="" width="30" height="30"></span>
  </div>
  <p class="tw-caption">What Toshi connects to.</p>
  <div class="tw-lists">
    <h3 class="tw-list-head">Connectors</h3>
    <ul class="tw-list">
      @foreach ($toshiTools as $tool)
        <li><span class="tw-list-mk">@include('partials.landing-tool-icon', ['tool' => $tool['key']])</span>{{ $tool['name'] }}@if ($tool['state'])<span class="tool-state">{{ $tool['state'] }}</span>@endif</li>
      @endforeach
    </ul>
    <h3 class="tw-list-head">Runs on</h3>
    <ul class="tw-pills">
      @foreach ($toshiModels as [$file, $name])
        <li class="model-pill"><img src="{{ asset('images/brand/models/'.$file.'-mark.svg') }}" alt="" width="16" height="16">{{ $name }}</li>
      @endforeach
    </ul>
  </div>
</div>
