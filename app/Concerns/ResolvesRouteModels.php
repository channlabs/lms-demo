<?php

namespace App\Concerns;

use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * For form requests: read an implicitly bound route model with its concrete type.
 */
trait ResolvesRouteModels
{
    /**
     * @template TModel of Model
     *
     * @param  class-string<TModel>  $class
     * @return TModel
     */
    protected function routeModel(string $parameter, string $class): Model
    {
        $model = $this->route($parameter);

        if (! $model instanceof $class) {
            throw new LogicException("Route parameter [{$parameter}] is not bound to [{$class}].");
        }

        return $model;
    }
}
