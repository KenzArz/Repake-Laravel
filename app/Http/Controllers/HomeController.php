<?php

namespace App\Http\Controllers;

use App\Models\Banner;
use App\Models\Category;
use App\Models\Product;
use App\Services\ProductLocationService;
use App\Services\UserLocationResolver;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __construct(
        private readonly ProductLocationService $location,
        private readonly UserLocationResolver $userLocations,
    ) {}

    public function index(Request $request): View
    {
        $kategori = trim((string) $request->query('kategori', ''));
        $userLocation = $this->userLocations->resolve($request, profileFallback: true);

        $baseQuery = Product::with(['primaryImage', 'user'])
            ->dijual()
            ->when($kategori !== '', function (Builder $query) use ($kategori): void {
                $query->whereHas('category', fn (Builder $q) => $q->where('slug', $kategori));
            });

        $nearby = $this->getNearbyProducts(clone $baseQuery, $userLocation, 4);

        $latest = (clone $baseQuery)
            ->latest()
            ->take(8)
            ->get();

        $activeCategory = $kategori !== ''
            ? Category::where('slug', $kategori)->first()
            : null;

        return view('home.index', [
            'banners' => Banner::aktif()
                ->get()
                ->map(fn (Banner $banner): string => $banner->image_url)
                ->all(),
            'categories' => $this->categories(),
            'activeCategory' => $activeCategory,
            'nearby' => $nearby,
            'latest' => $latest,
        ]);
    }

    /**
     * @param  array{kota: ?string, lat: ?float, lng: ?float}  $userLocation
     */
    private function getNearbyProducts(Builder $baseQuery, array $userLocation, int $limit = 4): Collection
    {
        if (($userLocation['kota'] ?? null) === null && ($userLocation['lat'] ?? null) === null) {
            return $baseQuery->latest()->take($limit)->get();
        }

        $target = $this->location->resolveTarget(
            $userLocation['kota'] ?? null,
            $userLocation['lat'] ?? null,
            $userLocation['lng'] ?? null,
        );

        $candidates = $baseQuery
            ->with('codAreas')
            ->latest()
            ->get();

        return $this->location->rankNearby($candidates, $target, 15.0, $limit);
    }

    private function categories(): Collection
    {
        return Category::urut()
            ->get()
            ->map(fn ($category): object => (object) [
                'name' => $category->name,
                'slug' => $category->slug,
                'icon_url' => $category->icon,
            ]);
    }
}
