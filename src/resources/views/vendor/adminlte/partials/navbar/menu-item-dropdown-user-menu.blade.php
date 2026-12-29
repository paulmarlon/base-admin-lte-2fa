@inject('layoutHelper', 'JeroenNoten\LaravelAdminLte\Helpers\LayoutHelper')

@php
    $umUser = Auth::user();

    $umValueOf = static function ($method) use ($umUser) {
        return is_object($umUser) && method_exists($umUser, $method)
            ? $umUser->{$method}()
            : null;
    };

    $umName = $umUser->name ?? '';
    $umImage = config('adminlte.usermenu_image') ? $umValueOf('adminlte_image') : null;
    $umDesc = config('adminlte.usermenu_desc') ? $umValueOf('adminlte_desc') : null;

    $logout_url = View::getSection('logout_url') ?? config('adminlte.logout_url', 'logout');
    $profile_url = View::getSection('profile_url') ?? config('adminlte.profile_url', false);

    if (config('adminlte.usermenu_profile_url', false)) {
        $profile_url = $umValueOf('adminlte_profile_url');
    }

    $profile_url = $layoutHelper->makeUrl($profile_url);
    $logout_url = $layoutHelper->makeUrl($logout_url);
@endphp

@php
    $umBsColors = [
        'primary', 'secondary', 'success', 'danger', 'warning', 'info',
        'light', 'dark',
    ];

    $umHeaderCfg = config('adminlte.usermenu_header_class', 'bg-primary');
    $umHeaderClass = collect(preg_split('/\s+/', trim((string) $umHeaderCfg)))
        ->map(function ($class) use ($umBsColors) {
            $color = str_starts_with($class, 'bg-') ? substr($class, 3) : null;

            return in_array($color, $umBsColors, true) ? "text-bg-{$color}" : $class;
        })
        ->filter()
        ->implode(' ');
@endphp

<li class="nav-item dropdown">

    {{-- User menu toggler --}}
    <a href="#" class="nav-link dropdown-toggle d-inline-flex align-items-center gap-2 py-1" data-bs-toggle="dropdown" aria-expanded="false">
        @if($umImage)
            <img src="{{ $umImage }}"
                 class="rounded-circle shadow object-fit-cover flex-shrink-0"
                 width="32"
                 height="32"
                 alt="{{ $umName }}">
        @else
            @php
                $umInitials = collect(preg_split('/\s+/', trim((string) $umName)))
                    ->filter()
                    ->take(2)
                    ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
                    ->implode('') ?: 'U';
            @endphp
            <span class="d-inline-flex align-items-center justify-content-center rounded-circle text-bg-primary fw-semibold flex-shrink-0"
                  style="width: 32px; height: 32px; font-size: 0.8rem;">
                {{ $umInitials }}
            </span>
        @endif
        <span class="d-none d-md-inline text-nowrap">
            {{ $umName }}
        </span>
    </a>



    {{-- User menu dropdown --}}
    <ul class="dropdown-menu dropdown-menu-end">

        {{-- User menu header --}}
        @if(View::hasSection('usermenu_header'))
            @yield('usermenu_header')
        @elseif(config('adminlte.usermenu_header'))
            <li class="user-header {{ $umHeaderClass }}"
                @if(! $umImage) style="min-height:auto" @endif>
                @if($umImage)
                    <img src="{{ $umImage }}"
                         class="rounded-circle shadow"
                         alt="{{ $umName }}">
                @endif
                <p class="@if(! $umImage) mt-0 @endif">
                    {{ $umName }}
                    @if($umDesc)
                        <small>{{ $umDesc }}</small>
                    @endif
                </p>
            </li>
            <li><hr class="dropdown-divider my-1"></li>
        @endif

        {{-- Configured user menu links --}}
        @each('adminlte::partials.navbar.dropdown-item', $adminlte->menu("navbar-user"), 'item')

        {{-- User menu body --}}
        @hasSection('usermenu_body')
            <li class="user-body">
                @yield('usermenu_body')
            </li>
        @endif

        {{-- User menu actions --}}
        @if($profile_url)
            <li>
                <a href="{{ $profile_url }}" class="dropdown-item">
                    <i class="bi bi-person me-2"></i>
                    {{ __('adminlte::menu.profile') }}
                </a>
            </li>
        @endif

        <li>
            <a class="dropdown-item text-danger"
               href="#"
               onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                <i class="bi bi-power me-2"></i>
                {{ __('adminlte::adminlte.log_out') }}
            </a>
            <form id="logout-form" action="{{ $logout_url }}" method="POST" class="d-none">
                @if(config('adminlte.logout_method'))
                    {{ method_field(config('adminlte.logout_method')) }}
                @endif
                {{ csrf_field() }}
            </form>
        </li>

    </ul>

</li>
