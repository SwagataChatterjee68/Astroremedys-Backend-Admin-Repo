@if(Auth()->user())

@extends('../layout/main')

@section('head')
    @yield('subhead')
@endsection

@section('content')
    @include('../layout/components/mobile-menu')
    @include('../layout/components/top-bar')
    <style>
/* Fullscreen overlay */
.image-overlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0,0,0,0.8); /* dark background */
    display: flex;
    justify-content: center;
    align-items: center;
    z-index: 9999;
    visibility: hidden; /* hidden by default */
    opacity: 0;
    transition: opacity 0.3s;
}

/* Show overlay */
.image-overlay.active {
    visibility: visible;
    opacity: 1;
}

/* Image styling */
.image-overlay img {
    max-width: 90%;
    max-height: 90%;
    border-radius: 10px;
    box-shadow: 0 0 20px rgba(0,0,0,0.5);
}

/* Close button centered on image */
.closebtn {
    position: absolute;
    top: 10px;    /* distance from top of image */
    right: 10px;  /* distance from right of image */
    font-size: 28px;
    font-weight: bold;
    color: white;
    background: rgba(0,0,0,0.5);
    padding: 5px 10px;
    border-radius: 50%;
    cursor: pointer;
    z-index: 10000;
}

/* ============================= */
/* 🌟 CLEAN ASTRO SIDEBAR */
/* ============================= */

.side-nav {
    background: #fffdf8; /* soft warm white */
    box-shadow: 4px 0 20px rgba(0,0,0,0.05);
    border-right: 1px solid #ffe0b2;
}

/* Menu Item */
.side-menu {
    color: #555 !important;
    border-radius: 12px;
    margin: 8px 12px;
    padding: 10px 15px;
    transition: all 0.25s ease;
    background: transparent;
}

/* Icons */
.side-menu__icon {
    color: #ff9800 !important;
}

/* Hover Effect (Soft, not white) */
.side-menu:hover {
    background: #fff3e0;  /* light warm tone */
    transform: translateX(4px);
}

/* Active Menu */
.side-menu--active {
    background: linear-gradient(90deg, #ffcc80, #ffb74d) !important;
    color: #fff !important;
    font-weight: 600;
    box-shadow: 0 4px 15px rgba(255,152,0,0.25);
}

/* Active Icon */
.side-menu--active .side-menu__icon {
    color: #fff !important;
}

/* Submenu */
.side-menu__sub-open {
    background: #fff8e1;
    border-radius: 10px;
    margin: 5px 10px;
    padding: 5px 0;
}

/* Divider */
.side-nav__devider {
    border-color: #ffe0b2 !important;
}

/* ============================= */
/* 🌟 CONTENT AREA */
/* ============================= */

.content {
    background: #fffaf5; /* soft elegant background */
    min-height: 100vh;
    padding: 30px;
}

/* ============================= */
/* 🌟 TOP BAR (Soft Theme) */
/* ============================= */

.top-bar-boxed {
    background: #ffffff !important;
    border-bottom: 2px solid #ffcc80;
    box-shadow: 0 3px 15px rgba(0,0,0,0.05);
}

/* Topbar Text */
.logo__text {
    color: #ff9800 !important;
    font-weight: 600;
}

/* Breadcrumb */
/*.breadcrumb-item a {
    color: #ff9800 !important;
}*/

.breadcrumb-item.active {
    color: #555 !important;
}

/* ============================= */
/* 🌟 SMOOTH TRANSITIONS */
/* ============================= */

.side-menu,
.side-menu__icon {
    transition: all 0.3s ease;
}

</style>
    <div class="flex overflow-hidden">
        <nav class="side-nav">
            <ul>
                @php
                  $appName = DB::table('systemflag')
                    ->where('name', 'professionTitle')
                    ->select('value')
                    ->first();

                    $side_menu = [];
                    $user = auth()->user();
                    $teamMember = DB::table('teammember')
                        ->where('userId', $user->id)
                        ->first();
                    $pages = [];
                    if ($teamMember) {
                        $rolePages = DB::table('rolepages')
                            ->join('adminpages', 'adminpages.id', 'rolepages.adminPageId')
                            ->where('teamRoleId', $teamMember->teamRoleId)
                            ->select('adminpages.*')
                            ->get();
                        $pageGroup = DB::table('adminpages')
                            ->whereNull('pageGroup')
                            ->get();
                        for ($i = 0; $i < count($pageGroup); $i++) {
                            $pages = DB::table('adminpages')
                                ->where('pageGroup', $pageGroup[$i]->id)
                                ->orderByRaw('displayOrder IS NULL, CAST(displayOrder AS UNSIGNED) ASC, id ASC')
                                ->get();
                            $pageGroup[$i]->sub_menu = [];
                            if ($pages && count($pages) > 0) {
                                for ($j = 0; $j < count($rolePages); $j++) {
                                    $id = $rolePages[$j]->id;
                                    $result = array_filter(json_decode($pages), function ($event) use ($id) {
                                        return $event->id === $id;
                                    });
                                    if ($result && count($result) > 0) {
                                        array_push($pageGroup[$i]->sub_menu, $rolePages[$j]);
                                    }
                                }
                                usort($pageGroup[$i]->sub_menu, function($a, $b) {
                                    return ($a->displayOrder ?? 999) <=> ($b->displayOrder ?? 999);
                                });
                            }
                        }
                        for ($i = 0; $i < count($pageGroup); $i++) {
                            if ($pageGroup[$i]->sub_menu && count($pageGroup[$i]->sub_menu) > 0) {
                                array_push($side_menu, $pageGroup[$i]);
                            }
                        }
                        $parentPages = DB::table('rolepages')
                            ->join('adminpages', 'adminpages.id', 'rolepages.adminPageId')
                            ->where('teamRoleId', $teamMember->teamRoleId)
                            ->whereNull('adminpages.pageGroup')
                            ->select('adminpages.*')
                            ->get();
                        $side_menu = array_merge($side_menu, json_decode($parentPages));
                    } else {
                        $pageGroup = DB::table('adminpages')
                            ->whereNull('pageGroup')
                            ->get();
                        for ($i = 0; $i < count($pageGroup); $i++) {
                            $pages = DB::table('adminpages')
                                ->where('pageGroup', $pageGroup[$i]->id)
                                ->orderByRaw('displayOrder IS NULL, CAST(displayOrder AS UNSIGNED) ASC, id ASC')
                                ->get();
                            $pageGroup[$i]->sub_menu = [];
                            if ($pages && count($pages) > 0) {
                                $pageGroup[$i]->sub_menu = $pages;
                            }
                        }
                        $side_menu = $pageGroup;
                    }
                    $side_menu = collect( $side_menu);
                    $side_menu =  $side_menu->sortBy('displayOrder');
                @endphp
                @foreach ($side_menu as $menuKey => $menu)
                    @if ($menu == 'devider')
                        <li class="side-nav__devider my-6"></li>
                    @else
                        <li>
                            <a href="{{ (isset($menu->route) && !empty($menu->route) && \Illuminate\Support\Facades\Route::has($menu->route)) ? route($menu->route) : 'javascript:;' }}"
                                class="{{ $first_level_active_index == $menuKey ? 'side-menu side-menu--active' : 'side-menu' }}">
                                <div class="side-menu__icon">
                                    <i data-lucide="{{ $menu->icon }}"></i>
                                </div>
                                <div class="side-menu__title">
                                    @if($menu->pageName=='Astrologers')
                                    {{ $appName->value }}
                                    @else
                                    {{ $menu->pageName }}
                                    @endif
                                    @if (isset($menu->sub_menu) && count($menu->sub_menu) > 0)
                                        <div
                                            class="side-menu__sub-icon {{ $first_level_active_index == $menuKey ? 'transform rotate-180' : '' }}">
                                            <i data-lucide="chevron-down"></i>
                                        </div>
                                    @endif
                                </div>
                            </a>
                            @if (isset($menu->sub_menu))
                                <ul class="{{ $first_level_active_index == $menuKey ? 'side-menu__sub-open' : '' }}">
                                    @foreach ($menu->sub_menu as $subMenuKey => $subMenu)
                                        <li>
                                            <a href="{{ (isset($subMenu->route) && !empty($subMenu->route) && \Illuminate\Support\Facades\Route::has($subMenu->route)) ? route($subMenu->route) : 'javascript:;' }}"
                                                class="{{ $second_level_active_index == $subMenuKey ? 'side-menu side-menu--active' : 'side-menu' }}">
                                                <div class="side-menu__icon">
                                                    {{-- <i data-lucide="activity"></i> --}}
                                                    <i data-lucide="{{ $subMenu->icon }}"></i>
                                                </div>
                                                <div class="side-menu__title">
                                                    @if(preg_match('/Astrologer(s)?/i', $subMenu->pageName))
                                                    {{ preg_replace('/Astrologer(s)?/i',$appName->value, $subMenu->pageName) }}
                                                    @else
                                                        {{ $subMenu->pageName }}
                                                    @endif


                                                    @if (isset($subMenu->sub_menu))
                                                        <div
                                                            class="side-menu__sub-icon {{ $second_level_active_index == $subMenuKey ? 'transform rotate-180' : '' }}">
                                                            <i data-lucide="chevron-down"></i>
                                                        </div>
                                                    @endif
                                                </div>
                                            </a>
                                            @if (isset($subMenu->sub_menu))
                                                <ul
                                                    class="{{ $second_level_active_index == $subMenuKey ? 'side-menu__sub-open' : '' }}">
                                                    @foreach ($subMenu->sub_menu as $lastSubMenuKey => $lastSubMenu)
                                                        <li>
                                                            <a href="{{ isset($lastSubMenu->route) ? route($lastSubMenu->route) : 'javascript:;' }}"
                                                                class="{{ $third_level_active_index == $lastSubMenuKey ? 'side-menu side-menu--active' : 'side-menu' }}">
                                                                <div class="side-menu__icon">
                                                                    <i data-lucide="zap"></i>
                                                                </div>
                                                                <div class="side-menu__title">{{ $lastSubMenu->pageName }}
                                                                </div>
                                                            </a>
                                                        </li>
                                                    @endforeach
                                                </ul>
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        </li>
                    @endif
                @endforeach
            </ul>
        </nav>
        <!-- END: Side Menu -->
        <!-- BEGIN: Content -->
        <div class="content">
            @yield('subcontent')
        </div>
        <!-- END: Content -->
    </div>
@endsection
@endif
