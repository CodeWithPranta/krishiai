<?php

namespace App;

enum CropExpenseCategory: string
{
    case Seed = 'seed';
    case LandPreparation = 'land_preparation';
    case Fertilizer = 'fertilizer';
    case Pesticide = 'pesticide';
    case Irrigation = 'irrigation';
    case Labor = 'labor';
    case Harvest = 'harvest';
    case Other = 'other';
}
