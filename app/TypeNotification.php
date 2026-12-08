<?php

namespace App;

enum TypeNotification: string
{
    case Depot = 'DEPOT';
    case Acceptation = 'ACCEPTATION';
    case Refus = 'REFUS';
    case Reception = 'RECEPTION';
    case Reponse = 'REPONSE';
}
