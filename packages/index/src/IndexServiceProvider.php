<?php

declare(strict_types=1);

namespace LaravelScale\Index;

use Illuminate\Support\ServiceProvider;
use LaravelScale\Index\Analyzers\IndexAnalyzer;
use LaravelScale\Index\Services\CompositeIndexRecommendationDetector;
use LaravelScale\Index\Services\IndexExplainColumnExtractor;
use LaravelScale\Index\Services\IndexExplainWorkloadBuilder;
use LaravelScale\Index\Services\IndexHealthAnalyzer;
use LaravelScale\Index\Services\IndexMetadataParser;
use LaravelScale\Index\Services\IndexQueryWorkloadBuilder;
use LaravelScale\Index\Services\PersistedIndexWorkloadStore;

class IndexServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(CompositeIndexRecommendationDetector::class);
        $this->app->singleton(IndexQueryWorkloadBuilder::class);
        $this->app->singleton(IndexExplainColumnExtractor::class);
        $this->app->singleton(IndexExplainWorkloadBuilder::class);
        $this->app->singleton(IndexMetadataParser::class);
        $this->app->singleton(PersistedIndexWorkloadStore::class);
        $this->app->singleton(IndexHealthAnalyzer::class);
        $this->app->singleton(IndexAnalyzer::class);
        $this->app->tag([IndexAnalyzer::class], 'scale.analyzers');
    }
}
