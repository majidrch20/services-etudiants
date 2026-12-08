<?php

namespace App;

enum EtatEnvoi: string
{
    case AEnvoyer = 'A_ENVOYER';
    case EnCours = 'EN_COURS';
    case Envoyee = 'ENVOYEE';
    case Echec = 'ECHEC';
}
