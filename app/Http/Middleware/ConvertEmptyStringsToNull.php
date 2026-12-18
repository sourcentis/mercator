<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Foundation\Http\Middleware\ConvertEmptyStringsToNull as Middleware;

/**
 * Conserve les chaînes vides dans les filtres du moteur de requêtes : converties en null,
 * `champ = ""` deviendrait `champ IS NULL`, et une requête donnerait un résultat différent
 * selon que son DSL est envoyé par l'éditeur ou lu en base (#2818).
 */
class ConvertEmptyStringsToNull extends Middleware
{
    private const DSL_FILTER_VALUE = '/(^|\.)filters\.(.+\.)?value(\.\d+)?$/';

    private bool $carriesDsl = false;

    public function handle($request, Closure $next)
    {
        $this->carriesDsl = $request->is('admin/queries*', 'api/queries*');

        return parent::handle($request, $next);
    }

    protected function transform($key, $value)
    {
        if ($value === '' && $this->carriesDsl && preg_match(self::DSL_FILTER_VALUE, $key)) {
            return $value;
        }

        return parent::transform($key, $value);
    }
}
