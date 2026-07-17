# Architecture

Laravel Scale follows a modular architecture with low coupling:

- Core orchestrates contracts, events, scoring, and facade API.
- Module packages register analyzers and health checks through container tags.
- Database drivers are adapter-based and swappable.
- Optional integrations are isolated packages and never required by core.

## Clean boundaries

- Core depends on contracts and framework abstractions.
- Modules depend on core contracts and their own package internals.
- Application code is never required.

## Event flow

1. Query module listens to query events.
2. Analyzer evaluates patterns and emits domain events.
3. Monitor computes health metrics.
4. Report aggregates analysis + health + score.
