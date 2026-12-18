<?php

namespace App;

enum CropStatus: string
{
    case Active = 'active';
    case Harvested = 'harvested';
}
