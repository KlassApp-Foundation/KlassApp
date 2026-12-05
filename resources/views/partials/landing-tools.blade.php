{{-- The six tools as a drifting row (landing hero, connectors, How it works on phones). $class sets the layout. --}}
<ul class="tools {{ $class ?? '' }}" aria-label="Tools">
  @foreach (require resource_path('views/partials/landing-tools-data.php') as $i => $tool)
    <li class="tool" style="--d:{{ $i * 0.7 }}s"><span class="tool-well">@include('partials.landing-tool-icon', ['tool' => $tool['key']])</span><span class="tool-name">{{ $tool['name'] }}</span>@if ($tool['state'])<span class="tool-state">{{ $tool['state'] }}</span>@endif</li>
  @endforeach
</ul>
