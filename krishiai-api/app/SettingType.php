<?php

namespace App;

enum SettingType: string
{
    case Text = 'text';
    case Textarea = 'textarea';
    case Image = 'image';
    case Json = 'json';
    case Boolean = 'boolean';
}
