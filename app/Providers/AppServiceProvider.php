<?php

namespace App\Providers;

use App\Models\Menu;
use Illuminate\Support\Facades\View;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::useBootstrapFive();

        View::composer('layouts.app', function ($view): void {
            $menus = collect();
            $quickMenus = collect();

            if (auth()->check()) {
                $menus = Menu::active()->with('activeChildren')->whereNull('parent_id')->orderBy('sort_order')->get();
                $quickMenus = $menus->flatMap(function (Menu $menu) {
                    return $menu->activeChildren->isNotEmpty() ? $menu->activeChildren : collect([$menu]);
                })->filter(fn (Menu $menu) => filled($menu->url))->sortByDesc('access_count')->take(4)->values();
            }

            $view->with(['navigationMenus' => $menus, 'quickMenus' => $quickMenus]);
        });
    }
}
