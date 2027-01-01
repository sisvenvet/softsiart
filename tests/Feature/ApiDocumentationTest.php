<?php

namespace Tests\Feature;

use Illuminate\Routing\Route as RegisteredRoute;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Tests\TestCase;

class ApiDocumentationTest extends TestCase
{
    private const string DOCUMENT = 'docs/api.md';

    private const string PREFIX = 'api/v1';

    public function test_every_endpoint_is_documented(): void
    {
        $missing = $this->registeredEndpoints()->diff($this->documentedEndpoints());

        $this->assertSame([], $missing->values()->all(), 'Missing in '.self::DOCUMENT.': '.$missing->implode(', '));
    }

    public function test_every_documented_endpoint_exists(): void
    {
        $outdated = $this->documentedEndpoints()->diff($this->registeredEndpoints());

        $this->assertSame([], $outdated->values()->all(), 'No longer exists but is in '.self::DOCUMENT.': '.$outdated->implode(', '));
    }

    /**
     * @return Collection<int, string>
     */
    private function registeredEndpoints(): Collection
    {
        return collect(Route::getRoutes()->getRoutes())
            ->filter(fn (RegisteredRoute $route): bool => Str::startsWith($route->uri(), self::PREFIX.'/'))
            ->flatMap(fn (RegisteredRoute $route): array => array_map(
                fn (string $method): string => $this->endpoint($method, Str::after($route->uri(), self::PREFIX)),
                array_diff($route->methods(), ['HEAD']),
            ))
            ->unique()
            ->sort()
            ->values();
    }

    /**
     * Endpoints are the first column of the tables, for example "`PUT`, `PATCH /tools/{id}`".
     *
     * @return Collection<int, string>
     */
    private function documentedEndpoints(): Collection
    {
        return Str::of(file_get_contents(base_path(self::DOCUMENT)))
            ->matchAll('/^\| (`(?:GET|POST|PUT|PATCH|DELETE)\b[^|]*`) \|/m')
            ->flatMap(function (string $cell): array {
                $path = Str::match('/(\/[^`]*)`$/', $cell);

                return Str::of($cell)
                    ->matchAll('/`(GET|POST|PUT|PATCH|DELETE)\b/')
                    ->map(fn (string $method): string => $this->endpoint($method, $path))
                    ->all();
            })
            ->unique()
            ->sort()
            ->values();
    }

    /**
     * Parameters have other names in the document, so only their position counts.
     */
    private function endpoint(string $method, string $path): string
    {
        return $method.' '.preg_replace('/\{[^}]+\}/', '{id}', $path);
    }
}
