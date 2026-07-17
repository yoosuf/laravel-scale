<?php

declare(strict_types=1);

namespace LaravelScale\Query\Services;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;

class RelationContextResolver
{
    /**
     * @return array{parent_model: ?string, relation: ?string, confidence: float}
     */
    public function resolve(): array
    {
        $trace = debug_backtrace(DEBUG_BACKTRACE_PROVIDE_OBJECT, 35);
        $parentModel = null;
        $relation = null;
        $confidence = 0.0;

        foreach ($trace as $frame) {
            $object = $frame['object'] ?? null;
            $function = $frame['function'];

            if ($relation === null && $function === 'getRelationValue' && isset($frame['args'][0]) && is_string($frame['args'][0])) {
                $relation = $frame['args'][0];
                $confidence = 0.9;
            }

            if ($object instanceof Model && $parentModel === null) {
                $parentModel = $object::class;
                $confidence = max($confidence, 0.7);
            }

            if ($relation === null && $object instanceof Relation) {
                $relation = class_basename($object);
                $confidence = max($confidence, 0.6);
            }
        }

        return [
            'parent_model' => $parentModel,
            'relation' => $relation,
            'confidence' => $confidence,
        ];
    }
}
