<?php

namespace App;

enum MedicineCategory: string
{
    case Insecticide = 'insecticide';
    case Fungicide = 'fungicide';
    case Herbicide = 'herbicide';
    case Fertilizer = 'fertilizer';
    case Organic = 'organic';
    case GrowthRegulator = 'growth_regulator';
    case Seed = 'seed';
}
