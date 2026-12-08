<?php

namespace App;

enum StatutDemande: string
{
    case EnAttente = 'EN_ATTENTE';
    case Acceptee = 'ACCEPTEE';
    case Refusee = 'REFUSEE';
}
