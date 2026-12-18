<?php

namespace App;

enum ChatInputType: string
{
    case Text = 'text';
    case Voice = 'voice';
    case Image = 'image';
}
