<?php

namespace App;

enum TypeDocument: string
{
    case Scolarite = 'SCOLARITE';
    case Reussite = 'REUSSITE';
    case Releve = 'RELEVE';
    case Convention = 'CONVENTION';
}
