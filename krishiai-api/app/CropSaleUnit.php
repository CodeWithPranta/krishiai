<?php

namespace App;

enum CropSaleUnit: string
{
    case Kg = 'kg';
    case Maund = 'maund';
    case Ton = 'ton';
    case Piece = 'piece';
    case Bundle = 'bundle';
    case Liter = 'liter';
    case Dozen = 'dozen';
}
