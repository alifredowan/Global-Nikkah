<?php

namespace App\Http\Controllers;

use App\Services\PlaceService;
use Illuminate\View\View;

class PlaceController extends Controller
{
    public function __construct(protected PlaceService $places) {}

    public function index(): View
    {
        return view('places.index', ['countries' => $this->places->countries()]);
    }

    public function country(string $country): View
    {
        $place = $this->places->countries()[$country] ?? abort(404);

        return view('places.show', [
            'countrySlug' => $country,
            'country' => $place,
            'citySlug' => null,
            'name' => $place['name'],
            'inName' => $place['in'],
            'memberCount' => $this->places->publicMemberCount($country),
            'isIndexable' => true,
        ]);
    }

    public function city(string $country, string $city): View
    {
        $place = $this->places->countries()[$country] ?? abort(404);
        $name = $place['cities'][$city] ?? abort(404);

        return view('places.show', [
            'countrySlug' => $country,
            'country' => $place,
            'citySlug' => $city,
            'name' => $name,
            'inName' => $name,
            'memberCount' => $this->places->publicMemberCount($country, $city),
            'isIndexable' => $this->places->isCityIndexable($country, $city),
        ]);
    }
}
