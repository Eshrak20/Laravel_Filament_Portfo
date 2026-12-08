<?php

namespace App\Filament\GlobalSearch;

use Filament\GlobalSearch\GlobalSearchResult;
use Filament\GlobalSearch\GlobalSearchResults;
use Filament\GlobalSearch\Providers\DefaultGlobalSearchProvider;
use Illuminate\Support\HtmlString;

class ModuleGlobalSearchProvider extends DefaultGlobalSearchProvider
{
    public function getResults(string $query): ?GlobalSearchResults
    {
        $results = parent::getResults($query);

        foreach ($results->getCategories() as $module => $records) {
            $results->category($module, $records->map(
                fn (GlobalSearchResult $record): GlobalSearchResult => new GlobalSearchResult(
                    title: new HtmlString(view('filament.global-search-result-title', [
                        'title' => $record->title,
                        'module' => $module,
                    ])->render()),
                    url: $record->url,
                    details: $record->details,
                    actions: $record->actions,
                ),
            ));
        }

        return $results;
    }
}
