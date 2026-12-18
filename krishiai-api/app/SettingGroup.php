<?php

namespace App;

enum SettingGroup: string
{
    case Branding = 'branding';
    case Seo = 'seo';
    case Aeo = 'aeo';
    case Social = 'social';
    case General = 'general';
}
