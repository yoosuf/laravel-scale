# Performance Tuning

Use Laravel Scale as a continuous feedback loop:

1. Run `scale:doctor` in staging.
2. Resolve high-frequency slow query fingerprints.
3. Apply index recommendations.
4. Enable caching for expensive read patterns.
5. Re-check score with `Scale::score()`.
