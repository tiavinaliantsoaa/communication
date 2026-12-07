<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;

class ExerciceBudget
{
    public static function debut(int $annee, int $mois): int
    {
        return $mois >= 9 ? $annee : $annee - 1;
    }

    public static function courant(?Carbon $date = null): int
    {
        $date ??= now();

        return self::debut($date->year, $date->month);
    }

    public static function libelle(int $debut): string
    {
        return $debut.'-'.($debut + 1);
    }

    public static function periode(int $debut): string
    {
        return 'Septembre '.$debut.' – août '.($debut + 1);
    }

    public static function ordre(int $annee, int $mois): int
    {
        return self::debut($annee, $mois) * 100 + ($mois >= 9 ? $mois : $mois + 12);
    }

    /**
     * @return list<array{annee: int, mois: int}>
     */
    public static function mois(int $debut): array
    {
        $mois = [];
        foreach ([9, 10, 11, 12] as $month) {
            $mois[] = ['annee' => $debut, 'mois' => $month];
        }
        foreach (range(1, 8) as $month) {
            $mois[] = ['annee' => $debut + 1, 'mois' => $month];
        }

        return $mois;
    }

    public static function contraindre(Builder $query, int $debut): Builder
    {
        return $query->where(function (Builder $query) use ($debut) {
            $query->where(function (Builder $query) use ($debut) {
                $query->where('annee', $debut)->where('mois', '>=', 9);
            })->orWhere(function (Builder $query) use ($debut) {
                $query->where('annee', $debut + 1)->where('mois', '<=', 8);
            });
        });
    }
}
