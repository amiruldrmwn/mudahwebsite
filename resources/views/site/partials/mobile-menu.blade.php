{{-- Collapsible menu for small screens, no JavaScript needed. $full opens it as a full-width panel under the header. --}}
@php($full = $full ?? false)
<details @class(['group', 'relative' => ! $full, ($breakpoint ?? 'md') === 'lg' ? 'lg:hidden' : 'md:hidden'])>
    <summary class="flex cursor-pointer list-none items-center rounded p-2 [&::-webkit-details-marker]:hidden" aria-label="Menu">
        <svg @class(['size-6', 'group-open:hidden' => $full]) fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" d="M4 7h16M4 12h16M4 17h16"/></svg>
        @if ($full)<svg class="hidden size-6 group-open:block" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/></svg>@endif
    </summary>
    @if ($full)
        <div class="mobile-menu-panel mobile-menu-full absolute inset-x-0 top-full z-50 border-t shadow-xl" style="background: var(--surface); color: var(--ink); border-color: var(--line)">
            <nav class="site-container flex flex-col py-2">
                @include('site.partials.menu', ['class' => 'block border-b py-3.5 text-base font-medium'])
            </nav>
            @isset($cta)<div class="site-container pt-2 pb-5"><a href="{{ $cta[1] }}" class="btn w-full justify-center">{{ $cta[0] }}</a></div>@endisset
        </div>
    @else
        <div class="mobile-menu-panel absolute right-0 z-50 mt-2 flex w-56 flex-col gap-3 rounded-lg border p-4 shadow-xl" style="background: var(--surface); color: var(--ink); border-color: var(--line)">
            @include('site.partials.menu')
        </div>
    @endif
</details>
