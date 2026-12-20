<?php

namespace App\Enums;

enum PageType: string
{
    case Home = 'home';
    case About = 'about';
    case Services = 'services';
    case Team = 'team';
    case BlogIndex = 'blog_index';
    case Contact = 'contact';
    case Custom = 'custom';
}
